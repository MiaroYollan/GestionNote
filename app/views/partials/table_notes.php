<?php /* Attend $liste (tableau de notes) */ ?>
<?php if (empty($liste)): ?>
    <div class="empty">
        <p>Aucune note pour le moment.</p>
        <span>Les notes apparaitront ici des qu'elles seront publiees.</span>
    </div>
<?php else: ?>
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
            <tr data-search="<?= htmlspecialchars(strtolower($n['matiere'] . ' ' . $n['code'])) ?>">
                <td>
                    <div class="cell-main"><?= htmlspecialchars($n['matiere']) ?></div>
                    <div class="cell-sub mono"><?= htmlspecialchars($n['code']) ?> &middot; <?= $n['semestre'] ?></div>
                </td>
                <td><span class="tag"><?= htmlspecialchars($n['type']) ?></span></td>
                <td class="num mono"><?= $n['coef'] ?></td>
                <td class="mono muted"><?= date('d/m/Y', strtotime($n['date'])) ?></td>
                <td class="num">
                    <div class="grade grade--<?= $n['niveau'] ?>">
                        <span class="grade__value mono"><?= number_format($n['note'], 2) ?></span>
                        <span class="grade__bar"><i style="width: <?= ($n['note'] / 20) * 100 ?>%"></i></span>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
