<?php

declare(strict_types=1);

use Slim\App;
use Slim\Routing\RouteCollectorProxy;

/**
 * Routes HTML.
 * @param array    $c    contrôleurs : vitrine, auth, equipe, reservation, incident (+ debug en développement)
 * @param callable $role $role(['RESPONSABLE']) crée le middleware qui réserve des routes à ces rôles
 */
return static function (App $app, array $c, callable $role): void {
    // --- Public : vitrine et réservation d'un groupe (S3, S5) ------------------
    $app->get('/', [$c['vitrine'], 'accueil']);
    $app->get('/salles/{id:[0-9]+}', [$c['vitrine'], 'salle']);
    $app->get('/reserver/confirmation', [$c['reservation'], 'confirmation']);
    $app->get('/reserver/{id:[0-9]+}', [$c['reservation'], 'formulaire']);
    $app->post('/reserver/{id:[0-9]+}', [$c['reservation'], 'reserver']);

    // --- Connexion (S4) --------------------------------------------------------
    $app->get('/connexion', [$c['auth'], 'formulaire']);
    $app->post('/connexion', [$c['auth'], 'connecter']);
    $app->post('/deconnexion', [$c['auth'], 'deconnecter']);
    $app->get('/espace', [$c['auth'], 'espace'])
        ->add($role(['RESPONSABLE', 'GAME_MASTER', 'ADMIN']));

    // --- Responsable : planning, sessions (S5, E5, E7), salles et maintenance (E9) ---
    $app->group('/responsable', function (RouteCollectorProxy $g) use ($c): void {
        $g->get('/cockpit', [$c['equipe'], 'cockpit']);
        $g->get('/sessions', [$c['equipe'], 'planning']);
        $g->get('/sessions/nouvelle', [$c['equipe'], 'nouvelleSession']);
        $g->post('/sessions', [$c['equipe'], 'creerSession']);
        $g->get('/sessions/{id:[0-9]+}', [$c['equipe'], 'session']);
        $g->post('/sessions/{id:[0-9]+}/etat', [$c['equipe'], 'changerEtat']);
        $g->post('/sessions/{id:[0-9]+}/game-master', [$c['equipe'], 'affecterGameMaster']);
        $g->post('/sessions/{id:[0-9]+}/horaire', [$c['equipe'], 'deplacerSession']);        // E4
        $g->post('/sessions/{id:[0-9]+}/joueurs', [$c['equipe'], 'modifierJoueurs']);        // E3
        $g->get('/sessions/{id:[0-9]+}/annulation', [$c['equipe'], 'confirmerAnnulation']);
        $g->post('/sessions/{id:[0-9]+}/annulation', [$c['equipe'], 'annulerReservation']);
        $g->get('/salles', [$c['equipe'], 'salles']);
        $g->get('/salles/{id:[0-9]+}', [$c['equipe'], 'salle']);
        $g->post('/salles/{id:[0-9]+}/controles', [$c['equipe'], 'enregistrerControle']);
    })->add($role(['RESPONSABLE']));

    // --- Game master : mes sessions et checklist d'ouverture (E10) ---------------
    $app->group('/gm', function (RouteCollectorProxy $g) use ($c): void {
        $g->get('/sessions', [$c['equipe'], 'sessionsDuGameMaster']);
        $g->get('/sessions/{id:[0-9]+}/checklist', [$c['equipe'], 'checklist']);
        $g->post('/sessions/{id:[0-9]+}/checklist', [$c['equipe'], 'validerChecklist']);
    })->add($role(['GAME_MASTER']));

    // --- Incidents : déclaration par le game master (S6, maquette 10 Incident) --------
    $app->get('/incidents/nouveau', [$c['incident'], 'formulaire'])
        ->add($role(['GAME_MASTER', 'RESPONSABLE']));
    $app->post('/incidents', [$c['incident'], 'declarer'])
        ->add($role(['GAME_MASTER', 'RESPONSABLE']));

    // --- Administrateur ----------------------------------------------------------
    $app->get('/admin/comptes', [$c['equipe'], 'comptes'])
        ->add($role(['ADMIN']));

    // --- Debug : connexion rapide (seulement en APP_ENV=dev + APP_DEBUG=true) ----
    if (isset($c['debug'])) {
        $app->post('/debug/connexion', [$c['debug'], 'connecter']);
    }
};
