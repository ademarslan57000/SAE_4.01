<link rel="stylesheet" type="text/css" href="public/css/s_ms_stage1.css">
<link rel="stylesheet" type="text/css" href="public/css/s_generique.css">

<div id="btncrea">
    <div id="creaSalle" class="btnCreaVisu">Créer salle</div>
    <div id="nouvelleCreaSalle" class="btnCreaVisu" style="margin-left: 20px;">Créer salle (nouvelle)</div>
</div>

<?php if ($countbat > 0): ?>
    <div id="bloctitre" style="margin-left: 78px">
        <div class="headNom">Nom </div>
        <div class="headBat">Bâtiment </div>
        <div class="headCap">Étage </div>
        <div class="headCap">Capacité </div>
    </div>
<?php endif; ?>

<?php foreach ($salles as $salle): ?>
    <div class="contenutab">
        <div class="headNom"><?= htmlspecialchars($salle['nom_salle']) ?></div>
        <div class="headBat"><?= htmlspecialchars($salle['nom_bat'] ?? 'N/A') ?></div>
        <div class="headCap"><?= htmlspecialchars($salle['etage']) ?></div>
        <div class="headCap"><?= htmlspecialchars($salle['capacite']) ?></div>

        <div id="loupe" onclick="modif_salle(<?= $salle['id_plan'] ?>)" class="blocmodif">
            <img class="imgmodif" src="public/images/loupe.png">
        </div>

        <a href="index.php?p=ms_stage1&delSalle=<?= $salle['id_salle'] ?>"
            onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette salle ?');">
            <div class="blocmodif">
                <img class="imgmodif" src="public/images/delete.png">
            </div>
        </a>
    </div>
<?php endforeach; ?>
<script>
    document.getElementById('nouvelleCreaSalle').addEventListener('click', function () {
        window.location.href = 'index.php?p=nouvelle_crea_salle';
    });
</script>