<?php
/**
 * @var array<int, \flight\util\Collection|array<string, mixed>> $eleves
 * @var int $total
 * @var int $page
 * @var int $pages
 * @var string $base
 * @var array{type:string,message:string}|null $notice
 */
$e = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section class="panel">
    <div class="panel__head">
        <h2>Élèves</h2>
        <span class="muted"><?= $total ?> élève<?= $total === 1 ? '' : 's' ?></span>
        <a class="btn" href="<?= $e($base . '/admin/eleves/nouveau') ?>">Ajouter un élève</a>
    </div>
    <?php if ($notice !== null): ?>
        <p class="<?= $notice['type'] === 'success' ? 'notice notice--success' : 'notice notice--error' ?>" role="status"><?= $e($notice['message']) ?></p>
    <?php endif; ?>

    <?php if ($eleves === []): ?>
        <div class="empty"><p>Aucun élève enregistré.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Matricule</th><th>Élève</th><th>E-mail</th><th>Classe</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($eleves as $eleve): ?>
                    <tr data-search="<?= $e($eleve['matricule'] . ' ' . $eleve['prenom'] . ' ' . $eleve['nom'] . ' ' . $eleve['email'] . ' ' . ($eleve['classe'] ?? '')) ?>">
                        <td class="mono"><?= $e($eleve['matricule']) ?></td>
                        <td><?= $e($eleve['prenom'] . ' ' . $eleve['nom']) ?></td>
                        <td><?= $e($eleve['email']) ?></td>
                        <td><?= $e($eleve['classe'] ?? 'Aucune classe') ?></td>
                        <td class="actions">
                            <a class="btn" href="<?= $e($base . '/admin/eleves/' . (int) $eleve['id'] . '/fiche') ?>">Détail</a>
                            <a class="btn" href="<?= $e($base . '/admin/eleves/' . (int) $eleve['id'] . '/modifier') ?>">Modifier</a>
                            <a class="btn" href="<?= $e($base . '/admin/eleves/' . (int) $eleve['id'] . '/supprimer') ?>">Supprimer</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Pagination des élèves">
                <?php if ($page > 1): ?><a class="btn" href="?page=<?= $page - 1 ?>" rel="prev">Précédent</a><?php endif; ?>
                <span class="muted">Page <?= $page ?> sur <?= $pages ?></span>
                <?php if ($page < $pages): ?><a class="btn" href="?page=<?= $page + 1 ?>" rel="next">Suivant</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
