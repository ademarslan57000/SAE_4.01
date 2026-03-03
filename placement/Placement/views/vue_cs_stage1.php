<link rel="stylesheet" type="text/css" href="public/css/s_stage1.css">

<center>
    <h1>Étape 1 : Informations salle</h1>
</center>

<label for="nomSalle">Nom </label>
<input id="nomSalle" class="correct" type="text" value="<?= htmlspecialchars($nomSalle ?? '') ?>">
<span class="tooltip" style="display:none"> Un nom ne peut pas faire moins de 2 caractères.</span>
<br>

<label for="batSalle">Bâtiment</label>
<select id="batSalle" class="correct">
    <option value="A">Bâtiment </option>
    <?php if (!empty($listeBatiments)): ?>
        <?php foreach ($listeBatiments as $bat) : ?>
            <option value="<?= htmlspecialchars($bat['id_bat']) ?>" <?= ($bat['id_bat'] == ($batSalle ?? '')) ? 'selected' : '' ?>>
                <?= htmlspecialchars($bat['nom_bat']) ?>
            </option>
        <?php endforeach; ?>
    <?php endif; ?>
</select>
<span class="tooltip" style="display:none"> Aucun bâtiment n'est sélectionné.</span>

<select id="dptSalle" class="correct" style="display:none">
    <option value="A">Département </option>
    <?php if (!empty($listeDepartements)): ?>
        <?php foreach ($listeDepartements as $dpt) : ?>
            <option value="<?= htmlspecialchars($dpt['id_dpt']) ?>" <?= ($dpt['id_dpt'] == ($dptSalle ?? '')) ? 'selected' : '' ?>>
                <?= htmlspecialchars($dpt['nom_dpt']) ?>
            </option>
        <?php endforeach; ?>
    <?php endif; ?>
</select>
<span class="tooltip" style="display:none"> Aucun département n'est sélectionné.</span>
<br>

<label for="etageSalle">Étage</label>
<select id="etageSalle" class="correct">
    <option value="A">Étage</option>
    <option <?= (($etageSalle ?? '') == '0') ? 'selected' : '' ?> value="0">RDC</option>
    <option <?= (($etageSalle ?? '') == '1') ? 'selected' : '' ?> value="1">1er</option>
    <option <?= (($etageSalle ?? '') == '2') ? 'selected' : '' ?> value="2">2ème</option>
    <option <?= (($etageSalle ?? '') == '3') ? 'selected' : '' ?> value="3">3ème</option>
    <option <?= (($etageSalle ?? '') == '4') ? 'selected' : '' ?> value="4">4ème</option>
</select>
<span class="tooltip" style="display:none"> Aucun étage n'est selectionné.</span>
<br>

<label for="nbRang">Nombre de rangs </label>
<input id="nbRang" class="correct" type="text" value="<?= htmlspecialchars($nbRang ?? '') ?>">
<span class="tooltip" style="display:none"> Le nombre de rang doit être compris entre 1 et 29.</span>
<br>

<label for="nbCol">Nombre de colonnes </label>
<input id="nbCol" class="correct" type="text" value="<?= htmlspecialchars($nbCol ?? '') ?>">
<span class="tooltip" style="display:none"> Le nombre de colonne doit être compris entre 1 et 29.</span>


<script src="public/javascript/crea_salle_s1.js"></script>