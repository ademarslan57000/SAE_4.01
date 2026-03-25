<?php
// 1. Affichage des erreurs (À désactiver en production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. Autoload de Composer (Twig, Dotenv, etc.)
require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use App\Core\Database;

// 3. Démarrage de la session
session_start();

// 4. Chargement des variables d'environnement (.env)
$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

// 5. Inclusion des utilitaires et de la base de données
require_once __DIR__ . '/Core/Helpers.php';
require_once __DIR__ . '/Core/Database.php';

// --- 6. AUTOLOADER AUTOMATIQUE ---
spl_autoload_register(function ($class) {
    // 1. Chemin vers ton dossier de classes
    $baseDir = __DIR__ . '/Core/classes/';

    // 2. On gère tes deux formats de fichiers :
    // Si la classe contient "DAO" (ex: DepartementDAO), on cherche .DAO.class.php
    if (str_contains($class, 'DAO')) {
        // On transforme "DepartementDAO" en "Departement" pour le nom du fichier
        $fileName = str_replace('DAO', '', $class) . '.DAO.class.php';
    } else {
        // Sinon on cherche juste .class.php (ex: Departement.class.php)
        $fileName = $class . '.class.php';
    }

    $file = $baseDir . $fileName;

    // 3. Si le fichier existe, on l'inclut !
    if (file_exists($file)) {
        require_once $file;
    }
});

// 7. Inclusion des Contrôleurs
require_once __DIR__ . '/Controllers/AuthController.php';
require_once __DIR__ . '/Controllers/AdminController.php';
require_once __DIR__ . '/Controllers/PlacementController.php';
require_once __DIR__ . '/Controllers/EtudiantController.php';
require_once __DIR__ . '/Controllers/DashboardController.php';

// 8. Initialisation des objets globaux
$pdo = Database::getInstance()->getConnection();
$loader = new FilesystemLoader(__DIR__ . '/../views');
$twig = new Environment($loader);

// Helper pour récupérer PDO n'importe où
function getPDO()
{
    return Database::getInstance()->getConnection();
}