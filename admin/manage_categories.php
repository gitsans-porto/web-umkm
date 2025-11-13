<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $category_id = $_POST['category_id'] ?? '';
    $category_name = trim($_POST['category_name'] ?? '');

    if (empty($category_name)) {
        $_SESSION['error_message'] = 'Nama kategori tidak boleh kosong!';
    } else {
        try {
            if ($action == 'add') {
                $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
                $stmt->execute([$category_name]);
                $_SESSION['flash_message'] = 'Kategori berhasil ditambahkan!';
            } elseif ($action == 'edit') {
                $stmt = $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?");
                $stmt->execute([$category_name, $category_id]);
                $_SESSION['flash_message'] = 'Kategori berhasil diperbarui!';
            } elseif ($action == 'delete') {
                // Check if category is being used
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM umkm WHERE category_id = ?");
                $stmt->execute([$category_id]);
                $count = $stmt->fetch()['count'];

                if ($count > 0) {
                    $_SESSION['error_message'] = 'Kategori tidak dapat dihapus karena masih digunakan oleh ' . $count . ' UMKM!';
                } else {
                    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                    $stmt->execute([$category_id]);
                    $_SESSION['flash_message'] = 'Kategori berhasil dihapus!';
                }
            }
        } catch(PDOException $e) {
            if ($e->getCode() == 23000) {
                $_SESSION['error_message'] = 'Nama kategori sudah digunakan!';
            } else {
                $_SESSION['error_message'] = 'Terjadi kesalahan. Silakan coba lagi.';
            }
        }
    }

    header('Location: manage_categories.php');
    exit();
}

// Get all categories
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Terjadi kesalahan saat mengambil data.";
}
?>

<?php include '../includes/header.php'; ?>

<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">Kelola Kategori</h1>
    <p class="text-gray-600 mt-2">Kelola kategori UMKM</p>
</div>

<?php if (isset($error)): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
        <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Add Category Form -->
    <div class="lg:col-span-1">
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">Tambah Kategori Baru</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div>
                    <label for="category_name" class="block text-sm font-medium text-gray-700 mb-1">Nama Kategori</label>
                    <input type="text" id="category_name" name="category_name" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                           placeholder="Contoh: Kuliner">
                </div>
                <button type="submit"
                        class="mt-4 w-full bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-md font-medium focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    Tambah Kategori
                </button>
            </form>
        </div>
    </div>

    <!-- Categories List -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-xl font-bold text-gray-900">Daftar Kategori</h2>
            </div>

            <?php if (empty($categories)): ?>
                <div class="text-center py-12">
                    <div class="text-gray-400 text-6xl mb-4">📁</div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Belum ada kategori</h3>
                    <p class="text-gray-600">Tambahkan kategori pertama menggunakan form di samping.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    ID
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Nama Kategori
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Jumlah UMKM
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($categories as $category): ?>
                                <?php
                                // Count UMKM in this category
                                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM umkm WHERE category_id = ? AND is_approved = 1");
                                $stmt->execute([$category['id']]);
                                $count = $stmt->fetch()['count'];
                                ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo $category['id']; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                            <?php echo $count; ?> UMKM
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                        <!-- Edit button with modal -->
                                        <button onclick="showEditModal(<?php echo $category['id']; ?>, '<?php echo htmlspecialchars($category['name']); ?>')"
                                                class="text-indigo-600 hover:text-indigo-900">
                                            Edit
                                        </button>
                                        <!-- Delete button -->
                                        <form method="POST" class="inline-block">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                                            <button type="submit" onclick="return confirm('Hapus kategori ini?')"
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
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Edit Kategori</h3>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" id="edit_category_id" name="category_id">
                <div>
                    <label for="edit_category_name" class="block text-sm font-medium text-gray-700 mb-1">Nama Kategori</label>
                    <input type="text" id="edit_category_name" name="category_name" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" onclick="hideEditModal()"
                            class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Back Button -->
<div class="mt-6 text-center">
    <a href="index.php" class="text-indigo-600 hover:text-indigo-500 font-medium">
        ← Kembali ke Dashboard
    </a>
</div>

<script>
function showEditModal(id, name) {
    document.getElementById('edit_category_id').value = id;
    document.getElementById('edit_category_name').value = name;
    document.getElementById('editModal').classList.remove('hidden');
}

function hideEditModal() {
    document.getElementById('editModal').classList.add('hidden');
}
</script>

<?php include '../includes/footer.php'; ?>