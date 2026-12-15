# EscapeOps — Les Archives Obscures

Application web d'exploitation d'un escape game de trois salles. Projet de la semaine « Projet Web » du BTS SIO SLAM, réalisation individuelle de Thomas (GitHub : HaGotHem). Version **v1.0.0**.

> Le brief d'origine de la semaine (sujets, règles, cours) reste dans [docs/00-demarrage.md](docs/00-demarrage.md) et [sujets/escapeops.md](sujets/escapeops.md).

## Présentation

*Les Archives Obscures* exploite trois salles : le Cabinet des Ombres, la Crypte de l'Archiviste et le Laboratoire Interdit. Avant EscapeOps, le planning tenait sur un tableau, l'affectation des game masters se faisait de tête et le compteur de maintenance sur papier.

| Utilisateur | Ce qu'il fait dans EscapeOps |
|---|---|
| Groupe de joueurs (sans compte) | consulte les salles et les créneaux libres, réserve, reçoit un code `AO-XXXXXXXX` |
| Responsable d'exploitation | pilote la journée (cockpit), crée les sessions, affecte les game masters, fait avancer les sessions, annule les réservations, enregistre les contrôles de maintenance |
| Game master | consulte ses sessions, déclare un incident |
| Administrateur | consulte les comptes |

## Fonctionnalités

- **Vitrine publique :** salles, fiche salle, créneaux libres ou réservés, réservation d'un groupe avec contrôle de capacité.
- **Connexion et rôles :** mots de passe hachés, CSRF sur tous les formulaires, droits vérifiés côté serveur (403).
- **Cockpit du responsable :** tuiles du jour, état de chaque salle (vue SQL `v_tableau_bord`), sessions du jour.
- **Planning et sessions :** création et changement d'horaire (salle libre, remise en état respectée, E4), checklist d'ouverture avant « Prête » (E10), cycle `PREVUE → PRETE → EN_COURS → TERMINEE` ou `ANNULEE`, affectation du game master.
- **Maintenance :** compteur par salle, badge `CONTROLE_A_PREVOIR`, enregistrement d'un contrôle, historique.
- **Incidents :** formulaire du game master, et l'API JSON.
- **API JSON :** salles, sessions, affectation d'un game master, incidents. Contrat dans [docs/api.md](docs/api.md).

## Règles métier retenues

### Contractuelles

| Règle | Comportement | Preuve |
|---|---|---|
| **E5** — un game master ne se dédouble pas | affectation refusée si le game master anime déjà une session qui chevauche (créneaux jointifs acceptés) ; pas de démarrage sans game master | [FICHE_E5](livrables/5-conception/regles/FICHE_E5.md), `tests/regles-e5.php`, T01 à T03 |
| **E7** — annuler au bon moment | annulation au moins 24 h avant le début : `SANS_FRAIS`, sinon `TARDIVE` | [FICHE_E7](livrables/5-conception/regles/FICHE_E7.md), `tests/regles-e7.php`, T04 à T06 |
| **E9** — maintenance après dix parties | à 10 sessions terminées depuis le dernier contrôle : `CONTROLE_A_PREVOIR` ; les annulées ne comptent pas ; un contrôle remet à zéro. **Évolution EV-THO-01 :** à 10/10, une nouvelle session ne démarre plus avant le contrôle | [FICHE_E9](livrables/5-conception/regles/FICHE_E9.md), `tests/regles-e9.php`, `tests/maintenance-bloquante.php`, T07 à T13 |

### Extensions

Réservées dans [docs/CHOIX_REGLES.md](docs/CHOIX_REGLES.md) et réalisées après la v1.0.0, une fois le socle et les trois règles contractuelles stables (15/12/2026).

| Règle | Comportement | Preuve |
|---|---|---|
| **E10** — checklist avant ouverture | le game master coche « salle rangée », « matériel testé », « consignes de sécurité vérifiées » (`/gm/sessions/{id}/checklist`). 3/3 : la session passe à `PRETE` ; 2/3 : elle reste `PREVUE`. Chaque checklist garde le nom, la date et les valeurs (table `checklist_ouverture`). « Marquer prête » est refusé sans checklist 3/3. N'exige pas E5 | `tests/extensions.php`, `tests/extensions-bdd.php`, T14 à T16 |
| **E4** — vingt minutes entre deux missions | à la création et au changement d'horaire, deux sessions d'une salle laissent son temps de remise en état (`remise_etat_min`) ; limite incluse ; une autre salle n'est pas concernée | `tests/extensions.php`, `tests/extensions-bdd.php`, T17 à T19 |
| **E3** — groupe de deux à six aventuriers | réservation et modification du nombre de joueurs refusées hors de la fourchette de la salle, bornes incluses | `tests/extensions.php`, `tests/extensions-bdd.php`, T20 et T21 |

## Stack

PHP 8.2+ (testé en 8.5), Slim 4, Medoo 2 sur PDO, phpdotenv, MariaDB 10.2.1+ / MySQL 8.0.16+ (testé avec MariaDB 13.0), Tailwind CSS v4 (version navigateur). Aucune étape de build front.

## Architecture

```text
HTTP → Slim (routes/web.php, routes/api.php) → middlewares (rôle, auth Basic API, CSRF)
     → Controller → Service (règles métier) + Domain (règles pures, testables sans base)
     → Repository → Medoo / PDO → MariaDB (tables, vues, procédure, trigger)
                          └── vue PHP (templates/) ou réponse JSON
```

- `src/Domain/` : règles pures (`Creneau` pour E5, `Annulation` pour E7, `Maintenance` pour E9 et EV-THO-01, validation des saisies).
- `src/Service/` : orchestration des règles avec les données. HTML et API passent par les mêmes services.
- `src/Repository/` : SQL seulement, aucune décision métier.

## Installation

Prérequis : PHP 8.2+ avec `pdo_mysql` et `mbstring`, Composer, MariaDB ou MySQL.

```powershell
git clone https://github.com/HaGotHem/Projet-Web-EscapeOps.git
cd Projet-Web-EscapeOps\starter-kit
composer install
Copy-Item .env.example .env
```

Dans `.env`, renseigner l'accès à la base (`DB_HOST`, `DB_NAME=escapeops`, `DB_USER`, `DB_PASSWORD`). Le fichier `.env` est ignoré par Git : aucun secret n'est publié.

Pour une démonstration ou une mise en ligne : `APP_ENV=prod` et `APP_DEBUG=false`. Le menu de connexion rapide (debug) disparaît alors et les erreurs ne montrent plus de trace. Une variable de l'environnement réel (hébergeur, CI) l'emporte sur le `.env`.

## Base de données

Construction complète : schéma, vues, procédure, trigger, puis données de démonstration. Depuis `starter-kit/`, dans PowerShell :

```powershell
& "C:\Program Files\MariaDB 13.0\bin\mariadb.exe" -u root -p --default-character-set=utf8mb4 -e "DROP DATABASE IF EXISTS escapeops; CREATE DATABASE escapeops CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; USE escapeops; SOURCE database/migrations/001_schema.sql; SOURCE database/migrations/002_vues.sql; SOURCE database/migrations/003_procedures.sql; SOURCE database/migrations/004_triggers.sql; SOURCE database/seed.sql;"
```

- Les dates du seed sont **relatives au moment de l'import** : il faut le rejouer le matin de la démonstration.
- `002` à `004` se rejouent seuls sur une base existante, sans perte de données (après le correctif de l'incident INC-THO-01, réappliquer `003_procedures.sql`).
- Objets SQL avancés et usage dans le code : [starter-kit/database/README.md](starter-kit/database/README.md).

## Utilisation

```powershell
composer serve
```

Puis ouvrir http://127.0.0.1:8080/. Comptes de démonstration (fictifs), mot de passe commun `demo-escapeops-2026` :

| Compte | Rôle | Page d'accueil |
|---|---|---|
| camille.roux@archives-obscures.example | Responsable | /responsable/cockpit |
| lea.martin@archives-obscures.example | Game master | /gm/sessions |
| admin@archives-obscures.example | Administrateur | /admin/comptes |

Le seed prépare une situation pour chaque règle : session 26 (E5), réservations AO-ARCHIMED et AO-INSOMNIA (E7), Laboratoire Interdit à 9/10 (E9), session 27 sans checklist (E10), session 31 du Cabinet (E4), réservation AO-LANTERNE (E3). Le scénario complet est dans [DEMONSTRATION.md](livrables/6-documentation/DEMONSTRATION.md).

## Tests

```powershell
composer test       # règles et saisies, sans base : E5, E7, E9 + EV-THO-01, S4/S5, JSON, incidents, extensions E3/E4/E10
composer test-bdd   # sur la vraie base, dans une transaction annulée : vues, procédure, trigger, cockpit, EV-THO-01, INC-THO-01, extensions
```

Recette HTTP de bout en bout (T01 à T13 et les contrôles de sécurité), sur une base neuve, site lancé, depuis Git Bash :

```bash
bash livrables/4-recette-tests/recette-http.sh
```

La CI GitHub Actions ([.github/workflows/starter-kit-check.yml](.github/workflows/starter-kit-check.yml)) construit la base, lance les deux suites et parcourt le site en HTTP.

## API

Contrat : [docs/api.md](docs/api.md). Lecture publique (`/api/salles`, `/api/sessions`). Écriture et données internes avec authentification Basic et rôle (`/api/incidents`, `/api/sessions/{id}/game-master`). Requêtes de test : [livrables/3-api](livrables/3-api/).

## Déploiement

Hébergement PHP classique : la racine web est `starter-kit/public/` et toutes les requêtes passent par `index.php`. Variables d'environnement : celles de `.env.example`, avec `APP_ENV=prod` et `APP_DEBUG=false`. Base : construction ci-dessus sans le seed. Sauvegarde et restauration (`mariadb-dump --routines --triggers`) : procédure vérifiée dans [RECETTE.md](livrables/4-recette-tests/RECETTE.md#sécurité-et-sauvegarde-v2).

## Documentation et preuves

Tout est rangé dans [livrables/](livrables/) :

- choix des règles : [docs/CHOIX_REGLES.md](docs/CHOIX_REGLES.md)
- maquettes, MCD/MLD, fiches règles : [livrables/5-conception](livrables/5-conception/)
- base de données : [livrables/2-base-de-donnees](livrables/2-base-de-donnees/)
- API : [livrables/3-api](livrables/3-api/)
- recette, sécurité, sauvegarde : [livrables/4-recette-tests/RECETTE.md](livrables/4-recette-tests/RECETTE.md)
- évolution EV-THO-01 : [ANALYSE_EVOLUTION.md](livrables/6-documentation/ANALYSE_EVOLUTION.md)
- incident INC-THO-01 : [RAPPORT_INCIDENT.md](livrables/6-documentation/RAPPORT_INCIDENT.md)
- démonstration : [DEMONSTRATION.md](livrables/6-documentation/DEMONSTRATION.md)
- captures datées : [livrables/1-application/captures](livrables/1-application/captures/)

## Limites connues

- Pas de paiement ni d'e-mail : le code de réservation s'affiche à l'écran.
- Pas d'écran de gestion des comptes (l'administrateur les consulte) ni de clôture d'un incident depuis le site.
- Une session peut démarrer avant son heure prévue. C'est un choix d'exploitation, et le compteur E9 utilise la fin réelle (INC-THO-01).
- Tailwind est chargé depuis un CDN : il faut une connexion Internet pour la mise en forme.

## Auteur

Thomas (GitHub : HaGotHem) — BTS SIO SLAM, 2026.
