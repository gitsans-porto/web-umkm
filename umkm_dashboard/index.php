<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';

$user_id = $_SESSION['user_id'];

try {
    // Get user's UMKM info
    $stmt = $pdo->prepare("SELECT * FROM umkm WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $umkm = $stmt->fetch();

    if (!$umkm) {
        $_SESSION['error_message'] = 'Data UMKM tidak ditemukan. Silakan lengkapi profil Anda terlebih dahulu.';
        header('Location: profile.php');
        exit();
    }

    // Get products count
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM products WHERE umkm_id = ?");
    $stmt->execute([$umkm['id']]);
    $products_count = $stmt->fetch()['total'];

    // Get recent products
    $stmt = $pdo->prepare("
        SELECT * FROM products
        WHERE umkm_id = ?
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$umkm['id']]);
    $recent_products = $stmt->fetchAll();

} catch(PDOException $e) {
    $error = "Terjadi kesalahan saat mengambil data.";
}
?>

<?php include '../includes/header.php'; ?>

<!-- Welcome Section -->
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-900">Dashboard UMKM</h1>
    <p class="text-gray-600 mt-2">Selamat datang, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>
</div>

<?php if (isset($error)): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
        <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
    </div>
<?php endif; ?>

<!-- UMKM Status Alert -->
<?php if (!$umkm['is_approved']): ?>
    <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6">
        <div class="flex">
            <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
            </div>
            <div class="ml-3">
                <p class="text-sm text-yellow-700">
                    <strong>UMMK Anda menunggu persetujuan admin.</strong> UMKM Anda akan ditampilkan di halaman publik setelah disetujui.
                </p>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="bg-green-50 border-l-4 border-green-400 p-4 mb-6">
        <div class="flex">
            <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
            </div>
            <div class="ml-3">
                <p class="text-sm text-green-700">
                    <strong>UMMK Anda telah disetujui!</strong> UMKM Anda sudah ditampilkan di halaman publik.
                </p>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-600">Status UMKM</p>
                <p class="text-2xl font-bold <?php echo $umkm['is_approved'] ? 'text-green-600' : 'text-yellow-600'; ?>">
                    <?php echo $umkm['is_approved'] ? 'Disetujui' : 'Menunggu'; ?>
                </p>
            </div>
            <div class="<?php echo $umkm['is_approved'] ? 'text-green-600' : 'text-yellow-600'; ?> text-3xl">
                <?php echo $umkm['is_approved'] ? '✅' : '⏳'; ?>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-600">Total Produk</p>
                <p class="text-3xl font-bold text-blue-600"><?php echo $products_count; ?></p>
            </div>
            <div class="text-blue-600 text-3xl">📦</div>
        </div>
        <a href="products.php" class="mt-4 text-sm text-indigo-600 hover:text-indigo-500">
            Kelola Produk →
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-600">Tanggal Daftar</p>
                <p class="text-lg font-bold text-gray-900">
                    <?php echo date('d M Y', strtotime($umkm['created_at'])); ?>
                </p>
            </div>
            <div class="text-gray-600 text-3xl">📅</div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- UMKM Info -->
    <div class="lg:col-span-1">
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">Informasi UMKM</h2>

                <?php if ($umkm['logo_image']): ?>
                    <img src="../assets/images/<?php echo htmlspecialchars($umkm['logo_image']); ?>"
                         alt="<?php echo htmlspecialchars($umkm['name']); ?>"
                         class="w-full h-48 object-cover rounded-lg mb-4">
                <?php else: ?>
                    <div class="w-full h-48 bg-gray-200 rounded-lg flex items-center justify-center mb-4">
                        <span class="text-gray-400 text-6xl">🏪</span>
                    </div>
                <?php endif; ?>

                <h3 class="text-lg font-semibold text-gray-900 mb-2"><?php echo htmlspecialchars($umkm['name']); ?></h3>

                <?php if ($umkm['address']): ?>
                    <p class="text-gray-600 text-sm mb-2">📍 <?php echo htmlspecialchars($umkm['address']); ?></p>
                <?php endif; ?>

                <p class="text-gray-600 text-sm line-clamp-3">
                    <?php echo htmlspecialchars($umkm['description'] ?? 'Tidak ada deskripsi'); ?>
                </p>

                <a href="profile.php" class="mt-4 block w-full bg-indigo-600 hover:bg-indigo-700 text-white text-center px-4 py-2 rounded-md font-medium">
                    Edit Profil
                </a>
            </div>
        </div>
    </div>

    <!-- Recent Products -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold text-gray-900">Produk Terbaru</h2>
                <a href="products.php" class="text-indigo-600 hover:text-indigo-500 text-sm">
                    Kelola Semua →
                </a>
            </div>

            <?php if (empty($recent_products)): ?>
                <div class="text-center py-8 bg-gray-50 rounded-lg">
                    <div class="text-gray-400 text-4xl mb-3">📦</div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Belum ada produk</h3>
                    <p class="text-gray-600 mb-4">Tambahkan produk pertama Anda untuk mulai berjualan.</p>
                    <a href="products.php?action=add" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700">
                        + Tambah Produk
                    </a>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($recent_products as $product): ?>
                        <div class="border rounded-lg p-4 hover:shadow-md transition">
                            <div class="flex items-start space-x-4">
                                <?php if ($product['product_image']): ?>
                                    <img src="../assets/images/<?php echo htmlspecialchars($product['product_image']); ?>"
                                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                                         class="w-16 h-16 object-cover rounded-lg">
                                <?php else: ?>
                                    <div class="w-16 h-16 bg-gray-200 rounded-lg flex items-center justify-center">
                                        <span class="text-gray-400 text-xl">📦</span>
                                    </div>
                                <?php endif; ?>

                                <div class="flex-1">
                                    <h3 class="font-semibold text-gray-900"><?php echo htmlspecialchars($product['name']); ?></h3>
                                    <p class="text-sm text-gray-600 mt-1 line-clamp-2">
                                        <?php echo htmlspecialchars($product['description'] ?? 'Tidak ada deskripsi'); ?>
                                    </p>
                                    <div class="flex justify-between items-center mt-2">
                                        <p class="text-lg font-bold text-indigo-600">
                                            Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                                        </p>
                                        <div class="space-x-2">
                                            <a href="products.php?action=edit&id=<?php echo $product['id']; ?>"
                                               class="text-indigo-600 hover:text-indigo-500 text-sm">
                                                Edit
                                            </a>
                                            <form action="products.php" method="POST" class="inline-block">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                                <button type="submit" onclick="return confirm('Hapus produk ini?')"
                                                        class="text-red-600 hover:text-red-900 text-sm">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-4 text-center">
                    <a href="products.php?action=add" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700">
                        + Tambah Produk Baru
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="mt-8 bg-white rounded-lg shadow-md p-6">
    <h2 class="text-xl font-bold text-gray-900 mb-4">Aksi Cepat</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="profile.php" class="bg-blue-50 hover:bg-blue-100 p-4 rounded-lg text-center transition">
            <div class="text-blue-600 text-3xl mb-2">📝</div>
            <div class="font-medium text-gray-900">Edit Profil</div>
        </a>
        <a href="products.php?action=add" class="bg-green-50 hover:bg-green-100 p-4 rounded-lg text-center transition">
            <div class="text-green-600 text-3xl mb-2">➕</div>
            <div class="font-medium text-gray-900">Tambah Produk</div>
        </a>
        <a href="products.php" class="bg-purple-50 hover:bg-purple-100 p-4 rounded-lg text-center transition">
            <div class="text-purple-600 text-3xl mb-2">📦</div>
            <div class="font-medium text-gray-900">Kelola Produk</div>
        </a>
        <a href="../umkm_detail.php?id=<?php echo $umkm['id']; ?>" target="_blank" class="bg-indigo-50 hover:bg-indigo-100 p-4 rounded-lg text-center transition">
            <div class="text-indigo-600 text-3xl mb-2">👁️</div>
            <div class="font-medium text-gray-900">Lihat Publik</div>
        </a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>