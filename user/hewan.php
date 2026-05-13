<?php $activePage = 'hewan'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Hewan Ternak TEFA Politeknik Negeri Jember - Kambing dan Domba berkualitas dengan sistem grading A-D.">
    <title>Hewan Ternak - TEFA Pakan Ternak POLIJE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    <link rel="stylesheet" href="/upa/style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <section class="page-header page-header-hewan">
        <div class="page-header-overlay"></div>
        <div class="container">
            <div class="page-header-content" data-aos="fade-up">
                <div class="breadcrumb"><a href="/upa/user/index.php"><i class="fas fa-home"></i> Beranda</a><i class="fas fa-chevron-right"></i><span>Hewan Ternak</span></div>
                <h1>Hewan <span>Ternak</span></h1>
                <p>Kambing dan Domba berkualitas hasil perawatan intensif tim TEFA. Setiap hewan dinilai dengan sistem grading A hingga D.</p>
            </div>
        </div>
    </section>

    <section class="grade-legend-section">
        <div class="container">
            <div class="grade-legend" data-aos="fade-up">
                <h3><i class="fas fa-star"></i> Sistem Grading Hewan Ternak</h3>
                <p class="grade-legend-desc">Setiap hewan ternak kami dinilai berdasarkan kondisi fisik, kesehatan, dan potensi produksi</p>
                <div class="grade-items">
                    <div class="grade-item grade-a"><div class="grade-badge">A</div><div class="grade-info"><strong>Super Premium</strong><span>Kondisi fisik sempurna, genetik unggulan, bobot ideal, bebas penyakit</span></div></div>
                    <div class="grade-item grade-b"><div class="grade-badge">B</div><div class="grade-info"><strong>Premium</strong><span>Kondisi fisik sangat baik, genetik baik, bobot di atas rata-rata</span></div></div>
                    <div class="grade-item grade-c"><div class="grade-badge">C</div><div class="grade-info"><strong>Standar</strong><span>Kondisi fisik baik, genetik standar, bobot rata-rata, sehat</span></div></div>
                    <div class="grade-item grade-d"><div class="grade-badge">D</div><div class="grade-info"><strong>Ekonomis</strong><span>Kondisi fisik cukup, cocok untuk pemeliharaan dasar atau bibit awal</span></div></div>
                </div>
            </div>
        </div>
    </section>

    <section class="livestock-section">
        <div class="container">
            <div class="filter-tabs" data-aos="fade-up">
                <button class="filter-btn active" data-filter="all">Semua</button>
                <button class="filter-btn" data-filter="kambing">Kambing</button>
                <button class="filter-btn" data-filter="domba">Domba</button>
            </div>
            <div class="livestock-grid">
                <!-- KAMBING ETAWA -->
                <div class="livestock-card" data-category="kambing" data-aos="fade-up" data-aos-delay="100">
                    <div class="livestock-image"><img src="/upa/images/Kambing Etawa.png" alt="Kambing Etawa" onerror="this.parentElement.classList.add('placeholder-active');"><div class="img-placeholder"><i class="fas fa-image"></i><span>Foto Kambing</span></div><div class="livestock-type-badge kambing-badge">Kambing</div></div>
                    <div class="livestock-info">
                        <h3>Kambing Etawa (PE)</h3>
                        <p class="livestock-desc">Kambing peranakan Etawa penghasil susu berkualitas tinggi dengan postur tubuh besar dan telinga panjang khas.</p>
                        <div class="grade-table-section"><h4><i class="fas fa-chart-bar"></i> Spesifikasi per Grade</h4><table class="grade-table"><thead><tr><th>Grade</th><th>Bobot (kg)</th><th>Umur</th><th>Kondisi</th></tr></thead><tbody><tr><td><span class="grade-cell grade-a">A</span></td><td>80 - 120</td><td>2 - 3 tahun</td><td>Produksi susu 2+ liter/hari</td></tr><tr><td><span class="grade-cell grade-b">B</span></td><td>60 - 80</td><td>1.5 - 2.5 tahun</td><td>Produksi susu 1-2 liter/hari</td></tr><tr><td><span class="grade-cell grade-c">C</span></td><td>40 - 60</td><td>1 - 2 tahun</td><td>Postur standar, sehat</td></tr><tr><td><span class="grade-cell grade-d">D</span></td><td>20 - 40</td><td>4 - 12 bulan</td><td>Bibit muda</td></tr></tbody></table></div>
                        <a href="/upa/user/pesan.php" class="btn btn-sm btn-primary"><span>Pesan Sekarang</span><i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>

                <!-- KAMBING KACANG -->
                <div class="livestock-card" data-category="kambing" data-aos="fade-up" data-aos-delay="200">
                    <div class="livestock-image"><img src="/upa/images/Kambing Kacang.png" alt="Kambing Kacang" onerror="this.parentElement.classList.add('placeholder-active');"><div class="img-placeholder"><i class="fas fa-image"></i><span>Foto Kambing</span></div><div class="livestock-type-badge kambing-badge">Kambing</div></div>
                    <div class="livestock-info">
                        <h3>Kambing Kacang</h3>
                        <p class="livestock-desc">Kambing lokal Indonesia berukuran kecil yang sangat adaptif, subur, dan cocok untuk peternakan rakyat.</p>
                        <div class="grade-table-section"><h4><i class="fas fa-chart-bar"></i> Spesifikasi per Grade</h4><table class="grade-table"><thead><tr><th>Grade</th><th>Bobot (kg)</th><th>Umur</th><th>Kondisi</th></tr></thead><tbody><tr><td><span class="grade-cell grade-a">A</span></td><td>30 - 40</td><td>1.5 - 2 tahun</td><td>Gemuk ideal, bulunya rapi</td></tr><tr><td><span class="grade-cell grade-b">B</span></td><td>25 - 30</td><td>1 - 1.5 tahun</td><td>Postur bagus, sehat</td></tr><tr><td><span class="grade-cell grade-c">C</span></td><td>18 - 25</td><td>8 - 12 bulan</td><td>Postur standar</td></tr><tr><td><span class="grade-cell grade-d">D</span></td><td>10 - 18</td><td>3 - 8 bulan</td><td>Cempe siap pelihara</td></tr></tbody></table></div>
                        <a href="/upa/user/pesan.php" class="btn btn-sm btn-primary"><span>Pesan Sekarang</span><i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>

                <!-- DOMBA GARUT -->
                <div class="livestock-card" data-category="domba" data-aos="fade-up" data-aos-delay="100">
                    <div class="livestock-image"><img src="/upa/images/Domba Garut.png" alt="Domba Garut" onerror="this.parentElement.classList.add('placeholder-active');"><div class="img-placeholder"><i class="fas fa-image"></i><span>Foto Domba</span></div><div class="livestock-type-badge domba-badge">Domba</div></div>
                    <div class="livestock-info">
                        <h3>Domba Garut</h3>
                        <p class="livestock-desc">Domba asli Garut dengan tanduk besar melingkar yang khas. Dikenal tangguh dan bernilai tinggi.</p>
                        <div class="grade-table-section"><h4><i class="fas fa-chart-bar"></i> Spesifikasi per Grade</h4><table class="grade-table"><thead><tr><th>Grade</th><th>Bobot (kg)</th><th>Umur</th><th>Kondisi</th></tr></thead><tbody><tr><td><span class="grade-cell grade-a">A</span></td><td>60 - 90</td><td>2 - 3 tahun</td><td>Tanduk besar, postur gagah</td></tr><tr><td><span class="grade-cell grade-b">B</span></td><td>45 - 60</td><td>1.5 - 2 tahun</td><td>Tanduk baik, gemuk</td></tr><tr><td><span class="grade-cell grade-c">C</span></td><td>30 - 45</td><td>1 - 1.5 tahun</td><td>Postur standar, sehat</td></tr><tr><td><span class="grade-cell grade-d">D</span></td><td>15 - 30</td><td>4 - 12 bulan</td><td>Bibit muda berkualitas</td></tr></tbody></table></div>
                        <a href="/upa/user/pesan.php" class="btn btn-sm btn-primary"><span>Pesan Sekarang</span><i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>

                <!-- DOMBA EKOR TIPIS -->
                <div class="livestock-card" data-category="domba" data-aos="fade-up" data-aos-delay="200">
                    <div class="livestock-image"><img src="/upa/images/Domba Ekor Tipis 2.png" alt="Domba Ekor Tipis" onerror="this.parentElement.classList.add('placeholder-active');"><div class="img-placeholder"><i class="fas fa-image"></i><span>Foto Domba</span></div><div class="livestock-type-badge domba-badge">Domba</div></div>
                    <div class="livestock-info">
                        <h3>Domba Ekor Tipis</h3>
                        <p class="livestock-desc">Domba lokal yang sangat populer untuk Qurban dan Aqiqah. Pertumbuhannya cepat dengan daging berkualitas.</p>
                        <div class="grade-table-section"><h4><i class="fas fa-chart-bar"></i> Spesifikasi per Grade</h4><table class="grade-table"><thead><tr><th>Grade</th><th>Bobot (kg)</th><th>Umur</th><th>Kondisi</th></tr></thead><tbody><tr><td><span class="grade-cell grade-a">A</span></td><td>40 - 55</td><td>1.5 - 2 tahun</td><td>Gemuk ideal, sehat sempurna</td></tr><tr><td><span class="grade-cell grade-b">B</span></td><td>30 - 40</td><td>1 - 1.5 tahun</td><td>Postur baik, sehat</td></tr><tr><td><span class="grade-cell grade-c">C</span></td><td>20 - 30</td><td>8 - 12 bulan</td><td>Postur standar</td></tr><tr><td><span class="grade-cell grade-d">D</span></td><td>10 - 20</td><td>3 - 8 bulan</td><td>Cempe siap pelihara</td></tr></tbody></table></div>
                        <a href="/upa/user/pesan.php" class="btn btn-sm btn-primary"><span>Pesan Sekarang</span><i class="fas fa-arrow-right"></i></a>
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
