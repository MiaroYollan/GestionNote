<?php
/**
 * @var array<int, \flight\util\Collection|array<string, mixed>> $annees
 * @var array<int, \flight\util\Collection|array<string, mixed>> $classes
 * @var array<int, \flight\util\Collection|array<string, mixed>> $matieres
 * @var array<int, \flight\util\Collection|array<string, mixed>> $eleves
 * @var string $verification
 * @var array{type:string,message:string}|null $notice
 * @var string $base
 * @var string $csrf
 */
$e = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>

<section class="panel">
    <div class="panel__head"><h2>Administration</h2><a class="link" href="<?= $e($base . '/dashboard') ?>">Retour au tableau de bord</a></div>
    <?php if ($notice !== null): ?>
        <p class="<?= $notice['type'] === 'success' ? 'notice notice--success' : 'notice notice--error' ?>" role="status"><?= $e($notice['message']) ?></p>
    <?php endif; ?>
</section>

<section class="panel" id="classes">
    <div class="panel__head"><h2>Classes</h2><span class="muted"><?= count($classes) ?> classe<?= count($classes) === 1 ? '' : 's' ?></span></div>
    <form class="list-filters" method="post" action="<?= $e($base . '/admin/classes') ?>">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <label class="list-filters__field"><span>Année scolaire</span><select name="annee_scolaire_id" required>
            <option value="">Choisir une année</option>
            <?php foreach ($annees as $annee): ?><option value="<?= (int) $annee['id'] ?>"><?= $e($annee['libelle']) ?><?= (int) $annee['courante'] === 1 ? ' (courante)' : '' ?></option><?php endforeach; ?>
        </select></label>
        <label class="list-filters__field"><span>Nom de la classe</span><input name="nom" required maxlength="100"></label>
        <label class="list-filters__field"><span>Niveau</span><input name="niveau" maxlength="30"></label>
        <button class="btn" type="submit">Ajouter la classe</button>
    </form>
    <?php if ($classes === []): ?><p class="empty">Aucune classe enregistrée.</p><?php else: ?>
    <p class="muted">Les matières liées à chaque classe se gèrent dans la section « Matières ».</p>
    <div class="table-wrap"><table class="table"><thead><tr><th>Année</th><th>Nom</th><th>Niveau</th><th>Élèves</th><th>Enseignements</th><th>Matières</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($classes as $classe): ?><tr data-search="<?= $e($classe['annee'] . ' ' . $classe['nom'] . ' ' . $classe['niveau']) ?>">
        <td><?= $e($classe['annee']) ?></td>
        <td><input form="classe-<?= (int) $classe['id'] ?>" name="nom" value="<?= $e($classe['nom']) ?>" required maxlength="100"></td>
        <td><input form="classe-<?= (int) $classe['id'] ?>" name="niveau" value="<?= $e($classe['niveau']) ?>" maxlength="30"></td>
        <td><?= (int) $classe['nb_eleves'] ?></td><td><?= (int) $classe['nb_enseignements'] ?></td><td><?= (int) $classe['nb_matieres'] ?></td>
        <td class="actions">
            <form id="classe-<?= (int) $classe['id'] ?>" method="post" action="<?= $e($base . '/admin/classes/' . (int) $classe['id']) ?>">
                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                <select name="annee_scolaire_id" required><?php foreach ($annees as $annee): ?><option value="<?= (int) $annee['id'] ?>" <?= (int) $annee['id'] === (int) $classe['annee_scolaire_id'] ? 'selected' : '' ?>><?= $e($annee['libelle']) ?></option><?php endforeach; ?></select>
                <button class="btn" type="submit">Enregistrer</button>
            </form>
            <form method="post" action="<?= $e($base . '/admin/classes/' . (int) $classe['id'] . '/supprimer') ?>">
                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><button class="btn" type="submit" <?= ((int) $classe['nb_eleves'] + (int) $classe['nb_enseignements'] + (int) $classe['nb_matieres']) > 0 ? 'disabled title="Classe déjà utilisée"' : '' ?>>Supprimer</button>
            </form>
        </td>
    </tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</section>

<section class="panel" id="matieres">
    <div class="panel__head"><h2>Matières</h2><span class="muted"><?= count($matieres) ?> matière<?= count($matieres) === 1 ? '' : 's' ?></span></div>
    <form class="list-filters" method="post" action="<?= $e($base . '/admin/matieres') ?>">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <label class="list-filters__field"><span>Code</span><input name="code" required maxlength="20" pattern="[A-Za-z0-9_-]{2,20}"></label>
        <label class="list-filters__field"><span>Nom</span><input name="nom" required maxlength="100"></label>
        <label class="list-filters__field"><span>Classe</span><select name="classe_id" required><option value="">Choisir une classe</option><?php foreach ($classes as $classe): ?><option value="<?= (int) $classe['id'] ?>"><?= $e($classe['nom'] . ' — ' . $classe['annee']) ?></option><?php endforeach; ?></select></label>
        <label class="list-filters__field"><span>Description</span><input name="description" maxlength="500"></label>
        <button class="btn" type="submit">Ajouter la matière</button>
    </form>
    <?php if ($matieres === []): ?><p class="empty">Aucune matière active.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>Code</th><th>Nom</th><th>Classe</th><th>Description</th><th>Enseignements</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($matieres as $matiere): ?><tr data-search="<?= $e($matiere['code'] . ' ' . $matiere['nom'] . ' ' . $matiere['classe'] . ' ' . $matiere['description']) ?>">
        <td><input form="matiere-<?= (int) $matiere['id'] ?>" name="code" value="<?= $e($matiere['code']) ?>" required maxlength="20" pattern="[A-Za-z0-9_-]{2,20}"></td>
        <td><input form="matiere-<?= (int) $matiere['id'] ?>" name="nom" value="<?= $e($matiere['nom']) ?>" required maxlength="100"></td>
        <td><select form="matiere-<?= (int) $matiere['id'] ?>" name="classe_id" required><option value="" <?= empty($matiere['classe_id']) ? 'selected' : '' ?>>Associer à une classe</option><?php foreach ($classes as $classe): ?><option value="<?= (int) $classe['id'] ?>" <?= (int) $classe['id'] === (int) $matiere['classe_id'] ? 'selected' : '' ?>><?= $e($classe['nom'] . ' — ' . $classe['annee']) ?></option><?php endforeach; ?></select></td>
        <td><input form="matiere-<?= (int) $matiere['id'] ?>" name="description" value="<?= $e($matiere['description']) ?>" maxlength="500"></td>
        <td><?= (int) $matiere['nb_enseignements'] ?></td><td class="actions">
            <form id="matiere-<?= (int) $matiere['id'] ?>" method="post" action="<?= $e($base . '/admin/matieres/' . (int) $matiere['id']) ?>"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><button class="btn" type="submit">Enregistrer</button></form>
            <form method="post" action="<?= $e($base . '/admin/matieres/' . (int) $matiere['id'] . '/supprimer') ?>"><input type="hidden" name="csrf" value="<?= $e($csrf) ?>"><button class="btn" type="submit">Archiver</button></form>
        </td>
    </tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</section>

<section class="panel" id="eleves">
    <div class="panel__head"><h2>Informations des élèves</h2><span class="muted"><?= count($eleves) ?> élève<?= count($eleves) === 1 ? '' : 's' ?></span><a class="btn" href="<?= $e($base . '/admin/eleves') ?>">Liste complète et création des élèves</a></div>
    <form class="list-filters" method="get" action="<?= $e($base . '/admin/gestion') ?>#eleves">
        <label class="list-filters__field"><span>Vérification de l’e-mail</span>
            <select name="verification">
                <option value="all" <?= $verification === 'all' ? 'selected' : '' ?>>Tous les élèves</option>
                <option value="verified" <?= $verification === 'verified' ? 'selected' : '' ?>>Adresse vérifiée</option>
                <option value="pending" <?= $verification === 'pending' ? 'selected' : '' ?>>À vérifier</option>
            </select>
        </label>
        <button class="btn" type="submit">Filtrer</button>
        <?php if ($verification !== 'all'): ?><a class="link" href="<?= $e($base . '/admin/gestion#eleves') ?>">Effacer le filtre</a><?php endif; ?>
    </form>
    <?php if ($eleves === []): ?><p class="empty"><?= $verification === 'all' ? 'Aucun élève enregistré.' : 'Aucun élève ne correspond à ce filtre.' ?></p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>Matricule</th><th>Élève / compte</th><th>Vérification e-mail</th><th>Classe(s)</th><th>Modifier les informations</th></tr></thead><tbody>
    <?php foreach ($eleves as $eleve): ?><tr data-search="<?= $e($eleve['matricule'] . ' ' . $eleve['prenom'] . ' ' . $eleve['nom'] . ' ' . $eleve['email'] . ' ' . ($eleve['email_en_attente'] ?? '') . ' ' . $eleve['classe']) ?>">
        <td class="mono"><?= $e($eleve['matricule']) ?></td>
        <td><?= $e($eleve['prenom'] . ' ' . $eleve['nom']) ?><br><span class="cell-sub"><?= $e($eleve['email']) ?><?php if (!empty($eleve['email_en_attente']) && strcasecmp((string) $eleve['email_en_attente'], (string) $eleve['email']) !== 0): ?><br>Nouvelle adresse en attente : <?= $e($eleve['email_en_attente']) ?><?php endif; ?></span></td>
        <td><?php if ((int) $eleve['email_verifie'] === 1): ?>Vérifiée<?= $eleve['email_verifie_le'] ? '<br><span class="cell-sub">' . $e($eleve['email_verifie_le']) . '</span>' : '' ?><?php else: ?>À vérifier<?php endif; ?></td>
        <td><?= $e($eleve['classe'] ?: 'Aucune inscription active') ?></td>
        <td><details><summary>Modifier</summary>
            <form class="list-filters" method="post" action="<?= $e($base . '/admin/eleves/' . (int) $eleve['id'] . '/modifier') ?>">
                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                <label class="list-filters__field"><span>Prénom</span><input name="prenom" value="<?= $e($eleve['prenom']) ?>" required maxlength="100"></label>
                <label class="list-filters__field"><span>Nom</span><input name="nom" value="<?= $e($eleve['nom']) ?>" required maxlength="100"></label>
                <label class="list-filters__field"><span>Nouvelle adresse e-mail</span><input type="email" name="email" value="<?= $e(!empty($eleve['email_en_attente']) ? $eleve['email_en_attente'] : $eleve['email']) ?>" required maxlength="254"></label>
                <label class="list-filters__field"><span>Date de naissance</span><input type="date" name="date_naissance" value="<?= $e($eleve['date_naissance']) ?>"></label>
                <label class="list-filters__field"><span>Sexe</span><select name="sexe"><option value="">Non renseigné</option><option value="F" <?= $eleve['sexe'] === 'F' ? 'selected' : '' ?>>F</option><option value="M" <?= $eleve['sexe'] === 'M' ? 'selected' : '' ?>>M</option></select></label>
                <label class="list-filters__field"><span>Téléphone</span><input name="telephone" value="<?= $e($eleve['telephone']) ?>" maxlength="30"></label>
                <label class="list-filters__field"><span>Adresse</span><input name="adresse" value="<?= $e($eleve['adresse']) ?>" maxlength="250"></label>
                <label class="list-filters__field"><span>Classe et année scolaire</span><select name="classe_id">
                    <option value="0" <?= empty($eleve['classe_id']) ? 'selected' : '' ?>>Aucune classe</option>
                    <?php foreach ($classes as $classe): ?>
                        <option value="<?= (int) $classe['id'] ?>" <?= (int) ($eleve['classe_id'] ?? 0) === (int) $classe['id'] ? 'selected' : '' ?>><?= $e($classe['nom'] . ' — ' . $classe['annee']) ?></option>
                    <?php endforeach; ?>
                </select></label>
                <button class="btn" type="submit">Enregistrer</button>
            </form>
        </details></td>
    </tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</section>
