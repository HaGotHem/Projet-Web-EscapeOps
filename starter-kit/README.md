# EscapeOps — application (Slim 4 + Medoo)

Code de l'application EscapeOps. Présentation, installation, comptes de démonstration et preuves : [README du projet](../README.md).

## Commandes

```powershell
composer install    # dépendances (verrouillées dans composer.lock)
composer serve      # http://127.0.0.1:8080
composer test       # règles et saisies, sans base (dont extensions E3, E4, E10)
composer test-bdd   # vues, procédure, trigger, cockpit, EV-THO-01, INC-THO-01, extensions sur la vraie base (transaction annulée)
```

## Arborescence

| Dossier | Contenu |
|---|---|
| `public/` | point d'entrée `index.php` (assemblage des dépendances), `router.php` pour `php -S` |
| `config/settings.php` | lecture de l'environnement (`.env` ou variables réelles, les réelles d'abord) |
| `routes/` | `web.php` (HTML, rôles) et `api.php` (JSON, authentification Basic) |
| `src/Controller/` | vitrine, connexion, équipe (responsable, game master, admin), réservation, incident, API |
| `src/Service/` | règles appliquées aux données : sessions (E5, E7, EV-THO-01, E4, E3), checklists (E10), maintenance (E9, cockpit), réservations, incidents |
| `src/Domain/` | règles pures, testables sans base : `Creneau` (E5), `Annulation` (E7), `Maintenance` (E9), `ChecklistOuverture` (E10), `RemiseEnEtat` (E4), `TailleGroupe` (E3), `EtatSession`, validation des saisies |
| `src/Repository/` | accès SQL (Medoo / PDO), aucune règle métier |
| `src/Http/` | CSRF, middlewares de rôle et d'authentification API, entrée et sortie JSON |
| `templates/` | vues PHP + Tailwind (maquettes de `livrables/5-conception/maquettes`) |
| `database/` | migrations `001` à `004`, `seed.sql`, [README de la base](database/README.md) |
| `tests/` | scripts de test PHP sans framework de test |

## Routes principales

| Route | Rôle | Écran |
|---|---|---|
| `GET /`, `GET /salles/{id}`, `/reserver/{id}` | public | vitrine, fiche salle, réservation |
| `GET /responsable/cockpit` | responsable | tableau de bord du jour (S6) |
| `/responsable/sessions…` | responsable | planning, création, fiche session, états, game master, annulation, horaire (E4), nombre de joueurs (E3) |
| `/responsable/salles…` | responsable | maintenance E9, enregistrement d'un contrôle |
| `/incidents/nouveau`, `POST /incidents` | game master, responsable | déclaration d'incident |
| `GET /gm/sessions`, `/gm/sessions/{id}/checklist` | game master | mes sessions, sessions à préparer, checklist d'ouverture (E10) |
| `GET /admin/comptes` | administrateur | comptes |
| `/api/…` | voir [docs/api.md](../docs/api.md) | API JSON |
