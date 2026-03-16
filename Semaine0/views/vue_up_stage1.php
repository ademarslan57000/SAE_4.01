<link rel="stylesheet" type="text/css" href="public/css/s_up_stage1.css">
<link rel="stylesheet" type="text/css" href="public/css/s_cal.css">

<center><h1>Étape 1 : Informations devoir</h1></center>

<table class="ds_box" cellpadding="0" cellspacing="0" id="ds_conclass" style="display: none;">
    <tr><td id="ds_calclass"></td></tr>
</table>
<label for="d">Date</label>
<input onclick="ds_sh(this);" name="d" id="date_dev" value="<?= htmlspecialchars($dateDevoir) ?>" readonly="readonly" style="cursor: text" />
<span class="tooltip" style="display:none"> Aucune date sélectionnée.</span><br>

<br />
<label for="h_deb">Début du devoir</label>
<select name="h_deb" id="h_deb" class="correct">
    <option value="A">Heure</option>
    <?php for($i=8; $i<=18; $i++): ?>
        <option value="<?= $i ?>" <?= PlacementController::estSelec((string)$i, $hDev) ?>><?= $i ?></option>
    <?php endfor; ?>
</select>

<select name="m_deb" id="m_deb" class="correct">
    <option value="A">Minute</option>
    <option value="00" <?= PlacementController::estSelec('00', $mDev) ?>>00</option>
    <option value="15" <?= PlacementController::estSelec('15', $mDev) ?>>15</option>
    <option value="30" <?= PlacementController::estSelec('30', $mDev) ?>>30</option>
    <option value="45" <?= PlacementController::estSelec('45', $mDev) ?>>45</option>
</select>
<span class="tooltip" style="display:none"> Heure de début incorrecte.</span>

&nbsp;&nbsp;<label for="h_duree" style="display:inline;">Durée </label>
<select name="h_duree" id="h_duree" class="correct">
    <option value="A">Heure</option>
    <?php for($i=0; $i<=6; $i++): ?>
        <option value="<?= $i ?>" <?= PlacementController::estSelec((string)$i, $hDur) ?>><?= $i ?></option>
    <?php endfor; ?>
</select>

<select name="m_duree" id="m_duree" class="correct">
    <option value="A">Minute</option>
    <option value="00" <?= PlacementController::estSelec('00', $mDur) ?>>00</option>
    <option value="15" <?= PlacementController::estSelec('15', $mDur) ?>>15</option>
    <option value="30" <?= PlacementController::estSelec('30', $mDur) ?>>30</option>
    <option value="45" <?= PlacementController::estSelec('45', $mDur) ?>>45</option>
</select>
<span class="tooltip" style="display:none"> Durée incorrecte.</span><br>

<br />
<label for="promo">Promotion </label>
<select name="promo" id="promo" class="correct" onchange="grDynamique()">
    <option value="A">Promotion</option>
    <?php foreach ($promotions as $promo): ?>
        <option value="<?= $promo['id_promo'] ?>"><?= htmlspecialchars($promo['nom_dpt'] . ' ' . $promo['nom_promo']) ?></option>
    <?php endforeach; ?>
</select>

<select name="groupe" id="groupe" class="correct" style="display: none"></select>

<select name="matiere" id="matiere" class="correct" style="display: none" onchange="affBtn()"></select>

<select name="salle" id="salle" style="display: none" class="correct" onchange="affBtn()">
    <option value="A">Salle</option>
    <?php foreach ($salles as $salle): ?>
        <option value="<?= $salle['id_salle'] ?>"><?= htmlspecialchars($salle['nom_salle']) ?></option>
    <?php endforeach; ?>
</select>

<button type="button" id="btnAddCombi" style="display:none" onclick="recupCombi()">+</button>
<br><br>

<div id="tabRecap"></div>
<br>

<div id="blocBar" class="blocBar" style="display: none"><img id="progressBar" src="public/images/ajLoader.gif"></div>

<script src="public/javascript/up_stage1.js"></script>
<script src="public/javascript/js_calendrier.js"></script>
<script src="public/javascript/jquery-1.7.1.js"></script>