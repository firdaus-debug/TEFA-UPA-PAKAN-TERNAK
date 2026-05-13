<?php $activePage = 'eduwisata'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Pendaftaran Eduwisata Paket Pelajar - TEFA Pakan Ternak Politeknik Negeri Jember.">
    <title>Daftar Paket Pelajar - TEFA Pakan Ternak POLIJE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    <link rel="stylesheet" href="/upa/style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <section class="page-header page-header-edu">
        <div class="page-header-overlay"></div>
        <div class="container">
            <div class="page-header-content" data-aos="fade-up">
                <div class="breadcrumb"><a href="/upa/user/index.php"><i class="fas fa-home"></i> Beranda</a><i class="fas fa-chevron-right"></i><a href="/upa/user/eduwisata.php">Eduwisata</a><i class="fas fa-chevron-right"></i><span>Paket Pelajar</span></div>
                <h1>Daftar <span>Paket Pelajar</span></h1>
                <p>Formulir pendaftaran program Eduwisata untuk rombongan SD, SMP, SMA, dan SMK.</p>
            </div>
        </div>
    </section>

    <section class="registration">
        <div class="container">
            <div class="registration-wrapper">
                <div class="reg-info" data-aos="fade-right">
                    <span class="section-tag">Paket Pelajar</span>
                    <h2 class="section-title">Pendaftaran <span>Eduwisata</span></h2>
                    <p>Isi formulir di bawah ini untuk mendaftarkan rombongan sekolah Anda. Setelah mengisi form, data akan langsung terkirim melalui WhatsApp ke admin untuk konfirmasi.</p>
                    <div class="reg-benefits">
                        <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-school"></i></div><div><strong>Untuk Rombongan Sekolah</strong><p>SD, SMP, SMA, SMK se-Indonesia</p></div></div>
                        <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-users"></i></div><div><strong>Min. 20 Orang</strong><p>Minimum peserta per rombongan</p></div></div>
                        <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-clock"></i></div><div><strong>Durasi ± 4 Jam</strong><p>Program padat dan menyenangkan</p></div></div>
                        <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-certificate"></i></div><div><strong>Sertifikat Peserta</strong><p>Setiap peserta mendapat sertifikat</p></div></div>
                    </div>
                </div>
                <div class="reg-form-wrap" data-aos="fade-left">
                    <form class="reg-form" id="eduFormPelajar" onsubmit="handleEduwisataSubmit(event, 'Paket Pelajar')">
                        <div class="form-row">
                            <div class="form-group"><label for="pelajar-nama"><i class="fas fa-user"></i> Nama Penanggung Jawab</label><input type="text" id="pelajar-nama" name="nama" placeholder="Nama guru/pembimbing" required></div>
                            <div class="form-group"><label for="pelajar-telepon"><i class="fas fa-phone"></i> No. WhatsApp</label><input type="tel" id="pelajar-telepon" name="telepon" placeholder="08xxxxxxxxxx" required></div>
                        </div>
                        <div class="form-group"><label for="pelajar-sekolah"><i class="fas fa-school"></i> Asal Sekolah</label><input type="text" id="pelajar-sekolah" name="sekolah" placeholder="Nama sekolah lengkap (cth: SMAN 1 Jember)" required></div>
                        <div class="form-row">
                            <div class="form-group"><label for="pelajar-jenjang"><i class="fas fa-layer-group"></i> Jenjang</label><select id="pelajar-jenjang" name="jenjang" required><option value="" disabled selected>-- Pilih Jenjang --</option><option value="SD">SD</option><option value="SMP">SMP</option><option value="SMA">SMA</option><option value="SMK">SMK</option></select></div>
                            <div class="form-group"><label for="pelajar-jumlah"><i class="fas fa-users"></i> Jumlah Peserta</label><input type="number" id="pelajar-jumlah" name="jumlah" placeholder="Min. 20" min="20" required></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label for="pelajar-tanggal"><i class="fas fa-calendar"></i> Tanggal Kunjungan</label><input type="date" id="pelajar-tanggal" name="tanggal" required></div>
                            <div class="form-group"><label for="pelajar-waktu"><i class="fas fa-clock"></i> Waktu Kunjungan</label><select id="pelajar-waktu" name="waktu" required><option value="" disabled selected>-- Pilih Waktu --</option><option value="Pagi (08:00-12:00)">Pagi (08:00 - 12:00)</option><option value="Siang (12:00-16:00)">Siang (12:00 - 16:00)</option></select></div>
                        </div>
                        <div class="form-group full-width"><label for="pelajar-pesan"><i class="fas fa-comment"></i> Pesan Tambahan (Opsional)</label><textarea id="pelajar-pesan" name="pesan" rows="3" placeholder="Catatan tambahan..."></textarea></div>
                        <button type="submit" class="btn btn-primary btn-submit btn-wa-submit"><i class="fab fa-whatsapp"></i><span>Kirim Pendaftaran via WhatsApp</span></button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script src="/upa/script.js"></script>
</body>
</html>
