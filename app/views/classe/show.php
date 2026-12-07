<?php
/**
 * @var array<string, mixed> $classe
 * @var array<int, array<string, mixed>> $enseignements
 * @var array<int, array<string, mixed>> $periodes
 * @var array{effectif: int, notes: int, moyenne: float|null, min: float|null, max: float|null, reussite: float|null, absences: int} $stats
 * @var array<int, array<string, mixed>> $students
 * @var int $total
 * @var int $page
 * @var int $totalPages
 * @var array{q: string, sexe: string, statut: string, resultat: string, tri: string, periode: int|null} $filters
 * @var int|null $matiere
 * @var string $base
 */
$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$classUrl = $base . '/prof/classes/' . (int) $classe['id'];
$current = array_filter([
    'q' => $filters['q'],
    'sexe' => $filters['sexe'],
    'statut' => $filters['statut'],
    'matiere' => $matiere,
    'periode' => $filters['periode'],
    'resultat' => $filters['resultat'],
    'tri' => $filters['tri'] === 'nom' ? '' : $filters['tri'],
], static function ($value): bool {
    return $value !== '' && $value !== null;
});
/** @param array<string, mixed> $changes */
$url = static function (array $changes) use ($classUrl, $current): string {
    $params = array_filter(array_merge($current, $changes), static function ($value): bool {
        return $value !== '' && $value !== null;
    });
    return $classUrl . ($params === [] ? '' : '?' . http_build_query($params));
};
$sortLink = static function (string $label, string $asc, string $desc) use ($filters, $url, $e): string {
    $active = in_array($filters['tri'], [$asc, $desc], true);
    $next = $filters['tri'] === $asc ? $desc : $asc;
    $arrow = !$active ? '' : ($filters['tri'] === $asc ? ' ↑' : ' ↓');
    return '<a class="sort' . ($active ? ' is-active' : '') . '" href="' . $e($url(['tri' => $next, 'page' => null])) . '">'
        . $e($label) . $arrow . '</a>';
};
$gradeClass = static function (?float $value): string {
    if ($value === null) {
        return '';
    }
    return $value >= 14 ? 'grade--high' : ($value >= 10 ? 'grade--mid' : 'grade--low');
};
$fmt = static function (?float $value): string {
    return $value === null ? '—' : number_format($value, 2);
};
$scope = $matiere === null ? 'toutes vos matières' : 'la matière choisie';
foreach ($enseignements as $ens) {
    if ((int) $ens['id'] === $matiere) {
        $scope = (string) $ens['matiere'];
    }
}
$periodLabel = 'toute l’année';
foreach ($periodes as $periode) {
    if ((int) $periode['id'] === $filters['periode']) {
        $periodLabel = (string) $periode['libelle'];
    }
}
$hasFilters = array_diff_key($current, ['tri' => true]) !== [];
?>
<nav class="breadcrumb" aria-label="Fil d’Ariane">
    <a href="<?= $e($base . '/prof/classes') ?>">Mes classes</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page"><?= $e($classe['nom']) ?></span>
</nav>

<div class="page-head">
    <div>
        <h2><?= $e($classe['nom']) ?></h2>
        <p class="muted">
            <?= $e($classe['niveau'] ?? '') ?><?= empty($classe['niveau']) ? '' : ' · ' ?>Année <?= $e($classe['annee']) ?>
            · Indicateurs pour <strong><?= $e($scope) ?></strong>, <?= $e($periodLabel) ?>
        </p>
    </div>
</div>

<div class="kpis">
    <div class="kpi"><span class="kpi__label">Effectif</span><strong class="kpi__value mono"><?= $stats['effectif'] ?></strong></div>
    <div class="kpi">
        <span class="kpi__label">Moyenne de la classe</span>
        <strong class="kpi__value mono <?= $gradeClass($stats['moyenne']) ?>"><?= $fmt($stats['moyenne']) ?></strong>
        <span class="kpi__hint">min <?= $fmt($stats['min']) ?> · max <?= $fmt($stats['max']) ?></span>
    </div>
    <div class="kpi">
        <span class="kpi__label">Taux de réussite (≥ 10)</span>
        <strong class="kpi__value mono"><?= $stats['reussite'] === null ? '—' : $e(number_format($stats['reussite'], 1)) . ' %' ?></strong>
        <span class="kpi__hint"><?= $stats['notes'] ?> élève<?= $stats['notes'] === 1 ? '' : 's' ?> noté<?= $stats['notes'] === 1 ? '' : 's' ?></span>
    </div>
    <div class="kpi"><span class="kpi__label">Absences</span><strong class="kpi__value mono"><?= $stats['absences'] ?></strong></div>
</div>

<section class="panel">
    <form method="get" action="<?= $e($classUrl) ?>" class="filters filters--panel">
        <label class="filters__search">
            Recherche
            <input type="search" name="q" value="<?= $e($filters['q']) ?>" maxlength="100" placeholder="Nom, prénom ou matricule">
        </label>
        <label>
            Matière
            <select name="matiere">
                <option value="">Toutes mes matières</option>
                <?php foreach ($enseignements as $ens): ?>
                    <option value="<?= (int) $ens['id'] ?>" <?= (int) $ens['id'] === $matiere ? 'selected' : '' ?>>
                        <?= $e($ens['matiere']) ?> (coef <?= $e(rtrim(rtrim(number_format((float) $ens['coefficient'], 2, '.', ''), '0'), '.')) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Période
            <select name="periode">
                <option value="">Toute l’année</option>
                <?php foreach ($periodes as $periode): ?>
                    <option value="<?= (int) $periode['id'] ?>" <?= (int) $periode['id'] === $filters['periode'] ? 'selected' : '' ?>>
                        <?= $e($periode['libelle']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Résultat
            <select name="resultat">
                <option value="">Tous</option>
                <option value="reussite" <?= $filters['resultat'] === 'reussite' ? 'selected' : '' ?>>Moyenne ≥ 10</option>
                <option value="echec" <?= $filters['resultat'] === 'echec' ? 'selected' : '' ?>>Moyenne &lt; 10</option>
                <option value="sans_note" <?= $filters['resultat'] === 'sans_note' ? 'selected' : '' ?>>Sans note</option>
            </select>
        </label>
        <label>
            Sexe
            <select name="sexe">
                <option value="">Tous</option>
                <option value="F" <?= $filters['sexe'] === 'F' ? 'selected' : '' ?>>Filles</option>
                <option value="M" <?= $filters['sexe'] === 'M' ? 'selected' : '' ?>>Garçons</option>
            </select>
        </label>
        <label>
            Statut
            <select name="statut">
                <option value="">Tous</option>
                <option value="inscrit" <?= $filters['statut'] === 'inscrit' ? 'selected' : '' ?>>Inscrit</option>
                <option value="redoublant" <?= $filters['statut'] === 'redoublant' ? 'selected' : '' ?>>Redoublant</option>
            </select>
        </label>
        <label>
            Trier par
            <select name="tri">
                <option value="nom" <?= $filters['tri'] === 'nom' ? 'selected' : '' ?>>Nom (A → Z)</option>
                <option value="nom_desc" <?= $filters['tri'] === 'nom_desc' ? 'selected' : '' ?>>Nom (Z → A)</option>
                <option value="matricule" <?= $filters['tri'] === 'matricule' ? 'selected' : '' ?>>Matricule</option>
                <option value="moyenne_desc" <?= $filters['tri'] === 'moyenne_desc' ? 'selected' : '' ?>>Meilleure moyenne</option>
                <option value="moyenne_asc" <?= $filters['tri'] === 'moyenne_asc' ? 'selected' : '' ?>>Plus faible moyenne</option>
            </select>
        </label>
        <div class="filters__actions">
            <button class="btn" type="submit">Filtrer</button>
            <?php if ($hasFilters): ?>
                <a class="btn btn--ghost" href="<?= $e($classUrl) ?>">Réinitialiser</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="panel__head">
        <h2>Élèves</h2>
        <span class="muted"><?= $total ?> élève<?= $total === 1 ? '' : 's' ?><?= $hasFilters ? ' correspondant aux filtres' : '' ?></span>
    </div>

    <?php if ($students === []): ?>
        <div class="empty">
            <p><?= $hasFilters ? 'Aucun élève ne correspond à ces filtres.' : 'Aucun élève inscrit dans cette classe.' ?></p>
            <?php if ($hasFilters): ?>
                <a class="link" href="<?= $e($classUrl) ?>">Effacer les filtres</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th><?= $sortLink('Matricule', 'matricule', 'matricule') ?></th>
                        <th><?= $sortLink('Élève', 'nom', 'nom_desc') ?></th>
                        <th>Sexe</th>
                        <th>Statut</th>
                        <th class="num">Absences</th>
                        <th class="num"><?= $sortLink('Moyenne', 'moyenne_desc', 'moyenne_asc') ?></th>
                        <th><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                        <?php
                        $avg = $student['moyenne'] === null ? null : (float) $student['moyenne'];
                        $detailUrl = $base . '/prof/eleves/' . (int) $student['id'] . '?classe_id=' . (int) $classe['id']
                            . ($matiere === null ? '' : '&matiere=' . $matiere)
                            . ($filters['periode'] === null ? '' : '&periode=' . $filters['periode']);
                        ?>
                        <tr>
                            <td class="mono"><?= $e($student['matricule']) ?></td>
                            <td>
                                <a class="cell-main" href="<?= $e($detailUrl) ?>"><?= $e($student['nom'] . ' ' . $student['prenom']) ?></a>
                            </td>
                            <td><?= $e($student['sexe'] ?? '—') ?></td>
                            <td>
                                <?php if ($student['statut'] === 'redoublant'): ?>
                                    <span class="tag tag--warning">Redoublant</span>
                                <?php else: ?>
                                    <span class="tag">Inscrit</span>
                                <?php endif; ?>
                            </td>
                            <td class="num mono"><?= (int) $student['absences'] ?></td>
                            <td class="num">
                                <?php if ($avg === null): ?>
                                    <span class="muted">Sans note</span>
                                <?php else: ?>
                                    <span class="grade <?= $gradeClass($avg) ?>">
                                        <span class="grade__value mono"><?= number_format($avg, 2) ?></span>
                                        <progress class="grade__meter" max="20" value="<?= $e(number_format($avg, 2, '.', '')) ?>"><?= number_format($avg, 2) ?>/20</progress>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="num"><a class="link" href="<?= $e($detailUrl) ?>">Fiche →</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Pagination">
                <?php if ($page > 1): ?>
                    <a class="btn btn--ghost" href="<?= $e($url(['page' => $page - 1])) ?>">← Précédent</a>
                <?php endif; ?>
                <span>Page <?= $page ?> sur <?= $totalPages ?></span>
                <?php if ($page < $totalPages): ?>
                    <a class="btn btn--ghost" href="<?= $e($url(['page' => $page + 1])) ?>">Suivant →</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
