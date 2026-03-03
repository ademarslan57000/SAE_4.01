<?php
// Fichier : controllers/AuthController.php

class AuthController {

    public function seConnecter() {
        // 1. Initialisation des variables
        $erreur = null;
        $login_saisi = '';

        // 2. Logique de vérification (ton code PHP récupéré)
        if (isset($_POST['connexion'])) {
            if (!empty($_POST['login']) && !empty($_POST['pass'])) {
                
                require_once("config/connexion.php"); // Chemin vers ton nouveau dossier config
                
                try {
                    $login = $_POST['login'];
                    $pass = md5($_POST['pass']); // On garde ton MD5 pour l'instant

                    $sql = 'SELECT count(*) as count, admin FROM enseignant WHERE login = :login AND pass = :pass';
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute(['login' => $login, 'pass' => $pass]);
                    $data = $stmt->fetch();

                    if ($data['count'] == 1) {
                        session_start();
                        $_SESSION['droit'] = $data['admin'];
                        $_SESSION['login'] = $login;
                        header('Location: index.php');
                        exit();
                    } else {
                        $erreur = 'Compte non reconnu.';
                    }
                } catch (PDOException $e) {
                    $erreur = "Erreur de base de données.";
                }
            } else {
                $erreur = 'Au moins un des champs est vide.';
            }
        }

        // 3. Charger la vue
        require_once('views/vue_login.php');
    }
}