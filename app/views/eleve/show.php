<?php
/**
 * @var array<string, mixed> $student
 * @var array<int, array<string, mixed>> $averages
 * @var array<int, array<string, mixed>> $notes
 * @var array<int, array<string, mixed>> $enseignements
 * @var array<int, array<string, mixed>> $periodes
 * @var int|null $matiere
 * @var int|null $periode
 * @var string $base
 */
$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$classId = (int) $student['classe_id'];
$classUrl = $base . '/prof/classes/' . $classId;
$ficheUrl = $base . '/prof/eleves/' . (int) $student['id'];
$gradeClass = static function (?float $value): string {
    if ($value === null) {
        return '';
    }
    return $value >= 14 ? 'grade--high' : ($value >= 10 ? 'grade--mid' : 'grade--low');
};

// Tableau matière × période : [enseignement_id => ['matiere', 'coef', 'periodes' => [id|'annee' => moyenne]]]
$grid = [];
foreach ($averages as $row) {
    $key = (int) $row['enseignement_id'];
    if (!isset($grid[$key])) {
        $grid[$key] = ['matiere' => (string) $row['matiere'], 'coef' => (float) $row['coef_matiere'], 'periodes' => []];
    }
    $col = $row['periode_id'] === null ? 'annee' : (string) (int) $row['periode_id'];
    $grid[$key]['periodes'][$col] = $row['moyenne'] === null ? null : (float) $row['moyenne'];
}
// Moyenne générale par colonne, pondérée par le coefficient de la matière.
$general = [];
foreach (array_merge(array_map(static function (array $p): string {
    return (string) (int) $p['id'];
}, $periodes), ['annee']) as $col) {
    $sum = 0.0;
    $coef = 0.0;
    foreach ($grid as $line) {
        if (isset($line['periodes'][$col])) {
            $sum += $line['periodes'][$col] * $line['coef'];
            $coef += $line['coef'];
        }
    }
    $general[$col] = $coef > 0 ? round($sum / $coef, 2) : null;
}
$sexes = ['M' => 'Masculin', 'F' => 'Féminin'];
$statuts = ['inscrit' => 'Inscrit', 'redoublant' => 'Redoublant'];
?>
<nav class="breadcrumb" aria-label="Fil d’Ariane">
    <a href="<?= $e($base . '/prof/classes') ?>">Mes classes</a>
    <span aria-hidden="true">/</span>
    <a href="<?= $e($classUrl) ?>"><?= $e($student['classe']) ?></a>
    <span aria-hidden="true">/</span>
    <span aria-current="page"><?= $e($student['nom'] . ' ' . $student['prenom']) ?></span>
</nav>

<div class="page-head">
    <div>
        <h2><?= $e($student['nom'] . ' ' . $student['prenom']) ?></h2>
        <p class="muted">
            Matricule <span class="mono"><?= $e($student['matricule']) ?></span>
            · <?= $e($student['classe']) ?>
            · <?= $e($statuts[$student['statut']] ?? ucfirst((string) $student['statut'])) ?>
        </p>
    </div>
    <div class="hero__mini">
        <span class="kpi__label">Moyenne générale (année)</span>
        <strong class="kpi__value mono <?= $gradeClass($general['annee']) ?>">
            <?= $general['annee'] === null ? '—' : number_format($general['annee'], 2) ?>
        </strong>
    </div>
</div>

<div class="split">
    <section class="panel">
        <div class="panel__head"><h2>Informations</h2></div>
        <dl class="student-details">
            <dt>E-mail</dt><dd><?= $e($student['email']) ?></dd>
            <dt>Date de naissance</dt><dd><?= $e($student['date_naissance'] ?: 'Non renseignée') ?></dd>
            <dt>Sexe</dt><dd><?= $e($sexes[$student['sexe'] ?? ''] ?? 'Non renseigné') ?></dd>
            <dt>Téléphone</dt><dd><?= $e($student['telephone'] ?: 'Non renseigné') ?></dd>
            <dt>Adresse</dt><dd><?= $e($student['adresse'] ?: 'Non renseignée') ?></dd>
            <dt>Inscrit le</dt><dd><?= $e($student['date_inscription']) ?></dd>
        </dl>
    </section>

    <section class="panel">
        <div class="panel__head"><h2>Moyennes par matière</h2></div>
        <?php if ($grid === []): ?>
            <div class="empty"><p>Aucune note pour le moment.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Matière</th>
                            <th class="num">Coef</th>
                            <?php foreach ($periodes as $p): ?>
                                <th class="num"><?= $e($p['libelle']) ?></th>
                            <?php endforeach; ?>
                            <th class="num">Année</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grid as $line): ?>
                            <tr>
                                <td><?= $e($line['matiere']) ?></td>
                                <td class="num mono"><?= $e(rtrim(rtrim(number_format($line['coef'], 2, '.', ''), '0'), '.')) ?></td>
                                <?php foreach (array_merge(array_map(static function (array $p): string {
                                    return (string) (int) $p['id'];
                                }, $periodes), ['annee']) as $col): ?>
                                    <?php $value = $line['periodes'][$col] ?? null; ?>
                                    <td class="num mono <?= $gradeClass($value) ?>"><?= $value === null ? '—' : number_format($value, 2) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th>Moyenne générale</th>
                            <th></th>
                            <?php foreach ($general as $value): ?>
                                <th class="num mono <?= $gradeClass($value) ?>"><?= $value === null ? '—' : number_format($value, 2) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="panel">
    <div class="panel__head">
        <h2>Historique des notes</h2>
        <span class="muted"><?= count($notes) ?> note<?= count($notes) === 1 ? '' : 's' ?></span>
    </div>

    <form method="get" action="<?= $e($ficheUrl) ?>" class="filters filters--panel">
        <input type="hidden" name="classe_id" value="<?= $classId ?>">
        <label>
            Matière
            <select name="matiere">
                <option value="">Toutes</option>
                <?php foreach ($enseignements as $ens): ?>
                    <option value="<?= (int) $ens['id'] ?>" <?= (int) $ens['id'] === $matiere ? 'selected' : '' ?>><?= $e($ens['matiere']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Période
            <select name="periode">
                <option value="">Toute l’année</option>
                <?php foreach ($periodes as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= (int) $p['id'] === $periode ? 'selected' : '' ?>><?= $e($p['libelle']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="filters__actions">
            <button class="btn" type="submit">Filtrer</button>
            <?php if ($matiere !== null || $periode !== null): ?>
                <a class="btn btn--ghost" href="<?= $e($ficheUrl . '?classe_id=' . $classId) ?>">Réinitialiser</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($notes === []): ?>
        <div class="empty"><p>Aucune note pour ces critères.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Date</th><th>Matière</th><th>Évaluation</th><th>Type</th><th>Période</th><th class="num">Coef</th><th class="num">Note</th><th class="num">Sur 20</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($notes as $note): ?>
                        <?php $sur20 = $note['note_sur_20'] === null ? null : (float) $note['note_sur_20']; ?>
                        <tr>
                            <td class="mono"><?= $e($note['date_evaluation']) ?></td>
                            <td><?= $e($note['matiere']) ?></td>
                            <td><?= $e($note['evaluation']) ?></td>
                            <td><span class="tag"><?= $e($note['type']) ?></span></td>
                            <td><?= $e($note['periode']) ?></td>
                            <td class="num mono"><?= $e(rtrim(rtrim(number_format((float) $note['coef_evaluation'], 2, '.', ''), '0'), '.')) ?></td>
                            <?php if ((int) $note['absent'] === 1): ?>
                                <td class="num" colspan="2"><span class="tag tag--danger">Absent</span></td>
                            <?php elseif ($sur20 === null): ?>
                                <td class="num muted" colspan="2">Non noté</td>
                            <?php else: ?>
                                <td class="num mono"><?= $e(rtrim(rtrim(number_format((float) $note['valeur'], 2, '.', ''), '0'), '.')) ?>/<?= $e(rtrim(rtrim(number_format((float) $note['bareme'], 2, '.', ''), '0'), '.')) ?></td>
                                <td class="num mono <?= $gradeClass($sur20) ?>"><?= number_format($sur20, 2) ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<a class="link" href="<?= $e($classUrl) ?>">← Retour à la classe</a>
