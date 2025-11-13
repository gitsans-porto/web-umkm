<?php
echo "<h2>Password Hash Generator</h2>";

$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<p>Password: " . $password . "</p>";
echo "<p>Hash: " . $hash . "</p>";
echo "<p>Verification: " . (password_verify($password, $hash) ? '✅ Valid' : '❌ Invalid') . "</p>";

// Update database
echo "<hr>";
echo "<h3>SQL Query untuk update password:</h3>";
echo "<code style='background:#f0f0f0;padding:10px;display:block;'>";
echo "UPDATE users SET password = '" . $hash . "' WHERE username = 'admin';";
echo "</code>";

// Direct update attempt
require_once 'config/database.php';
try {
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    $stmt->execute([$hash]);

    echo "<h3>✅ Password berhasil diupdate di database!</h3>";

    // Test verification
    $stmt = $pdo->prepare("SELECT password FROM users WHERE username = 'admin'");
    $stmt->execute();
    $result = $stmt->fetch();

    if ($result && password_verify($password, $result['password'])) {
        echo "<p>✅ Verifikasi berhasil - Login seharusnya berfungsi sekarang!</p>";
    } else {
        echo "<p>❌ Verifikasi gagal</p>";
    }

} catch (Exception $e) {
    echo "<h3>❌ Error updating database:</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>