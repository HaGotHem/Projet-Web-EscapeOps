<?php

declare(strict_types=1);

/**
 * Évolution EV-THO-01 et incident INC-THO-01, sur la vraie base : composer test-bdd
 *
 * Tout se passe dans une transaction annulée, sur une salle créée pour le test :
 * la base n'est pas modifiée et les salles du seed n'interfèrent pas.
 *
 * EV-THO-01 : à 10 sessions terminées depuis le dernier contrôle, SessionService
 *             refuse PRETE -> EN_COURS ; un contrôle du responsable débloque.
 * INC-THO-01 : le compteur E9 se base sur la date réelle de fin (historique du
 *             trigger), pas sur l'heure de fin prévue : une partie finie en retard
 *             après un contrôle compte, une partie finie avant un contrôle ne compte pas.
 */
use App\Database\DatabaseFactory;
use App\Domain\Maintenance;
use App\Domain\RegleMetierException;
use App\Repository\ReservationRepository;
use App\Repository\SalleRepository;
use App\Repository\SessionRepository;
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
$service = new SessionService($sessions, $salles, new ReservationRepository($database));

$total = 0;

function verifier(bool $condition, string $label): void
{
    global $total;
    $total++;
    if (!$condition) {
        throw new RuntimeException('Échec : ' . $label);
    }
}

$valeur = static fn (string $sql, array $p = []): mixed => $database->query($sql, $p)->fetchColumn();

$pdo->beginTransaction();
try {
    /** Une salle neuve, sans session ni contrôle. */
    $nouvelleSalle = static function (string $nom) use ($database): int {
        $database->insert('salle', [
            'nom_salle' => $nom,
            'theme_salle' => 'Test',
            'duree_jeu_min' => 60,
            'capacite_min' => 2,
            'capacite_max' => 6,
        ]);

        return (int) $database->id();
    };
    $idSalle = $nouvelleSalle('Salle de test EV-THO-01');
    $autreSalle = (int) $valeur('SELECT MIN(id_salle) FROM salle');
    $gm = (int) $sessions->gameMastersActifs()[0]['id_utilisateur'];
    $responsable = (int) $valeur("SELECT id_utilisateur FROM utilisateur WHERE role_utilisateur = 'RESPONSABLE' LIMIT 1");
    $compteur = static function (int $id = 0) use ($salles, &$idSalle): int {
        return $salles->bilan($id ?: $idSalle)['compteur'];
    };
    $autreAvant = $compteur($autreSalle);

    /** Une session PRETE avec game master dans la salle courante ; créneau relatif à maintenant (« -3 HOUR »). */
    $sessionPrete = static function (string $debut, string $fin) use ($sessions, &$idSalle, $gm, $valeur): int {
        $id = $sessions->creer($idSalle, (string) $valeur("SELECT NOW() + INTERVAL $debut"), (string) $valeur("SELECT NOW() + INTERVAL $fin"));
        $sessions->changerEtat($id, 'PREVUE', 'PRETE');
        $sessions->affecterGameMaster($id, $gm, 'PRETE');

        return $id;
    };

    /** Démarre (par le service : E5 + EV-THO-01) puis termine une session passée. */
    $jouer = static function (int $id) use ($service): void {
        $service->changerEtat($id, 'EN_COURS');
        $service->changerEtat($id, 'TERMINEE');
    };

    $refusDemarrage = static function (int $id) use ($service): ?string {
        try {
            $service->changerEtat($id, 'EN_COURS');

            return null;
        } catch (RegleMetierException $e) {
            return $e->getMessage();
        }
    };

    // -----------------------------------------------------------------
    // EV-THO-01 : 9 terminées, la 10e démarre ; à 10, la 11e est refusée
    // -----------------------------------------------------------------
    for ($i = 0; $i < 9; $i++) {
        $jouer($sessionPrete('-' . (30 - $i) . ' HOUR', '-' . (29 - $i) . ' HOUR'));
    }
    verifier($compteur() === 9, 'EV-THO-01 : 9 sessions terminées, compteur 9');

    $annulee = $sessions->creer($idSalle, (string) $valeur('SELECT NOW() - INTERVAL 20 HOUR'), (string) $valeur('SELECT NOW() - INTERVAL 19 HOUR'));
    $service->changerEtat($annulee, 'ANNULEE');
    verifier($compteur() === 9, 'EV-THO-01 : une session annulée ne compte pas (toujours 9)');

    $dixieme = $sessionPrete('-3 HOUR', '-2 HOUR');
    verifier($refusDemarrage($dixieme) === null, 'EV-THO-01 : à 9/10, la 10e session démarre');
    $service->changerEtat($dixieme, 'TERMINEE');
    verifier($compteur() === 10, 'EV-THO-01 : 10e session terminée, compteur 10');
    verifier(Maintenance::controleAPrevoir($compteur()), 'EV-THO-01 : badge CONTROLE_A_PREVOIR');

    $onzieme = $sessionPrete('+1 HOUR', '+2 HOUR');
    $motif = $refusDemarrage($onzieme);
    verifier($motif !== null && str_contains($motif, 'Salle de test EV-THO-01') && str_contains($motif, '10 sessions'), 'EV-THO-01 : à 10/10, démarrage refusé avec le motif');
    verifier($valeur('SELECT etat_session FROM session WHERE id_session = :id', [':id' => $onzieme]) === 'PRETE', 'EV-THO-01 : la session refusée reste PRETE (persistance)');
    $action = array_values(array_filter($service->detail($onzieme)['actions'], fn (array $a) => $a['vers'] === 'EN_COURS'))[0];
    verifier($action['possible'] === false && $action['raison'] === $motif, 'EV-THO-01 : bouton « Démarrer » désactivé avec le même motif');
    verifier($compteur($autreSalle) === $autreAvant, 'EV-THO-01 : le compteur est par salle (autre salle inchangée)');

    $salles->enregistrerControle($idSalle, $responsable, 'Contrôle du test EV-THO-01');
    verifier($compteur() === 0, 'EV-THO-01 : contrôle enregistré, compteur 0');
    verifier($refusDemarrage($onzieme) === null, 'EV-THO-01 : après le contrôle, la session démarre');
    verifier($valeur('SELECT etat_session FROM session WHERE id_session = :id', [':id' => $onzieme]) === 'EN_COURS', 'EV-THO-01 : démarrage enregistré');

    // -----------------------------------------------------------------
    // INC-THO-01 (cas « après onze ») : partie finie en retard, après le contrôle
    // -----------------------------------------------------------------
    $idSalle = $nouvelleSalle('Salle de test INC-THO-01 retard');
    $retard = $sessionPrete('-3 HOUR', '-2 HOUR');   // fin prévue il y a 2 h
    $service->changerEtat($retard, 'EN_COURS');
    $database->query(
        'INSERT INTO controle_maintenance (controle_le, id_salle, id_responsable) VALUES (NOW() - INTERVAL 1 HOUR, :s, :r)',
        [':s' => $idSalle, ':r' => $responsable]
    );                                                // contrôle il y a 1 h, partie encore en cours
    $service->changerEtat($retard, 'TERMINEE');       // terminée maintenant
    verifier($compteur() === 1, 'INC-THO-01 : partie terminée après le contrôle (en retard) : comptée');

    // -----------------------------------------------------------------
    // INC-THO-01 (cas « après neuf ») : partie démarrée en avance, finie avant le contrôle
    // -----------------------------------------------------------------
    $idSalle = $nouvelleSalle('Salle de test INC-THO-01 avance');
    $avance = $sessionPrete('+2 HOUR', '+3 HOUR');   // créneau prévu dans 2 h
    $service->changerEtat($avance, 'EN_COURS');
    $service->changerEtat($avance, 'TERMINEE');       // jouée et finie maintenant
    $database->query(
        'INSERT INTO controle_maintenance (controle_le, id_salle, id_responsable) VALUES (NOW() + INTERVAL 1 SECOND, :s, :r)',
        [':s' => $idSalle, ':r' => $responsable]
    );                                                // contrôle juste après
    verifier($compteur() === 0, 'INC-THO-01 : partie terminée avant le contrôle : non comptée');

    // -----------------------------------------------------------------
    // PHP et procédure restent d'accord
    // -----------------------------------------------------------------
    $depuis = $salles->controles($idSalle)[0]['controle_le'] ?? null;
    verifier(
        Maintenance::compter($salles->sessionsFinies($idSalle, $depuis), $depuis === null ? null : new DateTimeImmutable($depuis)) === $compteur(),
        'INC-THO-01 : Maintenance::compter() et sp_bilan_salle donnent le même compteur'
    );
} finally {
    $pdo->rollBack();
}

echo "Maintenance bloquante (EV-THO-01) et incident INC-THO-01 : {$total} vérifications vertes.\n";
