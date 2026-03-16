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

// Simple routing
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

switch ($uri) {
    case '/':
    case '/dashboard':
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
    
    case '/login':
        echo $twig->render('pages/login.html.twig', [
            'title' => 'Connexion'
        ]);
        break;
    
    default:
        http_response_code(404);
        echo $twig->render('pages/dashboard.html.twig', [
            'title' => 'Tableau de bord'
        ]);
        break;
}
