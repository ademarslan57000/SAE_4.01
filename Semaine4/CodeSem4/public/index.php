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

function getBatimentMap(array $batiments): array
{
    $map = [];
    foreach ($batiments as $bat) {
        if (is_array($bat) && isset($bat['id_bat'])) {
            $map[(int) $bat['id_bat']] = $bat['nom_bat'];
        } elseif (is_object($bat) && method_exists($bat, 'getIdBat')) {
            $map[(int) $bat->getIdBat()] = $bat->getNomBat();
        }
    }
    return $map;
}

function parseSalleName(string $name): array
{
    $raw = trim($name);
    $normalized = preg_replace('/\s+/', ' ', $raw);

    if (preg_match('/^Amphi\s*([A-Za-z0-9]*)$/i', $normalized, $m)) {
        $suffix = strtoupper(trim($m[1]));
        if ($suffix === '') {
            return ['type' => 0, 'subType' => 'A', 'number' => null];
        }
        if (ctype_digit($suffix)) {
            return ['type' => 0, 'subType' => 'N', 'number' => (int) $suffix];
        }
        return ['type' => 0, 'subType' => 'L', 'letter' => $suffix];
    }

    if (preg_match('/^([A-Za-z])\s*([0-9]+)$/i', $normalized, $m)) {
        return ['type' => 1, 'letter' => strtoupper($m[1]), 'number' => (int) $m[2]];
    }

    if (preg_match('/^([A-Za-z])$/i', $normalized, $m)) {
        return ['type' => 1, 'letter' => strtoupper($m[1]), 'number' => 0];
    }

    return ['type' => 2, 'key' => strtoupper($normalized)];
}

function compareSalleNames(string $a, string $b): int
{
    $pA = parseSalleName($a);
    $pB = parseSalleName($b);

    if ($pA['type'] < $pB['type']) {
        return -1;
    }
    if ($pA['type'] > $pB['type']) {
        return 1;
    }

    if ($pA['type'] === 0) {
        if (($pA['subType'] ?? '') !== ($pB['subType'] ?? '')) {
            return strcmp($pA['subType'] ?? '', $pB['subType'] ?? '');
        }

        if (isset($pA['number']) && isset($pB['number'])) {
            return $pA['number'] <=> $pB['number'];
        }

        if (isset($pA['letter']) && isset($pB['letter'])) {
            return strcmp($pA['letter'], $pB['letter']);
        }

        return strcmp(strtoupper($a), strtoupper($b));
    }

    if ($pA['type'] === 1) {
        if ($pA['letter'] !== $pB['letter']) {
            return strcmp($pA['letter'], $pB['letter']);
        }
        return ($pA['number'] ?? 0) <=> ($pB['number'] ?? 0);
    }

    return strcmp(strtoupper($a), strtoupper($b));
}

function sortSalles(array &$salles, array $batiments): void
{
    $batMap = getBatimentMap($batiments);

    usort($salles, function ($a, $b) use ($batMap) {
        $batA = '';
        $batB = '';
        $nomA = '';
        $nomB = '';

        if (is_object($a) && method_exists($a, 'getIdBat')) {
            $batA = $batMap[(int) $a->getIdBat()] ?? '';
            $nomA = method_exists($a, 'getNomSalle') ? $a->getNomSalle() : '';
        } elseif (is_array($a)) {
            $batA = $batMap[(int) $a['id_bat']] ?? '';
            $nomA = $a['nom_salle'] ?? '';
        }

        if (is_object($b) && method_exists($b, 'getIdBat')) {
            $batB = $batMap[(int) $b->getIdBat()] ?? '';
            $nomB = method_exists($b, 'getNomSalle') ? $b->getNomSalle() : '';
        } elseif (is_array($b)) {
            $batB = $batMap[(int) $b['id_bat']] ?? '';
            $nomB = $b['nom_salle'] ?? '';
        }

        $cmp = strcasecmp($batA, $batB);
        if ($cmp !== 0) {
            return $cmp;
        }

        return compareSalleNames($nomA, $nomB);
    });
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

require_once __DIR__ . '/../src/Core/classes/Salle.class.php';
require_once __DIR__ . '/../src/Core/classes/Salle.DAO.class.php';

require_once __DIR__ . '/../src/Core/classes/Etudiant.class.php';
require_once __DIR__ . '/../src/Core/classes/Etudiant.DAO.class.php';

require_once __DIR__ . '/../src/Core/classes/Groupe.class.php';
require_once __DIR__ . '/../src/Core/classes/Groupe.DAO.class.php';

require_once __DIR__ . '/../src/Core/classes/Salle.class.php';
require_once __DIR__ . '/../src/Core/classes/Salle.DAO.class.php';

$pdo = getPDO();

$loader = new FilesystemLoader(__DIR__ . '/../views');
$twig = new Environment($loader);

// PAGE PAR DÉFAUT : login
$page = $_GET['page'] ?? 'login';
$baseUrl = $_SERVER['PHP_SELF'];

// --- 1. RÉCUPÉRATION DE L'UTILISATEUR ---
$user = null;
if (!empty($_SESSION['prof_id'])) {
    try {
        $stmt = $pdo->prepare('SELECT id_ens AS id, nom_ens AS nom, prenom_ens AS prenom, login, admin FROM enseignant WHERE id_ens = :id LIMIT 1');
        $stmt->execute(['id' => $_SESSION['prof_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $user = null;
    }
} elseif (isset($_COOKIE['remember_me'])) {
    // RESTAURATION VIA COOKIE SI LE NAVIGATEUR A ÉTÉ FERMÉ
    try {
        $stmt = $pdo->prepare('SELECT id_ens AS id, nom_ens AS nom, prenom_ens AS prenom, login, admin FROM enseignant WHERE id_ens = :id LIMIT 1');
        $stmt->execute(['id' => $_COOKIE['remember_me']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $_SESSION['prof_id'] = $user['id'];
            $_SESSION['prof_login'] = $user['login'];
            $_SESSION['prof_nom'] = $user['nom'];
            $_SESSION['prof_prenom'] = $user['prenom'];
            $_SESSION['prof_rel'] = $user; // Important pour que la session soit complète
        }
    } catch (PDOException $e) {
        $user = null;
    }
}

// --- 1.5 OBLIGATION DE CONNEXION ---
$pagesPubliques = ['login', 'register'];

// Si visiteur non connecté -> on le force sur login
if (!$user && !in_array($page, $pagesPubliques)) {
    header('Location: ' . $baseUrl . '?page=login');
    exit;
}

// Si utilisateur connecté veut aller sur login/register -> on l'envoie sur dashboard
if ($user && in_array($page, $pagesPubliques)) {
    header('Location: ' . $baseUrl . '?page=dashboard');
    exit;
}

// --- 2. VIGILE DE SÉCURITÉ (RBAC) ---
$pagesAdmin = [
    'departements',
    'batiments',
    'promotions',
    'salles',
    'config_salle'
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
        $prof_id = $_SESSION['prof_id'] ?? 0;

        // 1. On récupère les activités (comme avant)
        $stmtAct = $pdo->prepare("
            SELECT 
                nom_devoir as titre, 
                DATE_FORMAT(date_devoir, '%d/%m/%Y') as date_fr,
                id_devoir,
                date_devoir
            FROM devoir 
            WHERE date_devoir IS NOT NULL 
              AND date_devoir != '0000-00-00'
              AND id_ens = :prof_id
            ORDER BY ABS(DATEDIFF(date_devoir, NOW())) ASC
            LIMIT 5
        ");
        $stmtAct->execute(['prof_id' => $prof_id]);
        $activites = $stmtAct->fetchAll(PDO::FETCH_ASSOC);

        // 2. 🌟 NOUVEAU : On compte les vraies statistiques dans la base de données
        $nb_enseignants = $pdo->query("SELECT COUNT(*) FROM enseignant")->fetchColumn();
        $nb_salles = $pdo->query("SELECT COUNT(*) FROM salle")->fetchColumn();
        $nb_promotions = $pdo->query("SELECT COUNT(*) FROM promotion")->fetchColumn();
        $nb_etudiants = $pdo->query("SELECT COUNT(*) FROM etudiant")->fetchColumn();

        // 3. On envoie tout à Twig
        echo $twig->render('pages/dashboard.html.twig', [
            'title' => 'Tableau de bord',
            'stats' => [
                'enseignants' => $nb_enseignants,
                'salles' => $nb_salles,
                'promotions' => $nb_promotions,
                'etudiants' => $nb_etudiants // La nouvelle stat !
            ],
            'user' => $user,
            'activites' => $activites,
            'base_url' => $baseUrl,
            'current_page' => $page,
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
                    $stmt = $pdo->prepare('SELECT id_ens AS id, nom_ens AS nom, prenom_ens AS prenom, login, pass, admin FROM enseignant WHERE login = :login LIMIT 1');
                    $stmt->execute(['login' => $login]);
                    $user_db = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($user_db && (password_verify($password, $user_db['pass']) || md5($password) === $user_db['pass'])) {
                        $_SESSION['prof_id'] = $user_db['id'];
                        $_SESSION['prof_login'] = $user_db['login'];
                        $_SESSION['prof_nom'] = $user_db['nom'];
                        $_SESSION['prof_prenom'] = $user_db['prenom'];
                        $_SESSION['prof_rel'] = $user_db;

                        // CRÉATION DU COOKIE SI LA CASE EST COCHÉE (valable 30 jours)
                        if (isset($_POST['remember_me'])) {
                            setcookie('remember_me', $user_db['id'], time() + (30 * 24 * 3600), "/");
                        }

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
        $errors = [];
        $success = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom = trim($_POST['nom'] ?? '');
            $prenom = trim($_POST['prenom'] ?? '');
            $login = trim($_POST['login'] ?? '');
            $password = trim($_POST['password'] ?? '');
            $passwordConfirm = trim($_POST['password_confirm'] ?? '');

            if (!$nom || !$prenom || !$login || !$password || !$passwordConfirm) {
                $errors['general'] = 'Tous les champs sont obligatoires.';
            } else {
                if (strlen($password) < 6) {
                    $errors['password'] = 'Le mot de passe doit faire au moins 6 caractères.';
                }

                if ($password !== $passwordConfirm) {
                    $errors['password_confirm'] = 'Les mots de passe ne correspondent pas.';
                }

                if (empty($errors)) {
                    try {
                        $stmt = $pdo->prepare('SELECT count(*) FROM enseignant WHERE login = :login');
                        $stmt->execute(['login' => $login]);

                        if ($stmt->fetchColumn() > 0) {
                            $errors['login'] = 'Cet identifiant est déjà utilisé.';
                        } else {
                            $nextIdStmt = $pdo->query('SELECT COALESCE(MAX(id_ens), 0) + 1 AS next_id FROM enseignant');
                            $nextId = (int) $nextIdStmt->fetchColumn();
                            $hash = password_hash($password, PASSWORD_DEFAULT);

                            $stmt = $pdo->prepare('INSERT INTO enseignant (id_ens, nom_ens, prenom_ens, login, pass, admin) VALUES (:id_ens, :nom, :prenom, :login, :password, 0)');
                            $stmt->execute([
                                'id_ens' => $nextId,
                                'nom' => $nom,
                                'prenom' => $prenom,
                                'login' => $login,
                                'password' => $hash,
                            ]);

                            header('Location: index.php?page=login&success=1');
                            exit;
                        }
                    } catch (PDOException $e) {
                        $errors['general'] = 'Erreur de création de compte : ' . $e->getMessage();
                    }
                }
            }
        }

        echo $twig->render('pages/register.html.twig', [
            'title' => 'Création de compte',
            'errors' => $errors,
            'nom' => $nom ?? '',
            'prenom' => $prenom ?? '',
            'login' => $login ?? '',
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
        // Suppression du cookie à la déconnexion
        setcookie('remember_me', '', time() - 3600, '/');
        header('Location: ' . $baseUrl . '?page=login');
        exit;

    case 'departements':
        $departementDAO = new DepartementDAO($pdo);

        $erreur = null;
        if (isset($_GET['erreur'])) {
            if ($_GET['erreur'] === 'doublon') {
                $erreur = "Cette promotion existe déjà pour cette année !";
            } elseif ($_GET['erreur'] === 'trop_long') {
                $erreur = "Le nom ne doit pas dépasser 30 caractères !";
            }
        }

        // --- ACTION : AJOUTER ---
        if (isset($_GET['action']) && $_GET['action'] === 'ajouter' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_dpt = trim($_POST['nom_dpt'] ?? '');

            if (!empty($nom_dpt)) {
                if (mb_strlen($nom_dpt) > 30) {
                    header('Location: index.php?page=departements&erreur=trop_long');
                    exit;
                }
                $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM departement WHERE nom_dpt = :nom");
                $stmtCheck->execute(['nom' => $nom_dpt]);
                $existe = $stmtCheck->fetchColumn();

                if ($existe == 0) {
                    $nouveauDpt = new Departement(0, $nom_dpt);
                    $departementDAO->create($nouveauDpt);

                    header('Location: index.php?page=departements&success=Département ajouté avec succès !');
                    exit;
                } else {
                    header('Location: index.php?page=departements&erreur=doublon');
                    exit;
                }
            }
        }

        // --- ACTION : MODIFIER ---
        if (isset($_GET['action']) && $_GET['action'] === 'modifier' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_dpt = trim($_POST['nom_dpt'] ?? '');
            if ($nom_dpt) {
                $dptUpdate = new Departement((int) $_GET['id'], $nom_dpt);
                $departementDAO->update($dptUpdate);
            }
            header('Location: index.php?page=departements&success=Département modifié avec succès !');
            exit;
        }

        // --- ACTION : SUPPRIMER ---
        if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
            $departementDAO->delete((int) $_GET['id']);
            header('Location: index.php?page=departements&success=Département supprimé avec succès !');
            exit;
        }

        echo $twig->render('pages/departements.html.twig', [
            'title' => 'Départements',
            'departements' => $departementDAO->getAll(),
            'user' => $user,
            'erreur' => $erreur,
            'current_page' => $page
        ]);
        break;

    case 'batiments':
        $batimentDAO = new BatimentDAO($pdo);

        $erreur = null;
        if (isset($_GET['erreur'])) {
            if ($_GET['erreur'] === 'doublon') {
                $erreur = "Cette promotion existe déjà pour cette année !";
            } elseif ($_GET['erreur'] === 'trop_long') {
                $erreur = "Le nom ne doit pas dépasser 30 caractères ou l'adresse ne doit pas dépasser 100 caractères!";
            }
        }


        // --- ACTION : AJOUTER ---
        if (isset($_GET['action']) && $_GET['action'] === 'ajouter' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_bat = trim($_POST['nom_bat'] ?? '');
            $ad_bat = trim($_POST['ad_bat'] ?? 'Adresse non spécifiée');

            if (!empty($nom_bat)) {
                if (mb_strlen($nom_bat) > 30 || mb_strlen($ad_bat) > 100) {
                    header('Location: index.php?page=batiments&erreur=trop_long');
                    exit;
                }
                $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM batiment WHERE nom_bat = :nom AND ad_bat = :ad");
                $stmtCheck->execute(['nom' => $nom_bat, 'ad' => $ad_bat]);
                $existe = $stmtCheck->fetchColumn();

                if ($existe == 0) {
                    $nouveauBat = new Batiment(0, $nom_bat, $ad_bat);
                    $batimentDAO->create($nouveauBat);

                    header('Location: index.php?page=batiments&success=Bâtiment ajouté avec succès !');
                    exit;
                } else {
                    header('Location: index.php?page=batiments&erreur=doublon');
                    exit;
                }
            }
        }
        // --- ACTION : MODIFIER ---
        if (isset($_GET['action']) && $_GET['action'] === 'modifier' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_bat = trim($_POST['nom_bat'] ?? '');
            $ad_bat = trim($_POST['ad_bat'] ?? '');

            if ($nom_bat && $ad_bat) {
                if (mb_strlen($nom_bat) > 30 || mb_strlen($ad_bat) > 100) {
                    header('Location: index.php?page=batiments&erreur=trop_long');
                    exit;
                }
                $batimentUpdate = new Batiment((int) $_GET['id'], $nom_bat, $ad_bat);
                $batimentDAO->update($batimentUpdate);
            }
            header('Location: index.php?page=batiments&success=Bâtiment modifié avec succès !');
            exit;
        }

        // --- ACTION : SUPPRIMER ---
        if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
            $batimentDAO->delete((int) $_GET['id']);
            header('Location: index.php?page=batiments&success=Bâtiment supprimé avec succès !');
            exit;
        }

        // --- AFFICHAGE DE LA PAGE ---
        echo $twig->render('pages/batiments.html.twig', [
            'title' => 'Bâtiments',
            'batiments' => $batimentDAO->getAll(),
            'user' => $user,
            'erreur' => $erreur,
            'current_page' => $page
        ]);
        break;

    case 'promotions':
        $promotionDAO = new PromotionDAO($pdo);
        $departementDAO = new DepartementDAO($pdo);

        $erreur = null;
        if (isset($_GET['erreur'])) {
            if ($_GET['erreur'] === 'doublon') {
                $erreur = "Cette promotion existe déjà pour ce département cette année !";
            } elseif ($_GET['erreur'] === 'annee_invalide') {
                $erreur = "L'année doit être strictement supérieure à 2020 ou infèrieure à 2100!";
            } elseif ($_GET['erreur'] === 'trop_long') {
                $erreur = "Le nom ne doit pas dépasser 30 caractères !";
            }
        }

        // --- ACTION : AJOUTER ---
        if (isset($_GET['action']) && $_GET['action'] === 'ajouter' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_promo = trim($_POST['nom_promo'] ?? '');
            $annee = (int) ($_POST['annee'] ?? 2025);
            $id_dpt = (int) ($_POST['id_dpt'] ?? 0);

            if (!empty($nom_promo) && $id_dpt > 0) {
                if (mb_strlen($nom_promo) > 30) {
                    header('Location: index.php?page=promotions&erreur=trop_long');
                    exit;
                }
                if ($annee <= 2020 || $annee > 2100) {
                    header('Location: index.php?page=promotions&erreur=annee_invalide');
                    exit;
                }

                $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM promotion WHERE nom_promo = :nom AND annee = :annee AND id_dpt = :id_dpt");
                $stmtCheck->execute([
                    'nom' => $nom_promo,
                    'annee' => $annee,
                    'id_dpt' => $id_dpt
                ]);

                if ($stmtCheck->fetchColumn() == 0) {
                    $nouvellePromo = new Promotion(0, $nom_promo, $annee, $id_dpt);
                    $promotionDAO->create($nouvellePromo);
                    header('Location: index.php?page=promotions&success=Promotion ajoutée avec succès !');
                    exit;
                } else {
                    header('Location: index.php?page=promotions&erreur=doublon');
                    exit;
                }
            }
        }

        // --- ACTION : MODIFIER ---
        if (isset($_GET['action']) && $_GET['action'] === 'modifier' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_promo = trim($_POST['nom_promo'] ?? '');
            $annee = (int) ($_POST['annee'] ?? 0);
            $id_dpt = (int) ($_POST['id_dpt'] ?? 0);

            if (!empty($nom_promo) && $id_dpt > 0) {
                if (mb_strlen($nom_promo) > 30) {
                    header('Location: index.php?page=promotions&erreur=trop_long');
                    exit;
                }
                if ($annee <= 2020 || $annee > 2100) {
                    header('Location: index.php?page=promotions&erreur=annee_invalide');
                    exit;
                }
                $existing = $promotionDAO->getById((int) $_GET['id']);
                if ($existing) {
                    $promoUpdate = new Promotion((int) $_GET['id'], $nom_promo, $annee, $id_dpt);
                    $promotionDAO->update($promoUpdate);
                }
            }
            header('Location: index.php?page=promotions&success=Promotion modifiée avec succès !');
            exit;
        }

        // --- ACTION : SUPPRIMER ---
        if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
            $promotionDAO->delete((int) $_GET['id']);
            header('Location: index.php?page=promotions&success=Promotion supprimée avec succès !');
            exit;
        }

        echo $twig->render('pages/promotions.html.twig', [
            'title' => 'Promotions',
            'promotions' => $promotionDAO->getAll(),
            'departements' => $departementDAO->getAll(),
            'user' => $user,
            'erreur' => $erreur,
            'current_page' => $page
        ]);
        break;

    case 'voir_groupes':
        if (!isset($_GET['id'])) {
            header('Location: index.php?page=promotions');
            exit;
        }
        $id_promo = (int) $_GET['id'];
        $groupeDAO = new GroupeDAO($pdo);
        $etudiantDAO = new EtudiantDAO($pdo);

        $error = $_GET['error'] ?? null;
        $success = $_GET['success'] ?? null; // Pour le message vert de confirmation !

        // --- GESTION DES SUPPRESSIONS (Via URL / GET avec la modale rouge) ---
        if (isset($_GET['action'])) {
            if ($_GET['action'] === 'supprimer_etudiant' && isset($_GET['id_etudiant'])) {
                $id_etu = (int) $_GET['id_etudiant'];
                $pdo->prepare("DELETE FROM etudiant WHERE id_etudiant = ?")->execute([$id_etu]);
                header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("L'étudiant a été supprimé avec succès."));
                exit;
            }
            if ($_GET['action'] === 'supprimer_groupe' && isset($_GET['id_groupe'])) {
                $id_grp = (int) $_GET['id_groupe'];
                $pdo->prepare("DELETE FROM etudiant WHERE id_groupe = ?")->execute([$id_grp]);
                $pdo->prepare("DELETE FROM groupe WHERE id_groupe = ?")->execute([$id_grp]);
                header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("Le groupe et ses étudiants ont été supprimés."));
                exit;
            }
        }

        // --- GESTION DES AJOUTS & MODIFICATIONS (Via Formulaires / POST) ---
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
            $action = $_POST['action'];

            if ($action === 'ajouter_groupe') {
                $nom_groupe = trim($_POST['nom_groupe'] ?? '');
                if (!empty($nom_groupe)) {
                    $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM groupe WHERE nom_groupe = ? AND id_promo = ?");
                    $stmtCheck->execute([$nom_groupe, $id_promo]);
                    if ($stmtCheck->fetchColumn() > 0) {
                        header("Location: index.php?page=voir_groupes&id=$id_promo&error=" . urlencode("Ce nom de groupe existe déjà."));
                        exit;
                    } else {
                        $pdo->prepare("INSERT INTO groupe (nom_groupe, id_promo) VALUES (?, ?)")->execute([$nom_groupe, $id_promo]);
                        header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("Groupe ajouté avec succès."));
                        exit;
                    }
                }
            }

            if ($action === 'ajouter_etudiant') {
                $nom = trim($_POST['nom'] ?? '');
                $prenom = trim($_POST['prenom'] ?? '');
                $id_grp = (int) $_POST['id_groupe'];
                $tt = isset($_POST['tiers_temps']) ? 1 : 0;
                $pmr = isset($_POST['mob_reduite']) ? 1 : 0;
                if (!empty($nom) && !empty($prenom) && $id_grp > 0) {
                    $pdo->prepare("INSERT INTO etudiant (nom_etudiant, prenom_etudiant, id_groupe, tiers_temps, mob_reduite) VALUES (?, ?, ?, ?, ?)")->execute([$nom, $prenom, $id_grp, $tt, $pmr]);
                    header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("L'étudiant a été ajouté."));
                    exit;
                }
            }

            if ($action === 'sauvegarder_deplacements') {
                $mouvements = json_decode($_POST['mouvements'], true);
                if (is_array($mouvements)) {
                    $stmt = $pdo->prepare("UPDATE etudiant SET id_groupe = ? WHERE id_etudiant = ?");
                    foreach ($mouvements as $m) {
                        $stmt->execute([$m['id_groupe'], $m['id_etudiant']]);
                    }
                    header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("Tous les placements ont été sauvegardés !"));
                    exit;
                }
            }

            if ($action === 'modifier_etudiant') {
                $id_etu = (int) $_POST['id_etudiant'];
                $nom = trim($_POST['nom'] ?? '');
                $prenom = trim($_POST['prenom'] ?? '');
                $tt = isset($_POST['tiers_temps']) ? 1 : 0;
                $pmr = isset($_POST['mob_reduite']) ? 1 : 0;

                if ($id_etu > 0 && !empty($nom) && !empty($prenom)) {
                    $etu = $etudiantDAO->getById($id_etu);
                    if ($etu) {
                        $etuUpdate = new Etudiant($id_etu, $nom, $prenom, $etu->getIdGroupe(), null, $tt, $pmr, 1);
                        $etudiantDAO->update($etuUpdate);
                        header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("Les informations de l'étudiant ont été mises à jour."));
                        exit;
                    }
                }
            }
        }

        // --- AFFICHAGE NORMAL ---
        $promotionDAO = new PromotionDAO($pdo);
        $promo = $promotionDAO->getById($id_promo);
        if (!$promo) {
            header('Location: index.php?page=promotions');
            exit;
        }

        $groupes = $groupeDAO->getByPromo($id_promo);
        $etudiantsParGroupe = [];
        foreach ($groupes as $groupe) {
            $etudiantsParGroupe[$groupe->getIdGroupe()] = $etudiantDAO->getByGroupe($groupe->getIdGroupe());
        }

        echo $twig->render('pages/voir_groupes.html.twig', [
            'title' => 'Groupes - ' . $promo->getNomPromo(),
            'promo' => $promo,
            'groupes' => $groupes,
            'etudiantsParGroupe' => $etudiantsParGroupe,
            'user' => $user,
            'error' => $error,
            'success' => $success
        ]);
        break;

    // --- MINI-API : Récupérer infos étudiant (indispensable pour modifier un étudiant) ---
    case 'api_get_etudiant':
        if (isset($_GET['id']) && $user) {
            $id = (int) $_GET['id'];
            $etudiantDAO = new EtudiantDAO($pdo);
            $etu = $etudiantDAO->getById($id);

            if ($etu) {
                header('Content-Type: application/json');
                echo json_encode([
                    'id' => $etu->getIdEtudiant(),
                    'nom' => $etu->getNomEtudiant(),
                    'prenom' => $etu->getPrenomEtudiant(),
                    'tt' => $etu->getTiersTemps(),
                    'pmr' => $etu->getMobReduite()
                ]);
                exit;
            }
        }
        http_response_code(404);
        exit;

    case 'salles':
        $salleDAO = new SalleDAO($pdo);

        // --- ACTION : AJOUTER ---
        if (isset($_GET['action']) && $_GET['action'] === 'ajouter' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_salle = trim($_POST['nom_salle']);
            $etage = (int) $_POST['etage'];
            $id_bat = (int) $_POST['id_bat'];
            $id_dpt = (int) $_POST['id_dpt'];
            $capacite = (int) $_POST['capacite'];
            $intercal = isset($_POST['intercal']) ? 1 : 0;

            $nouvelleSalle = new Salle(null, $nom_salle, $etage, $id_bat, $id_dpt, $capacite, $intercal);
            $salleDAO->create($nouvelleSalle);
            $id_salle = $nouvelleSalle->getId();
            header('Location: index.php?page=config_salle&id=' . $id_salle);
            exit;
        }

        // --- ACTION : MODIFIER ---
        if (isset($_GET['action']) && $_GET['action'] === 'modifier' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['id'])) {
            $id = (int) $_GET['id'];
            $nom_salle = trim($_POST['nom_salle']);
            $etage = (int) $_POST['etage'];
            $id_bat = (int) $_POST['id_bat'];
            $capacite = (int) $_POST['capacite'];
            $intercal = isset($_POST['intercal']) ? 1 : 0;
            $salleExistante = $salleDAO->getById($id);
            $id_dpt = $salleExistante->getIdDpt();

            $salleUpdate = new Salle($id, $nom_salle, $etage, $id_bat, $id_dpt, $capacite, $intercal);
            $salleDAO->update($salleUpdate);
            header('Location: index.php?page=salles');
            exit;
        }

        // --- ACTION : SUPPRIMER ---
        if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
            $salleDAO->delete((int) $_GET['id']);
            header('Location: index.php?page=salles');
            exit;
        }

        // --- AFFICHAGE DE LA PAGE ---
        $batiments = $pdo->query("SELECT * FROM batiment ORDER BY nom_bat")->fetchAll(PDO::FETCH_ASSOC);
        $departements = $pdo->query("SELECT * FROM departement ORDER BY nom_dpt")->fetchAll(PDO::FETCH_ASSOC);
        $salles = $salleDAO->getAll();
        sortSalles($salles, $batiments);

        echo $twig->render('pages/salles.html.twig', [
            'title' => 'Salles',
            'salles' => $salles,
            'batiments' => $batiments,
            'departements' => $departements,
            'user' => $user,
            'current_page' => $page
        ]);
        break;

    case 'config_salle':
        $salleDAO = new SalleDAO($pdo);

        $id_salle = (int) ($_GET['id'] ?? 0);

        // --- ACTION : CRÉER UNE NOUVELLE SALLE ---
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nom_salle'])) {
            $nom_salle = trim($_POST['nom_salle']);
            $etage = (int) $_POST['etage'];
            $id_bat = (int) $_POST['id_bat'];
            $id_dpt = (int) $_POST['id_dpt'];

            if (empty($nom_salle) || $id_bat <= 0 || $id_dpt <= 0) {
                $error = "Veuillez remplir tous les champs correctement.";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO salle (nom_salle, etage, id_bat, id_dpt, capacite) VALUES (:nom, :etage, :id_bat, :id_dpt, 0)");
                    $stmt->execute([
                        'nom' => $nom_salle,
                        'etage' => $etage,
                        'id_bat' => $id_bat,
                        'id_dpt' => $id_dpt
                    ]);
                    $id_salle = (int) $pdo->lastInsertId();
                    header('Location: index.php?page=config_salle&id=' . $id_salle);
                    exit;
                } catch (Exception $e) {
                    $error = "Erreur lors de la création de la salle : " . $e->getMessage();
                }
            }
        }

        if (!$id_salle) {
            // Afficher le formulaire de création
            $batiments = $pdo->query("SELECT * FROM batiment ORDER BY nom_bat")->fetchAll(PDO::FETCH_ASSOC);
            $departements = $pdo->query("SELECT * FROM departement ORDER BY nom_dpt")->fetchAll(PDO::FETCH_ASSOC);

            echo $twig->render('pages/config_salle.html.twig', [
                'title' => 'Ajouter une salle',
                'batiments' => $batiments,
                'departements' => $departements,
                'user' => $user,
                'error' => $error ?? null,
                'current_page' => $page
            ]);
            break;
        }

        $salle = $salleDAO->getById($id_salle);
        if (!$salle) {
            header('Location: index.php?page=salles');
            exit;
        }

        // --- ACTION : SAUVEGARDER LA CONFIGURATION ---
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grid'])) {
            $grid = json_decode($_POST['grid'], true);

            // Supprimer les anciens sièges
            $pdo->prepare("DELETE FROM siege WHERE id_salle = :id_salle")->execute(['id_salle' => $id_salle]);

            // Insérer les nouveaux sièges (on conserve la position des vides pour un rendu exact)
            $capacite = 0;
            $stmtSiege = $pdo->prepare("INSERT INTO siege (id_salle, coord_x, coord_y, type_siege) VALUES (?, ?, ?, ?)");
            foreach ($grid as $y => $row) {
                foreach ($row as $x => $type) {
                    $stmtSiege->execute([$id_salle, $x, $y, $type]);
                    // Capacité = places utilisables (normal + PMR + Tiers Temps)
                    if ($type === 1 || $type === 3 || $type === 4) {
                        $capacite++;
                    }
                }
            }

            // Mettre à jour la capacité de la salle
            $pdo->prepare("UPDATE salle SET capacite = :capacite WHERE id_salle = :id_salle")
                ->execute(['capacite' => $capacite, 'id_salle' => $id_salle]);

            header('Location: index.php?page=salles');
            exit;
        }

        // --- AFFICHAGE DE LA PAGE ---
        $stmtSieges = $pdo->prepare("SELECT coord_x, coord_y, type_siege FROM siege WHERE id_salle = :id_salle ORDER BY coord_y, coord_x");
        $stmtSieges->execute(['id_salle' => $id_salle]);
        $sieges = $stmtSieges->fetchAll(PDO::FETCH_ASSOC);

        echo $twig->render('pages/config_salle.html.twig', [
            'title' => 'Configuration de la salle',
            'salle' => $salle,
            'sieges' => $sieges,
            'user' => $user,
            'current_page' => $page
        ]);
        break;

    case 'placement':
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_devoir = trim($_POST['nom_devoir'] ?? '');
            $date_devoir = $_POST['date_devoir'] ?? '';
            $heure_devoir = $_POST['heure_devoir'] ?? '';
            $duree_devoir = $_POST['duree_devoir'] ?? '';

            $aujourdhui = date('Y-m-d');

            $start_timestamp = strtotime($heure_devoir);
            $duree_parts = explode(':', $duree_devoir);
            $end_timestamp = 0;
            $heure_fin_estimee = '';

            if (count($duree_parts) >= 2) {
                $duree_secondes = ((int) $duree_parts[0] * 3600) + ((int) $duree_parts[1] * 60);
                $end_timestamp = $start_timestamp + $duree_secondes;
                $heure_fin_estimee = date('H:i', $end_timestamp);
            }

            if (empty($nom_devoir) || empty($date_devoir) || empty($heure_devoir) || empty($duree_devoir)) {
                $error = "Veuillez remplir tous les champs obligatoires.";
            } elseif ($date_devoir < $aujourdhui) {
                $error = "Impossible : La date de l'examen est déjà passée.";
            } elseif ($heure_devoir < '08:00') {
                $error = "L'IUT est fermé. L'examen ne peut pas commencer avant 08h00.";
            } elseif ($heure_fin_estimee > '18:00') {
                $error = "L'examen termine trop tard (Fin estimée : " . $heure_fin_estimee . "). Il doit finir avant 18h00.";
            } elseif ($duree_secondes <= 0) {
                $error = "Erreur : La durée de l'examen ne peut pas être de 0 minute.";
            } elseif ($duree_secondes > (4 * 3600)) {
                // 4 * 3600 secondes = 4 heures
                $error = "La durée est trop longue. Le règlement des études limite un examen continu à 4h00 maximum.";
            } elseif (mb_strlen($nom_devoir) > 100) {
                $error = "Le nom de l'examen est trop long (100 caractères max).";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO devoir (nom_devoir, date_devoir, heure_devoir, duree_devoir, id_ens) VALUES (:nom, :date, :heure, :duree, :id_ens)");
                    $stmt->execute([
                        'nom' => $nom_devoir,
                        'date' => $date_devoir,
                        'heure' => $heure_devoir,
                        'duree' => $duree_devoir,
                        'id_ens' => $_SESSION['prof_id']
                    ]);

                    $id_nouveau_devoir = $pdo->lastInsertId();

                    header('Location: index.php?page=nouveau_placement&id_devoir=' . $id_nouveau_devoir . '&success=' . urlencode('Examen créé ! Étape 2 : Configurez le placement.'));
                    exit;
                } catch (PDOException $e) {
                    $error = "Erreur de base de données : " . $e->getMessage();
                }
            }
        }

        // --- AFFICHAGE DU FORMULAIRE ÉTAPE 1 ---
        echo $twig->render('pages/placement.html.twig', [
            'title' => 'Nouveau Placement',
            'user' => $user,
            'error' => $error,
            'val_nom' => $nom_devoir ?? '',
            'val_date' => $date_devoir ?? '',
            'val_heure' => $heure_devoir ?? '',
            'val_duree' => $duree_devoir ?? '02:00'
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

        // On récupère TOUTES les données pour nos listes déroulantes
        $promotions = $pdo->query("SELECT * FROM promotion ORDER BY nom_promo")->fetchAll(PDO::FETCH_ASSOC);
        $devoirs = $pdo->query("SELECT * FROM devoir ORDER BY id_devoir DESC")->fetchAll(PDO::FETCH_ASSOC);
        $groupes = $pdo->query("
            SELECT g.id_groupe, g.nom_groupe, g.id_promo, COUNT(e.id_etudiant) as nb_etudiants 
            FROM groupe g
            LEFT JOIN etudiant e ON g.id_groupe = e.id_groupe
            GROUP BY g.id_groupe
        ")->fetchAll(PDO::FETCH_ASSOC);
        $batiments = $pdo->query("SELECT * FROM batiment ORDER BY nom_bat")->fetchAll(PDO::FETCH_ASSOC);
        $salles = $pdo->query("SELECT * FROM salle")->fetchAll(PDO::FETCH_ASSOC);
        sortSalles($salles, $batiments);

        $id_devoir_preselect = $_GET['id_devoir'] ?? null;

        // --- AFFICHAGE DU FORMULAIRE ÉTAPE 2 ---
        echo $twig->render('pages/nouveau_placement.html.twig', [
            'title' => 'Nouveau Placement',
            'user' => $user,
            'promotions' => $promotions,
            'devoirs' => $devoirs,
            'groupes' => $groupes,
            'salles' => $salles,
            'id_devoir_preselect' => $id_devoir_preselect
        ]);
        break;
    case 'generer_placement':
        $id_devoir = (int) ($_GET['devoir'] ?? 0);
        $id_groupe = (int) ($_GET['groupe'] ?? 0);
        $id_salle = (int) ($_GET['salle'] ?? 0);

        if (!$id_devoir || !$id_groupe || !$id_salle) {
            die("Erreur : Paramètres manquants.");
        }

        $stmtDev = $pdo->prepare("SELECT nom_devoir FROM devoir WHERE id_devoir = :id");
        $stmtDev->execute(['id' => $id_devoir]);
        $devoir = $stmtDev->fetch(PDO::FETCH_ASSOC);

        $stmtEtu = $pdo->prepare("SELECT id_etudiant, nom_etudiant, prenom_etudiant, mob_reduite, tiers_temps FROM etudiant WHERE id_groupe = :id_groupe AND est_actif = 1");
        $stmtEtu->execute(['id_groupe' => $id_groupe]);
        $etudiants = $stmtEtu->fetchAll(PDO::FETCH_ASSOC);

        $stmtSiege = $pdo->prepare("SELECT id_siege, coord_x, coord_y, type_siege FROM siege WHERE id_salle = :id_salle ORDER BY coord_y, coord_x");
        $stmtSiege->execute(['id_salle' => $id_salle]);
        $sieges = $stmtSiege->fetchAll(PDO::FETCH_ASSOC);

        // Créer un grid complet avec tous les types de sièges
        $grid = [];
        $siegesNormaux = [];
        $siegesPMR = [];
        $siegesTiersTemps = [];
        foreach ($sieges as $siege) {
            $x = $siege['coord_x'] + 1; // Ajuster pour 1-indexé
            $y = $siege['coord_y'] + 1; // Ajuster pour 1-indexé

            switch ($siege['type_siege']) {
                case 0: // Couloir
                    $grid[$y][$x] = ['type' => 'couloir', 'etudiant' => null];
                    break;
                case 1: // Normal
                    $grid[$y][$x] = ['type' => 'normal', 'etudiant' => null];
                    $siegesNormaux[] = $siege;
                    break;
                case 2: // Bureau prof (ancienne config, reste visible mais non utilisable)
                    $grid[$y][$x] = ['type' => 'prof', 'etudiant' => null];
                    break;
                case 3: // PMR
                    $grid[$y][$x] = ['type' => 'pmr', 'etudiant' => null];
                    $siegesPMR[] = $siege;
                    break;
                case 4: // Tiers Temps
                    $grid[$y][$x] = ['type' => 'tiers', 'etudiant' => null];
                    $siegesTiersTemps[] = $siege;
                    break;
            }
        }

        $etudiantsTiersTemps = array_filter($etudiants, function ($etu) {
            return $etu['tiers_temps'] == 1;
        });
        $etudiantsPMR = array_filter($etudiants, function ($etu) {
            return $etu['mob_reduite'] == 1;
        });
        $etudiantsNormaux = array_filter($etudiants, function ($etu) {
            return $etu['tiers_temps'] != 1 && $etu['mob_reduite'] != 1;
        });

        $siegesUtilisables = array_merge($siegesNormaux, $siegesPMR, $siegesTiersTemps);
        $totalEtudiants = count($etudiants);
        $totalSieges = count($siegesUtilisables);

        if ($totalEtudiants > $totalSieges) {
            die("Erreur : Pas assez de sièges disponibles (" . $totalSieges . ") pour les étudiants (" . $totalEtudiants . "). Les bureaux professeurs et couloirs ne sont pas utilisables.");
        }

        // Mélanger les listes
        shuffle($etudiantsTiersTemps);
        shuffle($etudiantsPMR);
        shuffle($etudiantsNormaux);
        shuffle($siegesTiersTemps);
        shuffle($siegesPMR);
        shuffle($siegesNormaux);

        $warnings = [];

        // Placer d'abord les étudiants Tiers Temps
        foreach ($etudiantsTiersTemps as $etu) {
            if (!empty($siegesTiersTemps)) {
                $siege = array_shift($siegesTiersTemps);
                $x = $siege['coord_x'] + 1;
                $y = $siege['coord_y'] + 1;
                $grid[$y][$x]['etudiant'] = "⏱️ " . $etu['prenom_etudiant'] . " " . $etu['nom_etudiant'];
                $grid[$y][$x]['est_tiers_temps'] = true;
            } elseif (!empty($siegesNormaux)) {
                $siege = array_shift($siegesNormaux);
                $x = $siege['coord_x'] + 1;
                $y = $siege['coord_y'] + 1;
                $grid[$y][$x]['etudiant'] = "⏱️ " . $etu['prenom_etudiant'] . " " . $etu['nom_etudiant'];
            } elseif (!empty($siegesPMR)) {
                $siege = array_shift($siegesPMR);
                $x = $siege['coord_x'] + 1;
                $y = $siege['coord_y'] + 1;
                $grid[$y][$x]['etudiant'] = "⏱️ " . $etu['prenom_etudiant'] . " " . $etu['nom_etudiant'];
            }
        }

        // Placer ensuite les étudiants PMR
        foreach ($etudiantsPMR as $etu) {
            if (!empty($siegesPMR)) {
                $siege = array_shift($siegesPMR);
                $x = $siege['coord_x'] + 1;
                $y = $siege['coord_y'] + 1;
                $grid[$y][$x]['etudiant'] = "🦽 " . $etu['prenom_etudiant'] . " " . $etu['nom_etudiant'];
                $grid[$y][$x]['est_pmr'] = true;
            } elseif (!empty($siegesNormaux)) {
                $siege = array_shift($siegesNormaux);
                $x = $siege['coord_x'] + 1;
                $y = $siege['coord_y'] + 1;
                $grid[$y][$x]['etudiant'] = "🦽 " . $etu['prenom_etudiant'] . " " . $etu['nom_etudiant'];
            } elseif (!empty($siegesTiersTemps)) {
                $siege = array_shift($siegesTiersTemps);
                $x = $siege['coord_x'] + 1;
                $y = $siege['coord_y'] + 1;
                $grid[$y][$x]['etudiant'] = "🦽 " . $etu['prenom_etudiant'] . " " . $etu['nom_etudiant'];
            }
        }

        // Placer les étudiants normaux
        foreach ($etudiantsNormaux as $etu) {
            if (!empty($siegesNormaux)) {
                $siege = array_shift($siegesNormaux);
                $x = $siege['coord_x'] + 1;
                $y = $siege['coord_y'] + 1;
                $grid[$y][$x]['etudiant'] = $etu['prenom_etudiant'] . " " . $etu['nom_etudiant'];
            } elseif (!empty($siegesPMR)) {
                $siege = array_shift($siegesPMR);
                $x = $siege['coord_x'] + 1;
                $y = $siege['coord_y'] + 1;
                $grid[$y][$x]['etudiant'] = "⚠️ " . $etu['prenom_etudiant'] . " " . $etu['nom_etudiant'];
                $warnings[] = "L'étudiant " . $etu['prenom_etudiant'] . " " . $etu['nom_etudiant'] . " a été placé sur une place PMR.";
            } elseif (!empty($siegesTiersTemps)) {
                $siege = array_shift($siegesTiersTemps);
                $x = $siege['coord_x'] + 1;
                $y = $siege['coord_y'] + 1;
                $grid[$y][$x]['etudiant'] = "⚠️ " . $etu['prenom_etudiant'] . " " . $etu['nom_etudiant'];
                $warnings[] = "L'étudiant " . $etu['prenom_etudiant'] . " " . $etu['nom_etudiant'] . " a été placé sur une place Tiers Temps.";
            }
        }

        // Calculer les dimensions de la grille (ajouter 1 car le template utilise 1-indexé)
        $maxX = 0;
        $maxY = 0;
        foreach ($sieges as $s) {
            if ($s['coord_x'] > $maxX)
                $maxX = $s['coord_x'];
            if ($s['coord_y'] > $maxY)
                $maxY = $s['coord_y'];
        }
        $maxX += 1; // Template utilise 1-indexé
        $maxY += 1; // Template utilise 1-indexé

        echo $twig->render('pages/resultat_placement.html.twig', [
            'title' => 'Plan de salle',
            'devoir' => $devoir,
            'grid' => $grid,
            'maxX' => $maxX,
            'maxY' => $maxY,
            'warnings' => $warnings,
            'user' => $user
        ]);
        break;

    case 'api_activites':
        $prof_id = $_SESSION['prof_id'] ?? 0;

        $stmt = $pdo->prepare("
            SELECT 
                nom_devoir as titre, 
                DATE_FORMAT(date_devoir, '%d/%m/%Y') as date_fr,
                id_devoir,
                date_devoir
            FROM devoir 
            WHERE date_devoir IS NOT NULL 
              AND date_devoir != '0000-00-00'
              AND id_ens = :prof_id  -- LE FILTRE MAGIQUE EST ICI !
            ORDER BY ABS(DATEDIFF(date_devoir, NOW())) ASC
            LIMIT 5
        ");

        $stmt->execute(['prof_id' => $prof_id]);
        $activites = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode($activites);
        exit;

    case 'edit_profile':
        if (!$user) {
            header('Location: ' . $baseUrl . '?page=login');
            exit;
        }

        $error = null;
        $success = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom = trim($_POST['nom'] ?? '');
            $prenom = trim($_POST['prenom'] ?? '');
            $login = trim($_POST['login'] ?? '');

            $password = $_POST['password'] ?? '';
            $passwordConfirm = $_POST['password_confirm'] ?? '';

            if (!$nom || !$prenom || !$login) {
                $error = 'Veuillez remplir tous les champs obligatoires (Nom, Prénom, Login).';
            } else {
                try {
                    $stmtCheck = $pdo->prepare('SELECT COUNT(*) FROM enseignant WHERE login = :login AND id_ens != :id');
                    $stmtCheck->execute(['login' => $login, 'id' => $user['id']]);

                    if ($stmtCheck->fetchColumn() > 0) {
                        $error = 'Cet identifiant (login) est déjà utilisé par un autre utilisateur.';
                    } elseif ($password !== '' && $password !== $passwordConfirm) {
                        $error = 'Les nouveaux mots de passe ne correspondent pas.';
                    } else {
                        $sql = 'UPDATE enseignant SET nom_ens = :nom, prenom_ens = :prenom, login = :login';
                        $params = [
                            'nom' => $nom,
                            'prenom' => $prenom,
                            'login' => $login,
                            'id' => $user['id']
                        ];

                        if ($password !== '') {
                            $sql .= ', pass = :pass';
                            $params['pass'] = password_hash($password, PASSWORD_DEFAULT);
                        }

                        $sql .= ' WHERE id_ens = :id';
                        $stmtUpdate = $pdo->prepare($sql);
                        $stmtUpdate->execute($params);

                        $_SESSION['prof_nom'] = $nom;
                        $_SESSION['prof_prenom'] = $prenom;
                        $_SESSION['prof_login'] = $login;

                        header('Location: index.php?page=profile&success=Profil mis à jour avec succès !');
                        exit;
                    }
                } catch (PDOException $e) {
                    $error = 'Erreur lors de la mise à jour : ' . $e->getMessage();
                }
            }
        }


        echo $twig->render('pages/edit_profile.html.twig', [
            'title' => 'Modifier mon profil',
            'user' => $user,
            'error' => $error,
            'base_url' => $baseUrl
        ]);
        break;

    case 'nouveau_devoir':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_devoir = trim($_POST['nom_devoir'] ?? '');
            $date_devoir = $_POST['date_devoir'] ?? '';
            $heure_devoir = $_POST['heure_devoir'] ?? '';
            $duree_devoir = $_POST['duree_devoir'] ?? '';

            if (!empty($nom_devoir) && !empty($date_devoir)) {
                $stmt = $pdo->prepare("INSERT INTO devoir (nom_devoir, date_devoir, heure_devoir, duree_devoir) VALUES (:nom, :date, :heure, :duree)");
                $stmt->execute([
                    'nom' => $nom_devoir,
                    'date' => $date_devoir,
                    'heure' => $heure_devoir,
                    'duree' => $duree_devoir
                ]);

                header('Location: index.php?page=nouveau_placement&success=' . urlencode('Examen créé avec succès ! Sélectionnez-le ci-dessous.'));
                exit;
            }
        }

        echo $twig->render('pages/nouveau_devoir.html.twig', [
            'title' => 'Créer un examen',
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