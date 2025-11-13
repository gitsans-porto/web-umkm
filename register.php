<?php
require_once 'config/database.php';

// Fetch categories for the dropdown
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Terjadi kesalahan saat mengambil data kategori.";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $umkm_name = $_POST['umkm_name'];
    $umkm_description = $_POST['umkm_description'];
    $umkm_address = $_POST['umkm_address'];
    $category_id = $_POST['category_id'];

    // Validation
    if ($password !== $confirm_password) {
        $error = "Password tidak cocok!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } else {
        try {
            // Start transaction
            $pdo->beginTransaction();

            // Insert user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'umkm')");
            $stmt->execute([$username]);
            $user_id = $pdo->lastInsertId();

            // Handle logo upload
            $logo_image = null;
            if (isset($_FILES['logo_image']) && $_FILES['logo_image']['error'] == 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                $filename = $_FILES['logo_image']['name'];
                $filetype = pathinfo($filename, PATHINFO_EXTENSION);

                if (in_array(strtolower($filetype), $allowed)) {
                    $new_filename = 'logo_' . $user_id . '_' . time() . '.' . $filetype;
                    $upload_path = 'assets/images/' . $new_filename;

                    if (move_uploaded_file($_FILES['logo_image']['tmp_name'], $upload_path)) {
                        $logo_image = $new_filename;
                    }
                }
            }

            // Insert UMKM
            $stmt = $pdo->prepare("INSERT INTO umkm (user_id, name, description, address, logo_image, category_id, is_approved) VALUES (?, ?, ?, ?, ?, ?, 0)");
            $stmt->execute([$user_id, $umkm_name, $umkm_description, $umkm_address, $logo_image, $category_id]);

            // Commit transaction
            $pdo->commit();

            $_SESSION['flash_message'] = 'Pendaftaran berhasil! Akun Anda menunggu persetujuan admin. Silakan login.';
            header('Location: login.php');
            exit();

        } catch(PDOException $e) {
            $pdo->rollback();
            if ($e->getCode() == 23000) {
                $error = "Username sudah digunakan!";
            } else {
                $error = "Terjadi kesalahan. Silakan coba lagi.";
            }
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="max-w-2xl mx-auto">
    <div class="bg-white shadow-lg rounded-lg p-8">
        <h2 class="text-3xl font-bold text-gray-900 mb-6">Daftar UMKM Baru</h2>

        <?php if (isset($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
                <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="space-y-6">
            <!-- Account Information -->
            <div class="border-t pt-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Informasi Akun</h3>

                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700">Username</label>
                    <input type="text" id="username" name="username" required
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                        <input type="password" id="password" name="password" required minlength="6"
                               class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                    </div>
                    <div>
                        <label for="confirm_password" class="block text-sm font-medium text-gray-700">Konfirmasi Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="6"
                               class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                    </div>
                </div>
            </div>

            <!-- UMKM Information -->
            <div class="border-t pt-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Informasi UMKM</h3>

                <div>
                    <label for="umkm_name" class="block text-sm font-medium text-gray-700">Nama UMKM *</label>
                    <input type="text" id="umkm_name" name="umkm_name" required
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                </div>

                <div class="mt-4">
                    <label for="category_id" class="block text-sm font-medium text-gray-700">Kategori *</label>
                    <select id="category_id" name="category_id" required
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                        <option value="">Pilih Kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mt-4">
                    <label for="umkm_description" class="block text-sm font-medium text-gray-700">Deskripsi UMKM</label>
                    <textarea id="umkm_description" name="umkm_description" rows="4"
                              class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"></textarea>
                </div>

                <div class="mt-4">
                    <label for="umkm_address" class="block text-sm font-medium text-gray-700">Alamat</label>
                    <textarea id="umkm_address" name="umkm_address" rows="3"
                              class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"></textarea>
                </div>

                <div class="mt-4">
                    <label for="logo_image" class="block text-sm font-medium text-gray-700">Logo UMKM</label>
                    <input type="file" id="logo_image" name="logo_image" accept="image/*"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
                    <p class="mt-1 text-sm text-gray-500">Format: JPG, PNG, GIF. Maksimal 2MB.</p>
                </div>
            </div>

            <div class="flex justify-end space-x-4">
                <a href="login.php" class="px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    Batal
                </a>
                <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    Daftar
                </button>
            </div>
        </form>

        <div class="mt-6 text-center">
            <p class="text-sm text-gray-600">
                Sudah punya akun?
                <a href="login.php" class="font-medium text-indigo-600 hover:text-indigo-500">
                    Login di sini
                </a>
            </p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>