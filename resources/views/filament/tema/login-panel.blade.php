{{-- Panel kiri halaman login (disembunyikan di layar kecil lewat CSS). --}}
<aside class="login-panel" aria-hidden="true">
    <span class="login-pill login-pill-1"></span>
    <span class="login-pill login-pill-2"></span>
    <span class="login-pill login-pill-3"></span>

    <div class="login-panel-isi">
        <div class="login-merek">
            <span class="login-merek-titik"></span>
            {{ config('app.name') }}
        </div>

        <div>
            <h2 class="login-judul">Anggaran kantor,<br>tertata dan transparan.</h2>
            <p class="login-deskripsi">
                Susun anggaran tahunan, ajukan dana, dan pantau realisasi
                dalam satu tempat.
            </p>
        </div>

        <div class="login-kaki">BridgePro IT Solutions</div>
    </div>
</aside>
