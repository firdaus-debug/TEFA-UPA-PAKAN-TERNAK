<?php $activePage = 'layanan'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penjualan Telur & Susu - TEFA Pakan Ternak POLIJE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    <link rel="stylesheet" href="/upa/style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    <section class="page-header"><div class="page-header-overlay"></div><div class="container"><div class="page-header-content" data-aos="fade-up"><div class="breadcrumb"><a href="/upa/user/index.php"><i class="fas fa-home"></i> Beranda</a><i class="fas fa-chevron-right"></i><span>Telur & Susu</span></div><h1>Penjualan <span>Telur & Susu</span></h1><p>Produk telur segar dan susu murni langsung dari peternakan TEFA POLIJE.</p></div></div></section>
    <section class="registration"><div class="container"><div class="registration-wrapper">
        <div class="reg-info" data-aos="fade-right">
            <span class="section-tag">Produk Segar</span>
            <h2 class="section-title">Telur & <span>Susu Segar</span></h2>
            <p>Produk peternakan segar langsung dari unit TEFA Politeknik Negeri Jember. Ternak diberi pakan Super Feed berkualitas sehingga menghasilkan produk premium.</p>
            <div class="reg-benefits">
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-egg"></i></div><div><strong>Telur Segar</strong><p>Telur ayam kampung & ayam ras</p></div></div>
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-glass-water"></i></div><div><strong>Susu Murni</strong><p>Susu sapi & kambing segar</p></div></div>
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-leaf"></i></div><div><strong>100% Natural</strong><p>Tanpa bahan pengawet</p></div></div>
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-truck"></i></div><div><strong>Antar ke Lokasi</strong><p>Area Jember & sekitarnya</p></div></div>
            </div>
        </div>
        <div class="reg-form-wrap" data-aos="fade-left">
            <form class="reg-form" id="telurSusuForm" onsubmit="handleLayananSubmit(event, 'Penjualan Telur & Susu')">
                <div class="form-row">
                    <div class="form-group"><label for="ts-nama"><i class="fas fa-user"></i> Nama Lengkap</label><input type="text" id="ts-nama" name="nama" placeholder="Nama lengkap" required></div>
                    <div class="form-group"><label for="ts-telepon"><i class="fas fa-phone"></i> No. WhatsApp</label><input type="tel" id="ts-telepon" name="telepon" placeholder="08xxxxxxxxxx" required></div>
                </div>
                <div class="form-group"><label for="ts-produk"><i class="fas fa-shopping-basket"></i> Produk yang Dipesan</label><select id="ts-produk" name="produk" required><option value="" disabled selected>-- Pilih Produk --</option><option value="Telur Ayam Ras">Telur Ayam Ras</option><option value="Telur Ayam Kampung">Telur Ayam Kampung</option><option value="Susu Sapi Murni">Susu Sapi Murni</option><option value="Susu Kambing Etawa">Susu Kambing Etawa</option></select></div>
                <div class="form-row">
                    <div class="form-group"><label for="ts-jumlah"><i class="fas fa-sort-numeric-up"></i> Jumlah</label><input type="text" id="ts-jumlah" name="jumlah" placeholder="Cth: 5 kg / 10 liter" required></div>
                    <div class="form-group"><label for="ts-frekuensi"><i class="fas fa-calendar-check"></i> Frekuensi</label><select id="ts-frekuensi" name="frekuensi" required><option value="" disabled selected>-- Pilih --</option><option value="Sekali pesan">Sekali pesan</option><option value="Mingguan">Langganan Mingguan</option><option value="Bulanan">Langganan Bulanan</option></select></div>
                </div>
                <div class="form-group"><label for="ts-alamat"><i class="fas fa-map-marker-alt"></i> Alamat Pengiriman</label><input type="text" id="ts-alamat" name="alamat" placeholder="Alamat lengkap" required></div>
                <div class="form-group full-width"><label for="ts-catatan"><i class="fas fa-comment-dots"></i> Catatan</label><textarea id="ts-catatan" name="catatan" rows="3" placeholder="Catatan tambahan..."></textarea></div>
                <button type="submit" class="btn btn-primary btn-submit btn-wa-submit"><i class="fab fa-whatsapp"></i><span>Pesan via WhatsApp</span></button>
            </form>
        </div>
    </div></div></section>
    <?php include 'footer.php'; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script src="/upa/script.js"></script>
</body>
</html>
