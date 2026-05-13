<?php
// FILE DEBUG SEMENTARA - HAPUS SETELAH SELESAI!
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<style>body{font-family:Arial;padding:20px;} .ok{color:green;} .err{color:red;} .warn{color:orange;} pre{background:#f4f4f4;padding:10px;border-radius:5px;}</style>";
echo "<h2>🔍 Debug Login - TEFA UPA</h2>";

// 1. Cek koneksi database
echo "<h3>1. Koneksi Database</h3>";
$host = '127.0.0.1';
$port = '3306';
$dbname = 'tefa_upa';
$username = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p class='ok'>✅ Koneksi database BERHASIL ke <b>$dbname</b></p>";
} catch (PDOException $e) {
    echo "<p class='err'>❌ Koneksi GAGAL: " . $e->getMessage() . "</p>";
    
    // Coba tanpa dbname
    try {
        $pdo2 = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $username, $pass);
        echo "<p class='warn'>⚠️ MySQL terkoneksi tapi database <b>$dbname</b> tidak ada.</p>";
        echo "<p>➡️ <b>Solusi: Import file database.sql ke phpMyAdmin!</b></p>";
        
        // List databases
        $dbs = $pdo2->query("SHOW DATABASES")->fetchAll(PDO::FETCH_COLUMN);
        echo "<pre>Database yang ada: " . implode(", ", $dbs) . "</pre>";
    } catch (PDOException $e2) {
        echo "<p class='err'>❌ MySQL tidak bisa diakses: " . $e2->getMessage() . "</p>";
        echo "<p>➡️ <b>Pastikan MySQL dijalankan di XAMPP Control Panel!</b></p>";
    }
    die();
}

// 2. Cek tabel users
echo "<h3>2. Tabel Users</h3>";
try {
    $tables = $pdo->query("SHOW TABLES LIKE 'users'")->fetchAll();
    if (count($tables) > 0) {
        echo "<p class='ok'>✅ Tabel <b>users</b> ditemukan</p>";
        
        $count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        echo "<p>Total user: <b>$count</b></p>";
        
        if ($count == 0) {
            echo "<p class='err'>❌ Tabel users KOSONG! Tidak ada data user sama sekali.</p>";
            echo "<p>➡️ <b>Solusi: Import ulang file database.sql ke phpMyAdmin!</b></p>";
        } else {
            $users = $pdo->query("SELECT id, nama, email, role, LEFT(password,30) as pass_preview FROM users LIMIT 10")->fetchAll();
            echo "<table border='1' cellpadding='8' style='border-collapse:collapse'>";
            echo "<tr><th>ID</th><th>Nama</th><th>Email</th><th>Role</th><th>Password Hash (preview)</th><th>Test Verify</th></tr>";
            foreach ($users as $u) {
                $testPass = 'password';
                $verified = password_verify($testPass, $pdo->query("SELECT password FROM users WHERE id=".$u['id'])->fetchColumn());
                $verifyStr = $verified ? "<span class='ok'>✅ OK</span>" : "<span class='err'>❌ GAGAL</span>";
                echo "<tr><td>{$u['id']}</td><td>{$u['nama']}</td><td>{$u['email']}</td><td>{$u['role']}</td><td>{$u['pass_preview']}...</td><td>$verifyStr</td></tr>";
            }
            echo "</table>";
            echo "<p><i>Test verify menggunakan password: <b>\"password\"</b></i></p>";
        }
    } else {
        echo "<p class='err'>❌ Tabel <b>users</b> TIDAK ADA!</p>";
        echo "<p>➡️ <b>Solusi: Import file database.sql lewat phpMyAdmin!</b></p>";
    }
} catch (PDOException $e) {
    echo "<p class='err'>Error: " . $e->getMessage() . "</p>";
}

// 3. Cek session
echo "<h3>3. Session PHP</h3>";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
echo "<p class='ok'>✅ Session berfungsi (ID: " . session_id() . ")</p>";

// 4. Cek PHP version & extensions
echo "<h3>4. Info Sistem</h3>";
echo "<pre>";
echo "PHP Version : " . PHP_VERSION . "\n";
echo "PDO enabled : " . (extension_loaded('pdo') ? 'Ya' : 'Tidak') . "\n";
echo "PDO MySQL   : " . (extension_loaded('pdo_mysql') ? 'Ya' : 'Tidak') . "\n";
echo "Session     : " . (extension_loaded('session') ? 'Ya' : 'Tidak') . "\n";
echo "</pre>";

// 5. Test manual login
echo "<h3>5. Test Login Manual</h3>";
$testEmail = 'admin@tefa.ac.id';
$testPass = 'password';

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$testEmail]);
    $user = $stmt->fetch();
    
    if ($user) {
        echo "<p class='ok'>✅ User ditemukan: <b>{$user['nama']}</b> ({$user['role']})</p>";
        if (password_verify($testPass, $user['password'])) {
            echo "<p class='ok'>✅ Password 'password' COCOK - Login SEHARUSNYA berhasil!</p>";
            echo "<p>➡️ Jika login masih gagal, coba buka: <a href='/upa/login.php'>/upa/login.php</a></p>";
        } else {
            echo "<p class='err'>❌ Password TIDAK cocok dengan hash di database.</p>";
            echo "<pre>Hash di DB: " . $user['password'] . "</pre>";
            echo "<p>➡️ <b>Solusi: Reset password lewat phpMyAdmin dengan query di bawah!</b></p>";
            $newHash = password_hash('password', PASSWORD_BCRYPT);
            echo "<pre>UPDATE users SET password='$newHash' WHERE email IN ('admin@tefa.ac.id','manager@tefa.ac.id','user@tefa.ac.id');</pre>";
        }
    } else {
        echo "<p class='err'>❌ User dengan email <b>$testEmail</b> tidak ditemukan di database.</p>";
    }
} catch (PDOException $e) {
    echo "<p class='err'>Error query: " . $e->getMessage() . "</p>";
}

echo "<hr><p style='color:gray;font-size:12px'>⚠️ Hapus file ini (debug_login.php) setelah selesai debug!</p>";
?>
