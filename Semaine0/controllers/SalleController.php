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
    
    public function afficherStage1() {
        global $pdo;

        // 1. SUPPRESSION (Gérée via l'iFrame)
        if (isset($_GET['delSalle'])) {
            $stmt = $pdo->prepare("SELECT id_plan FROM salle WHERE id_salle = :id_salle");
            $stmt->execute(['id_salle' => $_GET['delSalle']]);
            $id_plan = $stmt->fetchColumn();

            if ($id_plan) {
                // La suppression du plan entraîne logiquement la suppression de la salle
                $deleteStmt = $pdo->prepare("DELETE FROM plan WHERE id_plan = :id_plan");
                $deleteStmt->execute(['id_plan' => $id_plan]);
            }
        }

        // 2. RÉCUPÉRATION DES DONNÉES POUR LA VUE
        $countbat = $pdo->query("SELECT COUNT(*) FROM salle")->fetchColumn();

        $query1 = $pdo->query('SELECT * FROM salle 
                               JOIN plan ON salle.id_plan = plan.id_plan 
                               JOIN batiment ON salle.id_bat = batiment.id_bat 
                               JOIN departement ON salle.id_dpt = departement.id_dpt 
                               ORDER BY nom_bat, nom_salle');
        $salles = $query1->fetchAll(PDO::FETCH_ASSOC);

        // 3. APPEL DE LA VUE
        require_once('views/vue_ms_stage1.php');
    }
}
?>