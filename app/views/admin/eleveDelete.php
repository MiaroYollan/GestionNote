<?php
/**
 * @var \flight\util\Collection|array<string, mixed> $eleve
 * @var string $csrf
 * @var string $base
 */
$e = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section class="panel">
    <div class="panel__head"><h2>Confirmer la désactivation du compte</h2></div>
    <p>Voulez-vous désactiver le compte de <strong><?= $e($eleve['prenom'] . ' ' . $eleve['nom']) ?></strong> (<?= $e($eleve['matricule']) ?>) ?</p>
    <p class="muted">La fiche, les inscriptions et les notes sont conservées dans la base.</p>
    <form method="post" action="<?= $e($base . '/admin/eleves/' . (int) $eleve['id'] . '/supprimer') ?>">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <button class="btn" type="submit">Confirmer la désactivation</button>
        <a class="link" href="<?= $e($base . '/admin/eleves') ?>">Annuler</a>
    </form>
</section>
