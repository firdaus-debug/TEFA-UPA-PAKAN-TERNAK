<?php $activePage = 'eduwisata'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Pendaftaran Eduwisata Paket Mahasiswa - TEFA Pakan Ternak Politeknik Negeri Jember.">
    <title>Daftar Paket Mahasiswa - TEFA Pakan Ternak POLIJE</title>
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
                <div class="breadcrumb"><a href="/upa/user/index.php"><i class="fas fa-home"></i> Beranda</a><i class="fas fa-chevron-right"></i><a href="/upa/user/eduwisata.php">Eduwisata</a><i class="fas fa-chevron-right"></i><span>Paket Mahasiswa</span></div>
                <h1>Daftar <span>Paket Mahasiswa</span></h1>
                <p>Formulir pendaftaran program Eduwisata untuk rombongan mahasiswa perguruan tinggi.</p>
            </div>
        </div>
    </section>

    <section class="registration">
        <div class="container">
            <div class="registration-wrapper">
                <div class="reg-info" data-aos="fade-right">
                    <span class="section-tag">Paket Mahasiswa</span>
                    <h2 class="section-title">Pendaftaran <span>Eduwisata</span></h2>
                    <p>Isi formulir di bawah ini untuk mendaftarkan rombongan universitas Anda. Setelah mengisi form, data akan langsung terkirim melalui WhatsApp ke admin untuk konfirmasi.</p>
                    <div class="reg-benefits">
                        <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-university"></i></div><div><strong>Untuk Perguruan Tinggi</strong><p>Universitas, Politeknik, Institut se-Indonesia</p></div></div>
                        <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-users"></i></div><div><strong>Min. 15 Orang</strong><p>Minimum peserta per rombongan</p></div></div>
                        <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-clock"></i></div><div><strong>Full Day (± 8 Jam)</strong><p>Program komprehensif dan mendalam</p></div></div>
                        <div class="benefit-item"><div class="benefit-icon"><i class="fas fa-flask"></i></div><div><strong>Praktik & Laboratorium</strong><p>Analisis pakan langsung di lab</p></div></div>
                    </div>
                </div>
                <div class="reg-form-wrap" data-aos="fade-left">
                    <form class="reg-form" id="eduFormMahasiswa" onsubmit="handleEduwisataSubmit(event, 'Paket Mahasiswa')">
                        <div class="form-row">
                            <div class="form-group"><label for="mhs-nama"><i class="fas fa-user"></i> Nama Penanggung Jawab</label><input type="text" id="mhs-nama" name="nama" placeholder="Nama dosen/koordinator" required></div>
                            <div class="form-group"><label for="mhs-telepon"><i class="fas fa-phone"></i> No. WhatsApp</label><input type="tel" id="mhs-telepon" name="telepon" placeholder="08xxxxxxxxxx" required></div>
                        </div>
                        <div class="form-group"><label for="mhs-universitas"><i class="fas fa-university"></i> Asal Universitas / Perguruan Tinggi</label><input type="text" id="mhs-universitas" name="universitas" placeholder="Nama universitas lengkap" required></div>
                        <div class="form-row">
                            <div class="form-group"><label for="mhs-prodi"><i class="fas fa-book"></i> Program Studi / Fakultas</label><input type="text" id="mhs-prodi" name="prodi" placeholder="Contoh: Peternakan" required></div>
                            <div class="form-group"><label for="mhs-jumlah"><i class="fas fa-users"></i> Jumlah Peserta</label><input type="number" id="mhs-jumlah" name="jumlah" placeholder="Min. 15" min="15" required></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group"><label for="mhs-tanggal"><i class="fas fa-calendar"></i> Tanggal Kunjungan</label><input type="date" id="mhs-tanggal" name="tanggal" required></div>
                            <div class="form-group"><label for="mhs-waktu"><i class="fas fa-clock"></i> Waktu Kunjungan</label><select id="mhs-waktu" name="waktu" required><option value="" disabled selected>-- Pilih Waktu --</option><option value="Full Day (08:00-16:00)">Full Day (08:00 - 16:00)</option><option value="Pagi (08:00-12:00)">Pagi (08:00 - 12:00)</option><option value="Siang (12:00-16:00)">Siang (12:00 - 16:00)</option></select></div>
                        </div>
                        <div class="form-group full-width"><label for="mhs-tujuan"><i class="fas fa-bullseye"></i> Tujuan Kunjungan</label><textarea id="mhs-tujuan" name="tujuan" rows="3" placeholder="Contoh: Studi banding, praktik lapang..." required></textarea></div>
                        <div class="form-group full-width"><label for="mhs-pesan"><i class="fas fa-comment"></i> Pesan Tambahan (Opsional)</label><textarea id="mhs-pesan" name="pesan" rows="3" placeholder="Catatan tambahan..."></textarea></div>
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
        