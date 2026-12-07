<header class="topbar">
    <button class="icon-btn topbar__burger" id="burger" aria-label="Ouvrir le menu">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
    </button>

    <h1 class="topbar__title"><?= htmlspecialchars($title ?? '') ?></h1>

    <div class="topbar__actions">
        <label class="search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
            <input type="search" id="search" placeholder="Chercher une matiere" autocomplete="off">
        </label>
    </div>
</header>
