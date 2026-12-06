<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AccessPolicy;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

final class EleveController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;
    private AccessPolicy $policy;

    public function __construct(Engine $app, SimplePdo $db, Session $session, AccessPolicy $policy)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->policy = $policy;
    }

    public function show(string $id): void
    {
        $user = $this->session->get('user');
        $eleveId = (int) $id;

        // 1) Droit d'abord : le même 403 que l'élève existe ou non (on ne révèle rien)
        if (!$this->policy->canViewEleve($user, $eleveId)) {
            $this->app->halt(403, 'Accès refusé.');
        }

        // 2) Existence ensuite
        $eleve = $this->db->fetchRow(
            'SELECT * FROM eleves WHERE id = ? AND supprime_le IS NULL',
            [$eleveId]
        );
        if (empty($eleve)) {
            $this->app->halt(404, 'Élève introuvable.');
        }

        echo 'Fiche de ' . htmlspecialchars($eleve['prenom'] . ' ' . $eleve['nom']);
        // la vraie vue viendra à l'étape 5
    }
}