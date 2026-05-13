<?php $activePage = 'visi-misi'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Visi dan Misi TEFA Pakan Ternak Politeknik Negeri Jember.">
    <title>Visi & Misi - TEFA Pakan Ternak POLIJE</title>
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
                <div class="breadcrumb"><a href="/upa/user/index.php"><i class="fas fa-home"></i> Beranda</a><i class="fas fa-chevron-right"></i><span>Visi & Misi</span></div>
                <h1>Visi & <span>Misi</span></h1>
                <p>Arah dan tujuan TEFA Pakan Ternak dalam memajukan industri peternakan.</p>
            </div>
        </div>
    </section>

    <section class="about" id="visi-section">
        <div class="container">
            <div class="about-wrapper">
                <div class="about-image" data-aos="fade-right">
                    <img src="/upa/images/visi-foto.jpg" alt="Visi TEFA" onerror="this.parentElement.classList.add('placeholder-active');">
                    <div class="img-placeholder"><i class="fas fa-image"></i><span>Foto Visi TEFA<br><small>600 x 400px</small></span></div>
                    <div class="about-decoration"></div>
                </div>
                <div class="about-content" data-aos="fade-left">
                    <span class="section-tag"><i class="fas fa-eye"></i> Visi Kami</span>
                    <h2 class="section-title">Visi <span>TEFA Pakan Ternak</span></h2>
                    <p class="about-text" style="font-size:1.1rem;font-weight:500;color:var(--neutral-700);line-height:1.9;font-style:italic;border-left:4px solid var(--primary-400);padding-left:20px;">"Menjadi pusat Teaching Factory pakan ternak yang unggul dan terdepan dalam menghasilkan lulusan kompeten, produk pakan berkualitas, serta berkontribusi nyata bagi pengembangan industri peternakan di Indonesia."</p>
                    <div class="about-highlights" style="margin-top:24px;">
                        <div class="highlight-item"><i class="fas fa-check-circle"></i><span>Menghasilkan lulusan kompeten</span></div>
                        <div class="highlight-item"><i class="fas fa-check-circle"></i><span>Produk pakan berkualitas</span></div>
                        <div class="highlight-item"><i class="fas fa-check-circle"></i><span>Kontribusi nyata bagi industri</span></div>
                        <div class="highlight-item"><i class="fas fa-check-circle"></i><span>Berorientasi komersial</span></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="services" id="misi-section" style="background:#fff;">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-tag"><i class="fas fa-bullseye"></i> Misi Kami</span>
                <h2 class="section-title">Misi <span>TEFA Pakan Ternak</span></h2>
                <p class="section-sub">Langkah-langkah strategis untuk mewujudkan visi kami</p>
            </div>
            <div class="about-wrapper" data-aos="fade-up" style="margin-bottom:48px;">
                <div class="about-content">
                    <div class="benefit-item" style="margin-bottom:18px;"><div class="benefit-icon"><i class="fas fa-graduation-cap"></i></div><div><strong>Pendidikan & Kompetensi</strong><p>Menyelenggarakan pembelajaran berbasis produksi (Teaching Factory) untuk meningkatkan kompetensi mahasiswa.</p></div></div>
                    <div class="benefit-item" style="margin-bottom:18px;"><div class="benefit-icon"><i class="fas fa-flask"></i></div><div><strong>Penelitian & Inovasi</strong><p>Melakukan penelitian dan inovasi formula pakan berkualitas, efisien, dan ramah lingkungan.</p></div></div>
                    <div class="benefit-item" style="margin-bottom:18px;"><div class="benefit-icon"><i class="fas fa-industry"></i></div><div><strong>Produksi Komersial</strong><p>Memproduksi dan memasarkan pakan ternak merek Super Feed (SFSip) yang kompetitif.</p></div></div>
                    <div class="benefit-item" style="margin-bottom:18px;"><div class="benefit-icon"><i class="fas fa-handshake"></i></div><div><strong>Kemitraan</strong><p>Menjalin kemitraan strategis dengan industri pakan, peternakan, dan lembaga terkait.</p></div></div>
                    <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-users"></i></div><div><strong>Pengabdian Masyarakat</strong><p>Memberikan layanan konsultasi dan pendampingan kepada peternak.</p></div></div>
                </div>
                <div class="about-image" data-aos="fade-left">
                    <img src="/upa/images/misi-foto.jpg" alt="Misi TEFA" onerror="this.parentElement.classList.add('placeholder-active');">
                    <div class="img-placeholder"><i class="fas fa-image"></i><span>Foto Misi TEFA<br><small>600 x 400px</small></span></div>
                    <div class="about-decoration"></div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script src="/upa/script.js"></script>
</body>
</html>
