<?php
/**
 * Class User — mengelola semua operasi database untuk tabel 'users'.
 * Semua query pakai prepared statement supaya aman dari SQL Injection.
 */
class User
{
    // Koneksi PDO yang dipakai untuk semua query
    private PDO $pdo;

    // Terima koneksi PDO saat class dibuat
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Cari user berdasarkan email, dipakai saat proses login
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    // Cari user berdasarkan ID-nya
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    // Ambil semua user, bisa difilter berdasarkan role kalau perlu
    public function getAll(string $role = ''): array
    {
        if ($role) {
            $stmt = $this->pdo->prepare("SELECT * FROM users WHERE role = ? ORDER BY nama ASC");
            $stmt->execute([$role]);
        } else {
            $stmt = $this->pdo->query("SELECT * FROM users ORDER BY role ASC, nama ASC");
        }
        return $stmt->fetchAll();
    }

    // Ambil semua user beserta info login terakhir dari tabel aktivitas
    public function getAllWithActivity(): array
    {
        $stmt = $this->pdo->query("
            SELECT u.*,
                   la.last_login,
                   la.login_count
            FROM users u
            LEFT JOIN (
                SELECT user_id,
                       MAX(created_at) as last_login,
                       COUNT(*) as login_count
                FROM login_activity
                GROUP BY user_id
            ) la ON u.id = la.user_id
            ORDER BY u.role ASC, u.nama ASC
        ");
        return $stmt->fetchAll();
    }

    // Hitung jumlah user berdasarkan role tertentu
    public function countByRole(string $role): int
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE role = ?");
        $stmt->execute([$role]);
        return (int) $stmt->fetchColumn();
    }

    // Tambah user baru ke database, password otomatis di-hash sebelum disimpan
    public function create(string $nama, string $email, string $password, string $role = 'user', string $telepon = ''): int
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("INSERT INTO users (nama, email, password, role, telepon) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$nama, $email, $hash, $role, $telepon]);
        return (int) $this->pdo->lastInsertId();
    }

    // Update data user, hanya kolom yang ada di daftar $allowed yang bisa diubah
    public function update(int $id, array $data): bool
    {
        $fields = [];
        $values = [];
        $allowed = ['nama', 'email', 'telepon', 'alamat', 'role', 'foto'];

        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $values[] = $data[$field];
            }
        }

        if (empty($fields)) return false;

        $values[] = $id;
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($values);
    }

    // Ganti password user, di-hash dulu sebelum disimpan
    public function updatePassword(int $id, string $newPassword): bool
    {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        return $stmt->execute([$hash, $id]);
    }

    // Hapus user dari database berdasarkan ID
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // Verifikasi password saat login dengan mencocokkan input ke hash di database
    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    // Cek apakah email sudah dipakai, bisa kecualikan satu ID (untuk edit profil)
    public function emailExists(string $email, int $excludeId = 0): bool
    {
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $excludeId]);
        return (bool) $stmt->fetch();
    }

    // Simpan log aktivitas login user ke tabel login_activity
    public function recordLogin(int $userId, string $ip = '', string $userAgent = ''): void
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO login_activity (user_id, ip_address, user_agent, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$userId, $ip, $userAgent]);

        // Update kolom last_login di tabel users juga
        $this->pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$userId]);
    }

    // Ambil riwayat login terbaru untuk ditampilkan di panel admin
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
