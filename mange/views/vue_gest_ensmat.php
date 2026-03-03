<link rel="stylesheet" type="text/css" href="public/css/s_gest_ensmat.css">

<div class="titrecontenu">Enseignement</div>

<div class="contenu">

    <?php if (isset($messageErreur)): ?>
        <script>alert("<?= addslashes($messageErreur) ?>");</script>
    <?php endif; ?>

    <div id="btncrea">Créer Enseignement</div>
    
    <div id="bloccreaens" style="display:none">
        <form action="index.php?p=gest_ensmat" method="post">
            
            <label for="ens">Nom </label>
            <select id="ens" name="ens">
                <?php foreach ($enseignants as $ens): ?>
                    <option value="<?= $ens['id_ens'] ?>">
                        <?= htmlspecialchars($ens['nom_ens'] . ' ' . $ens['prenom_ens']) ?>
                    </option>
                <?php endforeach; ?>
            </select><br>
            
            <label for="mat">Matière </label>
            <select id="mat" name="mat">
                <?php foreach ($matieres as $mat): ?>
                    <option value="<?= $mat['id_mat'] ?>">
                        <?= htmlspecialchars($mat['nom_promo'] . ' ' . $mat['nom_dpt'] . ' - ' . $mat['nom_mat']) ?>
                    </option>
                <?php endforeach; ?>
            </select><br>
            
            <input type="submit" name="ajouter" value="Ajouter">
            <button type="button" onclick="document.getElementById('bloccreaens').style.display='none'">Annuler</button>
        </form>
    </div>
    
    <?php if ($countResult > 0): ?>
        <div id="bloctitre" style="width: 740px">
            <div style="width: 349px" class="nomtitreens">Nom Prénom</div>
            <div style="width: 300px" class="nomtitreens">Matière</div>
            <div style="width: 85px" class="nomtitreens">Promotion</div>
        </div>
    <?php endif; ?>

    <form action="index.php?p=gest_ensmat" method="post">
        <?php foreach ($enseignements as $ligne): ?>
            <div class="contenutab">
                <div style="width: 349px" id="A<?= $ligne['id_ens'] ?>" class="nomtitreens">
                    <?= htmlspecialchars($ligne['nom_ens'] . ' ' . $ligne['prenom_ens']) ?>
                </div>
                <div style="width: 300px" id="B<?= $ligne['id_ens'] ?>" class="nomtitreens">
                    <?= htmlspecialchars($ligne['nom_mat']) ?>
                </div> 
                <div style="width: 85px" id="C<?= $ligne['id_ens'] ?>" class="nomtitreens">
                    <?= htmlspecialchars($ligne['nom_promo']) ?>
                </div> 

                <a href="javascript:void(0);">
                    <div onclick="suppr_ensmat(<?= $ligne['id_mat'] ?>, <?= $ligne['id_ens'] ?>);" class="blocmodif">
                        <img class="imgmodif" src="public/images/delete.png">
                    </div>
                </a>
            </div>
        <?php endforeach; ?>          
    </form> 
</div>

<div id="fondOpaque" style="display:none"></div>

<script src="public/javascript/gest_ensmat.js"></script>