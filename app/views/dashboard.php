<?php
/**
 * @var array{id: int, email: string, role: string}|null $user
 * @var string $csrf
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><title>Accueil</title></head>
<body>
<h1>Gestion de notes</h1>

<?php if (!empty($user)): ?>
  <p>Connecté en tant que <strong><?= htmlspecialchars($user['email']) ?></strong>
     (rôle : <?= htmlspecialchars($user['role']) ?>)</p>

  <form method="post" action="/logout">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
    <button type="submit">Se déconnecter</button>
  </form>
<?php else: ?>
  <p><a href="/login">Se connecter</a> · <a href="/register">S'inscrire</a></p>
<?php endif; ?>
</body>
</html>