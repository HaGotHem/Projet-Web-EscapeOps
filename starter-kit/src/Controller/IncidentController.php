<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\SaisieIncident;
use App\Domain\SaisieInvalide;
use App\Http\Csrf;
use App\Http\ViewRenderer;
use App\Service\IncidentService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Déclaration d'un incident depuis le site (S6, maquette 10 Incident),
 * par un game master ou un responsable. Même service et mêmes contrôles que POST /api/incidents.
 */
final class IncidentController
{
    public function __construct(
        private IncidentService $incidents,
        private ViewRenderer $renderer
    ) {
    }

    /** GET /incidents/nouveau */
    public function formulaire(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $message = $_SESSION['message'] ?? null;
        unset($_SESSION['message']);

        return $this->vue($request, $response, [], [], is_array($message) ? $message : null);
    }

    /** POST /incidents : 303 vers le formulaire si l'incident est enregistré, 422 sinon */
    public function declarer(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $saisie = (array) $request->getParsedBody();

        if (!Csrf::estValide($saisie['csrf'] ?? null)) {
            return $this->vue($request, $response, $saisie, ['csrf' => 'Votre session a expiré. Renvoyez le formulaire.'], null, 403);
        }

        try {
            $incident = $this->incidents->declarer($saisie, (int) $request->getAttribute('utilisateur')['id']);
        } catch (SaisieInvalide $e) {
            return $this->vue($request, $response, $saisie, $e->erreurs, null, 422);
        }

        $_SESSION['message'] = [
            'texte' => sprintf('Incident n° %d déclaré sur « %s » : le responsable le voit dans son cockpit.', $incident['id_incident'], $incident['nom_salle']),
            'erreur' => false,
        ];

        return $response->withHeader('Location', '/incidents/nouveau')->withStatus(303);
    }

    private function vue(
        ServerRequestInterface $request,
        ResponseInterface $response,
        array $valeurs,
        array $erreurs,
        ?array $message,
        int $statut = 200
    ): ResponseInterface {
        return $this->renderer->render($response, 'incidents/nouveau', [
            'salles' => $this->incidents->sallesEtEquipements(),
            'incidents' => array_slice($this->incidents->liste(), 0, 5),
            'gravites' => SaisieIncident::GRAVITES,
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'message' => $message,
            'utilisateur' => $request->getAttribute('utilisateur'),
            'csrf' => Csrf::jeton(),
        ], $statut);
    }
}
