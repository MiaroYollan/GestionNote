<?php
/**
 * @var array<int, \App\Model\NoteModel> $notes
 * @var string $base
 */
?>

<section class="panel">
    <div class="panel__head">
        <h2>
            <?php if (!empty($notes)): ?>
                Notes de <?= htmlspecialchars($notes[0]->eleve, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            <?php else: ?>
                Notes de l'élève
            <?php endif; ?>
        </h2>
        <span class="muted"><?= count($notes) ?> note<?= count($notes) > 1 ? 's' : '' ?></span>
    </div>

    <?php if (empty($notes)): ?>
        <div class="empty">
            <p>Aucune note pour cet élève.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Matière</th>
                        <th>Évaluation</th>
                        <th>Date</th>
                        <th class="num">Note</th>
                        <th class="num">Coefficient</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notes as $note): ?>
                        <?php
                            $absent = (int) $note->absent === 1;
                            $noteSur20 = $note->note_sur_20;
                            $timestamp = strtotime($note->date_evaluation);
                            $niveau = $noteSur20 === null
                                ? 'low'
                                : ((float) $noteSur20 >= 14 ? 'high' : ((float) $noteSur20 >= 10 ? 'mid' : 'low'));
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($note->matiere, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($note->evaluation, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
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
                            <td class="num mono"><?= (int) $note->coef_matiere * (int) $note->coef_evaluation ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<a class="link" href="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Retour au tableau de bord</a>
