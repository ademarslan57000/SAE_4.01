<link rel="stylesheet" type="text/css" href="public/css/s_gest_bat.css">

<div class="titrecontenu">Bâtiment</div>

<div class="contenu">

    <?php if (isset($messageErreur)): ?>
        <script>alert("<?= addslashes($messageErreur) ?>");</script>
    <?php endif; ?>

    <div id="btncrea">Créer bâtiment</div>
    
    <div id="bloccreabat" style="display:none">
        <form action="index.php?p=gest_bat" method="post">
            <label for="nom_bat">Nom &nbsp;&nbsp;&nbsp;&nbsp;&nbsp; </label><input type="text" id="nom_bat" name="nom_bat" required><br>
            <label for="ad_bat">Adresse </label><input type="text" id="ad_bat" name="ad_bat" required><br>
            <input type="submit" name="ajouter" value="Ajouter">
            <button type="button" id="btn_annuler" onclick="document.getElementById('bloccreabat').style.display='none'">Annuler</button>
        </form>
    </div>
    
    <?php if ($countResult > 0): ?>
        <div id="bloctitre">
            <div class="nomtitre">Bâtiment</div>
            <div class="nomtitre">Adresse</div>
        </div>
    <?php endif; ?>
    
    <form action="index.php?p=gest_bat" method="post">
        <?php foreach ($batiments as $bat): ?>
            <div class="contenutab">
                <div id="A<?= $bat['id_bat'] ?>" class="nomtitre"><?= htmlspecialchars($bat['nom_bat']) ?></div>
                <div id="B<?= $bat['id_bat'] ?>" class="nomtitre"><?= htmlspecialchars($bat['ad_bat']) ?></div>
                
                <a href="javascript:void(0);">
                    <div onclick="modif_bat(<?= $bat['id_bat'] ?>, '<?= addslashes($bat['nom_bat']) ?>');" class="blocmodif">
                        <img class="imgmodif" src="public/images/set.png">
                    </div>
                </a>
                
                <a href="index.php?p=gest_bat&suppr=<?= $bat['id_bat'] ?>" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce bâtiment ?');">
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

<script src="public/javascript/gest_bat.js"></script>
<script src="public/javascript/onglet_gest.js"></script>