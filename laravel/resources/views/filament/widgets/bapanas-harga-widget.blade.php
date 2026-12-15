<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex flex-col gap-4">
            <div>
                <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                    Referensi Harga Pangan
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Buka sumber resmi untuk melihat harga pangan sebelum memperbarui data di PanenLangsung.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-filament::button
                    tag="a"
                    href="https://panelharga.badanpangan.go.id/"
                    target="_blank"
                    rel="noopener noreferrer"
                    icon="heroicon-m-arrow-top-right-on-square"
                >
                    Harga Pangan Bapanas
                </x-filament::button>

                <x-filament::button
                    tag="a"
                    href="https://www.bi.go.id/hargapangan/home/index"
                    target="_blank"
                    rel="noopener noreferrer"
                    color="gray"
                    icon="heroicon-m-arrow-top-right-on-square"
                >
                    Harga Pasar PIHPS BI
                </x-filament::button>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
