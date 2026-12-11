<?php
/**
 * @var array<int, \flight\util\Collection|array<string, mixed>> $students
 * @var array<int, \flight\util\Collection|array<string, mixed>> $evaluations
 * @var int $total
 * @var int $page
 * @var int $totalPages
 * @var string $type
 * @var int|null $evaluationId
 * @var int $lowAverageCount
 * @var int $overdueEvaluationCount
 * @var array<string, mixed> $user
 * @var string $base
 */
$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$formatDate = static function ($value): string {
    $timestamp = strtotime((string) $value);
    return $timestamp === false ? '' : date('d/m/Y', $timestamp);
};
?>

<nav class="breadcrumb" aria-label="Fil d’Ariane">
    <a href="<?= $e($base . '/dashboard') ?>">Tableau de bord</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">Alertes</span>
</nav>

<div class="page-head">
    <div>
        <h2>Centre des alertes</h2>
        <p class="muted">Situations scolaires qui nécessitent un suivi.</p>
    </div>
    <a class="btn" href="<?= $e($base . '/dashboard') ?>">Retour au tableau de bord</a>
</div>

<nav class="alert-tabs" aria-label="Catégories d’alertes">
    <a class="<?= $type === 'moyennes' ? 'is-active' : '' ?>" href="<?= $e($base . '/alertes?type=moyennes') ?>" <?= $type === 'moyennes' ? 'aria-current="page"' : '' ?>>
        Moyennes faibles <span><?= $lowAverageCount ?></span>
    </a>
    <a class="<?= $type === 'evaluations' ? 'is-active' : '' ?>" href="<?= $e($base . '/alertes?type=evaluations') ?>" <?= $type === 'evaluations' ? 'aria-current="page"' : '' ?>>
        Évaluations en retard <span><?= $overdueEvaluationCount ?></span>
    </a>
</nav>

<section class="panel">
    <div class="panel__head">
        <h2>
            <?php if ($type === 'moyennes'): ?>
                Moyennes inférieures à <?= number_format(\App\Model\DashboardModel::LOW_AVERAGE_THRESHOLD, 0) ?>/20
            <?php elseif ($evaluationId !== null): ?>
                Élèves sans note pour cette évaluation
            <?php else: ?>
                Évaluations passées avec notes manquantes
            <?php endif; ?>
        </h2>
        <span class="muted"><?= $total ?> résultat<?= $total === 1 ? '' : 's' ?></span>
    </div>

    <?php if ($type === 'moyennes' && $students === []): ?>
        <div class="empty">
            <p>Aucune alerte à afficher</p>
            <span>Aucun élève des classes que vous pouvez consulter n’a une moyenne sous <?= number_format(\App\Model\DashboardModel::LOW_AVERAGE_THRESHOLD, 0) ?>/20.</span>
        </div>
    <?php elseif ($type === 'moyennes'): ?>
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
                                : $base . '/prof/eleves/' . (int) $student['eleve_id'] . '?classe_id=' . (int) $student['classe_id'];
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
    <?php elseif ($evaluationId !== null && $students === []): ?>
        <div class="empty">
            <p>Aucun élève à afficher pour cette évaluation</p>
            <span>L’évaluation n’est plus en retard ou tous les élèves ont été notés.</span>
            <a class="btn" href="<?= $e($base . '/alertes?type=evaluations') ?>">Retour aux évaluations</a>
        </div>
    <?php elseif ($evaluationId !== null): ?>
        <p class="alert-context">
            <?= $e($students[0]['evaluation']) ?> · <?= $e($students[0]['matiere']) ?> ·
            <?= $e($students[0]['classe']) ?> · <?= $e($formatDate($students[0]['date_evaluation'])) ?>
        </p>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Élève</th><th>Matricule</th><th>État</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <?php
                            $detailUrl = ($user['role'] ?? null) === 'admin'
                                ? $base . '/admin/eleves/' . (int) $student['eleve_id'] . '/notes'
                                : $base . '/prof/eleves/' . (int) $student['eleve_id'] . '?classe_id=' . (int) $student['classe_id'];
                        ?>
                        <tr>
                            <td><?= $e($student['eleve']) ?></td>
                            <td class="mono"><?= $e($student['matricule']) ?></td>
                            <td><span class="tag tag--warning">Note manquante</span></td>
                            <td><a class="btn" href="<?= $e($detailUrl) ?>">Voir le dossier</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p><a class="link" href="<?= $e($base . '/alertes?type=evaluations') ?>">← Retour aux évaluations en retard</a></p>
    <?php elseif ($evaluations === []): ?>
        <div class="empty">
            <p>Aucune évaluation en retard</p>
            <span>Aucune évaluation passée n’a de note manquante pour les classes que vous pouvez consulter.</span>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Évaluation</th><th>Matière</th><th>Classe</th><th>Date</th><th class="num">Notes manquantes</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($evaluations as $evaluation): ?>
                        <?php $evaluationUrl = $base . '/alertes?' . http_build_query(['type' => 'evaluations', 'evaluation' => (int) $evaluation['evaluation_id']]); ?>
                        <tr>
                            <td><?= $e($evaluation['evaluation']) ?></td>
                            <td><?= $e($evaluation['matiere']) ?></td>
                            <td><?= $e($evaluation['classe']) ?></td>
                            <td class="mono"><?= $e($formatDate($evaluation['date_evaluation'])) ?></td>
                            <td class="num"><span class="tag tag--warning"><?= (int) $evaluation['notes_manquantes'] ?></span></td>
                            <td><a class="btn" href="<?= $e($evaluationUrl) ?>">Voir les élèves</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($evaluationId === null && $totalPages > 1): ?>
        <nav class="pagination pagination--dashboard" aria-label="Pagination des alertes">
            <div class="pagination__summary" aria-live="polite">
                Résultats <?= ($page - 1) * 10 + 1 ?>–<?= min($page * 10, $total) ?> sur <?= $total ?>
                <span>· Page <?= $page ?> sur <?= $totalPages ?></span>
            </div>
            <div class="pagination__actions">
                <?php if ($page > 1): ?>
                    <a class="btn" href="?type=<?= $e($type) ?>&amp;page=<?= $page - 1 ?>" rel="prev">‹ Précédent</a>
                <?php else: ?>
                    <span class="btn is-disabled" aria-disabled="true">‹ Précédent</span>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a class="btn" href="?type=<?= $e($type) ?>&amp;page=<?= $page + 1 ?>" rel="next">Suivant ›</a>
                <?php else: ?>
                    <span class="btn is-disabled" aria-disabled="true">Suivant ›</span>
                <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>
</section>
