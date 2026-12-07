<?php
/**
 * @var array<string, mixed> $user
 * @var array<int, \flight\util\Collection> $moyennes
 * @var \flight\util\Collection|null $generale
 * @var string $csrf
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
        <form method="post" action="/logout">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <button class="btn" type="submit">Se déconnecter</button>
        </form>
    </div>

    <?php if (!empty($generale)): ?>
        <p class="panel__avg">
            Moyenne générale :
            <strong><?= htmlspecialchars((string) $generale['moyenne_generale'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>/20</strong>
            · Rang : <?= htmlspecialchars((string) $generale['rang'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
        </p>
    <?php else: ?>
        <div class="empty">
            <p>Aucune note n'a encore été publiée.</p>
        </div>
    <?php endif; ?>

    <?php if (!empty($moyennes)): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Matière</th><th class="num">Moyenne</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($moyennes as $moyenne): ?>
                        <?php
                            $valeur = (float) $moyenne['moyenne_matiere'];
                            $niveau = $valeur >= 14 ? 'high' : ($valeur >= 10 ? 'mid' : 'low');
                        ?>
                        <tr>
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
    <?php endif; ?>

    <div class="panel__head">
        <a class="link" href="/mes-notes">Voir le détail de mes notes</a>
    </div>
</section>
