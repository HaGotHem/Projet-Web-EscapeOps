<?php
/**
 * Checklist d'ouverture d'une session (extension E10).
 * @var array  $session  avec 'historique' (checklists, la plus récente d'abord) et 'modifiable'
 * @var ?array $message
 * @var array  $utilisateur
 * @var string $csrf
 */

use App\Domain\ChecklistOuverture;
use App\View\FormatFr;
use App\View\Html;

$titre = 'Checklist d\'ouverture — EscapeOps';
$classeCorps = 'bg-equipe text-encre';
require dirname(__DIR__) . '/partials/tete.php';
require dirname(__DIR__) . '/partials/entete-equipe.php';

$s = $session;
$derniere = $s['historique'][0] ?? null;
?>
<main class="max-w-2xl mx-auto px-4 md:px-12 py-10">
    <p class="text-sm mb-4"><a href="/gm/sessions" class="text-marine">← Mes sessions</a></p>

    <div class="flex flex-wrap items-start justify-between gap-4 mb-8">
        <div>
            <p class="font-mono text-xs tracking-[0.14em] text-texte-pale">CHECKLIST D'OUVERTURE · SESSION N° <?= (int) $s['id_session'] ?></p>
            <h1 class="font-serif text-5xl font-semibold"><?= Html::e($s['nom_salle']) ?></h1>
            <p class="mt-2 text-lg text-texte">
                <?= Html::e(FormatFr::jourLong($s['debut_session'])) ?> ·
                <span class="font-mono"><?= Html::e(FormatFr::horaire($s['debut_session'], $s['fin_session'])) ?></span>
            </p>
        </div>
        <?= Html::badgeEtat($s['etat_session']) ?>
    </div>

    <?php require dirname(__DIR__) . '/partials/message-flash.php'; ?>

    <?php if ($s['modifiable']): ?>
        <form method="post" action="/gm/sessions/<?= (int) $s['id_session'] ?>/checklist" class="flex flex-col gap-5 bg-white border border-gris-trait rounded-md p-6">
            <input type="hidden" name="csrf" value="<?= Html::e($csrf) ?>">
            <fieldset class="flex flex-col gap-3">
                <legend class="font-semibold text-lg mb-2">Avant d'ouvrir la salle, je vérifie :</legend>
                <?php foreach (ChecklistOuverture::POINTS as $champ => $libelle): ?>
                    <label class="flex items-center gap-3 min-h-11 px-3 rounded-md border border-gris-trait cursor-pointer has-[:checked]:border-ok-trait has-[:checked]:bg-ok-fond">
                        <input type="checkbox" name="<?= Html::e($champ) ?>" value="1" class="size-5 accent-marine">
                        <span><?= Html::e($libelle) ?></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>
            <p class="text-sm text-texte-doux">Règle E10 : avec les trois points, la session passe à « Prête ». Avec moins, la checklist est enregistrée et la session reste « Prévue ».</p>
            <button type="submit" class="min-h-12 rounded-md bg-marine hover:bg-marine-fonce text-white font-semibold cursor-pointer">Valider la checklist</button>
        </form>
    <?php else: ?>
        <p class="bg-white border border-gris-trait rounded-md p-6 text-texte-doux">La checklist se remplit tant que la session est « Prévue ».</p>
    <?php endif; ?>

    <section class="mt-8" aria-labelledby="t-hist">
        <h2 id="t-hist" class="font-semibold text-lg mb-3">Checklists enregistrées</h2>
        <?php if ($s['historique'] === []): ?>
            <p class="text-texte-doux">Aucune checklist pour cette session.</p>
        <?php else: ?>
            <?php require dirname(__DIR__) . '/partials/checklists.php'; ?>
        <?php endif; ?>
    </section>
</main>
<?php require dirname(__DIR__) . '/partials/fin.php'; ?>
