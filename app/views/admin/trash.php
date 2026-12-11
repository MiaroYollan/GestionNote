<?php
/**
 * @var array<int, \flight\util\Collection|array<string, mixed>> $eleves
 * @var array<int, \flight\util\Collection|array<string, mixed>> $matieres
 * @var array<int, \flight\util\Collection|array<string, mixed>> $professeurs
 * @var array<int, \flight\util\Collection|array<string, mixed>> $evaluations
 * @var string $base
 * @var string $csrf
 * @var array{type: string, message: string}|null $notice
 */
$e = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section class="page-heading">
    <div>
        <span class="eyebrow">Administration</span>
        <h1>Corbeille</h1>
        <p class="muted">Éléments retirés des listes actives avec leur date de suppression.</p>
    </div>
    <a class="btn" href="<?= $e($base . '/admin/gestion') ?>">Retour à la gestion</a>
</section>
<?php if ($notice !== null): ?>
    <p class="notice notice--<?= $e($notice['type']) ?>" role="status"><?= $e($notice['message']) ?></p>
<?php endif; ?>

<section class="panel">
    <div class="panel__head">
        <h2>Professeurs</h2>
        <span class="muted"><?= count($professeurs) ?> élément<?= count($professeurs) === 1 ? '' : 's' ?></span>
    </div>
    <?php if ($professeurs === []): ?>
        <p class="empty">Aucun professeur dans la corbeille.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Professeur</th><th>E-mail</th><th>Supprimé le</th><th colspan="2">Actions</th></tr></thead>
            <tbody><?php foreach ($professeurs as $professeur): ?>
                <tr>
                    <td><?= $e($professeur['prenom'] . ' ' . $professeur['nom']) ?></td>
                    <td><?= $e($professeur['email']) ?></td>
                    <td><?= $e($professeur['supprime_le']) ?></td>
                    <td><form method="post" action="<?= $e($base . '/admin/corbeille/restaurer') ?>">
                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="type" value="professeur"><input type="hidden" name="id" value="<?= (int) $professeur['id'] ?>">
                        <button class="btn" type="submit">Restaurer</button>
                    </form></td>
                    <td><form method="post" action="<?= $e($base . '/admin/corbeille/supprimer') ?>" data-confirm="Suppression définitive. Elle sera refusée si le professeur a encore des enseignements ou des notes liées. Confirmer ?">
                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="type" value="professeur"><input type="hidden" name="id" value="<?= (int) $professeur['id'] ?>">
                        <button class="btn" type="submit">Supprimer définitivement</button>
                    </form></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="panel__head">
        <h2>Élèves</h2>
        <span class="muted"><?= count($eleves) ?> élément<?= count($eleves) === 1 ? '' : 's' ?></span>
    </div>
    <?php if ($eleves === []): ?>
        <p class="empty">Aucun élève dans la corbeille.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Matricule</th><th>Élève</th><th>E-mail</th><th>Supprimé le</th><th colspan="2">Actions</th></tr></thead>
            <tbody><?php foreach ($eleves as $eleve): ?>
                <tr>
                    <td class="mono"><?= $e($eleve['matricule']) ?></td>
                    <td><?= $e($eleve['prenom'] . ' ' . $eleve['nom']) ?></td>
                    <td><?= $e($eleve['email']) ?></td>
                    <td><?= $e($eleve['supprime_le']) ?></td>
                    <td><form method="post" action="<?= $e($base . '/admin/corbeille/restaurer') ?>">
                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="type" value="eleve"><input type="hidden" name="id" value="<?= (int) $eleve['id'] ?>">
                        <button class="btn" type="submit">Restaurer</button>
                    </form></td>
                    <td><form method="post" action="<?= $e($base . '/admin/corbeille/supprimer') ?>" data-confirm="Suppression définitive. Elle sera refusée si l’élève possède des inscriptions ou des notes liées. Confirmer ?">
                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="type" value="eleve"><input type="hidden" name="id" value="<?= (int) $eleve['id'] ?>">
                        <button class="btn" type="submit">Supprimer définitivement</button>
                    </form></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="panel__head">
        <h2>Évaluations</h2>
        <span class="muted"><?= count($evaluations) ?> élément<?= count($evaluations) === 1 ? '' : 's' ?></span>
    </div>
    <?php if ($evaluations === []): ?>
        <p class="empty">Aucune évaluation dans la corbeille.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Évaluation</th><th>Matière</th><th>Classe</th><th>Date d’évaluation</th><th>Supprimée le</th><th colspan="2">Actions</th></tr></thead>
            <tbody><?php foreach ($evaluations as $evaluation): ?>
                <tr>
                    <td><?= $e($evaluation['titre']) ?></td>
                    <td><?= $e($evaluation['matiere']) ?></td>
                    <td><?= $e($evaluation['classe']) ?></td>
                    <td><?= $e($evaluation['date_evaluation']) ?></td>
                    <td><?= $e($evaluation['supprime_le']) ?></td>
                    <td><form method="post" action="<?= $e($base . '/admin/corbeille/restaurer') ?>">
                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="type" value="evaluation"><input type="hidden" name="id" value="<?= (int) $evaluation['id'] ?>">
                        <button class="btn" type="submit">Restaurer</button>
                    </form></td>
                    <td><form method="post" action="<?= $e($base . '/admin/corbeille/supprimer') ?>" data-confirm="Suppression définitive : les notes et leur historique associés à cette évaluation seront aussi effacés. Confirmer ?">
                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="type" value="evaluation"><input type="hidden" name="id" value="<?= (int) $evaluation['id'] ?>">
                        <button class="btn" type="submit">Supprimer définitivement</button>
                    </form></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>

<section class="panel">
    <div class="panel__head">
        <h2>Matières archivées</h2>
        <span class="muted"><?= count($matieres) ?> élément<?= count($matieres) === 1 ? '' : 's' ?></span>
    </div>
    <?php if ($matieres === []): ?>
        <p class="empty">Aucune matière dans la corbeille.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Code</th><th>Matière</th><th>Classe</th><th>Année scolaire</th><th>Supprimé le</th><th colspan="2">Actions</th></tr></thead>
            <tbody><?php foreach ($matieres as $matiere): ?>
                <tr>
                    <td class="mono"><?= $e($matiere['code']) ?></td>
                    <td><?= $e($matiere['nom']) ?></td>
                    <td><?= $e($matiere['classe']) ?></td>
                    <td><?= $e($matiere['annee']) ?></td>
                    <td><?= $e($matiere['supprime_le']) ?></td>
                    <td><form method="post" action="<?= $e($base . '/admin/corbeille/restaurer') ?>">
                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="type" value="matiere"><input type="hidden" name="id" value="<?= (int) $matiere['id'] ?>">
                        <button class="btn" type="submit">Restaurer</button>
                    </form></td>
                    <td><form method="post" action="<?= $e($base . '/admin/corbeille/supprimer') ?>" data-confirm="Suppression définitive. Elle sera refusée si cette matière a encore des enseignements liés. Confirmer ?">
                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><input type="hidden" name="type" value="matiere"><input type="hidden" name="id" value="<?= (int) $matiere['id'] ?>">
                        <button class="btn" type="submit">Supprimer définitivement</button>
                    </form></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>
