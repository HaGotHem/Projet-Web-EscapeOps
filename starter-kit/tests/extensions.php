<?php

declare(strict_types=1);

/**
 * Tests des extensions E3, E4 et E10, sans SGBD : composer test
 *
 * E3  : la taille du groupe reste dans la fourchette de la salle (bornes incluses).
 * E4  : deux sessions d'une même salle laissent le temps de remise en état.
 * E10 : une session ne passe à PRETE qu'avec une checklist 3/3.
 */
use App\Domain\ChecklistOuverture;
use App\Domain\RemiseEnEtat;
use App\Domain\SaisieReservation;
use App\Domain\TailleGroupe;

require dirname(__DIR__) . '/vendor/autoload.php';

$total = 0;

function verifier(bool $condition, string $label): void
{
    global $total;
    $total++;
    if (!$condition) {
        throw new RuntimeException('Échec : ' . $label);
    }
}

// ---------------------------------------------------------------------
// E3 : groupe de 2 à 6 aventuriers
// ---------------------------------------------------------------------
verifier(TailleGroupe::raisonRefus(2, 2, 6) === null, 'E3 : borne basse incluse (2 sur 2-6)');
verifier(TailleGroupe::raisonRefus(6, 2, 6) === null, 'E3 : borne haute incluse (6 sur 2-6)');
verifier(TailleGroupe::raisonRefus(4, 2, 6) === null, 'E3 : 4 joueurs acceptés');
verifier(TailleGroupe::raisonRefus(7, 2, 6) !== null, 'E3 : 7 joueurs refusés (dépassement)');
verifier(TailleGroupe::raisonRefus(1, 2, 6) !== null, 'E3 : 1 joueur refusé');
verifier(TailleGroupe::raisonRefus('7', 2, 6) !== null, 'E3 : « 7 » envoyé par un formulaire refusé');
verifier(TailleGroupe::raisonRefus('5', 2, 6) === null, 'E3 : « 5 » envoyé par un formulaire accepté');
verifier(TailleGroupe::raisonRefus('4.5', 2, 6) !== null, 'E3 : nombre non entier refusé');
verifier(TailleGroupe::raisonRefus(['5'], 2, 6) !== null, 'E3 : tableau refusé');
verifier(TailleGroupe::raisonRefus(null, 2, 6) !== null, 'E3 : champ absent refusé');
verifier(str_contains((string) TailleGroupe::raisonRefus(7, 2, 6), 'règle E3'), 'E3 : le message cite la règle');
verifier(str_contains((string) TailleGroupe::raisonRefus(7, 3, 6), 'de 3 à 6 joueurs'), 'E3 : le message donne la fourchette de la salle');

// La réservation depuis la vitrine applique la même règle
$saisie = [
    'nom_groupe' => 'Les Testeurs',
    'contact_nom' => 'Alice Test',
    'contact_email' => 'alice@exemple.test',
    'contact_tel' => '',
    'conditions' => '1',
];
verifier(isset(SaisieReservation::valider($saisie + ['nb_joueurs' => '7'], 2, 6)['erreurs']['nb_joueurs']), 'E3 : vitrine, groupe de 7 refusé');
verifier(SaisieReservation::valider($saisie + ['nb_joueurs' => '6'], 2, 6)['erreurs'] === [], 'E3 : vitrine, groupe de 6 accepté');

// ---------------------------------------------------------------------
// E4 : vingt minutes entre deux missions (Cabinet : 60 min de jeu, 20 min de remise)
// ---------------------------------------------------------------------
$t = static fn (string $heure): DateTimeImmutable => new DateTimeImmutable('2026-12-16 ' . $heure);
$avant = ['id_session' => 1, 'debut_session' => '2026-12-16 18:00:00', 'fin_session' => '2026-12-16 19:00:00'];
$apres = ['id_session' => 2, 'debut_session' => '2026-12-16 21:00:00', 'fin_session' => '2026-12-16 22:00:00'];

verifier(!RemiseEnEtat::respecte($t('19:10'), $t('20:10'), $t('18:00'), $t('19:00'), 20), 'E4 : 10 min après la précédente : refus');
verifier(RemiseEnEtat::respecte($t('19:20'), $t('20:20'), $t('18:00'), $t('19:00'), 20), 'E4 : 20 min pile après : accord (limite exacte)');
verifier(!RemiseEnEtat::respecte($t('19:19'), $t('20:19'), $t('18:00'), $t('19:00'), 20), 'E4 : 19 min après : refus');
verifier(!RemiseEnEtat::respecte($t('18:30'), $t('19:30'), $t('18:00'), $t('19:00'), 20), 'E4 : chevauchement : refus');
verifier(!RemiseEnEtat::respecte($t('16:50'), $t('17:50'), $t('18:00'), $t('19:00'), 20), 'E4 : finir 10 min avant la suivante : refus');
verifier(RemiseEnEtat::respecte($t('16:40'), $t('17:40'), $t('18:00'), $t('19:00'), 20), 'E4 : finir 20 min avant la suivante : accord');
verifier(RemiseEnEtat::respecte($t('19:00'), $t('20:00'), $t('18:00'), $t('19:00'), 0), 'E4 : salle sans remise en état : créneaux jointifs acceptés');

verifier(RemiseEnEtat::premierConflit($t('19:20'), $t('20:20'), [$avant, $apres], 20) === null, 'E4 : aucun conflit entre les deux sessions');
verifier(RemiseEnEtat::premierConflit($t('19:10'), $t('20:10'), [$avant, $apres], 20) === $avant, 'E4 : le conflit renvoie la session gênante (avant)');
verifier(RemiseEnEtat::premierConflit($t('19:50'), $t('20:50'), [$avant, $apres], 20) === $apres, 'E4 : le conflit renvoie la session gênante (après)');
verifier(RemiseEnEtat::premierConflit($t('19:10'), $t('20:10'), [], 20) === null, 'E4 : salle vide, pas de conflit');

// ---------------------------------------------------------------------
// E10 : checklist avant ouverture
// ---------------------------------------------------------------------
$complete = ChecklistOuverture::lire(['salle_rangee' => '1', 'materiel_teste' => '1', 'consignes_verifiees' => '1']);
$deux = ChecklistOuverture::lire(['salle_rangee' => '1', 'materiel_teste' => '1']);
$bizarre = ChecklistOuverture::lire(['salle_rangee' => ['1'], 'materiel_teste' => 'oui', 'consignes_verifiees' => '1', 'autre' => '1']);

verifier(count(ChecklistOuverture::POINTS) === 3, 'E10 : trois points standards');
verifier($complete === ['salle_rangee' => true, 'materiel_teste' => true, 'consignes_verifiees' => true], 'E10 : les trois points cochés sont lus');
verifier(ChecklistOuverture::points($complete) === 3 && ChecklistOuverture::estComplete($complete), 'E10 : 3/3 = complète');
verifier(ChecklistOuverture::points($deux) === 2 && !ChecklistOuverture::estComplete($deux), 'E10 : 2/3 = incomplète');
verifier($deux['consignes_verifiees'] === false, 'E10 : un point non coché est enregistré à « non »');
verifier(ChecklistOuverture::points($bizarre) === 1 && !array_key_exists('autre', $bizarre), 'E10 : seules les valeurs « 1 » des trois points comptent (contrôle serveur)');

verifier(ChecklistOuverture::raisonRefusPrete(3) === null, 'E10 : 3/3, passage à PRETE permis');
verifier(str_contains((string) ChecklistOuverture::raisonRefusPrete(2), '2/3'), 'E10 : 2/3, refus avec le nombre de points');
verifier(str_contains((string) ChecklistOuverture::raisonRefusPrete(2), 'règle E10'), 'E10 : le refus cite la règle');
verifier(ChecklistOuverture::raisonRefusPrete(null) !== null, 'E10 : sans checklist, refus');

echo "Extensions E3, E4, E10 : {$total} vérifications vertes.\n";
