<?php

class BatimentController {

    public function gererBatiments() {
        global $pdo;
        $messageErreur = null;

        // 1. AJOUT
        if (isset($_POST['ajouter']) && $_POST['ajouter'] == "Ajouter") {
            $countex = $pdo->prepare('SELECT COUNT(*) as a FROM batiment WHERE nom_bat = :nom_bat');
            $countex->execute(['nom_bat' => $_POST['nom_bat']]);
            $countResult = $countex->fetch(PDO::FETCH_ASSOC);
            
            if ($countResult['a'] == 0) {
                $insert = $pdo->prepare('INSERT INTO batiment (nom_bat, ad_bat) VALUES (:nom_bat, :ad_bat)');
                $insert->execute(['nom_bat' => $_POST['nom_bat'], 'ad_bat' => $_POST['ad_bat']]);
            } else {
                $messageErreur = "Bâtiment déjà existant";
            }
        }

        // 2. SUPPRESSION
        if (isset($_GET['suppr'])) {
            $suppr = $pdo->prepare('DELETE FROM batiment WHERE id_bat = :id_bat');
            $suppr->execute(['id_bat' => $_GET['suppr']]);
        }

        // 3. MODIFICATION
        if (isset($_POST['validemodif']) && $_POST['validemodif'] == "Valider") {
            $update = $pdo->prepare('UPDATE batiment SET nom_bat = :nom_bat, ad_bat = :ad_bat WHERE id_bat = :id_bat');
            $update->execute([
                'nom_bat' => $_POST['n_nom_bat'],
                'ad_bat' => $_POST['n_ad_bat'],
                'id_bat' => $_POST['id_bat']
            ]);
        }

        // 4. RÉCUPÉRATION DES DONNÉES
        $countbat = $pdo->query('SELECT COUNT(*) as a FROM batiment');
        $countResult = $countbat->fetch(PDO::FETCH_ASSOC)['a'];

        $query1 = $pdo->query('SELECT * FROM batiment ORDER BY nom_bat');
        $batiments = $query1->fetchAll(PDO::FETCH_ASSOC);

        // 5. APPEL DE LA VUE
        require_once('views/vue_gest_bat.php');
    }
}
?>