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
        // Create initial UMKM record if doesn't exist
        $stmt = $pdo->prepare("INSERT INTO umkm (user_id, name, is_approved) VALUES (?, 'UMKM Baru', 0)");
        $stmt->execute([$user_id]);

        $stmt = $pdo->prepare("SELECT * FROM umkm WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $umkm = $stmt->fetch();
    }

    // Get categories for dropdown
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();

} catch(PDOException $e) {
    $error = "Terjadi kesalahan saat mengambil data.";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $address = trim($_POST['address']);
    $category_id = $_POST['category_id'] ?? null;

    if (empty($name)) {
        $_SESSION['error_message'] = 'Nama UMKM harus diisi!';
    } else {
        try {
            // Handle logo upload
            $logo_image = $umkm['logo_image']; // Keep existing logo

            if (isset($_FILES['logo_image']) && $_FILES['logo_image']['error'] == 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $filename = $_FILES['logo_image']['name'];
                $filetype = pathinfo($filename, PATHINFO_EXTENSION);

                if (in_array(strtolower($filetype), $allowed)) {
                    // Delete old logo if exists
                    if ($umkm['logo_image'] && file_exists('../assets/images/' . $umkm['logo_image'])) {
                        unlink('../assets/images/' . $umkm['logo_image']);
                    }

                    $new_filename = 'logo_' . $user_id . '_' . time() . '.' . $filetype;
                    $upload_path = '../assets/images/' . $new_filename;

                    if (move_uploaded_file($_FILES['logo_image']['tmp_name'], $upload_path)) {
                        $logo_image = $new_filename;
                    }
                }
            }

            // Update UMKM data
            $stmt = $pdo->prepare("
                UPDATE umkm
                SET name = ?, description = ?, address = ?, logo_image = ?, category_id = ?
                WHERE user_id = ?
            ");
            $stmt->execute([$name, $description, $address, $logo_image, $category_id, $user_id]);

            $_SESSION['flash_message'] = 'Profil UMKM berhasil diperbarui!';
            header('Location: index.php');
            exit();

        } catch(PDOException $e) {
            $_SESSION['error_message'] = 'Terjadi kesalahan. Silakan coba lagi.';
        }
    }

    // Reload updated data
    $stmt = $pdo->prepare("SELECT * FROM umkm WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $umkm = $stmt->fetch();
}
?>

<?php include '../includes/header.php'; ?>

<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">Profil UMKM</h1>
    <p class="text-gray-600 mt-2">Kelola informasi UMKM Anda</p>
</div>

<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-6">
            <form method="POST" enctype="multipart/form-data" class="space-y-6">
                <!-- Logo Upload -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-4">Logo UMKM</label>
                    <div class="flex items-center space-x-6">
                        <div class="shrink-0">
                            <?php if ($umkm['logo_image']): ?>
                                <img src="../assets/images/<?php echo htmlspecialchars($umkm['logo_image']); ?>"
                                     alt="Current logo"
                                     class="h-20 w-20 object-cover rounded-full">
                            <?php else: ?>
                                <div class="h-20 w-20 bg-gray-200 rounded-full flex items-center justify-center">
                                    <span class="text-gray-400 text-2xl">🏪</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="flex-1">
                            <label class="block">
                                <span class="sr-only">Choose logo file</span>
                                <input type="file" name="logo_image" accept="image/*"
                                       class="block w-full text-sm text-gray-500
                                          file:mr-4 file:py-2 file:px-4
                                          file:rounded-full file:border-0
                                          file:text-sm file:font-semibold
                                          file:bg-indigo-50 file:text-indigo-700
                                          hover:file:bg-indigo-100">
                            </label>
                            <p class="text-xs text-gray-500 mt-1">PNG, JPG, GIF hingga 2MB</p>
                        </div>
                    </div>
                </div>

                <!-- Basic Information -->
                <div class="border-t pt-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Informasi Dasar</h3>

                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700">Nama UMKM *</label>
                        <input type="text" id="name" name="name" required
                               value="<?php echo htmlspecialchars($umkm['name']); ?>"
                               class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                    </div>

                    <div class="mt-4">
                        <label for="category_id" class="block text-sm font-medium text-gray-700">Kategori</label>
                        <select id="category_id" name="category_id"
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                            <option value="">Pilih Kategori</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"
                                        <?php echo $umkm['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Description -->
                <div class="border-t pt-6">
                    <label for="description" class="block text-sm font-medium text-gray-700">Deskripsi UMKM</label>
                    <textarea id="description" name="description" rows="5"
                              class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                              placeholder="Jelaskan tentang UMKM Anda, produk/jasa yang ditawarkan, keunggulan, dll."><?php echo htmlspecialchars($umkm['description'] ?? ''); ?></textarea>
                    <p class="mt-1 text-sm text-gray-500">Deskripsi yang baik akan membantu pelanggan mengenal UMKM Anda lebih baik.</p>
                </div>

                <!-- Address -->
                <div class="border-t pt-6">
                    <label for="address" class="block text-sm font-medium text-gray-700">Alamat Lengkap</label>
                    <textarea id="address" name="address" rows="3"
                              class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                              placeholder="Masukkan alamat lengkap UMKM Anda"><?php echo htmlspecialchars($umkm['address'] ?? ''); ?></textarea>
                </div>

                <!-- Status Info -->
                <?php if (!$umkm['is_approved']): ?>
                    <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-yellow-700">
                                    UMKM Anda saat ini <strong>menunggu persetujuan admin</strong>. Setelah disetujui, UMKM Anda akan ditampilkan di halaman publik.
                                </p>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="bg-green-50 border-l-4 border-green-400 p-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-green-700">
                                    UMKM Anda telah <strong>disetujui</strong> dan ditampilkan di halaman publik.
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Form Actions -->
                <div class="flex justify-end space-x-4 pt-6 border-t">
                    <a href="index.php" class="px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        Batal
                    </a>
                    <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>