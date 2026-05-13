<?php $activePage = 'profil'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Profil Manager TEFA Pakan Ternak - Mira Andriani, S.Pt., MP">
    <title>Profil Manager - TEFA Pakan Ternak POLIJE</title>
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
                <div class="breadcrumb"><a href="/upa/user/index.php"><i class="fas fa-home"></i> Beranda</a><i class="fas fa-chevron-right"></i><span>Profil Manager</span></div>
                <h1>Profil <span>Manager</span></h1>
                <p>Mengenal lebih dekat pemimpin TEFA Pakan Ternak Politeknik Negeri Jember.</p>
            </div>
        </div>
    </section>

    <section class="about" id="profil-manager">
        <div class="container">
            <div class="about-wrapper">
                <div class="about-image" data-aos="fade-right">
                    <img src="/upa/images/manager-mira.jpg" alt="Mira Andriani, S.Pt., MP" onerror="this.parentElement.classList.add('placeholder-active');">
                    <div class="img-placeholder"><i class="fas fa-user-tie"></i><span>Foto Manager<br><small>Mira Andriani, S.Pt., MP</small></span></div>
                    <div class="about-decoration"></div>
                    <div class="about-exp-badge"><div class="exp-num"><i class="fas fa-star" style="font-size:0.9rem;"></i></div><div class="exp-label">Manager<br>TEFA</div></div>
                </div>
                <div class="about-content" data-aos="fade-left">
                    <span class="section-tag"><i class="fas fa-user-tie"></i> Manager TEFA</span>
                    <h2 class="section-title">Mira Andriani, <span>S.Pt., MP</span></h2>
                    <p class="about-text">Mira Andriani, S.Pt., MP merupakan Manager TEFA Pakan Ternak Politeknik Negeri Jember yang bertanggung jawab atas seluruh operasional teaching factory pakan ternak.</p>
                    <p class="about-text">Sebagai pimpinan TEFA, beliau memastikan bahwa proses produksi pakan berjalan sesuai standar kualitas, mahasiswa mendapat pengalaman hands-on industry, serta produk Super Feed (SFSip) tetap kompetitif di pasaran.</p>
                    <div class="profile-info-grid">
                        <div class="profile-info-item"><div class="profile-info-icon"><i class="fas fa-user"></i></div><div><strong>Nama Lengkap</strong><p>Mira Andriani, S.Pt., MP</p></div></div>
                        <div class="profile-info-item"><div class="profile-info-icon"><i class="fas fa-briefcase"></i></div><div><strong>Jabatan</strong><p>Manager TEFA Pakan Ternak</p></div></div>
                        <div class="profile-info-item"><div class="profile-info-icon"><i class="fas fa-building"></i></div><div><strong>Instansi</strong><p>Politeknik Negeri Jember</p></div></div>
                        <div class="profile-info-item"><div class="profile-info-icon"><i class="fas fa-graduation-cap"></i></div><div><strong>Pendidikan</strong><p>S2 Peternakan (MP)</p></div></div>
                    </div>
                    <h3 style="font-size:1.05rem;font-weight:700;margin-top:28px;margin-bottom:14px;color:var(--neutral-800);"><i class="fas fa-tasks" style="color:var(--primary-500);margin-right:8px;"></i>Tanggung Jawab Utama</h3>
                    <div class="about-highlights">
                        <div class="highlight-item"><i class="fas fa-check-circle"></i><span>Mengelola operasional TEFA Pakan Ternak</span></div>
                        <div class="highlight-item"><i class="fas fa-check-circle"></i><span>Pengawasan produksi Super Feed (SFSip)</span></div>
                        <div class="highlight-item"><i class="fas fa-check-circle"></i><span>Pembimbingan mahasiswa magang/PKL</span></div>
                        <div class="highlight-item"><i class="fas fa-check-circle"></i><span>Pengembangan formula pakan baru</span></div>
                        <div class="highlight-item"><i class="fas fa-check-circle"></i><span>Menjalin kemitraan industri</span></div>
                        <div class="highlight-item"><i class="fas fa-check-circle"></i><span>Layanan konsultasi peternak</span></div>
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
