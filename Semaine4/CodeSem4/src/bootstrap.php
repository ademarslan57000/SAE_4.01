<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use App\Core\Database;

session_start();

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

require_once __DIR__ . '/Core/Helpers.php';
require_once __DIR__ . '/Core/Database.php';

spl_autoload_register(function ($class) {
    $baseDir = __DIR__ . '/Core/classes/';


    if (str_contains($class, 'DAO')) {
        $fileName = str_replace('DAO', '', $class) . '.DAO.class.php';
    } else {
        $fileName = $class . '.class.php';
    }

    $file = $baseDir . $fileName;
    if (file_exists($file)) {
        require_once $file;
    }
});

require_once __DIR__ . '/Controllers/AuthController.php';
require_once __DIR__ . '/Controllers/AdminController.php';
require_once __DIR__ . '/Controllers/PlacementController.php';
require_once __DIR__ . '/Controllers/EtudiantController.php';
require_once __DIR__ . '/Controllers/DashboardController.php';

$pdo = Database::getInstance()->getConnection();
$loader = new FilesystemLoader(__DIR__ . '/../views');
$twig = new Environment($loader);

function getPDO()
{
    return Database::getInstance()->getConnection();
}