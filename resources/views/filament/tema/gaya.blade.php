{{-- Tema minimalis BridgePro. Palet: Bridge Blue #033077, Navy #001F4D, Bridge Gold #FFC550, Sky Blue #5B9BFF, Light Blue #EAF3FF, Warm Cream #FFF8E8, Light Grey #E5E7EB. --}}
<style>
    :root {
        --tema-bg: #f9fafb;
        --tema-primer: #033077;
        --tema-primer-gelap: #001f4d;
        --tema-aksen: #ffc550;
        --tema-sky: #5b9bff;
        --tema-kartu-ringkasan: #eaf3ff;
        --tema-login-bg: #fff8e8;
        --tema-garis: #e5e7eb;
    }

    /* Latar halaman netral, kartu putih tanpa bayangan */
    html:not(.dark) .fi-body { background-color: var(--tema-bg); }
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
        background-color: var(--tema-bg);
        box-shadow: none;
        --tw-ring-color: transparent;
    }
    html:not(.dark) .fi-sidebar { border-right: 1px solid var(--tema-garis); }

    /* Menu aktif: latar biru muda + indikator aksen emas (aksen kecil, bukan warna status) */
    html:not(.dark) .fi-sidebar-item.fi-active > .fi-sidebar-item-btn {
        background-color: var(--tema-kartu-ringkasan);
        border-left: 3px solid var(--tema-aksen);
    }
    html:not(.dark) .fi-sidebar-item.fi-active .fi-sidebar-item-label,
    html:not(.dark) .fi-sidebar-item.fi-active .fi-icon {
        color: var(--tema-primer);
    }

    /* Kolom isian: putih dengan garis jelas agar terlihat di atas kartu maupun latar */
    html:not(.dark) .fi-input-wrp,
    html:not(.dark) .fi-fo-select .fi-input-wrp {
        background-color: #fff;
        box-shadow: none;
        --tw-ring-color: var(--tema-garis);
    }
    html:not(.dark) .fi-input-wrp:focus-within { --tw-ring-color: var(--color-primary-600); }
    html:not(.dark) .fi-fo-field-label-content { color: var(--tema-primer); font-weight: 600; }

    /* Judul halaman dan angka ringkasan */
    html:not(.dark) .fi-header-heading { color: var(--tema-primer); letter-spacing: -0.01em; }
    html:not(.dark) .fi-wi-stats-overview-stat-value { color: var(--tema-primer); }

    /* Halaman login: kartu mengambang dua kolom di atas latar netral berlingkaran dekoratif */
    html:not(.dark) .fi-simple-layout,
    html.dark .fi-simple-layout {
        background-color: #eef0f3;
        position: relative;
        overflow: hidden;
        display: grid !important;
        grid-auto-flow: column;
        justify-content: center;
        align-content: center;
        align-items: stretch;
        gap: 0;
        padding: 2rem;
    }
    .fi-simple-main-ctn {
        margin: 0 !important;
        padding: 0 !important;
        width: auto !important;
        display: flex;
        align-items: stretch;
        justify-content: center;
        order: 1;
    }
    html.dark .fi-simple-layout { background-color: #0b1220; }
    .fi-simple-layout::before,
    .fi-simple-layout::after {
        content: '';
        position: absolute;
        border-radius: 999px;
        z-index: 0;
    }
    .fi-simple-layout::before {
        width: 26rem; height: 26rem;
        top: -13rem; left: -9rem;
        background: var(--tema-primer-gelap);
    }
    .fi-simple-layout::after {
        width: 19rem; height: 18rem;
        bottom: -9rem; right: -7rem;
        background: var(--tema-aksen);
        opacity: .9;
    }

    .fi-simple-main {
        position: relative;
        z-index: 1;
        background: #fff;
        box-shadow: 0 25px 70px -20px rgba(0, 32, 77, .35);
        --tw-ring-color: transparent;
        border-radius: 1.5rem;
        width: 25rem;
        height: 39rem;
        max-width: 90vw;
        margin: 0 !important;
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding-inline: .75rem;
        box-sizing: border-box;
        overflow: hidden;
    }
    .fi-simple-main > * { flex-shrink: 0; }
    .fi-simple-main .fi-sc.fi-sc-has-gap { gap: .75rem; }
    /* Kartu login tetap berlatar putih walau mode gelap aktif (lihat di atas), jadi semua
       teks di dalamnya dipaksa tetap pakai warna untuk latar terang, bukan ikut warna
       bawaan Filament untuk mode gelap (yang jadi putih-di-atas-putih / tak terbaca). */
    .dark .fi-simple-main { color: #1f2937; }
    .dark .fi-simple-main .fi-fo-field-label-content { color: #1f2937; }
    .dark .fi-simple-main .fi-fo-field-label-required-mark { color: rgb(220 38 38); }
    .dark .fi-simple-main .fi-input,
    .dark .fi-simple-main .fi-input::placeholder { color: #1f2937; }
    .dark .fi-simple-main .fi-simple-header-subheading { color: #6b7280; }
    /* Autofill browser (mis. Chrome mengisi ulang email tersimpan) memaksa latar &
       warna teks sendiri; disamakan kembali ke putih/gelap terang di kedua tema. */
    .fi-simple-main .fi-input:-webkit-autofill,
    .fi-simple-main .fi-input:-webkit-autofill:hover,
    .fi-simple-main .fi-input:-webkit-autofill:focus {
        -webkit-text-fill-color: #1f2937;
        -webkit-box-shadow: 0 0 0 1000px #fff inset;
        box-shadow: 0 0 0 1000px #fff inset;
        caret-color: #1f2937;
    }
    .login-eyebrow {
        text-align: center;
        text-transform: uppercase;
        letter-spacing: .12em;
        font-size: .75rem;
        font-weight: 600;
        color: #9ca3af;
        margin-top: 1rem;
    }
    .fi-simple-main .fi-simple-header-heading { color: var(--tema-primer-gelap); font-weight: 700; letter-spacing: -0.02em; }
    /* Kartu login tetap putih walau mode gelap aktif, jadi logonya dipaksa pakai varian terang (teks gelap) supaya tidak hilang */
    .fi-simple-main .fi-logo-light { display: inline-block !important; }
    .fi-simple-main .fi-logo-dark { display: none !important; }
    .fi-simple-main .fi-input-wrp { border-radius: 999px; padding-inline: .5rem; }
    .fi-simple-main .fi-fo-field-wrp .fi-icon { color: var(--tema-primer); }
    .fi-simple-main button[type='submit'] {
        border-radius: 999px;
        background-image: linear-gradient(135deg, var(--tema-primer-gelap), var(--tema-primer));
        border: none;
        color: #fff !important;
        transition: filter .15s ease, transform .1s ease;
    }
    .fi-simple-main button[type='submit']:hover { filter: brightness(1.12); color: #fff !important; }
    .fi-simple-main button[type='submit']:active { transform: scale(.98); }

    /* Blok tambahan di bawah tombol Masuk (lihat login-tambahan.blade.php) */
    .login-catatan { margin-top: .875rem; text-align: center; font-size: .75rem; color: #6b7280; line-height: 1.5; }
    .login-catatan-tebal { color: var(--tema-primer); font-weight: 600; }
    .login-pemisah { display: flex; align-items: center; gap: .75rem; margin: .75rem 0; color: #9ca3af; font-size: .75rem; }
    .login-pemisah::before, .login-pemisah::after { content: ''; flex: 1; height: 1px; background: var(--tema-garis); }
    .login-sso {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: .375rem;
        padding: .5rem .75rem;
        border-radius: 999px;
        border: 1px solid var(--tema-garis);
        background: #fff;
        color: #6b7280;
        font-size: .8125rem;
        white-space: nowrap;
        font-weight: 500;
        cursor: not-allowed;
    }
    .login-sso-ikon { width: 1.125rem; height: 1.125rem; }
    .login-sso-lencana {
        margin-left: .25rem;
        font-size: .6875rem;
        font-weight: 600;
        padding: .125rem .5rem;
        border-radius: 999px;
        background: var(--tema-kartu-ringkasan);
        color: var(--tema-primer);
    }

    .login-panel { display: none; }

    @media (min-width: 1024px) {
        .fi-simple-main {
            border-radius: 1.5rem 0 0 1.5rem;
            box-shadow: 0 25px 70px -20px rgba(0, 32, 77, .45);
        }
        .login-panel {
            display: flex;
            position: relative;
            z-index: 1;
            order: 2;
            width: 19rem;
            height: 39rem;
            overflow: hidden;
            color: #fff;
            background: var(--tema-primer-gelap);
            border-radius: 0 1.5rem 1.5rem 0;
        }
        .login-panel-isi {
            position: relative;
            z-index: 1;
            width: 100%;
            padding: 2rem 1.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            justify-content: space-between;
            gap: 1.25rem;
            box-sizing: border-box;
        }
        .login-merek { display: flex; flex-direction: column; align-items: center; }
        .login-ikon { height: 3rem; width: auto; }
        .login-wordmark { margin-top: .5rem; font-size: 1.375rem; font-weight: 700; letter-spacing: -0.01em; color: #fff; }
        .login-subbrand { margin-top: .125rem; font-size: .6875rem; font-weight: 600; letter-spacing: .16em; text-transform: uppercase; color: var(--tema-aksen); }
        .login-tengah { margin-top: .25rem; }
        .login-deskripsi { color: rgba(255, 255, 255, .78); line-height: 1.5; font-size: .8125rem; max-width: 15rem; }
        .login-jembatan { width: 100%; height: 5rem; color: #fff; flex-shrink: 0; }
    }
</style>
