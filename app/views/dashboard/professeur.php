<?php
/**
 * @var array<int, array<string, mixed>> $classes
 * @var string $base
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

<div class="page-head">
    <div>
        <h2>Mes classes</h2>
        <p class="muted">Moyenne = moyenne des notes sur 20 dans vos matières (absences exclues).</p>
    </div>
</div>

<?php include __DIR__ . '/../partials/class_cards.php'; ?>
