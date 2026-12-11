<?php
/**
 * @var array<int, \flight\util\Collection|array<string, mixed>> $notes
 * @var int $totalNotes
 * @var array<int, \flight\util\Collection|array<string, mixed>> $history
 * @var array<string, array<int, string>> $filterOptions
 * @var array<string, string> $filters
 * @var string $base
 * @var int $eleveId
 * @var string $eleveName
 * @var string $query
 * @var string $sort
 * @var string $csrf
 * @var array<string, array<int, string>> $statusTransitions
 * @var array{type:string,message:string}|null $notice
 */
?>

<section class="panel">
    <div class="panel__head">
        <h2>
            Notes de <?= htmlspecialchars($eleveName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </h2>
        <span class="muted"><?= count($notes) ?> / <?= $totalNotes ?> matière/évaluation<?= $totalNotes > 1 ? 's' : '' ?></span>
        <a class="btn" href="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Tableau de bord</a>
    </div>
    <?php if ($notice !== null): ?>
        <p class="<?= $notice['type'] === 'success' ? 'notice notice--success' : 'notice notice--error' ?>" role="status"><?= htmlspecialchars($notice['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    <?php endif; ?>

    <form class="list-filters" method="get" action="<?= htmlspecialchars($base . '/admin/eleves/' . $eleveId . '/notes', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-list-filter="table-notes">
        <label class="list-filters__field"><span>Recherche</span><input type="search" name="q" value="<?= htmlspecialchars($query, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="100" placeholder="Classe, matière, évaluation" data-debounce></label>
        <input type="hidden" name="tri" value="<?= htmlspecialchars($sort, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <?php foreach (['classe' => 'Classe', 'matiere' => 'Matière', 'evaluation' => 'Évaluation', 'statut' => 'Statut'] as $key => $label): ?>
            <label class="list-filters__field">
                <span><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                <select name="<?= htmlspecialchars($key, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-filter-key="<?= htmlspecialchars($key, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <option value="">Toutes</option>
                    <?php foreach ($filterOptions[$key] as $option): ?>
                        <option value="<?= htmlspecialchars($option, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" <?= $filters[$key] === $option ? 'selected' : '' ?>><?= htmlspecialchars($option, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endforeach; ?>
        <button class="btn" type="submit">Filtrer</button>
        <a class="link" href="<?= htmlspecialchars($base . '/admin/eleves/' . $eleveId . '/notes', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Réinitialiser</a>
    </form>

    <?php if (empty($notes)): ?>
        <div class="empty">
            <?php if ($totalNotes === 0): ?>
                <p>Aucune matière ou évaluation n’est associée aux classes de cet élève.</p>
            <?php else: ?>
                <p>Aucune note ne correspond à ces filtres.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table" id="table-notes">
                <thead>
                    <tr>
                        <?php foreach (['classe' => 'Classe', 'matiere' => 'Matière', 'evaluation' => 'Évaluation', 'date' => 'Date', 'note' => 'Note'] as $key => $label): ?><th><a href="?<?= htmlspecialchars(http_build_query(array_merge($_GET, ['tri' => $key])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><?= $sort === $key ? ' ↕' : '' ?></a></th><?php endforeach; ?>
                        <th class="num">Coefficient</th>
                        <th>Changer le statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notes as $note): ?>
                        <?php
                            $absent = (int) $note['absent'] === 1;
                            $noteSur20 = $note['note_sur_20'];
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
                                    <span class="tag">Absent</span>
                                <?php elseif ($noteSur20 === null): ?>
                                    <span class="muted">Non noté</span>
                                <?php else: ?>
                                    <div class="grade grade--<?= $niveau ?>">
                                        <span class="grade__value mono"><?= number_format((float) $noteSur20, 2) ?>/20</span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="num mono"><?= number_format((float) $note['coef_matiere'] * (float) $note['coef_evaluation'], 2) ?></td>
                            <td>
                                <?php if ($note['evaluation_id'] !== null && !empty($statusTransitions[$statut])): ?>
                                    <form class="list-filters" method="post" action="<?= htmlspecialchars($base . '/admin/notes/statut', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                        <input type="hidden" name="eleve_id" value="<?= $eleveId ?>">
                                        <input type="hidden" name="evaluation_id" value="<?= (int) $note['evaluation_id'] ?>">
                                        <input type="hidden" name="inscription_id" value="<?= (int) $note['inscription_id'] ?>">
                                        <label class="list-filters__field"><span>Statut</span><select name="statut" required>
                                            <option value="">Choisir…</option>
                                            <?php foreach ($statusTransitions[$statut] as $nextStatus): ?><option value="<?= htmlspecialchars($nextStatus, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($nextStatus, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option><?php endforeach; ?>
                                        </select></label>
                                        <label class="list-filters__field"><span>Note / <?= number_format((float) $note['bareme'], 2) ?></span><input type="number" name="valeur" min="0" max="<?= htmlspecialchars((string) $note['bareme'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" step="0.01" value="<?= $note['valeur'] === null ? '' : htmlspecialchars((string) $note['valeur'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"></label>
                                        <button class="btn" type="submit">Appliquer</button>
                                    </form>
                                <?php else: ?>
                                    <span class="muted">Non modifiable</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/../partials/note_history.php'; ?>

<p class="auth-switch">
    <a class="link" href="<?= htmlspecialchars($base . '/admin/eleves/' . $eleveId . '/fiche', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Retour à la fiche élève</a>
</p>
