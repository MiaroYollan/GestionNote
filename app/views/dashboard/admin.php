<?php
/**
 * @var array<int, \flight\util\Collection> $notes
 * @var int $totalNotes
 * @var int $page
 * @var int $totalPages
 * @var int $lowAverageCount
 * @var string $base
 * @var array{classe: array<int, \flight\util\Collection|array<string, mixed>>} $filterOptions
 * @var array<string, string> $filters
 * @var string $query
 * @var string $sort
 * @var string $direction
 * @var callable(string): string $t
 */

// Couleur selon la note : 14+ vert, 10 a 14 jaune, sous 10 rouge
$niveau = function ($moyenne): string {
    if ($moyenne >= 14) return 'high';
    if ($moyenne >= 10) return 'mid';
    return 'low';
};
?>

<?php include __DIR__ . '/../partials/dashboard_alert.php'; ?>

<section class="panel">
    <div class="panel__head">
        <h2><?= htmlspecialchars($t('Moyennes des élèves'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
        <span class="muted"><?= $totalNotes ?> <?= htmlspecialchars($t($totalNotes > 1 ? 'résultats' : 'résultat'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
        <a class="btn" href="<?= htmlspecialchars($base . '/admin/gestion', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($t('Gérer classes, matières et élèves'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
    </div>

<<<<<<< HEAD
    <form class="list-filters" method="get" action="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-list-filter="table-notes">
        <label class="list-filters__field"><span><?= htmlspecialchars($t('Recherche'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span><input type="search" name="q" value="<?= htmlspecialchars($query, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="100" placeholder="<?= htmlspecialchars($t('Élève, matricule ou classe'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-debounce></label>
        <label class="list-filters__field">
            <span><?= htmlspecialchars($t('Classe'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <select name="classe" data-filter-key="classe">
                <option value=""><?= htmlspecialchars($t('Toutes'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
=======
    <form class="list-filters" method="get" action="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <label class="list-filters__field"><span>Recherche</span><input type="search" name="q" value="<?= htmlspecialchars($query, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="100" placeholder="Élève, matricule ou classe" data-debounce></label>
        <label class="list-filters__field">
            <span>Classe</span>
            <select name="classe">
                <option value="">Toutes</option>
>>>>>>> alerte
                <?php foreach ($filterOptions['classe'] as $classe): ?>
                    <option value="<?= (int) $classe['id'] ?>" <?= $filters['classe'] === (string) $classe['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $classe['libelle'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="list-filters__field"><span><?= htmlspecialchars($t('Trier par'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span><select name="tri">
            <?php foreach (['eleve' => 'Élève', 'matricule' => 'Matricule', 'classe' => 'Classe', 'moyenne' => 'Moyenne'] as $key => $label): ?><option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= htmlspecialchars($t($label), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option><?php endforeach; ?>
        </select></label>
<<<<<<< HEAD
        <label class="list-filters__field"><span><?= htmlspecialchars($t('Ordre'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span><select name="ordre"><option value="asc" <?= $direction === 'asc' ? 'selected' : '' ?>><?= htmlspecialchars($t('Croissant (A à Z / plus petit au plus grand)'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option><option value="desc" <?= $direction === 'desc' ? 'selected' : '' ?>><?= htmlspecialchars($t('Décroissant (Z à A / plus grand au plus petit)'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option></select></label>
        <button class="btn" type="submit"><?= htmlspecialchars($t('Filtrer'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></button>
        <a class="link" href="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($t('Réinitialiser'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
=======
        <label class="list-filters__field"><span>Ordre</span><select name="ordre"><option value="asc" <?= $direction === 'asc' ? 'selected' : '' ?>>Croissant (A à Z / plus petit au plus grand)</option><option value="desc" <?= $direction === 'desc' ? 'selected' : '' ?>>Décroissant (Z à A / plus grand au plus petit)</option></select></label>
        <button class="btn" type="submit">Appliquer les filtres</button>
        <a class="link" href="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Réinitialiser</a>
>>>>>>> alerte
    </form>

    <?php if (empty($notes)): ?>
        <div class="empty">
<<<<<<< HEAD
            <?php if ($filters['classe'] !== ''): ?>
                <p><?= htmlspecialchars($t('Aucun élève ne correspond à cette classe.'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
=======
            <?php if ($filters['classe'] !== '' || $query !== ''): ?>
                <p>Aucun élève ne correspond à ces filtres.</p>
                <span>Modifiez ou réinitialisez votre recherche.</span>
>>>>>>> alerte
            <?php else: ?>
                <p><?= htmlspecialchars($t('Aucune note pour le moment.'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <span><?= htmlspecialchars($t('Les notes apparaîtront ici dès qu’elles seront saisies.'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table" id="table-notes">
                <thead>
                    <tr>
                        <th><?= htmlspecialchars($t('Élève'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></th>
                        <th><?= htmlspecialchars($t('Classe'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></th>
                        <th class="num"><?= htmlspecialchars($t('Moyenne générale'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></th>
                        <th><?= htmlspecialchars($t('Actions'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></th>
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
                            <a class="btn" href="<?= htmlspecialchars($base . '/admin/eleves/' . (int) $n['eleve_id'] . '/notes', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($t('Voir les notes'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
            $paginationParams = [
                'tri' => $sort,
                'ordre' => $direction,
                'q' => $query,
                'classe' => $filters['classe'],
            ];
            $paginationParams = array_filter($paginationParams, static function (string $value): bool {
                return $value !== '';
            });
            $pageUrl = static function (int $targetPage) use ($paginationParams): string {
                return '?' . http_build_query($paginationParams + ['page' => $targetPage]);
            };
            $firstResult = ($page - 1) * 10 + 1;
            $lastResult = min($page * 10, $totalNotes);
        ?>
        <nav class="pagination pagination--dashboard" aria-label="Pagination des moyennes">
            <div class="pagination__summary" aria-live="polite">
                Élèves <?= $firstResult ?>–<?= $lastResult ?> sur <?= $totalNotes ?>
                <span>· Page <?= $page ?> sur <?= $totalPages ?></span>
            </div>
            <div class="pagination__actions">
                <?php if ($page > 1): ?>
                    <a class="btn" href="<?= htmlspecialchars($pageUrl(1), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" aria-label="Première page">« Début</a>
                    <a class="btn" href="<?= htmlspecialchars($pageUrl($page - 1), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" rel="prev">‹ Précédent</a>
                <?php else: ?>
                    <span class="btn is-disabled" aria-disabled="true">« Début</span>
                    <span class="btn is-disabled" aria-disabled="true">‹ Précédent</span>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a class="btn" href="<?= htmlspecialchars($pageUrl($page + 1), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" rel="next">Suivant ›</a>
                    <a class="btn" href="<?= htmlspecialchars($pageUrl($totalPages), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" aria-label="Dernière page">Fin »</a>
                <?php else: ?>
                    <span class="btn is-disabled" aria-disabled="true">Suivant ›</span>
                    <span class="btn is-disabled" aria-disabled="true">Fin »</span>
                <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>
</section>
