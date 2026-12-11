<?php
/**
 * @var string $csrf
 * @var string|null $error
 * @var string|null $message
 * @var string|null $resetLink
 * @var array{email: string} $old
 * @var string $base_url
 */
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mot de passe oublié | Mes notes</title>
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
                <h1 class="auth-card__title" id="auth-title">Mot de passe oublié ?</h1>
                <p class="auth-card__copy">Indiquez l’adresse e-mail associée à votre compte.</p>
            </header>

            <?php if ($error): ?>
                <p class="auth-alert" role="alert"><?= $escape($error) ?></p>
            <?php endif; ?>
            <?php if ($message): ?>
                <p class="auth-alert" role="status"><?= $escape($message) ?></p>
            <?php endif; ?>
            <?php if ($resetLink): ?>
                <p class="auth-switch">Environnement de démonstration : <a class="auth-link" href="<?= $escape($resetLink) ?>">ouvrir le formulaire de réinitialisation</a></p>
            <?php endif; ?>

            <form class="auth-form" method="post" action="<?= $escape($base_url . 'mot-de-passe-oublie') ?>">
                <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
                <div class="auth-field">
                    <label for="email">E-mail</label>
                    <input id="email" type="email" name="email" value="<?= $escape($old['email']) ?>" autocomplete="email" required autofocus>
                </div>
                <button class="btn auth-submit" type="submit">Envoyer le lien</button>
            </form>

            <p class="auth-switch"><a class="auth-link" href="<?= $escape($base_url . 'login') ?>">Retour à la connexion</a></p>
        </section>
    </main>
    <script src="<?= $escape($base_url . 'assets/js/app.js') ?>" defer></script>
</body>
</html>