<link rel="stylesheet" type="text/css" href="public/css/s_gest_ens.css">

<div class="titrecontenu">Enseignant</div>

<div class="contenu">

    <?php if (isset($messageErreur)): ?>
        <script>alert("<?= $messageErreur ?>");</script>
    <?php endif; ?>

    <div id="btncrea">Créer Enseignant</div>
    
    <div id="bloccreaens" style="display:none">
        <form action="index.php?p=gest_ens" method="post">
            <label for="nom_ens">Nom &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</label><input type="text" id="nom_ens" name="nom_ens"><br>
            <label for="prenom_ens">Prénom </label><input type="text" id="prenom_dpt" name="prenom_ens"><br>
            <label for="sexe">Sexe </label><select id="sexe" name="sexe">
                <option value="F">Femme</option>
                <option value="M">Homme</option>
            </select><br>
            <input type="submit" name="ajouter" value="Ajouter">
            <input type="submit" name="annuler" value="Annuler">
        </form>
    </div>
    
    <?php if($countens > 0): ?>
        <div id="bloctitre">
            <div style="width: 210px" class="nomtitreens">Nom</div>
            <div style="width: 210px" class="nomtitreens">Prénom</div>
            <div style="width: 100px" class="nomtitreens">Sexe</div>
            <div style="width: 174px" class="nomtitreens">Login</div>
        </div>
    <?php endif; ?>
    
    <form action="index.php?p=gest_ens" method="post">
        <?php foreach ($enseignants as $ens): ?>
            <div class="contenutab">
                <div style="width: 210px" id="A<?= $ens['id_ens'] ?>" class="nomtitreens"><?= $ens['nom_ens'] ?></div>
                <div style="width: 210px" id="B<?= $ens['id_ens'] ?>" class="nomtitreens"><?= $ens['prenom_ens'] ?></div>
                <div style="width: 100px" id="C<?= $ens['id_ens'] ?>" class="nomtitreens"><?= $ens['sexe'] ?></div>
                <div style="width: 174px" id="D<?= $ens['id_ens'] ?>" class="nomtitreens"><?= $ens['login'] ?></div>

                <a href="#"><div onclick="modif_ens(<?= $ens['id_ens'] ?>, '<?= addslashes($ens['nom_ens']) ?>');" class="blocmodif"><img class="imgmodif" src="public/images/set.png"></div></a>
                <a href="index.php?p=gest_ens&suppr=<?= $ens['id_ens'] ?>"><div class="blocmodif"><img class="imgmodif" src="public/images/delete.png"></div></a>
            </div>
        <?php endforeach; ?>
        
        <div id="barreValide" style="display:none">
            <input id="bouttonmodif" type="submit" name="validemodif" value="Valider">
            <input id="bouttonmodif" type="submit" name="annuler" value="Annuler">
        </div>
    </form>
    
    <a href="export_pdf_ens.php" target="_blank" style="text-decoration: none; color:black;"><img width="30px" height="30px" src="public/images/iconpdf.jpg"></a>
</div>

<div id="fondOpaque" style="display:none"></div>

<script src="public/javascript/gest_ens.js"></script>
<script src="public/javascript/onglet_gest.js"></script>