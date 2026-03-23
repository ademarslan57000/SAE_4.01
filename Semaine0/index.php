<?php
// Fichier : index.php (à la racine)
session_start();
require_once('config/connexion.php');
require_once('controllers/AuthController.php');
require_once('controllers/SalleController.php');
require_once('controllers/EnseignementController.php');
require_once('controllers/PromotionController.php');

// 1. Sécurité : Si pas connecté -> redirection login (sauf si on essaie de se connecter)
$page = $_GET['p'] ?? 'home';
if (!isset($_SESSION['login']) && $page !== 'login' && $_GET['action'] !== 'connexion') {
    header('Location: index.php?p=login');
    exit();
}

// 2. Aiguillage
switch ($page) {
    case 'login':
        $ctrl = new AuthController();
        $ctrl->seConnecter(); // Gère l'affichage ET le traitement
        break;

    case 'logout':
        $ctrl = new AuthController();
        $ctrl->deconnexion();
        break;

    case 'crea_salle':
        $ctrl = new SalleController();
        $ctrl->afficherStage1();
        break;

    case 'gest_ens':
        $ctrl = new EnseignantController();
        $ctrl->gererEnseignants();
        break;

    case 'gest_mat':
        $ctrl = new MatiereController();
        $ctrl->gererMatieres();
        break;

    case 'gest_dpt':
        $ctrl = new DepartementController();
        $ctrl->gererDepartements();
        break;

    case 'gest_bat':
        $ctrl = new BatimentController();
        $ctrl->gererBatiments();
        break;

    case "gest_grp":
        $ctrl = new GroupeController();
        $ctrl->gererGroupes();
        break;

    case 'gest_ensmat':
        $ctrl = new EnseignementController();
        $ctrl->gererEnseignements();
        break;

    case 'gest_promo':
        $ctrl = new PromotionController();
        $ctrl->gererPromotions();
        break;

    case 'gest_salle':
        $ctrl = new SalleController();
        $ctrl->gererSalles();
        break;

    case 'nouvelle_crea_salle':
        $ctrl = new SalleController();
        $ctrl->nouvelleCreationSalle();
        break;

    case 'config_salle':
        $ctrl = new SalleController();
        $ctrl->configurerSalle();
        break;

    case 'save_salle':
        $ctrl = new SalleController();
        $ctrl->sauvegarderSalle();
        break;

    case 'ms_stage1':
        $ctrl = new SalleController();
        $ctrl->afficherStage1();
        break;

    case 'up_stage1':
        $ctrl = new PlacementController();
        $ctrl->afficherStage1();
        break;

    case 'up_stage2':
        $ctrl = new PlacementController();
        $ctrl->afficherStage2();
        break;

    case 'home':
    default:
        $ctrl = new AuthController();
        $ctrl->afficherAccueil();
        break;
}