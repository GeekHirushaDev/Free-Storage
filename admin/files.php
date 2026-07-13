<?php
require_once __DIR__ . '/_admin_guard.php';
require_once __DIR__ . '/../includes/TelegramStorage.php';

$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();

    $action = $_POST['action'] ?? '';
    $fileId = filter_input(INPUT_POST, 'file_id', FILTER_VALIDATE_INT);

    if ($action === 'delete' && $fileId) {
        $stmt = $conn->prepare('SELECT telegram_message_id FROM files WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $fileId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row) {
            if (!empty($row['telegram_message_id'])) {
                TelegramStorage::delete((int) $row['telegram_message_id']);
            }
            $stmt = $conn->prepare('DELETE FROM files WHERE id = ?');
            $stmt->bind_param('i', $fileId);
            $stmt->execute();
            $stmt->close();
            $message = 'File deleted.';
        } else {
            $error = 'File not found.';
        }
    }
}

$search = trim($_GET['q'] ?? '');
$sql = "SELECT f.id, f.title, f.file_type, f.file_size, f.upload_date, f.is_public, u.username
        FROM files f JOIN users u ON u.id = f.user_id";
if ($search !== '') {
    $sql .= " WHERE f.title LIKE ? OR u.username LIKE ?";
}
$sql .= " ORDER BY f.upload_date DESC LIMIT 300";

$stmt = $conn->prepare($sql);
if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt->bind_param('ss', $like, $like);
}
$stmt->execute();
$files = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$navUser = $adminUser;
$basePath = '../';
$pageTitle = 'Admin - Files';
require __DIR__ . '/../includes/header.partial.php';
?>
    <div class="container pb-5">
        <h1 class="mb-4">Files</h1>

        <div class="d-flex gap-2 mb-4 flex-wrap">
            <a href="index.php" class="btn btn-sm btn-outline-secondary glass-btn">Overview</a>
            <a href="users.php" class="btn btn-sm btn-outline-secondary glass-btn">Users</a>
            <a href="files.php" class="btn btn-sm btn-primary">Files</a>
        </div>

        <?php if ($message): ?><div class="alert alert-success"><?php echo h($message); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>

        <form method="GET" class="glass-card mb-4 d-flex gap-2">
            <input type="text" name="q" class="form-control glass-input" placeholder="Search title or username..." value="<?php echo h($search); ?>">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>

        <div class="glass-card">
            <div class="table-responsive">
                <table class="glass-table">
                    <thead><tr><th>Title</th><th>Owner</th><th>Type</th><th>Size</th><th>Visibility</th><th>Uploaded</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($files as $f): ?>
                        <tr>
                            <td><?php echo h($f['title']); ?></td>
                            <td><?php echo h($f['username']); ?></td>
                            <td><?php echo h(ucfirst($f['file_type'])); ?></td>
                            <td><?php echo h(format_bytes((int) $f['file_size'])); ?></td>
                            <td><?php echo $f['is_public'] ? '<span class="badge badge-public">Public</span>' : '<span class="badge badge-private">Private</span>'; ?></td>
                            <td><?php echo h($f['upload_date']); ?></td>
                            <td>
                                <form method="POST" onsubmit="return confirm('Delete this file permanently?');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="file_id" value="<?php echo (int) $f['id']; ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($files)): ?>
                        <tr><td colspan="7" class="text-center opacity-75">No files found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php
require __DIR__ . '/../includes/footer.partial.php';
