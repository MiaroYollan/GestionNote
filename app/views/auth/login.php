<?php
/**
 * @var string|null $error
 * @var string|null $success
 * @var string $csrf
 * @var array{email: string} $old
 * @var string $base_url
 * @var string $csp_nonce
 */
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion | Mes notes</title>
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
                <span class="auth-card__eyebrow">Espace scolaire</span>
                <h1 class="auth-card__title" id="auth-title">Bon retour</h1>
                <p class="auth-card__copy">Connectez-vous pour consulter votre espace.</p>
            </header>

            <?php if ($error): ?>
                <p class="auth-alert" role="alert">⚠ <?= $escape($error) ?></p>
            <?php endif; ?>
            <?php if ($success): ?>
                <p class="notice notice--success" role="status"><?= $escape($success) ?></p>
            <?php endif; ?>

            <form class="auth-form" method="post" action="<?= $escape($base_url . 'login') ?>">
                <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
                <div class="auth-field">
                    <label for="email">E-mail</label>
                    <input id="email" type="email" name="email" value="<?= $escape($old['email']) ?>" autocomplete="email" required autofocus>
                </div>

                <div class="auth-field">
                    <label for="password">Mot de passe</label>
                    <input id="password" type="password" name="password" autocomplete="current-password" required>
                </div>

                <p class="auth-switch"><a class="auth-link" href="<?= $escape($base_url . 'mot-de-passe-oublie') ?>">Mot de passe oublié ?</a></p>

                <button class="btn auth-submit" type="submit">Se connecter</button>
            </form>

            <p class="auth-switch">Pas de compte ? <a class="auth-link" href="<?= $escape($base_url . 'register') ?>">S'inscrire</a></p>
        </section>
    </main>
    <script nonce="<?= $escape($csp_nonce) ?>" src="<?= $escape($base_url . 'assets/js/app.js') ?>" defer></script>
</body>
</html>
