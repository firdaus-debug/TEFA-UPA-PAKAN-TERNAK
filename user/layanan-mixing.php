<?php $activePage = 'layanan'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Jasa Mixing Pakan - TEFA Pakan Ternak POLIJE">
    <title>Jasa Mixing Pakan - TEFA Pakan Ternak POLIJE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    <link rel="stylesheet" href="/upa/style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    <section class="page-header"><div class="page-header-overlay"></div><div class="container"><div class="page-header-content" data-aos="fade-up"><div class="breadcrumb"><a href="/upa/user/index.php"><i class="fas fa-home"></i> Beranda</a><i class="fas fa-chevron-right"></i><span>Jasa Mixing Pakan</span></div><h1>Jasa <span>Mixing Pakan</span></h1><p>Layanan pencampuran pakan ternak sesuai formula dan kebutuhan nutrisi ternak Anda.</p></div></div></section>
    <section class="registration"><div class="container"><div class="registration-wrapper">
        <div class="reg-info" data-aos="fade-right">
            <span class="section-tag">Jasa Mixing</span>
            <h2 class="section-title">Pencampuran <span>Pakan Ternak</span></h2>
            <p>Kami menyediakan jasa pencampuran pakan ternak menggunakan mesin mixer profesional. Anda bisa membawa bahan baku sendiri atau menggunakan bahan dari TEFA.</p>
            <div class="reg-benefits">
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-blender"></i></div><div><strong>Mesin Mixer Profesional</strong><p>Kapasitas besar & hasil merata</p></div></div>
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-flask"></i></div><div><strong>Formula Custom</strong><p>Sesuai kebutuhan nutrisi ternak</p></div></div>
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-weight-hanging"></i></div><div><strong>Min. 100 kg</strong><p>Minimum order pencampuran</p></div></div>
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-truck"></i></div><div><strong>Bisa Antar</strong><p>Pengiriman area Jember & sekitar</p></div></div>
            </div>
        </div>
        <div class="reg-form-wrap" data-aos="fade-left">
            <form class="reg-form" id="mixingForm" onsubmit="handleLayananSubmit(event, 'Jasa Mixing Pakan')">
                <div class="form-row">
                    <div class="form-group"><label for="m-nama"><i class="fas fa-user"></i> Nama Lengkap</label><input type="text" id="m-nama" name="nama" placeholder="Nama lengkap" required></div>
                    <div class="form-group"><label for="m-telepon"><i class="fas fa-phone"></i> No. WhatsApp</label><input type="tel" id="m-telepon" name="telepon" placeholder="08xxxxxxxxxx" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label for="m-ternak"><i class="fas fa-paw"></i> Jenis Ternak</label><select id="m-ternak" name="ternak" required><option value="" disabled selected>-- Pilih --</option><option value="Sapi Perah">Sapi Perah</option><option value="Sapi Potong">Sapi Potong</option><option value="Kambing">Kambing</option><option value="Domba">Domba</option><option value="Unggas">Unggas</option><option value="Lainnya">Lainnya</option></select></div>
                    <div class="form-group"><label for="m-jumlah"><i class="fas fa-weight-hanging"></i> Jumlah (kg)</label><input type="number" id="m-jumlah" name="jumlah" placeholder="Min. 100 kg" min="100" required></div>
                </div>
                <div class="form-group"><label for="m-bahan"><i class="fas fa-boxes-stacked"></i> Bahan Baku</label><select id="m-bahan" name="bahan" required><option value="" disabled selected>-- Pilih --</option><option value="Bawa sendiri">Bawa bahan sendiri</option><option value="Pakai bahan TEFA">Pakai bahan dari TEFA</option><option value="Campuran">Campuran (sebagian sendiri)</option></select></div>
                <div class="form-group full-width"><label for="m-catatan"><i class="fas fa-comment-dots"></i> Catatan Tambahan</label><textarea id="m-catatan" name="catatan" rows="3" placeholder="Formula yang diinginkan, bahan baku yang disiapkan, dll..."></textarea></div>
                <button type="submit" class="btn btn-primary btn-submit btn-wa-submit"><i class="fab fa-whatsapp"></i><span>Pesan Jasa via WhatsApp</span></button>
            </form>
        </div>
    </div></div></section>
    <?php include 'footer.php'; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script src="/upa/script.js"></script>
</body>
</html>
