{{-- Tema minimalis hijau. Palet: krem #eae9e0, hijau tua #063104, hijau daun #77a160, hijau sage #618669. --}}
<style>
    :root {
        --tema-krem: #eae9e0;
        --tema-hijau-tua: #063104;
        --tema-daun: #77a160;
        --tema-sage: #618669;
        --tema-garis: #dcdbd0;
    }

    /* Latar halaman krem, kartu putih tanpa bayangan */
    html:not(.dark) .fi-body { background-color: var(--tema-krem); }
    html:not(.dark) .fi-section,
    html:not(.dark) .fi-ta-ctn,
    html:not(.dark) .fi-wi-stats-overview-stat,
    html:not(.dark) .fi-wi-chart {
        background-color: #fff;
        box-shadow: none;
        --tw-ring-color: var(--tema-garis);
        border-radius: 0.875rem;
    }

    /* Sidebar dan topbar menyatu dengan latar */
    html:not(.dark) .fi-sidebar,
    html:not(.dark) .fi-topbar > nav {
        background-color: var(--tema-krem);
        box-shadow: none;
        --tw-ring-color: transparent;
    }
    html:not(.dark) .fi-sidebar { border-right: 1px solid var(--tema-garis); }

    /* Menu aktif: hijau tua, teks putih */
    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-btn {
        background-color: var(--tema-hijau-tua);
    }
    html:not(.dark) .fi-sidebar-item.fi-active .fi-sidebar-item-label,
    html:not(.dark) .fi-sidebar-item.fi-active .fi-icon {
        color: #fff;
    }

    /* Kolom isian: putih dengan garis jelas agar terlihat di atas kartu maupun latar krem */
    html:not(.dark) .fi-input-wrp,
    html:not(.dark) .fi-fo-select .fi-input-wrp {
        background-color: #fff;
        box-shadow: none;
        --tw-ring-color: #b9bfae;
    }
    html:not(.dark) .fi-input-wrp:focus-within { --tw-ring-color: var(--color-primary-600); }
    html:not(.dark) .fi-fo-field-label-content { color: var(--tema-hijau-tua); font-weight: 600; }

    /* Judul halaman dan angka ringkasan */
    html:not(.dark) .fi-header-heading { color: var(--tema-hijau-tua); letter-spacing: -0.01em; }
    html:not(.dark) .fi-wi-stats-overview-stat-value { color: var(--tema-hijau-tua); }

    /* Halaman login: panel hijau di kiri, form di kanan */
    html:not(.dark) .fi-simple-layout { background-color: var(--tema-krem); }
    html.dark .fi-simple-layout { background-color: #0a120a; }
    .fi-simple-main {
        background: transparent;
        box-shadow: none;
        --tw-ring-color: transparent;
        padding-inline: 0;
    }
    .fi-simple-main .fi-simple-header-heading { color: var(--tema-hijau-tua); font-weight: 700; letter-spacing: -0.02em; }
    .login-panel { display: none; }
    .fi-simple-header .fi-logo { display: none; }

    @media (min-width: 1024px) {
        .fi-simple-layout { padding-left: 46%; }
        .login-panel {
            display: block;
            position: fixed;
            inset: 0 auto 0 0;
            width: 46%;
            overflow: hidden;
            color: #fff;
            background: var(--tema-hijau-tua);
        }
        .login-panel-isi {
            position: relative;
            z-index: 1;
            height: 100%;
            padding: 3.5rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .login-merek { display: flex; align-items: center; gap: .75rem; font-weight: 700; font-size: 1.125rem; }
        .login-merek-titik { width: .875rem; height: .875rem; border-radius: 999px; background: var(--tema-daun); }
        .login-judul { font-size: 2.5rem; line-height: 1.15; font-weight: 700; letter-spacing: -0.02em; }
        .login-deskripsi { margin-top: 1.25rem; max-width: 26rem; color: rgba(234, 233, 224, .72); line-height: 1.7; }
        .login-kaki { font-size: .8125rem; color: rgba(234, 233, 224, .5); }

        /* Bentuk kapsul, mengikuti palet referensi */
        .login-pill { position: absolute; border-radius: 999px; }
        .login-pill-1 { width: 15rem; height: 34rem; right: -3rem; top: -9rem; background: var(--tema-sage); opacity: .35; transform: rotate(24deg); }
        .login-pill-2 { width: 11rem; height: 26rem; right: 5rem; bottom: -9rem; background: var(--tema-daun); opacity: .45; transform: rotate(24deg); }
        .login-pill-3 { width: 7rem; height: 16rem; left: -2rem; bottom: 10rem; background: var(--tema-sage); opacity: .18; transform: rotate(24deg); }
    }
</style>
