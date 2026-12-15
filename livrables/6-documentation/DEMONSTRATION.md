# Scénario de démonstration personnelle

**Sujet :** EscapeOps — Les Archives Obscures  
**Étudiant :** Thomas  
**Trois règles contractuelles :** E5 + E7 + E9 (+ évolution EV-THO-01, incident INC-THO-01)

> « Je me connecte comme responsable d'exploitation. J'essaie d'affecter Léa, déjà prévue à 18 h au Cabinet, à la Crypte au même horaire : l'application refuse, parce que la règle E5 interdit qu'un game master se dédouble. Un groupe annule à 2 h du début : l'annulation est classée `TARDIVE` (E7). Le Laboratoire termine sa 10e partie : il affiche `CONTROLE_A_PREVOIR` (E9), et depuis l'évolution, la partie suivante ne peut plus démarrer tant que je n'ai pas enregistré le contrôle. »

## Avant de commencer (le matin même)

1. Reconstruire la base avec 001 à 004 puis le seed (commande dans le [README](../../README.md#base-de-données)). Les dates du seed partent de l'heure d'import.
2. Dans `.env` : `APP_ENV=prod` et `APP_DEBUG=false` pour la démo du jury. Sinon, garder `dev` pour profiter du menu de connexion rapide.
3. `composer serve`, puis ouvrir http://127.0.0.1:8080/ dans un onglet privé.
4. Ouvrir à l'avance : le dépôt GitHub, `docs/api.md`, un terminal dans `starter-kit/`.
5. Plan B sans réseau : les captures de `livrables/1-application/captures/`, dans l'ordre du scénario.

## Démo de 5 à 7 minutes

### 1. Client / besoin (40 secondes)
Les Archives Obscures : 3 salles, des game masters, des groupes sans compte. Le planning tenait sur un tableau et le compteur de maintenance sur papier. Trois risques : un game master attendu à deux endroits à la fois, des annulations de dernière minute non tracées, une salle jouée trop longtemps sans contrôle.

### 2. Maquette / architecture / MCD-MLD (50 secondes)
Montrer la maquette 05 Cockpit, puis le MLD (`livrables/5-conception/modelisation/MLD.svg`). Le trajet d'une requête : `Slim → Controller → Service → Domain → Repository → Medoo/PDO → MariaDB`. Le SQL avancé : 2 vues (planning, tableau de bord), la procédure `sp_bilan_salle` (compteur E9), le trigger d'historique des sessions.

### 3. Parcours fonctionnel (1 minute)
Vitrine : la fiche du Laboratoire et ses créneaux. Connexion comme **Camille Roux (responsable)** : le cockpit s'ouvre, avec les tuiles du jour, l'état des salles lu dans `v_tableau_bord` et les sessions du jour.

### 4. E5 — affectation refusée à 18 h, créneau jointif accepté (30 secondes)
Session 26 (Crypte, 18 h–19 h) : affecter Léa Martin → **refus**, « Léa Martin anime déjà « Le Cabinet des Ombres » de 18 h 00 à 19 h 00 ». Session 27 (19 h–20 h) : affecter Léa → **accepté** (créneaux jointifs). Revenir sur la 26 : « Démarrer » est désactivé, car il n'y a pas de game master.

### 5. E7 — annulation à 2 jours `SANS_FRAIS`, à 2 h `TARDIVE` (30 secondes)
Session 34 (AO-ARCHIMED, dans 2 jours) : « Annuler la réservation ». La page de confirmation annonce le classement, puis **Sans frais**. Session 28 (AO-INSOMNIA, dans 1 à 2 h) : **Tardive**. Le cas limite de 24 h pile est montré dans `tests/regles-e7.php`.

### 6. E9 + EV-THO-01 — badge à la 10e session, démarrage bloqué, remise à zéro (45 secondes)
Salles & maintenance : Laboratoire à **9/10**, l'annulée est barrée « non comptée ». Session 24 (en cours) : **Terminer**. Le Laboratoire passe à **10/10** et affiche le badge, avec « Le démarrage des sessions est bloqué jusqu'au contrôle ». Session 37 : Maxime valide sa checklist 3/3 (E10), puis **Démarrer** → refus avec le motif. Fiche salle : **Enregistrer le contrôle** → 0/10. Session 37 : **Démarrer** → En cours.

### 6 bis. Extensions E10, E4, E3 (si le temps le permet, 45 secondes)
- **E10** : Nora (game master) ouvre la checklist de la session 27, coche 2 points → « reste Prévue » ; coche les 3 → « Prête ». Sur la fiche du responsable, les deux checklists restent listées avec le nom et l'heure.
- **E4** : Camille crée une session Cabinet à J+2 19 h 40 → refus « règle E4 … début possible à partir de 19 h 50 » ; à 19 h 50 → acceptée.
- **E3** : fiche de la session 29 (AO-LANTERNE), nombre de joueurs à 7 → « Groupe refusé (règle E3) » ; à 5 → modifié.

### 7. API / HTTP / sécurité (1 minute)
Dans le terminal :
```bash
curl -i http://127.0.0.1:8080/api/salles/3
curl -i http://127.0.0.1:8080/api/incidents                       # 401 sans authentification
curl -i -u lea.martin@archives-obscures.example:demo-escapeops-2026 \
     -H "Content-Type: application/json" -d '{"id_salle":3,"titre":"Fiole fendue","gravite":"MINEUR"}' \
     http://127.0.0.1:8080/api/incidents                         # 201 + Location
curl -i -u camille.roux@archives-obscures.example:demo-escapeops-2026 \
     -H "Content-Type: application/json" -d '{"id_game_master":3}' \
     http://127.0.0.1:8080/api/sessions/26/game-master             # 422 : E5, même service que le HTML
```
Puis, en quelques mots : mots de passe en bcrypt, jeton CSRF sur chaque formulaire, droits vérifiés côté serveur (un game master reçoit 403 sur le cockpit), requêtes paramétrées.

### 8. Évolution / incident et tests (1 minute)
- **EV-THO-01** ([AstrowareConception/BTS2-projets-web#9](https://github.com/AstrowareConception/BTS2-projets-web/issues/9)) : l'analyse d'impact a été faite avant le code (`ANALYSE_EVOLUTION.md`), puis la démo de l'étape 6.
- **INC-THO-01** ([AstrowareConception/BTS2-projets-web#14](https://github.com/AstrowareConception/BTS2-projets-web/issues/14)) : « l'alerte arrive après 9 ou 11 parties ». J'ai reproduit les deux cas : une partie finie en retard après un contrôle n'était pas comptée, une partie finie en avance avant un contrôle l'était. Cause : on comparait l'heure de fin **prévue**. Correctif : on compare l'heure réelle, tirée de l'historique du trigger. Le test qui échouait avant passe maintenant.
- Lancer `composer test` puis `composer test-bdd` : tout est vert.

### 9. Déploiement / limites (30 secondes)
`APP_ENV=prod` : le menu debug disparaît. Sauvegarde et restauration vérifiées (`mariadb-dump --routines --triggers`, restauration sur une base neuve, T01 rejoué). Limites : pas de paiement ni d'e-mail, Tailwind chargé depuis un CDN.

## Préparation des données

| Étape | Compte de démonstration | Données nécessaires (seed) | Résultat attendu |
|---|---|---|---|
| E5 | Camille (responsable) | Léa sur la session 25 (Cabinet 18 h–19 h) ; sessions 26 (Crypte 18 h–19 h) et 27 (Crypte 19 h–20 h) sans game master | refus sur la 26, acceptation sur la 27, démarrage de la 26 refusé |
| E7 | Camille | AO-ARCHIMED (session 34, J+2) ; AO-INSOMNIA (session 28, dans 1 à 2 h) | `SANS_FRAIS` puis `TARDIVE` |
| E9 | Camille | Laboratoire : 9 terminées + 1 annulée depuis le dernier contrôle, session 24 en cours, session 37 à venir avec game master | badge à la 10e, démarrage de la 37 refusé, puis contrôle → 0/10 et démarrage accepté |
| E10 | Nora (game master), puis Camille | session 27 (Crypte, 19 h) `PREVUE` sans checklist ; session 37 : checklist de Maxime avant l'étape E9 | 2/3 → reste `PREVUE`, 3/3 → `PRETE` |
| E4 | Camille | session 31 (Cabinet, J+2 18 h 30–19 h 30, remise 20 min) | 19 h 40 refusé, 19 h 50 accepté |
| E3 | Camille | AO-LANTERNE (session 29, 6 joueurs, Cabinet 2 à 6) | 7 refusé, 5 accepté |
| API | Léa, Camille | comptes du seed | 401, 201, 422 |

## Preuves
- Maquettes : `../5-conception/maquettes/`
- Modélisation : `../5-conception/modelisation/`
- API : `../3-api/` et `../../docs/api.md`
- Tests : `../4-recette-tests/RECETTE.md` et `../4-recette-tests/recette-http.sh`
- Captures : `../1-application/captures/`
- Git/issue : branche `projet/escapeops`, tag `v1.0.0` ; [AstrowareConception/BTS2-projets-web#9](https://github.com/AstrowareConception/BTS2-projets-web/issues/9) (évolution), [AstrowareConception/BTS2-projets-web#14](https://github.com/AstrowareConception/BTS2-projets-web/issues/14) (incident)
