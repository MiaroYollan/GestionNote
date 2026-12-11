<?php
/**
 * @var array<string, mixed> $user
 * @var string $csrf
 * @var string $base
 * @var string $page
 * @var callable(string): string $t
 */
$role = (string) ($user['role'] ?? '');
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <span class="brand__mark">N</span>
        <span class="brand__name">Mes notes</span>
    </a>

    <nav class="nav" aria-label="<?= htmlspecialchars($t('Main navigation'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <a class="nav__link <?= $page === 'dashboard' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <?= htmlspecialchars($t('Tableau de bord'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </a>
        <?php if ($role === 'eleve'): ?>
            <a class="nav__link <?= $page === 'notes' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($base . '/mes-notes', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($t('Mes notes'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
        <?php elseif (in_array($role, ['professeur', 'admin'], true)): ?>
<<<<<<< HEAD
            <a class="nav__link <?= $page === 'classes' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($base . '/prof/classes', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($t($role === 'admin' ? 'Classes' : 'Mes classes'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
=======
            <a class="nav__link <?= $page === 'classes' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($base . '/prof/classes', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= $role === 'admin' ? 'Classes' : 'Mes classes' ?></a>
            <a class="nav__link <?= $page === 'alertes' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($base . '/alertes', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Alertes</a>
>>>>>>> alerte
        <?php endif; ?>
        <?php if ($role === 'admin'): ?>
            <a class="nav__link <?= $page === 'trash' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($base . '/admin/corbeille', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($t('Corbeille'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
            <a class="nav__link <?= $page === 'journal' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($base . '/admin/journal', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($t('Journal'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
        <?php endif; ?>
        <a class="nav__link <?= $page === 'preferences' ? 'is-active' : '' ?>" href="<?= htmlspecialchars($base . '/preferences', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($t('Préférences'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
    </nav>
</aside>
