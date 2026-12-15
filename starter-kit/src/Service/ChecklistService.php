<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\ChecklistOuverture;
use App\Domain\RegleMetierException;
use App\Repository\ChecklistRepository;
use App\Repository\SessionRepository;
use DateTimeImmutable;

/**
 * Extension E10 : le game master valide la checklist d'ouverture d'une session.
 *
 * Chaque checklist est enregistrée (nom, date, valeurs). Complète (3/3), elle fait
 * passer la session PREVUE à PRETE ; incomplète, la session reste « Prévue ».
 * E10 n'exige pas E5 : une session sans game master affecté peut être préparée
 * par n'importe quel game master ; une session affectée, seulement par le sien.
 */
final class ChecklistService
{
    public function __construct(
        private SessionRepository $sessions,
        private ChecklistRepository $checklists,
        private SessionService $sessionService
    ) {
    }

    /**
     * Les sessions à venir que ce game master peut préparer : « Prévues »,
     * non affectées ou affectées à lui, sur les jours du planning.
     */
    public function aPreparer(int $idGameMaster): array
    {
        $maintenant = new DateTimeImmutable($this->sessions->maintenant());

        return array_values(array_filter(
            $this->sessions->planning(SessionService::JOURS_PLANNING),
            fn (array $s): bool => $s['etat_session'] === 'PREVUE'
                && ($s['id_game_master'] === null || (int) $s['id_game_master'] === $idGameMaster)
                && new DateTimeImmutable($s['fin_session']) > $maintenant
        ));
    }

    /**
     * La session et ses checklists, pour la page du game master.
     * @throws RegleMetierException si la session n'existe pas ou est confiée à un autre game master
     */
    public function fiche(int $idSession, int $idGameMaster): array
    {
        $session = $this->sessionAccessible($idSession, $idGameMaster);
        $session['historique'] = $this->checklists->historique($idSession);
        $session['modifiable'] = $session['etat_session'] === 'PREVUE';

        return $session;
    }

    /** Les checklists d'une session, la plus récente d'abord (fiche du responsable). */
    public function historique(int $idSession): array
    {
        return $this->checklists->historique($idSession);
    }

    /**
     * Enregistre la checklist envoyée. Renvoie true si la session est passée à PRETE.
     * @throws RegleMetierException session introuvable, d'un autre game master, ou plus « Prévue »
     */
    public function enregistrer(int $idSession, int $idGameMaster, array $saisie): bool
    {
        $session = $this->sessionAccessible($idSession, $idGameMaster);
        if ($session['etat_session'] !== 'PREVUE') {
            throw new RegleMetierException('La checklist se remplit tant que la session est « Prévue ».');
        }

        $valeurs = ChecklistOuverture::lire($saisie);
        $this->checklists->enregistrer($idSession, $idGameMaster, $valeurs);

        if (!ChecklistOuverture::estComplete($valeurs)) {
            return false;
        }

        // 3/3 : même chemin que le bouton « Marquer prête », qui revérifie E10
        $this->sessionService->changerEtat($idSession, 'PRETE');

        return true;
    }

    private function sessionAccessible(int $idSession, int $idGameMaster): array
    {
        $session = $this->sessions->trouver($idSession);
        if ($session === null) {
            throw new RegleMetierException('Session introuvable.');
        }
        if ($session['id_game_master'] !== null && (int) $session['id_game_master'] !== $idGameMaster) {
            throw new RegleMetierException('Cette session est confiée à un autre game master : c\'est lui qui valide sa checklist.');
        }

        return $session;
    }
}
