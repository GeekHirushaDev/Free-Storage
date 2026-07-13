<?php
require_once __DIR__ . '/_admin_guard.php';

$userCount = (int) $conn->query('SELECT COUNT(*) c FROM users')->fetch_assoc()['c'];
$fileCount = (int) $conn->query('SELECT COUNT(*) c FROM files')->fetch_assoc()['c'];
$totalBytes = (int) ($conn->query('SELECT COALESCE(SUM(file_size),0) s FROM files')->fetch_assoc()['s']);
$bannedCount = (int) $conn->query('SELECT COUNT(*) c FROM users WHERE is_banned = 1')->fetch_assoc()['c'];

$recentFiles = $conn->query(
    'SELECT f.title, f.upload_date, u.username FROM files f
     JOIN users u ON u.id = f.user_id
     ORDER BY f.upload_date DESC LIMIT 8'
)->fetch_all(MYSQLI_ASSOC);

$navUser = $adminUser;
$basePath = '../';
$pageTitle = 'Admin - Free Storage';
require __DIR__ . '/../includes/header.partial.php';
?>
    <div class="container pb-5">
        <h1 class="mb-4">Admin Dashboard</h1>

        <div class="d-flex gap-2 mb-4 flex-wrap">
            <a href="index.php" class="btn btn-sm btn-primary">Overview</a>
            <a href="users.php" class="btn btn-sm btn-outline-secondary glass-btn">Users</a>
            <a href="files.php" class="btn btn-sm btn-outline-secondary glass-btn">Files</a>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="glass-card text-center">
                    <div class="fs-3 fw-bold"><?php echo $userCount; ?></div>
                    <div class="opacity-75">Users</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="glass-card text-center">
                    <div class="fs-3 fw-bold"><?php echo $fileCount; ?></div>
                    <div class="opacity-75">Files</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="glass-card text-center">
                    <div class="fs-3 fw-bold"><?php echo h(format_bytes($totalBytes)); ?></div>
                    <div class="opacity-75">Total Storage</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="glass-card text-center">
                    <div class="fs-3 fw-bold"><?php echo $bannedCount; ?></div>
                    <div class="opacity-75">Banned Users</div>
                </div>
            </div>
        </div>

        <div class="glass-card">
            <h5 class="mb-3">Recent Uploads</h5>
            <div class="table-responsive">
                <table class="glass-table">
                    <thead><tr><th>Title</th><th>User</th><th>Uploaded</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentFiles as $f): ?>
                        <tr>
                            <td><?php echo h($f['title']); ?></td>
                            <td><?php echo h($f['username']); ?></td>
                            <td><?php echo h($f['upload_date']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($recentFiles)): ?>
                        <tr><td colspan="3" class="text-center opacity-75">No files yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php
require __DIR__ . '/../includes/footer.partial.php';
