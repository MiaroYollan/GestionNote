<?php
/**
 * @var string $csrf
 * @var string $token
 * @var bool $validToken
 * @var string|null $error
 * @var string $base_url
 */
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nouveau mot de passe | Mes notes</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $escape($base_url . 'assets/css/variables.css') ?>">
    <link rel="stylesheet" href="<?= $escape($base_url . 'assets/css/style.css') ?>">
</head>
<body class="auth-page">
    <main class="auth-shell">
        <a class="auth-brand" href="<?= $escape($base_url) ?>" aria-label="Mes notes, accueil">
            <span class="brand__mark" aria-hidden="true">N</span>
            <span class="brand__name">Mes notes</span>
        </a>

        <section class="auth-card" aria-labelledby="auth-title">
            <header class="auth-card__header">
                <span class="auth-card__eyebrow">Sécurité du compte</span>
                <h1 class="auth-card__title" id="auth-title">Nouveau mot de passe</h1>
                <p class="auth-card__copy">Choisissez un mot de passe d’au moins 8 caractères.</p>
            </header>

            <?php if ($error): ?>
                <p class="auth-alert" role="alert"><?= $escape($error) ?></p>
            <?php endif; ?>

            <?php if ($validToken): ?>
                <form class="auth-form" method="post" action="<?= $escape($base_url . 'reinitialiser-mot-de-passe') ?>">
                    <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
                    <input type="hidden" name="token" value="<?= $escape($token) ?>">
                    <div class="auth-field">
                        <label for="password">Nouveau mot de passe</label>
                        <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required autofocus>
                    </div>
                    <div class="auth-field">
                        <label for="password-confirm">Confirmer le mot de passe</label>
                        <input id="password-confirm" type="password" name="password_confirm" minlength="8" autocomplete="new-password" required>
                    </div>
                    <button class="btn auth-submit" type="submit">Modifier le mot de passe</button>
                </form>
            <?php endif; ?>

            <p class="auth-switch"><a class="auth-link" href="<?= $escape($base_url . 'login') ?>">Retour à la connexion</a></p>
        </section>
    </main>
    <script src="<?= $escape($base_url . 'assets/js/app.js') ?>" defer></script>
</body>
</html>