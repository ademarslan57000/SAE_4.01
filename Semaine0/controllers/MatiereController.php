<?php
// Fichier : controllers/MatiereController.php

class MatiereController {

    public function gererMatieres() {
        global $pdo;
        $messageErreur = null;

        // 1. AJOUT
        if (isset($_POST['ajouter']) && $_POST['ajouter'] == "Ajouter") {
            $stmt = $pdo->prepare('SELECT COUNT(*) as a FROM matiere WHERE nom_mat = :nom_mat AND id_promo = :id_promo');
            $stmt->execute(['nom_mat' => $_POST['nom_mat'], 'id_promo' => $_POST['prom']]);
            $countex = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($countex['a'] == 0) {
                $stmt = $pdo->prepare('INSERT INTO matiere (nom_mat, id_promo) VALUES (:nom_mat, :id_promo)');
                $stmt->execute(['nom_mat' => $_POST['nom_mat'], 'id_promo' => $_POST['prom']]);
            } else {
                $messageErreur = "Matière déjà existante";
            }
        }

        // 2. SUPPRESSION
        if (isset($_GET['suppr'])) {
            $stmt = $pdo->prepare('DELETE FROM matiere WHERE id_mat = :id_mat');
            $stmt->execute(['id_mat' => $_GET['suppr']]);
        }

        // 3. MODIFICATION
        if (isset($_POST['validemodif']) && $_POST['validemodif'] == "Valider") {
            $stmt = $pdo->prepare('UPDATE matiere SET nom_mat = :nom_mat, id_promo = :id_promo WHERE id_mat = :id_mat');
            $stmt->execute([
                'nom_mat' => $_POST['n_nom_mat'],
                'id_promo' => $_POST['n_promo_mat'],
                'id_mat' => $_POST['id_mat']
            ]);
        }

        // 4. RÉCUPÉRATION DES DONNÉES POUR LA VUE
        // Liste des promotions (pour les menus déroulants)
        $stmt = $pdo->query('SELECT * FROM promotion, departement WHERE promotion.id_dpt=departement.id_dpt ORDER BY nom_promo');
        $promotions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Liste des matières (pour le tableau)
        $stmt = $pdo->query('SELECT * FROM matiere, promotion, departement WHERE matiere.id_promo=promotion.id_promo AND promotion.id_dpt=departement.id_dpt ORDER BY nom_promo, nom_mat, nom_dpt');
        $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Compteur de matières
        $stmt = $pdo->query('SELECT COUNT(*) as a FROM matiere');
        $countmat = $stmt->fetch(PDO::FETCH_ASSOC)['a'];

        // 5. APPEL DE LA VUE
        require_once('views/vue_gest_mat.php');
    }
}
?>