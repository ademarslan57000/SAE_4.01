<?php
require_once("ptrim.php");

try {
    $dsn = 'mysql:host=devbdd.iutmetz.univ-lorraine.fr;dbname=e16595u_SAE401;charset=utf8';
    $username = 'e16595u_appli';
    $password = '32408618';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,  // Pour lever une exception en cas d'erreur
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,  // Pour obtenir des résultats sous forme de tableau associatif
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8"
    ];

    // Création de la connexion PDO
    $pdo = new PDO($dsn, $username, $password, $options);

    //echo "Connexion réussie !";
} catch (PDOException $e) {
    // En cas d'erreur, on attrape l'exception et affiche le message d'erreur
    die("Erreur de connexion : " . $e->getMessage());
}
?>