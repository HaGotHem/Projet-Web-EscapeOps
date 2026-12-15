<?php

declare(strict_types=1);

namespace App\Repository;

use Medoo\Medoo;
use PDO;

/**
 * Accès aux données des salles et de leurs créneaux.
 * Le repository lit la base ; il ne décide rien (pas de règle métier ici).
 */
final class SalleRepository
{
    public function __construct(private Medoo $database)
    {
    }

    /**
     * Toutes les salles, de la première à la dernière.
     */
    public function all(): array
    {
        return $this->database->select(
            'salle',
            [
                'id_salle',
                'nom_salle',
                'theme_salle',
                'description_salle',
                'duree_jeu_min',
                'capacite_min',
                'capacite_max',
                'remise_etat_min',
            ],
            ['ORDER' => ['id_salle' => 'ASC']]
        );
    }

    /**
     * Une salle par son identifiant, ou null si elle n'existe pas.
     */
    public function trouver(int $idSalle): ?array
    {
        $salle = $this->database->get(
            'salle',
            [
                'id_salle',
                'nom_salle',
                'theme_salle',
                'description_salle',
                'duree_jeu_min',
                'capacite_min',
                'capacite_max',
            ],
            ['id_salle' => $idSalle]
        );

        return is_array($salle) ? $salle : null;
    }

    /** E9 : les contrôles de maintenance d'une salle, le plus récent d'abord, avec leur auteur. */
    public function controles(int $idSalle): array
    {
        $sql = "
            SELECT c.id_controle, c.controle_le, c.commentaire_controle,
                   u.prenom_utilisateur, u.nom_utilisateur
              FROM controle_maintenance c
              JOIN utilisateur u ON u.id_utilisateur = c.id_responsable
             WHERE c.id_salle = :salle
             ORDER BY c.controle_le DESC, c.id_controle DESC";

        return $this->database->query($sql, [':salle' => $idSalle])->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * E9 : sessions terminées ou annulées de la salle, finies après $depuis (toutes si null).
     * termine_le = date réelle du passage à TERMINEE (historique du trigger), null sans historique ;
     * « finie » se lit sur termine_le, sinon sur l'heure de fin prévue (incident INC-THO-01).
     * Le repository ne compte pas : c'est Maintenance::compter() qui applique la règle.
     */
    public function sessionsFinies(int $idSalle, ?string $depuis): array
    {
        $filtre = $depuis === null ? '' : 'WHERE COALESCE(f.termine_le, f.fin_session) > :depuis';
        $parametres = [':salle' => $idSalle] + ($depuis === null ? [] : [':depuis' => $depuis]);

        $sql = "
            SELECT f.*
              FROM (SELECT s.id_session, s.debut_session, s.fin_session, s.etat_session, r.nom_groupe,
                           (SELECT MAX(h.change_le)
                              FROM historique_session h
                             WHERE h.id_session = s.id_session
                               AND h.nouvel_etat = 'TERMINEE') AS termine_le
                      FROM session s
                      LEFT JOIN reservation r ON r.id_session = s.id_session
                                             AND r.statut_reservation = 'CONFIRMEE'
                     WHERE s.id_salle = :salle
                       AND s.etat_session IN ('TERMINEE', 'ANNULEE')) f
             {$filtre}
             ORDER BY f.debut_session";

        return $this->database->query($sql, $parametres)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * E9 : bilan d'une salle calculé par la procédure stockée sp_bilan_salle
     * (database/migrations/003_procedures.sql) : compteur et dernier contrôle.
     * Renvoie null si la salle n'existe pas.
     *
     * @return array{id_salle: int, dernier_controle: ?string, compteur: int}|null
     */
    public function bilan(int $idSalle): ?array
    {
        $stmt = $this->database->pdo->prepare('CALL sp_bilan_salle(:salle)');
        $stmt->execute([':salle' => $idSalle]);

        try {
            $ligne = $stmt->fetch(PDO::FETCH_ASSOC);
        } finally {
            $stmt->closeCursor();
        }

        if (!is_array($ligne)) {
            return null;
        }

        return [
            'id_salle' => (int) $ligne['id_salle'],
            'dernier_controle' => $ligne['dernier_controle'],
            'compteur' => (int) $ligne['compteur'],
        ];
    }

    /** Cockpit (S6) : la synthèse du jour de chaque salle, lue dans la vue v_tableau_bord. */
    public function tableauDeBord(): array
    {
        return $this->database
            ->query('SELECT * FROM v_tableau_bord ORDER BY id_salle')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    /** E9 : enregistre un contrôle à l'heure de la base ; il remet le compteur de la salle à zéro. */
    public function enregistrerControle(int $idSalle, int $idResponsable, ?string $commentaire): void
    {
        $this->database->query(
            'INSERT INTO controle_maintenance (controle_le, commentaire_controle, id_salle, id_responsable)
             VALUES (NOW(), :commentaire, :salle, :responsable)',
            [':commentaire' => $commentaire, ':salle' => $idSalle, ':responsable' => $idResponsable]
        );
    }

    /**
     * Créneaux publiés : sessions PREVUE ou PRETE qui n'ont pas encore commencé.
     * Pour chacune, on compte ses réservations confirmées (0 = libre, 1 = réservé).
     * Avec $idSalle, on ne garde que les créneaux de cette salle (fiche salle).
     */
    public function creneauxPublies(?int $idSalle = null): array
    {
        $filtreSalle = $idSalle === null ? '' : 'AND s.id_salle = :salle';
        $parametres = $idSalle === null ? [] : [':salle' => $idSalle];

        $sql = "
            SELECT s.id_session,
                   s.id_salle,
                   s.debut_session,
                   s.fin_session,
                   (SELECT COUNT(*)
                      FROM reservation r
                     WHERE r.id_session = s.id_session
                       AND r.statut_reservation = 'CONFIRMEE') AS nb_confirmees
              FROM session s
             WHERE s.etat_session IN ('PREVUE', 'PRETE')
               AND s.debut_session > NOW()
               {$filtreSalle}
             ORDER BY s.id_salle, s.debut_session
        ";

        return $this->database->query($sql, $parametres)->fetchAll(PDO::FETCH_ASSOC);
    }
}
