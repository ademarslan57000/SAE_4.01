<link rel="stylesheet" type="text/css" href="public/css/s_gest_mat.css">

<div class="titrecontenu">Matières</div>

<div class="contenu">

    <?php if (isset($messageErreur)): ?>
        <script>alert("<?= addslashes($messageErreur) ?>");</script>
    <?php endif; ?>

    <div id="btncrea">Créer matière</div>
    
    <div id="bloccreamat" style="display:none">
        <form action="index.php?p=gest_mat" method="post">
            <label for="nom_mat">Nom </label><input type="text" id="nom_mat" name="nom_mat" required><br>
            
            <label for='prom'>Promotion </label>
            <select id='prom' name='prom'>
                <?php foreach ($promotions as $promo): ?>
                    <option value="<?= $promo['id_promo'] ?>">
                        <?= htmlspecialchars($promo['nom_promo'] . ' ' . $promo['nom_dpt'] . ' ' . $promo['annee']) ?>
                    </option>
                <?php endforeach; ?>
            </select><br>
            
            <input type="submit" name="ajouter" value="Ajouter">
            <input type="submit" name="annuler" value="Annuler">
        </form>
    </div>
        
    <?php if ($countmat > 0): ?>
        <div id="bloctitre">
            <div class="nomtitre">Matière</div>
            <div class="nomtitre">Promotion</div>
        </div>  
    <?php endif; ?>
    
    <form action="index.php?p=gest_mat" method="post">
        <?php foreach ($matieres as $mat): ?>
            <div class="contenutab">
                <div id="A<?= $mat['id_mat'] ?>" class="nomtitre"><?= htmlspecialchars($mat['nom_mat']) ?></div>
                <div id="B<?= $mat['id_mat'] ?>" class="nomtitre">
                    <?= htmlspecialchars($mat['nom_promo'] . ' ' . $mat['nom_dpt'] . ' ' . $mat['annee']) ?>
                </div>
                
                <div onclick="modif_mat(<?= $mat['id_mat'] ?>, '<?= addslashes($mat['nom_mat']) ?>');" class="blocmodif">
                    <img class="imgmodif" src="public/images/set.png">
                </div>
                
                <a href="index.php?p=gest_mat&suppr=<?= $mat['id_mat'] ?>" onclick="return confirm('Supprimer cette matière ?');">
                    <div class="blocmodif"><img class="imgmodif" src="public/images/delete.png"></div>
                </a>
            </div>
        <?php endforeach; ?>

        <div id="barreValide" style="display:none">
            <input id="bouttonmodif" type="submit" name="validemodif" value="Valider">
            <input id="bouttonmodif" type="submit" name="annuler" value="Annuler">
        </div>
    </form> 
</div>

<div id="fondOpaque" style="display:none"></div>

<script src="public/javascript/gest_mat.js"></script>
<script src="public/javascript/onglet_gest.js"></script>

<script>
    // ########################## MODIFICATION MATIERE #########################
    function modif_mat(id, nom) {
        var blocA = document.getElementById('A' + id);
        var blocB = document.getElementById('B' + id);
        var blocFond = document.getElementById('fondOpaque');
        var barreValide = document.getElementById('barreValide');
        
        blocFond.style.display = '';
        barreValide.style.display = '';
        
        blocA.innerHTML = '<input id="champA" class="newsaisie" type="text" name="n_nom_mat" value="' + nom + '"><input type="hidden" name="id_mat" value="' + id + '">';
        
        // On génère les options en PHP sans refaire de requête SQL !
        var options = "<?php foreach ($promotions as $promo) { echo "<option value='".$promo['id_promo']."'>".addslashes($promo['nom_promo']." ".$promo['nom_dpt']." ".$promo['annee'])."</option>"; } ?>";
        
        blocB.innerHTML = "<div id='listeDer'><select id='listeDer2' name='n_promo_mat'>" + options + "</select></div>";
        
        document.getElementById('champA').focus();
    }
</script>