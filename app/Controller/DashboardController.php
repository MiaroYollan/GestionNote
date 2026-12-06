<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AccessPolicy;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

final class DashboardController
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

    public function index(): void
    {
        $user = $this->session->get('user');

        switch ($user['role']) {
            case 'eleve':
                $this->dashboardEleve($user);
                break;
            case 'professeur':
                $this->app->render('dashboard/professeur', ['user' => $user, 'csrf' => $this->csrf()]);
                break;
            default:
                $this->app->render('dashboard/admin', ['user' => $user, 'csrf' => $this->csrf()]);
        }
    }

    public function mesNotes(): void
    {
        $user = $this->session->get('user');

        // L'identifiant de l'élève vient de la session, jamais de l'URL
        $eleveId = $this->policy->eleveIdOf($user);
        if ($eleveId === null) {
            $this->app->halt(404, 'Aucune fiche élève liée à ce compte.');
        }

        $notes = $this->db->fetchAll(
            'SELECT matiere, evaluation, date_evaluation, valeur, bareme, note_sur_20, absent
             FROM v_notes_detail
             WHERE eleve_id = ?
             ORDER BY date_evaluation DESC',
            [$eleveId]
        );

        $this->app->render('eleve/mes_notes', ['user' => $user, 'notes' => $notes]);
    }

    private function dashboardEleve(array $user): void
    {
        $eleveId = $this->policy->eleveIdOf($user);
        if ($eleveId === null) {
            $this->app->halt(404, 'Aucune fiche élève liée à ce compte.');
        }

        $moyennes = $this->db->fetchAll(
            'SELECT matiere, moyenne_matiere, periode_id
             FROM v_moyennes_matiere
             WHERE eleve_id = ?
             ORDER BY matiere',
            [$eleveId]
        );

        $generale = $this->db->fetchRow(
            'SELECT moyenne_generale, rang
             FROM v_moyennes_generales
             WHERE eleve_id = ?
             ORDER BY periode_id DESC
             LIMIT 1',
            [$eleveId]
        );

        $this->app->render('dashboard/eleve', [
            'user'     => $user,
            'moyennes' => $moyennes,
            'generale' => $generale,
            'csrf'     => $this->csrf(),
        ]);
    }

    private function csrf(): string
    {
        $token = $this->session->get('csrf');
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf', $token);
        }

        return $token;
    }
}