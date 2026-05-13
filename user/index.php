<?php
require_once '../config/database.php';
/** @var PDO $pdo */
require_once '../config/auth.php';
$loggedIn = isLoggedIn();
$userData = getUserData();
$activePage = 'home';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="TEFA Pakan Ternak Politeknik Negeri Jember - Produk berkualitas, layanan terpercaya.">
    <title>TEFA PAKAN TERNAK POLITEKNIK NEGERI JEMBER</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    <link rel="stylesheet" type="text/css" href="../style.css?v=<?= time() ?>">
    <style>
    /* ========== LOADING SCREEN ========== */
    .loading-screen {
        position: fixed; inset: 0; z-index: 9999;
        background: linear-gradient(135deg, #064e47 0%, #0c8a7c 50%, #2fb5a0 100%);
        display: flex; flex-direction: column; align-items: center; justify-content: center;
        transition: opacity 0.6s ease, visibility 0.6s ease;
    }
    .loading-screen.hidden { opacity: 0; visibility: hidden; pointer-events: none; }
    .loading-logo { width: 100px; height: 100px; margin-bottom: 24px; animation: pulse 1.5s ease-in-out infinite; }
    .loading-logo img { width: 100%; height: 100%; object-fit: contain; border-radius: 16px; }
    .loading-spinner {
        width: 40px; height: 40px;
        border: 3px solid rgba(255,255,255,0.2);
        border-top-color: #fff;
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
        margin-bottom: 16px;
    }
    .loading-text { color: rgba(255,255,255,0.8); font-size: 0.85rem; font-weight: 500; letter-spacing: 1px; }
    @keyframes spin { to { transform: rotate(360deg); } }

    /* Mitra Industri Section */
    .mitra-section { padding: var(--section-padding); background: var(--neutral-50); }
    .mitra-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 22px; }
    .mitra-card {
        background: #fff; border-radius: var(--radius-lg); padding: 28px 20px;
        text-align: center; box-shadow: var(--shadow-xs); border: 1px solid var(--neutral-200);
        transition: var(--t-normal);
    }
    .mitra-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-md); }
    .mitra-card-icon {
        width: 56px; height: 56px; margin: 0 auto 14px;
        background: var(--primary-50); border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.4rem; color: var(--primary-500); transition: var(--t-normal);
    }
    .mitra-card:hover .mitra-card-icon { background: var(--gradient-primary); color: #fff; }
    .mitra-card h4 { font-size: 0.92rem; font-weight: 700; margin-bottom: 6px; }
    .mitra-card p { font-size: 0.8rem; color: var(--neutral-500); line-height: 1.5; }

    /* Wilayah Pemasaran Section */
    .wilayah-section { padding: var(--section-padding); background: #fff; }
    .wilayah-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 22px; }
    .wilayah-card {
        background: var(--neutral-50); border-radius: var(--radius-lg); padding: 28px;
        border: 1px solid var(--neutral-200); transition: var(--t-normal);
    }
    .wilayah-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-md); background: #fff; }
    .wilayah-card h4 { font-size: 1rem; font-weight: 700; margin-bottom: 10px; display: flex; align-items: center; gap: 10px; }
    .wilayah-card h4 i { color: var(--primary-500); }
    .wilayah-card ul { list-style: none; }
    .wilayah-card ul li { font-size: 0.85rem; color: var(--neutral-600); padding: 5px 0; display: flex; align-items: center; gap: 8px; }
    .wilayah-card ul li i { color: var(--primary-400); font-size: 0.7rem; }

    @media (max-width: 1024px) {
        .mitra-grid { grid-template-columns: repeat(2, 1fr); }
        .wilayah-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 768px) {
        .mitra-grid { grid-template-columns: 1fr; }
        .wilayah-grid { grid-template-columns: 1fr; }
    }
    </style>
</head>
<body>

    <!-- ======== LOADING SCREEN ======== -->
    <div class="loading-screen" id="loadingScreen">
        <div class="loading-logo">
            <img src="/upa/images/UPA LOGO.png" alt="Logo UPA">
        </div>
        <div class="loading-spinner"></div>
        <div class="loading-text">Loading TEFA UPA System...</div>
    </div>

    <!-- ======== NAVBAR ======== -->
    <?php include 'navbar.php'; ?>

    <!-- ======== HERO ======== -->
    <section class="hero" id="hero">
        <div class="hero-overlay"></div>
        <div class="hero-particles" id="particles"></div>
        <div class="hero-content" data-aos="fade-up" data-aos-duration="1200">
            <div class="hero-badge"><i class="fas fa-seedling"></i><span>TEFA Pakan Ternak</span></div>
            <h1 class="hero-title">
                Selamat Datang di <span class="highlight">TEFA</span><br>
                <span class="hero-subtitle-text">Pakan Ternak Politeknik Negeri Jember</span>
            </h1>
            <p class="hero-desc">Menciptakan pakan ternak berkualitas melalui inovasi dan pembelajaran. Mendukung peternakan yang lebih produktif dan berkelanjutan.</p>
            <div class="hero-buttons">
                <a href="#tentang" class="btn btn-primary"><span>Jelajahi</span><i class="fas fa-arrow-right"></i></a>
                <a href="/upa/user/katalog.php" class="btn btn-outline"><span>Lihat Produk</span></a>
            </div>
        </div>
        <div class="hero-scroll"><a href="#fitur"><div class="mouse"><div class="wheel"></div></div><span>Scroll ke bawah</span></a></div>
    </section>

    <!-- ======== FITUR ICONS ======== -->
    <section class="features" id="fitur">
        <div class="container">
            <div class="features-grid">
                <a href="https://wa.me/6285274715625?text=Halo%20TEFA%2C%20saya%20ingin%20konsultasi%20tentang%20pakan%20ternak" target="_blank" class="feature-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="feature-icon"><i class="fas fa-comments"></i></div>
                    <h3>Konsultan</h3>
                    <p>Konsultasi profesional seputar peternakan dan pakan ternak bersama tim ahli berpengalaman</p>
                </a>
                <a href="/upa/user/mitra.php?jenis=produksi" class="feature-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="feature-icon"><i class="fas fa-industry"></i></div>
                    <h3>Mitra Produksi</h3>
                    <p>Kemitraan produksi yang saling menguntungkan dan berkelanjutan</p>
                </a>
                <a href="/upa/user/mitra.php?jenis=budidaya" class="feature-card" data-aos="fade-up" data-aos-delay="300">
                    <div class="feature-icon"><i class="fas fa-hands-helping"></i></div>
                    <h3>Mitra Budidaya</h3>
                    <p>Program budidaya inovatif dengan pendampingan ahli berpengalaman</p>
                </a>
            </div>
        </div>
    </section>

    <!-- ======== STRUKTUR & PROFIL TIM ======== -->
    <section class="organization" id="struktur">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-tag">Tim Kami</span>
                <h2 class="section-title">Struktur & Profil <span>Tim Kami</span></h2>
                <p class="section-sub">Kenali lebih dekat tim profesional di balik TEFA Pakan Ternak</p>
            </div>
            <div class="org-grid" data-aos="fade-up">
                <a href="/upa/user/struktur.php" class="org-card">
                    <div class="org-icon"><i class="fas fa-sitemap"></i></div>
                    <h4>Struktur Organisasi</h4>
                </a>
                <a href="/upa/user/visi-misi.php" class="org-card">
                    <div class="org-icon"><i class="fas fa-bullseye"></i></div>
                    <h4>Visi & Misi</h4>
                </a>
                <a href="/upa/user/profil-manager.php" class="org-card">
                    <div class="org-icon"><i class="fas fa-user-tie"></i></div>
                    <h4>Profil Manager</h4>
                </a>
                <a href="/upa/user/profil-staff.php" class="org-card">
                    <div class="org-icon"><i class="fas fa-users-cog"></i></div>
                    <h4>Profil Staff</h4>
                </a>
                <a href="/upa/user/tim-support.php" class="org-card">
                    <div class="org-icon"><i class="fas fa-people-carry"></i></div>
                    <h4>Tim Support</h4>
                </a>
                <a href="/upa/user/kegiatan.php" class="org-card">
                    <div class="org-icon"><i class="fas fa-camera"></i></div>
                    <h4>Kegiatan</h4>
                </a>
            </div>
        </div>
    </section>

    <!-- ======== TENTANG KAMI ======== -->
    <section class="about" id="tentang">
        <div class="container">
            <div class="about-wrapper">
                <div class="about-image" data-aos="fade-right" data-aos-duration="1000">
                    <img src="/upa/images/GUDANG.jpg" alt="Tentang TEFA" onerror="this.parentElement.classList.add('placeholder-active');">
                    <div class="img-placeholder"><i class="fas fa-image"></i><span>Foto Kegiatan TEFA<br><small>600 x 400px</small></span></div>
                    <div class="about-decoration"></div>
                    <div class="about-exp-badge">
                        <div class="exp-num">TKT 8</div>
                        <div class="exp-label">Tingkat Kesiapan<br>Teknologi</div>
                    </div>
                </div>
                <div class="about-content" data-aos="fade-left" data-aos-duration="1000">
                    <span class="section-tag">Tentang Kami</span>
                    <h2 class="section-title">TEFA Pakan Ternak <span>Politeknik Negeri Jember</span></h2>
                    <p class="about-text">TEFA Pabrik Pakan Politeknik Negeri Jember didirikan untuk mendukung pencapaian kompetensi lulusan dalam bidang teknologi industri pakan, sekaligus diarahkan sebagai unit produksi berorientasi komersial. <strong>Produk pakan dipasarkan dengan merek Super Feed (SFSip)</strong>, menyasar peternak kecil dan besar, kelompok ternak, serta peternakan mitra.</p>
                    <div class="about-highlights">
                        <div class="highlight-item"><i class="fas fa-check-circle"></i><span>Bahan baku lokal berkualitas</span></div>
                        <div class="highlight-item"><i class="fas fa-check-circle"></i><span>Bebas antibiotik & mengandung probiotik</span></div>
                        <div class="highlight-item"><i class="fas fa-check-circle"></i><span>Tersedia: Crumble, Pellet, & Tepung (Mash)</span></div>
                        <div class="highlight-item"><i class="fas fa-check-circle"></i><span>Dikemas dalam karung 50 kg</span></div>
                    </div>
                    <a href="/upa/user/katalog.php" class="btn btn-primary"><span>Lihat Produk</span><i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </section>

    <!-- ======== KEUNGGULAN ======== -->
    <section class="advantages" id="keunggulan">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-tag">Mengapa Memilih Kami</span>
                <h2 class="section-title">Keunggulan <span>Super Feed</span></h2>
                <p class="section-sub">Produk pakan ternak kompetitif dan aman bagi ternak dengan standar kualitas tinggi</p>
            </div>
            <div class="advantages-grid">
                <div class="advantage-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="advantage-icon"><i class="fas fa-map-marked-alt"></i></div>
                    <h3>Bahan Baku Lokal</h3>
                    <p>Menggunakan 100% bahan baku lokal pilihan berkualitas tinggi untuk mendukung perekonomian daerah</p>
                </div>
                <div class="advantage-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="advantage-icon"><i class="fas fa-shield-virus"></i></div>
                    <h3>Bebas Antibiotik</h3>
                    <p>Diproduksi tanpa menggunakan antibiotik sehingga menghasilkan ternak yang sehat dan aman dikonsumsi</p>
                </div>
                <div class="advantage-card" data-aos="fade-up" data-aos-delay="300">
                    <div class="advantage-icon"><i class="fas fa-bacterium"></i></div>
                    <h3>Mengandung Probiotik</h3>
                    <p>Diperkaya probiotik untuk meningkatkan kesehatan pencernaan dan daya tahan tubuh ternak</p>
                </div>
                <div class="advantage-card" data-aos="fade-up" data-aos-delay="400">
                    <div class="advantage-icon"><i class="fas fa-cubes"></i></div>
                    <h3>Beragam Bentuk Fisik</h3>
                    <p>Tersedia dalam bentuk Fine Crumble, Crumble, Pellet, dan Tepung (Mash) sesuai kebutuhan ternak</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ======== CTA PRODUK ======== -->
    <section class="cta-section" id="cta-produk">
        <div class="cta-overlay"></div>
        <div class="container">
            <div class="cta-wrapper">
                <div class="cta-content" data-aos="fade-up">
                    <span class="section-tag section-tag-light">Produk Unggulan</span>
                    <h2 class="cta-title">Produk berkualitas,<br>layanan terpercaya.</h2>
                    <p class="cta-text">Bersama TEFA Pakan Ternak, tumbuh dan maju bersama. Kami menyediakan berbagai produk pakan ternak dan peternakan berkualitas premium.</p>
                    <a href="/upa/user/katalog.php" class="btn btn-white"><span>Lihat Produk</span><i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="cta-image" data-aos="fade-left" data-aos-duration="1000">
                    <img src="/upa/images/update gambar pakan1.png?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'].'/upa/images/update gambar pakan1.png') ?>" alt="Produk TEFA" class="cta-main-img" onerror="this.parentElement.classList.add('placeholder-active');">
                    <div class="img-placeholder img-placeholder-dark"><i class="fas fa-image"></i><span>Foto Produk Utama<br><small>500 x 500px</small></span></div>
                </div>
            </div>
        </div>
    </section>

    <!-- ======== LAYANAN & JASA (Full) ======== -->
    <section class="services" id="layanan">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-tag">Apa yang Kami Tawarkan</span>
                <h2 class="section-title">Layanan & <span>Jasa</span></h2>
                <p class="section-sub">TEFA menyediakan berbagai produk dan jasa untuk mendukung kebutuhan peternakan Anda</p>
            </div>
            <div class="services-grid">
                <div class="service-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="service-icon"><i class="fas fa-industry"></i></div>
                    <h3>Produksi Pakan Ternak</h3>
                    <p>Produksi pakan unggas dan ruminansia dengan merek "Super Feed Sip (SFSip)"</p>
                    <a href="/upa/user/katalog.php" class="service-link">Lihat Produk <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="service-card" data-aos="fade-up" data-aos-delay="150">
                    <div class="service-icon"><i class="fas fa-blender"></i></div>
                    <h3>Jasa Mixing Pakan</h3>
                    <p>Layanan pencampuran bahan pakan sesuai formulasi yang diinginkan</p>
                    <a href="/upa/user/layanan-mixing.php" class="service-link">Pesan Jasa <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="service-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="service-icon"><i class="fas fa-cogs"></i></div>
                    <h3>Jasa Grinding</h3>
                    <p>Layanan penggilingan bahan baku pakan menjadi ukuran partikel diinginkan</p>
                    <a href="/upa/user/layanan-grinding.php" class="service-link">Pesan Jasa <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="service-card" data-aos="fade-up" data-aos-delay="250">
                    <div class="service-icon"><i class="fas fa-compress-alt"></i></div>
                    <h3>Jasa Pelleting</h3>
                    <p>Layanan pembuatan pakan bentuk pellet dengan mesin pelleting modern</p>
                    <a href="/upa/user/layanan-pelleting.php" class="service-link">Pesan Jasa <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="service-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="service-icon"><i class="fas fa-comments"></i></div>
                    <h3>Konsultasi Peternak</h3>
                    <p>Konsultasi seputar peternakan dan nutrisi pakan ternak bersama tim ahli</p>
                    <a href="/upa/user/layanan-konsultasi.php" class="service-link">Konsultasi <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="service-card" data-aos="fade-up" data-aos-delay="150">
                    <div class="service-icon"><i class="fas fa-graduation-cap"></i></div>
                    <h3>Eduwisata</h3>
                    <p>Program edukasi wisata pertanian dan peternakan untuk pelajar dan mahasiswa</p>
                    <a href="/upa/user/eduwisata.php" class="service-link">Daftar <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="service-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="service-icon"><i class="fas fa-mosque"></i></div>
                    <h3>Program Kurban</h3>
                    <p>Penitipan domba/kambing untuk persiapan Qurban dan Aqiqah dengan pakan berkualitas</p>
                    <a href="/upa/user/layanan-kurban.php" class="service-link">Daftar <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="service-card" data-aos="fade-up" data-aos-delay="250">
                    <div class="service-icon"><i class="fas fa-egg"></i></div>
                    <h3>Penjualan Telur & Susu</h3>
                    <p>Penjualan telur ayam dan susu sapi segar hasil produksi peternakan TEFA</p>
                    <a href="/upa/user/layanan-telur-susu.php" class="service-link">Beli <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </section>

    <!-- ======== MITRA INDUSTRI ======== -->
    <section class="mitra-section" id="mitra">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-tag">Kemitraan</span>
                <h2 class="section-title">Mitra <span>Industri Kami</span></h2>
                <p class="section-sub">Kelompok peternak dan mitra yang telah bekerja sama dengan TEFA</p>
            </div>
            <div class="mitra-grid">
                <div class="mitra-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="mitra-card-icon"><i class="fas fa-cow"></i></div>
                    <h4>Kelompok Ternak Makmur Jaya</h4>
                    <p>Sapi Perah — Kec. Sumbersari, Jember</p>
                </div>
                <div class="mitra-card" data-aos="fade-up" data-aos-delay="150">
                    <div class="mitra-card-icon"><i class="fas fa-cow"></i></div>
                    <h4>Kelompok Ternak Sejahtera</h4>
                    <p>Sapi Potong — Kec. Patrang, Jember</p>
                </div>
                <div class="mitra-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="mitra-card-icon"><i class="fas fa-hippo"></i></div>
                    <h4>Kelompok Ternak Berkah Mandiri</h4>
                    <p>Domba/Kambing — Kec. Kaliwates, Jember</p>
                </div>
                <div class="mitra-card" data-aos="fade-up" data-aos-delay="250">
                    <div class="mitra-card-icon"><i class="fas fa-dove"></i></div>
                    <h4>Kelompok Peternak Unggas Bersatu</h4>
                    <p>Ayam Layer & Broiler — Kec. Ajung, Jember</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ======== WILAYAH PEMASARAN ======== -->
    <section class="wilayah-section" id="wilayah">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-tag">Jangkauan Kami</span>
                <h2 class="section-title">Wilayah <span>Pemasaran</span></h2>
                <p class="section-sub">Area distribusi produk Super Feed di wilayah Jawa Timur dan sekitarnya</p>
            </div>
            <div class="wilayah-grid">
                <div class="wilayah-card" data-aos="fade-up" data-aos-delay="100">
                    <h4><i class="fas fa-map-marker-alt"></i> Tapal Kuda</h4>
                    <ul>
                        <li><i class="fas fa-check"></i> Kabupaten Jember</li>
                        <li><i class="fas fa-check"></i> Kabupaten Bondowoso</li>
                        <li><i class="fas fa-check"></i> Kabupaten Situbondo</li>
                        <li><i class="fas fa-check"></i> Kabupaten Banyuwangi</li>
                    </ul>
                </div>
                <div class="wilayah-card" data-aos="fade-up" data-aos-delay="200">
                    <h4><i class="fas fa-map-marker-alt"></i> Selatan & Barat</h4>
                    <ul>
                        <li><i class="fas fa-check"></i> Kabupaten Lumajang</li>
                        <li><i class="fas fa-check"></i> Kabupaten Probolinggo</li>
                        <li><i class="fas fa-check"></i> Kabupaten Pasuruan</li>
                        <li><i class="fas fa-check"></i> Kabupaten Malang</li>
                    </ul>
                </div>
                <div class="wilayah-card" data-aos="fade-up" data-aos-delay="300">
                    <h4><i class="fas fa-map-marker-alt"></i> Ekspansi</h4>
                    <ul>
                        <li><i class="fas fa-check"></i> Surabaya & Sidoarjo</li>
                        <li><i class="fas fa-check"></i> Madura (Sumenep, Pamekasan)</li>
                        <li><i class="fas fa-check"></i> Bali & NTB (rencana)</li>
                        <li><i class="fas fa-check"></i> Jawa Tengah (rencana)</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- ======== GALERI ======== -->
    <section class="gallery" id="galeri">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-tag">Dokumentasi</span>
                <h2 class="section-title">Galeri <span>Kegiatan</span></h2>
                <p class="section-sub">Momen-momen kegiatan TEFA yang telah kami dokumentasikan</p>
            </div>
            <div class="gallery-grid">
                <div class="gallery-item gallery-large" data-aos="zoom-in" data-aos-delay="100">
                    <img src="/upa/images/KEGIATAN1.jpeg" alt="Kegiatan 1" onerror="this.parentElement.classList.add('placeholder-active');">
                    <div class="img-placeholder"><i class="fas fa-image"></i><span>Kegiatan 1<br><small>600x400px</small></span></div>
                    <div class="gallery-overlay"><i class="fas fa-expand"></i><span>Kunjungan Edukasi</span></div>
                </div>
                <div class="gallery-item" data-aos="zoom-in" data-aos-delay="200">
                    <img src="/upa/images/KEGIATAN2.jpeg" alt="Kegiatan 2" onerror="this.parentElement.classList.add('placeholder-active');">
                    <div class="img-placeholder"><i class="fas fa-image"></i><span>Kegiatan 2<br><small>600x400px</small></span></div>
                    <div class="gallery-overlay"><i class="fas fa-expand"></i><span>Praktek Peternakan</span></div>
                </div>
                <div class="gallery-item" data-aos="zoom-in" data-aos-delay="300">
                    <img src="/upa/images/KEGIATAN3.jpeg" alt="Kegiatan 3" onerror="this.parentElement.classList.add('placeholder-active');">
                    <div class="img-placeholder"><i class="fas fa-image"></i><span>Kegiatan 3<br><small>600x400px</small></span></div>
                    <div class="gallery-overlay"><i class="fas fa-expand"></i><span>Kegiatan Mahasiswa</span></div>
                </div>
                <div class="gallery-item gallery-large" data-aos="zoom-in" data-aos-delay="400">
                    <img src="/upa/images/KEGIATAN4.jpeg" alt="Kegiatan 4" onerror="this.parentElement.classList.add('placeholder-active');">
                    <div class="img-placeholder"><i class="fas fa-image"></i><span>Kegiatan 4<br><small>600x400px</small></span></div>
                    <div class="gallery-overlay"><i class="fas fa-expand"></i><span>Produksi Pakan</span></div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script src="/upa/script.js"></script>
    <script>
    // Loading screen handler - fast dismiss
    (function() {
        var ls = document.getElementById('loadingScreen');
        if (!ls) return;
        // Dismiss on page load with minimal delay
        window.addEventListener('load', function() {
            setTimeout(function() { ls.classList.add('hidden'); }, 300);
        });
        // Safety: force dismiss after 2s max (prevent stuck loading)
        setTimeout(function() { ls.classList.add('hidden'); }, 2000);
    })();
    </script>
</body>
</html>
