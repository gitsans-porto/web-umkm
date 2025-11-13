<?php
require_once 'config/database.php';

// Fetch approved UMKMs with their categories
try {
    $stmt = $pdo->prepare("
        SELECT u.*, c.name as category_name
        FROM umkm u
        LEFT JOIN categories c ON u.category_id = c.id
        WHERE u.is_approved = 1
        ORDER BY u.created_at DESC
    ");
    $stmt->execute();
    $umkms = $stmt->fetchAll();

    // Count total approved UMKMs
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM umkm WHERE is_approved = 1");
    $total_umkms = $stmt->fetch()['total'];

    // Count by categories
    $stmt = $pdo->query("
        SELECT c.name, COUNT(u.id) as count
        FROM categories c
        LEFT JOIN umkm u ON c.id = u.category_id AND u.is_approved = 1
        GROUP BY c.id, c.name
        HAVING count > 0
    ");
    $categories_count = $stmt->fetchAll();

} catch(PDOException $e) {
    $error = "Terjadi kesalahan saat mengambil data.";
}
?>

<?php include 'includes/header.php'; ?>

<!-- Hero Section -->
<div class="bg-gradient-to-r from-indigo-600 to-purple-600 rounded-lg p-8 text-white mb-8">
    <div class="max-w-4xl mx-auto text-center">
        <h1 class="text-4xl font-bold mb-4">Selamat Datang di UMKM Lokal</h1>
        <p class="text-xl mb-8">Temukan dan dukung usaha mikro, kecil, dan menengah terbaik di Indonesia</p>
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="browse.php" class="bg-white text-indigo-600 px-8 py-3 rounded-lg font-semibold hover:bg-gray-100 transition">
                Jelajah UMKM
            </a>
            <a href="register.php" class="bg-transparent border-2 border-white text-white px-8 py-3 rounded-lg font-semibold hover:bg-white hover:text-indigo-600 transition">
                Daftarkan UMKM Anda
            </a>
        </div>
    </div>
</div>

<!-- Statistics -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white p-6 rounded-lg shadow-md text-center">
        <div class="text-3xl font-bold text-indigo-600 mb-2"><?php echo $total_umkms; ?></div>
        <div class="text-gray-600">UMKM Terdaftar</div>
    </div>
    <div class="bg-white p-6 rounded-lg shadow-md text-center">
        <div class="text-3xl font-bold text-green-600 mb-2"><?php echo count($categories_count); ?></div>
        <div class="text-gray-600">Kategori</div>
    </div>
    <div class="bg-white p-6 rounded-lg shadow-md text-center">
        <div class="text-3xl font-bold text-purple-600 mb-2">100%</div>
        <div class="text-gray-600">Support Lokal</div>
    </div>
</div>

<!-- Categories -->
<div class="mb-8">
    <h2 class="text-2xl font-bold text-gray-900 mb-4">Kategori Populer</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <?php foreach ($categories_count as $cat): ?>
            <a href="browse.php?category=<?php echo urlencode($cat['name']); ?>"
               class="bg-white p-4 rounded-lg shadow-md hover:shadow-lg transition text-center">
                <div class="text-2xl mb-2">
                    <?php
                    $icons = [
                        'Kuliner' => '🍜',
                        'Fashion' => '👔',
                        'Jasa' => '🔧',
                        'Kerajinan' => '🎨',
                        'Elektronik' => '📱',
                        'Kesehatan' => '🏥',
                        'Pendidikan' => '📚'
                    ];
                    echo $icons[$cat['name']] ?? '🏪';
                    ?>
                </div>
                <div class="font-semibold"><?php echo htmlspecialchars($cat['name']); ?></div>
                <div class="text-sm text-gray-600"><?php echo $cat['count']; ?> UMKM</div>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- Featured UMKMs -->
<div class="mb-8">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-2xl font-bold text-gray-900">UMKM Terbaru</h2>
        <a href="browse.php" class="text-indigo-600 hover:text-indigo-500 font-medium">Lihat Semua →</a>
    </div>

    <?php if (isset($error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
            <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php elseif (empty($umkms)): ?>
        <div class="text-center py-12 bg-gray-50 rounded-lg">
            <div class="text-gray-400 text-6xl mb-4">🏪</div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Belum ada UMKM</h3>
            <p class="text-gray-600">UMMK yang telah disetujui akan ditampilkan di sini.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach (array_slice($umkms, 0, 6) as $umkm): ?>
                <div class="bg-white rounded-lg shadow-md overflow-hidden card-hover">
                    <?php if ($umkm['logo_image']): ?>
                        <img src="assets/images/<?php echo htmlspecialchars($umkm['logo_image']); ?>"
                             alt="<?php echo htmlspecialchars($umkm['name']); ?>"
                             class="w-full h-48 object-cover">
                    <?php else: ?>
                        <div class="w-full h-48 bg-gray-200 flex items-center justify-center">
                            <span class="text-gray-400 text-6xl">🏪</span>
                        </div>
                    <?php endif; ?>

                    <div class="p-6">
                        <div class="flex justify-between items-start mb-2">
                            <h3 class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($umkm['name']); ?></h3>
                            <?php if ($umkm['category_name']): ?>
                                <span class="bg-indigo-100 text-indigo-800 text-xs px-2 py-1 rounded-full">
                                    <?php echo htmlspecialchars($umkm['category_name']); ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <p class="text-gray-600 text-sm mb-4 line-clamp-2">
                            <?php echo htmlspecialchars($umkm['description'] ?? 'Tidak ada deskripsi'); ?>
                        </p>

                        <div class="flex justify-between items-center">
                            <a href="umkm_detail.php?id=<?php echo $umkm['id']; ?>"
                               class="text-indigo-600 hover:text-indigo-500 font-medium text-sm">
                                Lihat Detail →
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Call to Action -->
<div class="bg-gradient-to-r from-green-600 to-blue-600 rounded-lg p-8 text-white text-center">
    <h2 class="text-3xl font-bold mb-4">Punya UMKM? Daftarkan Sekarang!</h2>
    <p class="text-xl mb-6">Bergabunglah dengan ratusan UMKM lainnya dan perluas jangkauan bisnis Anda</p>
    <a href="register.php" class="bg-white text-green-600 px-8 py-3 rounded-lg font-semibold hover:bg-gray-100 transition">
        Daftarkan UMKM Gratis
    </a>
</div>

<?php include 'includes/footer.php'; ?>