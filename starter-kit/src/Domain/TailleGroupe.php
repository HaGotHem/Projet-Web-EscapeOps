<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Extension E3 : « Groupe de deux à six aventuriers ».
 *
 * Chaque salle fixe une taille de groupe minimale et maximale (capacite_min,
 * capacite_max). Le nombre de joueurs doit rester dans cette fourchette,
 * bornes incluses, à la réservation comme à la modification.
 */
final class TailleGroupe
{
    /**
     * @param mixed $nbJoueurs valeur saisie (chaîne d'un formulaire ou entier)
     * @return ?string le motif du refus, ou null si le groupe est accepté
     */
    public static function raisonRefus(mixed $nbJoueurs, int $capaciteMin, int $capaciteMax): ?string
    {
        $nb = is_int($nbJoueurs) || is_string($nbJoueurs)
            ? filter_var($nbJoueurs, FILTER_VALIDATE_INT)
            : false;

        if ($nb === false || $nb < $capaciteMin || $nb > $capaciteMax) {
            return "Groupe refusé (règle E3) : cette salle accueille de $capaciteMin à $capaciteMax joueurs.";
        }

        return null;
    }
}
