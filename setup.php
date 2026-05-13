<?php
/**
 * Database Setup/Migration Script
 * Run this once to set up the database tables
 * Access: http://localhost/upa/setup.php
 */

// Direct connection without requiring existing DB
$host = '127.0.0.1';
$port = '3309';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (PDOException $e) {
    die("<h2>❌ Cannot connect to MySQL: " . $e->getMessage() . "</h2><p>Make sure XAMPP MySQL is running on port $port</p>");
}

$results = [];

function runSQL(PDO $pdo, string $sql, string $label): void {
    global $results;
    try {
        $pdo->exec($sql);
        $results[] = ['status' => 'ok', 'msg' => "✅ $label"];
    } catch (PDOException $e) {
        $results[] = ['status' => 'error', 'msg' => "❌ $label: " . $e->getMessage()];
    }
}

// 1. Create Database
runSQL($pdo, "CREATE DATABASE IF NOT EXISTS tefa_upa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci", "Database tefa_upa");
runSQL($pdo, "USE tefa_upa", "USE tefa_upa");

// 2. Users table with last_login column
runSQL($pdo, "
    CREATE TABLE IF NOT EXISTS users (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        nama       VARCHAR(100) NOT NULL,
        email      VARCHAR(100) NOT NULL UNIQUE,
        password   VARCHAR(255) NOT NULL,
        role       ENUM('admin','manager','user') NOT NULL DEFAULT 'user',
        telepon    VARCHAR(20),
        alamat     TEXT,
        foto       VARCHAR(255) DEFAULT NULL,
        last_login DATETIME DEFAULT NULL COMMENT 'Waktu terakhir login',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
", "Tabel users");

// 3. Add last_login column if missing (for existing installs)
try {
    $pdo->exec("ALTER TABLE tefa_upa.users ADD COLUMN last_login DATETIME DEFAULT NULL AFTER foto");
    $results[] = ['status' => 'ok', 'msg' => "✅ Kolom last_login ditambahkan ke users"];
} catch (PDOException $e) {
    $results[] = ['status' => 'info', 'msg' => "ℹ️ Kolom last_login sudah ada (normal)"];
}

// 4. Login Activity table
runSQL($pdo, "
    CREATE TABLE IF NOT EXISTS tefa_upa.login_activity (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        user_id    INT NOT NULL,
        ip_address VARCHAR(45),
        user_agent VARCHAR(255),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY fk_la_user (user_id) REFERENCES tefa_upa.users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Log setiap aktivitas login'
", "Tabel login_activity");

// 5. Produk table
runSQL($pdo, "
    CREATE TABLE IF NOT EXISTS tefa_upa.produk (
        id                INT AUTO_INCREMENT PRIMARY KEY,
        nama              VARCHAR(150) NOT NULL,
        kategori          ENUM('sapi_perah','sapi_potong','ayam_layer','ayam_broiler','domba_kambing','unggas_hobi') NOT NULL,
        harga             DECIMAL(12,2) NOT NULL DEFAULT 0,
        kandungan_nutrisi TEXT,
        bentuk_pakan      VARCHAR(100),
        deskripsi         TEXT,
        peruntukan        VARCHAR(200),
        foto              VARCHAR(255) DEFAULT NULL,
        stok              DECIMAL(12,2) NOT NULL DEFAULT 0,
        satuan            VARCHAR(20) DEFAULT 'kg',
        status            ENUM('aktif','nonaktif') DEFAULT 'aktif',
        created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
", "Tabel produk");

// 6. Stok Bahan table
runSQL($pdo, "
    CREATE TABLE IF NOT EXISTS tefa_upa.stok_bahan (
        id               INT AUTO_INCREMENT PRIMARY KEY,
        nama_bahan       VARCHAR(150) NOT NULL,
        jumlah           DECIMAL(12,2) NOT NULL DEFAULT 0,
        satuan           VARCHAR(20) DEFAULT 'kg',
        harga_per_satuan DECIMAL(12,2) DEFAULT 0,
        supplier         VARCHAR(200),
        tanggal_masuk    DATE,
        keterangan       TEXT,
        created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
", "Tabel stok_bahan");

// 7. Mitra table
runSQL($pdo, "
    CREATE TABLE IF NOT EXISTS tefa_upa.mitra (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        nama_kelompok VARCHAR(200) NOT NULL,
        jenis_ternak  VARCHAR(150),
        kontak        VARCHAR(100),
        lokasi        TEXT,
        keterangan    TEXT,
        status        ENUM('aktif','nonaktif') DEFAULT 'aktif',
        created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
", "Tabel mitra");

// 8. Layanan table
runSQL($pdo, "
    CREATE TABLE IF NOT EXISTS tefa_upa.layanan (
        id           INT AUTO_INCREMENT PRIMARY KEY,
        nama_layanan VARCHAR(200) NOT NULL,
        kategori     ENUM('konsultasi','jasa_pengolahan','eduwisata','kurban','penjualan') NOT NULL,
        deskripsi    TEXT,
        harga        DECIMAL(12,2) DEFAULT 0,
        icon         VARCHAR(50),
        status       ENUM('aktif','nonaktif') DEFAULT 'aktif',
        created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
", "Tabel layanan");

// 9. Produksi table
runSQL($pdo, "
    CREATE TABLE IF NOT EXISTS tefa_upa.produksi (
        id               INT AUTO_INCREMENT PRIMARY KEY,
        id_produk        INT NOT NULL,
        tanggal_produksi DATE NOT NULL,
        jumlah_produksi  DECIMAL(12,2) NOT NULL,
        catatan          TEXT,
        created_by       INT DEFAULT NULL,
        created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY fk_produksi_produk (id_produk)  REFERENCES tefa_upa.produk(id) ON DELETE CASCADE,
        FOREIGN KEY fk_produksi_user   (created_by) REFERENCES tefa_upa.users(id)  ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
", "Tabel produksi");

// 10. Bahan produksi table
runSQL($pdo, "
    CREATE TABLE IF NOT EXISTS tefa_upa.bahan_produksi (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        id_produksi INT NOT NULL,
        id_bahan    INT NOT NULL,
        jumlah_pakai DECIMAL(12,2) NOT NULL,
        satuan      VARCHAR(20) DEFAULT 'kg',
        FOREIGN KEY fk_bp_produksi (id_produksi) REFERENCES tefa_upa.produksi(id)   ON DELETE CASCADE,
        FOREIGN KEY fk_bp_bahan    (id_bahan)    REFERENCES tefa_upa.stok_bahan(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
", "Tabel bahan_produksi");

// 11. Stok produk table
runSQL($pdo, "
    CREATE TABLE IF NOT EXISTS tefa_upa.stok_produk (
        id        INT AUTO_INCREMENT PRIMARY KEY,
        id_produk INT NOT NULL,
        jenis     ENUM('masuk','keluar') NOT NULL,
        jumlah    DECIMAL(12,2) NOT NULL,
        keterangan VARCHAR(255),
        tanggal   DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY fk_sp_produk (id_produk) REFERENCES tefa_upa.produk(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
", "Tabel stok_produk");

// 12. Transaksi table
runSQL($pdo, "
    CREATE TABLE IF NOT EXISTS tefa_upa.transaksi (
        id                INT AUTO_INCREMENT PRIMARY KEY,
        kode_transaksi    VARCHAR(50) NOT NULL UNIQUE,
        id_user           INT DEFAULT NULL,
        id_mitra          INT DEFAULT NULL,
        nama_pemesan      VARCHAR(150) NOT NULL,
        telepon           VARCHAR(20) NOT NULL,
        alamat            TEXT NOT NULL,
        metode_pengiriman ENUM('cod','ambil_sendiri') DEFAULT 'cod',
        total_harga       DECIMAL(14,2) NOT NULL DEFAULT 0,
        status            ENUM('pending','diproses','dikirim','selesai','dibatalkan') DEFAULT 'pending',
        bukti_pembayaran  VARCHAR(255) DEFAULT NULL,
        catatan           TEXT,
        created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY fk_transaksi_user  (id_user)  REFERENCES tefa_upa.users(id)  ON DELETE SET NULL,
        FOREIGN KEY fk_transaksi_mitra (id_mitra) REFERENCES tefa_upa.mitra(id)  ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
", "Tabel transaksi");

// 13. Detail transaksi table
runSQL($pdo, "
    CREATE TABLE IF NOT EXISTS tefa_upa.detail_transaksi (
        id           INT AUTO_INCREMENT PRIMARY KEY,
        id_transaksi INT NOT NULL,
        id_produk    INT NOT NULL,
        jumlah       DECIMAL(12,2) NOT NULL,
        harga_satuan DECIMAL(12,2) NOT NULL,
        subtotal     DECIMAL(14,2) NOT NULL,
        FOREIGN KEY fk_dt_transaksi (id_transaksi) REFERENCES tefa_upa.transaksi(id) ON DELETE CASCADE,
        FOREIGN KEY fk_dt_produk    (id_produk)    REFERENCES tefa_upa.produk(id)    ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
", "Tabel detail_transaksi");

// 14. Pemesanan layanan table
runSQL($pdo, "
    CREATE TABLE IF NOT EXISTS tefa_upa.pemesanan_layanan (
        id             INT AUTO_INCREMENT PRIMARY KEY,
        id_user        INT DEFAULT NULL,
        id_layanan     INT NOT NULL,
        tanggal_pesan  DATE NOT NULL,
        tanggal_jadwal DATE DEFAULT NULL,
        jumlah         DECIMAL(12,2) DEFAULT 1,
        total_harga    DECIMAL(12,2) DEFAULT 0,
        catatan        TEXT,
        status         ENUM('pending','dikonfirmasi','selesai','dibatalkan') DEFAULT 'pending',
        created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY fk_pl_user    (id_user)    REFERENCES tefa_upa.users(id)   ON DELETE SET NULL,
        FOREIGN KEY fk_pl_layanan (id_layanan) REFERENCES tefa_upa.layanan(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
", "Tabel pemesanan_layanan");

// 15. Laporan bulanan table
runSQL($pdo, "
    CREATE TABLE IF NOT EXISTS tefa_upa.laporan_bulanan (
        id                      INT AUTO_INCREMENT PRIMARY KEY,
        bulan                   TINYINT NOT NULL,
        tahun                   YEAR    NOT NULL,
        total_transaksi         INT     NOT NULL DEFAULT 0,
        total_pendapatan        DECIMAL(16,2) NOT NULL DEFAULT 0,
        total_transaksi_selesai INT NOT NULL DEFAULT 0,
        total_transaksi_batal   INT NOT NULL DEFAULT 0,
        catatan                 TEXT,
        dibuat_oleh             INT DEFAULT NULL,
        created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_bulan_tahun (bulan, tahun),
        FOREIGN KEY fk_laporan_user (dibuat_oleh) REFERENCES tefa_upa.users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
", "Tabel laporan_bulanan");

// 16. Seed demo users if empty
$pdo->exec("USE tefa_upa");
$count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
if ($count == 0) {
    $hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'; // "password"
    $pdo->exec("
        INSERT INTO users (nama, email, password, role, telepon) VALUES
        ('Administrator', 'admin@tefa.ac.id', '$hash', 'admin', '085274715625'),
        ('Manager TEFA', 'manager@tefa.ac.id', '$hash', 'manager', '081234567891'),
        ('User Demo', 'user@tefa.ac.id', '$hash', 'user', '081234567890')
    ");
    $results[] = ['status' => 'ok', 'msg' => "✅ Demo users berhasil dibuat (password: 'password')"];
} else {
    $results[] = ['status' => 'info', 'msg' => "ℹ️ Users sudah ada ($count pengguna)"];
}

// Seed produk if empty
$countProduk = $pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();
if ($countProduk == 0) {
    $pdo->exec("
        INSERT INTO produk (nama, kategori, harga, kandungan_nutrisi, bentuk_pakan, deskripsi, peruntukan, stok, satuan) VALUES
        ('Super Feed Sapi Perah Premium',  'sapi_perah',    185000, 'Protein: 18%, Lemak: 5%, Serat Kasar: 12%', 'Pellet',  'Pakan konsentrat sapi perah premium.', 'Sapi Perah Laktasi',          500, 'kg'),
        ('Super Feed Sapi Potong Starter', 'sapi_potong',   165000, 'Protein: 16%, Lemak: 4%, TDN: 72%',         'Crumble', 'Pakan starter sapi potong.',           'Sapi Potong Fase Starter',    350, 'kg'),
        ('Super Feed Ayam Layer Pro',      'ayam_layer',    210000, 'Protein: 17%, Kalsium: 3.5%',               'Crumble', 'Pakan ayam petelur produksi.',         'Ayam Layer Fase Produksi',    800, 'kg'),
        ('Super Feed Broiler Finisher',    'ayam_broiler',  195000, 'Protein: 20%, ME: 3100 kcal/kg',            'Pellet',  'Pakan broiler fase finisher.',         'Ayam Broiler 22-35 Hari',     600, 'kg'),
        ('Super Feed Domba Penggemukan',   'domba_kambing', 155000, 'Protein: 14%, TDN: 68%',                    'Mash',    'Pakan konsentrat domba/kambing.',       'Domba & Kambing Penggemukan', 250, 'kg'),
        ('Super Feed Unggas Hobi Custom',  'unggas_hobi',   225000, 'Protein: 15-22% (custom)',                  'Custom',  'Pakan custom unggas hobi.',            'Unggas Hobi (Custom)',        150, 'kg')
    ");
    $results[] = ['status' => 'ok', 'msg' => "✅ Data produk demo berhasil dibuat"];
}

// Seed mitra if empty
$countMitra = $pdo->query("SELECT COUNT(*) FROM mitra")->fetchColumn();
if ($countMitra == 0) {
    $pdo->exec("
        INSERT INTO mitra (nama_kelompok, jenis_ternak, kontak, lokasi, keterangan) VALUES
        ('Kelompok Ternak Makmur Jaya',      'Sapi Perah',           '081234567001', 'Kec. Sumbersari, Kab. Jember', 'Mitra aktif sejak 2023'),
        ('Kelompok Ternak Sejahtera',        'Sapi Potong',          '081234567002', 'Kec. Patrang, Kab. Jember',    'Mitra aktif sejak 2024'),
        ('Kelompok Ternak Berkah Mandiri',   'Domba/Kambing',        '081234567003', 'Kec. Kaliwates, Kab. Jember',  'Mitra aktif sejak 2023'),
        ('Kelompok Peternak Unggas Bersatu', 'Ayam Layer & Broiler', '081234567004', 'Kec. Ajung, Kab. Jember',      'Mitra aktif sejak 2024')
    ");
    $results[] = ['status' => 'ok', 'msg' => "✅ Data mitra demo berhasil dibuat"];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Database - TEFA UPA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f0fdf4; min-height: 100vh; padding: 40px 20px; }
        .container { max-width: 700px; margin: 0 auto; }
        h1 { font-size: 1.8rem; font-weight: 800; color: #064e47; margin-bottom: 8px; }
        p.subtitle { color: #657d86; margin-bottom: 32px; }
        .card { background: #fff; border-radius: 16px; padding: 28px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); }
        .result-item { display: flex; gap: 10px; align-items: flex-start; padding: 10px 0; border-bottom: 1px solid #f0f2f5; font-size: 0.88rem; }
        .result-item:last-child { border-bottom: none; }
        .ok { color: #059669; }
        .error { color: #dc2626; }
        .info { color: #2563eb; }
        .actions { margin-top: 28px; display: flex; gap: 12px; flex-wrap: wrap; }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; border-radius: 10px; font-weight: 600; font-size: 0.9rem; text-decoration: none; transition: all 0.2s; }
        .btn-primary { background: linear-gradient(135deg, #0e9f8e, #059669); color: #fff; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(14,159,142,0.3); }
        .btn-secondary { background: #f0f2f5; color: #344148; }
        .btn-secondary:hover { background: #e2e8ed; }
        .summary { background: linear-gradient(135deg, #064e47, #0c8a7c); color: #fff; border-radius: 12px; padding: 20px 24px; margin-bottom: 24px; }
        .summary h2 { font-size: 1.1rem; margin-bottom: 12px; opacity: 0.9; }
        .summary-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
        .summary-item { background: rgba(255,255,255,0.12); border-radius: 8px; padding: 12px; text-align: center; }
        .summary-item .num { font-size: 1.5rem; font-weight: 800; }
        .summary-item .label { font-size: 0.72rem; opacity: 0.8; margin-top: 2px; }
        .demo-box { background: #fef3c7; border: 1px solid #fcd34d; border-radius: 12px; padding: 18px 20px; margin-top: 24px; }
        .demo-box h3 { color: #92400e; font-size: 0.95rem; margin-bottom: 10px; }
        .demo-box p { color: #78350f; font-size: 0.85rem; line-height: 1.7; }
        code { background: #fff7ed; padding: 2px 8px; border-radius: 4px; font-size: 0.82rem; color: #c2410c; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Setup Database TEFA UPA</h1>
        <p class="subtitle">Inisialisasi database dan tabel sistem</p>

        <?php
        $ok = count(array_filter($results, fn($r) => $r['status'] === 'ok'));
        $errors = count(array_filter($results, fn($r) => $r['status'] === 'error'));
        $infos = count(array_filter($results, fn($r) => $r['status'] === 'info'));
        ?>
        <div class="summary">
            <h2>📊 Ringkasan Hasil</h2>
            <div class="summary-grid">
                <div class="summary-item">
                    <div class="num"><?= $ok ?></div>
                    <div class="label">Berhasil</div>
                </div>
                <div class="summary-item">
                    <div class="num"><?= $infos ?></div>
                    <div class="label">Sudah Ada</div>
                </div>
                <div class="summary-item" style="background:<?= $errors > 0 ? 'rgba(239,68,68,0.3)' : 'rgba(255,255,255,0.12)' ?>">
                    <div class="num"><?= $errors ?></div>
                    <div class="label">Error</div>
                </div>
            </div>
        </div>

        <div class="card">
            <?php foreach ($results as $r): ?>
            <div class="result-item <?= $r['status'] ?>">
                <?= $r['msg'] ?>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="demo-box">
            <h3>🔐 Akun Demo</h3>
            <p>
                <strong>Admin:</strong> <code>admin@tefa.ac.id</code> / <code>password</code><br>
                <strong>Manager:</strong> <code>manager@tefa.ac.id</code> / <code>password</code><br>
                <strong>User:</strong> <code>user@tefa.ac.id</code> / <code>password</code>
            </p>
        </div>

        <div class="actions">
            <a href="/upa/login.php" class="btn btn-primary">🚀 Mulai Login</a>
            <a href="/upa/admin/index.php" class="btn btn-secondary">Admin Panel</a>
            <a href="/upa/manager/dashboard.php" class="btn btn-secondary">Manager Panel</a>
        </div>
    </div>
</body>
</html>
