<?php
/**
 * @var \flight\util\Collection|array<string, mixed> $eleve
 * @var string $csrf
 * @var string $base
 */
$e = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section class="panel">
    <div class="panel__head"><h2>Confirmer la suppression de l’élève</h2></div>
    <p>Voulez-vous supprimer <strong><?= $e($eleve['prenom'] . ' ' . $eleve['nom']) ?></strong> (<?= $e($eleve['matricule']) ?>) des listes actives ?</p>
    <p class="muted">Son accès sera désactivé. Sa fiche, ses inscriptions et ses notes seront conservées pour préserver l’historique scolaire.</p>
    <form method="post" action="<?= $e($base . '/admin/eleves/' . (int) $eleve['id'] . '/supprimer') ?>">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <button class="btn" type="submit">Confirmer la suppression</button>
        <a class="link" href="<?= $e($base . '/admin/eleves') ?>">Annuler</a>
    </form>
</section>
