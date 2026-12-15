<?php

declare(strict_types=1);

namespace App\Repository;

use Medoo\Medoo;
use PDO;

/**
 * Checklists d'ouverture des sessions (extension E10). Sans règle métier.
 */
final class ChecklistRepository
{
    public function __construct(private Medoo $database)
    {
    }

    /**
     * Enregistre une checklist, complète ou non, à l'heure de la base.
     * @param array<string, bool> $valeurs salle_rangee, materiel_teste, consignes_verifiees
     */
    public function enregistrer(int $idSession, int $idGameMaster, array $valeurs): void
    {
        $this->database->query(
            "INSERT INTO checklist_ouverture
                (salle_rangee, materiel_teste, consignes_verifiees, validee_le, id_session, id_game_master)
             VALUES (:rangee, :teste, :consignes, NOW(), :session, :gm)",
            [
                ':rangee' => (int) $valeurs['salle_rangee'],
                ':teste' => (int) $valeurs['materiel_teste'],
                ':consignes' => (int) $valeurs['consignes_verifiees'],
                ':session' => $idSession,
                ':gm' => $idGameMaster,
            ]
        );
    }

    /** Les checklists d'une session, la plus récente d'abord, avec le nom du game master. */
    public function historique(int $idSession): array
    {
        $sql = "
            SELECT c.id_checklist, c.salle_rangee, c.materiel_teste, c.consignes_verifiees,
                   c.validee_le, c.id_game_master,
                   u.prenom_utilisateur AS gm_prenom, u.nom_utilisateur AS gm_nom
              FROM checklist_ouverture c
              JOIN utilisateur u ON u.id_utilisateur = c.id_game_master
             WHERE c.id_session = :id
             ORDER BY c.validee_le DESC, c.id_checklist DESC";

        return $this->database->query($sql, [':id' => $idSession])->fetchAll(PDO::FETCH_ASSOC);
    }
}
