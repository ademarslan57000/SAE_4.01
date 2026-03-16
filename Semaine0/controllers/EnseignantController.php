<?php
// Fichier : controllers/EnseignantController.php

class EnseignantController {

    public function gererEnseignants() {
        // On récupère la connexion PDO existante
        global $pdo; 
        
        $messageErreur = null;

        // 1. AJOUT (Ton code exact)
        if(isset($_POST['ajouter']) && $_POST['ajouter'] == "Ajouter") {
            $stmt = $pdo->prepare('SELECT COUNT(*) a FROM enseignant WHERE nom_ens = :nom_ens AND prenom_ens = :prenom_ens');
            $stmt->execute(['nom_ens' => $_POST['nom_ens'], 'prenom_ens' => $_POST['prenom_ens']]);
            $countex = $stmt->fetchColumn();
            
            if($countex == 0) {
                $search = explode(',','á,à,â,ä,ã,å,ç,é,è,ê,ë,í,ì,î,ï,ñ,ó,ò,ô,ö,õ,ú,ù,û,ü,ý,ÿ');
                $replace = explode(',','a,a,a,a,a,a,c,e,e,e,e,i,i,i,i,n,o,o,o,o,o,u,u,u,u,y,y');
                $name = str_replace($search, $replace, strtolower($_POST['nom_ens']));
                $surname = str_replace($search, $replace, strtolower($_POST['prenom_ens']));
                $login = substr($name,0,4).substr($surname,0,4);
                $pass = "declic";
                
                $stmt = $pdo->prepare('INSERT INTO enseignant (nom_ens, prenom_ens, sexe, login, pass) VALUES (:nom_ens, :prenom_ens, :sexe, :login, :pass)');
                $stmt->execute([
                    'nom_ens' => $_POST['nom_ens'],
                    'prenom_ens' => $_POST['prenom_ens'],
                    'sexe' => $_POST['sexe'],
                    'login' => $login,
                    'pass' => md5($pass)
                ]);
            } else {
                $messageErreur = "Enseignant déjà existant";
            }
        }

        // 2. SUPPRESSION (Ton code exact)
        if(isset($_GET['suppr'])) {
            $stmt = $pdo->prepare('DELETE FROM enseignant WHERE id_ens = :id_ens');
            $stmt->execute(['id_ens' => $_GET['suppr']]);
        }

        // 3. MODIFICATION (Ton code exact)
        if(isset($_POST['validemodif']) && $_POST['validemodif'] == "Valider") {
            $stmt = $pdo->prepare('UPDATE enseignant SET nom_ens = :nom_ens, prenom_ens = :prenom_ens, sexe = :sexe WHERE id_ens = :id_ens');
            $stmt->execute([
                'nom_ens' => $_POST['n_nom_ens'],
                'prenom_ens' => $_POST['n_prenom_ens'],
                'sexe' => $_POST['n_sexe'],
                'id_ens' => $_POST['id_ens']
            ]);
        }

        // 4. RÉCUPÉRATION DES DONNÉES POUR L'AFFICHAGE
        $stmt = $pdo->query('SELECT * FROM enseignant ORDER BY nom_ens');
        $enseignants = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmtCount = $pdo->query('SELECT COUNT(*) a FROM enseignant');
        $countens = $stmtCount->fetchColumn();

        // 5. On appelle la Vue pour afficher tout ça
        require_once('views/vue_gest_ens.php');
    }
}
?>