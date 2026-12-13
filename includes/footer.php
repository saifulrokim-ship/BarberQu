</main>

<footer class="bq-footer mt-5">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <img src="assets/images/logo.svg" alt="Logo BarberQ" width="42" height="42">
                    <span class="brand-text text-white fs-4">Barber<span class="text-gold">Q</span></span>
                </div>
                <p class="text-secondary-light mb-3">
                    Sistem pengelolaan antrean barbershop berbasis web. Daftar dari rumah,
                    pantau sisa antrean, dan datang tepat waktu.
                </p>
                <p class="small text-secondary-light mb-0">
                    <i class="bi bi-geo-alt me-1"></i>Jl. Merdeka No. 88, Makassar, Sulawesi Selatan
                </p>
            </div>
            <div class="col-6 col-lg-3">
                <h6 class="footer-title">Navigasi</h6>
                <ul class="list-unstyled footer-links">
                    <li><a href="index.php">Beranda</a></li>
                    <li><a href="daftar_antrean.php">Daftar Antrean</a></li>
                    <li><a href="status_antrean.php">Cek Status</a></li>
                    <li><a href="pengelolaan_antrean.php">Pengelolaan Antrean</a></li>
                    <li><a href="pengelolaan_layanan.php">Pengelolaan Layanan</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-4">
                <h6 class="footer-title">Jam Operasional</h6>
                <ul class="list-unstyled footer-links">
                    <li><span class="text-white">Senin &ndash; Jumat</span><br>09.00 &ndash; 21.00 WITA</li>
                    <li class="mt-2"><span class="text-white">Sabtu &ndash; Minggu</span><br>08.00 &ndash; 22.00 WITA</li>
                </ul>
                <p class="small text-secondary-light mb-0 mt-3">
                    <i class="bi bi-clock me-1"></i>Waktu aplikasi: Asia/Makassar (WITA)
                </p>
            </div>
        </div>
        <hr class="footer-divider">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-2 small text-secondary-light">
            <span>&copy; <?= date('Y') ?> <?= e(NAMA_BARBERSHOP) ?>. Seluruh hak cipta dilindungi.</span>
            <span>BarberQ &mdash; Tugas Mata Kuliah Pemrograman Web</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
