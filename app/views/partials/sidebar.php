<?php $base = rtrim(Flight::request()->base, '/'); 
    
/**
 * @var array $user
 * @var array $moyennes
 * @var array|null $generale
 * @var string $csrf
 * 
 */

?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= $base ?>/">
        <span class="brand__mark">N</span>
        <span class="brand__name">Mes notes</span>
    </a>

    <nav class="nav" aria-label="Navigation principale">
        <a class="nav__link <?= ($page ?? '') === 'dashboard' ? 'is-active' : '' ?>" href="<?= $base ?>/">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
            Tableau de bord
        </a>
        <a class="nav__link <?= ($page ?? '') === 'notes' ? 'is-active' : '' ?>" href="<?= $base ?>/notes">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16v16H4z"/><path d="M8 9h8M8 13h8M8 17h5"/></svg>
            Mes notes
        </a>
    </nav>

    <div class="sidebar__foot">
        <div class="user">
            <span class="user__avatar">ET</span>
            <!-- <div class="user__info">
                <strong>Etudiant</strong>
                <span>Informatique, ITU</span>
            </div> -->
        <form method="post" action="/logout">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <button type="submit">Se déconnecter</button>
        </form>
        </div>
    </div>
</aside>
