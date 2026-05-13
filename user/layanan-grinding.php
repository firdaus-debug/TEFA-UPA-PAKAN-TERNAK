<?php $activePage = 'layanan'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jasa Grinding - TEFA Pakan Ternak POLIJE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    <link rel="stylesheet" href="/upa/style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    <section class="page-header"><div class="page-header-overlay"></div><div class="container"><div class="page-header-content" data-aos="fade-up"><div class="breadcrumb"><a href="/upa/user/index.php"><i class="fas fa-home"></i> Beranda</a><i class="fas fa-chevron-right"></i><span>Jasa Grinding</span></div><h1>Jasa <span>Grinding</span></h1><p>Layanan penggilingan bahan pakan dengan mesin grinding kapasitas besar.</p></div></div></section>
    <section class="registration"><div class="container"><div class="registration-wrapper">
        <div class="reg-info" data-aos="fade-right">
            <span class="section-tag">Jasa Grinding</span>
            <h2 class="section-title">Penggilingan <span>Bahan Pakan</span></h2>
            <p>Layanan penggilingan bahan pakan menggunakan mesin hammer mill profesional. Hasil halus dan merata sesuai ukuran yang diinginkan.</p>
            <div class="reg-benefits">
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-gears"></i></div><div><strong>Hammer Mill Pro</strong><p>Mesin grinding kapasitas besar</p></div></div>
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-sliders-h"></i></div><div><strong>Ukuran Custom</strong><p>Halus, sedang, atau kasar</p></div></div>
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-weight-hanging"></i></div><div><strong>Min. 50 kg</strong><p>Minimum order penggilingan</p></div></div>
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-bolt"></i></div><div><strong>Proses Cepat</strong><p>Selesai dalam hitungan jam</p></div></div>
            </div>
        </div>
        <div class="reg-form-wrap" data-aos="fade-left">
            <form class="reg-form" id="grindingForm" onsubmit="handleLayananSubmit(event, 'Jasa Grinding')">
                <div class="form-row">
                    <div class="form-group"><label for="g-nama"><i class="fas fa-user"></i> Nama Lengkap</label><input type="text" id="g-nama" name="nama" placeholder="Nama lengkap" required></div>
                    <div class="form-group"><label for="g-telepon"><i class="fas fa-phone"></i> No. WhatsApp</label><input type="tel" id="g-telepon" name="telepon" placeholder="08xxxxxxxxxx" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label for="g-bahan"><i class="fas fa-boxes-stacked"></i> Bahan yang Digiling</label><input type="text" id="g-bahan" name="bahan" placeholder="Cth: Jagung, bungkil kelapa..." required></div>
                    <div class="form-group"><label for="g-jumlah"><i class="fas fa-weight-hanging"></i> Jumlah (kg)</label><input type="number" id="g-jumlah" name="jumlah" placeholder="Min. 50 kg" min="50" required></div>
                </div>
                <div class="form-group"><label for="g-ukuran"><i class="fas fa-sliders-h"></i> Ukuran Hasil</label><select id="g-ukuran" name="ukuran" required><option value="" disabled selected>-- Pilih Ukuran --</option><option value="Halus (tepung)">Halus (tepung)</option><option value="Sedang (crumble)">Sedang (crumble)</option><option value="Kasar">Kasar</option><option value="Sesuai rekomendasi">Sesuai rekomendasi</option></select></div>
                <div class="form-group full-width"><label for="g-catatan"><i class="fas fa-comment-dots"></i> Catatan</label><textarea id="g-catatan" name="catatan" rows="3" placeholder="Catatan tambahan..."></textarea></div>
                <button type="submit" class="btn btn-primary btn-submit btn-wa-submit"><i class="fab fa-whatsapp"></i><span>Pesan Jasa via WhatsApp</span></button>
            </form>
        </div>
    </div></div></section>
    <?php include 'footer.php'; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script src="/upa/script.js"></script>
</body>
</html>
