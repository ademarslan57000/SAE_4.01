<?php
// Fichier : controllers/GroupeController.php

class GroupeController {

    public function gererGroupes() {
        global $pdo;
        
        // Si aucune promo n'est spécifiée, on retourne à la gestion des promos
        if (!isset($_GET['promo'])) {
            header('Location: index.php?p=gest_promo');
            exit();
        }
        $promo = $_GET['promo'];

        // ==========================================
        // 1. TRAITEMENT DES FORMULAIRES (POST & GET)
        // ==========================================

        // AJOUT ETUDIANT
        if (isset($_POST['envoyer']) && $_POST['envoyer'] == "Ajouter étudiant") {
            try {
                $countex = $pdo->prepare('SELECT COUNT(*) a FROM etudiant WHERE nom_etudiant = :nom_etudiant AND prenom_etudiant = :prenom_etudiant AND tiers_temps = :tiers_temps AND mob_reduite = :mob_reduite AND id_groupe = :id_groupe');
                $countex->execute([
                    'nom_etudiant' => $_POST['nom_etudiant'], 'prenom_etudiant' => $_POST['prenom_etudiant'],
                    'tiers_temps' => $_POST['tiers_temps'] ?? 0, 'mob_reduite' => $_POST['mob_reduite'] ?? 0,
                    'id_groupe' => $_POST['id_groupe']
                ]);

                if ($countex->fetchColumn() == 0) {
                    $mr = $_POST['mob_reduite'] ?? 0;
                    $tt = $_POST['tiers_temps'] ?? 0;
                    
                    $insertEtudiant = $pdo->prepare('INSERT INTO etudiant (nom_etudiant, prenom_etudiant, id_groupe, tiers_temps, mob_reduite) VALUES (:nom_etudiant, :prenom_etudiant, :id_groupe, :tiers_temps, :mob_reduite)');
                    $insertEtudiant->execute([
                        'nom_etudiant' => strtoupper($_POST['nom_etudiant']), 'prenom_etudiant' => ucfirst($_POST['prenom_etudiant']),
                        'id_groupe' => $_POST['id_groupe'], 'tiers_temps' => $tt, 'mob_reduite' => $mr
                    ]);

                    // Mise à jour du nombre d'étudiants dans le groupe
                    $nbEtudQuery = $pdo->prepare('SELECT nb_etud FROM groupe WHERE id_groupe = :id_groupe');
                    $nbEtudQuery->execute(['id_groupe' => $_POST['id_groupe']]);
                    $nb_etud = $nbEtudQuery->fetchColumn() + 1;

                    $updateGroupe = $pdo->prepare('UPDATE groupe SET nb_etud = :nb_etud WHERE id_groupe = :id_groupe');
                    $updateGroupe->execute(['nb_etud' => $nb_etud, 'id_groupe' => $_POST['id_groupe']]);
                } else {
                    echo '<script>alert("Étudiant déjà existant");</script>';
                }
            } catch (PDOException $e) {
                echo '<script>alert("Erreur base de données");</script>';
            }
        }

        // SUPPRESSION GROUPE
        if (isset($_GET['suppr2'])) {
            $deleteGroupe = $pdo->prepare('DELETE FROM groupe WHERE id_groupe = :id_groupe');
            $deleteGroupe->execute(['id_groupe' => $_GET['suppr2']]);
        }

        // MODIFICATION GROUPE
        if (isset($_POST['validemodif']) && $_POST['validemodif'] == "Modifier") {
            $countgrp = $pdo->prepare('SELECT COUNT(*) a FROM groupe WHERE nom_groupe = :nom_groupe AND id_promo = :id_promo AND NOT EXISTS (SELECT * FROM promotion WHERE id_groupe = :id_groupe)');
            $countgrp->execute(['nom_groupe' => $_POST['n_nom_groupe'], 'id_promo' => $promo, 'id_groupe' => $_POST['id_groupe']]);

            if ($countgrp->fetchColumn() == 0) {
                $updateGroupe = $pdo->prepare('UPDATE groupe SET nom_groupe = :nom_groupe WHERE id_groupe = :id_groupe');
                $updateGroupe->execute(['nom_groupe' => $_POST['n_nom_groupe'], 'id_groupe' => $_POST['id_groupe']]);
            } else {
                echo '<script>alert("Groupe déjà existant");</script>';
            }
        }

        // SUPPRESSION ETUDIANT
        if (isset($_GET['suppr'])) {
            $deleteEtudiant = $pdo->prepare('DELETE FROM etudiant WHERE id_etudiant = :id_etudiant');
            $deleteEtudiant->execute(['id_etudiant' => $_GET['suppr']]);
        }

        // MODIFICATION ETUDIANT
        if (isset($_POST['validemodif']) && $_POST['validemodif'] == "Valider") {
            $countex = $pdo->prepare('SELECT COUNT(*) a FROM etudiant WHERE nom_etudiant = :nom_etudiant AND prenom_etudiant = :prenom_etudiant AND tiers_temps = :tiers_temps AND mob_reduite = :mob_reduite AND id_groupe = :id_groupe AND id_etudiant != :id_etudiant');
            $countex->execute([
                'nom_etudiant' => $_POST['n_nom_etudiant'], 'prenom_etudiant' => $_POST['n_prenom_etudiant'],
                'tiers_temps' => $_POST['n_tiers_temps'], 'mob_reduite' => $_POST['n_mob_reduite'],
                'id_groupe' => $_POST['n_id_groupe'], 'id_etudiant' => $_POST['id_etudiant']
            ]);

            if ($countex->fetchColumn() == 0) {
                $updateEtudiant = $pdo->prepare('UPDATE etudiant SET nom_etudiant = :nom_etudiant, prenom_etudiant = :prenom_etudiant, tiers_temps = :tiers_temps, mob_reduite = :mob_reduite, id_groupe = :id_groupe WHERE id_etudiant = :id_etudiant');
                $updateEtudiant->execute([
                    'nom_etudiant' => strtoupper($_POST['n_nom_etudiant']), 'prenom_etudiant' => ucfirst($_POST['n_prenom_etudiant']),
                    'tiers_temps' => $_POST['n_tiers_temps'], 'mob_reduite' => $_POST['n_mob_reduite'],
                    'id_groupe' => $_POST['n_id_groupe'], 'id_etudiant' => $_POST['id_etudiant']
                ]);
            } else {
                echo '<script>alert("Étudiant déjà existant");</script>';
            }
        }

        // ==========================================
        // 2. RECUPERATION DES DONNEES POUR LA VUE
        // ==========================================

        // Infos Promo
        $nomPromoQuery = $pdo->prepare('SELECT nom_promo FROM promotion WHERE id_promo = :promo');
        $nomPromoQuery->execute(['promo' => $promo]);
        $nom_promo = $nomPromoQuery->fetchColumn();

        $nomDptQuery = $pdo->prepare('SELECT nom_dpt FROM promotion p, departement d WHERE p.id_dpt = d.id_dpt AND id_promo = :promo');
        $nomDptQuery->execute(['promo' => $promo]);
        $nom_dpt = $nomDptQuery->fetchColumn();

        // Infos Groupes et Etudiants
        $queryGrp = $pdo->prepare('SELECT * FROM groupe WHERE id_promo = :promo ORDER BY nom_groupe');
        $queryGrp->execute(['promo' => $promo]);
        $groupes = $queryGrp->fetchAll(PDO::FETCH_ASSOC);

        foreach ($groupes as &$g) {
            // On compte les étudiants du groupe ici (plus besoin de requête dans la Vue)
            $nbEtudQuery = $pdo->prepare('SELECT COUNT(*) FROM etudiant WHERE id_groupe = :id_groupe');
            $nbEtudQuery->execute(['id_groupe' => $g['id_groupe']]);
            $g['nb_etud_calc'] = $nbEtudQuery->fetchColumn();

            // On récupère les étudiants de ce groupe
            $queryEtud = $pdo->prepare('SELECT * FROM etudiant WHERE id_groupe = :id_groupe ORDER BY nom_etudiant, prenom_etudiant');
            $queryEtud->execute(['id_groupe' => $g['id_groupe']]);
            $g['etudiants'] = $queryEtud->fetchAll(PDO::FETCH_ASSOC);
        }
        unset($g);

        // Appel de la vue
        require_once('views/vue_gest_grp.php');
    }
}
?>