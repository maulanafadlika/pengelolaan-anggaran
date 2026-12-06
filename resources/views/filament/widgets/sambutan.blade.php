<x-filament-widgets::widget>
    <style>
        .bp-sambutan-card {
            background: linear-gradient(135deg, #001F4D, #033077);
        }
        html.dark .bp-sambutan-card {
            background: linear-gradient(135deg, #0b1220, #102a52);
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .06);
        }
    </style>

    <div
        wire:ignore
        class="bp-sambutan-card"
        style="
            border-radius: 0.875rem;
            padding: 1.5rem 1.75rem;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            flex-wrap: wrap;
        "
    >
        <div>
            <div id="bp-sambutan-sapaan" style="font-size: 0.75rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #FFC550;">
                {{ $sapaan }}
            </div>
            <div style="font-size: 1.375rem; font-weight: 700; margin-top: .25rem; line-height: 1.3;">
                Selamat datang kembali, {{ $nama }}
            </div>
            <div style="font-size: .8125rem; color: rgba(255, 255, 255, .72); margin-top: .375rem;">
                {{ $tanggal }}
                @if ($divisi)
                    &middot; Divisi {{ $divisi }}
                @endif
            </div>
        </div>

        <div style="text-align: right;">
            <div id="bp-sambutan-jam" style="font-size: 2rem; font-weight: 700; font-variant-numeric: tabular-nums; letter-spacing: .02em;">
                {{ $jamAwal }}
            </div>
            <div style="font-size: .6875rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: rgba(255, 255, 255, .6); margin-top: .125rem;">
                WIB
            </div>
        </div>
    </div>

    <script>
        (function () {
            var elJam = document.getElementById('bp-sambutan-jam');
            var elSapaan = document.getElementById('bp-sambutan-sapaan');

            if (!elJam || !elSapaan) {
                return;
            }

            var formatJam = new Intl.DateTimeFormat('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
            });

            function sapaanUntukJam(jam) {
                if (jam >= 4 && jam < 11) return 'Selamat pagi';
                if (jam >= 11 && jam < 15) return 'Selamat siang';
                if (jam >= 15 && jam < 19) return 'Selamat sore';
                return 'Selamat malam';
            }

            function perbarui() {
                var sekarang = new Date();
                elJam.textContent = formatJam.format(sekarang);

                var jamJakarta = parseInt(
                    new Intl.DateTimeFormat('en-GB', {
                        timeZone: 'Asia/Jakarta',
                        hour: '2-digit',
                        hour12: false,
                    }).format(sekarang),
                    10
                );
                elSapaan.textContent = sapaanUntukJam(jamJakarta);
            }

            perbarui();
            setInterval(perbarui, 1000);
        })();
    </script>
</x-filament-widgets::widget>
