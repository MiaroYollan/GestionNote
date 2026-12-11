<?php
/**
 * @var array<int, \flight\util\Collection|array<string, mixed>> $entries
 * @var array<int, string> $actions
 * @var array<int, \flight\util\Collection|array<string, mixed>> $users
 * @var array{action: ?string, user_id: ?int, from: ?string, to: ?string} $filters
 * @var string|null $error
 * @var int $total
 * @var int $page
 * @var int $pages
 * @var string $base
 */
$e = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$actionLabels = [
    'LOGIN_FAILED' => 'Échec de connexion',
    'SOFT_DELETE' => 'Suppression logique',
    'PERMANENT_DELETE' => 'Suppression définitive',
    'ROLE_CHANGED' => 'Changement de rôle',
    'ARCHIVE' => 'Archivage',
];
$filterQuery = array_filter($filters, static function ($value): bool {
    return $value !== null && $value !== '';
});
$previousUrl = $base . '/admin/journal?' . http_build_query(array_merge($filterQuery, ['page' => $page - 1]));
$nextUrl = $base . '/admin/journal?' . http_build_query(array_merge($filterQuery, ['page' => $page + 1]));
?>
<section class="panel">
    <div class="panel__head">
        <h2>Journal des actions</h2>
        <span class="muted"><?= $total ?> événement<?= $total === 1 ? '' : 's' ?></span>
    </div>

    <?php if ($error !== null): ?>
        <p class="notice notice--error" role="alert"><?= $e($error) ?></p>
    <?php endif; ?>

    <form class="list-filters" method="get" action="<?= $e($base . '/admin/journal') ?>">
        <label class="list-filters__field"><span>Action</span>
            <select name="action">
                <option value="">Toutes les actions</option>
                <?php foreach ($actions as $action): ?>
                    <option value="<?= $e($action) ?>" <?= $filters['action'] === $action ? 'selected' : '' ?>>
                        <?= $e($actionLabels[$action] ?? $action) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="list-filters__field"><span>Utilisateur</span>
            <select name="user_id">
                <option value="">Tous les utilisateurs</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?= (int) $user['id'] ?>" <?= $filters['user_id'] === (int) $user['id'] ? 'selected' : '' ?>>
                        <?= $e($user['email']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="list-filters__field"><span>Du</span><input type="date" name="from" value="<?= $e($filters['from']) ?>"></label>
        <label class="list-filters__field"><span>Au</span><input type="date" name="to" value="<?= $e($filters['to']) ?>"></label>
        <button class="btn" type="submit">Filtrer</button>
        <a class="btn" href="<?= $e($base . '/admin/journal') ?>">Effacer les filtres</a>
    </form>

    <?php if ($entries === []): ?>
        <div class="empty"><p>Aucune action enregistrée pour ces filtres.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Date (UTC)</th><th>Action</th><th>Utilisateur concerné</th><th>Effectuée par</th><th>Cible</th></tr></thead>
                <tbody>
                <?php foreach ($entries as $entry): ?>
                    <tr>
                        <td><?= $e($entry['created_at']) ?></td>
                        <td><?= $e($actionLabels[(string) $entry['action']] ?? $entry['action']) ?></td>
                        <td><?= $e($entry['target_email'] ?? 'Inconnu / supprimé') ?></td>
                        <td><?= $e($entry['actor_email'] ?? 'Système / inconnu') ?></td>
                        <td><?= $e($entry['target_type'] ?? '') ?><?= $entry['target_id'] === null ? '' : ' #' . (int) $entry['target_id'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Pagination du journal">
                <?php if ($page > 1): ?><a class="btn" href="<?= $e($previousUrl) ?>" rel="prev">Précédent</a><?php endif; ?>
                <span class="muted">Page <?= $page ?> sur <?= $pages ?></span>
                <?php if ($page < $pages): ?><a class="btn" href="<?= $e($nextUrl) ?>" rel="next">Suivant</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
