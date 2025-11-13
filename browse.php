<?php
require_once 'config/database.php';

// Get search parameters
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';

// Build query
$sql = "
    SELECT u.*, c.name as category_name
    FROM umkm u
    LEFT JOIN categories c ON u.category_id = c.id
    WHERE u.is_approved = 1
";
$params = [];

if ($search) {
    $sql .= " AND (u.name LIKE ? OR u.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category_filter) {
    $sql .= " AND c.name = ?";
    $params[] = $category_filter;
}

$sql .= " ORDER BY u.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $umkms = $stmt->fetchAll();

    // Get all categories for filter
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();

} catch(PDOException $e) {
    $error = "Terjadi kesalahan saat mengambil data.";
}
?>

<?php include 'includes/header.php'; ?>

<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900 mb-2">Jelajah UMKM</h1>
    <p class="text-gray-600">Temukan UMKM terbaik sesuai kebutuhan Anda</p>
</div>

<!-- Search and Filter -->
<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <form method="GET" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Cari UMKM</label>
                <input type="text" id="search" name="search"
                       value="<?php echo htmlspecialchars($search); ?>"
                       placeholder="Masukkan nama UMKM atau kata kunci..."
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Kategori</label>
                <select id="category" name="category"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo htmlspecialchars($category['name']); ?>"
                                <?php echo $category_filter === $category['name'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="flex justify-between items-center">
            <div class="text-sm text-gray-600">
                <?php if (!empty($umkms)): ?>
                    Menampilkan <?php echo count($umkms); ?> UMKM
                <?php endif; ?>
            </div>
            <div class="space-x-2">
                <a href="browse.php" class="px-4 py-2 text-gray-600 hover:text-gray-800">
                    Reset
                </a>
                <button type="submit"
                        class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    Cari
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Results -->
<div>
    <?php if (isset($error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
            <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
        </div>
    <?php elseif (empty($umkms)): ?>
        <div class="text-center py-12 bg-gray-50 rounded-lg">
            <div class="text-gray-400 text-6xl mb-4">🔍</div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Tidak ada UMKM ditemukan</h3>
            <p class="text-gray-600">
                <?php if ($search || $category_filter): ?>
                    Coba ubah kata kunci atau filter pencarian Anda.
                <?php else: ?>
                    Belum ada UMKM yang tersedia saat ini.
                <?php endif; ?>
            </p>
            <?php if ($search || $category_filter): ?>
                <a href="browse.php" class="mt-4 inline-block text-indigo-600 hover:text-indigo-500 font-medium">
                    Hapus filter
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($umkms as $umkm): ?>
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

                        <p class="text-gray-600 text-sm mb-3 line-clamp-3">
                            <?php echo htmlspecialchars($umkm['description'] ?? 'Tidak ada deskripsi'); ?>
                        </p>

                        <?php if ($umkm['address']): ?>
                            <p class="text-gray-500 text-xs mb-3 line-clamp-1">
                                📍 <?php echo htmlspecialchars($umkm['address']); ?>
                            </p>
                        <?php endif; ?>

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

<?php include 'includes/footer.php'; ?>