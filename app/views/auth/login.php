<?php
/**
 * @var string|null $error
 * @var string $csrf
 * @var array{email: string} $old
 */

echo password_hash("admin",PASSWORD_BCRYPT,['cost'=>12]);
?>


<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <title>Connexion</title>
</head>

<body>
    <h1>Connexion</h1>

    <?php if ($error): ?>
        <p role="alert">⚠ <?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post" action="/login">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

        <label>E-mail
            <input type="email" name="email" value="<?= htmlspecialchars($old['email']) ?>" required autofocus>
        </label>
        <label>Mot de passe
            <input type="password" name="password" required>
        </label>

        <button type="submit">Se connecter</button>
    </form>

    <p>Pas de compte ? <a href="/register">S'inscrire</a></p>
</body>

</html>