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

require_once __DIR__ . '/../src/Core/Database.php';

// Plus de Matière ici ! On garde que le reste :
require_once __DIR__ . '/../src/Core/classes/Departement.class.php';
require_once __DIR__ . '/../src/Core/classes/Departement.DAO.class.php';

require_once __DIR__ . '/../src/Core/classes/Batiment.class.php';
require_once __DIR__ . '/../src/Core/classes/Batiment.DAO.class.php';

require_once __DIR__ . '/../src/Core/classes/Promotion.class.php';
require_once __DIR__ . '/../src/Core/classes/Promotion.DAO.class.php';

$pdo = getPDO();

$loader = new FilesystemLoader(__DIR__ . '/../views');
$twig = new Environment($loader);

$page = $_GET['page'] ?? 'dashboard';
$baseUrl = $_SERVER['PHP_SELF'];

// --- 1. RÉCUPÉRATION DE L'UTILISATEUR ---
$user = null;
if (!empty($_SESSION['prof_id'])) {
    try {
        $stmt = $pdo->prepare('SELECT id_ens AS id, nom_ens AS nom, prenom_ens AS prenom, sexe, login, admin FROM enseignant WHERE id_ens = :id LIMIT 1');
        $stmt->execute(['id' => $_SESSION['prof_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $user = null;
    }
}

// --- 2. VIGILE DE SÉCURITÉ (RBAC) ---
// Liste des pages réservées uniquement aux administrateurs (Matières retirées)
$pagesAdmin = [
    'departements',
    'batiments',
    'promotions'
];

if (in_array($page, $pagesAdmin)) {
    if (!$user || $user['admin'] != 1) {
        header('Location: ' . $baseUrl . '?page=dashboard');
        exit;
    }
}
// ------------------------------------

// --- 3. LE ROUTEUR (SWITCH) ---
switch ($page) {
    case 'dashboard':
        echo $twig->render('pages/dashboard.html.twig', [
            'title' => 'Tableau de bord',
            'stats' => [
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
                    $stmt = $pdo->prepare('SELECT id_ens AS id, nom_ens AS nom, prenom_ens AS prenom, sexe, login, pass, admin FROM enseignant WHERE login = :login LIMIT 1');
                    $stmt->execute(['login' => $login]);
                    $user_db = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($user_db && (password_verify($password, $user_db['pass']) || md5($password) === $user_db['pass'])) {
                        $_SESSION['prof_id'] = $user_db['id'];
                        $_SESSION['prof_login'] = $user_db['login'];
                        $_SESSION['prof_nom'] = $user_db['nom'];
                        $_SESSION['prof_prenom'] = $user_db['prenom'];
                        $_SESSION['prof_rel'] = $user_db;
                        header('Location: index.php?page=dashboard');
                        exit;
                    }
                    $error = 'Identifiants incorrects.';
                } catch (PDOException $e) {
                    $error = 'Erreur de connexion : ' . $e->getMessage();
                }
            }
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
                    $error = 'Erreur de création de compte : ' . $e->getMessage();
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

    case 'departements':

        $departementDAO = new DepartementDAO($pdo);

        // --- ACTION : AJOUTER ---
        if (isset($_GET['action']) && $_GET['action'] === 'ajouter' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_dpt = trim($_POST['nom_dpt'] ?? '');
            if ($nom_dpt) {
                $nouveauDpt = new Departement(0, $nom_dpt);
                $departementDAO->create($nouveauDpt);
            }
            header('Location: index.php?page=departements');
            exit;
        }

        // --- ACTION : MODIFIER ---
        if (isset($_GET['action']) && $_GET['action'] === 'modifier' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_dpt = trim($_POST['nom_dpt'] ?? '');
            if ($nom_dpt) {
                $dptUpdate = new Departement((int) $_GET['id'], $nom_dpt);
                $departementDAO->update($dptUpdate);
            }
            header('Location: index.php?page=departements');
            exit;
        }

        // --- ACTION : SUPPRIMER ---
        if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
            $departementDAO->delete((int) $_GET['id']);
            header('Location: index.php?page=departements');
            exit;
        }

        echo $twig->render('pages/departements.html.twig', [
            'title' => 'Départements',
            'departements' => $departementDAO->getAll(),
            'user' => $user
        ]);
        break;

    case 'batiments':
        $batimentDAO = new BatimentDAO($pdo);

        // --- ACTION : AJOUTER ---
        if (isset($_GET['action']) && $_GET['action'] === 'ajouter' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_bat = trim($_POST['nom_bat'] ?? '');
            $ad_bat = trim($_POST['ad_bat'] ?? '');

            if ($nom_bat && $ad_bat) {
                $nouveauBatiment = new Batiment(0, $nom_bat, $ad_bat);
                $batimentDAO->create($nouveauBatiment);
            }
            header('Location: index.php?page=batiments');
            exit;
        }

        // --- ACTION : MODIFIER ---
        if (isset($_GET['action']) && $_GET['action'] === 'modifier' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_bat = trim($_POST['nom_bat'] ?? '');
            $ad_bat = trim($_POST['ad_bat'] ?? '');

            if ($nom_bat && $ad_bat) {
                $batimentUpdate = new Batiment((int) $_GET['id'], $nom_bat, $ad_bat);
                $batimentDAO->update($batimentUpdate);
            }
            header('Location: index.php?page=batiments');
            exit;
        }

        // --- ACTION : SUPPRIMER ---
        if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
            $batimentDAO->delete((int) $_GET['id']);
            header('Location: index.php?page=batiments');
            exit;
        }

        // --- AFFICHAGE DE LA PAGE ---
        echo $twig->render('pages/batiments.html.twig', [
            'title' => 'Bâtiments',
            'batiments' => $batimentDAO->getAll(),
            'user' => $user
        ]);
        break;

    case 'promotions':
        $promotionDAO = new PromotionDAO($pdo);
        $listePromos = $promotionDAO->getAll();
        echo $twig->render('pages/promotions.html.twig', [
            'title' => 'Promotions',
            'promotions' => $listePromos,
            'user' => $user
        ]);
        break;

    case 'placement':
        echo $twig->render('pages/placement.html.twig', [
            'title' => 'Gestion des Placements',
            'user' => $user
        ]);
        break;

    case 'nouveau_placement':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id_devoir = (int) $_POST['id_devoir'];
            $id_groupe = (int) $_POST['id_groupe'];
            $id_salle = (int) $_POST['id_salle'];

            header("Location: index.php?page=generer_placement&devoir=$id_devoir&groupe=$id_groupe&salle=$id_salle");
            exit;
        }

        $devoirs = $pdo->query("SELECT * FROM devoir")->fetchAll(PDO::FETCH_ASSOC);
        $groupes = $pdo->query("SELECT * FROM groupe")->fetchAll(PDO::FETCH_ASSOC);
        $salles = $pdo->query("SELECT * FROM salle ORDER BY nom_salle")->fetchAll(PDO::FETCH_ASSOC);

        echo $twig->render('pages/nouveau_placement.html.twig', [
            'title' => 'Nouveau Placement',
            'user' => $user,
            'devoirs' => $devoirs,
            'groupes' => $groupes,
            'salles' => $salles
        ]);
        break;

   case 'generer_placement':
        $id_devoir = (int)($_GET['devoir'] ?? 0);
        $id_groupe = (int)($_GET['groupe'] ?? 0);
        $id_salle = (int)($_GET['salle'] ?? 0);

        if (!$id_devoir || !$id_groupe || !$id_salle) {
            die("Erreur : Paramètres manquants.");
        }

        // 1. Récupération des infos du devoir pour l'affichage
        $stmtDev = $pdo->prepare("SELECT nom_devoir FROM devoir WHERE id_devoir = :id");
        $stmtDev->execute(['id' => $id_devoir]);
        $devoir = $stmtDev->fetch(PDO::FETCH_ASSOC);

        // 2. Récupération des étudiants du groupe
        $stmtEtu = $pdo->prepare("SELECT nom_etudiant, prenom_etudiant FROM etudiant WHERE id_groupe = :id_groupe AND est_actif = 1");
        $stmtEtu->execute(['id_groupe' => $id_groupe]);
        $etudiants = $stmtEtu->fetchAll(PDO::FETCH_ASSOC);

        // 3. Récupération des sièges
        $stmtSiege = $pdo->prepare("SELECT id_siege, coord_x, coord_y FROM siege WHERE id_salle = :id_salle ORDER BY coord_y, coord_x");
        $stmtSiege->execute(['id_salle' => $id_salle]);
        $sieges = $stmtSiege->fetchAll(PDO::FETCH_ASSOC);

        // 4. Vérification de la capacité
        if (count($etudiants) > count($sieges)) {
            die("Erreur : Pas assez de sièges (" . count($sieges) . ") pour les étudiants (" . count($etudiants) . ").");
        }

        // 5. ALGORITHME EN DIRECT (Mélange)
        shuffle($etudiants);

        // On crée un tableau associatif étudiant => siège pour Twig
        $resultatPlacement = [];
        foreach ($etudiants as $index => $etu) {
            $resultatPlacement[] = [
                'etudiant' => $etu['prenom_etudiant'] . " " . $etu['nom_etudiant'],
                'siege'    => $sieges[$index] // contient coord_x et coord_y
            ];
        }

        // 6. Affichage direct du résultat
        echo $twig->render('pages/resultat_placement.html.twig', [
            'title' => 'Résultat du placement',
            'devoir' => $devoir,
            'placements' => $resultatPlacement,
            'user' => $user
        ]);
        break;

    default:
        http_response_code(404);
        echo $twig->render('pages/dashboard.html.twig', [
            'title' => 'Page introuvable',
            'user' => $user
        ]);
        break;
}