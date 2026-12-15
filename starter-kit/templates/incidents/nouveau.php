<?php
/**
 * Déclarer un incident (S6, maquette 10 Incident) : game master ou responsable.
 * @var list<array> $salles    chacune avec ses équipements affectés
 * @var list<array> $incidents les 5 derniers incidents (ouverts d'abord)
 * @var string[]    $gravites  MINEUR, BLOQUANT
 * @var array       $valeurs   saisie à réafficher
 * @var array       $erreurs   champ => message
 * @var ?array      $message
 * @var array       $utilisateur
 * @var string      $csrf
 */

use App\View\FormatFr;
use App\View\Html;

$titre = 'Déclarer un incident — EscapeOps';
$classeCorps = 'bg-equipe text-encre';
require dirname(__DIR__) . '/partials/tete.php';
require dirname(__DIR__) . '/partials/entete-equipe.php';

$v = static fn (string $cle): string => is_string($valeurs[$cle] ?? null) ? $valeurs[$cle] : '';
$bordure = static fn (string $cle): string => isset($erreurs[$cle]) ? 'border-ko-vif' : 'border-gris-trait';
$aria = static fn (string $cle): string => isset($erreurs[$cle]) ? 'aria-invalid="true" aria-describedby="err-' . $cle . '"' : '';
$libelleGravite = ['MINEUR' => 'Mineur — la partie peut continuer', 'BLOQUANT' => 'Bloquant — la partie ne peut pas continuer'];
?>
<main class="max-w-5xl mx-auto px-4 md:px-12 py-10">
    <p class="font-mono text-xs tracking-[0.14em] text-texte-pale">INCIDENT</p>
    <h1 class="font-serif text-5xl font-semibold mb-2">Déclarer un incident</h1>
    <p class="text-texte mb-8">Un équipement ne marche pas, une énigme est cassée ? Signalez-le : le responsable le voit tout de suite dans son cockpit.</p>

    <?php require dirname(__DIR__) . '/partials/message-flash.php'; ?>
    <?php if (isset($erreurs['csrf'])): ?>
        <div role="alert" class="mb-6 px-4 py-3 rounded-md border border-ko-trait bg-ko-fond text-ko"><?= Html::e($erreurs['csrf']) ?></div>
    <?php elseif ($erreurs !== []): ?>
        <div role="alert" class="mb-6 px-4 py-3 rounded-md border border-ko-trait bg-ko-fond text-ko">L'incident n'est pas enregistré : corrigez les champs signalés.</div>
    <?php endif; ?>

    <div class="grid md:grid-cols-[3fr_2fr] gap-6 items-start">
        <form method="post" action="/incidents" class="bg-white border border-gris-trait rounded-md p-6 flex flex-col gap-5" novalidate>
            <input type="hidden" name="csrf" value="<?= Html::e($csrf) ?>">

            <div class="flex flex-col gap-1.5">
                <label for="id_salle" class="font-medium">Salle</label>
                <select id="id_salle" name="id_salle" required <?= $aria('id_salle') ?>
                        class="min-h-12 px-3 rounded-md border <?= $bordure('id_salle') ?> bg-white">
                    <option value="">— Choisir —</option>
                    <?php foreach ($salles as $salle): ?>
                        <option value="<?= (int) $salle['id_salle'] ?>" <?= $v('id_salle') === (string) $salle['id_salle'] ? 'selected' : '' ?>><?= Html::e($salle['nom_salle']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($erreurs['id_salle'])): ?><p id="err-id_salle" class="text-sm text-ko"><?= Html::e($erreurs['id_salle']) ?></p><?php endif; ?>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="id_equipement" class="font-medium">Équipement concerné <span class="font-normal text-texte-doux">(facultatif)</span></label>
                <select id="id_equipement" name="id_equipement" <?= $aria('id_equipement') ?>
                        class="min-h-12 px-3 rounded-md border <?= $bordure('id_equipement') ?> bg-white">
                    <option value="">Aucun en particulier</option>
                    <?php foreach ($salles as $salle): ?>
                        <?php if ($salle['equipements'] === []) { continue; } ?>
                        <optgroup label="<?= Html::e($salle['nom_salle']) ?>">
                            <?php foreach ($salle['equipements'] as $e): ?>
                                <option value="<?= (int) $e['id_equipement'] ?>" <?= $v('id_equipement') === (string) $e['id_equipement'] ? 'selected' : '' ?>>
                                    <?= Html::e($e['nom_equipement']) ?><?= (int) $e['critique'] === 1 ? ' · critique' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($erreurs['id_equipement'])): ?><p id="err-id_equipement" class="text-sm text-ko"><?= Html::e($erreurs['id_equipement']) ?></p><?php endif; ?>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="titre" class="font-medium">Titre</label>
                <input id="titre" name="titre" type="text" required maxlength="150" value="<?= Html::e($v('titre')) ?>" <?= $aria('titre') ?>
                       placeholder="Ex. : la serrure magnétique ne s'ouvre plus"
                       class="min-h-12 px-3 rounded-md border <?= $bordure('titre') ?> bg-white">
                <?php if (isset($erreurs['titre'])): ?><p id="err-titre" class="text-sm text-ko"><?= Html::e($erreurs['titre']) ?></p><?php endif; ?>
            </div>

            <fieldset class="flex flex-col gap-2" <?= $aria('gravite') ?>>
                <legend class="font-medium mb-1">Gravité</legend>
                <?php foreach ($gravites as $g): ?>
                    <label class="flex items-center gap-3 min-h-11 px-3 rounded-md border <?= $bordure('gravite') ?> cursor-pointer has-[:checked]:border-marine has-[:checked]:bg-gris-fond">
                        <input type="radio" name="gravite" value="<?= Html::e($g) ?>" <?= $v('gravite') === $g ? 'checked' : '' ?> required>
                        <?= Html::e($libelleGravite[$g] ?? $g) ?>
                    </label>
                <?php endforeach; ?>
                <?php if (isset($erreurs['gravite'])): ?><p id="err-gravite" class="text-sm text-ko"><?= Html::e($erreurs['gravite']) ?></p><?php endif; ?>
            </fieldset>

            <div class="flex flex-col gap-1.5">
                <label for="description" class="font-medium">Description <span class="font-normal text-texte-doux">(facultatif)</span></label>
                <textarea id="description" name="description" rows="4" maxlength="2000" <?= $aria('description') ?>
                          placeholder="Ce que vous avez constaté, ce que vous avez déjà essayé."
                          class="px-3 py-2 rounded-md border <?= $bordure('description') ?> bg-white"><?= Html::e($v('description')) ?></textarea>
                <?php if (isset($erreurs['description'])): ?><p id="err-description" class="text-sm text-ko"><?= Html::e($erreurs['description']) ?></p><?php endif; ?>
            </div>

            <button type="submit" class="self-start min-h-11 px-6 rounded-md bg-marine hover:bg-marine-fonce text-white font-semibold cursor-pointer">Déclarer l'incident</button>
        </form>

        <section class="bg-white border border-gris-trait rounded-md p-6" aria-labelledby="t-derniers">
            <h2 id="t-derniers" class="font-semibold text-lg mb-3">Derniers incidents</h2>
            <?php if ($incidents === []): ?>
                <p class="text-sm text-texte-doux">Aucun incident déclaré.</p>
            <?php else: ?>
                <ul class="flex flex-col gap-3 text-sm">
                    <?php foreach ($incidents as $i): ?>
                        <li class="border-t border-gris-trait pt-3 first:border-0 first:pt-0">
                            <p class="font-semibold"><?= Html::e($i['titre_incident']) ?></p>
                            <p class="text-texte-doux">
                                <?= Html::e($i['nom_salle']) ?><?= $i['nom_equipement'] !== null ? ' · ' . Html::e($i['nom_equipement']) : '' ?>
                                · <?= Html::e(FormatFr::jourCourt($i['declare_le']) . ' ' . FormatFr::heure($i['declare_le'])) ?>
                            </p>
                            <p class="mt-1 font-mono text-xs <?= $i['statut_incident'] === 'OUVERT' ? 'text-ko' : 'text-texte-doux' ?>">
                                <?= Html::e($i['statut_incident']) ?> · <?= Html::e($i['gravite_incident']) ?>
                            </p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php require dirname(__DIR__) . '/partials/fin.php'; ?>
