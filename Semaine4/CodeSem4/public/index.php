<?php
require_once __DIR__ . '/../src/bootstrap.php';

$page = $_GET['page'] ?? 'login';
$baseUrl = $_SERVER['PHP_SELF'];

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
    try {
        $stmt = $pdo->prepare('SELECT id_ens AS id, nom_ens AS nom, prenom_ens AS prenom, login, admin FROM enseignant WHERE id_ens = :id LIMIT 1');
        $stmt->execute(['id' => $_COOKIE['remember_me']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $_SESSION['prof_id'] = $user['id'];
            $_SESSION['prof_login'] = $user['login'];
            $_SESSION['prof_nom'] = $user['nom'];
            $_SESSION['prof_prenom'] = $user['prenom'];
            $_SESSION['prof_rel'] = $user;
        }
    } catch (PDOException $e) {
        $user = null;
    }
}

$pagesPubliques = ['login', 'register'];

if (!$user && !in_array($page, $pagesPubliques)) {
    header('Location: ' . $baseUrl . '?page=login');
    exit;
}

if ($user && in_array($page, $pagesPubliques)) {
    header('Location: ' . $baseUrl . '?page=dashboard');
    exit;
}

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

$authController = new \App\Controllers\AuthController($pdo, $twig, $baseUrl);
$adminController = new \App\Controllers\AdminController($pdo, $twig);
$placementController = new \App\Controllers\PlacementController($pdo, $twig);
$etudiantController = new \App\Controllers\EtudiantController($pdo, $twig);
$dashboardController = new \App\Controllers\DashboardController($pdo, $twig, $baseUrl);

switch ($page) {

    case 'dashboard':
        $dashboardController->index($user);
        break;

    case 'login':
        $authController->login();
        break;

    case 'register':
        $authController->register();
        break;

    case 'profile':
        $authController->profile($user);
        break;

    case 'edit_profile':
        $authController->editProfile($user);
        break;

    case 'logout':
        $authController->logout();
        exit;

    case 'departements':
        $adminController->departements($user);
        break;

    case 'batiments':
        $adminController->batiments($user);
        break;

    case 'promotions':
        $adminController->promotions($user);
        break;

    case 'salles':
        $adminController->salles($user);
        break;

    case 'config_salle':
        $adminController->configSalle($user);
        break;

    case 'voir_groupes':
        $etudiantController->voirGroupes($user);
        break;

    case 'api_get_etudiant':
        $etudiantController->apiGetEtudiant($user);
        break;

    case 'placement':
        $placementController->placement($user);
        break;

    case 'nouveau_placement':
        $placementController->nouveauPlacement($user);
        break;

    case 'generer_placement':
        $placementController->genererPlacement($user);
        break;

    case 'mes_placements':
        $placementController->mesPlacements($user);
        break;

    case 'supprimer_placement':
        $placementController->supprimerPlacement($user);
        break;

    case 'api_activites':
        $dashboardController->apiActivites();
        break;

    case 'nouveau_devoir':
        $placementController->nouveauDevoir($user);
        break;

    default:
        http_response_code(404);
        echo $twig->render('pages/dashboard.html.twig', [
            'title' => 'Page introuvable',
            'user' => $user
        ]);
        break;
}