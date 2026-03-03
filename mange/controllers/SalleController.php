<?php

require_once("config/connexion.php");
require_once("models/BatimentModel.php");
require_once("models/DepartementModel.php");

Class SalleController {

    public function gererSalles(){
        require_once("views/vue_gest_salle.php");
    }
    public function afficherCreation() {
        global $pdo;
        if (session_status() == PHP_SESSION_NONE){
            session_start();
        }

    if(isset($_GET["var1"])){
        $nomSalle = $_SESSION['nomSalle'] = $_GET["var1"];
        $nbRang = $_SESSION['rangSalle'] = $_GET["var2"];;
	    $nbCol = $_SESSION['colSalle'] = $_GET["var3"];;
	    $batSalle = $_SESSION['batSalle'] = $_GET["var4"];
	    $dptSalle = $_SESSION['dptSalle'] = ($_SESSION["batSalle"] != "3") ? "2" : $_GET["var5"];
        $etageSalle = $_SESSION['etageSalle'] = $_GET["var6"];
    
        $_SESSION["structSalle"] = array_fill(0, $_SESSION["rangSalle"], array_fill(0, $_SESSION["colSalle"],1));
    }

    if(isset($_GET['addVerti'])) $this->addCouloirVertical($_GET['addVerti']);
    if(isset($_GET['addHoriz'])) $this->addCouloirHorizontal($_GET['addHoriz']);
    if(isset($_GET['delVerti'])) $this->delCouloirVertical($_GET['delVerti']);
    if(isset($_GET['delHoriz'])) $this->delCouloirHorizontal($_GET['delHoriz']);
    
    $batimentModel = new BatimentModel($pdo);
    $departementModel = new departementModel($pdo);
    
    $listeBatiment = $batimentModel->getAll();
    $listeDepartement = $departementModel->getAll();

    require_once("views/vue_cs_stage2.php");
    require_once("views/vue_crea_salle.php");
    }

    private function addCouloirVertical($id) {
        $_SESSION['colSalle']++;
        for($i=0; $i<$_SESSION['rangSalle']; $i++) {
            array_splice($_SESSION['structSalle'][$i], $id + 1, 0, 0);
        }
    }

    private function addCouloirHorizontal($id) {
        $_SESSION['rangSalle']++;
        $nouveauRang = array_fill(0, $_SESSION['colSalle'], 0);
        array_splice($_SESSION['structSalle'], $id + 1, 0, array($nouveauRang));
    }

    private function delCouloirVertical($id) {
        for($i=0; $i<$_SESSION['rangSalle']; $i++) {
            array_splice($_SESSION['structSalle'][$i], $id, 1);
        }
        $_SESSION['colSalle']--;
    }

    private function delCouloirHorizontal($id) {
        array_splice($_SESSION['structSalle'], $id, 1);
        $_SESSION['rangSalle']--;
    }
}
?>