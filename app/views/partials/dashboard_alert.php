<?php
/**
 * @var int $lowAverageCount
 * @var string $base
 */
?>
<section class="dashboard-alert <?= $lowAverageCount > 0 ? 'dashboard-alert--warning' : 'dashboard-alert--clear' ?>" aria-labelledby="dashboard-alert-title">
    <span class="dashboard-alert__icon" aria-hidden="true"><?= $lowAverageCount > 0 ? '⚠' : '✓' ?></span>
    <div class="dashboard-alert__content">
        <h2 id="dashboard-alert-title">Alertes</h2>
        <?php if ($lowAverageCount > 0): ?>
            <p><strong><?= $lowAverageCount ?></strong> élève<?= $lowAverageCount > 1 ? 's ont' : ' a' ?> une moyenne générale inférieure à <?= number_format(\App\Model\DashboardModel::LOW_AVERAGE_THRESHOLD, 0) ?>/20.</p>
        <?php else: ?>
            <p>Aucune moyenne générale inférieure à <?= number_format(\App\Model\DashboardModel::LOW_AVERAGE_THRESHOLD, 0) ?>/20 pour les classes que vous pouvez consulter.</p>
        <?php endif; ?>
    </div>
    <?php if ($lowAverageCount > 0): ?>
        <a class="btn dashboard-alert__action" href="<?= htmlspecialchars($base . '/alertes', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            Consulter les alertes <span aria-hidden="true">→</span>
        </a>
    <?php endif; ?>
</section>
