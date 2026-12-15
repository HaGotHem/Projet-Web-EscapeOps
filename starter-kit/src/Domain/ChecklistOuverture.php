<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Extension E10 : « Checklist avant ouverture ».
 *
 * Avant qu'une session passe à PRETE, un game master valide les trois points
 * standards. 2/3 = la session n'est pas prête ; 3/3 = elle passe à PRETE.
 * Chaque checklist envoyée (nom, date, valeurs) est enregistrée.
 */
final class ChecklistOuverture
{
    /** Les trois points standards : nom du champ => libellé. */
    public const POINTS = [
        'salle_rangee' => 'Salle rangée',
        'materiel_teste' => 'Matériel testé',
        'consignes_verifiees' => 'Consignes de sécurité vérifiées',
    ];

    /**
     * Les trois valeurs lues dans le formulaire. Une case non cochée n'est pas envoyée
     * par le navigateur : seul « 1 » vaut oui, tout le reste vaut non.
     * @return array<string, bool>
     */
    public static function lire(array $saisie): array
    {
        $valeurs = [];
        foreach (array_keys(self::POINTS) as $point) {
            $valeurs[$point] = ($saisie[$point] ?? null) === '1';
        }

        return $valeurs;
    }

    /** Nombre de points validés (0 à 3). */
    public static function points(array $valeurs): int
    {
        $total = 0;
        foreach (array_keys(self::POINTS) as $point) {
            $total += empty($valeurs[$point]) ? 0 : 1;
        }

        return $total;
    }

    public static function estComplete(array $valeurs): bool
    {
        return self::points($valeurs) === count(self::POINTS);
    }

    /**
     * Pourquoi la session ne peut pas passer à PRETE, ou null.
     * @param ?int $points score de la dernière checklist, null s'il n'y en a pas
     */
    public static function raisonRefusPrete(?int $points): ?string
    {
        $attendu = count(self::POINTS);

        if ($points === null) {
            return 'Session non prête (règle E10) : aucun game master n\'a encore validé la checklist d\'ouverture.';
        }
        if ($points < $attendu) {
            return "Session non prête (règle E10) : la dernière checklist d'ouverture n'a que {$points}/{$attendu} points validés.";
        }

        return null;
    }
}
