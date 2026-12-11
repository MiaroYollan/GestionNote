<?php
/**
 * @var array<string, mixed> $user
 * @var string $csrf
 * @var string|null $title
 * @var string $base
 * @var bool|null $hideSearch Masque la recherche locale (pages sans #table-notes)
 * @var callable(string): string $t
 */
$roleLabels = [
    'admin'       => $t('Administrateur'),
    'professeur'  => $t('Professeur'),
    'eleve'        => $t('Élève'),
];
$role = (string) ($user['role'] ?? '');
$name = (string) ($user['name'] ?? $user['email'] ?? 'Utilisateur');
?>
<header class="topbar">
    <button class="icon-btn topbar__burger" type="button" id="burger" aria-label="<?= htmlspecialchars($t('Open menu'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <span aria-hidden="true">☰</span>
    </button>
    <h1 class="topbar__title"><?= htmlspecialchars($t($title ?? 'Tableau de bord'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>

    <div class="topbar__actions">
        <div class="topbar__account">
            <div class="topbar__identity">
                <strong><?= htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
                <span><?= htmlspecialchars($roleLabels[$role] ?? $t('Utilisateur'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            </div>
            <form method="post" action="<?= htmlspecialchars($base . '/logout', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <button class="btn" type="submit"><?= htmlspecialchars($t('Se déconnecter'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></button>
            </form>
        </div>
    </div>
</header>
