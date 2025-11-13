<?php
require_once 'config/database.php';

echo "<h2>Reset Password Admin</h2>";

try {
    // Hash password baru
    $new_password = 'admin123';
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

    echo "<p>Password baru: admin123</p>";
    echo "<p>Hashed password: " . $hashed_password . "</p>";

    // Update password admin
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    $stmt->execute([$hashed_password]);

    // Verifikasi update
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch();

    if ($admin) {
        echo "<h3>✅ Berhasil! Data admin:</h3>";
        echo "<p>ID: " . $admin['id'] . "</p>";
        echo "<p>Username: " . $admin['username'] . "</p>";
        echo "<p>Role: " . $admin['role'] . "</p>";
        echo "<p>Password verification: " . (password_verify('admin123', $admin['password']) ? '✅ Valid' : '❌ Invalid') . "</p>";
    } else {
        echo "<h3>❌ User admin tidak ditemukan. Membuat user admin baru...</h3>";

        // Create admin user
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')");
        $stmt->execute(['admin', $hashed_password]);

        echo "<p>✅ User admin berhasil dibuat!</p>";
    }

    echo "<hr>";
    echo "<h3>Silakan coba login kembali:</h3>";
    echo "<p><a href='login.php'>Klik di sini untuk login</a></p>";
    echo "<p>Username: <strong>admin</strong></p>";
    echo "<p>Password: <strong>admin123</strong></p>";

} catch(PDOException $e) {
    echo "<h3>❌ Error:</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>