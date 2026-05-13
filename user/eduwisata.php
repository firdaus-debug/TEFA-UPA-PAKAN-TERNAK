<?php $activePage = 'eduwisata'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Pendaftaran Eduwisata TEFA Pakan Ternak Politeknik Negeri Jember.">
    <title>Eduwisata - TEFA Pakan Ternak POLIJE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    <link rel="stylesheet" href="/upa/style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <section class="page-header page-header-edu">
        <div class="page-header-overlay"></div>
        <div class="container">
            <div class="page-header-content" data-aos="fade-up">
                <div class="breadcrumb"><a href="/upa/user/index.php"><i class="fas fa-home"></i> Beranda</a><i class="fas fa-chevron-right"></i><span>Eduwisata</span></div>
                <h1>Program <span>Eduwisata</span></h1>
                <p>Nikmati pengalaman belajar langsung di peternakan dan pertanian terpadu bersama TEFA Pakan Ternak Politeknik Negeri Jember.</p>
            </div>
        </div>
    </section>

    <section class="edu-packages">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-tag">Pilihan Paket</span>
                <h2 class="section-title">Paket <span>Eduwisata</span></h2>
                <p class="section-sub">Pilih paket yang sesuai dengan kebutuhan rombongan Anda</p>
            </div>
            <div class="packages-grid packages-grid-two">
                <div class="package-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="package-header">
                        <div class="package-icon"><i class="fas fa-star"></i></div>
                        <h3>Paket Pelajar</h3>
                        <p class="package-target">SD / SMP / SMA / SMK</p>
                    </div>
                    <div class="package-body">
                        <ul class="package-features">
                            <li><i class="fas fa-check"></i> Tour area peternakan</li>
                            <li><i class="fas fa-check"></i> Belajar cara merawat ternak</li>
                            <li><i class="fas fa-check"></i> Feeding experience</li>
                            <li><i class="fas fa-check"></i> Makan siang</li>
                            <li><i class="fas fa-check"></i> Sertifikat peserta</li>
                            <li><i class="fas fa-check"></i> Durasi: ± 4 jam</li>
                        </ul>
                        <div class="package-capacity"><i class="fas fa-users"></i> Min. 20 orang / rombongan</div>
                        <a href="/upa/user/daftar-pelajar.php" class="btn btn-primary btn-package"><span>Daftar Sekarang</span><i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
                <div class="package-card package-featured" data-aos="fade-up" data-aos-delay="200">
                    <div class="package-ribbon">Populer</div>
                    <div class="package-header">
                        <div class="package-icon"><i class="fas fa-graduation-cap"></i></div>
                        <h3>Paket Mahasiswa</h3>
                        <p class="package-target">Perguruan Tinggi</p>
                    </div>
                    <div class="package-body">
                        <ul class="package-features">
                            <li><i class="fas fa-check"></i> Tour komprehensif semua unit</li>
                            <li><i class="fas fa-check"></i> Presentasi & diskusi dengan pakar</li>
                            <li><i class="fas fa-check"></i> Praktik analisis pakan</li>
                            <li><i class="fas fa-check"></i> Kunjungan laboratorium</li>
                            <li><i class="fas fa-check"></i> Sertifikat & laporan kegiatan</li>
                            <li><i class="fas fa-check"></i> Durasi: ± 8 jam (full day)</li>
                        </ul>
                        <div class="package-capacity"><i class="fas fa-users"></i> Min. 15 orang / rombongan</div>
                        <a href="/upa/user/daftar-mahasiswa.php" class="btn btn-primary btn-package"><span>Daftar Sekarang</span><i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script src="/upa/script.js"></script>
</body>
</html>
