<?php
/**
 * @var string[] $errors
 * @var string $csrf
 * @var array{nom: string, prenom: string, email: string} $old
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
    <title>Inscription | Mes notes</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $escape($base_url . 'assets/css/variables.css') ?>">
    <link rel="stylesheet" href="<?= $escape($base_url . 'assets/css/style.css') ?>">
</head>
<body class="auth-page">
    <main class="auth-shell auth-shell--wide">
        <a class="auth-brand" href="<?= $escape($base_url) ?>" aria-label="Mes notes, accueil">
            <span class="brand__mark" aria-hidden="true">N</span>
            <span class="brand__name">Mes notes</span>
        </a>

        <section class="auth-card" aria-labelledby="auth-title">
            <header class="auth-card__header">
                <span class="auth-card__eyebrow">Espace scolaire</span>
                <h1 class="auth-card__title" id="auth-title">Créer un compte</h1>
                <p class="auth-card__copy">Renseignez vos informations pour vous inscrire.</p>
            </header>

            <?php if ($errors): ?>
                <ul class="auth-alert" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <li>⚠ <?= $escape($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form class="auth-form" method="post" action="<?= $escape($base_url . 'register') ?>">
                <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">

                <div class="auth-field">
                    <label for="nom">Nom</label>
                    <input id="nom" name="nom" value="<?= $escape($old['nom']) ?>" autocomplete="family-name" required>
                </div>

                <div class="auth-field">
                    <label for="prenom">Prénom</label>
                    <input id="prenom" name="prenom" value="<?= $escape($old['prenom']) ?>" autocomplete="given-name" required>
                </div>

                <div class="auth-field auth-field--wide">
                    <label for="email">E-mail</label>
                    <input id="email" type="email" name="email" value="<?= $escape($old['email']) ?>" autocomplete="email" required>
                </div>

                <div class="auth-field">
                    <label for="password">Mot de passe <span>(8 caractères min.)</span></label>
                    <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required>
                </div>

                <div class="auth-field">
                    <label for="password-confirm">Confirmer le mot de passe</label>
                    <input id="password-confirm" type="password" name="password_confirm" minlength="8" autocomplete="new-password" required>
                </div>

                <button class="btn auth-submit" type="submit">Créer mon compte</button>
            </form>

            <p class="auth-switch">Déjà inscrit ? <a class="auth-link" href="<?= $escape($base_url . 'login') ?>">Se connecter</a></p>
        </section>
    </main>
    <script nonce="<?= $escape($csp_nonce) ?>" src="<?= $escape($base_url . 'assets/js/app.js') ?>" defer></script>
</body>
</html>
