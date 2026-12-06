<?php
    /**
     * @var string[] $errors
     * @var string $csrf
     * @var array{nom: string, prenom: string, email: string} $old
     */
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <title>Inscription</title>
</head>

<body>
    <h1>Inscription</h1>

    <?php if ($errors): ?>
        <ul role="alert">
            <?php foreach ($errors as $e): ?><li>⚠ <?= htmlspecialchars($e) ?></li><?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="/register" onsubmit="this.querySelector('button').disabled = true">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

        <label>Nom <input name="nom" value="<?= htmlspecialchars($old['nom']) ?>" required></label>
        <label>Prénom <input name="prenom" value="<?= htmlspecialchars($old['prenom']) ?>" required></label>
        <label>E-mail <input type="email" name="email" value="<?= htmlspecialchars($old['email']) ?>" required></label>
        <label>Mot de passe (8 caractères min.)
            <input type="password" name="password" minlength="8" required></label>
        <label>Confirmer le mot de passe
            <input type="password" name="password_confirm" minlength="8" required></label>

        <button type="submit">Créer mon compte</button>
    </form>

    <p>Déjà inscrit ? <a href="/login">Se connecter</a></p>
</body>

</html>