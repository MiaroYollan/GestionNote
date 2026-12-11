<?php /** @var callable(string): string $t */ ?>
<footer class="footer">
    <div class="container">
        <span>&copy; <?= date('Y') ?> Mes notes</span>
        <span><?= htmlspecialchars($t('Les notes sont sur 20'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
    </div>
</footer>
