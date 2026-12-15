use chrono::NaiveDate;
use reqwest::{Client, StatusCode};
use serde::Deserialize;
use serde_json::Value;
use sqlx::mysql::MySqlPoolOptions;
use std::collections::HashMap;
use std::env;
use std::time::Duration;
use tracing::{error, info, warn};

const BAPANAS_API_URL: &str =
    "https://api-panelhargav2.badanpangan.go.id/api/front/harga-pangan-informasi";
const BAPANAS_LEVEL_HARGA_ID: &str = "3";
const BAPANAS_SOURCE: &str = "Panel Harga Pangan Bapanas";

#[derive(Debug, Clone, sqlx::FromRow)]
struct Komoditas {
    id: u64,
    nama: String,
    kode_sumber_harga: Option<String>,
    satuan: String,
}

#[derive(Debug, Deserialize)]
struct BapanasResponse {
    status: String,
    data: Vec<BapanasPrice>,
    request_data: Vec<BapanasRequestData>,
}

#[derive(Debug, Deserialize)]
struct BapanasPrice {
    id: i64,
    name: String,
    satuan: String,
    today: Option<i64>,
}

#[derive(Debug, Deserialize)]
struct BapanasRequestData {
    today: String,
    nasional: String,
    level_harga_desc: String,
}

#[derive(Debug)]
struct ParsedPrice {
    name: String,
    unit: String,
    price: i64,
}

fn parse_indonesian_date(value: &str) -> Result<NaiveDate, String> {
    let parts: Vec<_> = value.split_whitespace().collect();
    if parts.len() != 3 {
        return Err(format!("format tanggal Bapanas tidak dikenali: {value}"));
    }

    let day = parts[0]
        .parse::<u32>()
        .map_err(|error| format!("tanggal Bapanas tidak valid: {error}"))?;
    let month = match parts[1].to_lowercase().as_str() {
        "januari" => 1,
        "februari" => 2,
        "maret" => 3,
        "april" => 4,
        "mei" => 5,
        "juni" => 6,
        "juli" => 7,
        "agustus" => 8,
        "september" => 9,
        "oktober" => 10,
        "november" => 11,
        "desember" => 12,
        _ => return Err(format!("bulan Bapanas tidak dikenal: {}", parts[1])),
    };
    let year = parts[2]
        .parse::<i32>()
        .map_err(|error| format!("tahun Bapanas tidak valid: {error}"))?;

    NaiveDate::from_ymd_opt(year, month, day)
        .ok_or_else(|| format!("tanggal Bapanas tidak valid: {value}"))
}

fn parse_bapanas_response(
    payload: Value,
) -> Result<(NaiveDate, HashMap<i64, ParsedPrice>), String> {
    let response: BapanasResponse = serde_json::from_value(payload)
        .map_err(|error| format!("format respons Bapanas tidak valid: {error}"))?;

    if response.status != "success" {
        return Err("Bapanas tidak mengembalikan status sukses".to_string());
    }

    let metadata = response
        .request_data
        .first()
        .ok_or("metadata tanggal harga Bapanas tidak tersedia")?;
    if metadata.nasional.to_lowercase() != "nasional"
        || metadata.level_harga_desc.to_lowercase() != "konsumen"
    {
        return Err("respons Bapanas bukan harga konsumen nasional".to_string());
    }

    let date = parse_indonesian_date(&metadata.today)?;
    let prices = response
        .data
        .into_iter()
        .filter_map(|item| {
            let price = item.today.filter(|price| *price > 0)?;

            Some((
                item.id,
                ParsedPrice {
                    name: item.name,
                    unit: item.satuan,
                    price,
                },
            ))
        })
        .collect();

    Ok((date, prices))
}

fn normalized_unit(value: &str) -> String {
    let normalized: String = value
        .to_lowercase()
        .chars()
        .filter(|character| character.is_ascii_alphanumeric())
        .collect();

    normalized
        .strip_prefix("rp")
        .unwrap_or(&normalized)
        .to_string()
}

fn units_match(source: &str, local: &str) -> bool {
    normalized_unit(source) == normalized_unit(local)
}

fn names_match(source: &str, local: &str) -> bool {
    let normalize = |value: &str| {
        value
            .to_lowercase()
            .chars()
            .filter(|character| character.is_alphanumeric())
            .collect::<String>()
    };

    normalize(source) == normalize(local)
}

async fn fetch_bapanas_prices(client: &Client, url: &str) -> Result<Value, String> {
    let separator = if url.contains('?') { '&' } else { '?' };
    let request_url = format!("{url}{separator}level_harga_id={BAPANAS_LEVEL_HARGA_ID}");
    let response = client
        .get(request_url)
        .timeout(Duration::from_secs(30))
        .send()
        .await
        .map_err(|error| error.to_string())?;

    if response.status() != StatusCode::OK {
        return Err(format!("Bapanas mengembalikan HTTP {}", response.status()));
    }

    response
        .json::<Value>()
        .await
        .map_err(|error| error.to_string())
}

async fn save_price(
    pool: &sqlx::MySqlPool,
    commodity: &Komoditas,
    date: NaiveDate,
    price: i64,
) -> Result<(), String> {
    sqlx::query(
        "INSERT INTO harga_pasar (komoditas_id, tanggal, harga, wilayah, sumber, created_at, updated_at)
         VALUES (?, ?, ?, 'Nasional', ?, NOW(), NOW())
         ON DUPLICATE KEY UPDATE harga = VALUES(harga), updated_at = NOW()",
    )
    .bind(commodity.id)
    .bind(date)
    .bind(price)
    .bind(BAPANAS_SOURCE)
    .execute(pool)
    .await
    .map_err(|error| error.to_string())?;

    Ok(())
}

async fn run() -> Result<(), String> {
    let database_url =
        env::var("DATABASE_URL").map_err(|_| "DATABASE_URL wajib diisi".to_string())?;
    let api_url = env::var("BAPANAS_HARGA_API_URL")
        .ok()
        .filter(|url| !url.trim().is_empty())
        .unwrap_or_else(|| BAPANAS_API_URL.to_string());

    let pool = MySqlPoolOptions::new()
        .max_connections(5)
        .connect(&database_url)
        .await
        .map_err(|error| format!("gagal terhubung ke MySQL: {error}"))?;

    let commodities: Vec<Komoditas> = sqlx::query_as(
        "SELECT id, nama, kode_sumber_harga, satuan FROM komoditas
         WHERE aktif = 1 AND kode_sumber_harga IS NOT NULL",
    )
    .fetch_all(&pool)
    .await
    .map_err(|error| format!("gagal membaca komoditas aktif: {error}"))?;

    let client = Client::builder()
        .connect_timeout(Duration::from_secs(10))
        .build()
        .map_err(|error| format!("gagal menyiapkan HTTP client: {error}"))?;

    let mut payload = None;
    for attempt in 1..=3 {
        match fetch_bapanas_prices(&client, &api_url).await {
            Ok(response) => {
                payload = Some(response);
                break;
            }
            Err(error) if attempt < 3 => {
                warn!(error, attempt, "mengulang pengambilan harga dari Bapanas");
                tokio::time::sleep(Duration::from_secs(2_u64.pow(attempt))).await;
            }
            Err(error) => return Err(format!("gagal mengambil harga dari Bapanas: {error}")),
        }
    }

    let (date, prices) = parse_bapanas_response(
        payload.ok_or("Bapanas tidak mengembalikan data harga".to_string())?,
    )?;
    let mut saved_count = 0;

    for commodity in commodities {
        let Some(code) = commodity.kode_sumber_harga.as_deref() else {
            continue;
        };
        let Ok(source_id) = code.parse::<i64>() else {
            warn!(
                komoditas_id = commodity.id,
                kode_sumber_harga = code,
                "kode sumber harga harus berupa ID komoditas Bapanas"
            );
            continue;
        };
        let Some(price) = prices.get(&source_id) else {
            warn!(
                komoditas_id = commodity.id,
                source_id, "komoditas tidak tersedia dalam harga konsumen Bapanas"
            );
            continue;
        };
        if !names_match(&price.name, &commodity.nama) {
            warn!(
                komoditas_id = commodity.id,
                source_name = price.name,
                local_name = commodity.nama,
                "nama komoditas Bapanas tidak cocok; data tidak disimpan"
            );
            continue;
        }
        if !units_match(&price.unit, &commodity.satuan) {
            warn!(
                komoditas_id = commodity.id,
                source_name = price.name,
                source_unit = price.unit,
                local_unit = commodity.satuan,
                "satuan harga Bapanas tidak cocok; data tidak disimpan"
            );
            continue;
        }

        save_price(&pool, &commodity, date, price.price).await?;
        saved_count += 1;
        info!(
            komoditas_id = commodity.id,
            source_name = price.name,
            price = price.price,
            date = %date,
            "harga pasar nasional Bapanas berhasil diperbarui"
        );
    }

    if saved_count == 0 {
        warn!("tidak ada harga Bapanas yang cocok; harga manual yang ada tetap dipertahankan");
    }

    Ok(())
}

#[tokio::main]
async fn main() {
    tracing_subscriber::fmt()
        .with_max_level(tracing::Level::INFO)
        .init();
    dotenvy::dotenv().ok();

    if let Err(error) = run().await {
        error!(error, "ingestor harga pasar gagal");
        std::process::exit(1);
    }
}

#[cfg(test)]
mod tests {
    use super::*;
    use serde_json::json;

    fn sample_bapanas_response() -> Value {
        json!({
            "status": "success",
            "data": [
                {"id": 28, "name": "Beras Medium", "satuan": "Rp./Kg", "today": 13723},
                {"id": 32, "name": "Cabai Merah Keriting", "satuan": "Rp./Kg", "today": 0}
            ],
            "request_data": [{
                "nasional": "Nasional",
                "today": "14 Desember 2026",
                "level_harga_desc": "Konsumen"
            }]
        })
    }

    #[test]
    fn parses_bapanas_national_consumer_prices_and_date() {
        let (date, prices) = parse_bapanas_response(sample_bapanas_response()).unwrap();

        assert_eq!(date, NaiveDate::from_ymd_opt(2026, 12, 14).unwrap());
        assert_eq!(prices.get(&28).unwrap().price, 13723);
        assert!(!prices.contains_key(&32));
    }

    #[test]
    fn rejects_non_consumer_or_non_national_data() {
        let mut payload = sample_bapanas_response();
        payload["request_data"][0]["level_harga_desc"] = json!("Produsen");

        assert!(parse_bapanas_response(payload).is_err());
    }

    #[test]
    fn only_accepts_matching_units() {
        assert!(units_match("Rp./Kg", "kg"));
        assert!(units_match("Rp./Liter", "liter"));
        assert!(!units_match("Rp./Liter", "kg"));
    }

    #[test]
    fn only_accepts_exact_commodity_names() {
        assert!(names_match("Cabai Merah Keriting", "cabai-merah keriting"));
        assert!(!names_match("Beras Medium", "Padi"));
    }

    #[test]
    fn parses_indonesian_month_names() {
        assert_eq!(
            parse_indonesian_date("2 Februari 2026").unwrap(),
            NaiveDate::from_ymd_opt(2026, 2, 2).unwrap()
        );
        assert!(parse_indonesian_date("2 Invalid 2026").is_err());
    }
}
