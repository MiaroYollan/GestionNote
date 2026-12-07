<?php
/**
 * @var array<int, \flight\util\Collection> $notes
 * @var int $totalNotes
 * @var int $page
 * @var int $totalPages
 * @var string $base
 */

// Couleur selon la note : 14+ vert, 10 a 14 jaune, sous 10 rouge
$niveau = function ($moyenne): string {
    if ($moyenne >= 14) return 'high';
    if ($moyenne >= 10) return 'mid';
    return 'low';
};
?>

<section class="panel">
    <div class="panel__head">
        <h2>Moyennes des élèves</h2>
        <span class="muted"><?= $totalNotes ?> résultat<?= $totalNotes > 1 ? 's' : '' ?></span>
    </div>

    <?php if (empty($notes)): ?>
        <div class="empty">
            <p>Aucune note pour le moment.</p>
            <span>Les notes apparaîtront ici dès qu'elles seront saisies.</span>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table" id="table-notes">
                <thead>
                    <tr>
                        <th>Élève</th>
                        <th>Classe</th>
                        <th class="num">Moyenne générale</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($notes as $n): ?>
                    <?php
                        $moyenne = (float) $n['moyenne'];
                    ?>
                    <tr data-search="<?= htmlspecialchars(strtolower($n['eleve'] . ' ' . $n['matricule'] . ' ' . $n['classe'])) ?>">
                        <td>
                            <div class="cell-main"><?= htmlspecialchars($n['eleve']) ?></div>
                            <div class="cell-sub mono"><?= htmlspecialchars($n['matricule']) ?></div>
                        </td>
                        <td><span class="tag"><?= htmlspecialchars($n['classe']) ?></span></td>
                        <td class="num">
                            <div class="grade grade--<?= $niveau($moyenne) ?>">
                                <span class="grade__value mono"><?= number_format($moyenne, 2) ?>/20</span>
                                <span class="grade__bar"><i style="width: <?= min(100, ($moyenne / 20) * 100) ?>%"></i></span>
                            </div>
                        </td>
                        <td>
                            <a class="btn" href="<?= htmlspecialchars($base . '/admin/eleves/' . (int) $n['eleve_id'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Voir les notes</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Pagination des moyennes">
                <?php if ($page > 1): ?>
                    <a class="btn" href="?page=<?= $page - 1 ?>" rel="prev">Précédent</a>
                <?php endif; ?>
                <span class="muted">Page <?= $page ?> sur <?= $totalPages ?></span>
                <?php if ($page < $totalPages): ?>
                    <a class="btn" href="?page=<?= $page + 1 ?>" rel="next">Suivant</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
