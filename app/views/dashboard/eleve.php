<?php
/**
 * @var array $user
 * @var array $moyennes
 * @var array|null $generale
 * @var string $csrf
 */
?>
<h1>Mon tableau de bord</h1>

<p>Connecté en tant que <strong><?= htmlspecialchars($user['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
<form method="post" action="/logout">
  <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
  <button type="submit">Se déconnecter</button>
</form>

<?php if (!empty($generale)): ?>
  <p>Moyenne générale : <strong><?= htmlspecialchars((string) $generale['moyenne_generale']) ?>/20</strong>
     · Rang : <?= htmlspecialchars((string) $generale['rang']) ?></p>
<?php else: ?>
  <p>Aucune note n'a encore été publiée.</p>
<?php endif; ?>

<table>
  <tr><th>Matière</th><th>Moyenne</th></tr>
  <?php foreach ($moyennes as $m): ?>
    <tr>
      <td><?= htmlspecialchars($m['matiere']) ?></td>
      <td><?= htmlspecialchars((string) $m['moyenne_matiere']) ?>/20</td>
    </tr>
  <?php endforeach; ?>
</table>

<a href="/mes-notes">Voir le détail de mes notes</a>