<x-filament-widgets::widget>
    <style>
        .bp-buat-pengajuan-card {
            background: #EAF3FF;
        }
        .bp-buat-pengajuan-judul {
            color: #033077;
        }
        .bp-buat-pengajuan-sub {
            color: #475569;
        }
        .bp-buat-pengajuan-tombol {
            background: #033077;
            color: #fff;
        }
        html.dark .bp-buat-pengajuan-card {
            background: #111827;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .08);
        }
        html.dark .bp-buat-pengajuan-judul {
            color: #5B9BFF;
        }
        html.dark .bp-buat-pengajuan-sub {
            color: #9ca3af;
        }
        html.dark .bp-buat-pengajuan-tombol {
            background: #5B9BFF;
            color: #001F4D;
        }
    </style>

    <div
        class="bp-buat-pengajuan-card"
        style="
            border-radius: 0.875rem;
            padding: 1.25rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        "
    >
        <div>
            <div class="bp-buat-pengajuan-judul" style="font-size: 1rem; font-weight: 700;">
                Mau reimburse atau minta dana?
            </div>
            <div class="bp-buat-pengajuan-sub" style="font-size: .8125rem; margin-top: .125rem;">
                Buat pengajuan baru dalam beberapa langkah.
            </div>
        </div>

        <a
            href="{{ $urlBuat }}"
            class="bp-buat-pengajuan-tombol"
            style="
                display: inline-flex;
                align-items: center;
                gap: .375rem;
                font-size: .875rem;
                font-weight: 600;
                padding: .625rem 1.25rem;
                border-radius: 999px;
                text-decoration: none;
                white-space: nowrap;
                font-style: normal;
            "
        >
            <x-filament::icon icon="heroicon-m-plus" style="width: 1rem; height: 1rem; font-style: normal;" />
            Buat Pengajuan
        </a>
    </div>
</x-filament-widgets::widget>
