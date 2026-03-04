<link rel="stylesheet" type="text/css" href="public/css/s_gest_salle.css">

<div class="titrecontenu">Salle</div>

<div class="contenu">
    <iframe id="myFrame" name="stage1" src="ms_stage1.php" scrolling="no" onload="affBtn()" style="border:none; width: 100%; height: 500px;"></iframe>

    <iframe id="myFrame" name="stage1" src="index.php?p=ms_stage1" scrolling="no" onload="affBtn()" style="border:none; height: 500px;"></iframe>
    <button type="button" id="btnBef" style="display:none; float:left; margin-left:20px;">Précédent</button>
    <button type="button" id="btnModif" style="display:none; float: right; margin-right: 20px;">Modifier</button>
    <button type="button" id="btnNext" style="display:none; float: right; margin-right: 20px;">Suivant</button>
    <button type="button" id="btnSave" style="display:none; float: right; margin-right: 20px;">Enregistrer</button>
    <br>
</div>

<div id="fondOpaque" style="display:none"></div>

<script src="public/javascript/crea_salle.js"></script>
<script src="public/javascript/modif_salle.js"></script>
<script src="public/javascript/onglet_gest.js"></script>