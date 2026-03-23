<?php

require_once("config/connexion.php");
require_once("models/BatimentModel.php");
require_once("models/DepartementModel.php");

class SalleController
{

    public function gererSalles()
    {
        require_once("views/vue_gest_salle.php");
    }
    public function afficherCreation()
    {
        global $pdo;
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }

        if (isset($_GET["var1"])) {
            $nomSalle = $_SESSION['nomSalle'] = $_GET["var1"];
            $nbRang = $_SESSION['rangSalle'] = $_GET["var2"];
            ;
            $nbCol = $_SESSION['colSalle'] = $_GET["var3"];
            ;
            $batSalle = $_SESSION['batSalle'] = $_GET["var4"];
            $dptSalle = $_SESSION['dptSalle'] = ($_SESSION["batSalle"] != "3") ? "2" : $_GET["var5"];
            $etageSalle = $_SESSION['etageSalle'] = $_GET["var6"];

            $_SESSION["structSalle"] = array_fill(0, $_SESSION["rangSalle"], array_fill(0, $_SESSION["colSalle"], 1));
        }

        if (isset($_GET['addVerti']))
            $this->addCouloirVertical($_GET['addVerti']);
        if (isset($_GET['addHoriz']))
            $this->addCouloirHorizontal($_GET['addHoriz']);
        if (isset($_GET['delVerti']))
            $this->delCouloirVertical($_GET['delVerti']);
        if (isset($_GET['delHoriz']))
            $this->delCouloirHorizontal($_GET['delHoriz']);

        $batimentModel = new BatimentModel($pdo);
        $departementModel = new departementModel($pdo);

        $listeBatiment = $batimentModel->getAll();
        $listeDepartement = $departementModel->getAll();

        require_once("views/vue_cs_stage2.php");
        require_once("views/vue_crea_salle.php");
    }

    private function addCouloirVertical($id)
    {
        $_SESSION['colSalle']++;
        for ($i = 0; $i < $_SESSION['rangSalle']; $i++) {
            array_splice($_SESSION['structSalle'][$i], $id + 1, 0, 0);
        }
    }

    private function addCouloirHorizontal($id)
    {
        $_SESSION['rangSalle']++;
        $nouveauRang = array_fill(0, $_SESSION['colSalle'], 0);
        array_splice($_SESSION['structSalle'], $id + 1, 0, array($nouveauRang));
    }

    private function delCouloirVertical($id)
    {
        for ($i = 0; $i < $_SESSION['rangSalle']; $i++) {
            array_splice($_SESSION['structSalle'][$i], $id, 1);
        }
        $_SESSION['colSalle']--;
    }

    private function delCouloirHorizontal($id)
    {
        array_splice($_SESSION['structSalle'], $id, 1);
        $_SESSION['rangSalle']--;
    }

    public function afficherStage1()
    {
        global $pdo;

        // 1. SUPPRESSION (Gérée via l'iFrame)
        if (isset($_GET['delSalle'])) {
            // Supprimer les sièges d'abord
            $stmtDelSieges = $pdo->prepare("DELETE FROM siege WHERE id_salle = :id_salle");
            $stmtDelSieges->execute(['id_salle' => $_GET['delSalle']]);

            // Puis supprimer la salle
            $stmtDelSalle = $pdo->prepare("DELETE FROM salle WHERE id_salle = :id_salle");
            $stmtDelSalle->execute(['id_salle' => $_GET['delSalle']]);

            // Pour compatibilité avec l'ancienne méthode, essayer de supprimer le plan si existe
            $stmt = $pdo->prepare("SELECT id_plan FROM salle WHERE id_salle = :id_salle");
            $stmt->execute(['id_salle' => $_GET['delSalle']]);
            $id_plan = $stmt->fetchColumn();

            if ($id_plan) {
                $deleteStmt = $pdo->prepare("DELETE FROM plan WHERE id_plan = :id_plan");
                $deleteStmt->execute(['id_plan' => $id_plan]);
            }
        }

        // 2. RÉCUPÉRATION DES DONNÉES POUR LA VUE
        $countbat = $pdo->query("SELECT COUNT(*) FROM salle")->fetchColumn();

        $query1 = $pdo->query('SELECT s.*, b.nom_bat, d.nom_dpt 
                               FROM salle s 
                               LEFT JOIN plan p ON s.id_plan = p.id_plan 
                               LEFT JOIN batiment b ON s.id_bat = b.id_bat 
                               LEFT JOIN departement d ON s.id_dpt = d.id_dpt 
                               ORDER BY COALESCE(b.nom_bat, \'\'), s.nom_salle');
        $salles = $query1->fetchAll(PDO::FETCH_ASSOC);

        // 3. APPEL DE LA VUE
        require_once('views/vue_ms_stage1.php');
    }

    public function nouvelleCreationSalle()
    {
        global $pdo;
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }

        $batimentModel = new BatimentModel($pdo);
        $departementModel = new DepartementModel($pdo);

        $listeBatiment = $batimentModel->getAll();
        $listeDepartement = $departementModel->getAll();

        require_once('views/vue_nouvelle_crea_salle.php');
    }

    public function configurerSalle()
    {
        global $pdo;
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $_SESSION['nomSalle'] = $_POST['nomSalle'];
            $_SESSION['rangSalle'] = (int) $_POST['rangSalle'];
            $_SESSION['colSalle'] = (int) $_POST['colSalle'];
            $_SESSION['batSalle'] = $_POST['batSalle'];
            $_SESSION['dptSalle'] = ($_SESSION["batSalle"] != "3") ? "2" : $_POST['dptSalle'];
            $_SESSION['etageSalle'] = $_POST['etageSalle'];

            // Initialiser la grille avec des places normales (1)
            $_SESSION['gridSalle'] = array_fill(0, $_SESSION['rangSalle'], array_fill(0, $_SESSION['colSalle'], 1));
        }

        require_once('views/vue_config_salle.php');
    }

    public function sauvegarderSalle()
    {
        global $pdo;
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grid'])) {
            $grid = json_decode($_POST['grid'], true);

            // Calculer la capacité (nombre de places non vides)
            $capacite = 0;
            foreach ($grid as $row) {
                foreach ($row as $cell) {
                    if ($cell != 0)
                        $capacite++;
                }
            }

            // Insérer la salle
            $stmtSalle = $pdo->prepare("INSERT INTO salle (nom_salle, etage, id_bat, id_dpt, capacite) VALUES (?, ?, ?, ?, ?)");
            $stmtSalle->execute([
                $_SESSION['nomSalle'],
                $_SESSION['etageSalle'],
                $_SESSION['batSalle'],
                $_SESSION['dptSalle'],
                $capacite
            ]);
            $id_salle = $pdo->lastInsertId();

            // Insérer les sièges
            $stmtSiege = $pdo->prepare("INSERT INTO siege (id_salle, coord_x, coord_y, type_siege) VALUES (?, ?, ?, ?)");
            for ($y = 0; $y < count($grid); $y++) {
                for ($x = 0; $x < count($grid[$y]); $x++) {
                    if ($grid[$y][$x] != 0) {
                        $stmtSiege->execute([$id_salle, $x, $y, $grid[$y][$x]]);
                    }
                }
            }

            // Rediriger vers la gestion des salles
            header('Location: index.php?p=gest_salle');
            exit();
        }
    }
}
?>