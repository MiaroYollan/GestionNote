<?php
/**
 * @var array<string, mixed> $user
 * @var array<int, \flight\util\Collection> $moyennes
 * @var int $totalMoyennes
 * @var array<string, array<int, string>> $filterOptions
 * @var array<string, string> $filters
 * @var string $base
 * @var \flight\util\Collection|null $generale
 */
?>

<section class="panel">
    <div class="panel__head">
        <div>
            <h2>Mon tableau de bord</h2>
            <p class="muted">
                Connecté en tant que
                <strong><?= htmlspecialchars((string) ($user['email'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
            </p>
        </div>
    </div>

    <?php if (!empty($generale)): ?>
        <p class="panel__avg">
            Classe actuelle : <strong><?= htmlspecialchars((string) $generale['classe'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
            ·
            Moyenne générale :
            <strong><?= htmlspecialchars((string) $generale['moyenne_generale'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>/20</strong>
            · Rang : <?= htmlspecialchars((string) $generale['rang'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </p>
    <?php else: ?>
        <div class="empty">
            <p>Aucune note n'a encore été publiée.</p>
        </div>
    <?php endif; ?>

    <form class="list-filters" method="get" action="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" data-list-filter="table-notes">
        <label class="list-filters__field">
            <span>Matière</span>
            <select name="matiere" data-filter-key="matiere">
                <option value="">Toutes</option>
                <?php foreach ($filterOptions['matiere'] as $matiere): ?>
                    <option value="<?= htmlspecialchars($matiere, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" <?= $filters['matiere'] === $matiere ? 'selected' : '' ?>><?= htmlspecialchars($matiere, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="btn" type="submit">Filtrer</button>
        <a class="link" href="<?= htmlspecialchars($base . '/dashboard', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Réinitialiser</a>
    </form>

    <?php if (!empty($moyennes)): ?>
        <div class="table-wrap">
            <table class="table" id="table-notes">
                <thead>
                    <tr><th>Matière</th><th class="num">Moyenne</th></tr>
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
            <p>Aucune moyenne par matière n'est disponible.</p>
        </div>
    <?php endif; ?>

    <div class="panel__head">
        <a class="link" href="/mes-notes">Voir le détail de mes notes</a>
    </div>
</section>
