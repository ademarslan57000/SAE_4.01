<?php
// Fichier : controllers/PromotionController.php

class PromotionController {

    public function gererPromotions() {
        global $pdo;
        $messageAlerte = null;

        // 1. CREATION D'UNE PROMOTION
        if (isset($_POST['envoyer']) && $_POST['envoyer'] == "Ajouter promotion") {
            $stmt = $pdo->prepare('SELECT COUNT(*) as a FROM promotion WHERE nom_promo = :nom_promo AND annee = :annee AND id_dpt = :id_dpt');
            $stmt->execute(['nom_promo' => $_POST['nom_promo'], 'annee' => $_POST['annee'], 'id_dpt' => $_POST['id_dpt']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result['a'] == 0) {
                $stmt = $pdo->prepare('INSERT INTO promotion (nom_promo, annee, id_dpt) VALUES (:nom_promo, :annee, :id_dpt)');
                $stmt->execute(['nom_promo' => $_POST['nom_promo'], 'annee' => $_POST['annee'], 'id_dpt' => $_POST['id_dpt']]);
            } else {
                $messageAlerte = "Promotion déjà existante";
            }
        }

        // 2. CREATION D'UN GROUPE
        if (isset($_POST['envoyer']) && $_POST['envoyer'] == "Ajouter groupe") {
            $stmt = $pdo->prepare('SELECT COUNT(*) as a FROM groupe WHERE nom_groupe = :nom_groupe AND id_promo = :id_promo');
            $stmt->execute(['nom_groupe' => $_POST['nom_groupe'], 'id_promo' => $_POST['id_promo']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result['a'] == 0) {
                $stmt = $pdo->prepare('INSERT INTO groupe (nom_groupe, id_promo, nb_etud) VALUES (:nom_groupe, :id_promo, 0)');
                $stmt->execute(['nom_groupe' => $_POST['nom_groupe'], 'id_promo' => $_POST['id_promo']]);
            } else {
                $messageAlerte = "Groupe déjà existant";
            }
        }

        // 3. SUPPRESSION D'UNE PROMOTION
        if (isset($_GET['suppr'])) {
            $stmt = $pdo->prepare('DELETE FROM promotion WHERE id_promo = :id_promo');
            $stmt->execute(['id_promo' => $_GET['suppr']]);
        }

        // 4. MODIFICATION D'UNE PROMOTION
        if (isset($_POST['validemodif']) && $_POST['validemodif'] == "Valider") {
            $stmt = $pdo->prepare('SELECT COUNT(*) as a FROM promotion WHERE nom_promo = :n_nom_promo AND annee = :n_annee AND id_dpt = :n_id_dpt AND NOT EXISTS (SELECT * FROM departement WHERE id_promo = :id_promo)');
            $stmt->execute(['n_nom_promo' => $_POST['n_nom_promo'], 'n_annee' => $_POST['n_annee'], 'n_id_dpt' => $_POST['n_id_dpt'], 'id_promo' => $_POST['id_promo']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result['a'] == 0) {
                $stmt = $pdo->prepare('UPDATE promotion SET nom_promo = :n_nom_promo, id_dpt = :n_id_dpt, annee = :n_annee WHERE id_promo = :id_promo');
                $stmt->execute(['n_nom_promo' => $_POST['n_nom_promo'], 'n_id_dpt' => $_POST['n_id_dpt'], 'n_annee' => $_POST['n_annee'], 'id_promo' => $_POST['id_promo']]);
            } else {
                $messageAlerte = "Promotion déjà existante";
            }
        }

        // 5. IMPORTATION CSV (Le gros bloc)
        if (isset($_POST['envoiefic']) && $_POST['envoiefic'] == "Importer promotion") {
            $id_promo = $_POST['id_promo']; 
            
            // Suppression des étudiants existants
            $reqNbEtud = $pdo->prepare('SELECT COUNT(*) as a FROM groupe, etudiant WHERE groupe.id_groupe = etudiant.id_groupe AND id_promo = :id_promo'); 
            $reqNbEtud->execute(['id_promo' => $id_promo]);
            if ($reqNbEtud->fetch(PDO::FETCH_ASSOC)['a']) {
                $deleteEtud = $pdo->prepare('DELETE FROM etudiant WHERE id_groupe IN (SELECT id_groupe FROM groupe WHERE id_promo = :id_promo)');
                $deleteEtud->execute(['id_promo' => $id_promo]);
            }
            
            // Récupération des groupes
            $reqTabGroupes = $pdo->prepare('SELECT id_groupe, nom_groupe FROM groupe, promotion WHERE groupe.id_promo = promotion.id_promo AND promotion.id_promo = :id_promo ORDER BY nom_groupe');              
            $reqTabGroupes->execute(['id_promo' => $id_promo]);

            $idGroupes = array();
            $groupes = 0;
            while ($row = $reqTabGroupes->fetch(PDO::FETCH_ASSOC)) {
                $idGroupes[substr($row["nom_groupe"], -1)] = $row["id_groupe"];
                $groupes++;
            }

            if ($groupes == 0) {
                $messageAlerte = "Pas de groupe pour cette promotion, import impossible !";
            } else {
                ini_set("auto_detect_line_endings", true);
                $ok = 0;
                // Attention : Ce n'est pas très sécurisé de rename directement à la racine, mais on garde la logique d'origine pour la Semaine 1
                rename($_FILES['myFile']['tmp_name'], $_FILES['myFile']['name']);
                $fp = fopen($_FILES['myFile']['name'], "r");

                $ligne = 1; 
                while ($tab = fgetcsv($fp, 200, ';')) {
                    $champs = count($tab);
                    $ligne++;
                    if ($ligne == 2) continue; // On saute l'entête
                    
                    for ($i = 1; $i < $champs; $i++) {
                        if ($i % 4 == 1 && $tab[$i] != '') {
                            $groupe = $idGroupes[substr($tab[$i], 0, 1)];
                        } elseif ($i % 4 == 2 && $tab[$i] != '') {
                            $nom = mb_convert_encoding($tab[$i], 'UTF-8', 'ISO-8859-1');
                        } elseif ($i % 4 == 3 && $tab[$i] != '') {
                            $prenom = mb_convert_encoding($tab[$i], 'UTF-8', 'ISO-8859-1');

                            // Insertion
                            $stmt = $pdo->prepare('INSERT INTO etudiant (nom_etudiant, prenom_etudiant, id_groupe) VALUES (:nom, :prenom, :groupe)');
                            $stmt->execute(['nom' => $nom, 'prenom' => $prenom, 'groupe' => $groupe]);

                            // Mise à jour compteur
                            $stmt = $pdo->prepare('SELECT nb_etud FROM groupe WHERE id_groupe = :groupe');
                            $stmt->execute(['groupe' => $groupe]);
                            $nb_etudiant = $stmt->fetch(PDO::FETCH_ASSOC)['nb_etud'] + 1;
                            
                            $stmt = $pdo->prepare('UPDATE groupe SET nb_etud = :nb_etudiant WHERE id_groupe = :groupe');
                            $stmt->execute(['nb_etudiant' => $nb_etudiant, 'groupe' => $groupe]);
                            $ok++;
                        }
                    }
                }
                fclose($fp);
                unlink($_FILES['myFile']['name']); // On supprime le fichier après traitement pour être propre
                
                if ($ok > 0) {
                    $messageAlerte = "La promotion a bien été importée : $ok étudiants importés.";
                } else {
                    $messageAlerte = "Aucun étudiant importé : fichier non conforme !";
                }
            }
        }

        // 6. RECUPERATION DES DONNEES POUR L'AFFICHAGE
        $departements = $pdo->query('SELECT * FROM departement ORDER BY nom_dpt')->fetchAll(PDO::FETCH_ASSOC);
        
        $promotions_dpt = $pdo->query('SELECT * FROM promotion p, departement d WHERE p.id_dpt=d.id_dpt ORDER BY nom_promo')->fetchAll(PDO::FETCH_ASSOC);

        $countpromo = $pdo->query('SELECT COUNT(*) FROM promotion')->fetchColumn();

        // 7. APPEL DE LA VUE
        require_once('views/vue_gest_promo.php');
    }
}
?>