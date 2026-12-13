/* BarberQ - interaksi halaman */
document.addEventListener('DOMContentLoaded', function () {
    // Konfirmasi tindakan (batalkan antrean, hapus layanan)
    document.querySelectorAll('[data-confirm]').forEach(function (elemen) {
        elemen.addEventListener('click', function (event) {
            if (!window.confirm(elemen.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    // Cegah formulir terkirim dua kali
    document.querySelectorAll('form[data-kirim-sekali]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var tombol = form.querySelector('[type="submit"]');
            if (tombol) {
                tombol.disabled = true;
                tombol.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';
            }
        });
    });

    // Info harga & durasi layanan pada formulir pendaftaran
    var pilihLayanan = document.getElementById('id_layanan');
    var infoLayanan = document.getElementById('info-layanan');
    if (pilihLayanan && infoLayanan) {
        var perbaruiInfo = function () {
            var opsi = pilihLayanan.options[pilihLayanan.selectedIndex];
            if (!opsi || !opsi.value) {
                infoLayanan.textContent = 'Harga dan estimasi durasi tampil setelah layanan dipilih.';
                return;
            }
            infoLayanan.innerHTML = 'Harga <strong>' + opsi.getAttribute('data-harga') +
                '</strong> &middot; estimasi <strong>' + opsi.getAttribute('data-durasi') +
                ' menit</strong>';
        };
        pilihLayanan.addEventListener('change', perbaruiInfo);
        perbaruiInfo();
    }

    // Salin kode referensi
    document.querySelectorAll('[data-copy]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var teks = tombol.getAttribute('data-copy');
            var selesai = function () {
                var asli = tombol.innerHTML;
                tombol.innerHTML = '<i class="bi bi-check2 me-1"></i>Tersalin';
                setTimeout(function () {
                    tombol.innerHTML = asli;
                }, 1800);
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(teks).then(selesai);
            } else {
                var area = document.createElement('textarea');
                area.value = teks;
                area.style.position = 'fixed';
                area.style.opacity = '0';
                document.body.appendChild(area);
                area.select();
                document.execCommand('copy');
                document.body.removeChild(area);
                selesai();
            }
        });
    });

    // Fokus otomatis ke kolom kode referensi
    var kolomKode = document.getElementById('kode_referensi');
    if (kolomKode && !kolomKode.value) {
        kolomKode.focus();
    }
});
