<?php
/** @var array<int, array<string, mixed>> $liste */
?>
<?php if (empty($liste)): ?>
    <div class="empty">
        <p>Aucune note pour le moment.</p>
        <span>Les notes apparaitront ici des qu'elles seront publiees.</span>
    </div>
<?php else: ?>
<?php
    $tableId = 'table-notes';
    $filters = [
        'matiere' => 'Matière',
        'type'    => 'Type',
        'periode' => 'Période',
    ];
    include __DIR__ . '/list_filters.php';
?>
<div class="table-wrap">
    <table class="table" id="table-notes">
        <thead>
            <tr>
                <th>Matiere</th>
                <th>Type</th>
                <th class="num">Coef</th>
                <th>Date</th>
                <th class="num">Note</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($liste as $n): ?>
            <?php $dateTimestamp = strtotime((string) $n['date']); ?>
            <tr data-search="<?= htmlspecialchars(strtolower((string) $n['matiere'] . ' ' . (string) $n['code']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-filter-matiere="<?= htmlspecialchars((string) $n['matiere'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-filter-type="<?= htmlspecialchars((string) $n['type'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-filter-periode="<?= htmlspecialchars((string) $n['semestre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <td>
                    <div class="cell-main"><?= htmlspecialchars((string) $n['matiere'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                    <div class="cell-sub mono"><?= htmlspecialchars((string) $n['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> &middot; <?= htmlspecialchars((string) $n['semestre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                </td>
                <td><span class="tag"><?= htmlspecialchars((string) $n['type'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></td>
                <td class="num mono"><?= htmlspecialchars((string) $n['coef'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td class="mono muted"><?= $dateTimestamp === false ? '' : htmlspecialchars(date('d/m/Y', $dateTimestamp), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                <td class="num">
                    <div class="grade grade--<?= htmlspecialchars((string) $n['niveau'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        <span class="grade__value mono"><?= number_format((float) $n['note'], 2) ?></span>
                        <span class="grade__bar"><i style="width: <?= min(100, max(0, ((float) $n['note'] / 20) * 100)) ?>%"></i></span>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
