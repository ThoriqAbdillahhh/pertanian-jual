use reqwest::{Client, StatusCode};
use serde_json::Value;
use sqlx::mysql::MySqlPoolOptions;
use std::env;
use std::time::Duration;
use tracing::{error, info, warn};

#[derive(Debug, Clone, sqlx::FromRow)]
struct Komoditas {
    id: i64,
    kode_sumber_harga: Option<String>,
}

fn integer_rupiah(value: &Value) -> Option<i64> {
    match value {
        Value::Number(number) => number.as_i64().or_else(|| number.as_f64().map(|v| v.round() as i64)),
        Value::String(text) => {
            let digits: String = text.chars().filter(|c| c.is_ascii_digit()).collect();
            if digits.is_empty() {
                None
            } else {
                digits.parse::<i64>().ok()
            }
        }
        _ => None,
    }
}

fn cari_harga(value: &Value) -> Option<i64> {
    let candidates = [
        "harga",
        "Harga",
        "price",
        "nilai",
        "average",
        "rata_rata",
    ];

    if let Some(object) = value.as_object() {
        for key in candidates {
            if let Some(harga) = object.get(key).and_then(integer_rupiah) {
                return Some(harga);
            }
        }
        for nested in object.values() {
            if let Some(harga) = cari_harga(nested) {
                return Some(harga);
            }
        }
    }

    value.as_array().and_then(|items| {
        items.iter().find_map(cari_harga)
    })
}

async fn ambil_harga(client: &Client, url: &str, api_key: Option<&str>, code: &str) -> Result<Value, String> {
    let separator = if url.contains('?') { '&' } else { '?' };
    let request_url = format!("{url}{separator}kode={code}");
    let mut request = client
        .post(&request_url)
        .timeout(Duration::from_secs(30));
    if let Some(key) = api_key {
        request = request.bearer_auth(key);
    }

    let response = request.send().await.map_err(|e| e.to_string())?;
    if response.status() != StatusCode::OK {
        return Err(format!("HTTP {}", response.status()));
    }

    response.json::<Value>().await.map_err(|e| e.to_string())
}

async fn proses_komoditas(
    pool: &sqlx::MySqlPool,
    client: &Client,
    url: &str,
    api_key: Option<&str>,
    komoditas: &Komoditas,
) -> Result<(), String> {
    let code = komoditas.kode_sumber_harga.as_deref().ok_or("kode_sumber_harga kosong")?;
    let payload = ambil_harga(client, url, api_key, code).await?;
    let harga = cari_harga(&payload).ok_or("format respons harga tidak dikenali")?;
    let tanggal = chrono::Utc::now().date_naive();

    sqlx::query(
        "INSERT INTO harga_pasar (komoditas_id, tanggal, harga, wilayah, sumber, created_at, updated_at)
         VALUES (?, ?, ?, 'Nasional', 'PIHPS', NOW(), NOW())
         ON DUPLICATE KEY UPDATE harga = VALUES(harga), updated_at = NOW()",
    )
    .bind(komoditas.id)
    .bind(tanggal)
    .bind(harga)
    .execute(pool)
    .await
    .map_err(|e| e.to_string())?;

    Ok(())
}

#[tokio::main]
async fn main() {
    tracing_subscriber::fmt()
        .with_max_level(tracing::Level::INFO)
        .init();
    dotenvy::dotenv().ok();

    let database_url = env::var("DATABASE_URL").expect("DATABASE_URL wajib diisi");
    let api_url = env::var("HARGA_PASAR_API_URL").expect("HARGA_PASAR_API_URL wajib diisi");
    let api_key = env::var("HARGA_PASAR_API_KEY").ok();

    let pool = MySqlPoolOptions::new()
        .max_connections(5)
        .connect(&database_url)
        .await
        .expect("gagal terhubung ke MySQL");

    let komoditas: Vec<Komoditas> = sqlx::query_as(
        "SELECT id, kode_sumber_harga FROM komoditas
         WHERE aktif = 1 AND kode_sumber_harga IS NOT NULL",
    )
    .fetch_all(&pool)
    .await
    .expect("gagal membaca komoditas aktif");

    let client = Client::new();
    for item in komoditas {
        let mut attempts = 0;
        loop {
            attempts += 1;
            match proses_komoditas(&pool, &client, &api_url, api_key.as_deref(), &item).await {
                Ok(_) => {
                    info!(komoditas_id = item.id, "harga pasar berhasil diperbarui");
                    break;
                }
                Err(error) if attempts < 3 => {
                    warn!(komoditas_id = item.id, error, attempt = attempts, "mengulang pengambilan harga");
                    tokio::time::sleep(Duration::from_secs(2_u64.pow(attempts))).await;
                }
                Err(error) => {
                    error!(komoditas_id = item.id, error, "harga pasar komoditas gagal");
                    break;
                }
            }
        }
    }
}

#[cfg(test)]
mod tests {
    use super::*;
    use serde_json::json;

    #[test]
    fn parsing_harga_dari_format_objek() {
        assert_eq!(cari_harga(&json!({"harga": 12500})), Some(12500));
    }

    #[test]
    fn parsing_harga_dari_string_rupiah() {
        assert_eq!(cari_harga(&json!({"Harga": "Rp 12.500"})), Some(12500));
    }

    #[test]
    fn parsing_harga_dari_array_nested() {
        assert_eq!(
            cari_harga(&json!([{"other": 1}, {"data": [{"price": 9000.0}]}])),
            Some(9000)
        );
    }
}
