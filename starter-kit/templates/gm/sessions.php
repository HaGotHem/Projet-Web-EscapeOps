<?php
/**
 * « Mes sessions » du game master connecté, et les sessions à préparer (checklist E10).
 * @var array  $sessions   sessions affectées au game master
 * @var array  $aPreparer  sessions « Prévues » qu'il peut préparer (non affectées ou à lui)
 * @var int    $jours
 * @var ?array $message
 * @var array  $utilisateur
 * @var string $csrf
 */

use App\View\FormatFr;
use App\View\Html;

$titre = 'Mes sessions — EscapeOps';
$classeCorps = 'bg-equipe text-encre';
require dirname(__DIR__) . '/partials/tete.php';
require dirname(__DIR__) . '/partials/entete-equipe.php';

/** Lien vers la checklist d'une session « Prévue » (E10). */
$lienChecklist = static function (array $s): string {
    if ($s['etat_session'] !== 'PREVUE') {
        return '';
    }
    $points = $s['checklist_points'] === null ? '' : ' · ' . (int) $s['checklist_points'] . '/3';

    return '<a href="/gm/sessions/' . (int) $s['id_session'] . '/checklist" class="inline-flex items-center min-h-10 px-4 rounded-md border border-marine text-marine font-semibold no-underline hover:bg-marine hover:text-white">Checklist d\'ouverture' . Html::e($points) . '</a>';
};
?>
<main class="max-w-4xl mx-auto px-4 md:px-12 py-10">
    <p class="font-mono text-xs tracking-[0.14em] text-texte-pale"><?= (int) $jours ?> PROCHAINS JOURS</p>
    <h1 class="font-serif text-5xl font-semibold mb-8">Bonjour <?= Html::e($utilisateur['prenom']) ?></h1>

    <?php require dirname(__DIR__) . '/partials/message-flash.php'; ?>

    <h2 class="font-semibold text-lg mb-3">Mes sessions</h2>
    <?php if ($sessions === []): ?>
        <p class="text-texte-doux">Aucune session ne vous est affectée pour le moment.</p>
    <?php else: ?>
        <ul class="flex flex-col gap-3">
            <?php foreach ($sessions as $s): ?>
                <li class="bg-white border border-gris-trait rounded-md p-5 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="font-semibold"><?= Html::e($s['nom_salle']) ?></p>
                        <p class="text-sm text-texte">
                            <?= Html::e(FormatFr::jourCourt($s['debut_session'])) ?> ·
                            <span class="font-mono"><?= Html::e(FormatFr::horaire($s['debut_session'], $s['fin_session'])) ?></span>
                            <?php if ($s['nom_groupe'] !== null): ?>
                                · <?= Html::e($s['nom_groupe']) ?> (<?= (int) $s['nb_joueurs'] ?> joueurs)
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <?= $lienChecklist($s) ?>
                        <?= Html::badgeEtat($s['etat_session']) ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php $sansGm = array_values(array_filter($aPreparer, fn (array $s): bool => $s['id_game_master'] === null)); ?>
    <h2 class="font-semibold text-lg mt-10 mb-1">Sessions sans game master à préparer</h2>
    <p class="text-sm text-texte-doux mb-3">Règle E10 : une session passe à « Prête » quand un game master a validé les trois points de la checklist, même s'il n'est pas encore affecté.</p>
    <?php if ($sansGm === []): ?>
        <p class="text-texte-doux">Aucune session prévue sans game master.</p>
    <?php else: ?>
        <ul class="flex flex-col gap-3">
            <?php foreach ($sansGm as $s): ?>
                <li class="bg-white border border-gris-trait rounded-md p-5 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="font-semibold"><?= Html::e($s['nom_salle']) ?></p>
                        <p class="text-sm text-texte">
                            <?= Html::e(FormatFr::jourCourt($s['debut_session'])) ?> ·
                            <span class="font-mono"><?= Html::e(FormatFr::horaire($s['debut_session'], $s['fin_session'])) ?></span>
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <?= $lienChecklist($s) ?>
                        <?= Html::badgeEtat($s['etat_session']) ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</main>
<?php require dirname(__DIR__) . '/partials/fin.php'; ?>
