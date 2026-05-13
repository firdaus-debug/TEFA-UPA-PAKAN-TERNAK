<?php $activePage = 'profil'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Profil Staff TEFA Pakan Ternak Politeknik Negeri Jember.">
    <title>Profil Staff - TEFA Pakan Ternak POLIJE</title>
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
                <div class="breadcrumb"><a href="/upa/user/index.php"><i class="fas fa-home"></i> Beranda</a><i class="fas fa-chevron-right"></i><span>Profil Staff</span></div>
                <h1>Profil <span>Staff</span></h1>
                <p>Tim staff yang berperan menjalankan operasional TEFA Pakan Ternak.</p>
            </div>
        </div>
    </section>

    <section class="services" id="staff-section" style="background:var(--neutral-50);">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-tag"><i class="fas fa-users"></i> Tim Kami</span>
                <h2 class="section-title">Staff <span>TEFA Pakan Ternak</span></h2>
                <p class="section-sub">Para profesional yang menjalankan operasional produksi pakan</p>
            </div>
            <div class="staff-grid" data-aos="fade-up">
                <?php
                $staff = [
                    ['Nama Staff 1', 'Kepala Bagian Produksi', 'Bertanggung jawab atas proses produksi pakan mulai dari formulasi, pencampuran, hingga pengemasan.', 'staff-1.jpg'],
                    ['Nama Staff 2', 'Bagian Pemasaran & Distribusi', 'Mengelola pemasaran produk Super Feed, distribusi ke mitra, dan pengelolaan pesanan pelanggan.', 'staff-2.jpg'],
                    ['Nama Staff 3', 'Bagian Administrasi & Keuangan', 'Mengelola administrasi keuangan, pembukuan, dan pelaporan keuangan TEFA.', 'staff-3.jpg'],
                    ['Nama Staff 4', 'Bagian Quality Control', 'Memastikan kualitas produk pakan memenuhi standar nutrisi dan keamanan pakan.', 'staff-4.jpg'],
                    ['Nama Staff 5', 'Bagian Gudang & Logistik', 'Mengelola stok bahan baku, inventaris, dan pengiriman produk pakan ke konsumen.', 'staff-5.jpg'],
                    ['Nama Staff 6', 'Operator Mesin Produksi', 'Mengoperasikan mesin produksi pakan (mixer, pellet mill, dryer) dan perawatan mesin.', 'staff-6.jpg'],
                ];
                foreach ($staff as $s):
                ?>
                <div class="staff-card">
                    <div class="staff-photo">
                        <img src="/upa/images/<?= $s[3] ?>" alt="<?= $s[0] ?>" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                        <div class="staff-photo-placeholder"><i class="fas fa-user"></i></div>
                    </div>
                    <div class="staff-info">
                        <h3><?= $s[0] ?></h3>
                        <p class="staff-role"><?= $s[1] ?></p>
                        <p class="staff-desc"><?= $s[2] ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script src="/upa/script.js"></script>
</body>
</html>
