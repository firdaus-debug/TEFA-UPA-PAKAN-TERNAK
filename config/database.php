<?php
/**
 * Konfigurasi koneksi database menggunakan PDO (Singleton Pattern)
 * Singleton = hanya satu instance koneksi yang dibuat selama aplikasi berjalan
 *
 * ⚙️  CARA GANTI PORT:
 *      Ubah nilai $port di bawah sesuai port MySQL yang dipakai:
 *      - XAMPP default  : 3306
 *      - XAMPP custom   : 3309 (atau sesuai xampp/mysql/bin/my.ini)
 *      - Laragon        : 3306
 */

class Database
{
    // Menyimpan satu-satunya instance class ini
    private static ?Database $instance = null;

    // Objek koneksi PDO
    private PDO $connection;

    // ================================================================
    // === KONFIGURASI — SESUAIKAN DENGAN KOMPUTER MASING-MASING ===
    // ================================================================
    private string $host     = '127.0.0.1'; // Alamat server MySQL (jangan diubah)
    private string $port     = '3306';       // ← GANTI INI sesuai port MySQL kamu
                                              //   Cek di XAMPP Control Panel > MySQL > Config
    private string $dbname   = 'tefa_upa';   // Nama database (jangan diubah)
    private string $username = 'root';        // Username MySQL default XAMPP
    private string $password = '';            // Password MySQL (kosong = default XAMPP/Laragon)
    // ================================================================

    // Constructor private agar class tidak bisa di-new dari luar
    private function __construct()
    {
        // DSN = Data Source Name, string info koneksi ke MySQL
        $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->dbname};charset=utf8mb4;connect_timeout=5";
        try {
            // Buat koneksi PDO dengan error mode exception
            $this->connection = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lempar exception jika ada error SQL
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Hasil query dalam bentuk array asosiatif
            ]);
        } catch (PDOException $e) {
            // Tampilkan pesan error yang ramah jika koneksi gagal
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
                    <summary style='cursor:pointer;font-weight:600'>🔍 Detail error teknis (klik untuk lihat)</summary>
                    <code style='display:block;margin-top:8px;padding:8px;background:#fef2f2;
                                 border-radius:6px;word-break:break-all;'>
                        " . htmlspecialchars($e->getMessage()) . "
                    </code>
                </details>
            </div>
            ");
        }
    }

    // Ambil instance (jika belum ada, buat dulu — Singleton Pattern)
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    // Kembalikan objek koneksi PDO yang aktif
    public function getConnection(): PDO
    {
        return $this->connection;
    }

    // Cegah clone & unserialize agar tetap Singleton
    private function __clone() {}
    public function __wakeup(): void {}
}

// Buat variabel $pdo global — bisa langsung dipakai di semua file yang include database.php
$pdo = Database::getInstance()->getConnection();
