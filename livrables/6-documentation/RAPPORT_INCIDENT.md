# Rapport d'incident

**Projet :** EscapeOps — Les Archives Obscures  
**Incident :** INC-THO-01 « L'alerte maintenance se déclencherait après 9 ou 11 parties » — [AstrowareConception/BTS2-projets-web#14](https://github.com/AstrowareConception/BTS2-projets-web/issues/14)  
**Date :** signalé le 26/11/2026 à 15 h 03 par Karim L. (responsable adjoint, testeur fictif) ; analysé et corrigé le 11/12/2026  
**Gravité :** moyenne à haute. Un contrôle trop tôt coûte du temps ; un contrôle trop tard laisse jouer une salle non vérifiée, et avec l'évolution EV-THO-01 le compteur **bloque** désormais le démarrage.

## 1. Symptôme

Le témoin a l'impression que le badge `CONTROLE_A_PREVOIR` arrive « parfois après neuf, parfois après onze » parties, au lieu de dix. Il se demande si la session annulée (une équipe absente) a été comptée, et si son écran secondaire qui se déconnecte y est pour quelque chose.

La seule preuve reçue est un relevé à la main, sans identifiant de session ni date du dernier contrôle. Au départ, rien ne permet de dire s'il s'agit d'une erreur de relevé, d'un affichage périmé ou d'un vrai défaut de calcul.

## 2. Impact

- **Qui :** le responsable d'exploitation, sur la fiche salle et le cockpit, pour toutes les salles.
- **Quoi :** le compteur E9 (procédure `sp_bilan_salle`, `Maintenance::compter()`). Depuis EV-THO-01, ce compteur autorise ou refuse le démarrage des sessions : une erreur bloque une salle à tort, ou la laisse ouverte à tort.
- **Données :** aucune perte. Les sessions, réservations et contrôles enregistrés sont justes, seul le calcul était faux.

## 3. Reproduction

Faite sur une base de test, dans une transaction annulée à la fin (`tests/maintenance-bloquante.php`), sur des salles créées pour le test.

**Jeu d'essai demandé par le ticket** (9 terminées, 1 annulée, la 10e, un contrôle, puis une autre salle) :

| Étape | Compteur relevé (`CALL sp_bilan_salle`) | Attendu | Conforme |
|---|---|---|---|
| 9 sessions terminées | 9 | 9 | oui |
| + 1 session annulée | 9 | 9 (annulée ignorée) | oui |
| 10e session terminée | 10, badge | 10, badge | oui |
| Autre salle (Cabinet) | inchangé (4) | compteur propre à la salle | oui |
| Contrôle enregistré | 0 | 0 | oui |

Le parcours normal est donc juste : le défaut ne vient ni des annulations, ni d'un comptage global. J'ai alors cherché ce qui distingue une partie « réelle » d'une partie « planifiée ». `SessionRepository::changerEtat()` remplace l'heure de fin par `LEAST(fin prévue, maintenant)` quand la partie se termine. Une partie finie **en retard** garde donc son heure de fin **prévue**.

**Cas « après onze »** (reproduit, le test échoue avant le correctif) :
1. Session prévue de H−3 h à H−2 h, démarrée (`EN_COURS`), la partie déborde.
2. Le responsable enregistre un contrôle à H−1 h, pendant la partie.
3. La partie se termine à H.
4. Compteur obtenu : **0**. Attendu : **1** (la partie s'est terminée après le contrôle). La partie est oubliée et l'alerte arrive une partie trop tard.

**Cas « après neuf »** (reproduit, le test échoue avant le correctif) :
1. Session prévue dans 2 h, démarrée et terminée tout de suite (rien n'interdit de démarrer en avance). Comme `GREATEST(début + 1 min, …)` s'applique, l'heure de fin enregistrée reste dans le futur.
2. Le responsable enregistre un contrôle juste après.
3. Compteur obtenu : **1**. Attendu : **0** (la partie était finie avant le contrôle). Elle est comptée deux fois, avant et après le contrôle, et l'alerte arrive une partie trop tôt.

## 4. Diagnostic

- **Hypothèse 1, les annulées sont comptées :** écartée. La procédure filtre `etat_session = 'TERMINEE'` (relevé ci-dessus, T10 de la recette).
- **Hypothèse 2, le compteur est global :** écartée. Le filtre porte sur `id_salle`, et le compteur de l'autre salle ne bouge pas.
- **Hypothèse 3, l'affichage est périmé** (page restée ouverte, écran secondaire déconnecté) : possible, mais sans effet sur le calcul. La page est calculée côté serveur à chaque chargement, et le refus de démarrage est revérifié au moment du POST. Un écran qui n'est pas rafraîchi peut montrer un ancien compteur, jamais un compteur faux.
- **Hypothèse 4, la date de référence est mauvaise :** **confirmée**. Le compteur comparait `fin_session` au dernier contrôle. Or `fin_session` est l'heure **prévue**, corrigée seulement quand la partie finit en avance, et dans une limite d'une minute après le début.

## 5. Cause racine

La règle E9 dit « sessions terminées **depuis** le dernier contrôle ». Le code traduisait « terminée depuis » par « heure de fin planifiée postérieure au contrôle ». Les deux ne coïncident que si la partie se termine exactement à l'heure prévue. Dès qu'un contrôle tombe pendant une partie, ou entre la fin prévue et la fin réelle, la partie est rangée du mauvais côté du contrôle : à ±1, ce qui correspond au « parfois neuf, parfois onze » du témoin.

La même hypothèse était écrite à trois endroits : la procédure `sp_bilan_salle`, `SalleRepository::sessionsFinies()` (la liste de la fiche salle) et `Maintenance::compter()`.

## 6. Correction

La date de fin **réelle** existe déjà : le trigger `trg_session_historique` (Q1) enregistre dans `historique_session` l'heure du passage à `TERMINEE`. Le compteur utilise maintenant :

```sql
COALESCE((SELECT MAX(h.change_le) FROM historique_session h
           WHERE h.id_session = s.id_session AND h.nouvel_etat = 'TERMINEE'),
         s.fin_session) > dernier_controle
```

L'heure prévue ne sert plus que de repli pour les sessions sans historique (celles du seed, importées directement dans l'état `TERMINEE`).

- `database/migrations/003_procedures.sql` : `sp_bilan_salle` corrigée (script rejouable, à réappliquer sur une base existante) ;
- `SalleRepository::sessionsFinies()` : renvoie `termine_le` et filtre dessus ;
- `Maintenance::compter()` : compare `termine_le`, sinon `fin_session`.

Aucun changement de schéma. Le seuil, les annulées et le compteur par salle sont inchangés.

## 7. Test de non-régression

- `tests/regles-e9.php` : partie finie en retard après le contrôle → comptée ; finie avant le contrôle alors que la fin prévue est après → non comptée ; sans date réelle → heure prévue.
- `tests/maintenance-bloquante.php` (`composer test-bdd`, vraie base) : les deux scénarios ci-dessus de bout en bout, à travers `SessionService` et la procédure, plus l'accord entre la procédure et le calcul PHP.
- Avant le correctif, les deux tests « en retard » et « en avance » échouaient. Après, tous les tests sont verts, et T07 à T13 sont rejoués en HTTP. Voir [RECETTE.md](../4-recette-tests/RECETTE.md), section « Non-régression après incident ».

## Réponse au testeur

> Merci Karim. Nous avons rejoué votre cas sur une base de test : 9 parties terminées, 1 annulée, puis la 10e. L'annulée n'est pas comptée, et chaque salle a bien son propre compteur. Le problème venait d'ailleurs : quand une partie déborde, ou démarre en avance, et qu'un contrôle est enregistré pendant ce temps, la partie était rangée du mauvais côté du contrôle. L'alerte arrivait alors une partie trop tard ou trop tôt. C'est corrigé : on compte désormais l'heure réelle de fin de partie. Votre écran secondaire n'y était pour rien. Au pire, un écran qui n'est pas rafraîchi montre un ancien compteur, et le démarrage est toujours revérifié par le serveur.

## 8. Commits / issue

- Issue : [AstrowareConception/BTS2-projets-web#14](https://github.com/AstrowareConception/BTS2-projets-web/issues/14) — réponse publiée le 11/12/2026 ([commentaire](https://github.com/AstrowareConception/BTS2-projets-web/issues/14#issuecomment-7614100281))
- Commits : `8eba23f` (correctif et tests, avec l'évolution EV-THO-01), fusionné dans `projet/escapeops` par `e2f4ea6`
