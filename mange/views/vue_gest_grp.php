<link rel="stylesheet" type="text/css" href="public/css/s_gest_grp.css">

<div class="titrecontenu">
    <a href="index.php?p=gest_promo">
        <div class="blocretour" title="Retour"><img class="imgretour" src="public/images/fleche.png"></div>
    </a>
    <?= htmlspecialchars($nom_promo . ' ' . $nom_dpt) ?>
</div>

<div class="contenu">
    <div id="blocOnglet">
        <div id="onglet1" class="onglet" style="background: #BEBEBE">Groupes</div>
        
        <?php $grpId = 3; ?>
        <?php foreach ($groupes as $g): ?>
            <div id="onglet<?= $grpId ?>" class="onglet2" style="background: gray"><?= htmlspecialchars($g['nom_groupe']) ?></div>
            <?php $grpId++; ?>
        <?php endforeach; ?>
        
        <div id="onglet2" class="onglet2" style="background: gray">Ajouter étudiant</div>
    </div>  

    <div id="blocOnglet1" class="contenuonglet" style="background: #BEBEBE">
        <div id="bloctitregrp2">
            <div class="nomtitregrp2">Nom du groupe</div>
            <div class="nomtitregrp2">Nombre d'étudiants</div>
        </div>
        
        <form action="index.php?p=gest_grp&promo=<?= $promo ?>" method="post">
            <?php foreach ($groupes as $g): ?>
                <div class="contenutabgrp2">
                    <div id="A<?= $g['id_groupe'] ?>" class="nomtitregrp2"><?= htmlspecialchars($g['nom_groupe']) ?></div>
                    <div id="B<?= $g['id_groupe'] ?>" class="nomtitregrp2"><?= $g['nb_etud_calc'] ?></div>
                    
                    <a href="javascript:void(0);">
                        <div onclick="modif_groupe(<?= $g['id_groupe'] ?>, '<?= addslashes($g['nom_groupe']) ?>');" class="blocmodif"><img class="imgmodif" src="public/images/set.png"></div>
                    </a>
                    <a href="javascript:void(0);">
                        <div onclick="suppr_groupe(<?= $g['id_groupe'] ?>);" class="blocmodif"><img class="imgmodif" src="public/images/delete.png"></div>
                    </a>   
                </div>
            <?php endforeach; ?>

            <div id="barreValide7" style="display:none">
                <input id="bouttonmodif" type="submit" name="validemodif" value="Modifier">
                <button id="bouttonmodif" type="button" onclick="window.location.reload();">Annuler</button>
            </div>      
        </form> 
    </div>
    
    <?php $grpId = 3; ?>
    <?php foreach ($groupes as $g): ?>
        <div id="blocOnglet<?= $grpId ?>" class="contenuonglet" style="display: none">
            <div id="bloctitregrp">
                <div class="nomtitregrp">Nom</div><div class="nomtitregrp">Prénom</div>
                <div class="nomtitregrp">Tiers-temps</div><div class="nomtitregrp">Mobilité réduite</div><div class="nomtitregrp">Groupe</div>
            </div>
            
            <form action="index.php?p=gest_grp&promo=<?= $promo ?>" method="post">
                <?php foreach ($g['etudiants'] as $etud): ?>
                    <div class="contenutabgrp">
                        <div id="A<?= $etud['id_etudiant'] ?>" class="nomtitregrp"><?= htmlspecialchars($etud['nom_etudiant']) ?></div>
                        <div id="B<?= $etud['id_etudiant'] ?>" class="nomtitregrp"><?= htmlspecialchars($etud['prenom_etudiant']) ?></div>
                        <div id="C<?= $etud['id_etudiant'] ?>" class="nomtitregrp"><?= ($etud['tiers_temps'] == 1) ? 'Oui' : 'Non' ?></div>
                        <div id="D<?= $etud['id_etudiant'] ?>" class="nomtitregrp"><?= ($etud['mob_reduite'] == 1) ? 'Oui' : 'Non' ?></div>
                        <div id="E<?= $etud['id_etudiant'] ?>" class="nomtitregrp"><?= htmlspecialchars($g['nom_groupe']) ?></div>
                        
                        <a href="javascript:void(0);">
                            <div onclick="modif_etud(<?= $etud['id_etudiant'] ?>, '<?= addslashes($etud['nom_etudiant']) ?>', <?= $grpId ?>);" class="blocmodif"><img class="imgmodif" src="public/images/set.png"></div>
                        </a>
                        <a href="javascript:void(0);">
                            <div onclick="suppr_etud(<?= $etud['id_etudiant'] ?>);" class="blocmodif"><img class="imgmodif" src="public/images/delete.png"></div>
                        </a>  
                    </div>
                <?php endforeach; ?>          

                <div id="barreValide<?= $grpId ?>" style="display:none">
                    <input id="bouttonmodif" type="submit" name="validemodif" value="Valider">
                    <button id="bouttonmodif" type="button" onclick="window.location.reload();">Annuler</button>
                </div>
            </form> 
        </div>
        <?php $grpId++; ?>
    <?php endforeach; ?>

    <div id="blocOnglet2" class="contenuonglet" style="display: none">
        <form action="index.php?p=gest_grp&promo=<?= $promo ?>" method="post">
            <label for="nom_etudiant">Nom &nbsp;&nbsp;&nbsp;&nbsp; </label><input type="text" id="nom_etudiant" name="nom_etudiant" required><br>
            <label for="prenom_etudiant">Prénom </label><input type="text" id="prenom_etudiant" name="prenom_etudiant" required><br>

            <label for="tiers_temps">Tiers temps </label><input type="checkbox" name="tiers_temps" value="1" />
            <label for="mob_reduite">Mobilité réduite </label><input type="checkbox" name="mob_reduite" value="1" /><br>
            
            <label for='id_groupe'>Groupe </label>
            <select id='id_groupe' name='id_groupe'>
                <?php foreach ($groupes as $g): ?>
                    <option value="<?= $g['id_groupe'] ?>"><?= htmlspecialchars($g['nom_groupe']) ?></option>
                <?php endforeach; ?>
            </select><br>
            
            <input type="submit" name="envoyer" value="Ajouter étudiant">
            <input type="reset" name="annuler" value="Annuler">
        </form>
    </div>
</div>  

<div id="fondOpaque" style="display:none"></div>

<script src="public/javascript/gest_grp.js"></script>
<script src="public/javascript/onglet_gest.js"></script>

<script>
    // PREPARATION DES OPTIONS DE GROUPES EN PHP POUR LE JAVASCRIPT
    <?php 
        $optionsGroupesJs = "";
        foreach ($groupes as $g) {
            $optionsGroupesJs .= "<option value='".$g['id_groupe']."'>".addslashes($g['nom_groupe'])."</option>";
        }
    ?>
    var optionsGroupes = "<?= $optionsGroupesJs ?>";

    function suppr_etud(idetud) {
        if(confirm('Êtes-vous sûr de vouloir supprimer cet étudiant ?')) {
            document.location.href='index.php?p=gest_grp&promo=<?= $promo ?>&suppr='+idetud;
        }
    }
    
    function suppr_groupe(grp) {
        if(confirm('Êtes-vous sûr de vouloir supprimer ce groupe ?')) {
            document.location.href='index.php?p=gest_grp&promo=<?= $promo ?>&suppr2='+grp;
        }
    }   

    function modif_groupe(id,nom) {
        var blocA=document.getElementById('A'+id);
        var blocFond=document.getElementById('fondOpaque');
        blocFond.style.display='';
        document.getElementById('barreValide7').style.display='';
        
        blocA.innerHTML='<input id="blocA" class="newsaisie2" type="text" name="n_nom_groupe" value="'+nom+'"><input type="hidden" name="id_groupe" value='+id+'>';
        document.getElementById('blocA').focus();
    }

    function modif_etud(id,nom,grp) {
        var blocA=document.getElementById('A'+id);
        var blocB=document.getElementById('B'+id);
        var blocC=document.getElementById('C'+id);
        var blocD=document.getElementById('D'+id);
        var blocE=document.getElementById('E'+id);
        
        var blocFond=document.getElementById('fondOpaque');
        blocFond.style.display='';
        document.getElementById('barreValide'+grp).style.display='';
        
        blocA.innerHTML='<input id="blocA" class="newsaisie" type="text" name="n_nom_etudiant" value="'+nom+'"><input type="hidden" name="id_etudiant" value='+id+'>';
        blocB.innerHTML='<input id="blocB" class="newsaisie" type="text" name="n_prenom_etudiant" value="'+blocB.innerHTML+'">';
        blocC.innerHTML='<div style="width: 137px" id="listeDer"><select style="width: 137px" id="listeDer2" name="n_tiers_temps"><option value="0">Non</option><option value="1">Oui</option></select></div>';
        blocD.innerHTML='<div style="width: 137px" id="listeDer"><select style="width: 137px" id="listeDer2" name="n_mob_reduite"><option value="0">Non</option><option value="1">Oui</option></select></div>'; 
        
        // C'est ici que la magie opère : plus de PHP dans le JS, on utilise la variable générée au début !
        blocE.innerHTML="<div style='width: 137px' id='listeDer'><select style='width: 137px' id='listeDer2' name='n_id_groupe'>" + optionsGroupes + "</select></div>";
        
        document.getElementById('blocA').focus();
    }
</script>