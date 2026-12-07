<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AccessPolicy;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use App\Model\EleveModel;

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
        $eleve = new EleveModel($this->db);
        $eleves = $eleve->eq('id', (int) $id)->orderByColumn('date_naissance', 'DESC')->findAll();
        if ($eleves === []) {
            $this->app->halt(404, 'Élève introuvable.');
            return;
        }

        // echo 'Fiche de ' . htmlspecialchars($eleves['prenom'] . ' ' . $eleves['nom']);
        $this->app->json($eleves, 200, true, 'utf-8', JSON_PRETTY_PRINT);
        
        // la vraie vue viendra à l'étape 5
    }
}
