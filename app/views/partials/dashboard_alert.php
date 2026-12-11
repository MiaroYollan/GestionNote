<?php
/**
 * @var int $lowAverageCount
 * @var int $overdueEvaluationCount
 * @var string $base
 */
?>
<section class="dashboard-alerts" aria-labelledby="dashboard-alerts-title">
    <h2 id="dashboard-alerts-title">Alertes</h2>
    <div class="dashboard-alerts__list">
        <article class="dashboard-alert <?= $lowAverageCount > 0 ? 'dashboard-alert--warning' : 'dashboard-alert--clear' ?>">
            <span class="dashboard-alert__icon" aria-hidden="true"><?= $lowAverageCount > 0 ? '⚠' : '✓' ?></span>
            <div class="dashboard-alert__content">
                <h3>Moyennes faibles</h3>
                <?php if ($lowAverageCount > 0): ?>
                    <p><strong><?= $lowAverageCount ?></strong> élève<?= $lowAverageCount > 1 ? 's ont' : ' a' ?> une moyenne générale inférieure à <?= number_format(\App\Model\DashboardModel::LOW_AVERAGE_THRESHOLD, 0) ?>/20.</p>
                <?php else: ?>
                    <p>Aucun élève sous <?= number_format(\App\Model\DashboardModel::LOW_AVERAGE_THRESHOLD, 0) ?>/20.</p>
                <?php endif; ?>
            </div>
            <a class="btn dashboard-alert__action" href="<?= htmlspecialchars($base . '/alertes?type=moyennes', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                Voir la liste <span aria-hidden="true">→</span>
            </a>
        </article>

        <article class="dashboard-alert <?= $overdueEvaluationCount > 0 ? 'dashboard-alert--warning' : 'dashboard-alert--clear' ?>">
            <span class="dashboard-alert__icon" aria-hidden="true"><?= $overdueEvaluationCount > 0 ? '⚠' : '✓' ?></span>
            <div class="dashboard-alert__content">
                <h3>Évaluations en retard</h3>
                <?php if ($overdueEvaluationCount > 0): ?>
                    <p><strong><?= $overdueEvaluationCount ?></strong> évaluation<?= $overdueEvaluationCount > 1 ? 's ont' : ' a' ?> une ou plusieurs notes manquantes après la date d’évaluation.</p>
                <?php else: ?>
                    <p>Aucune évaluation passée n’a de note manquante.</p>
                <?php endif; ?>
            </div>
            <a class="btn dashboard-alert__action" href="<?= htmlspecialchars($base . '/alertes?type=evaluations', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                Voir la liste <span aria-hidden="true">→</span>
            </a>
        </article>
    </div>
</section>
