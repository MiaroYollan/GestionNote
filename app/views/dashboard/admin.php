<?php
/**
 * @var array<int, \flight\util\Collection> $notes
 * @var int $totalNotes
 * @var int $page
 * @var int $totalPages
 * @var int $lowAverageCount
 * @var bool $lowAverageOnly
 * @var string $base
 * @var array{classe: array<int, \flight\util\Collection|array<string, mixed>>} $filterOptions
 * @var array<string, string> $filters
 * @var string $query
 * @var string $sort
 * @var string $direction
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
        <h2><?= $lowAverageOnly ? 'Élèves avec une moyenne faible' : 'Moyennes des élèves' ?></h2>
        <span class="muted"><?= $totalNotes ?> résultat<?= $totalNotes > 1 ? 's' : '' ?></span>
        <a class="btn" href="<?= htmlspecialchars($base . '/admin/gestion', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Gérer classes, matières et élèves</a>
    </div>

    <?php if ($lowAverageCount > 0): ?>
        <div class="notice notice--warning" role="status">
            <p><span aria-hidden="true">⚠</span> <?= $lowAverageCount ?> élève<?= $lowAverageCount > 1 ? 's ont' : ' a' ?> une moyenne générale inférieure à <?= number_format(\App\Model\DashboardModel::LOW_AVERAGE_THRESHOLD, 0) ?>/20.</p>
            <?php if (!$lowAverageOnly): ?>
                <a class="link" href="<?= htmlspecialchars($base . '/dashboard?' . http_build_query(['alerte' => 'moyenne-faible']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Afficher les élèves concernés</a>
            <?php else: ?>
                <a class="link" href="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Afficher toutes les moyennes</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form class="list-filters" method="get" action="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-list-filter="table-notes">
        <?php if ($lowAverageOnly): ?><input type="hidden" name="alerte" value="moyenne-faible"><?php endif; ?>
        <label class="list-filters__field"><span>Recherche</span><input type="search" name="q" value="<?= htmlspecialchars($query, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="100" placeholder="Élève, matricule ou classe" data-debounce></label>
        <label class="list-filters__field">
            <span>Classe</span>
            <select name="classe" data-filter-key="classe">
                <option value="">Toutes</option>
                <?php foreach ($filterOptions['classe'] as $classe): ?>
                    <option value="<?= (int) $classe['id'] ?>" <?= $filters['classe'] === (string) $classe['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $classe['libelle'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="list-filters__field"><span>Trier par</span><select name="tri">
            <?php foreach (['eleve' => 'Élève', 'matricule' => 'Matricule', 'classe' => 'Classe', 'moyenne' => 'Moyenne'] as $key => $label): ?><option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
        </select></label>
        <label class="list-filters__field"><span>Ordre</span><select name="ordre"><option value="asc" <?= $direction === 'asc' ? 'selected' : '' ?>>Croissant (A à Z / plus petit au plus grand)</option><option value="desc" <?= $direction === 'desc' ? 'selected' : '' ?>>Décroissant (Z à A / plus grand au plus petit)</option></select></label>
        <button class="btn" type="submit">Filtrer</button>
        <a class="link" href="<?= htmlspecialchars($base . ($lowAverageOnly ? '?alerte=moyenne-faible' : ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Réinitialiser</a>
    </form>

    <?php if (empty($notes)): ?>
        <div class="empty">
            <?php if ($filters['classe'] !== ''): ?>
                <p>Aucun élève ne correspond à cette classe.</p>
            <?php else: ?>
                <p>Aucune note pour le moment.</p>
                <span>Les notes apparaîtront ici dès qu'elles seront saisies.</span>
            <?php endif; ?>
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
                    <tr data-search="<?= htmlspecialchars(strtolower($n['eleve'] . ' ' . $n['matricule'] . ' ' . $n['classe']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-filter-classe="<?= (int) $n['classe_id'] ?>">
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
                            <a class="btn" href="<?= htmlspecialchars($base . '/admin/eleves/' . (int) $n['eleve_id'] . '/notes', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Voir les notes</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPages > 1): ?>
            <?php
                $previousParams = ['page' => $page - 1, 'tri' => $sort, 'ordre' => $direction, 'q' => $query];
                $nextParams = ['page' => $page + 1, 'tri' => $sort, 'ordre' => $direction, 'q' => $query];
                if ($lowAverageOnly) {
                    $previousParams['alerte'] = 'moyenne-faible';
                    $nextParams['alerte'] = 'moyenne-faible';
                }
                if ($filters['classe'] !== '') {
                    $previousParams['classe'] = $filters['classe'];
                    $nextParams['classe'] = $filters['classe'];
                }
            ?>
            <nav class="pagination" aria-label="Pagination des moyennes">
                <?php if ($page > 1): ?>
                    <a class="btn" href="?<?= htmlspecialchars(http_build_query($previousParams), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" rel="prev">Précédent</a>
                <?php endif; ?>
                <span class="muted">Page <?= $page ?> sur <?= $totalPages ?></span>
                <?php if ($page < $totalPages): ?>
                    <a class="btn" href="?<?= htmlspecialchars(http_build_query($nextParams), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" rel="next">Suivant</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
