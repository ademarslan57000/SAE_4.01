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
// Liste des pages réservées uniquement aux administrateurs
$pagesAdmin = [
    'departements',
    'batiments',
    'promotions',
];

if (in_array($page, $pagesAdmin)) {
    // Si l'utilisateur n'est pas connecté OU n'est pas admin (admin != 1)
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
                    $error = 'Erreur de connexion, réessayez ultérieurement : ' . $e->getMessage();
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

                        // admin = 0 par défaut pour les nouveaux inscrits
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
                // On crée un nouvel objet (ID à 0, la BDD mettra le vrai ID)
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
        // On récupère les informations de l'URL
        $id_devoir = (int) ($_GET['devoir'] ?? 0);
        $id_groupe = (int) ($_GET['groupe'] ?? 0);
        $id_salle = (int) ($_GET['salle'] ?? 0);

        // Sécurité : on vérifie qu'on a bien tout
        if (!$id_devoir || !$id_groupe || !$id_salle) {
            die("Erreur : Paramètres manquants pour le placement.");
        }

        try {
            // On commence une "Transaction" (si une erreur arrive pendant la boucle, on annule tout)
            $pdo->beginTransaction();

            // ÉTAPE 1 : Récupérer les ID des étudiants de ce groupe
            $stmtEtu = $pdo->prepare("SELECT id_etudiant FROM etudiant WHERE id_groupe = :id_groupe");
            $stmtEtu->execute(['id_groupe' => $id_groupe]);
            $etudiants = $stmtEtu->fetchAll(PDO::FETCH_COLUMN); // FETCH_COLUMN crée un tableau simple [1, 2, 3...]

            // ÉTAPE 2 : Récupérer les ID des sièges de cette salle
            $stmtSiege = $pdo->prepare("SELECT id_siege FROM siege WHERE id_salle = :id_salle");
            $stmtSiege->execute(['id_salle' => $id_salle]);
            $sieges = $stmtSiege->fetchAll(PDO::FETCH_COLUMN);

            // ÉTAPE 3 : Vérifier la capacité
            $nbEtudiants = count($etudiants);
            $nbSieges = count($sieges);

            if ($nbEtudiants > $nbSieges) {
                throw new Exception("Impossible : Pas assez de places ($nbSieges sièges) pour les étudiants ($nbEtudiants étudiants).");
            }

            // (Optionnel) Nettoyer les anciens placements pour cet examen pour éviter les doublons
            $stmtClean = $pdo->prepare("DELETE FROM placement WHERE id_devoir = :id_devoir");
            $stmtClean->execute(['id_devoir' => $id_devoir]);

            // ÉTAPE 4 : LA MAGIE DU PLACEMENT ALÉATOIRE ✨
            shuffle($etudiants); // On mélange le tableau des étudiants au hasard !

            // On prépare la requête d'insertion dans la table 'placement'
            $stmtInsert = $pdo->prepare("INSERT INTO placement (id_devoir, id_etudiant, id_siege) VALUES (:id_devoir, :id_etudiant, :id_siege)");

            // On fait une boucle : on prend chaque étudiant et on lui donne une chaise
            foreach ($etudiants as $index => $id_etudiant) {
                $id_siege = $sieges[$index]; // L'étudiant 0 prend le siège 0, l'étudiant 1 prend le siège 1...

                $stmtInsert->execute([
                    'id_devoir' => $id_devoir,
                    'id_etudiant' => $id_etudiant,
                    'id_siege' => $id_siege
                ]);
            }

            $pdo->commit();

            header("Location: index.php?page=placement&success=1");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            die("Erreur de placement : " . $e->getMessage());
        }
        break;

    default:
        http_response_code(404);
        echo $twig->render('pages/dashboard.html.twig', [
            'title' => 'Page introuvable',
            'user' => $user
        ]);
        break;
}