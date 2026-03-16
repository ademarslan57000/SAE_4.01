<link rel="stylesheet" type="text/css" href="public/css/s_gest_dpt.css">

<div class="titrecontenu">Département</div>

<div class="contenu">

    <?php if (isset($messageErreur)): ?>
        <script>alert("<?= addslashes($messageErreur) ?>");</script>
    <?php endif; ?>

    <div id="btncrea">Créer département</div>
    
    <div id="bloccreadpt" style="display:none">
        <form action="index.php?p=gest_dpt" method="post">
            <label for="nom_dpt">Nom </label><input type="text" id="nom_dpt" name="nom_dpt" required><br>
            <input type="submit" name="ajouter" value="Ajouter">
            <button type="button" id="btn_annuler" onclick="document.getElementById('bloccreadpt').style.display='none'">Annuler</button>
        </form>
    </div>
    
    <?php if ($countdpt > 0): ?>
        <div id="bloctitre">
            <div class="nomtitredpt">Département</div>
        </div> 
    <?php endif; ?>
    
    <form action="index.php?p=gest_dpt" method="post">
        <?php foreach ($departements as $dpt): ?>
            <div class="contenutab">
                <div id="A<?= $dpt['id_dpt'] ?>" class="nomtitredpt"><?= htmlspecialchars($dpt['nom_dpt']) ?></div>
                
                <a href="javascript:void(0);">
                    <div onclick="modif_dpt(<?= $dpt['id_dpt'] ?>, '<?= addslashes($dpt['nom_dpt']) ?>');" class="blocmodif">
                        <img class="imgmodif" src="public/images/set.png">
                    </div>
                </a>
                
                <a href="index.php?p=gest_dpt&suppr=<?= $dpt['id_dpt'] ?>" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce département ?');">
                    <div class="blocmodif"><img class="imgmodif" src="public/images/delete.png"></div>
                </a>
            </div>
        <?php endforeach; ?>
    
        <div id="barreValide" style="display:none">
            <input id="bouttonmodif" type="submit" name="validemodif" value="Valider">
            <button id="bouttonmodif" type="button" onclick="window.location.reload();">Annuler</button>
        </div>
    </form> 
</div>

<div id="fondOpaque" style="display:none"></div>

<script src="public/javascript/gest_dpt.js"></script>
<script src="public/javascript/onglet_gest.js"></script>