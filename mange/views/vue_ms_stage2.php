<link rel="stylesheet" type="text/css" href="public/css/s_generique.css">
<link rel="stylesheet" type="text/css" href="public/css/s_up_stage1.css">
<link rel="stylesheet" type="text/css" href="public/css/s_up_stage2.css">
<link rel="stylesheet" type="text/css" href="public/css/s_stage4.css">

<center><h1>Étape 2 : Gestion places</h1></center>

<div class="barreOnglet">
    <?php for ($i = 0; $i < $nbSalles; $i++): ?>
        <a href="javascript:void(0);" id="linkdec">
            <div id="onglet<?= ($i+1) ?>" class="onglet<?= $nbSalles ?>" style="background: <?= ($i == 0) ? '#BEBEBE' : '' ?>;">
                <?= htmlspecialchars($nomsSalles[$i]) ?>
            </div>
        </a>
    <?php endfor; ?>
</div>

<div class="blocOnglet">
    <br>
    <center>
        [__] : Intervertir deux étudiants<br>
        [__] : Intercaler deux promos<br>
    </center>
    <br>

    <center>
        <table id="TAB1">
            <?php 
                $nbRang = $_SESSION['rangSalle'] ?? 0;
                $nbCol = $_SESSION['colSalle'] ?? 0;
            
                // Affichage structure salle
                for ($i = 0; $i < $nbRang; $i++) {
                    echo '<tr id="'.$i.'">';
                    for ($j = 0; $j < $nbCol; $j++) {
                        $valeurCase = $_SESSION['structSalle'][$i][$j];
                        $classeHtml = $placementModel->modifClasse($valeurCase);
                        
                        // returnNom() est dans le modèle et prend le n° de salle (0) en 3eme paramètre
                        $nomEtudiant = $placementModel->returnNom($i, $j, 0); 
                        
                        echo '<td style="font-size: 10px" class="'.$classeHtml.'" id="'.$i.'-'.$j.'">'.$nomEtudiant.'</td>';    
                    }
                    echo '</tr>';
                }
            ?>
        </table> 
    </center>
</div>

<script src="public/javascript/up_stage2.js"></script>
<script src="public/javascript/onglet_salle.js"></script>