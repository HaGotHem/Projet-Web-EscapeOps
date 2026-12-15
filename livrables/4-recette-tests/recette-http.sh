#!/usr/bin/env bash
# =====================================================================
# EscapeOps — recette HTTP des règles E5, E7, E9 et de l'évolution EV-THO-01
# (T01 à T13 de RECETTE.md) + contrôles de sécurité (V2).
#
# Préalable : base reconstruite avec 001 à 004 puis le seed JUSTE AVANT
# (les dates du seed sont relatives à l'import), et le site lancé :
#     cd starter-kit && composer serve
# Lancement (Git Bash) :   bash livrables/4-recette-tests/recette-http.sh
# Chaque ligne affiche OK ou KO ; le code de sortie vaut le nombre de KO.
# =====================================================================

B=${B:-http://127.0.0.1:8080}
MDP=demo-escapeops-2026
DIR=$(mktemp -d)
KO=0

# code HTTP d'une requête ; la page reçue est gardée dans $DIR/r.html
code() { curl -sS -o "$DIR/r.html" -w '%{http_code}' "$@"; }
# jeton CSRF de la dernière page reçue
jeton() { grep -o 'name="csrf" value="[a-f0-9]*"' "$DIR/r.html" | head -1 | sed 's/.*value="//;s/"//'; }
# page suivie d'une redirection (message flash compris)
page() { curl -sS -L -o "$DIR/r.html" -c "$DIR/$1.jar" -b "$DIR/$1.jar" "$2"; }
resultat() { if [ "$2" = 0 ]; then echo "OK  $1"; else echo "KO  $1"; KO=$((KO + 1)); fi; }
contient() { grep -q -- "$1" "$DIR/r.html"; }

connecter() { # $1 = jar, $2 = e-mail
    code -c "$DIR/$1.jar" -b "$DIR/$1.jar" "$B/connexion" > /dev/null; local t; t=$(jeton)
    code -c "$DIR/$1.jar" -b "$DIR/$1.jar" --data-urlencode "csrf=$t" -d "email=$2&mot_de_passe=$MDP" "$B/connexion" > /dev/null
}
poster() { # $1 = jar, $2 = page qui porte le jeton, $3 = URL, $4 = données
    page "$1" "$2"; local t; t=$(jeton)
    curl -sS -o /dev/null -c "$DIR/$1.jar" -b "$DIR/$1.jar" --data-urlencode "csrf=$t" -d "$4" "$B$3"
}

connecter resp camille.roux@archives-obscures.example
connecter gm lea.martin@archives-obscures.example
S=$B/responsable/sessions

# --- E5 --------------------------------------------------------------
poster resp "$S/26" /responsable/sessions/26/game-master 'id_game_master=3'   # Léa anime déjà la 25 (18 h–19 h)
page resp "$S/26"; contient 'Affectation refusée (règle E5)'; resultat 'T01 E5 conflit : Léa refusée sur la 26 (même créneau)' $?
poster resp "$S/27" /responsable/sessions/27/game-master 'id_game_master=3'   # 19 h–20 h : jointif
page resp "$S/27"; contient 'Game master affecté : Léa Martin'; resultat 'T02 E5 jointif : Léa acceptée sur la 27 (19 h–20 h)' $?
poster resp "$S/26" /responsable/sessions/26/etat 'etat=EN_COURS'
page resp "$S/26"; contient 'aucun game master'; resultat 'T03 E5 démarrage : la 26 sans game master ne démarre pas' $?

# --- E7 --------------------------------------------------------------
poster resp "$S/34/annulation" /responsable/sessions/34/annulation ''
page resp "$S/34"; contient 'Sans frais'; resultat 'T04 E7 sans frais : AO-ARCHIMED (session dans 2 jours)' $?
echo "--  T05 E7 24 h pile : non rejouable en HTTP (la seconde passe) ; couvert par tests/regles-e7.php"
poster resp "$S/28/annulation" /responsable/sessions/28/annulation ''
page resp "$S/28"; contient 'Tardive'; resultat 'T06 E7 tardive : AO-INSOMNIA (session dans 1 à 2 h)' $?

# --- E9 et évolution EV-THO-01 ----------------------------------------
page resp "$B/responsable/salles/3"
contient ' 9<span class="text-2xl' && ! contient 'Contrôle à prévoir</span>'; resultat 'T07/T10 E9 : Laboratoire 9/10 (1 annulée ignorée), pas de badge' $?
poster resp "$S/24" /responsable/sessions/24/etat 'etat=TERMINEE'
page resp "$B/responsable/salles/3"; contient 'Contrôle à prévoir</span>' && contient ' 10<span class="text-2xl'; resultat 'T08 E9 : 10e session terminée, badge CONTROLE_A_PREVOIR' $?
poster resp "$S/37" /responsable/sessions/37/etat 'etat=PRETE'
poster resp "$S/37" /responsable/sessions/37/etat 'etat=EN_COURS'
page resp "$S/37"; contient 'Démarrage impossible (règle E9)' && contient '>Prête<'; resultat 'T12 EV-THO-01 : démarrage refusé à 10/10, la session reste prête' $?
poster resp "$B/responsable/salles/3" /responsable/salles/3/controles 'commentaire=Recette T09'
page resp "$B/responsable/salles/3"; contient ' 0<span class="text-2xl' && ! contient 'Contrôle à prévoir</span>'; resultat 'T09 E9 : contrôle enregistré, compteur 0, badge retiré' $?
poster resp "$S/37" /responsable/sessions/37/etat 'etat=EN_COURS'
page resp "$S/37"; contient '>En cours<'; resultat 'T13 EV-THO-01 : après le contrôle, la session démarre' $?

# --- Droits et sécurité (V2) ------------------------------------------
test "$(code -c "$DIR/gm.jar" -b "$DIR/gm.jar" "$B/responsable/cockpit")" = 403; resultat 'T11 droits : un game master sur une page responsable reçoit 403' $?
test "$(code -c "$DIR/gm.jar" -b "$DIR/gm.jar" -d 'etat=EN_COURS' "$S/27/etat")" = 403; resultat 'T11 droits : un game master ne change pas l'"'"'état d'"'"'une session (403)' $?
test "$(code "$B/responsable/cockpit")" = 303; resultat 'Sécurité : page responsable sans connexion, renvoi vers /connexion (303)' $?
test "$(code -d "email=camille.roux@archives-obscures.example&mot_de_passe=$MDP" "$B/connexion")" = 403; resultat 'Sécurité : connexion sans jeton CSRF refusée (403)' $?
test "$(code -c "$DIR/gm.jar" -b "$DIR/gm.jar" -d 'id_salle=1&titre=Sans jeton&gravite=MINEUR' "$B/incidents")" = 403; resultat 'Sécurité : formulaire d'"'"'incident sans jeton CSRF refusé (403)' $?
test "$(code -u camille.roux@archives-obscures.example:faux "$B/api/incidents")" = 401; resultat 'Sécurité : API avec un mauvais mot de passe (401)' $?
test "$(code "$B/api/incidents")" = 401; resultat 'Sécurité : API interne sans authentification (401)' $?

rm -rf "$DIR"
echo "Recette terminée : $KO KO."
exit "$KO"
