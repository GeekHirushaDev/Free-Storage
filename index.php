<?php
require_once 'config.php';

$userId = require_login();
$navUser = current_user($conn);
if ($navUser === null) {
    header('Location: login.php');
    exit;
}
if ((int) $navUser['is_banned'] === 1) {
    header('Location: logout.php');
    exit;
}

$stmt = $conn->prepare(
    'SELECT id, title, description, filename, file_type, file_size, upload_date, is_public, share_token
     FROM files WHERE user_id = ? ORDER BY upload_date DESC'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$files = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$appBaseUrl = rtrim((string) env('APP_BASE_URL', ''), '/');

$pageTitle = 'Free Storage';
require __DIR__ . '/includes/header.partial.php';
?>
    <div class="container pb-5">
        <h1 class="mb-4 animate__animated animate__fadeIn">Welcome, <?php echo h($navUser['username']); ?></h1>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="dropzone glass-card hoverable animate__animated animate__fadeIn" id="dropzone">
                    <p class="mb-1"><i class="bi bi-cloud-arrow-up fs-1"></i></p>
                    <p class="mb-0">Drag & Drop Files Here or Click to Upload</p>
                    <small class="opacity-75">Max size: <?php echo h(format_bytes(MAX_UPLOAD_BYTES)); ?></small>
                    <input type="file" id="fileInput" style="display:none;" accept="video/*,image/*,application/pdf">
                </div>
            </div>
            <div class="col-md-6">
                <div class="glass-card hoverable animate__animated animate__fadeIn">
                    <h5>Remote Upload</h5>
                    <form id="remoteUploadForm">
                        <div class="mb-3">
                            <input type="url" class="form-control glass-input" id="remoteUrl" placeholder="Enter direct file URL" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Upload from URL</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="progress mt-3" id="progressBar" style="display:none;">
            <div class="progress-bar" id="progress" role="progressbar" style="width:0%;">0%</div>
        </div>

        <div class="streaming-area glass-card mt-4">
            <h3>Stream Your Videos</h3>
            <video id="player" playsinline controls style="width:100%;"></video>
            <div class="mt-3">
                <label for="subtitleInput" class="form-label">Select Subtitle File (.vtt or .srt)</label>
                <input type="file" class="form-control glass-input" id="subtitleInput" accept=".vtt,.srt">
            </div>
        </div>

        <h3 class="mt-5 mb-3">Your Files</h3>
        <div class="row g-4" id="fileGrid">
            <?php if (empty($files)): ?>
                <p class="text-center opacity-75">No files uploaded yet.</p>
            <?php else: ?>
                <?php foreach ($files as $row): ?>
                <div class="col-md-4">
                    <div class="glass-card hoverable animate__animated animate__zoomIn h-100 d-flex flex-column" data-file-id="<?php echo (int) $row['id']; ?>">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="card-title mb-0"><?php echo h($row['title']); ?></h5>
                            <span class="badge <?php echo $row['is_public'] ? 'badge-public' : 'badge-private'; ?> share-badge">
                                <?php echo $row['is_public'] ? 'Public' : 'Private'; ?>
                            </span>
                        </div>
                        <p class="card-text small opacity-75"><?php echo h($row['description']); ?></p>
                        <p class="small mb-1"><strong>Type:</strong> <?php echo h(ucfirst($row['file_type'])); ?></p>
                        <p class="small mb-1"><strong>Size:</strong> <?php echo h(format_bytes((int) $row['file_size'])); ?></p>
                        <p class="small mb-2"><strong>Uploaded:</strong> <?php echo h($row['upload_date']); ?></p>

                        <?php if ($row['file_type'] === 'video'): ?>
                            <button class="btn btn-success btn-sm stream-btn mb-2" data-file="download.php?id=<?php echo (int) $row['id']; ?>" data-filename="<?php echo h($row['filename']); ?>">
                                <i class="bi bi-play-fill"></i> Stream
                            </button>
                        <?php elseif ($row['file_type'] === 'photo'): ?>
                            <img src="download.php?id=<?php echo (int) $row['id']; ?>" class="img-fluid mb-2 rounded" alt="<?php echo h($row['title']); ?>" style="max-height: 200px; object-fit: cover;">
                        <?php endif; ?>

                        <div class="mt-auto d-flex flex-wrap gap-2">
                            <a href="download.php?id=<?php echo (int) $row['id']; ?>" class="btn btn-sm btn-primary" download="<?php echo h($row['filename']); ?>">
                                <i class="bi bi-download"></i> Download
                            </a>
                            <button class="btn btn-sm btn-outline-secondary glass-btn toggle-share-btn" data-file-id="<?php echo (int) $row['id']; ?>">
                                <?php echo $row['is_public'] ? 'Make Private' : 'Make Public'; ?>
                            </button>
                            <?php if ($row['is_public'] && $row['share_token']): ?>
                                <button class="btn btn-sm btn-outline-secondary glass-btn copy-link-btn" data-link="<?php echo h($appBaseUrl . '/share.php?t=' . $row['share_token']); ?>">
                                    <i class="bi bi-link-45deg"></i> Copy Link
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        window.MAX_UPLOAD_BYTES = <?php echo (int) MAX_UPLOAD_BYTES; ?>;
        window.CSRF_TOKEN = <?php echo json_encode(csrf_token()); ?>;
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/plyr/3.7.8/plyr.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/plyr/3.7.8/plyr.css">
    <script src="assets/js/upload.js"></script>
    <script src="assets/js/player.js"></script>
<?php
require __DIR__ . '/includes/footer.partial.php';
