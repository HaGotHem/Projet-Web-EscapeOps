<?php
/**
 * Cockpit du responsable (tâche S6, maquette 05 Cockpit) : la journée en un coup d'œil.
 * Les chiffres par salle viennent de la vue SQL v_tableau_bord, le compteur E9 de sp_bilan_salle.
 * @var list<array> $salles         ligne de v_tableau_bord + compteur, seuil, controle_a_prevoir
 * @var array       $totaux         sommes pour les tuiles
 * @var list<array> $sessionsDuJour sessions d'aujourd'hui (v_planning)
 * @var string      $aujourdhui     AAAA-MM-JJ
 * @var ?array      $message
 * @var array       $utilisateur
 * @var string      $csrf
 */

use App\View\FormatFr;
use App\View\Html;

$titre = 'Cockpit — EscapeOps';
$classeCorps = 'bg-equipe text-encre';
require dirname(__DIR__) . '/partials/tete.php';
require dirname(__DIR__) . '/partials/entete-equipe.php';

$tuiles = [
    [
        'titre' => 'Sessions aujourd\'hui',
        'valeur' => $totaux['sessions_jour'],
        'detail' => $totaux['sessions_annulees_jour'] . ' annulée(s) en plus',
        'alerte' => false,
    ],
    [
        'titre' => 'Sans game master',
        'valeur' => $totaux['sessions_sans_gm_jour'],
        'detail' => $totaux['sessions_sans_gm_jour'] > 0 ? 'ne peuvent pas démarrer (E5)' : 'toutes les sessions sont animées',
        'alerte' => $totaux['sessions_sans_gm_jour'] > 0,
    ],
    [
        'titre' => 'Incidents ouverts',
        'valeur' => $totaux['incidents_ouverts'],
        'detail' => $totaux['incidents_bloquants'] . ' bloquant(s) · ' . $totaux['incidents_critiques'] . ' équipement(s) critique(s)',
        'alerte' => $totaux['incidents_bloquants'] > 0 || $totaux['incidents_critiques'] > 0,
    ],
    [
        'titre' => 'Contrôles à prévoir',
        'valeur' => $totaux['controles_a_prevoir'],
        'detail' => $totaux['controles_a_prevoir'] > 0 ? 'démarrage bloqué dans ces salles (E9)' : 'aucune salle à 10/10',
        'alerte' => $totaux['controles_a_prevoir'] > 0,
    ],
];
?>
<main class="max-w-7xl mx-auto px-4 md:px-12 py-10">
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <p class="font-mono text-xs tracking-[0.14em] text-texte-pale"><?= Html::e(mb_strtoupper(FormatFr::jourLong($aujourdhui))) ?></p>
            <h1 class="font-serif text-5xl font-semibold">Cockpit</h1>
        </div>
        <a href="/responsable/sessions/nouvelle" class="inline-flex items-center min-h-11 px-5 rounded-md bg-marine hover:bg-marine-fonce text-white font-semibold no-underline">+ Nouvelle session</a>
    </div>

    <?php require dirname(__DIR__) . '/partials/message-flash.php'; ?>

    <!-- Tuiles de la journée -->
    <ul class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-10">
        <?php foreach ($tuiles as $t): ?>
            <li class="bg-white border <?= $t['alerte'] ? 'border-ko-trait' : 'border-gris-trait' ?> rounded-md p-5">
                <p class="text-sm text-texte-doux"><?= Html::e($t['titre']) ?></p>
                <p class="font-mono text-4xl mt-1 <?= $t['alerte'] ? 'text-ko' : 'text-marine' ?>"><?= (int) $t['valeur'] ?></p>
                <p class="text-sm text-texte mt-1"><?= Html::e($t['detail']) ?></p>
            </li>
        <?php endforeach; ?>
    </ul>

    <!-- Salles : disponibilité et maintenance (v_tableau_bord) -->
    <section class="mb-10" aria-labelledby="t-salles">
        <h2 id="t-salles" class="font-semibold text-lg mb-3">Salles · disponibilité et maintenance</h2>
        <div class="overflow-x-auto bg-white border border-gris-trait rounded-md">
            <table class="w-full text-sm">
                <thead class="bg-gris-fond text-left text-texte-doux">
                    <tr>
                        <th scope="col" class="px-4 py-2.5 font-medium">Salle</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">Sessions du jour</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">Sans game master</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">Prochaine session</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">Incidents ouverts</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">Depuis le dernier contrôle</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($salles as $s): ?>
                        <tr class="border-t border-gris-trait align-top">
                            <td class="px-4 py-3 font-semibold">
                                <a href="/responsable/salles/<?= (int) $s['id_salle'] ?>" class="text-encre"><?= Html::e($s['nom_salle']) ?></a>
                            </td>
                            <td class="px-4 py-3 font-mono">
                                <?= (int) $s['sessions_jour'] ?>
                                <?php if ((int) $s['sessions_annulees_jour'] > 0): ?>
                                    <span class="text-texte-doux">(+<?= (int) $s['sessions_annulees_jour'] ?> annulée)</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 font-mono <?= (int) $s['sessions_sans_gm_jour'] > 0 ? 'text-ko font-semibold' : '' ?>"><?= (int) $s['sessions_sans_gm_jour'] ?></td>
                            <td class="px-4 py-3">
                                <?= $s['prochaine_session'] !== null
                                    ? Html::e(FormatFr::jourCourt($s['prochaine_session']) . ' · ' . FormatFr::heure($s['prochaine_session']))
                                    : '<span class="text-texte-doux">aucune</span>' ?>
                            </td>
                            <td class="px-4 py-3">
                                <span class="font-mono"><?= (int) $s['incidents_ouverts'] ?></span>
                                <?php if ((int) $s['incidents_bloquants'] > 0): ?>
                                    <span class="ml-1 text-xs font-semibold text-ko">· <?= (int) $s['incidents_bloquants'] ?> bloquant</span>
                                <?php endif; ?>
                                <?php if ((int) $s['incidents_critiques'] > 0): ?>
                                    <span class="ml-1 text-xs font-semibold text-ko">· <?= (int) $s['incidents_critiques'] ?> critique</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3">
                                <span class="font-mono <?= $s['controle_a_prevoir'] ? 'text-[#5B2E9A] font-semibold' : '' ?>"><?= (int) $s['compteur'] ?>/<?= (int) $s['seuil'] ?></span>
                                <?php if ($s['controle_a_prevoir']): ?>
                                    <span class="ml-2"><?= Html::badgeControle() ?></span>
                                    <p class="text-xs text-[#5B2E9A] mt-1">Démarrage bloqué : <a href="/responsable/salles/<?= (int) $s['id_salle'] ?>" class="text-[#5B2E9A]">enregistrer un contrôle</a></p>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Sessions du jour (v_planning) -->
    <section aria-labelledby="t-sessions">
        <h2 id="t-sessions" class="font-semibold text-lg mb-3">Sessions du jour</h2>
        <?php if ($sessionsDuJour === []): ?>
            <p class="text-texte-doux">Aucune session aujourd'hui.</p>
        <?php else: ?>
            <div class="overflow-x-auto bg-white border border-gris-trait rounded-md">
                <table class="w-full text-sm">
                    <thead class="bg-gris-fond text-left text-texte-doux">
                        <tr>
                            <th scope="col" class="px-4 py-2.5 font-medium">Horaire</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Salle</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Groupe</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Game master</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">État</th>
                            <th scope="col" class="px-4 py-2.5"><span class="sr-only">Détail</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sessionsDuJour as $s): ?>
                            <tr class="border-t border-gris-trait">
                                <td class="px-4 py-3 font-mono whitespace-nowrap"><?= Html::e(FormatFr::horaire($s['debut_session'], $s['fin_session'])) ?></td>
                                <td class="px-4 py-3"><?= Html::e($s['nom_salle']) ?></td>
                                <td class="px-4 py-3"><?= $s['nom_groupe'] !== null ? Html::e($s['nom_groupe'] . ' · ' . $s['nb_joueurs'] . ' j.') : '<span class="text-texte-doux">libre</span>' ?></td>
                                <td class="px-4 py-3">
                                    <?php if ($s['gm_prenom'] !== null): ?>
                                        <?= Html::e($s['gm_prenom'] . ' ' . $s['gm_nom']) ?>
                                    <?php elseif (in_array($s['etat_session'], ['PREVUE', 'PRETE'], true)): ?>
                                        <span class="text-ko font-semibold">À affecter</span>
                                    <?php else: ?>
                                        <span class="text-texte-doux">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3"><?= Html::badgeEtat($s['etat_session']) ?></td>
                                <td class="px-4 py-3 text-right"><a href="/responsable/sessions/<?= (int) $s['id_session'] ?>" class="text-marine">Ouvrir<span class="sr-only"> la session <?= (int) $s['id_session'] ?></span> →</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php require dirname(__DIR__) . '/partials/fin.php'; ?>
