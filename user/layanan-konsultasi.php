<?php $activePage = 'layanan'; ?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Konsultasi Peternak - TEFA Pakan Ternak POLIJE">
    <title>Konsultasi Peternak - TEFA Pakan Ternak POLIJE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    <link rel="stylesheet" href="/upa/style.css">
</head>

<body>
    <?php include 'navbar.php'; ?>
    <section class="page-header">
        <div class="page-header-overlay"></div>
        <div class="container">
            <div class="page-header-content" data-aos="fade-up">
                <div class="breadcrumb"><a href="/upa/user/index.php"><i class="fas fa-home"></i> Beranda</a><i class="fas fa-chevron-right"></i><span>Konsultasi Peternak</span></div>
                <h1>Konsultasi <span>Peternak</span></h1>
                <p>Dapatkan konsultasi profesional dari tim ahli nutrisi dan peternakan TEFA.</p>
            </div>
        </div>
    </section>
    <section class="registration">
        <div class="container">
            <div class="registration-wrapper">
                <div class="reg-info" data-aos="fade-right">
                    <span class="section-tag">Layanan Konsultasi</span>
                    <h2 class="section-title">Konsultasi <span>Peternak</span></h2>
                    <p>Konsultasi gratis seputar pakan ternak, manajemen peternakan, kesehatan hewan, dan formulasi pakan. Tim ahli kami siap membantu.</p>
                    <div class="reg-benefits">
                        <div class="benefit-item">
                            <div class="benefit-icon"><i class="fas fa-user-md"></i></div>
                            <div><strong>Tim Ahli Nutrisi</strong>
                                <p>Dosen & praktisi berpengalaman</p>
                            </div>
                        </div>
                        <div class="benefit-item">
                            <div class="benefit-icon"><i class="fas fa-clock"></i></div>
                            <div><strong>Senin - Jumat</strong>
                                <p>08:00 - 16:00 WIB</p>
                            </div>
                        </div>
                        <div class="benefit-item">
                            <div class="benefit-icon"><i class="fas fa-money-bill-wave"></i></div>
                            <div><strong>Gratis</strong>
                                <p>Tidak dipungut biaya</p>
                            </div>
                        </div>
                        <div class="benefit-item">
                            <div class="benefit-icon"><i class="fab fa-whatsapp"></i></div>
                            <div><strong>Online & Offline</strong>
                                <p>Via WhatsApp atau datang langsung</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="reg-form-wrap" data-aos="fade-left">
                    <form class="reg-form" id="konsultasiForm" onsubmit="handleLayananSubmit(event, 'Konsultasi Peternak')">
                        <div class="form-row">
                            <div class="form-group"><label for="k-nama"><i class="fas fa-user"></i> Nama Lengkap</label><input type="text" id="k-nama" name="nama" placeholder="Nama lengkap Anda" required></div>
                            <div class="form-group"><label for="k-telepon"><i class="fas fa-phone"></i> No. WhatsApp</label><input type="tel" id="k-telepon" name="telepon" placeholder="08xxxxxxxxxx" required></div>
                        </div>
                        <div class="form-group"><label for="k-topik"><i class="fas fa-list"></i> Topik Konsultasi</label><select id="k-topik" name="topik" required>
                                <option value="" disabled selected>-- Pilih Topik --</option>
                                <option value="Formulasi Pakan">Formulasi Pakan</option>
                                <option value="Kesehatan Ternak">Kesehatan Ternak</option>
                                <option value="Manajemen Peternakan">Manajemen Peternakan</option>
                                <option value="Nutrisi & Gizi Ternak">Nutrisi & Gizi Ternak</option>
                                <option value="Lainnya">Lainnya</option>
                            </select></div>
                        <div class="form-group full-width"><label for="k-detail"><i class="fas fa-comment-dots"></i> Detail Konsultasi</label><textarea id="k-detail" name="detail" rows="4" placeholder="Jelaskan masalah atau topik yang ingin dikonsultasikan..." required></textarea></div>
                        <button type="button" class="btn btn-primary btn-submit btn-wa-submit" onclick="kirimKonsultasi(this)"><i class="fab fa-whatsapp"></i><span>Kirim via WhatsApp</span></button>
                    </form>
                </div>
            </div>
        </div>
    </section>
    <?php include 'footer.php'; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script src="/upa/script.js"></script>
    <script>
        function kirimKonsultasi(btn) {
            var form = document.getElementById('konsultasiForm');
            var nama = document.getElementById('k-nama').value.trim();
            var telepon = document.getElementById('k-telepon').value.trim();
            var topik = document.getElementById('k-topik').value.trim();
            var detail = document.getElementById('k-detail').value.trim();

            if (!nama || !telepon || !topik || !detail) {
                alert('Harap isi semua field terlebih dahulu.');
                return;
            }

            var msg = '*KONSULTASI PETERNAK - TEFA POLIJE*\n';
            msg += '-----------------------------\n';
            msg += 'Nama     : ' + nama + '\n';
            msg += 'No. WA   : ' + telepon + '\n';
            msg += 'Topik    : ' + topik + '\n';
            msg += '-----------------------------\n';
            msg += '*Detail Konsultasi:*\n' + detail + '\n';
            msg += '-----------------------------\n';
            msg += '\n_Dikirim dari website TEFA Pakan Ternak POLIJE_';

            var waUrl = 'https://wa.me/6285274715625?text=' + encodeURIComponent(msg);
            window.location.href = waUrl;
        }
    </script>
</body>

</html>