<?php
/**
 * @var string $content
 * @var array<string, mixed> $user
 * @var string $csrf
 * @var string|null $title
 * @var string $base
 * @var string $csp_nonce
 * @var string $language
 * @var callable(string): string $t
 */
$base = isset($base) ? rtrim($base, '/') : '';
$page = $page ?? '';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($language, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($t($title ?? 'Tableau de bord'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> | Mes notes</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= $base ?>/assets/css/variables.css">
    <link rel="stylesheet" href="<?= $base ?>/assets/css/style.css">
</head>
<body>
<div class="app" id="app">
    <div class="app__main">
        <?php include __DIR__ . '/partials/sidebar.php'; ?>
        <div class="overlay" id="overlay" aria-hidden="true"></div>
        <div class="app__content">
            <?php include __DIR__ . '/partials/header.php'; ?>

            <main class="content">
                <div class="container">
                    <?= $content ?>
                </div>
            </main>

            <?php include __DIR__ . '/partials/footer.php'; ?>
        </div>
    </div>
</div>

<script nonce="<?= htmlspecialchars($csp_nonce, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" src="<?= htmlspecialchars($base, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>/assets/js/app.js"></script>
</body>
</html>
