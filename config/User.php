<?php
/**
 * Class User — menangani semua operasi database yang berhubungan dengan tabel 'users'
 * Menggunakan PDO untuk query yang aman (prepared statement)
 */
class User
{
    // Koneksi PDO yang diinjeksikan dari luar
    private PDO $pdo;

    // Constructor: terima koneksi PDO saat class di-instansiasi
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Cari user berdasarkan email (digunakan saat login)
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $result = $stmt->fetch();
        return $result ?: null; // Kembalikan data user atau null jika tidak ditemukan
    }

    /**
     * Cari user berdasarkan ID
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Ambil semua user, bisa difilter berdasarkan role (admin/manager/user)
     */
    public function getAll(string $role = ''): array
    {
        if ($role) {
            // Filter berdasarkan role tertentu
            $stmt = $this->pdo->prepare("SELECT * FROM users WHERE role = ? ORDER BY nama ASC");
            $stmt->execute([$role]);
        } else {
            // Ambil semua user, urutkan berdasarkan role lalu nama
            $stmt = $this->pdo->query("SELECT * FROM users ORDER BY role ASC, nama ASC");
        }
        return $stmt->fetchAll();
    }

    /**
     * Ambil semua user beserta informasi login terakhir mereka
     */
    public function getAllWithActivity(): array
    {
        $stmt = $this->pdo->query("
            SELECT u.*, 
                   la.last_login,
                   la.login_count
            FROM users u
            LEFT JOIN (
                SELECT user_id,
                       MAX(created_at) as last_login,  -- Waktu login terakhir
                       COUNT(*) as login_count          -- Total berapa kali login
                FROM login_activity
                GROUP BY user_id
            ) la ON u.id = la.user_id
            ORDER BY u.role ASC, u.nama ASC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Hitung jumlah user berdasarkan role tertentu
     */
    public function countByRole(string $role): int
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE role = ?");
        $stmt->execute([$role]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Tambah user baru ke database (password di-hash otomatis)
     */
    public function create(string $nama, string $email, string $password, string $role = 'user', string $telepon = ''): int
    {
        // Hash password sebelum disimpan (tidak disimpan dalam bentuk teks biasa)
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("INSERT INTO users (nama, email, password, role, telepon) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$nama, $email, $hash, $role, $telepon]);
        return (int) $this->pdo->lastInsertId(); // Kembalikan ID user yang baru dibuat
    }

    /**
     * Update data profil user (hanya field yang diizinkan yang bisa diubah)
     */
    public function update(int $id, array $data): bool
    {
        $fields = [];
        $values = [];
        // Daftar kolom yang boleh diupdate
        $allowed = ['nama', 'email', 'telepon', 'alamat', 'role', 'foto'];

        // Bangun query secara dinamis sesuai data yang dikirim
        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $values[] = $data[$field];
            }
        }

        if (empty($fields)) return false; // Tidak ada yang diupdate

        $values[] = $id; // Tambahkan ID sebagai kondisi WHERE
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($values);
    }

    /**
     * Ganti password user (di-hash ulang sebelum disimpan)
     */
    public function updatePassword(int $id, string $newPassword): bool
    {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        return $stmt->execute([$hash, $id]);
    }

    /**
     * Hapus user berdasarkan ID
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Verifikasi password user saat login (cocokkan input dengan hash di database)
     */
    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Cek apakah email sudah terdaftar (opsional: kecualikan ID tertentu saat edit profil)
     */
    public function emailExists(string $email, int $excludeId = 0): bool
    {
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $excludeId]);
        return (bool) $stmt->fetch();
    }

    /**
     * Catat aktivitas login user ke tabel login_activity
     */
    public function recordLogin(int $userId, string $ip = '', string $userAgent = ''): void
    {
        // Simpan log login ke tabel login_activity
        $stmt = $this->pdo->prepare("
            INSERT INTO login_activity (user_id, ip_address, user_agent, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$userId, $ip, $userAgent]);

        // Update kolom last_login di tabel users
        $this->pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$userId]);
    }

    /**
     * Ambil riwayat login terbaru (default: 20 data terakhir)
     */
    public function getRecentActivity(int $limit = 20): array
    {
        $stmt = $this->pdo->prepare("
            SELECT la.*, u.nama, u.email, u.role
            FROM login_activity la
            JOIN users u ON la.user_id = u.id
            ORDER BY la.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
}
