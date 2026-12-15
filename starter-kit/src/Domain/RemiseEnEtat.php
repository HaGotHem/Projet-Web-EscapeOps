<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/**
 * Extension E4 : « Vingt minutes entre deux missions ».
 *
 * Après chaque session, la salle est remise en état pendant remise_etat_min
 * minutes (20 pour le Cabinet des Ombres). Deux sessions d'une même salle
 * doivent laisser ce temps entre elles, dans les deux sens.
 * La limite est incluse : 18 h – 19 h puis 19 h 20 est accepté pour 20 minutes.
 */
final class RemiseEnEtat
{
    /** A et B (même salle) laissent-elles au moins $remiseMin minutes entre elles ? */
    public static function respecte(
        DateTimeImmutable $debutA,
        DateTimeImmutable $finA,
        DateTimeImmutable $debutB,
        DateTimeImmutable $finB,
        int $remiseMin
    ): bool {
        $marge = '+' . $remiseMin . ' minutes';

        // Comme Creneau::chevauche(), mais chaque session occupe la salle jusqu'à sa fin + la remise en état
        return !($debutA < $finB->modify($marge) && $finA->modify($marge) > $debutB);
    }

    /**
     * La première des $autres sessions de la salle qui ne laisse pas le temps
     * de remise en état, ou null.
     * @param array<array{debut_session: string, fin_session: string}> $autres
     */
    public static function premierConflit(DateTimeImmutable $debut, DateTimeImmutable $fin, array $autres, int $remiseMin): ?array
    {
        foreach ($autres as $autre) {
            if (!self::respecte($debut, $fin, new DateTimeImmutable($autre['debut_session']), new DateTimeImmutable($autre['fin_session']), $remiseMin)) {
                return $autre;
            }
        }

        return null;
    }
}
