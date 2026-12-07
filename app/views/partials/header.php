<?php
/**
 * @var array<string, mixed> $user
 * @var string $csrf
 * @var string|null $title
 * @var string $base
 * @var bool|null $hideSearch Masque la recherche locale (pages sans #table-notes)
 */
$roleLabels = [
    'admin'       => 'Administrateur',
    'professeur'  => 'Professeur',
    'eleve'        => 'Élève',
];
$role = (string) ($user['role'] ?? '');
$name = (string) ($user['name'] ?? $user['email'] ?? 'Utilisateur');
?>
<header class="topbar">
    <button class="icon-btn topbar__burger" type="button" id="burger" aria-label="Ouvrir le menu">
        <span aria-hidden="true">☰</span>
    </button>
    <h1 class="topbar__title"><?= htmlspecialchars($title ?? 'Tableau de bord', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>

    <div class="topbar__actions">
        <?php if (empty($hideSearch)): ?>
        <label class="search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
            <input type="search" id="search" placeholder="Rechercher" autocomplete="off">
        </label>
        <?php endif; ?>

        <div class="topbar__account">
            <div class="topbar__identity">
                <strong><?= htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
                <span><?= htmlspecialchars($roleLabels[$role] ?? 'Utilisateur', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            </div>
            <form method="post" action="<?= htmlspecialchars($base . '/logout', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <button class="btn" type="submit">Se déconnecter</button>
            </form>
        </div>
    </div>
</header>
