<?php $activePage = 'struktur'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Struktur Organisasi TEFA Pakan Ternak Politeknik Negeri Jember.">
    <title>Struktur Organisasi - TEFA Pakan Ternak POLIJE</title>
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
                <div class="breadcrumb"><a href="/upa/user/index.php"><i class="fas fa-home"></i> Beranda</a><i class="fas fa-chevron-right"></i><span>Struktur Organisasi</span></div>
                <h1>Struktur <span>Organisasi</span></h1>
                <p>Susunan jabatan dan tanggung jawab di TEFA Pakan Ternak Politeknik Negeri Jember.</p>
            </div>
        </div>
    </section>

    <section class="org-structure-section">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-tag">Organisasi</span>
                <h2 class="section-title">Bagan <span>Struktur Organisasi</span></h2>
                <p class="section-sub">Struktur organisasi TEFA Pakan Ternak Politeknik Negeri Jember</p>
            </div>
            <div class="org-chart" data-aos="fade-up">
                <div class="org-level"><div class="org-person org-person-top"><div class="org-person-img"><img src="/upa/images/org-direktur.jpg" alt="Penanggung Jawab" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"><div class="org-person-placeholder"><i class="fas fa-user"></i></div></div><h4>Direktur Politeknik Negeri Jember</h4><p class="org-role">Penanggung Jawab</p></div></div>
                <div class="org-line"></div>
                <div class="org-level"><div class="org-person"><div class="org-person-img"><img src="/upa/images/org-wadir.jpg" alt="Wakil Direktur" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"><div class="org-person-placeholder"><i class="fas fa-user"></i></div></div><h4>Wakil Direktur Bidang Akademik</h4><p class="org-role">Pembina</p></div></div>
                <div class="org-line"></div>
                <div class="org-level"><div class="org-person"><div class="org-person-img"><img src="/upa/images/org-kajur.jpg" alt="Kepala Jurusan" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"><div class="org-person-placeholder"><i class="fas fa-user"></i></div></div><h4>Kepala Jurusan Peternakan</h4><p class="org-role">Pengarah</p></div></div>
                <div class="org-line"></div>
                <div class="org-level"><div class="org-person org-person-highlight"><div class="org-person-img"><img src="/upa/images/org-manager.jpg" alt="Manager TEFA" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"><div class="org-person-placeholder"><i class="fas fa-user-tie"></i></div></div><h4>Mira Andriani, S.Pt., MP</h4><p class="org-role">Manager TEFA Pakan Ternak</p></div></div>
                <div class="org-line"></div>
                <div class="org-level org-level-multi">
                    <div class="org-person org-person-sm"><div class="org-person-img"><img src="/upa/images/org-staff-produksi.jpg" alt="Staff Produksi" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"><div class="org-person-placeholder"><i class="fas fa-user"></i></div></div><h4>Divisi Produksi</h4><p class="org-role">Staff Produksi Pakan</p></div>
                    <div class="org-person org-person-sm"><div class="org-person-img"><img src="/upa/images/org-staff-pemasaran.jpg" alt="Staff Pemasaran" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"><div class="org-person-placeholder"><i class="fas fa-user"></i></div></div><h4>Divisi Pemasaran</h4><p class="org-role">Staff Pemasaran & Distribusi</p></div>
                    <div class="org-person org-person-sm"><div class="org-person-img"><img src="/upa/images/org-staff-keuangan.jpg" alt="Staff Keuangan" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"><div class="org-person-placeholder"><i class="fas fa-user"></i></div></div><h4>Divisi Keuangan</h4><p class="org-role">Staff Administrasi & Keuangan</p></div>
                    <div class="org-person org-person-sm"><div class="org-person-img"><img src="/upa/images/org-staff-qc.jpg" alt="Staff QC" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"><div class="org-person-placeholder"><i class="fas fa-user"></i></div></div><h4>Divisi Quality Control</h4><p class="org-role">Staff Kontrol Kualitas</p></div>
                </div>
                <div class="org-line"></div>
                <div class="org-level"><div class="org-person org-person-sm" style="background: var(--primary-50); border-color: var(--primary-200);"><div class="org-person-img"><div class="org-person-placeholder" style="display:flex;"><i class="fas fa-user-graduate"></i></div></div><h4>Mahasiswa Magang / PKL</h4><p class="org-role">Praktikan & Asisten Produksi</p></div></div>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script src="/upa/script.js"></script>
</body>
</html>
