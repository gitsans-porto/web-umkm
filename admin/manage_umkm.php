<?php
require_once '../config/database.php';
require_once '../includes/auth_check.php';

// Handle approval/rejection actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $umkm_id = $_POST['umkm_id'];
    $action = $_POST['action'];

    try {
        if ($action == 'approve') {
            $stmt = $pdo->prepare("UPDATE umkm SET is_approved = 1 WHERE id = ?");
            $stmt->execute([$umkm_id]);
            $_SESSION['flash_message'] = 'UMMK berhasil disetujui!';
        } elseif ($action == 'reject') {
            $stmt = $pdo->prepare("DELETE FROM umkm WHERE id = ?");
            $stmt->execute([$umkm_id]);
            $_SESSION['flash_message'] = 'UMMK berhasil ditolak!';
        } elseif ($action == 'delete') {
            $stmt = $pdo->prepare("DELETE FROM umkm WHERE id = ?");
            $stmt->execute([$umkm_id]);
            $_SESSION['flash_message'] = 'UMMK berhasil dihapus!';
        }
    } catch(PDOException $e) {
        $_SESSION['error_message'] = 'Terjadi kesalahan. Silakan coba lagi.';
    }

    header('Location: manage_umkm.php?' . http_build_query($_GET));
    exit();
}

// Get filter
$filter = $_GET['filter'] ?? 'all';

// Build query
$sql = "
    SELECT u.*, c.name as category_name, us.username
    FROM umkm u
    LEFT JOIN categories c ON u.category_id = c.id
    LEFT JOIN users us ON u.user_id = us.id
";

if ($filter == 'pending') {
    $sql .= " WHERE u.is_approved = 0";
} elseif ($filter == 'approved') {
    $sql .= " WHERE u.is_approved = 1";
}

$sql .= " ORDER BY u.created_at DESC";

try {
    $stmt = $pdo->query($sql);
    $umkms = $stmt->fetchAll();

    // Get counts
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM umkm WHERE is_approved = 0");
    $pending_count = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM umkm WHERE is_approved = 1");
    $approved_count = $stmt->fetch()['total'];

} catch(PDOException $e) {
    $error = "Terjadi kesalahan saat mengambil data.";
}
?>

<?php include '../includes/header.php'; ?>

<div class="mb-6">
    <h1 class="text-3xl font-bold text-gray-900">Kelola UMKM</h1>
    <p class="text-gray-600 mt-2">Kelola dan pantau semua UMKM yang terdaftar</p>
</div>

<?php if (isset($error)): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
        <span class="block sm:inline"><?php echo htmlspecialchars($error); ?></span>
    </div>
<?php endif; ?>

<!-- Filter Tabs -->
<div class="bg-white rounded-lg shadow-md mb-6">
    <div class="border-b border-gray-200">
        <nav class="flex -mb-px">
            <a href="?filter=all"
               class="py-4 px-6 border-b-2 border-indigo-500 font-medium text-sm <?php echo $filter == 'all' ? 'text-indigo-600 border-indigo-500' : 'text-gray-500 border-transparent hover:text-gray-700 hover:border-gray-300'; ?>">
                Semua UMKM
            </a>
            <a href="?filter=pending"
               class="py-4 px-6 border-b-2 font-medium text-sm relative <?php echo $filter == 'pending' ? 'text-indigo-600 border-indigo-500' : 'text-gray-500 border-transparent hover:text-gray-700 hover:border-gray-300'; ?>">
                Menunggu Persetujuan
                <?php if ($pending_count > 0): ?>
                    <span class="ml-2 bg-yellow-100 text-yellow-800 text-xs px-2 py-1 rounded-full">
                        <?php echo $pending_count; ?>
                    </span>
                <?php endif; ?>
            </a>
            <a href="?filter=approved"
               class="py-4 px-6 border-b-2 font-medium text-sm <?php echo $filter == 'approved' ? 'text-indigo-600 border-indigo-500' : 'text-gray-500 border-transparent hover:text-gray-700 hover:border-gray-300'; ?>">
                Disetujui
                <span class="ml-2 bg-green-100 text-green-800 text-xs px-2 py-1 rounded-full">
                    <?php echo $approved_count; ?>
                </span>
            </a>
        </nav>
    </div>
</div>

<!-- UMKM List -->
<div class="bg-white rounded-lg shadow-md overflow-hidden">
    <?php if (empty($umkms)): ?>
        <div class="text-center py-12">
            <div class="text-gray-400 text-6xl mb-4">
                <?php echo $filter == 'pending' ? '⏳' : '🏪'; ?>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">
                <?php
                if ($filter == 'pending') {
                    echo 'Tidak ada UMKM menunggu persetujuan';
                } elseif ($filter == 'approved') {
                    echo 'Tidak ada UMKM yang disetujui';
                } else {
                    echo 'Belum ada UMKM terdaftar';
                }
                ?>
            </h3>
            <p class="text-gray-600">
                <?php
                if ($filter == 'pending') {
                    echo 'Semua UMKM telah diproses.';
                } elseif ($filter == 'approved') {
                    echo 'Belum ada UMKM yang disetujui.';
                } else {
                    echo 'Belum ada UMKM yang mendaftar.';
                }
                ?>
            </p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            UMKM
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Pemilik
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Kategori
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Status
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Tanggal Daftar
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Aksi
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($umkms as $umkm): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <?php if ($umkm['logo_image']): ?>
                                        <img class="h-10 w-10 rounded-full object-cover" src="../assets/images/<?php echo htmlspecialchars($umkm['logo_image']); ?>" alt="">
                                    <?php else: ?>
                                        <div class="h-10 w-10 rounded-full bg-gray-200 flex items-center justify-center">
                                            <span class="text-gray-400">🏪</span>
                                        </div>
                                    <?php endif; ?>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($umkm['name']); ?>
                                        </div>
                                        <?php if ($umkm['address']): ?>
                                            <div class="text-sm text-gray-500">
                                                📍 <?php echo htmlspecialchars($umkm['address']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo htmlspecialchars($umkm['username']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($umkm['category_name']): ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-indigo-100 text-indigo-800">
                                        <?php echo htmlspecialchars($umkm['category_name']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-sm text-gray-500">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($umkm['is_approved']): ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        Disetujui
                                    </span>
                                <?php else: ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                        Menunggu
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo date('d M Y', strtotime($umkm['created_at'])); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                <a href="../umkm_detail.php?id=<?php echo $umkm['id']; ?>" target="_blank"
                                   class="text-indigo-600 hover:text-indigo-900">
                                    Lihat
                                </a>

                                <?php if (!$umkm['is_approved']): ?>
                                    <form action="manage_umkm.php" method="POST" class="inline-block">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="umkm_id" value="<?php echo $umkm['id']; ?>">
                                        <button type="submit" onclick="return confirm('Setujui UMKM ini?')"
                                                class="text-green-600 hover:text-green-900">
                                            Setujui
                                        </button>
                                    </form>
                                    <form action="manage_umkm.php" method="POST" class="inline-block">
                                        <input type="hidden" name="action" value="reject">
                                        <input type="hidden" name="umkm_id" value="<?php echo $umkm['id']; ?>">
                                        <button type="submit" onclick="return confirm('Tolak UMKM ini?')"
                                                class="text-red-600 hover:text-red-900">
                                            Tolak
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form action="manage_umkm.php" method="POST" class="inline-block">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="umkm_id" value="<?php echo $umkm['id']; ?>">
                                        <button type="submit" onclick="return confirm('Hapus UMKM ini? Tindakan ini tidak dapat dibatalkan!')"
                                                class="text-red-600 hover:text-red-900">
                                            Hapus
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="mt-6 text-center">
    <a href="index.php" class="text-indigo-600 hover:text-indigo-500 font-medium">
        ← Kembali ke Dashboard
    </a>
</div>

<?php include '../includes/footer.php'; ?>