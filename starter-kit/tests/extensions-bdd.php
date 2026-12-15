<?php

declare(strict_types=1);

/**
 * Extensions E3, E4 et E10 sur la vraie base : composer test-bdd
 *
 * Tout se passe dans une transaction annulée, sur des salles créées pour le test :
 * la base n'est pas modifiée et les sessions du seed n'interfèrent pas.
 */
use App\Database\DatabaseFactory;
use App\Domain\RegleMetierException;
use App\Domain\SaisieInvalide;
use App\Repository\ChecklistRepository;
use App\Repository\ReservationRepository;
use App\Repository\SalleRepository;
use App\Repository\SessionRepository;
use App\Service\ChecklistService;
use App\Service\SessionService;
use Dotenv\Dotenv;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

Dotenv::createImmutable($root)->safeLoad();
$settings = require $root . '/config/settings.php';
$database = DatabaseFactory::create($settings['database']);
$pdo = $database->pdo;

$salles = new SalleRepository($database);
$sessions = new SessionRepository($database);
$reservations = new ReservationRepository($database);
$service = new SessionService($sessions, $salles, $reservations);
$checklists = new ChecklistService($sessions, new ChecklistRepository($database), $service);

$total = 0;

function verifier(bool $condition, string $label): void
{
    global $total;
    $total++;
    if (!$condition) {
        throw new RuntimeException('Échec : ' . $label);
    }
}

/** Le message d'erreur levé par $action, ou null si elle passe. */
function refus(callable $action): ?string
{
    try {
        $action();

        return null;
    } catch (SaisieInvalide $e) {
        return implode(' ', $e->erreurs);
    } catch (RegleMetierException $e) {
        return $e->getMessage();
    }
}

$valeur = static fn (string $sql, array $p = []): mixed => $database->query($sql, $p)->fetchColumn();
$etat = static fn (int $id): string => (string) $valeur('SELECT etat_session FROM session WHERE id_session = :id', [':id' => $id]);

$pdo->beginTransaction();
try {
    $nouvelleSalle = static function (string $nom, int $remise) use ($database): int {
        $database->insert('salle', [
            'nom_salle' => $nom,
            'theme_salle' => 'Test',
            'duree_jeu_min' => 60,
            'capacite_min' => 2,
            'capacite_max' => 6,
            'remise_etat_min' => $remise,
        ]);

        return (int) $database->id();
    };
    $salleA = $nouvelleSalle('Salle de test E4 A', 20);
    $salleB = $nouvelleSalle('Salle de test E4 B', 20);

    // Un jour sans session du seed : dans 20 jours
    $jour = (new DateTimeImmutable((string) $valeur('SELECT CURDATE() + INTERVAL 20 DAY')))->format('Y-m-d');
    $creer = static fn (int $salle, string $heure): int => $service->creer(['id_salle' => (string) $salle, 'debut' => $jour . 'T' . $heure]);

    // -----------------------------------------------------------------
    // E4 : création
    // -----------------------------------------------------------------
    $premiere = $creer($salleA, '18:00');                                    // 18 h – 19 h
    $motif = refus(fn () => $creer($salleA, '19:10'));
    verifier($motif !== null && str_contains($motif, 'règle E4'), 'E4 création : 10 min après la précédente : refus');
    verifier(str_contains((string) $motif, '19 h 20'), 'E4 création : le refus indique l\'heure possible');
    verifier(refus(fn () => $creer($salleA, '18:30')) !== null, 'E4 création : chevauchement : refus');
    verifier(refus(fn () => $creer($salleB, '18:30')) === null, 'E4 création : même heure dans une autre salle : accord');
    $deuxieme = $creer($salleA, '19:20');
    verifier($deuxieme > 0, 'E4 création : 20 min pile après : accord (limite exacte)');

    // Une session annulée ne bloque pas la salle
    $annulee = $creer($salleA, '21:00');
    $service->changerEtat($annulee, 'ANNULEE');
    verifier(refus(fn () => $creer($salleA, '21:10')) === null, 'E4 création : une session annulée ne compte pas');

    // -----------------------------------------------------------------
    // E4 : modification de l'horaire
    // -----------------------------------------------------------------
    $troisieme = $creer($salleA, '23:00');                                   // 23 h – 0 h
    verifier(refus(fn () => $service->deplacer($troisieme, ['debut' => $jour . 'T20:30'])) !== null, 'E4 modification : 10 min après la 2e (fin 20 h 20) : refus');
    verifier(refus(fn () => $service->deplacer($troisieme, ['debut' => $jour . 'T20:40'])) !== null, 'E4 modification : 20 min pile, mais trop près de la session 21 h 10 : refus');
    $quatrieme = $valeur('SELECT id_session FROM session WHERE id_salle = :s AND etat_session <> \'ANNULEE\' AND TIME(debut_session) = \'21:10:00\'', [':s' => $salleA]);
    $service->changerEtat((int) $quatrieme, 'ANNULEE');
    verifier(refus(fn () => $service->deplacer($troisieme, ['debut' => $jour . 'T20:40'])) === null, 'E4 modification : 20 min pile après : accord');
    verifier($valeur('SELECT TIME(debut_session) FROM session WHERE id_session = :id', [':id' => $troisieme]) === '20:40:00', 'E4 modification : nouvel horaire enregistré');
    verifier($valeur('SELECT TIME(fin_session) FROM session WHERE id_session = :id', [':id' => $troisieme]) === '21:40:00', 'E4 modification : fin recalculée avec la durée de jeu');
    verifier(refus(fn () => $service->deplacer($troisieme, ['debut' => $jour . 'T20:45'])) === null, 'E4 modification : décalée de 5 min, la session ne se gêne pas elle-même');
    verifier(refus(fn () => $service->deplacer($troisieme, ['debut' => $jour . 'T20:45'])) === null, 'E4 modification : même horaire renvoyé, rien à changer');
    verifier(refus(fn () => $service->deplacer($premiere, ['debut' => 'pas une date'])) !== null, 'E4 modification : date invalide refusée');

    // -----------------------------------------------------------------
    // E10 : checklist avant ouverture
    // -----------------------------------------------------------------
    $gm = (int) $sessions->gameMastersActifs()[0]['id_utilisateur'];
    $autreGm = (int) $sessions->gameMastersActifs()[1]['id_utilisateur'];

    verifier(str_contains((string) refus(fn () => $service->changerEtat($premiere, 'PRETE')), 'règle E10'), 'E10 : sans checklist, « Marquer prête » refusé');

    $deuxSurTrois = ['salle_rangee' => '1', 'materiel_teste' => '1'];
    verifier($checklists->enregistrer($premiere, $gm, $deuxSurTrois) === false, 'E10 : 2/3 : la session n\'est pas prête');
    verifier($etat($premiere) === 'PREVUE', 'E10 : 2/3 : la session reste PREVUE');
    verifier(str_contains((string) refus(fn () => $service->changerEtat($premiere, 'PRETE')), '2/3'), 'E10 : 2/3 : passage à PRETE refusé par le serveur');

    $historique = $checklists->historique($premiere);
    verifier(count($historique) === 1, 'E10 : la checklist incomplète est enregistrée');
    verifier((int) $historique[0]['id_game_master'] === $gm && $historique[0]['validee_le'] !== null, 'E10 : nom et date enregistrés');
    verifier((int) $historique[0]['consignes_verifiees'] === 0 && (int) $historique[0]['salle_rangee'] === 1, 'E10 : valeurs enregistrées');

    $troisSurTrois = $deuxSurTrois + ['consignes_verifiees' => '1'];
    verifier($checklists->enregistrer($premiere, $gm, $troisSurTrois) === true, 'E10 : 3/3 : la session est prête');
    verifier($etat($premiere) === 'PRETE', 'E10 : 3/3 : la session est passée à PRETE');
    verifier(count($checklists->historique($premiere)) === 2, 'E10 : les deux checklists restent dans l\'historique');
    verifier(refus(fn () => $checklists->enregistrer($premiere, $gm, $troisSurTrois)) !== null, 'E10 : une session déjà prête ne reprend pas de checklist');

    // E10 n'exige pas E5 : une session sans game master peut être préparée ;
    // une session confiée à un autre game master ne l'est que par lui.
    $service->affecterGameMaster($deuxieme, $autreGm);
    verifier(refus(fn () => $checklists->enregistrer($deuxieme, $gm, $troisSurTrois)) !== null, 'E10 : la session d\'un autre game master est refusée');
    verifier($checklists->enregistrer($deuxieme, $autreGm, $troisSurTrois) === true, 'E10 : son game master la prépare');

    // Le responsable peut marquer prête une session dont la dernière checklist est complète
    $cinquieme = $creer($salleB, '20:00');
    $checklists->enregistrer($cinquieme, $gm, $deuxSurTrois);
    $action = array_values(array_filter($service->detail($cinquieme)['actions'], fn (array $a) => $a['vers'] === 'PRETE'))[0];
    verifier($action['possible'] === false && str_contains((string) $action['raison'], 'E10'), 'E10 : bouton « Marquer prête » désactivé avec le motif');

    // -----------------------------------------------------------------
    // E3 : modification du nombre de joueurs
    // -----------------------------------------------------------------
    $reservations->creer($cinquieme, 'AO-TESTE3', [
        'nom_groupe' => 'Groupe E3',
        'nb_joueurs' => 4,
        'contact_nom' => 'Test E3',
        'contact_email' => 'e3@exemple.test',
        'contact_tel' => null,
    ]);
    $joueurs = static fn (): int => (int) $valeur("SELECT nb_joueurs FROM reservation WHERE code_reservation = 'AO-TESTE3'");

    verifier(str_contains((string) refus(fn () => $service->modifierJoueurs($cinquieme, ['nb_joueurs' => '7'])), 'règle E3'), 'E3 édition : 7 joueurs pour une salle de 2 à 6 : refus');
    verifier($joueurs() === 4, 'E3 édition : le refus ne modifie rien');
    verifier(refus(fn () => $service->modifierJoueurs($cinquieme, ['nb_joueurs' => '1'])) !== null, 'E3 édition : 1 joueur : refus');
    verifier(refus(fn () => $service->modifierJoueurs($cinquieme, ['nb_joueurs' => '6'])) === null && $joueurs() === 6, 'E3 édition : 6 joueurs (borne) : accepté et enregistré');
    verifier(refus(fn () => $service->modifierJoueurs($premiere, ['nb_joueurs' => '3'])) !== null, 'E3 édition : session sans réservation : refus');
} finally {
    $pdo->rollBack();
}

echo "Extensions E3, E4, E10 sur la base : {$total} vérifications vertes.\n";
