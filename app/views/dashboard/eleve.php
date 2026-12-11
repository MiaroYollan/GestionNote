<?php
/**
 * @var array<string, mixed> $user
 * @var array<int, \flight\util\Collection> $moyennes
 * @var int $totalMoyennes
 * @var array<string, array<int, string>> $filterOptions
 * @var array<string, string> $filters
 * @var string $base
 * @var \flight\util\Collection|null $generale
 * @var callable(string): string $t
 */
?>

<section class="panel">
    <div class="panel__head">
        <div>
            <h2><?= htmlspecialchars($t('Mon tableau de bord'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
            <p class="muted">
                <?= htmlspecialchars($t('Connecté en tant que'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                <strong><?= htmlspecialchars((string) ($user['email'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
            </p>
        </div>
    </div>

    <?php if (!empty($generale)): ?>
        <p class="panel__avg">
            <?= htmlspecialchars($t('Classe actuelle :'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> <strong><?= htmlspecialchars((string) $generale['classe'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
            ·
            <?= htmlspecialchars($t('Moyenne générale :'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            <strong><?= htmlspecialchars((string) $generale['moyenne_generale'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>/20</strong>
            · <?= htmlspecialchars($t('Rang :'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> <?= htmlspecialchars((string) $generale['rang'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </p>
    <?php else: ?>
        <div class="empty">
            <p><?= htmlspecialchars($t('Aucune note n\'a encore été publiée.'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        </div>
    <?php endif; ?>

    <form class="list-filters" method="get" action="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-list-filter="table-notes">
        <label class="list-filters__field">
            <span><?= htmlspecialchars($t('Matière'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
            <select name="matiere" data-filter-key="matiere">
                <option value=""><?= htmlspecialchars($t('Toutes'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                <?php foreach ($filterOptions['matiere'] as $matiere): ?>
                    <option value="<?= htmlspecialchars($matiere, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" <?= $filters['matiere'] === $matiere ? 'selected' : '' ?>><?= htmlspecialchars($matiere, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="btn" type="submit"><?= htmlspecialchars($t('Filtrer'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></button>
        <a class="link" href="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($t('Réinitialiser'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
    </form>

    <?php if (!empty($moyennes)): ?>
        <div class="table-wrap">
            <table class="table" id="table-notes">
                <thead>
                    <tr><th><?= htmlspecialchars($t('Matière'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></th><th class="num"><?= htmlspecialchars($t('Moyenne'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($moyennes as $moyenne): ?>
                        <?php
                            $valeur = (float) $moyenne['moyenne_matiere'];
                            $niveau = $valeur >= 14 ? 'high' : ($valeur >= 10 ? 'mid' : 'low');
                        ?>
                        <tr data-search="<?= htmlspecialchars(strtolower((string) $moyenne['matiere']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-filter-matiere="<?= htmlspecialchars((string) $moyenne['matiere'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            <td><?= htmlspecialchars((string) $moyenne['matiere'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td class="num">
                                <span class="grade grade--<?= $niveau ?>">
                                    <span class="grade__value mono"><?= number_format($valeur, 2) ?>/20</span>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif ($totalMoyennes === 0): ?>
        <div class="empty">
            <p><?= htmlspecialchars($t('Aucune moyenne par matière n\'est disponible.'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        </div>
    <?php endif; ?>

    <div class="panel__head">
        <a class="link" href="/mes-notes"><?= htmlspecialchars($t('Voir le détail de mes notes'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
    </div>
</section>
