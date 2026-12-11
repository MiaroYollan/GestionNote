<?php
/**
 * @var array<string, mixed> $user
 * @var string $csrf
 * @var string $base
 * @var string $page
 */
$role = (string) ($user['role'] ?? '');
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <span class="brand__mark">N</span>
        <span class="brand__name">Mes notes</span>
    </a>

    <nav class="nav" aria-label="Navigation principale">
        <a class="nav__link <?= $page === 'dashboard' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            Tableau de bord
        </a>
        <?php if ($role === 'eleve'): ?>
            <a class="nav__link <?= $page === 'notes' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($base . '/mes-notes', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Mes notes</a>
        <?php elseif (in_array($role, ['professeur', 'admin'], true)): ?>
            <a class="nav__link <?= $page === 'classes' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($base . '/prof/classes', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= $role === 'admin' ? 'Classes' : 'Mes classes' ?></a>
        <?php endif; ?>
        <?php if ($role === 'admin'): ?>
            <a class="nav__link <?= $page === 'trash' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($base . '/admin/corbeille', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Corbeille</a>
            <a class="nav__link <?= $page === 'journal' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($base . '/admin/journal', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Journal</a>
        <?php endif; ?>
    </nav>
</aside>
