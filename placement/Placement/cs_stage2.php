<link rel="stylesheet" type="text/css" href="public/css/s_stage2.css">
<link rel="stylesheet" type="text/css" href="public/css/s_stage3.css">

<center>
    <h1>Étape 2 : Structure</h1>
    <h3>Nom salle : <?= htmlspecialchars($_SESSION['nomSalle']) ?></h3>
</center>

<?php
    $nbRang = $_SESSION['rangSalle'];
    $nbCol = $_SESSION['colSalle'];
    
    // Correspondance pour les classes CSS
    $classes = [0 => 'couloir', 1 => 'placeOk', 2 => 'placeHandi', 3 => 'placeInex'];
?>

<div id="blocBtnAddHorizontal">
    <table id="TAB3">
        <?php for($i=0; $i<$nbRang-1; $i++): ?>
            <tr><td class="td2">
                <?php if($_SESSION['structSalle'][$i][0] == 0): ?>
                    <a href="index.php?action=structure&delHoriz=<?= $i ?>" id="link">-</a>
                <?php else: ?>
                    <a href="index.php?action=structure&addHoriz=<?= $i ?>" id="link">+</a>
                <?php endif; ?>
            </td></tr>
        <?php endfor; ?>
    </table>
</div>

<div id="BLOCTEST">
    <div id="blocBtnAddVertical">
        <center>
            <table id="TAB2">
                <tr>
                <?php for($i=0; $i<$nbCol+1; $i++): ?>
                    <td class="td2">
                        <?php if($i > 0 && $i < $nbCol): ?>
                            <?php if($_SESSION['structSalle'][0][$i-1] == 0): ?>
                                <a href="index.php?action=structure&delVerti=<?= ($i-1) ?>" id="link">-</a>
                            <?php else: ?>
                                <a href="index.php?action=structure&addVerti=<?= ($i-1) ?>" id="link">+</a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                <?php endfor; ?>
                </tr>
            </table>
        </center>
    </div>

    <div id="blocTabStruct">
        <center>
            <table id="TAB1">
            <?php for($i=0; $i<$nbRang; $i++): ?>
                <tr id="<?= $i ?>">
                    <?php for($j=0; $j<$nbCol; $j++): ?>
                        <?php $val = $_SESSION['structSalle'][$i][$j]; ?>
                        <td id="<?= $i ?>-<?= $j ?>" class="<?= $classes[$val] ?? '' ?>"></td>
                    <?php endfor; ?>
                </tr>
            <?php endfor; ?>
            </table>
        </center>
    </div>
</div>

<br><center><div class="bureau">BUREAU</div></center>

<script src="public/javascript/crea_salle_s2.js"></script>