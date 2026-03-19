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

function getPDO()
{
    return Database::getInstance()->getConnection();
}

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

$loader = new FilesystemLoader(__DIR__ . '/../views');
$twig = new Environment($loader);

$page = $_GET['page'] ?? 'dashboard';
$baseUrl = $_SERVER['PHP_SELF'];

// user info from session
$user = null;
if (!empty($_SESSION['prof_id'])) {
    try {
        $pdo = getPDO();
        $stmt = $pdo->prepare('SELECT id_ens AS id, nom_ens AS nom, prenom_ens AS prenom, sexe, login, admin FROM enseignant WHERE id_ens = :id LIMIT 1');
        $stmt->execute(['id' => $_SESSION['prof_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $user = null;
    }
}

switch ($page) {
    case 'dashboard':
        echo $twig->render('pages/dashboard.html.twig', [
            'title' => 'Tableau de bord',
            'stats' => [
                'matieres' => 24,
                'enseignants' => 18,
                'salles' => 12,
                'promotions' => 6
            ],
            'user' => $user,
            'base_url' => $baseUrl,
        ]);
        break;

    case 'login':
        $error = null;
        $success = isset($_GET['success']) ? 'Votre compte a été créé avec succès. Connectez-vous maintenant.' : null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $login = trim($_POST['login'] ?? '');
            $password = trim($_POST['password'] ?? '');

            if (!$login || !$password) {
                $error = 'Veuillez renseigner votre identifiant et mot de passe.';
            } else {
                try {
                    $pdo = getPDO();
                    $stmt = $pdo->prepare('SELECT id_ens AS id, nom_ens AS nom, prenom_ens AS prenom, sexe, login, pass FROM enseignant WHERE login = :login LIMIT 1');
                    $stmt->execute(['login' => $login]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($user && (password_verify($password, $user['pass']) || md5($password) === $user['pass'])) {
                        $_SESSION['prof_id'] = $user['id'];
                        $_SESSION['prof_login'] = $user['login'];
                        $_SESSION['prof_nom'] = $user['nom'];
                        $_SESSION['prof_prenom'] = $user['prenom'];
                        $_SESSION['prof_rel'] = $user;
                        header('Location: index.php?page=dashboard');
                        exit;
                    }

                    $error = 'Identifiants incorrects.';
                } catch (PDOException $e) {
                    $error = 'Erreur de connexion, réessayez ultérieurement : ' . $e->getMessage();
                }
            }
        } else {
            $login = '';
        }

        echo $twig->render('pages/login.html.twig', [
            'title' => 'Connexion',
            'error' => $error,
            'login' => $login ?? '',
            'success' => $success,
            'base_url' => $baseUrl,
        ]);
        break;

    case 'register':
        $error = null;
        $success = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom = trim($_POST['nom'] ?? '');
            $prenom = trim($_POST['prenom'] ?? '');
            $login = trim($_POST['login'] ?? '');
            $password = trim($_POST['password'] ?? '');
            $passwordConfirm = trim($_POST['password_confirm'] ?? '');
            $sexe = trim($_POST['sexe'] ?? 'M');

            if (!$nom || !$prenom || !$login || !$password || !$passwordConfirm || !$sexe) {
                $error = 'Tous les champs sont obligatoires.';
            } elseif ($password !== $passwordConfirm) {
                $error = 'Les mots de passe ne correspondent pas.';
            } else {
                try {
                    $pdo = getPDO();
                    $stmt = $pdo->prepare('SELECT count(*) FROM enseignant WHERE login = :login');
                    $stmt->execute(['login' => $login]);
                    if ($stmt->fetchColumn() > 0) {
                        $error = 'Cet identifiant existe déjà.';
                    } else {
                        $nextIdStmt = $pdo->query('SELECT COALESCE(MAX(id_ens), 0) + 1 AS next_id FROM enseignant');
                        $nextId = (int) $nextIdStmt->fetchColumn();
                        $hash = password_hash($password, PASSWORD_DEFAULT);

                        $stmt = $pdo->prepare('INSERT INTO enseignant (id_ens, nom_ens, prenom_ens, sexe, login, pass, admin) VALUES (:id_ens, :nom, :prenom, :sexe, :login, :password, 0)');
                        $stmt->execute([
                            'id_ens' => $nextId,
                            'nom' => $nom,
                            'prenom' => $prenom,
                            'sexe' => $sexe,
                            'login' => $login,
                            'password' => $hash,
                        ]);

                        header('Location: index.php?page=login&success=1');
                        exit;
                    }
                } catch (PDOException $e) {
                    $error = 'Erreur de création de compte, réessayez ultérieurement : ' . $e->getMessage();
                }
            }
        }

        echo $twig->render('pages/register.html.twig', [
            'title' => 'Création de compte',
            'error' => $error,
            'nom' => $nom ?? '',
            'prenom' => $prenom ?? '',
            'login' => $login ?? '',
            'sexe' => $sexe ?? 'M',
            'success' => $success,
            'base_url' => $baseUrl,
        ]);
        break;

    case 'profile':
        if (!$user) {
            header('Location: ' . $baseUrl . '?page=login');
            exit;
        }

        echo $twig->render('pages/profile.html.twig', [
            'title' => 'Profil',
            'user' => $user,
            'base_url' => $baseUrl,
        ]);
        break;

    case 'logout':
        session_unset();
        session_destroy();
        header('Location: ' . $baseUrl . '?page=login');
        exit;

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
