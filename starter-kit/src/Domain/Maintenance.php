<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/**
 * Règle E9 — « Maintenance préventive après dix parties ».
 *
 * Le compteur d'une salle = ses sessions TERMINEE finies après son dernier contrôle.
 * Les sessions annulées (ou pas encore finies) ne comptent pas.
 * À 10, la salle affiche CONTROLE_A_PREVOIR ; enregistrer un contrôle remet à 0.
 */
final class Maintenance
{
    public const SEUIL = 10;
    public const CONTROLE_A_PREVOIR = 'CONTROLE_A_PREVOIR';

    /**
     * Une session est « finie » à la date réelle de son passage à TERMINEE (termine_le,
     * tirée de l'historique) ; sans elle, à son heure de fin prévue (incident INC-THO-01).
     *
     * @param list<array{etat_session: string, fin_session: string, termine_le?: ?string}> $sessions sessions de la salle
     * @param ?DateTimeImmutable $dernierControle null si la salle n'a jamais été contrôlée
     */
    public static function compter(array $sessions, ?DateTimeImmutable $dernierControle): int
    {
        $compteur = 0;
        foreach ($sessions as $session) {
            if ($session['etat_session'] !== 'TERMINEE') {
                continue;
            }
            $finie = new DateTimeImmutable($session['termine_le'] ?? $session['fin_session']);
            if ($dernierControle !== null && $finie <= $dernierControle) {
                continue; // déjà couverte par le contrôle
            }
            $compteur++;
        }

        return $compteur;
    }

    public static function controleAPrevoir(int $compteur): bool
    {
        return $compteur >= self::SEUIL;
    }

    /**
     * Évolution EV-THO-01 : une salle à CONTROLE_A_PREVOIR ne démarre plus de session
     * tant qu'un responsable n'a pas enregistré de contrôle. null = démarrage autorisé.
     */
    public static function raisonRefusDemarrage(int $compteur, string $nomSalle): ?string
    {
        if (!self::controleAPrevoir($compteur)) {
            return null;
        }

        return sprintf(
            'Démarrage impossible (règle E9) : %s a %d sessions terminées depuis son dernier contrôle. '
            . 'Un responsable doit enregistrer un contrôle de maintenance.',
            $nomSalle,
            $compteur
        );
    }
}
