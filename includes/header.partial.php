<?php
/**
 * Shared page head + nav. Include after config.php.
 * Optional vars before include: $pageTitle (string), $navUser (array|null from current_user()).
 */
$pageTitle = $pageTitle ?? 'Free Storage';
$navUser = $navUser ?? null;
// $basePath: '' when included from a root-level page, '../' when included from admin/*.php.
$basePath = $basePath ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta content="width=device-width, initial-scale=1" name="viewport">
    <title><?php echo h($pageTitle); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?php echo h($basePath); ?>style.css">
</head>
<body class="light-mode">
    <div class="mode-toggle">
        <button id="modeToggle" class="btn btn-outline-secondary glass-btn" type="button">
            <i class="bi bi-moon-stars-fill"></i>
        </button>
    </div>

    <?php if ($navUser): ?>
    <nav class="glass-nav d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
        <a href="<?php echo h($basePath); ?>index.php" class="brand fs-5">Free Storage</a>
        <div class="d-flex align-items-center gap-3">
            <span class="small opacity-75">Hi, <?php echo h($navUser['username']); ?></span>
            <?php if (!empty($navUser['is_admin'])): ?>
                <a href="<?php echo h($basePath); ?>admin/index.php" class="btn btn-sm btn-outline-secondary glass-btn">Admin</a>
            <?php endif; ?>
            <a href="<?php echo h($basePath); ?>logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </nav>
    <?php endif; ?>
