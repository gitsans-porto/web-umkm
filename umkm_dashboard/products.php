<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';

$user_id = $_SESSION['user_id'];

// Get user's UMKM info
try {
    $stmt = $pdo->prepare("SELECT * FROM umkm WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $umkm = $stmt->fetch();

    if (!$umkm) {
        $_SESSION['error_message'] = 'Data UMKM tidak ditemukan. Silakan lengkapi profil Anda terlebih dahulu.';
        header('Location: profile.php');
        exit();
    }

    // Handle actions
    $action = $_GET['action'] ?? '';
    $product_id = $_GET['id'] ?? '';

    if ($action == 'delete' && $product_id && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND umkm_id = ?");
        $stmt->execute([$product_id, $umkm['id']]);
        $_SESSION['flash_message'] = 'Produk berhasil dihapus!';
        header('Location: products.php');
        exit();
    }

    // Handle form submissions (add/edit)
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = str_replace(['.', ','], '', $_POST['price']); // Remove formatting

        if (empty($name) || empty($price)) {
            $_SESSION['error_message'] = 'Nama dan harga produk harus diisi!';
        } elseif (!is_numeric($price) || $price <= 0) {
            $_SESSION['error_message'] = 'Harga harus berupa angka yang valid!';
        } else {
            try {
                $product_image = null;

                // Handle image upload for new product or edit
                if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
                    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                    $filename = $_FILES['product_image']['name'];
                    $filetype = pathinfo($filename, PATHINFO_EXTENSION);

                    if (in_array(strtolower($filetype), $allowed)) {
                        $new_filename = 'product_' . $umkm['id'] . '_' . time() . '.' . $filetype;
                        $upload_path = '../assets/images/' . $new_filename;

                        if (move_uploaded_file($_FILES['product_image']['tmp_name'], $upload_path)) {
                            $product_image = $new_filename;
                        }
                    }
                }

                if ($action == 'edit' && $product_id) {
                    // Update existing product
                    if ($product_image) {
                        // Delete old image if exists and new image uploaded
                        $stmt = $pdo->prepare("SELECT product_image FROM products WHERE id = ? AND umkm_id = ?");
                        $stmt->execute([$product_id, $umkm['id']]);
                        $old_product = $stmt->fetch();

                        if ($old_product['product_image'] && file_exists('../assets/images/' . $old_product['product_image'])) {
                            unlink('../assets/images/' . $old_product['product_image']);
                        }

                        $stmt = $pdo->prepare("
                            UPDATE products
                            SET name = ?, description = ?, price = ?, product_image = ?
                            WHERE id = ? AND umkm_id = ?
                        ");
                        $stmt->execute([$name, $description, $price, $product_image, $product_id, $umkm['id']]);
                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE products
                            SET name = ?, description = ?, price = ?
                            WHERE id = ? AND umkm_id = ?
                        ");
                        $stmt->execute([$name, $description, $price, $product_id, $umkm['id']]);
                    }

                    $_SESSION['flash_message'] = 'Produk berhasil diperbarui!';
                } else {
                    // Add new product
                    $stmt = $pdo->prepare("
                        INSERT INTO products (umkm_id, name, description, price, product_image)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$umkm['id'], $name, $description, $price, $product_image]);

                    $_SESSION['flash_message'] = 'Produk berhasil ditambahkan!';
                }

                header('Location: products.php');
                exit();

            } catch(PDOException $e) {
                $_SESSION['error_message'] = 'Terjadi kesalahan. Silakan coba lagi.';
            }
        }
    }

    // Get product data for edit
    $product = null;
    if ($action == 'edit' && $product_id) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND umkm_id = ?");
        $stmt->execute([$product_id, $umkm['id']]);
        $product = $stmt->fetch();

        if (!$product) {
            $_SESSION['error_message'] = 'Produk tidak ditemukan!';
            header('Location: products.php');
            exit();
        }
    }

    // Get all products
    $stmt = $pdo->prepare("SELECT * FROM products WHERE umkm_id = ? ORDER BY created_at DESC");
    $stmt->execute([$umkm['id']]);
    $products = $stmt->fetchAll();

} catch(PDOException $e) {
    $error = "Terjadi kesalahan saat mengambil data.";
}
?>

<?php include '../includes/header.php'; ?>

<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">Kelola Produk</h1>
    <p class="text-gray-600 mt-2">Kelola produk dan layanan yang ditawarkan oleh UMKM Anda</p>
</div>

<?php if (isset($error)): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
        <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
    </div>
<?php endif; ?>

<?php if ($action == 'add' || $action == 'edit'): ?>
    <!-- Add/Edit Product Form -->
    <div class="max-w-2xl mx-auto">
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">
                <?php echo $action == 'edit' ? 'Edit Produk' : 'Tambah Produk Baru'; ?>
            </h2>

            <form method="POST" enctype="multipart/form-data" class="space-y-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700">Nama Produk *</label>
                    <input type="text" id="name" name="name" required
                           value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="price" class="block text-sm font-medium text-gray-700">Harga *</label>
                        <input type="text" id="price" name="price" required
                               value="<?php echo $product ? number_format($product['price'], 0, ',', '.') : ''; ?>"
                               class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                               placeholder="Contoh: 50000">
                        <p class="mt-1 text-xs text-gray-500">Masukkan harga dalam Rupiah</p>
                    </div>

                    <div>
                        <label for="product_image" class="block text-sm font-medium text-gray-700">Foto Produk</label>
                        <input type="file" id="product_image" name="product_image" accept="image/*"
                               class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                        <?php if ($product && $product['product_image']): ?>
                            <p class="mt-1 text-xs text-gray-500">Foto saat ini: <?php echo htmlspecialchars($product['product_image']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700">Deskripsi Produk</label>
                    <textarea id="description" name="description" rows="4"
                              class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                              placeholder="Jelaskan detail produk, manfaat, keunggulan, dll."><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                </div>

                <div class="flex justify-end space-x-4">
                    <a href="products.php" class="px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        Batal
                    </a>
                    <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        <?php echo $action == 'edit' ? 'Update Produk' : 'Tambah Produk'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php else: ?>
    <!-- Products List -->
    <div class="mb-6">
        <a href="products.php?action=add" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
            + Tambah Produk Baru
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <?php if (empty($products)): ?>
            <div class="text-center py-12">
                <div class="text-gray-400 text-6xl mb-4">📦</div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Belum ada produk</h3>
                <p class="text-gray-600 mb-4">Tambahkan produk pertama Anda untuk mulai berjualan.</p>
                <a href="products.php?action=add" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700">
                    + Tambah Produk
                </a>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Produk
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Harga
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Tanggal Ditambahkan
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($products as $product): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <?php if ($product['product_image']): ?>
                                            <img class="h-12 w-12 rounded-lg object-cover" src="../assets/images/<?php echo htmlspecialchars($product['product_image']); ?>" alt="">
                                        <?php else: ?>
                                            <div class="h-12 w-12 rounded-lg bg-gray-200 flex items-center justify-center">
                                                <span class="text-gray-400">📦</span>
                                            </div>
                                        <?php endif; ?>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900">
                                                <?php echo htmlspecialchars($product['name']); ?>
                                            </div>
                                            <?php if ($product['description']): ?>
                                                <div class="text-sm text-gray-500 line-clamp-2">
                                                    <?php echo htmlspecialchars($product['description']); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo date('d M Y', strtotime($product['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                    <a href="products.php?action=edit&id=<?php echo $product['id']; ?>"
                                       class="text-indigo-600 hover:text-indigo-900">
                                        Edit
                                    </a>
                                    <form method="POST" class="inline-block">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <button type="submit" onclick="return confirm('Hapus produk ini?')"
                                                class="text-red-600 hover:text-red-900">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>