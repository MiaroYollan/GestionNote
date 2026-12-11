<?php
/**
 * @var string $mode
 * @var \flight\util\Collection|array<string, mixed>|null $eleve
 * @var array<string, mixed> $old
 * @var string|null $error
 * @var array<int, \flight\util\Collection|array<string, mixed>> $classes
 * @var string $csrf
 * @var string $base
 */
$e = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$value = static function (string $key, $default = '') use ($old, $eleve) {
    if (array_key_exists($key, $old)) { return $old[$key]; }
    return $eleve === null ? $default : ($eleve[$key] ?? $default);
};
$creating = $mode === 'create';
$emailValue = array_key_exists('email', $old)
    ? $old['email']
    : ($eleve !== null && !empty($eleve['email_en_attente']) ? $eleve['email_en_attente'] : $value('email'));
$action = $creating ? $base . '/admin/eleves' : $base . '/admin/eleves/' . (int) $eleve['id'] . '/modifier';
?>
<section class="panel">
    <div class="panel__head"><h2><?= $creating ? 'Créer un élève' : 'Modifier ' . $e($value('prenom') . ' ' . $value('nom')) ?></h2></div>
    <?php if ($error !== null): ?><p class="notice notice--error" role="alert"><?= $e($error) ?></p><?php endif; ?>
    <form class="list-filters" method="post" action="<?= $e($action) ?>">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <label class="list-filters__field"><span>Prénom</span><input name="prenom" value="<?= $e($value('prenom')) ?>" required maxlength="100"></label>
        <label class="list-filters__field"><span>Nom</span><input name="nom" value="<?= $e($value('nom')) ?>" required maxlength="100"></label>
        <label class="list-filters__field"><span>Nouvelle adresse e-mail</span><input type="email" name="email" value="<?= $e($emailValue) ?>" required maxlength="254"></label>
        <?php if (!$creating): ?><p class="muted">La nouvelle adresse ne remplacera l’adresse actuelle qu’après confirmation du lien envoyé à cette adresse.</p><?php endif; ?>
        <label class="list-filters__field"><span>Date de naissance</span><input type="date" name="date_naissance" value="<?= $e($value('date_naissance')) ?>"></label>
        <label class="list-filters__field"><span>Sexe</span><select name="sexe"><option value="">Non renseigné</option><option value="F" <?= $value('sexe') === 'F' ? 'selected' : '' ?>>F</option><option value="M" <?= $value('sexe') === 'M' ? 'selected' : '' ?>>M</option></select></label>
        <label class="list-filters__field"><span>Téléphone</span><input name="telephone" value="<?= $e($value('telephone')) ?>" maxlength="30"></label>
        <label class="list-filters__field"><span>Adresse</span><input name="adresse" value="<?= $e($value('adresse')) ?>" maxlength="250"></label>
        <label class="list-filters__field"><span>Classe</span><select name="classe_id"><option value="0">Aucune classe</option><?php foreach ($classes as $classe): ?><option value="<?= (int) $classe['id'] ?>" <?= (int) $value('classe_id', 0) === (int) $classe['id'] ? 'selected' : '' ?>><?= $e($classe['nom'] . ' — ' . $classe['annee']) ?></option><?php endforeach; ?></select></label>
        <?php if ($creating): ?>
            <label class="list-filters__field"><span>Mot de passe temporaire</span><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <label class="list-filters__field"><span>Confirmer le mot de passe</span><input type="password" name="password_confirm" required minlength="8" autocomplete="new-password"></label>
        <?php endif; ?>
        <button class="btn" type="submit"><?= $creating ? 'Créer le compte élève' : 'Enregistrer les modifications' ?></button>
        <a class="link" href="<?= $e($base . '/admin/eleves') ?>">Annuler</a>
    </form>
</section>
