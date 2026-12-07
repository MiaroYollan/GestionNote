<?php
/**
 * @var array<int, \flight\util\Collection> $notes
 * @var string $base
 */
?>

<section class="panel">
    <div class="panel__head">
        <h2>Mes notes</h2>
        <span class="muted"><?= count($notes) ?> note<?= count($notes) > 1 ? 's' : '' ?></span>
    </div>

    <?php if (empty($notes)): ?>
        <div class="empty">
            <p>Aucune note pour le moment.</p>
            <span>Les notes apparaîtront ici dès qu'elles seront publiées.</span>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table" id="table-notes">
                <thead>
                    <tr>
                        <th>Matière</th>
                        <th>Évaluation</th>
                        <th>Date</th>
                        <th class="num">Note</th>
                        <th class="num">Note brute</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notes as $note): ?>
                        <?php
                            $absent = (int) $note['absent'] === 1;
                            $noteSur20 = $note['note_sur_20'];
                            $valeur = $note['valeur'];
                            $bareme = (float) $note['bareme'];
                            $timestamp = strtotime((string) $note['date_evaluation']);
                            $niveau = $noteSur20 === null
                                ? 'low'
                                : ((float) $noteSur20 >= 14 ? 'high' : ((float) $noteSur20 >= 10 ? 'mid' : 'low'));
                        ?>
                        <tr>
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
                            <td class="num mono">
                                <?= $valeur === null ? '—' : number_format((float) $valeur, 2) . '/' . number_format($bareme, 2) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<a class="link" href="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Retour au tableau de bord</a>
