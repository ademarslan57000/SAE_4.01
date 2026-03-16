<?php
// Fichier : models/PlacementModel.php

class PlacementModel {

    // ############################################### RECUPERATION SALLE ################################################
    public function recupSalle() {
        $_SESSION['nbSalle'] = 0;
        $_SESSION['salleUtil'] = array();
        
        $_SESSION['salleUtil'][0] = $_SESSION['infoCombi'][0][2];
        $_SESSION['nbSalle']++;

        for($i=0; $i<$_SESSION['nbCombi']; $i++) {
            $test = 0;
            for($j=0; $j<$_SESSION['nbSalle']; $j++) {
                if($_SESSION['infoCombi'][$i][2] == $_SESSION['salleUtil'][$j]) {
                    $test++;
                }
            }
            if($test == 0) {
                $_SESSION['salleUtil'][$_SESSION['nbSalle']] = $_SESSION['infoCombi'][$i][2];
                $_SESSION['nbSalle']++;
                $j = $_SESSION['nbSalle'];
            }
        }
    }
    
    // ############################################## RECUPERATION MATIERE ###############################################
    public function recupMatiere() {
        $_SESSION['nbMatiere'] = 0;
        $_SESSION['matiereUtil'] = array();
        
        $_SESSION['matiereUtil'][0] = $_SESSION['infoCombi'][0][3];
        $_SESSION['nbMatiere']++;
        
        for($i=0; $i<$_SESSION['nbCombi']; $i++) {
            $test = 0;
            for($j=0; $j<$_SESSION['nbMatiere']; $j++) {
                if($_SESSION['infoCombi'][$i][3] == $_SESSION['matiereUtil'][$j]) {
                    $test++;
                }
            }
            if($test == 0) {
                $_SESSION['matiereUtil'][$_SESSION['nbMatiere']] = $_SESSION['infoCombi'][$i][3];
                $_SESSION['nbMatiere']++;
                $j = $_SESSION['nbMatiere'];
            }
        }
    }
    
    // ############################################### RECUPERATION PROMO ################################################
    public function recupPromo() {
        $_SESSION['nbPromo'] = 0;
        $_SESSION['promoUtil'] = array();
        
        $_SESSION['promoUtil'][0] = $_SESSION['infoCombi'][0][0];
        $_SESSION['nbPromo']++;
        
        for($i=0; $i<$_SESSION['nbCombi']; $i++) {
            $test = 0;
            for($j=0; $j<$_SESSION['nbPromo']; $j++) {
                if($_SESSION['infoCombi'][$i][0] == $_SESSION['promoUtil'][$j]) {
                    $test++;
                }
            }
            if($test == 0) {
                $_SESSION['promoUtil'][$_SESSION['nbPromo']] = $_SESSION['infoCombi'][$i][0];
                $_SESSION['nbPromo']++;
                $j = $_SESSION['nbPromo'];
            }
        }
    }
    
    public function donneNombreEtudiant($idPromo, $idGroup) {
        global $pdo;
        if($idGroup == 0) {
            $stmt = $pdo->prepare('SELECT COUNT(*) a FROM etudiant, groupe WHERE etudiant.id_groupe=groupe.id_groupe AND id_promo= :idPromo');
            $stmt->execute(['idPromo' => $idPromo]);
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) a FROM etudiant, groupe WHERE etudiant.id_groupe=groupe.id_groupe AND groupe.id_groupe= :idGroup');
            $stmt->execute(['idGroup' => $idGroup]);
        }
        return $stmt->fetch(PDO::FETCH_ASSOC)['a'];
    }

    public function verifMaxEleve($idSalle, $idPromo, $idGroup) {
        $nbPlacesPrises = $this->donneNombreEtudiant($idPromo, $idGroup);

        foreach ($_SESSION['infoCombi'] as $key => $value) {
            if(empty($value)) break;
            
            if($value[2] == $idSalle) {
                $nbPlacesPrises += $this->donneNombreEtudiant($value[0], $value[1]);
            }
        }

        $this->recupStructSalle($idSalle, 50);
        $nbPlacesTotal = $this->getNumberOfAvailableSeat(50, 1);

        return $nbPlacesTotal['nbPU1'] < $nbPlacesPrises;
    }

    public function verifCombi($idPromo, $idGr) {
        if($_SESSION['nbCombi'] == 0) return 0;

        for($i=0; $i<$_SESSION['nbCombi']; $i++) {
            if (($_SESSION['infoCombi'][$i][0] == $idPromo) &&
                ($idGr == 0 || $_SESSION['infoCombi'][$i][1] == 0 || $_SESSION['infoCombi'][$i][1] == $idGr)){
                    return 1;
            }
        }
        return 0;
    }
        
    public function recupCombiS() {
        $this->recupSalle();
        $this->recupMatiere();
        
        $_SESSION['nbMatS0'] = 0;
        $_SESSION['nbMatS1'] = 0;
        
        for($i=0; $i<$_SESSION['nbSalle']; $i++) {
            $test = 0;
            for($j=0; $j<$_SESSION['nbCombi']; $j++) {
                if($_SESSION['salleUtil'][$i] == $_SESSION['infoCombi'][$j][2] && $test != $_SESSION['infoCombi'][$j][3]) {
                    $_SESSION['salle'.$i][$_SESSION['nbMatS'.$i]] = $_SESSION['infoCombi'][$j][3];
                    $_SESSION['nbMatS'.$i]++;
                    $test = $_SESSION['infoCombi'][$j][3];
                }
            }
        }
    }
    
    public function modifClasse($val) {
        switch ($val) {
            case 0: return 'couloir';
            case 1: return 'placeOk';
            case 2: return 'placeHandi';
            case 3: return 'placeInex';
            default: return '';
        }
    }   
    
    public function returnNom($varX, $varY, $w) {
        global $pdo;
        $idEtud = null;
        foreach($_SESSION['placement'][$w] as $value) {
            if($value[0] == $varX && $value[1] == $varY) {
                $idEtud = $value[2];
            }
        }

        if(isset($idEtud)) {
            $stmt = $pdo->prepare('SELECT nom_etudiant, prenom_etudiant FROM etudiant WHERE id_etudiant= :idEtud');
            $stmt->execute(['idEtud' => $idEtud]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);  
            
            if($res && $res['nom_etudiant'] != '') {
                return '<b>'.$res['nom_etudiant'].' '.substr($res['prenom_etudiant'],0,1).'.</b>';
            }
        }
        return '';
    }
    
    public function returnTaille($varX, $varY, $w) {
        $taille = 50;
        foreach($_SESSION['placement'][$w] as $value) {
            if($value[0] == $varX && $value[1] == $varY) {
                $taille = 50;
            }
        }
        return $taille;
    }
        
    public function recupStructSalle($idSalle, $w) {
        global $pdo;
        $stmt = $pdo->prepare('SELECT * FROM plan, salle WHERE plan.id_plan = salle.id_plan AND id_salle = :idSalle');
        $stmt->execute(['idSalle' => $idSalle]);
        $salle = $stmt->fetch(PDO::FETCH_ASSOC);

        $text = $salle['donnee'];
        $array = explode('-', $text);
    
        $_SESSION['colSalle'] = array();
        $_SESSION['rangSalle'] = array();
        $_SESSION['colSalle'][$w] = strlen($array[0]);
        $_SESSION['rangSalle'][$w] = count($array)-1;

        for($i=0; $i<$_SESSION['rangSalle'][$w]; $i++) {
            for($j=0; $j<$_SESSION['colSalle'][$w]; $j++) {
                $_SESSION['structSalle'][$w][$i][$j] = $array[$i][$j];
            }
        }
    }
    
    public function recupPlace($currentGroup, $step) {   
        $val = ($step == 1) ? 2 : 1;
        
        $_SESSION['nbPU'] = 0;
        $_SESSION['nbPH'] = 0;

        $idCol = $this->getAvailableColumns($currentGroup, 0, $val);
        $this->getAvailableSeatsForStudents($currentGroup, $idCol);    

        if ($step == 1){
            $idCol = $this->getAvailableColumns($currentGroup, 1, 2);
            $this->getAvailableSeatsForStudents($currentGroup, $idCol);
        }
    }

    public function getAvailableColumns($currentGroup, $startCol, $step){
        $idCol = array();
        for($j=$startCol; $j<$_SESSION['colSalle'][$currentGroup]; $j=$j+$step) {
            $findPlace = 0;
            if($_SESSION['structSalle'][$currentGroup][$_SESSION['rangSalle'][$currentGroup]-1][$j] != 0) {
                $idCol[] = $j;
            } else {
                while( !($findPlace) && ($j<$_SESSION['colSalle'][$currentGroup]) ) {
                    $j = $j + $step;
                    if(isset($_SESSION['structSalle'][$currentGroup][$_SESSION['rangSalle'][$currentGroup]-1][$j]) && $_SESSION['structSalle'][$currentGroup][$_SESSION['rangSalle'][$currentGroup]-1][$j] != 0) {
                        $idCol[] = $j;
                        $findPlace = 1;
                    }
                }
            }
        }
        return $idCol;
    }

    public function getAvailableSeatsForStudents($currentGroup, $listCol){
        for($i=$_SESSION['rangSalle'][$currentGroup]-1; $i>=0; $i--) {
            for($j=0; $j<count($listCol); $j++) {
                if($_SESSION['structSalle'][$currentGroup][$i][$listCol[$j]] == 1) {
                    $_SESSION['placeUtil'][$currentGroup][$_SESSION['nbPU']][0] = $i;
                    $_SESSION['placeUtil'][$currentGroup][$_SESSION['nbPU']][1] = $listCol[$j];
                    $_SESSION['nbPU']++;
                }
                else if($_SESSION['structSalle'][$currentGroup][$i][$listCol[$j]] == 2) {
                    $_SESSION['placeHandi'][$currentGroup][$_SESSION['nbPH']][0] = $i;
                    $_SESSION['placeHandi'][$currentGroup][$_SESSION['nbPH']][1] = $listCol[$j];
                    $_SESSION['nbPH']++;
                }
            }
        }   
    }

    public function getNumberOfAvailableSeat($currentGroup, $step){
        $nbPlacesLibre = array();
        $nbCU1 = 0;
        $idCol1 = array();
    
        for($i=0; $i<$_SESSION['colSalle'][$currentGroup]; $i+=$step) {
            $findPlace = 0;
            if($_SESSION['structSalle'][$currentGroup][$_SESSION['rangSalle'][$currentGroup]-1][$i] != 0) {
                $idCol1[$nbCU1] = $i;
                $nbCU1++;
            } else {
                while( !($findPlace) && ($i<$_SESSION['colSalle'][$currentGroup]) ) {
                    $i++;
                    if(isset($_SESSION['structSalle'][$currentGroup][$_SESSION['rangSalle'][$currentGroup]-1][$i]) && $_SESSION['structSalle'][$currentGroup][$_SESSION['rangSalle'][$currentGroup]-1][$i] != 0) {
                        $idCol1[$nbCU1] = $i;
                        $nbCU1++;
                        $findPlace = 1;
                    }
                }
            }
        } 
        
        $nbPlacesLibre['nbPU1'] = 0;
        $nbPlacesLibre['nbPH1'] = 0;
        $_SESSION['placeUtil1'] = array(array(array()));
        $_SESSION['placeHandi1'] = array(array(array()));
        
        for($i=$_SESSION['rangSalle'][$currentGroup]-1; $i>=0; $i--) {
            for($j=0; $j<$nbCU1; $j++) {
                if($_SESSION['structSalle'][$currentGroup][$i][$idCol1[$j]] == 1) {
                    $_SESSION['placeUtil1'][$currentGroup][$nbPlacesLibre['nbPU1']][0] = $i;
                    $_SESSION['placeUtil1'][$currentGroup][$nbPlacesLibre['nbPU1']][1] = $idCol1[$j];
                    $nbPlacesLibre['nbPU1']++;
                }
                else if($_SESSION['structSalle'][$currentGroup][$i][$idCol1[$j]] == 2) {
                    $_SESSION['placeHandi1'][$currentGroup][$nbPlacesLibre['nbPH1']][0] = $i;
                    $_SESSION['placeHandi1'][$currentGroup][$nbPlacesLibre['nbPH1']][1] = $idCol1[$j];
                    $nbPlacesLibre['nbPH1']++;
                }
            }
        }
        return $nbPlacesLibre;
    }

    public function recupPlace2($w) {
        $nbPlacesLibre = $this->getNumberOfAvailableSeat($w, 1);
        $_SESSION['nbPlaceTotal'] = $nbPlacesLibre['nbPU1'];

        $nbPlacesLibre = $this->getNumberOfAvailableSeat($w, 2);
        $_SESSION['nbPU1'] = $nbPlacesLibre['nbPU1'];
        $_SESSION['nbPH1'] = $nbPlacesLibre['nbPH1'];
    }
    
    public function placementEtud($w) {   
        shuffle($_SESSION['etudUtil'][$w]);

        for($i=0; $i<$_SESSION['nbEtud'][$w]; $i++) {
            $_SESSION['placement'][$w][$i][0] = $_SESSION['placeUtil'][$w][$i][0];
            $_SESSION['placement'][$w][$i][1] = $_SESSION['placeUtil'][$w][$i][1];
            $_SESSION['placement'][$w][$i][2] = $_SESSION['etudUtil'][$w][$i];
        }
    }
    
    public function recupEtud($i, $w) {   
        global $pdo;

        if ($_SESSION['infoCombi'][$i][1] == '0') {
            $stmt = $pdo->prepare('SELECT id_etudiant FROM etudiant, groupe WHERE etudiant.id_groupe = groupe.id_groupe AND id_promo = :idPromo');
            $stmt->execute(['idPromo' => $_SESSION['infoCombi'][$i][0]]);
        } else {
            $stmt = $pdo->prepare('SELECT id_etudiant FROM etudiant, groupe WHERE etudiant.id_groupe = groupe.id_groupe AND groupe.id_groupe = :idGroupe');
            $stmt->execute(['idGroupe' => $_SESSION['infoCombi'][$i][1]]);
        }

        while ($value = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $_SESSION['etudUtil'][$w][$_SESSION['nbEtud'][$w]] = $value['id_etudiant'];
            $_SESSION['nbEtud'][$w]++;
        }
    }
    
    public function verifMaxSalle($salle) {
        return $this->verifMax($salle, 2, 2);
    }

    public function verifMax($currentId, $indexInArray, $maxDifferentValue){
        if(!isset($_SESSION['infoCombi'])) {
            return false;
        } else {
            $salleId = array();
            foreach ($_SESSION['infoCombi'] as $key => $value) {
                if(empty($value)) return false;
                
                if(!in_array($value[$indexInArray], $salleId)){
                    $salleId[] = $value[$indexInArray];
                }
            }

            if(count($salleId) >= $maxDifferentValue){
                foreach ($salleId as $key => $value) {
                    if ($value == $currentId) return false;
                }
                return true;
            } else {
                return false;
            }
        }       
    }

    public function verifMaxMat($idMatiere) {
        return $this->verifMax($idMatiere, 3, 2);
    }
    
    public function numeroPlace($l) {   
        $col=0;
        $rang=0;
        $_SESSION['noPlace'][$l] = array(array());
        
        for($i=$_SESSION['rangSalle'][$l]-1; $i>=0; $i--) {
            if($_SESSION['structSalle'][$l][$i][0] != 0) {
                $rang++;
                $col=0;
                for($j=0; $j<$_SESSION['colSalle'][$l]; $j++) {
                    if($_SESSION['structSalle'][$l][$i][$j] != 0) {
                        $col++;
                        if($_SESSION['structSalle'][$l][$i][$j] != 3) {
                            $_SESSION['noPlace'][$l][$i][$j] = $rang.'-'.$col;
                        }
                    }
                }
            }
        }
    }
}
?>