<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

$loader = new FilesystemLoader(__DIR__ . '/../views');
$twig = new Environment($loader);

$page = $_GET['page'] ?? 'dashboard';

switch ($page) {
    case 'dashboard':
        echo $twig->render('pages/dashboard.html.twig', [
            'title' => 'Tableau de bord',
            'stats' => [
                'matieres' => 24,
                'enseignants' => 18,
                'salles' => 12,
                'promotions' => 6
            ]
        ]);
        break;

    case 'login':
        echo $twig->render('pages/login.html.twig', [
            'title' => 'Connexion'
        ]);
        break;
    
    case 'matieres':
        try {
    $dsn = "mysql:host=" . trim($_ENV['DB_HOST']) . ";dbname=" . trim($_ENV['DB_NAME']) . ";charset=utf8";
    $pdo = new PDO(
        $dsn, 
        $_ENV['DB_USER'], 
        $_ENV['DB_PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données : ' . $e->getMessage());
}
            $stmt = $pdo->query('SELECT * FROM matiere');
            $matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo $twig->render('pages/matieres.html.twig', [
            'title' => 'Matières',
            'matieres' => $matieres
        ]);
        break;
    
    case 'departements':
        try {
        $dsn = "mysql:host=" . trim($_ENV['DB_HOST']) . ";dbname=" . trim($_ENV['DB_NAME']) . ";charset=utf8";
        $pdo = new PDO(
        $dsn, 
        $_ENV['DB_USER'], 
        $_ENV['DB_PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données : ' . $e->getMessage());
}
            $stmt = $pdo->query('SELECT * FROM departement');
            $departements = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo $twig->render('pages/departements.html.twig', [
            'title' => 'Départements',
            'departements' => $departements
        ]);
        break;
    
    case 'batiments':
        try {
        $dsn = "mysql:host=" . trim($_ENV['DB_HOST']) . ";dbname=" . trim($_ENV['DB_NAME']) . ";charset=utf8";
        $pdo = new PDO(
        $dsn, 
        $_ENV['DB_USER'], 
        $_ENV['DB_PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données : ' . $e->getMessage());
}
            $stmt = $pdo->query('SELECT * FROM batiment');
            $batiments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo $twig->render('pages/batiments.html.twig', [
            'title' => 'Bâtiments',
            'batiments' => $batiments
        ]);
        break;
    
    case 'promotions':
        try {
        $dsn = "mysql:host=" . trim($_ENV['DB_HOST']) . ";dbname=" . trim($_ENV['DB_NAME']) . ";charset=utf8";
        $pdo = new PDO(
        $dsn, 
        $_ENV['DB_USER'], 
        $_ENV['DB_PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données : ' . $e->getMessage());
}
            $stmt = $pdo->query('SELECT * FROM promotion');
            $promotions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo $twig->render('pages/promotions.html.twig', [
            'title' => 'Promotions',
            'promotions' => $promotions
        ]);
        break;

    default:
        http_response_code(404);
        echo $twig->render('pages/dashboard.html.twig', [
            'title' => 'Page introuvable'
        ]);
        break;
}
