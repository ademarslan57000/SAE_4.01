<?php

class DepartementController {

    public function gererDepartements() {
        global $pdo;
        $messageErreur = null;

        // 1. AJOUT
        if (isset($_POST['ajouter']) && $_POST['ajouter'] == "Ajouter") {
            $stmt = $pdo->prepare('SELECT COUNT(*) as a FROM departement WHERE nom_dpt = :nom_dpt');
            $stmt->execute(['nom_dpt' => $_POST['nom_dpt']]);
            $countex = $stmt->fetchColumn();
            
            if ($countex == 0) {
                $stmt = $pdo->prepare('INSERT INTO departement (nom_dpt) VALUES (:nom_dpt)');
                $stmt->execute(['nom_dpt' => $_POST['nom_dpt']]);
            } else {
                $messageErreur = "Département déjà existant";
            }
        }

        // 2. SUPPRESSION
        if (isset($_GET['suppr'])) {
            $stmt = $pdo->prepare('DELETE FROM departement WHERE id_dpt = :id_dpt');
            $stmt->execute(['id_dpt' => $_GET['suppr']]);
        }

        // 3. MODIFICATION
        if (isset($_POST['validemodif']) && $_POST['validemodif'] == "Valider") {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM departement WHERE nom_dpt = :nom_dpt AND id_dpt != :id_dpt');
            $stmt->execute(['nom_dpt' => $_POST['n_nom_dpt'], 'id_dpt' => $_POST['id_dpt']]);
            $countex = $stmt->fetchColumn();
            
            if ($countex == 0) {
                $stmt = $pdo->prepare('UPDATE departement SET nom_dpt = :nom_dpt WHERE id_dpt = :id_dpt');
                $stmt->execute(['nom_dpt' => $_POST['n_nom_dpt'], 'id_dpt' => $_POST['id_dpt']]);
            } else {
                $messageErreur = "Département déjà existant";
            }
        }

        // 4. RÉCUPÉRATION DES DONNÉES
        $stmt = $pdo->query('SELECT COUNT(*) as a FROM departement');
        $countdpt = $stmt->fetchColumn();

        $stmt = $pdo->query('SELECT * FROM departement ORDER BY nom_dpt');
        $departements = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 5. APPEL DE LA VUE
        require_once('views/vue_gest_dpt.php');
    }
}
?>