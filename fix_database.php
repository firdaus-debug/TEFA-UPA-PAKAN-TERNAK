<?php
// ============================================================
// FIX DATABASE SCRIPT - TEFA UPA
// Jalankan sekali untuk memperbaiki tabel yang corrupt/missing
// Akses: http://localhost/upa/fix_database.php
// HAPUS file ini setelah selesai!
// ============================================================

$host     = '127.0.0.1';
$port     = '3309';
$dbname   = 'tefa_upa';
$username = 'root';
$password = '';

$log = [];
$success = true;

function logMsg(&$log, $msg, $type = 'info') {
    $log[] = ['msg' => $msg, 'type' => $type];
}

try {
    // Koneksi tanpa database dulu
    $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    logMsg($log, "✅ Koneksi ke MySQL berhasil (port $port)");

    // Buat/pilih database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbname`");
    logMsg($log, "✅ Database '$dbname' siap digunakan");

    // Cek tabel yang ada
    $existingTables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    logMsg($log, "📋 Tabel yang ditemukan: " . (count($existingTables) ? implode(', ', $existingTables) : 'KOSONG'));

    // Matikan FK check sementara
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    // DROP semua tabel dengan urutan yang benar (child dulu, baru parent)
    $tablesToDrop = [
        'dokumentasi', 'detail_transaksi', 'transaksi', 'stok_produk',
        'produksi', 'stok_bahan', 'produk', 'mitra', 'layanan', 'users'
    ];

    foreach ($tablesToDrop as $tbl) {
        try {
            // Cek apakah tabel ada dulu
            $exists = $pdo->query("SHOW TABLES LIKE '$tbl'")->rowCount();
            if ($exists) {
                // Coba DISCARD TABLESPACE dulu untuk handle error 1813
                try {
                    $pdo->exec("ALTER TABLE `$tbl` DISCARD TABLESPACE");
                    logMsg($log, "♻️  DISCARD TABLESPACE $tbl");
                } catch (Exception $e2) {
                    // Abaikan error discard, lanjut drop
                }
            }
            $pdo->exec("DROP TABLE IF EXISTS `$tbl`");
            logMsg($log, "🗑️  DROP TABLE $tbl berhasil");
        } catch (Exception $e) {
            logMsg($log, "⚠️  Gagal drop $tbl: " . $e->getMessage(), 'warn');
            // Coba force drop dengan recreate kosong dulu
            try {
                $pdo->exec("CREATE TABLE IF NOT EXISTS `$tbl` (id INT) ENGINE=InnoDB");
                $pdo->exec("DROP TABLE IF EXISTS `$tbl`");
                logMsg($log, "🔄  Force drop $tbl berhasil");
            } catch (Exception $e3) {
                logMsg($log, "❌  Force drop $tbl gagal: " . $e3->getMessage(), 'error');
            }
        }
    }

    // Nyalakan kembali FK check
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    // ========================
    // BUAT ULANG SEMUA TABEL
    // ========================

    $pdo->exec("
        CREATE TABLE users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin','manager','user') NOT NULL DEFAULT 'user',
            telepon VARCHAR(20),
            alamat TEXT,
            foto VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    logMsg($log, "✅ Tabel 'users' dibuat");

    $pdo->exec("
        CREATE TABLE produk (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(150) NOT NULL,
            kategori ENUM('sapi_perah','sapi_potong','ayam_layer','ayam_broiler','domba_kambing','unggas_hobi') NOT NULL,
            harga DECIMAL(12,2) NOT NULL DEFAULT 0,
            kandungan_nutrisi TEXT,
            bentuk_pakan VARCHAR(100),
            deskripsi TEXT,
            peruntukan VARCHAR(200),
            foto VARCHAR(255) DEFAULT NULL,
            stok DECIMAL(12,2) NOT NULL DEFAULT 0,
            satuan VARCHAR(20) DEFAULT 'kg',
            status ENUM('aktif','nonaktif') DEFAULT 'aktif',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    logMsg($log, "✅ Tabel 'produk' dibuat");

    $pdo->exec("
        CREATE TABLE stok_bahan (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama_bahan VARCHAR(150) NOT NULL,
            jumlah DECIMAL(12,2) NOT NULL DEFAULT 0,
            satuan VARCHAR(20) DEFAULT 'kg',
            harga_per_satuan DECIMAL(12,2) DEFAULT 0,
            supplier VARCHAR(200),
            tanggal_masuk DATE,
            keterangan TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    logMsg($log, "✅ Tabel 'stok_bahan' dibuat");

    $pdo->exec("
        CREATE TABLE produksi (
            id INT AUTO_INCREMENT PRIMARY KEY,
            id_produk INT NOT NULL,
            tanggal_produksi DATE NOT NULL,
            jumlah_produksi DECIMAL(12,2) NOT NULL,
            bahan_digunakan TEXT,
            catatan TEXT,
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_produk) REFERENCES produk(id) ON DELETE CASCADE,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    logMsg($log, "✅ Tabel 'produksi' dibuat");

    $pdo->exec("
        CREATE TABLE stok_produk (
            id INT AUTO_INCREMENT PRIMARY KEY,
            id_produk INT NOT NULL,
            jenis ENUM('masuk','keluar') NOT NULL,
            jumlah DECIMAL(12,2) NOT NULL,
            keterangan VARCHAR(255),
            tanggal DATE NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_produk) REFERENCES produk(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    logMsg($log, "✅ Tabel 'stok_produk' dibuat");

    $pdo->exec("
        CREATE TABLE transaksi (
            id INT AUTO_INCREMENT PRIMARY KEY,
            kode_transaksi VARCHAR(50) NOT NULL UNIQUE,
            id_user INT,
            nama_pemesan VARCHAR(150) NOT NULL,
            telepon VARCHAR(20) NOT NULL,
            alamat TEXT NOT NULL,
            metode_pengiriman ENUM('cod','ambil_sendiri') DEFAULT 'cod',
            total_harga DECIMAL(14,2) NOT NULL DEFAULT 0,
            status ENUM('pending','diproses','dikirim','selesai','dibatalkan') DEFAULT 'pending',
            bukti_pembayaran VARCHAR(255) DEFAULT NULL,
            catatan TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    logMsg($log, "✅ Tabel 'transaksi' dibuat");

    $pdo->exec("
        CREATE TABLE detail_transaksi (
            id INT AUTO_INCREMENT PRIMARY KEY,
            id_transaksi INT NOT NULL,
            id_produk INT NOT NULL,
            jumlah DECIMAL(12,2) NOT NULL,
            harga_satuan DECIMAL(12,2) NOT NULL,
            subtotal DECIMAL(14,2) NOT NULL,
            FOREIGN KEY (id_transaksi) REFERENCES transaksi(id) ON DELETE CASCADE,
            FOREIGN KEY (id_produk) REFERENCES produk(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    logMsg($log, "✅ Tabel 'detail_transaksi' dibuat");

    $pdo->exec("
        CREATE TABLE mitra (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama_kelompok VARCHAR(200) NOT NULL,
            jenis_ternak VARCHAR(150),
            kontak VARCHAR(100),
            lokasi TEXT,
            keterangan TEXT,
            status ENUM('aktif','nonaktif') DEFAULT 'aktif',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    logMsg($log, "✅ Tabel 'mitra' dibuat");

    $pdo->exec("
        CREATE TABLE layanan (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama_layanan VARCHAR(200) NOT NULL,
            kategori ENUM('konsultasi','jasa_pengolahan','eduwisata','kurban','penjualan') NOT NULL,
            deskripsi TEXT,
            harga DECIMAL(12,2) DEFAULT 0,
            icon VARCHAR(50),
            status ENUM('aktif','nonaktif') DEFAULT 'aktif',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    logMsg($log, "✅ Tabel 'layanan' dibuat");

    $pdo->exec("
        CREATE TABLE dokumentasi (
            id INT AUTO_INCREMENT PRIMARY KEY,
            judul VARCHAR(200) NOT NULL,
            kategori ENUM('kegiatan','transaksi','produksi','lainnya') DEFAULT 'kegiatan',
            file_path VARCHAR(255) NOT NULL,
            deskripsi TEXT,
            uploaded_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    logMsg($log, "✅ Tabel 'dokumentasi' dibuat");

    // ========================
    // INSERT DATA AWAL
    // ========================

    // Password hash untuk 'password'
    $hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, role, telepon) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute(['Administrator', 'admin@tefa.ac.id', $hash, 'admin', '085274715625']);
    $stmt->execute(['Manager TEFA', 'manager@tefa.ac.id', $hash, 'manager', '081234567891']);
    $stmt->execute(['User Demo', 'user@tefa.ac.id', $hash, 'user', '081234567890']);
    logMsg($log, "✅ Data users (admin, manager, user) berhasil diinsert");

    $pdo->exec("INSERT INTO produk (nama, kategori, harga, kandungan_nutrisi, bentuk_pakan, deskripsi, peruntukan, stok, satuan) VALUES
        ('Super Feed Sapi Perah Premium', 'sapi_perah', 185000, 'Protein: 18%, Lemak: 5%, Serat Kasar: 12%, Kalsium: 1.2%, Fosfor: 0.8%', 'Pellet', 'Pakan konsentrat sapi perah dengan formulasi khusus untuk meningkatkan produksi susu.', 'Sapi Perah Laktasi', 500, 'kg'),
        ('Super Feed Sapi Potong Starter', 'sapi_potong', 165000, 'Protein: 16%, Lemak: 4%, Serat Kasar: 14%, TDN: 72%', 'Crumble', 'Pakan starter untuk sapi potong fase pertumbuhan awal.', 'Sapi Potong Fase Starter', 350, 'kg'),
        ('Super Feed Ayam Layer Pro', 'ayam_layer', 210000, 'Protein: 17%, Lemak: 4.5%, Serat Kasar: 7%, Kalsium: 3.5%', 'Fine Crumble', 'Pakan ayam petelur fase produksi dengan kandungan kalsium tinggi.', 'Ayam Layer Fase Produksi', 800, 'kg'),
        ('Super Feed Broiler Finisher', 'ayam_broiler', 195000, 'Protein: 20%, Lemak: 6%, Serat Kasar: 5%, ME: 3100 kcal/kg', 'Pellet', 'Pakan broiler fase finisher untuk pertumbuhan maksimal.', 'Ayam Broiler 22-35 Hari', 600, 'kg'),
        ('Super Feed Domba Penggemukan', 'domba_kambing', 155000, 'Protein: 14%, Lemak: 3.5%, Serat Kasar: 18%, TDN: 68%', 'Mash', 'Pakan konsentrat domba/kambing untuk penggemukan intensif.', 'Domba & Kambing Penggemukan', 250, 'kg'),
        ('Super Feed Unggas Hobi Custom', 'unggas_hobi', 225000, 'Protein: 15-22% (custom), Lemak: 3-6%', 'Custom (Pellet/Crumble)', 'Pakan custom untuk unggas hobi dengan formulasi sesuai permintaan.', 'Unggas Hobi (Custom)', 150, 'kg')
    ");
    logMsg($log, "✅ Data produk (6 item) berhasil diinsert");

    $pdo->exec("INSERT INTO mitra (nama_kelompok, jenis_ternak, kontak, lokasi, keterangan) VALUES
        ('Kelompok Ternak Makmur Jaya', 'Sapi Perah', '081234567001', 'Kec. Sumbersari, Kab. Jember', 'Mitra aktif sejak 2023'),
        ('Kelompok Ternak Sejahtera', 'Sapi Potong', '081234567002', 'Kec. Patrang, Kab. Jember', 'Mitra aktif sejak 2024'),
        ('Kelompok Ternak Berkah Mandiri', 'Domba/Kambing', '081234567003', 'Kec. Kaliwates, Kab. Jember', 'Mitra aktif sejak 2023'),
        ('Kelompok Peternak Unggas Bersatu', 'Ayam Layer & Broiler', '081234567004', 'Kec. Ajung, Kab. Jember', 'Mitra aktif sejak 2024')
    ");
    logMsg($log, "✅ Data mitra (4 item) berhasil diinsert");

    $pdo->exec("INSERT INTO layanan (nama_layanan, kategori, deskripsi, icon) VALUES
        ('Konsultasi Peternak', 'konsultasi', 'Layanan konsultasi profesional seputar peternakan dan nutrisi pakan ternak.', 'fas fa-comments'),
        ('Jasa Mixing Pakan', 'jasa_pengolahan', 'Layanan pencampuran bahan pakan sesuai formulasi yang diinginkan pelanggan.', 'fas fa-blender'),
        ('Jasa Grinding', 'jasa_pengolahan', 'Layanan penggilingan bahan baku pakan menjadi ukuran partikel yang diinginkan.', 'fas fa-cogs'),
        ('Jasa Pelleting', 'jasa_pengolahan', 'Layanan pembuatan pakan bentuk pellet dengan mesin pelleting modern.', 'fas fa-industry'),
        ('Eduwisata Peternakan', 'eduwisata', 'Program wisata edukasi peternakan dan pengolahan pakan.', 'fas fa-graduation-cap'),
        ('Program Kurban - Penitipan Domba', 'kurban', 'Program penitipan domba/kambing untuk kebutuhan kurban.', 'fas fa-mosque'),
        ('Penjualan Telur & Susu', 'penjualan', 'Penjualan telur ayam dan susu sapi segar hasil produksi peternakan TEFA.', 'fas fa-egg')
    ");
    logMsg($log, "✅ Data layanan (7 item) berhasil diinsert");

    $pdo->exec("INSERT INTO stok_bahan (nama_bahan, jumlah, satuan, harga_per_satuan, supplier, tanggal_masuk, keterangan) VALUES
        ('Jagung Giling', 2000, 'kg', 5500, 'CV. Tani Makmur', '2026-03-01', 'Jagung lokal kualitas baik'),
        ('Bungkil Kedelai', 1500, 'kg', 9000, 'PT. Sumber Protein', '2026-03-01', 'Protein tinggi import'),
        ('Dedak Padi', 1000, 'kg', 3500, 'UD. Padi Sejahtera', '2026-02-28', 'Dedak halus'),
        ('Tepung Ikan', 500, 'kg', 15000, 'PT. Laut Jaya', '2026-02-25', 'Protein hewani'),
        ('Premix Mineral', 200, 'kg', 25000, 'PT. Vitamin Indo', '2026-02-20', 'Vitamin dan mineral lengkap'),
        ('Probiotik', 50, 'kg', 85000, 'PT. Bio Feed', '2026-02-15', 'Probiotik ternak')
    ");
    logMsg($log, "✅ Data stok bahan (6 item) berhasil diinsert");

    logMsg($log, "🎉 DATABASE BERHASIL DIPERBAIKI! Semua tabel dan data awal sudah dibuat.", 'success');

} catch (PDOException $e) {
    $success = false;
    logMsg($log, "❌ ERROR: " . $e->getMessage(), 'error');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Database - TEFA UPA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #064e47 0%, #0c8a7c 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .card {
            background: #fff;
            border-radius: 20px;
            padding: 40px;
            max-width: 680px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 {
            font-size: 1.6rem;
            font-weight: 700;
            color: #1d2b31;
            margin-bottom: 6px;
        }
        .subtitle { color: #657d86; font-size: 0.9rem; margin-bottom: 28px; }
        .log-list { list-style: none; display: flex; flex-direction: column; gap: 10px; }
        .log-item {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 0.88rem;
            font-weight: 500;
        }
        .log-item.info    { background: #f0f9ff; color: #0369a1; }
        .log-item.success { background: #f0fdf4; color: #166534; font-size: 1rem; font-weight: 700; border: 2px solid #bbf7d0; }
        .log-item.warn    { background: #fefce8; color: #854d0e; }
        .log-item.error   { background: #fee2e2; color: #991b1b; font-weight: 700; }
        .actions {
            margin-top: 28px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .btn {
            padding: 12px 24px;
            border-radius: 10px;
            font-family: 'Inter', sans-serif;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }
        .btn-primary {
            background: linear-gradient(135deg, #0e9f8e, #2bb89e);
            color: #fff;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(14,159,142,0.4); }
        .btn-secondary {
            background: #f1f5f9;
            color: #475569;
        }
        .btn-secondary:hover { background: #e2e8f0; }
        .warning-box {
            margin-top: 20px;
            padding: 14px 16px;
            background: #fff7ed;
            border: 1px solid #fdba74;
            border-radius: 10px;
            font-size: 0.82rem;
            color: #9a3412;
        }
    </style>
</head>
<body>
<div class="card">
    <h1><?= $success ? '✅ Database Diperbaiki' : '❌ Terjadi Error' ?></h1>
    <p class="subtitle">TEFA UPA - Database Repair Tool</p>

    <ul class="log-list">
        <?php foreach ($log as $item): ?>
        <li class="log-item <?= $item['type'] ?>"><?= htmlspecialchars($item['msg']) ?></li>
        <?php endforeach; ?>
    </ul>

    <?php if ($success): ?>
    <div class="actions">
        <a href="/upa/login.php" class="btn btn-primary">🔑 Coba Login Sekarang</a>
        <a href="/upa/admin/index.php" class="btn btn-secondary">🖥️ Admin Panel</a>
    </div>
    <div class="warning-box">
        ⚠️ <strong>Penting:</strong> Setelah berhasil login, segera hapus file <code>fix_database.php</code> dari server untuk keamanan.
    </div>

    <div style="margin-top:20px;padding:16px;background:#f0fdf4;border-radius:12px;border:1px solid #bbf7d0;">
        <p style="font-size:0.82rem;font-weight:700;color:#166534;margin-bottom:8px;">📋 Akun Demo</p>
        <p style="font-size:0.8rem;color:#15803d;line-height:1.8;">
            Admin: <code style="background:#dcfce7;padding:2px 6px;border-radius:4px;">admin@tefa.ac.id</code> /
            <code style="background:#dcfce7;padding:2px 6px;border-radius:4px;">password</code><br>
            Manager: <code style="background:#dcfce7;padding:2px 6px;border-radius:4px;">manager@tefa.ac.id</code> /
            <code style="background:#dcfce7;padding:2px 6px;border-radius:4px;">password</code><br>
            User: <code style="background:#dcfce7;padding:2px 6px;border-radius:4px;">user@tefa.ac.id</code> /
            <code style="background:#dcfce7;padding:2px 6px;border-radius:4px;">password</code>
        </p>
    </div>
    <?php else: ?>
    <div class="actions">
        <a href="javascript:location.reload()" class="btn btn-primary">🔄 Coba Lagi</a>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
