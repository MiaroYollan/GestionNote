<?php
/**
 * @var string $tableId
 * @var array<string, string> $filters
 * @var array<string, array<int, string>> $filterOptions
 */
$filterOptions = $filterOptions ?? [];
?>
<div class="list-filters" data-list-filter="<?= htmlspecialchars($tableId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <?php foreach ($filters as $key => $label): ?>
        <label class="list-filters__field">
            <span><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <select data-filter-key="<?= htmlspecialchars($key, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <option value="">Toutes</option>
                <?php foreach (($filterOptions[$key] ?? []) as $option): ?>
                    <option value="<?= htmlspecialchars($option, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($option, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    <?php endforeach; ?>
    <span class="list-filters__count muted" data-filter-count aria-live="polite"></span>
    <p class="list-filters__empty muted" data-filter-empty hidden>Aucun résultat pour ces filtres.</p>
</div>
