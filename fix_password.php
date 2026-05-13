<?php
require_once 'config/database.php';

// Generate hash baru yang benar untuk password "password"
$newHash = password_hash('password', PASSWORD_BCRYPT);

$users = [
    ['email' => 'admin@tefa.ac.id',   'role' => 'admin'],
    ['email' => 'manager@tefa.ac.id', 'role' => 'manager'],
    ['email' => 'user@tefa.ac.id',    'role' => 'user'],
];

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'>
<title>Fix Password</title>
<style>
  body { font-family: Arial; max-width: 700px; margin: 40px auto; padding: 20px; }
  .ok  { background:#d1fae5; color:#065f46; padding:12px; margin:8px 0; border-radius:8px; }
  .err { background:#fee2e2; color:#991b1b; padding:12px; margin:8px 0; border-radius:8px; }
  .info{ background:#dbeafe; color:#1e40af; padding:12px; margin:8px 0; border-radius:8px; }
  code { background:#f3f4f6; padding:2px 6px; border-radius:4px; }
</style></head><body>";

echo "<h2>🔧 Fix Password Login</h2>";
echo "<div class='info'>Hash baru yang akan digunakan: <code>" . htmlspecialchars($newHash) . "</code></div>";

// Verifikasi hash yang akan dipakai
$verifyTest = password_verify('password', $newHash);
echo "<div class='" . ($verifyTest ? 'ok' : 'err') . "'>";
echo $verifyTest ? "✅ Verifikasi hash OK — hash baru valid!" : "❌ Hash tidak valid, ada masalah PHP!";
echo "</div>";

echo "<hr><h3>Update Password Tiap User:</h3>";

foreach ($users as $u) {
    // Cek dulu apakah user ada
    $stmt = $pdo->prepare("SELECT id, email, role, password FROM users WHERE email = ?");
    $stmt->execute([$u['email']]);
    $user = $stmt->fetch();

    if (!$user) {
        // User tidak ada, insert baru
        $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, role, telepon) VALUES (?, ?, ?, ?, '08123456789')");
        $nama = ucfirst(explode('@', $u['email'])[0]);
        $stmt->execute([$nama, $u['email'], $newHash, $u['role']]);
        echo "<div class='ok'>✅ User <code>{$u['email']}</code> tidak ditemukan → sudah dibuat ulang dengan password baru.</div>";
    } else {
        // Cek apakah password lama bisa di-verify
        $oldOk = password_verify('password', $user['password']);

        // Update password
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->execute([$newHash, $u['email']]);

        $icon = $oldOk ? "⚠️" : "🔴";
        $msg  = $oldOk
            ? "Hash lama sudah benar tapi tetap diperbarui"
            : "Hash lama RUSAK/tidak cocok — ini penyebab login gagal!";

        echo "<div class='ok'>✅ <code>{$u['email']}</code> ({$u['role']}) — $icon $msg → Password direset ke <code>password</code></div>";
    }
}

echo "<hr><h3>✅ Verifikasi Akhir:</h3>";
foreach ($users as $u) {
    $stmt = $pdo->prepare("SELECT password FROM users WHERE email = ?");
    $stmt->execute([$u['email']]);
    $user = $stmt->fetch();

    if ($user) {
        $ok = password_verify('password', $user['password']);
        echo "<div class='" . ($ok ? 'ok' : 'err') . "'>";
        echo $ok
            ? "✅ <code>{$u['email']}</code> → Login dengan <code>password</code> akan BERHASIL"
            : "❌ <code>{$u['email']}</code> → Login masih gagal!";
        echo "</div>";
    }
}

echo "<hr><div class='info'><strong>Selesai!</strong> Sekarang coba login di:<br>
&nbsp;&nbsp;→ <a href='/upa/login.php'>http://localhost/upa/login.php</a><br><br>
<strong>Kredensial:</strong><br>
Admin: <code>admin@tefa.ac.id</code> / <code>password</code><br>
Manager: <code>manager@tefa.ac.id</code> / <code>password</code><br>
User: <code>user@tefa.ac.id</code> / <code>password</code><br><br>
<strong>⚠️ Hapus file ini setelah selesai!</strong></div>";

echo "</body></html>";
