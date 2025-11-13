<?php
require_once 'config/database.php';

$umkm_id = $_GET['id'] ?? 0;

if (!$umkm_id) {
    header('Location: index.php');
    exit();
}

try {
    // Get UMKM details
    $stmt = $pdo->prepare("
        SELECT u.*, c.name as category_name
        FROM umkm u
        LEFT JOIN categories c ON u.category_id = c.id
        WHERE u.id = ? AND u.is_approved = 1
    ");
    $stmt->execute([$umkm_id]);
    $umkm = $stmt->fetch();

    if (!$umkm) {
        $_SESSION['error_message'] = 'UMKM tidak ditemukan atau belum disetujui.';
        header('Location: index.php');
        exit();
    }

    // Get UMKM products
    $stmt = $pdo->prepare("
        SELECT * FROM products
        WHERE umkm_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$umkm_id]);
    $products = $stmt->fetchAll();

} catch(PDOException $e) {
    $error = "Terjadi kesalahan saat mengambil data.";
}
?>

<?php include 'includes/header.php'; ?>

<?php if (isset($error)): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
        <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
    </div>
    <?php include 'includes/footer.php'; ?>
    <?php exit(); ?>
<?php endif; ?>

<!-- Breadcrumb -->
<nav class="mb-6">
    <ol class="flex items-center space-x-2 text-sm text-gray-600">
        <li><a href="index.php" class="hover:text-indigo-600">Beranda</a></li>
        <li>/</li>
        <li><a href="browse.php" class="hover:text-indigo-600">Jelajah</a></li>
        <li>/</li>
        <li class="text-gray-900"><?php echo htmlspecialchars($umkm['name']); ?></li>
    </ol>
</nav>

<!-- UMKM Details -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
    <!-- Left Column - Logo and Basic Info -->
    <div class="lg:col-span-1">
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <?php if ($umkm['logo_image']): ?>
                <img src="assets/images/<?php echo htmlspecialchars($umkm['logo_image']); ?>"
                     alt="<?php echo htmlspecialchars($umkm['name']); ?>"
                     class="w-full h-64 object-cover">
            <?php else: ?>
                <div class="w-full h-64 bg-gray-200 flex items-center justify-center">
                    <span class="text-gray-400 text-8xl">🏪</span>
                </div>
            <?php endif; ?>

            <div class="p-6">
                <h1 class="text-2xl font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($umkm['name']); ?></h1>

                <?php if ($umkm['category_name']): ?>
                    <span class="bg-indigo-100 text-indigo-800 text-sm px-3 py-1 rounded-full">
                        <?php echo htmlspecialchars($umkm['category_name']); ?>
                    </span>
                <?php endif; ?>

                <?php if ($umkm['address']): ?>
                    <div class="mt-4">
                        <h3 class="text-sm font-semibold text-gray-700 mb-1">Alamat</h3>
                        <p class="text-gray-600 text-sm">📍 <?php echo htmlspecialchars($umkm['address']); ?></p>
                    </div>
                <?php endif; ?>

                <div class="mt-4">
                    <h3 class="text-sm font-semibold text-gray-700 mb-1">Bergabung Sejak</h3>
                    <p class="text-gray-600 text-sm">
                        📅 <?php echo date('d F Y', strtotime($umkm['created_at'])); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column - Description and Products -->
    <div class="lg:col-span-2">
        <!-- Description -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Tentang UMKM</h2>
            <div class="prose max-w-none">
                <p class="text-gray-600 whitespace-pre-wrap">
                    <?php echo htmlspecialchars($umkm['description'] ?? 'Tidak ada deskripsi tersedia.'); ?>
                </p>
            </div>
        </div>

        <!-- Products -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Produk & Layanan</h2>

            <?php if (empty($products)): ?>
                <div class="text-center py-8 bg-gray-50 rounded-lg">
                    <div class="text-gray-400 text-4xl mb-3">📦</div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Belum ada produk</h3>
                    <p class="text-gray-600">UMMK ini belum menambahkan produk atau layanan.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php foreach ($products as $product): ?>
                        <div class="border rounded-lg p-4 hover:shadow-md transition">
                            <div class="flex items-start space-x-4">
                                <?php if ($product['product_image']): ?>
                                    <img src="assets/images/<?php echo htmlspecialchars($product['product_image']); ?>"
                                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                                         class="w-20 h-20 object-cover rounded-lg">
                                <?php else: ?>
                                    <div class="w-20 h-20 bg-gray-200 rounded-lg flex items-center justify-center">
                                        <span class="text-gray-400 text-2xl">📦</span>
                                    </div>
                                <?php endif; ?>

                                <div class="flex-1">
                                    <h3 class="font-semibold text-gray-900"><?php echo htmlspecialchars($product['name']); ?></h3>
                                    <p class="text-sm text-gray-600 mt-1 line-clamp-2">
                                        <?php echo htmlspecialchars($product['description'] ?? 'Tidak ada deskripsi'); ?>
                                    </p>
                                    <p class="text-lg font-bold text-indigo-600 mt-2">
                                        Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Back Button -->
<div class="text-center">
    <a href="browse.php" class="inline-flex items-center px-6 py-3 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
        ← Kembali ke Jelajah
    </a>
</div>

<?php include 'includes/footer.php'; ?>