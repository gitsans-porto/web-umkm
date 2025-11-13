<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';

try {
    // Get statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM umkm WHERE is_approved = 0");
    $pending_umkms = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM umkm WHERE is_approved = 1");
    $approved_umkms = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'umkm'");
    $total_users = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM categories");
    $total_categories = $stmt->fetch()['total'];

    // Get pending UMKMs for approval
    $stmt = $pdo->query("
        SELECT u.*, c.name as category_name, us.username
        FROM umkm u
        LEFT JOIN categories c ON u.category_id = c.id
        LEFT JOIN users us ON u.user_id = us.id
        WHERE u.is_approved = 0
        ORDER BY u.created_at DESC
        LIMIT 5
    ");
    $recent_pending = $stmt->fetchAll();

    // Get recent approved UMKMs
    $stmt = $pdo->query("
        SELECT u.*, c.name as category_name
        FROM umkm u
        LEFT JOIN categories c ON u.category_id = c.id
        WHERE u.is_approved = 1
        ORDER BY u.created_at DESC
        LIMIT 5
    ");
    $recent_approved = $stmt->fetchAll();

} catch(PDOException $e) {
    $error = "Terjadi kesalahan saat mengambil data.";
}
?>

<?php include '../includes/header.php'; ?>

<!-- Welcome Section -->
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-900">Dashboard Admin</h1>
    <p class="text-gray-600 mt-2">Selamat datang, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
</div>

<?php if (isset($error)): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
        <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
    </div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-600">UMMK Menunggu Persetujuan</p>
                <p class="text-3xl font-bold text-yellow-600"><?php echo $pending_umkms; ?></p>
            </div>
            <div class="text-yellow-600 text-3xl">⏳</div>
        </div>
        <a href="manage_umkm.php?filter=pending" class="mt-4 text-sm text-indigo-600 hover:text-indigo-500">
            Lihat semua →
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-600">UMMK Disetujui</p>
                <p class="text-3xl font-bold text-green-600"><?php echo $approved_umkms; ?></p>
            </div>
            <div class="text-green-600 text-3xl">✅</div>
        </div>
        <a href="manage_umkm.php?filter=approved" class="mt-4 text-sm text-indigo-600 hover:text-indigo-500">
            Kelola →
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-600">Total Pengguna</p>
                <p class="text-3xl font-bold text-blue-600"><?php echo $total_users; ?></p>
            </div>
            <div class="text-blue-600 text-3xl">👥</div>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-600">Total Kategori</p>
                <p class="text-3xl font-bold text-purple-600"><?php echo $total_categories; ?></p>
            </div>
            <div class="text-purple-600 text-3xl">📁</div>
        </div>
        <a href="manage_categories.php" class="mt-4 text-sm text-indigo-600 hover:text-indigo-500">
            Kelola →
        </a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    <!-- Pending UMKMs -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold text-gray-900">UMMK Menunggu Persetujuan</h2>
            <a href="manage_umkm.php?filter=pending" class="text-indigo-600 hover:text-indigo-500 text-sm">
                Lihat Semua →
            </a>
        </div>

        <?php if (empty($recent_pending)): ?>
            <div class="text-center py-8 bg-gray-50 rounded-lg">
                <div class="text-gray-400 text-4xl mb-3">✅</div>
                <p class="text-gray-600">Tidak ada UMKM yang menunggu persetujuan</p>
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($recent_pending as $umkm): ?>
                    <div class="border rounded-lg p-4 hover:bg-gray-50">
                        <div class="flex justify-between items-start">
                            <div class="flex-1">
                                <h3 class="font-semibold text-gray-900"><?php echo htmlspecialchars($umkm['name']); ?></h3>
                                <p class="text-sm text-gray-600">Oleh: <?php echo htmlspecialchars($umkm['username']); ?></p>
                                <p class="text-xs text-gray-500 mt-1">
                                    <?php echo date('d M Y', strtotime($umkm['created_at'])); ?>
                                </p>
                                <?php if ($umkm['category_name']): ?>
                                    <span class="inline-block bg-gray-100 text-gray-800 text-xs px-2 py-1 rounded mt-2">
                                        <?php echo htmlspecialchars($umkm['category_name']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="flex space-x-2 ml-4">
                                <form action="manage_umkm.php" method="POST" class="inline">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="umkm_id" value="<?php echo $umkm['id']; ?>">
                                    <button type="submit" onclick="return confirm('Setujui UMKM ini?')"
                                            class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded text-sm">
                                        ✓
                                    </button>
                                </form>
                                <form action="manage_umkm.php" method="POST" class="inline">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="umkm_id" value="<?php echo $umkm['id']; ?>">
                                    <button type="submit" onclick="return confirm('Tolak UMKM ini?')"
                                            class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-sm">
                                        ✗
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Recent Approved UMKMs -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold text-gray-900">UMMK Terbaru Disetujui</h2>
            <a href="manage_umkm.php" class="text-indigo-600 hover:text-indigo-500 text-sm">
                Lihat Semua →
            </a>
        </div>

        <?php if (empty($recent_approved)): ?>
            <div class="text-center py-8 bg-gray-50 rounded-lg">
                <div class="text-gray-400 text-4xl mb-3">🏪</div>
                <p class="text-gray-600">Belum ada UMKM yang disetujui</p>
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($recent_approved as $umkm): ?>
                    <div class="border rounded-lg p-4 hover:bg-gray-50">
                        <div class="flex items-start">
                            <div class="flex-1">
                                <h3 class="font-semibold text-gray-900"><?php echo htmlspecialchars($umkm['name']); ?></h3>
                                <?php if ($umkm['category_name']): ?>
                                    <span class="inline-block bg-indigo-100 text-indigo-800 text-xs px-2 py-1 rounded mt-1">
                                        <?php echo htmlspecialchars($umkm['category_name']); ?>
                                    </span>
                                <?php endif; ?>
                                <p class="text-xs text-gray-500 mt-2">
                                    Disetujui: <?php echo date('d M Y', strtotime($umkm['created_at'])); ?>
                                </p>
                            </div>
                            <div class="text-green-500 text-xl ml-4">
                                ✓
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>