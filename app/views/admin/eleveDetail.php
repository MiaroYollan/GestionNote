<?php
/** @var \flight\util\Collection|array<string, mixed> $eleve */
/** @var string $base */
$e = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section class="panel">
    <div class="panel__head"><h2>Fiche de <?= $e($eleve['prenom'] . ' ' . $eleve['nom']) ?></h2><span class="tag mono"><?= $e($eleve['matricule']) ?></span></div>
    <dl class="student-details">
        <dt>E-mail</dt><dd><?= $e($eleve['email']) ?></dd>
        <dt>Classe actuelle</dt><dd><?= $e($eleve['classe'] ?? 'Aucune classe') ?></dd>
        <dt>Date de naissance</dt><dd><?= $e($eleve['date_naissance'] ?? 'Non renseignée') ?></dd>
        <dt>Sexe</dt><dd><?= $e($eleve['sexe'] ?? 'Non renseigné') ?></dd>
        <dt>Téléphone</dt><dd><?= $e($eleve['telephone'] ?? 'Non renseigné') ?></dd>
        <dt>Adresse</dt><dd><?= $e($eleve['adresse'] ?? 'Non renseignée') ?></dd>
    </dl>
    <div class="panel__head">
        <a class="btn" href="<?= $e($base . '/admin/eleves/' . (int) $eleve['id'] . '/modifier') ?>">Modifier</a>
        <a class="btn" href="<?= $e($base . '/admin/eleves/' . (int) $eleve['id'] . '/notes') ?>">Voir les notes</a>
        <a class="btn" href="<?= $e($base . '/admin/eleves') ?>">Retour à la liste</a>
    </div>
</section>
