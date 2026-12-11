<?php
/**
 * @var array<int, \flight\util\Collection|array<string, mixed>> $notes
 * @var int $totalNotes
 * @var array<int, \flight\util\Collection|array<string, mixed>> $history
 * @var array<string, array<int, string>> $filterOptions
 * @var array<string, string> $filters
 * @var string $base
 * @var callable(string): string $t
 */
?>

<section class="panel">
    <div class="panel__head">
        <h2><?= htmlspecialchars($t('Mes notes'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
        <span class="muted"><?= count($notes) ?> / <?= $totalNotes ?> <?= htmlspecialchars($t($totalNotes > 1 ? 'matières/évaluations' : 'matière/évaluation'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
    </div>

    <form class="list-filters" method="get" action="<?= htmlspecialchars($base . '/mes-notes', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-list-filter="table-notes">
        <?php foreach (['classe' => 'Classe', 'matiere' => 'Matière', 'evaluation' => 'Évaluation', 'statut' => 'Statut'] as $key => $label): ?>
            <label class="list-filters__field">
                <span><?= htmlspecialchars($t($label), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                <select name="<?= htmlspecialchars($key, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-filter-key="<?= htmlspecialchars($key, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <option value=""><?= htmlspecialchars($t('Toutes'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                    <?php foreach ($filterOptions[$key] as $option): ?>
                        <option value="<?= htmlspecialchars($option, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" <?= $filters[$key] === $option ? 'selected' : '' ?>><?= htmlspecialchars($option, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endforeach; ?>
        <button class="btn" type="submit"><?= htmlspecialchars($t('Filtrer'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></button>
        <a class="link" href="<?= htmlspecialchars($base . '/mes-notes', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($t('Réinitialiser'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
        <span class="list-filters__count muted" data-filter-count aria-live="polite"></span>
        <p class="list-filters__empty muted" data-filter-empty hidden><?= htmlspecialchars($t('Aucun résultat pour ces filtres.'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    </form>

    <?php if (empty($notes)): ?>
        <div class="empty">
            <?php if ($totalNotes === 0): ?>
                <p><?= htmlspecialchars($t('Aucune matière ou évaluation n’est associée à vos classes.'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <span><?= htmlspecialchars($t('Les matières et évaluations apparaîtront ici dès leur création.'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <?php else: ?>
                <p><?= htmlspecialchars($t('Aucune note ne correspond à ces filtres.'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table" id="table-notes">
                <thead>
                    <tr>
                        <th><?= htmlspecialchars($t('Classe'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></th>
                        <th><?= htmlspecialchars($t('Matière'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></th>
                        <th><?= htmlspecialchars($t('Évaluation'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></th>
                        <th><?= htmlspecialchars($t('Date'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></th>
                        <th class="num"><?= htmlspecialchars($t('Note'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></th>
                        <th class="num"><?= htmlspecialchars($t('Note brute'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notes as $note): ?>
                        <?php
                            $absent = (int) $note['absent'] === 1;
                            $noteSur20 = $note['note_sur_20'];
                            $valeur = $note['valeur'];
                            $bareme = $note['bareme'] === null ? null : (float) $note['bareme'];
                            $timestamp = $note['date_evaluation'] === null ? false : strtotime((string) $note['date_evaluation']);
                            $statut = $absent ? 'Absent' : ($note['note_id'] === null || $noteSur20 === null ? 'Non noté' : 'Noté');
                            $recherche = strtolower((string) $note['classe'] . ' ' . (string) $note['matiere'] . ' ' . (string) $note['evaluation'] . ' ' . $statut);
                            $niveau = $noteSur20 === null
                                ? 'low'
                                : ((float) $noteSur20 >= 14 ? 'high' : ((float) $noteSur20 >= 10 ? 'mid' : 'low'));
                        ?>
                        <tr data-search="<?= htmlspecialchars($recherche, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-filter-classe="<?= htmlspecialchars((string) $note['classe'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-filter-matiere="<?= htmlspecialchars((string) $note['matiere'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-filter-evaluation="<?= htmlspecialchars((string) $note['evaluation'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-filter-statut="<?= htmlspecialchars($statut, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <td><?= htmlspecialchars((string) $note['classe'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $note['matiere'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $note['evaluation'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td class="mono muted"><?= $timestamp === false ? '' : htmlspecialchars(date('d/m/Y', $timestamp), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td class="num">
                                <?php if ($absent): ?>
                                    <span class="tag"><?= htmlspecialchars($t('Absent'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                <?php elseif ($noteSur20 === null): ?>
                                    <span class="muted"><?= htmlspecialchars($t('Non noté'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                <?php else: ?>
                                    <div class="grade grade--<?= $niveau ?>">
                                        <span class="grade__value mono"><?= number_format((float) $noteSur20, 2) ?>/20</span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="num mono">
                                <?= $valeur === null || $bareme === null ? '—' : number_format((float) $valeur, 2) . '/' . number_format($bareme, 2) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/../partials/note_history.php'; ?>

<a class="link" href="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($t('Retour au tableau de bord'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
