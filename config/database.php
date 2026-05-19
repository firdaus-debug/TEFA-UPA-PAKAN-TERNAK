<?php

class Database
{
    // Simpan satu instance class ini supaya tidak bikin koneksi berulang
    private static ?Database $instance = null;

    // Objek PDO yang dipakai untuk semua query
    private PDO $connection;

    // Konfigurasi koneksi — sesuaikan dengan pengaturan XAMPP kamu
    private string $host     = '127.0.0.1';
    private string $port     = '3306';
    private string $dbname   = 'tefa_upa';
    private string $username = 'root';
    private string $password = '';

    // Constructor private supaya class ini tidak bisa di-new dari luar
    private function __construct()
    {
        $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->dbname};charset=utf8mb4;connect_timeout=5";
        try {
            // Buat koneksi PDO dengan mode error exception supaya mudah di-debug
            $this->connection = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            // Tampilkan pesan error yang mudah dipahami kalau koneksi gagal
            die("
            <div style='font-family:Arial,sans-serif;background:#fee2e2;color:#991b1b;
                        padding:24px;margin:30px auto;max-width:600px;
                        border-radius:12px;border:1px solid #fca5a5;'>
                <h3 style='margin:0 0 10px'>⚠️ Gagal Terhubung ke Database</h3>
                <p style='margin:0 0 12px;font-size:14px;line-height:1.6'>
                    MySQL tidak ditemukan di <b>port {$this->port}</b>.<br>
                    Pastikan langkah berikut sudah dilakukan:
                </p>
                <ol style='margin:0 0 12px;padding-left:20px;font-size:13px;line-height:2'>
                    <li>Buka <b>XAMPP Control Panel</b> dan klik <b>Start</b> pada <b>MySQL</b></li>
                    <li>Buka <code style='background:#fef2f2;padding:2px 6px;border-radius:4px'>config/database.php</code>
                        dan pastikan nilai <code>\$port</code> sesuai port MySQL yang aktif</li>
                    <li>Cek port aktif di: XAMPP → MySQL → Config → <code>my.ini</code> (cari <code>port=</code>)</li>
                    <li>Pastikan database <b>{$this->dbname}</b> sudah di-import di phpMyAdmin</li>
                </ol>
                <details style='font-size:12px;color:#7f1d1d;'>
                    <summary style='cursor:pointer;font-weight:600'>🔍 Detail error teknis</summary>
                    <code style='display:block;margin-top:8px;padding:8px;background:#fef2f2;
                                 border-radius:6px;word-break:break-all;'>
                        " . htmlspecialchars($e->getMessage()) . "
                    </code>
                </details>
            </div>
            ");
        }
    }

    // Kembalikan instance yang sudah ada, kalau belum ada buat dulu
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    // Kembalikan objek koneksi PDO untuk dipakai di file lain
    public function getConnection(): PDO
    {
        return $this->connection;
    }

    // Blokir clone dan unserialize supaya tetap Singleton
    private function __clone() {}
    public function __wakeup(): void {}
}

// Buat variabel $pdo global yang langsung bisa dipakai di semua halaman
$pdo = Database::getInstance()->getConnection();
