<?php
/**
 * @var array<int, array<string, mixed>> $classes
 * @var string $base
 * @var string $query
 * @var string $sort
 * @var string $direction
 * @var int $lowAverageCount
 */
$totalEleves = 0;
$totalEvaluations = 0;
$moyennes = [];
foreach ($classes as $class) {
    $totalEleves += (int) $class['effectif'];
    $totalEvaluations += (int) $class['evaluations'];
    if ($class['moyenne'] !== null) {
        $moyennes[] = (float) $class['moyenne'];
    }
}
$moyenne = $moyennes === [] ? null : array_sum($moyennes) / count($moyennes);
?>
<div class="kpis">
    <div class="kpi"><span class="kpi__label">Classes</span><strong class="kpi__value mono"><?= count($classes) ?></strong></div>
    <div class="kpi"><span class="kpi__label">Élèves suivis</span><strong class="kpi__value mono"><?= $totalEleves ?></strong></div>
    <div class="kpi"><span class="kpi__label">Évaluations</span><strong class="kpi__value mono"><?= $totalEvaluations ?></strong></div>
    <div class="kpi">
        <span class="kpi__label">Moyenne de mes matières</span>
        <strong class="kpi__value mono"><?= $moyenne === null ? '—' : number_format($moyenne, 2) ?></strong>
    </div>
</div>

<?php include __DIR__ . '/../partials/dashboard_alert.php'; ?>

<div class="page-head">
    <div>
        <h2>Mes classes</h2>
        <p class="muted">Moyenne = moyenne des notes sur 20 dans vos matières (absences exclues).</p>
    </div>
</div>

<form class="list-filters" method="get" action="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <label class="list-filters__field"><span>Rechercher une classe</span><input type="search" name="q" value="<?= htmlspecialchars($query, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="100" placeholder="Nom, niveau ou matière" data-debounce></label>
    <label class="list-filters__field"><span>Trier par</span><select name="tri"><?php foreach (['classe' => 'Classe', 'niveau' => 'Niveau', 'effectif' => 'Effectif', 'evaluations' => 'Évaluations', 'moyenne' => 'Moyenne'] as $key => $label): ?><option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
    <label class="list-filters__field"><span>Ordre</span><select name="ordre"><option value="asc" <?= $direction === 'asc' ? 'selected' : '' ?>>Croissant</option><option value="desc" <?= $direction === 'desc' ? 'selected' : '' ?>>Décroissant</option></select></label>
    <button class="btn" type="submit">Appliquer</button>
</form>

<?php if ($classes === []): ?>
    <div class="panel"><div class="empty"><p>Aucune classe ne vous est attribuée.</p></div></div>
<?php elseif ($filteredClasses === []): ?>
    <div class="panel"><div class="empty"><p>Aucune classe ne correspond à votre recherche.</p></div></div>
<?php else: ?>
    <?php $classes = $filteredClasses; include __DIR__ . '/../partials/class_cards.php'; ?>
<?php endif; ?>
