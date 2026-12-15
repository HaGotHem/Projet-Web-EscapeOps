<?php
/**
 * Liste des checklists d'ouverture d'une session (E10), la plus récente d'abord.
 * Variable attendue : $s['historique'] ou $checklists.
 */

use App\Domain\ChecklistOuverture;
use App\View\FormatFr;
use App\View\Html;

$liste = $checklists ?? $s['historique'] ?? [];
?>
<ul class="flex flex-col gap-2 text-sm">
    <?php foreach ($liste as $c):
        $points = ChecklistOuverture::points($c); ?>
        <li class="border-t border-gris-trait pt-2">
            <p class="flex flex-wrap items-center justify-between gap-2">
                <span><?= Html::e($c['gm_prenom'] . ' ' . $c['gm_nom']) ?> · <?= Html::e(FormatFr::jourCourt($c['validee_le']) . ' à ' . FormatFr::heure($c['validee_le'])) ?></span>
                <span class="font-mono font-semibold <?= $points === 3 ? 'text-ok' : 'text-ko' ?>"><?= $points ?>/3</span>
            </p>
            <p class="text-texte-doux">
                <?php foreach (ChecklistOuverture::POINTS as $champ => $libelle): ?>
                    <span class="mr-3"><?= (int) $c[$champ] === 1 ? '✓' : '✗' ?> <?= Html::e($libelle) ?></span>
                <?php endforeach; ?>
            </p>
        </li>
    <?php endforeach; ?>
</ul>
