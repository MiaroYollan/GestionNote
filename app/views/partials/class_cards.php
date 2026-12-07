<?php
/**
 * Cartes cliquables des classes du professeur.
 *
 * @var array<int, array<string, mixed>> $classes
 * @var string $base
 */
$e = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<?php if ($classes === []): ?>
    <div class="panel">
        <div class="empty">
            <p>Aucune classe ne vous est attribuée.</p>
            <span>Contactez l’administrateur pour rattacher vos enseignements à votre compte.</span>
        </div>
    </div>
<?php else: ?>
    <div class="class-grid">
        <?php foreach ($classes as $class): ?>
            <?php
            $moyenne = $class['moyenne'] === null ? null : (float) $class['moyenne'];
            $niveau = $moyenne === null ? '' : ($moyenne >= 14 ? 'high' : ($moyenne >= 10 ? 'mid' : 'low'));
            ?>
            <a class="class-card" href="<?= $e($base . '/prof/classes/' . (int) $class['id']) ?>">
                <div class="class-card__head">
                    <h3><?= $e($class['nom']) ?></h3>
                    <?php if (!empty($class['niveau'])): ?>
                        <span class="tag"><?= $e($class['niveau']) ?></span>
                    <?php endif; ?>
                </div>
                <p class="class-card__subjects"><?= $e($class['matieres'] ?: 'Aucune matière') ?></p>
                <dl class="class-card__stats">
                    <div><dt>Élèves</dt><dd class="mono"><?= (int) $class['effectif'] ?></dd></div>
                    <div><dt>Évaluations</dt><dd class="mono"><?= (int) $class['evaluations'] ?></dd></div>
                    <div>
                        <dt>Moyenne</dt>
                        <dd class="mono <?= $niveau !== '' ? 'grade--' . $niveau : '' ?>">
                            <?= $moyenne === null ? '—' : number_format($moyenne, 2) ?>
                        </dd>
                    </div>
                </dl>
                <span class="class-card__cta">Voir les élèves →</span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
