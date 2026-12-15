<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/**
 * Contrôle de la saisie « nouvelle session » du responsable (S5).
 * Ne touche pas à la base : les vérifications qui demandent la base
 * (début dans le futur, salle libre) sont faites par SessionService.
 */
final class SaisieSession
{
    /**
     * @param array $saisie  corps du formulaire ($_POST)
     * @param int[] $salles  identifiants des salles existantes
     * @return array{donnees: array, erreurs: array<string, string>}
     */
    public static function valider(array $saisie, array $salles): array
    {
        $erreurs = [];
        $donnees = [];

        $idSalle = filter_var($saisie['id_salle'] ?? null, FILTER_VALIDATE_INT);
        if ($idSalle === false || !in_array($idSalle, $salles, true)) {
            $erreurs['id_salle'] = 'Choisissez une salle de la liste.';
        } else {
            $donnees['id_salle'] = $idSalle;
        }

        $debut = self::debut($saisie['debut'] ?? null);
        if ($debut === null) {
            $erreurs['debut'] = 'Indiquez une date et une heure de début valides.';
        } else {
            $donnees['debut'] = $debut;
        }

        return ['donnees' => $donnees, 'erreurs' => $erreurs];
    }

    /**
     * Le début saisi, au format de <input type="datetime-local"> (2026-11-28T18:00),
     * ou null s'il est invalide. Sert à la création et au changement d'horaire (E4).
     */
    public static function debut(mixed $brut): ?DateTimeImmutable
    {
        $debut = is_string($brut) ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $brut) : false;

        // createFromFormat accepte « 31 février » en le décalant : on vérifie qu'il relit la même chaîne
        return $debut === false || $debut->format('Y-m-d\TH:i') !== $brut ? null : $debut;
    }

    /** La fin d'une session se déduit de la durée de jeu de la salle. */
    public static function fin(DateTimeImmutable $debut, int $dureeMinutes): DateTimeImmutable
    {
        return $debut->modify('+' . $dureeMinutes . ' minutes');
    }
}
