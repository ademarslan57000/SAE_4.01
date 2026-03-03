<link rel="stylesheet" type="text/css" href="public/css/s_gest_promo.css">

<div class="titrecontenu">Promotion</div>

<div class="contenu">

    <?php if (isset($messageAlerte)): ?>
        <script>alert("<?= addslashes($messageAlerte) ?>");</script>
    <?php endif; ?>

    <div id="blocOnglet">
        <div id="onglet1" class="onglet" style="background: gray">Créer promotion</div>
        <div id="onglet2" class="onglet2" style="background: gray">Créer groupe</div>
        <div id="onglet3" class="onglet2" style="background: gray">Importer promotion</div>
    </div>

    <div id="blocOnglet1" class="contenuonglet" style="display: none">
        <form action="index.php?p=gest_promo" method="post">
            <label for="nom_promo">Nom &nbsp;&nbsp; </label><input type="text" id="nom_promo" name="nom_promo" required><br>
            <label for="annee">Année </label><input type="text" id="annee" name="annee" required><br>            
            <label for='id_dpt'>Département </label>
            <select id='id_dpt' name='id_dpt'>
                <?php foreach ($departements as $dpt): ?>
                    <option value="<?= $dpt['id_dpt'] ?>"><?= htmlspecialchars($dpt['nom_dpt']) ?></option>
                <?php endforeach; ?>
            </select><br>
            <input type="submit" name="envoyer" value="Ajouter promotion">
            <input type="button" name="annuler" value="Annuler" onclick="location.reload();">
        </form>
    </div>

    <div id="blocOnglet2" class="contenuonglet" style="display: none">
        <form action="index.php?p=gest_promo" method="post">
            <label for="nom_groupe">Nom </label><input type="text" id="nom_groupe" name="nom_groupe" required><br>
            <label for='id_promo'>Promotion </label>
            <select id='id_promo' name='id_promo'>
                <?php foreach ($promotions_dpt as $promo): ?>
                    <option value="<?= $promo['id_promo'] ?>">
                        <?= htmlspecialchars($promo['nom_promo'] . ' ' . $promo['annee'] . ' ' . $promo['nom_dpt']) ?>
                    </option>
                <?php endforeach; ?>
            </select><br>
            <input type="submit" name="envoyer" value="Ajouter groupe">
            <input type="button" name="annuler" value="Annuler" onclick="location.reload();">
        </form>
    </div>

    <div id="blocOnglet3" class="contenuonglet" style="display: none">
        <p style="text-align:left;margin-left:15px">
            Le fichier doit correspondre au schéma suivant, à partir de la ligne 1 :<br/>
            Num;Groupe;Nom;Prenom<br/>
            1;1;ALLARD;Martin<br/>
            2;1;BASSAN;Bastien<br/>
            <br/>
            avec répétition éventuelle (groupe en colonne 2(B), 7(G), 12(L), etc.)<br/>
        </p>
        
        <form action="index.php?p=gest_promo" method="post" enctype="multipart/form-data">
            <label for='id_dpt_import'>Département </label>
            <select id='id_dpt_import' name='id_dpt'>
                <?php foreach ($departements as $dpt): ?>
                    <option value="<?= $dpt['id_dpt'] ?>"><?= htmlspecialchars($dpt['nom_dpt']) ?></option>
                <?php endforeach; ?>
            </select><br>
                
            <label for='id_promo_import'>Promotion </label>
            <select id='id_promo_import' name='id_promo'>
                <?php foreach ($promotions_dpt as $promo): ?>
                    <option value="<?= $promo['id_promo'] ?>">
                        <?= htmlspecialchars($promo['nom_promo'] . ' ' . $promo['annee']) ?>
                    </option>
                <?php endforeach; ?>
            </select><br>
                
            <input type="file" name="myFile" accept=".csv" required><br><br>
            <input type="submit" name="envoiefic" value="Importer promotion" onclick="return confirm('Attention : cela va écraser les étudiants actuels de cette promotion. Continuer ?');">
            <input type="button" name="annuler" value="Annuler" onclick="location.reload();">
        </form>
    </div>

    <?php if ($countpromo > 0): ?>
        <div id="bloctitrepromo">
            <div class="nomtitrepromo">Promotion</div>
            <div class="nomtitrepromo">Département</div>
            <div class="nomtitrepromo">Année</div>
        </div>
    <?php endif; ?>
    
    <form action="index.php?p=gest_promo" method="post">
        <?php foreach ($promotions_dpt as $tab1): ?>
            <div class="contenutabpromo">
                <div id="A<?= $tab1['id_promo'] ?>" class="nomtitrepromo"><?= htmlspecialchars($tab1['nom_promo']) ?></div>
                <div id="B<?= $tab1['id_promo'] ?>" class="nomtitrepromo"><?= htmlspecialchars($tab1['nom_dpt']) ?></div>
                <div id="C<?= $tab1['id_promo'] ?>" class="nomtitrepromo"><?= htmlspecialchars($tab1['annee']) ?></div>
                
                <a href="javascript:void(0);">
                    <div onclick="modif_promo(<?= $tab1['id_promo'] ?>, '<?= addslashes($tab1['nom_promo']) ?>');" class="blocmodif" title="Modifier la promotion"><img class="imgmodif" src="public/images/set.png"></div>
                </a>
                <a href="index.php?p=gest_promo&suppr=<?= $tab1['id_promo'] ?>" onclick="return confirm('Supprimer cette promotion ?');">
                    <div class="blocmodif" title="Supprimer la promotion"><img class="imgmodif" src="public/images/delete.png"></div>
                </a>         
                <a href="index.php?p=gest_grp&promo=<?= $tab1['id_promo'] ?>">
                    <div class="blocmodif" title="Afficher les groupes/étudiants"><img class="imgmodif" src="public/images/loupe.png"></div>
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

<script src="public/javascript/gest_promo.js"></script>
<script src="public/javascript/onglet_gest.js"></script>
<script>
    // Génération propre de la liste des départements en PHP pour le JS
    <?php 
        $optionsDptJs = "";
        foreach ($departements as $dpt) {
            $optionsDptJs .= "<option value='".$dpt['id_dpt']."'>".addslashes($dpt['nom_dpt'])."</option>";
        }
    ?>
    var optionsDpt = "<?= $optionsDptJs ?>";

    function modif_promo(id, nom) {
        var blocA = document.getElementById('A'+id);
        var blocB = document.getElementById('B'+id);
        var blocC = document.getElementById('C'+id);
        var blocFond = document.getElementById('fondOpaque');
        
        blocFond.style.display='';
        document.getElementById('barreValide').style.display='';
        
        blocA.innerHTML = '<input id="blocA" class="newsaisie" type="text" name="n_nom_promo" value="'+nom+'"><input type="hidden" name="id_promo" value="'+id+'">';
        
        // Fini la requête SQL en plein Javascript !
        blocB.innerHTML = "<div style='width: 219px' id='listeDer'><select style='width: 219px' id='listeDer2' name='n_id_dpt'>" + optionsDpt + "</select></div>";       
        
        blocC.innerHTML = '<input id="blocC" class="newsaisie" type="text" name="n_annee" value="'+blocC.innerHTML+'"><input type="hidden" id="iddpt" name="iddpt" value="'+id+'">';
                
        document.getElementById('blocA').focus();
    }
</script>