<?php
require_once __DIR__ . '/_admin_guard.php';
require_once __DIR__ . '/../includes/TelegramStorage.php';

$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();

    $action = $_POST['action'] ?? '';
    $targetUserId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

    if (!$targetUserId) {
        $error = 'Invalid user.';
    } elseif ($targetUserId === (int) $adminUser['id']) {
        $error = 'You cannot modify your own admin account here.';
    } elseif ($action === 'toggle_ban') {
        $stmt = $conn->prepare('SELECT is_banned FROM users WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $targetUserId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row) {
            $newState = (int) $row['is_banned'] === 1 ? 0 : 1;
            $stmt = $conn->prepare('UPDATE users SET is_banned = ? WHERE id = ?');
            $stmt->bind_param('ii', $newState, $targetUserId);
            $stmt->execute();
            $stmt->close();
            $message = $newState ? 'User disabled.' : 'User re-enabled.';
        }
    } elseif ($action === 'delete') {
        $stmt = $conn->prepare('SELECT telegram_message_id FROM files WHERE user_id = ?');
        $stmt->bind_param('i', $targetUserId);
        $stmt->execute();
        $fileRows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $conn->begin_transaction();
        try {
            foreach ($fileRows as $f) {
                if (!empty($f['telegram_message_id'])) {
                    TelegramStorage::delete((int) $f['telegram_message_id']);
                }
            }
            $stmt = $conn->prepare('DELETE FROM files WHERE user_id = ?');
            $stmt->bind_param('i', $targetUserId);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare('DELETE FROM users WHERE id = ?');
            $stmt->bind_param('i', $targetUserId);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            $message = 'User and their files deleted.';
        } catch (\Throwable $e) {
            $conn->rollback();
            error_log('[admin/users.php delete] ' . $e->getMessage());
            $error = 'Failed to delete user.';
        }
    }
}

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $stmt = $conn->prepare(
        "SELECT id, username, is_admin, is_banned, created_at,
                (SELECT COUNT(*) FROM files f WHERE f.user_id = users.id) AS file_count
         FROM users WHERE username LIKE ? ORDER BY id DESC LIMIT 200"
    );
    $like = '%' . $search . '%';
    $stmt->bind_param('s', $like);
    $stmt->execute();
    $users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $users = $conn->query(
        "SELECT id, username, is_admin, is_banned, created_at,
                (SELECT COUNT(*) FROM files f WHERE f.user_id = users.id) AS file_count
         FROM users ORDER BY id DESC LIMIT 200"
    )->fetch_all(MYSQLI_ASSOC);
}

$navUser = $adminUser;
$basePath = '../';
$pageTitle = 'Admin - Users';
require __DIR__ . '/../includes/header.partial.php';
?>
    <div class="container pb-5">
        <h1 class="mb-4">Users</h1>

        <div class="d-flex gap-2 mb-4 flex-wrap">
            <a href="index.php" class="btn btn-sm btn-outline-secondary glass-btn">Overview</a>
            <a href="users.php" class="btn btn-sm btn-primary">Users</a>
            <a href="files.php" class="btn btn-sm btn-outline-secondary glass-btn">Files</a>
        </div>

        <?php if ($message): ?><div class="alert alert-success"><?php echo h($message); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>

        <form method="GET" class="glass-card mb-4 d-flex gap-2">
            <input type="text" name="q" class="form-control glass-input" placeholder="Search username..." value="<?php echo h($search); ?>">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>

        <div class="glass-card">
            <div class="table-responsive">
                <table class="glass-table">
                    <thead><tr><th>ID</th><th>Username</th><th>Files</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?php echo (int) $u['id']; ?></td>
                            <td><?php echo h($u['username']); ?><?php if ($u['is_admin']): ?> <span class="badge bg-primary">admin</span><?php endif; ?></td>
                            <td><?php echo (int) $u['file_count']; ?></td>
                            <td><?php echo $u['is_banned'] ? '<span class="badge badge-private">Banned</span>' : '<span class="badge badge-public">Active</span>'; ?></td>
                            <td><?php echo h($u['created_at']); ?></td>
                            <td class="d-flex gap-2 flex-wrap">
                                <?php if ((int) $u['id'] !== (int) $adminUser['id']): ?>
                                <form method="POST" onsubmit="return confirm('Are you sure?');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="user_id" value="<?php echo (int) $u['id']; ?>">
                                    <input type="hidden" name="action" value="toggle_ban">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary glass-btn">
                                        <?php echo $u['is_banned'] ? 'Enable' : 'Disable'; ?>
                                    </button>
                                </form>
                                <form method="POST" onsubmit="return confirm('Delete this user and ALL their files permanently?');">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="user_id" value="<?php echo (int) $u['id']; ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                                <?php else: ?>
                                    <span class="opacity-50 small">You</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($users)): ?>
                        <tr><td colspan="6" class="text-center opacity-75">No users found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php
require __DIR__ . '/../includes/footer.partial.php';
