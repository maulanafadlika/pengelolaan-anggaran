{{-- Panel kanan halaman login (disembunyikan di layar kecil lewat CSS).
     Ikon: aset vektor resmi (varian "on navy background" dari brand guideline, warna emas).
     "BridgePro" / "IT SOLUTIONS": teks asli (bukan gambar) memakai font brand, supaya bisa diwarnai putih/emas untuk latar gelap. --}}
<aside class="login-panel" aria-hidden="true">
    <div class="login-panel-isi">
        <div class="login-merek">
            <img src="{{ asset('images/icon-gold-only.svg') }}" alt="" class="login-ikon">
            <p class="login-wordmark">BridgePro</p>
            <p class="login-subbrand">IT Solutions</p>
        </div>

        <div class="login-tengah">
            <p class="login-deskripsi">
                Portal internal karyawan BridgePro. Satu pintu untuk pekerjaan harian tim.
            </p>
        </div>

        <svg class="login-jembatan" viewBox="0 0 400 140" preserveAspectRatio="xMidYMax meet" fill="none">
            {{-- Dek jembatan --}}
            <path d="M10 118 L390 118" stroke="currentColor" stroke-opacity=".5" stroke-width="2"/>
            {{-- Menara --}}
            <path d="M90 118 L90 16 L100 8 L110 16 L110 118" stroke="currentColor" stroke-opacity=".55" stroke-width="2"/>
            <path d="M290 118 L290 16 L300 8 L310 16 L310 118" stroke="currentColor" stroke-opacity=".55" stroke-width="2"/>
            {{-- Kabel utama, melengkung turun ke tengah bentang --}}
            <path d="M100 20 C 160 55, 240 55, 300 20" stroke="var(--tema-aksen)" stroke-width="2.5"/>
            <path d="M20 60 C 60 40, 85 22, 100 20" stroke="currentColor" stroke-opacity=".55" stroke-width="2"/>
            <path d="M380 60 C 340 40, 315 22, 300 20" stroke="currentColor" stroke-opacity=".55" stroke-width="2"/>
            {{-- Penggantung vertikal, mengikuti lengkung kabel utama --}}
            @for ($i = 1; $i < 11; $i++)
                @php
                    $x = 100 + $i * (200 / 11);
                    $y = 20 + 35 * (1 - (($x - 200) / 100) ** 2);
                @endphp
                <path d="M{{ $x }} {{ $y }} L{{ $x }} 118" stroke="currentColor" stroke-opacity=".35" stroke-width="1.5"/>
            @endfor
        </svg>
    </div>
</aside>
