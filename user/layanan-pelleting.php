<?php $activePage = 'layanan'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jasa Pelleting - TEFA Pakan Ternak POLIJE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    <link rel="stylesheet" href="/upa/style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    <section class="page-header"><div class="page-header-overlay"></div><div class="container"><div class="page-header-content" data-aos="fade-up"><div class="breadcrumb"><a href="/upa/user/index.php"><i class="fas fa-home"></i> Beranda</a><i class="fas fa-chevron-right"></i><span>Jasa Pelleting</span></div><h1>Jasa <span>Pelleting</span></h1><p>Layanan pembuatan pakan bentuk pellet dengan mesin pellet mill profesional.</p></div></div></section>
    <section class="registration"><div class="container"><div class="registration-wrapper">
        <div class="reg-info" data-aos="fade-right">
            <span class="section-tag">Jasa Pelleting</span>
            <h2 class="section-title">Pembuatan <span>Pakan Pellet</span></h2>
            <p>Ubah campuran pakan Anda menjadi bentuk pellet yang padat, mudah disimpan, dan mengurangi pembuangan pakan oleh ternak.</p>
            <div class="reg-benefits">
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-cogs"></i></div><div><strong>Pellet Mill Pro</strong><p>Mesin pelleting kapasitas besar</p></div></div>
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-ruler"></i></div><div><strong>Ukuran Variabel</strong><p>Diameter 3mm - 10mm</p></div></div>
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-weight-hanging"></i></div><div><strong>Min. 100 kg</strong><p>Minimum order pelleting</p></div></div>
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-fire"></i></div><div><strong>Dryer Included</strong><p>Termasuk pengeringan pellet</p></div></div>
            </div>
        </div>
        <div class="reg-form-wrap" data-aos="fade-left">
            <form class="reg-form" id="pelletingForm" onsubmit="handleLayananSubmit(event, 'Jasa Pelleting')">
                <div class="form-row">
                    <div class="form-group"><label for="p-nama"><i class="fas fa-user"></i> Nama Lengkap</label><input type="text" id="p-nama" name="nama" placeholder="Nama lengkap" required></div>
                    <div class="form-group"><label for="p-telepon"><i class="fas fa-phone"></i> No. WhatsApp</label><input type="tel" id="p-telepon" name="telepon" placeholder="08xxxxxxxxxx" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label for="p-ternak"><i class="fas fa-paw"></i> Untuk Ternak</label><select id="p-ternak" name="ternak" required><option value="" disabled selected>-- Pilih --</option><option value="Sapi">Sapi</option><option value="Kambing">Kambing</option><option value="Domba">Domba</option><option value="Unggas">Unggas</option><option value="Lainnya">Lainnya</option></select></div>
                    <div class="form-group"><label for="p-jumlah"><i class="fas fa-weight-hanging"></i> Jumlah (kg)</label><input type="number" id="p-jumlah" name="jumlah" placeholder="Min. 100 kg" min="100" required></div>
                </div>
                <div class="form-group"><label for="p-diameter"><i class="fas fa-ruler"></i> Diameter Pellet</label><select id="p-diameter" name="diameter" required><option value="" disabled selected>-- Pilih --</option><option value="3mm (unggas)">3mm (unggas)</option><option value="5mm (kambing/domba)">5mm (kambing/domba)</option><option value="8mm (sapi)">8mm (sapi)</option><option value="10mm (sapi besar)">10mm (sapi besar)</option><option value="Sesuai rekomendasi">Sesuai rekomendasi</option></select></div>
                <div class="form-group full-width"><label for="p-catatan"><i class="fas fa-comment-dots"></i> Catatan</label><textarea id="p-catatan" name="catatan" rows="3" placeholder="Bahan yang sudah disiapkan, formula, dll..."></textarea></div>
                <button type="submit" class="btn btn-primary btn-submit btn-wa-submit"><i class="fab fa-whatsapp"></i><span>Pesan Jasa via WhatsApp</span></button>
            </form>
        </div>
    </div></div></section>
    <?php include 'footer.php'; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script src="/upa/script.js"></script>
</body>
</html>
