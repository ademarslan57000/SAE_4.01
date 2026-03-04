<?php
// Fichier : controllers/PlacementController.php

class PlacementController {

    public function afficherStage1() {
        global $pdo;

        // 1. GESTION DE LA SESSION (On nettoie l'ancienne combinaison si on recommence)
        if (session_status() == PHP_SESSION_NONE){
            session_start();
        }

        $_SESSION['nbCombi'] = 0;
        unset($_SESSION['salleUtil']);
        unset($_SESSION['infoCombi']);
        $_SESSION['infoCombi'] = array(array());

        // 2. RECUPERATION DES DONNEES PRECEDENTES (Si l'utilisateur a fait "Précédent")
        $dateDevoir = $_SESSION['dateDevoir'] ?? "";
        $hDev = $_SESSION['hDevoir'] ?? "";
        $mDev = $_SESSION['mDevoir'] ?? "";
        $hDur = $_SESSION['hDuree'] ?? "";
        $mDur = $_SESSION['mDuree'] ?? "";

        // 3. RECUPERATION DES DONNEES POUR LES LISTES DEROULANTES
        // Liste des promotions
        $stmt1 = $pdo->query('SELECT * FROM promotion p, departement d WHERE p.id_dpt = d.id_dpt ORDER BY nom_dpt, nom_promo');
        $promotions = $stmt1->fetchAll(PDO::FETCH_ASSOC);

        // Liste des salles
        $stmt2 = $pdo->query('SELECT * FROM salle ORDER BY nom_salle');
        $salles = $stmt2->fetchAll(PDO::FETCH_ASSOC);

        // 4. APPEL DE LA VUE
        require_once('views/vue_up_stage1.php');
    }

    // Petite fonction utilitaire pour pré-sélectionner les heures/minutes dans la vue
    public static function estSelec($valeurTestee, $valeurSession) {
        return ($valeurTestee == $valeurSession) ? 'selected' : '';
    }

    // ========================================================
    // NOUVELLE MÉTHODE : Afficher l'Étape 2 du placement
    // ========================================================
    public function afficherStage2() {
        global $pdo;
        
        // On charge notre super boîte à outils !
        require_once('models/PlacementModel.php');
        $placementModel = new PlacementModel();

        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }

        // 1. RECUPERATION DES NOMS DE SALLES (Pour les onglets)
        $nomsSalles = [];
        $nbSalles = $_SESSION['nbSalle'] ?? 0;
        
        for ($i = 0; $i < $nbSalles; $i++) {
            $stmt = $pdo->prepare('SELECT nom_salle FROM salle WHERE id_salle = :id_salle');
            $stmt->execute(['id_salle' => $_SESSION['salleUtil'][$i]]);
            $nomsSalles[$i] = $stmt->fetchColumn();
        }

        // 2. RECUPERATION DE LA STRUCTURE DE LA SALLE (Logique d'origine modernisée)
        if (isset($_SESSION['infoCombi'][0][2])) {
            $idSalle = $_SESSION['infoCombi'][0][2];
            
            // Requête PDO sécurisée
            $stmt = $pdo->prepare('SELECT donnee FROM plan, salle WHERE plan.id_plan=salle.id_plan AND id_salle = :idSalle');
            $stmt->execute(['idSalle' => $idSalle]);
            $text = $stmt->fetchColumn();
            
            // Remplacement du vieux "split()" par "explode()"
            $array = explode('-', $text);
            
            $_SESSION['colSalle'] = strlen($array[0]);
            $_SESSION['rangSalle'] = count($array) - 1;
            
            for ($i = 0; $i < $_SESSION['rangSalle']; $i++) {
                for ($j = 0; $j < $_SESSION['colSalle']; $j++) {
                    $_SESSION['structSalle'][$i][$j] = $array[$i][$j];
                }
            }

            // 3. ALGORITHME DE PLACEMENT "AU PIF" (Adapté du code original)
            $nbPU = 0;
            $nbPH = 0;
            $nbCU = 0;
            $_SESSION['idCol'] = [];
            
            for ($j = 0; $j < $_SESSION['colSalle']; $j += 2) {
                $findPlace = 0;
                if ($_SESSION['structSalle'][$_SESSION['rangSalle']-1][$j] != 0) {
                    $_SESSION['idCol'][$nbCU] = $j;
                    $nbCU++;
                } else {
                    while (!($findPlace) && ($j < $_SESSION['colSalle'])) {
                        $j++;
                        if (isset($_SESSION['structSalle'][$_SESSION['rangSalle']-1][$j]) && $_SESSION['structSalle'][$_SESSION['rangSalle']-1][$j] != 0) {
                            $_SESSION['idCol'][$nbCU] = $j;
                            $nbCU++;
                            $findPlace = 1;
                        }
                    }
                }
            }
            
            $_SESSION['placeUtil'] = [];
            $_SESSION['placeHandi'] = [];
            
            for ($i = $_SESSION['rangSalle']-1; $i >= 0; $i--) {
                for ($j = 0; $j < $nbCU; $j++) {
                    if ($_SESSION['structSalle'][$i][$_SESSION['idCol'][$j]] == 1) {
                        $_SESSION['placeUtil'][$nbPU][0] = $i;
                        $_SESSION['placeUtil'][$nbPU][1] = $_SESSION['idCol'][$j];
                        $nbPU++;
                    } else if ($_SESSION['structSalle'][$i][$_SESSION['idCol'][$j]] == 2) {
                        $_SESSION['placeHandi'][$nbPH][0] = $i;
                        $_SESSION['placeHandi'][$nbPH][1] = $_SESSION['idCol'][$j];
                        $nbPH++;
                    }
                }
            }
            
            // Liste étudiants au pif
            $nbEtud = 40;
            $listeIdEtud = [];
            for ($i = 0; $i < $nbEtud; $i++) {
                $listeIdEtud[$i] = $i + 1;
            }
            shuffle($listeIdEtud);
            
            $_SESSION['placement'] = [];
            for ($i = 0; $i < $nbEtud; $i++) {
                if (isset($_SESSION['placeUtil'][$i])) {
                    $_SESSION['placement'][$i][0] = $_SESSION['placeUtil'][$i][0];
                    $_SESSION['placement'][$i][1] = $_SESSION['placeUtil'][$i][1];
                    $_SESSION['placement'][$i][2] = $listeIdEtud[$i];
                }
            }
            
            // On s'assure que le placement de la salle 0 est bien copié pour le Modèle
            $_SESSION['placement'][0] = $_SESSION['placement'];
        }

        // 4. APPEL DE LA VUE
        require_once('views/vue_up_stage2.php');
    }
}
?>