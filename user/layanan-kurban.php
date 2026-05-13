<?php $activePage = 'layanan'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Program Kurban - TEFA Pakan Ternak POLIJE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    <link rel="stylesheet" href="/upa/style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    <section class="page-header"><div class="page-header-overlay"></div><div class="container"><div class="page-header-content" data-aos="fade-up"><div class="breadcrumb"><a href="/upa/user/index.php"><i class="fas fa-home"></i> Beranda</a><i class="fas fa-chevron-right"></i><span>Program Kurban</span></div><h1>Program <span>Kurban & Aqiqah</span></h1><p>Penitipan domba untuk persiapan Qurban dan Aqiqah dengan pakan berkualitas.</p></div></div></section>
    <section class="registration"><div class="container"><div class="registration-wrapper">
        <div class="reg-info" data-aos="fade-right">
            <span class="section-tag">Program Kurban</span>
            <h2 class="section-title">Penitipan <span>Domba Kurban</span></h2>
            <p>Titipkan domba kurban atau aqiqah Anda di peternakan TEFA. Domba akan dirawat dengan pakan berkualitas Super Feed sehingga sehat dan gemuk saat hari H.</p>
            <div class="reg-benefits">
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-mosque"></i></div><div><strong>Qurban & Aqiqah</strong><p>Domba sehat berkualitas</p></div></div>
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-utensils"></i></div><div><strong>Pakan Super Feed</strong><p>Pakan premium setiap hari</p></div></div>
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-stethoscope"></i></div><div><strong>Kesehatan Terjaga</strong><p>Pemeriksaan rutin oleh ahli</p></div></div>
                <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-certificate"></i></div><div><strong>Sertifikat Sehat</strong><p>Dilengkapi surat kesehatan</p></div></div>
            </div>
        </div>
        <div class="reg-form-wrap" data-aos="fade-left">
            <form class="reg-form" id="kurbanForm" onsubmit="handleLayananSubmit(event, 'Program Kurban - Penitipan Domba')">
                <div class="form-row">
                    <div class="form-group"><label for="kb-nama"><i class="fas fa-user"></i> Nama Lengkap</label><input type="text" id="kb-nama" name="nama" placeholder="Nama lengkap" required></div>
                    <div class="form-group"><label for="kb-telepon"><i class="fas fa-phone"></i> No. WhatsApp</label><input type="tel" id="kb-telepon" name="telepon" placeholder="08xxxxxxxxxx" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label for="kb-jenis"><i class="fas fa-tags"></i> Jenis Program</label><select id="kb-jenis" name="jenis" required><option value="" disabled selected>-- Pilih --</option><option value="Qurban">Qurban</option><option value="Aqiqah Laki-laki">Aqiqah Laki-laki (2 ekor)</option><option value="Aqiqah Perempuan">Aqiqah Perempuan (1 ekor)</option></select></div>
                    <div class="form-group"><label for="kb-jumlah"><i class="fas fa-sort-numeric-up"></i> Jumlah Domba</label><input type="number" id="kb-jumlah" name="jumlah" placeholder="Jumlah ekor" min="1" required></div>
                </div>
                <div class="form-group"><label for="kb-tanggal"><i class="fas fa-calendar"></i> Tanggal Pengambilan / Pemotongan</label><input type="date" id="kb-tanggal" name="tanggal" required></div>
                <div class="form-group full-width"><label for="kb-catatan"><i class="fas fa-comment-dots"></i> Catatan</label><textarea id="kb-catatan" name="catatan" rows="3" placeholder="Catatan tambahan, spesifikasi domba, dll..."></textarea></div>
                <button type="submit" class="btn btn-primary btn-submit btn-wa-submit"><i class="fab fa-whatsapp"></i><span>Daftar via WhatsApp</span></button>
            </form>
        </div>
    </div></div></section>
    <?php include 'footer.php'; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script src="/upa/script.js"></script>
</body>
</html>
