<?php
/**
 * @var array<int, array<string, mixed>> $classes
 * @var string $base
 * @var string $query
 * @var string $sort
 * @var string $direction
<<<<<<< HEAD
 * @var callable(string): string $t
=======
 * @var int $lowAverageCount
>>>>>>> alerte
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
    <div class="kpi"><span class="kpi__label"><?= htmlspecialchars($t('Classes'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span><strong class="kpi__value mono"><?= count($classes) ?></strong></div>
    <div class="kpi"><span class="kpi__label"><?= htmlspecialchars($t('Élèves suivis'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span><strong class="kpi__value mono"><?= $totalEleves ?></strong></div>
    <div class="kpi"><span class="kpi__label"><?= htmlspecialchars($t('Évaluations'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span><strong class="kpi__value mono"><?= $totalEvaluations ?></strong></div>
    <div class="kpi">
        <span class="kpi__label"><?= htmlspecialchars($t('Moyenne de mes matières'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
        <strong class="kpi__value mono"><?= $moyenne === null ? '—' : number_format($moyenne, 2) ?></strong>
    </div>
</div>

<?php include __DIR__ . '/../partials/dashboard_alert.php'; ?>

<div class="page-head">
    <div>
        <h2><?= htmlspecialchars($t('Mes classes'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
        <p class="muted"><?= htmlspecialchars($t('Moyenne = moyenne des notes sur 20 dans vos matières (absences exclues).'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    </div>
</div>

<form class="list-filters" method="get" action="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <label class="list-filters__field"><span><?= htmlspecialchars($t('Rechercher une classe'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span><input type="search" name="q" value="<?= htmlspecialchars($query, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="100" placeholder="<?= htmlspecialchars($t('Nom, niveau ou matière'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-debounce></label>
    <label class="list-filters__field"><span><?= htmlspecialchars($t('Trier par'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span><select name="tri"><?php foreach (['classe' => 'Classe', 'niveau' => 'Niveau', 'effectif' => 'Effectif', 'evaluations' => 'Évaluations', 'moyenne' => 'Moyenne'] as $key => $label): ?><option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= htmlspecialchars($t($label), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option><?php endforeach; ?></select></label>
    <label class="list-filters__field"><span><?= htmlspecialchars($t('Ordre'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span><select name="ordre"><option value="asc" <?= $direction === 'asc' ? 'selected' : '' ?>><?= htmlspecialchars($t('Croissant'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option><option value="desc" <?= $direction === 'desc' ? 'selected' : '' ?>><?= htmlspecialchars($t('Décroissant'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option></select></label>
    <button class="btn" type="submit"><?= htmlspecialchars($t('Appliquer'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></button>
</form>

<?php if ($classes === []): ?>
    <div class="panel"><div class="empty"><p><?= htmlspecialchars($t('Aucune classe ne vous est attribuée.'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p></div></div>
<?php elseif ($filteredClasses === []): ?>
    <div class="panel"><div class="empty"><p><?= htmlspecialchars($t('Aucune classe ne correspond à votre recherche.'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p></div></div>
<?php else: ?>
    <?php $classes = $filteredClasses; include __DIR__ . '/../partials/class_cards.php'; ?>
<?php endif; ?>
