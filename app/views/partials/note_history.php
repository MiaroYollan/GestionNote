<?php
/** @var array<int, \flight\util\Collection|array<string, mixed>> $history */
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section class="panel">
    <div class="panel__head"><h2>Historique des notes</h2><span class="muted"><?= count($history) ?> événement<?= count($history) === 1 ? '' : 's' ?></span></div>
    <?php if ($history === []): ?>
        <p class="empty">Aucun changement de note enregistré.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Action</th><th>Matière / évaluation</th><th>Ancien statut</th><th>Nouveau statut</th><th>Ancienne valeur</th><th>Nouvelle valeur</th><th>Utilisateur</th><th>Date</th></tr></thead>
                <tbody>
                <?php foreach ($history as $entry): ?>
                    <?php
                        $timestamp = strtotime((string) $entry['modifie_le']);
                        $action = $entry['action'] === 'CREATION' ? 'Création' : ($entry['action'] === 'MODIFICATION' ? 'Modification' : (string) $entry['action']);
                        $oldValue = $entry['ancienne_valeur'] === null ? '—' : number_format((float) $entry['ancienne_valeur'], 2);
                        $newValue = $entry['nouvelle_valeur'] === null ? '—' : number_format((float) $entry['nouvelle_valeur'], 2);
                    ?>
                    <tr>
                        <td><?= $escape($action) ?></td>
                        <td><?= $escape($entry['matiere']) ?><br><span class="cell-sub"><?= $escape($entry['evaluation']) ?></span></td>
                        <td><?= $escape($entry['ancien_statut'] ?? '—') ?></td>
                        <td><?= $escape($entry['nouveau_statut'] ?? '—') ?></td>
                        <td class="num mono"><?= $escape($oldValue) ?></td>
                        <td class="num mono"><?= $escape($newValue) ?></td>
                        <td><?= $escape($entry['utilisateur']) ?></td>
                        <td class="mono muted"><?= $timestamp === false ? '' : $escape(date('d/m/Y H:i', $timestamp)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
