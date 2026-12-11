<?php
/** @var string $base_url */
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Page introuvable | Mes notes</title>
    <link rel="stylesheet" href="<?= $escape($base_url . 'assets/css/variables.css') ?>">
    <link rel="stylesheet" href="<?= $escape($base_url . 'assets/css/style.css') ?>">
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-card" aria-labelledby="error-title">
            <header class="auth-card__header">
                <span class="auth-card__eyebrow">Erreur 404</span>
                <h1 class="auth-card__title" id="error-title">Page introuvable</h1>
                <p class="auth-card__copy">La page demandée n’existe pas ou a été déplacée.</p>
            </header>
            <a class="btn auth-submit" href="<?= $escape($base_url) ?>">Retour à l’accueil</a>
        </section>
    </main>
</body>
</html>
