<?php $activePage = 'mitra'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Pendaftaran Mitra TEFA Pakan Ternak Politeknik Negeri Jember">
    <title>Pendaftaran Mitra - TEFA Pakan Ternak POLIJE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    <link rel="stylesheet" href="/upa/style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    <section class="page-header"><div class="page-header-overlay"></div><div class="container"><div class="page-header-content" data-aos="fade-up"><div class="breadcrumb"><a href="/upa/user/index.php"><i class="fas fa-home"></i> Beranda</a><i class="fas fa-chevron-right"></i><span>Pendaftaran Mitra</span></div><h1>Pendaftaran <span>Mitra</span></h1><p>Bergabunglah bersama TEFA Pakan Ternak sebagai mitra produksi atau mitra budidaya.</p></div></div></section>

    <section class="order-section">
        <div class="container">
            <div class="order-wrapper">
                <div class="order-form-area" data-aos="fade-up">
                    <div class="order-card">
                        <div class="order-card-header">
                            <div class="order-icon"><i class="fas fa-handshake"></i></div>
                            <h2>Formulir Pendaftaran Mitra</h2>
                            <p>Lengkapi data diri dan informasi usaha Anda</p>
                        </div>
                        <form class="order-form" id="mitraForm" onsubmit="handleMitraSubmit(event)">
                            <div class="form-group"><label for="mitra-jenis"><i class="fas fa-tags"></i> Jenis Kemitraan</label><select id="mitra-jenis" name="jenis" required><option value="" selected>-- Pilih Jenis Kemitraan --</option><option value="Mitra Produksi">Mitra Produksi — Kemitraan dalam produksi pakan ternak</option><option value="Mitra Budidaya">Mitra Budidaya — Kemitraan dalam budidaya ternak</option></select></div>
                            <div class="form-row">
                                <div class="form-group"><label for="mitra-nama"><i class="fas fa-user"></i> Nama Lengkap</label><input type="text" id="mitra-nama" name="nama" placeholder="Masukkan nama lengkap" required></div>
                                <div class="form-group"><label for="mitra-telepon"><i class="fas fa-phone"></i> No. WhatsApp</label><input type="tel" id="mitra-telepon" name="telepon" placeholder="08xxxxxxxxxx" required></div>
                            </div>
                            <div class="form-row">
                                <div class="form-group"><label for="mitra-email"><i class="fas fa-envelope"></i> Email (Opsional)</label><input type="email" id="mitra-email" name="email" placeholder="contoh@email.com"></div>
                                <div class="form-group"><label for="mitra-nik"><i class="fas fa-id-card"></i> NIK / No. KTP</label><input type="text" id="mitra-nik" name="nik" placeholder="Nomor Induk Kependudukan" required></div>
                            </div>
                            <div class="form-group"><label for="mitra-alamat"><i class="fas fa-map-marker-alt"></i> Alamat Lengkap</label><input type="text" id="mitra-alamat" name="alamat" placeholder="Alamat lengkap domisili / lokasi usaha" required></div>
                            <div class="form-row">
                                <div class="form-group"><label for="mitra-usaha"><i class="fas fa-building"></i> Nama Usaha / Peternakan</label><input type="text" id="mitra-usaha" name="usaha" placeholder="Nama peternakan" required></div>
                                <div class="form-group"><label for="mitra-asal"><i class="fas fa-globe"></i> Kota / Kabupaten</label><input type="text" id="mitra-asal" name="asal" placeholder="Cth: Jember, Lumajang" required></div>
                            </div>
                            <div class="form-row">
                                <div class="form-group"><label for="mitra-ternak"><i class="fas fa-paw"></i> Jenis Ternak</label><select id="mitra-ternak" name="ternak" required><option value="">-- Pilih --</option><option value="Sapi Perah">Sapi Perah</option><option value="Sapi Potong">Sapi Potong</option><option value="Kambing">Kambing</option><option value="Domba">Domba</option><option value="Unggas">Unggas</option><option value="Campuran">Campuran</option><option value="Lainnya">Lainnya</option></select></div>
                                <div class="form-group"><label for="mitra-jumlah"><i class="fas fa-sort-numeric-up"></i> Jumlah Ternak (ekor)</label><input type="number" id="mitra-jumlah" name="jumlah_ternak" placeholder="Berapa ekor?" min="1" required></div>
                            </div>
                            <div class="form-group"><label for="mitra-pengalaman"><i class="fas fa-clock"></i> Lama Pengalaman Beternak</label><select id="mitra-pengalaman" name="pengalaman" required><option value="">-- Pilih --</option><option value="Belum ada pengalaman">Pemula</option><option value="1-2 tahun">1-2 tahun</option><option value="3-5 tahun">3-5 tahun</option><option value="5-10 tahun">5-10 tahun</option><option value="Lebih dari 10 tahun">Lebih dari 10 tahun</option></select></div>
                            <div class="form-group"><label for="mitra-motivasi"><i class="fas fa-comment-dots"></i> Motivasi Bergabung</label><textarea id="mitra-motivasi" name="motivasi" rows="4" placeholder="Ceritakan motivasi Anda..." required></textarea></div>
                            <button type="submit" class="btn btn-primary btn-submit btn-wa-submit"><i class="fab fa-whatsapp"></i><span>Daftar Mitra via WhatsApp</span></button>
                        </form>
                    </div>
                </div>
                <div class="order-sidebar" data-aos="fade-up" data-aos-delay="200">
                    <div class="sidebar-card">
                        <h3><i class="fas fa-info-circle"></i> Tentang Kemitraan</h3>
                        <div class="step-list">
                            <div class="step-item"><div class="step-num"><i class="fas fa-industry" style="font-size:0.7rem"></i></div><div><strong>Mitra Produksi</strong><p>Bermitra dalam proses produksi pakan ternak. Anda menyediakan bahan baku atau membantu distribusi produk Super Feed.</p></div></div>
                            <div class="step-item"><div class="step-num"><i class="fas fa-hands-helping" style="font-size:0.7rem"></i></div><div><strong>Mitra Budidaya</strong><p>Bermitra dalam program budidaya ternak dengan pendampingan ahli dan akses pakan berkualitas dari TEFA.</p></div></div>
                        </div>
                    </div>
                    <div class="sidebar-card">
                        <h3><i class="fas fa-gift"></i> Keuntungan Mitra</h3>
                        <div class="step-list">
                            <div class="step-item"><div class="step-num">1</div><div><strong>Harga Khusus</strong><p>Harga spesial untuk semua produk pakan</p></div></div>
                            <div class="step-item"><div class="step-num">2</div><div><strong>Pendampingan Ahli</strong><p>Bimbingan langsung dari tim nutrisionis</p></div></div>
                            <div class="step-item"><div class="step-num">3</div><div><strong>Akses Pakan Custom</strong><p>Prioritas pemesanan pakan custom</p></div></div>
                            <div class="step-item"><div class="step-num">4</div><div><strong>Jaringan Peternakan</strong><p>Tergabung dalam jejaring kemitraan POLIJE</p></div></div>
                        </div>
                    </div>
                    <div class="sidebar-card wa-card">
                        <div class="wa-icon-big"><i class="fab fa-whatsapp"></i></div>
                        <h3>Tanya Informasi Mitra</h3>
                        <p>Ada pertanyaan? Hubungi admin:</p>
                        <a href="https://wa.me/6285274715625" target="_blank" class="btn btn-wa-direct"><i class="fab fa-whatsapp"></i><span>0852-7471-5625</span></a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include 'footer.php'; ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script src="/upa/script.js"></script>
</body>
</html>
