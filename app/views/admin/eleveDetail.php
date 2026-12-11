<?php
/** @var \flight\util\Collection|array<string, mixed> $eleve */
/** @var string $base */
/** @var string $csrf */
/** @var array{type:string,message:string}|null $notice */
$e = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section class="panel">
    <div class="panel__head"><h2>Fiche de <?= $e($eleve['prenom'] . ' ' . $eleve['nom']) ?></h2><span class="tag mono"><?= $e($eleve['matricule']) ?></span></div>
    <?php if ($notice !== null): ?>
        <p class="<?= $notice['type'] === 'success' ? 'notice notice--success' : 'notice notice--error' ?>" role="status"><?= $e($notice['message']) ?></p>
    <?php endif; ?>
    <dl class="student-details">
        <dt>E-mail</dt><dd><?= $e($eleve['email']) ?></dd>
        <?php if (!empty($eleve['email_en_attente']) && strcasecmp((string) $eleve['email_en_attente'], (string) $eleve['email']) !== 0): ?>
            <dt>Nouvelle adresse en attente</dt><dd><?= $e($eleve['email_en_attente']) ?> — confirmation requise</dd>
        <?php endif; ?>
        <dt>Vérification de l’e-mail</dt>
        <dd>
            <?php if ((int) $eleve['email_verifie'] === 1): ?>
                Vérifiée<?= $eleve['email_verifie_le'] ? ' le ' . $e($eleve['email_verifie_le']) : '' ?>
            <?php else: ?>
                En attente
            <?php endif; ?>
        </dd>
        <dt>Classe actuelle</dt><dd><?= $e($eleve['classe'] ?? 'Aucune classe') ?></dd>
        <dt>Date de naissance</dt><dd><?= $e($eleve['date_naissance'] ?? 'Non renseignée') ?></dd>
        <dt>Sexe</dt><dd><?= $e($eleve['sexe'] ?? 'Non renseigné') ?></dd>
        <dt>Téléphone</dt><dd><?= $e($eleve['telephone'] ?? 'Non renseigné') ?></dd>
        <dt>Adresse</dt><dd><?= $e($eleve['adresse'] ?? 'Non renseignée') ?></dd>
    </dl>
    <div class="panel__head">
        <?php if ((int) $eleve['email_verifie'] !== 1): ?>
            <form method="post" action="<?= $e($base . '/admin/eleves/' . (int) $eleve['id'] . '/verifier-email') ?>">
                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                <button class="btn" type="submit">Confirmer la vérification de l’adresse</button>
            </form>
        <?php endif; ?>
        <a class="btn" href="<?= $e($base . '/admin/eleves/' . (int) $eleve['id'] . '/modifier') ?>">Modifier</a>
        <a class="btn" href="<?= $e($base . '/admin/eleves/' . (int) $eleve['id'] . '/notes') ?>">Voir les notes</a>
        <a class="btn" href="<?= $e($base . '/admin/eleves') ?>">Retour à la liste</a>
    </div>
</section>
