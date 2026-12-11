<?php
/**
 * @var string $language
 * @var string $csrf
 * @var string $base
 * @var array{type: string, message: string}|null $notice
 * @var callable(string): string $t
 */
$e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<section class="panel">
    <div class="panel__head">
        <div>
            <h2><?= $e($t('Mes préférences')) ?></h2>
            <p class="muted"><?= $e($t('Choisissez la langue de l’interface.')) ?></p>
        </div>
    </div>

    <?php if ($notice !== null): ?>
        <p class="notice notice--<?= $e($notice['type']) ?>" role="status"><?= $e($t($notice['message'])) ?></p>
    <?php endif; ?>

    <form class="list-filters" method="post" action="<?= $e($base . '/preferences') ?>">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <label class="list-filters__field">
            <span><?= $e($t('Langue')) ?></span>
            <select name="language" required>
                <option value="fr" <?= $language === 'fr' ? 'selected' : '' ?>><?= $e($t('Français')) ?></option>
                <option value="en" <?= $language === 'en' ? 'selected' : '' ?>><?= $e($t('Anglais')) ?></option>
            </select>
        </label>
        <button class="btn" type="submit"><?= $e($t('Enregistrer')) ?></button>
    </form>
</section>
