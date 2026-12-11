<?php
/**
 * @var array<int, \flight\util\Collection|array<string, mixed>> $students
 * @var int $total
 * @var int $page
 * @var int $totalPages
 * @var array<string, mixed> $user
 * @var string $base
 */
$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>

<nav class="breadcrumb" aria-label="Fil d’Ariane">
    <a href="<?= $e($base . '/dashboard') ?>">Tableau de bord</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">Alertes</span>
</nav>

<div class="page-head">
    <div>
        <h2>Alertes de moyennes faibles</h2>
        <p class="muted">Élèves dont la moyenne générale est strictement inférieure à <?= number_format(\App\Model\DashboardModel::LOW_AVERAGE_THRESHOLD, 0) ?>/20.</p>
    </div>
    <a class="btn" href="<?= $e($base . '/dashboard') ?>">Retour au tableau de bord</a>
</div>

<section class="panel">
    <div class="panel__head">
        <h2>Élèves à suivre</h2>
        <span class="muted"><?= $total ?> résultat<?= $total === 1 ? '' : 's' ?></span>
    </div>

    <?php if ($students === []): ?>
        <div class="empty">
            <p>Aucune alerte à afficher</p>
            <span>Les élèves concernés apparaîtront ici si leur moyenne passe sous <?= number_format(\App\Model\DashboardModel::LOW_AVERAGE_THRESHOLD, 0) ?>/20.</span>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Élève</th>
                        <th>Classe</th>
                        <th class="num">Moyenne générale</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <?php
                            $average = (float) $student['moyenne'];
                            $detailUrl = ($user['role'] ?? null) === 'admin'
                                ? $base . '/admin/eleves/' . (int) $student['eleve_id'] . '/notes'
                                : $base . '/prof/eleves/' . (int) $student['eleve_id'];
                        ?>
                        <tr>
                            <td>
                                <div class="cell-main"><?= $e($student['eleve']) ?></div>
                                <div class="cell-sub mono"><?= $e($student['matricule']) ?></div>
                            </td>
                            <td><span class="tag"><?= $e($student['classe']) ?></span></td>
                            <td class="num">
                                <span class="grade grade--low"><span class="grade__value mono"><?= number_format($average, 2) ?>/20</span></span>
                            </td>
                            <td><a class="btn" href="<?= $e($detailUrl) ?>">Voir le dossier</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="pagination pagination--dashboard" aria-label="Pagination des alertes">
                <div class="pagination__summary" aria-live="polite">
                    Élèves <?= ($page - 1) * 10 + 1 ?>–<?= min($page * 10, $total) ?> sur <?= $total ?>
                    <span>· Page <?= $page ?> sur <?= $totalPages ?></span>
                </div>
                <div class="pagination__actions">
                    <?php if ($page > 1): ?>
                        <a class="btn" href="?page=<?= $page - 1 ?>" rel="prev">‹ Précédent</a>
                    <?php else: ?>
                        <span class="btn is-disabled" aria-disabled="true">‹ Précédent</span>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a class="btn" href="?page=<?= $page + 1 ?>" rel="next">Suivant ›</a>
                    <?php else: ?>
                        <span class="btn is-disabled" aria-disabled="true">Suivant ›</span>
                    <?php endif; ?>
                </div>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
