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

require_once __DIR__ . '/../src/Core/Helpers.php';

require_once __DIR__ . '/../src/Core/Database.php';

require_once __DIR__ . '/../src/Controllers/AuthController.php';
require_once __DIR__ . '/../src/Controllers/AdminController.php';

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

switch ($page) {
    case 'dashboard':
        $prof_id = $_SESSION['prof_id'] ?? 0;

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

        $nb_enseignants = $pdo->query("SELECT COUNT(*) FROM enseignant")->fetchColumn();
        $nb_salles = $pdo->query("SELECT COUNT(*) FROM salle")->fetchColumn();
        $nb_promotions = $pdo->query("SELECT COUNT(*) FROM promotion")->fetchColumn();
        $nb_etudiants = $pdo->query("SELECT COUNT(*) FROM etudiant")->fetchColumn();

        echo $twig->render('pages/dashboard.html.twig', [
            'title' => 'Tableau de bord',
            'stats' => [
                'enseignants' => $nb_enseignants,
                'salles' => $nb_salles,
                'promotions' => $nb_promotions,
                'etudiants' => $nb_etudiants
            ],
            'user' => $user,
            'activites' => $activites,
            'base_url' => $baseUrl,
            'current_page' => $page,
        ]);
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
        if (!isset($_GET['id'])) {
            header('Location: index.php?page=promotions');
            exit;
        }
        $id_promo = (int) $_GET['id'];
        $groupeDAO = new GroupeDAO($pdo);
        $etudiantDAO = new EtudiantDAO($pdo);

        $error = $_GET['error'] ?? null;
        $success = $_GET['success'] ?? null;

        // ==========================================
        // 1. GESTION DES FORMULAIRES (POST)
        // ==========================================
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
                    $pdo->prepare("INSERT INTO etudiant (nom_etudiant, prenom_etudiant, id_groupe, tiers_temps, mob_reduite, est_actif) VALUES (?, ?, ?, ?, ?, 1)")->execute([$nom, $prenom, $id_grp, $tt, $pmr]);
                    header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("L'étudiant a été ajouté."));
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
                    $pdo->prepare("UPDATE etudiant SET nom_etudiant = ?, prenom_etudiant = ?, tiers_temps = ?, mob_reduite = ? WHERE id_etudiant = ?")
                        ->execute([$nom, $prenom, $tt, $pmr, $id_etu]);
                    header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("Étudiant mis à jour !"));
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

            if ($action === 'importer_csv' && isset($_FILES['file_csv'])) {
                $file = $_FILES['file_csv']['tmp_name'];
                if ($_FILES['file_csv']['size'] > 0) {
                    $handle = fopen($file, "r");
                    $isFirstLine = true;
                    $count = 0;
                    while (($data = fgetcsv($handle, 1000, ";")) !== FALSE) {
                        if ($isFirstLine) {
                            $isFirstLine = false;
                            continue;
                        }

                        $id_etu = (int) trim($data[0] ?? 0);
                        $nom_grp = trim($data[1] ?? '');
                        $nom = strtoupper(trim($data[2] ?? ''));
                        $prenom = trim($data[3] ?? '');

                        if ($id_etu > 0 && !empty($nom) && !empty($nom_grp)) {
                            $stmtG = $pdo->prepare("SELECT id_groupe FROM groupe WHERE nom_groupe = ? AND id_promo = ?");
                            $stmtG->execute([$nom_grp, $id_promo]);
                            $id_grp = $stmtG->fetchColumn();

                            if (!$id_grp) {
                                $pdo->prepare("INSERT INTO groupe (nom_groupe, id_promo) VALUES (?, ?)")->execute([$nom_grp, $id_promo]);
                                $id_grp = $pdo->lastInsertId();
                            }

                            $stmtE = $pdo->prepare("
                                INSERT INTO etudiant (id_etudiant, nom_etudiant, prenom_etudiant, id_groupe, tiers_temps, mob_reduite, est_actif) 
                                VALUES (?, ?, ?, ?, 0, 0, 1) 
                                ON DUPLICATE KEY UPDATE id_groupe = ?, nom_etudiant = ?, prenom_etudiant = ?
                            ");
                            $stmtE->execute([$id_etu, $nom, $prenom, $id_grp, $id_grp, $nom, $prenom]);
                            $count++;
                        }
                    }
                    fclose($handle);
                    header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("$count étudiants importés avec succès !"));
                    exit;
                }
            }
        }

        // ==========================================
        // 2. GESTION DES SUPPRESSIONS (GET)
        // ==========================================
        if (isset($_GET['action'])) {
            if ($_GET['action'] === 'supprimer_etudiant' && isset($_GET['id_etudiant'])) {
                $id_etu = (int) $_GET['id_etudiant'];
                $pdo->prepare("DELETE FROM etudiant WHERE id_etudiant = ?")->execute([$id_etu]);
                header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("L'étudiant a été supprimé."));
                exit;
            }
            if ($_GET['action'] === 'supprimer_groupe' && isset($_GET['id_groupe'])) {
                $id_grp = (int) $_GET['id_groupe'];
                $pdo->prepare("DELETE FROM etudiant WHERE id_groupe = ?")->execute([$id_grp]);
                $pdo->prepare("DELETE FROM groupe WHERE id_groupe = ?")->execute([$id_grp]);
                header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("Le groupe a été supprimé."));
                exit;
            }
        }

        // ==========================================
        // 3. AFFICHAGE DE LA PAGE
        // ==========================================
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

    // ==========================================
    // 4. API POUR LA MODALE DE MODIFICATION
    // ==========================================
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

            $jour_semaine = 0;
            if (!empty($date_devoir)) {
                $jour_semaine = (int) date('N', strtotime($date_devoir));
            }

            $stmtCheckDate = $pdo->prepare("SELECT nom_devoir FROM devoir WHERE date_devoir = ?");
            $stmtCheckDate->execute([$date_devoir]);
            $devoir_existant = $stmtCheckDate->fetchColumn();

            if (empty($nom_devoir) || empty($date_devoir) || empty($heure_devoir) || empty($duree_devoir)) {
                $error = "Veuillez remplir tous les champs obligatoires.";
            } elseif ($devoir_existant) {
                $error = "Un examen est déjà prévu à cette date (" . $devoir_existant . "). Veuillez choisir une autre date.";
            } elseif ($date_devoir < $aujourdhui) {
                $error = "Impossible : La date de l'examen est déjà passée.";
            } elseif ($jour_semaine === 7) {
                $error = "L'IUT est fermé le dimanche. Impossible de planifier un examen.";
            } elseif ($jour_semaine === 6 && ($heure_devoir >= '12:00' || $heure_fin_estimee > '12:00')) {
                $error = "Le samedi, l'IUT ferme à 12h00. L'examen doit commencer et se terminer avant midi (Fin estimée : " . $heure_fin_estimee . ").";
            } elseif ($heure_devoir < '08:00') {
                $error = "L'IUT est fermé. L'examen ne peut pas commencer avant 08h00.";
            } elseif ($heure_fin_estimee > '18:00') {
                $error = "L'examen termine trop tard (Fin estimée : " . $heure_fin_estimee . "). Il doit finir avant 18h00.";
            } elseif ($duree_secondes <= 0) {
                $error = "Erreur : La durée de l'examen ne peut pas être de 0 minute.";
            } elseif ($duree_secondes > (4 * 3600)) {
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
            $id_promo = (int) $_POST['id_promo'];
            $id_groupe = $_POST['id_groupe']; // "all" ou ID
            $id_salle = (int) $_POST['id_salle'];

            header("Location: index.php?page=generer_placement&devoir=$id_devoir&promo=$id_promo&groupe=$id_groupe&salle=$id_salle");
            exit;
        }

        // 🌟 NOUVEAU : On compte le nombre total d'étudiants par promotion
        $promotions = $pdo->query("
            SELECT p.*, COUNT(e.id_etudiant) as nb_etudiants 
            FROM promotion p 
            LEFT JOIN groupe g ON p.id_promo = g.id_promo 
            LEFT JOIN etudiant e ON g.id_groupe = e.id_groupe AND e.est_actif = 1 
            GROUP BY p.id_promo 
            ORDER BY p.nom_promo
        ")->fetchAll(PDO::FETCH_ASSOC);

        $devoirs = $pdo->query("SELECT * FROM devoir ORDER BY id_devoir DESC")->fetchAll(PDO::FETCH_ASSOC);

        // 🌟 NOUVEAU : On compte le nombre d'étudiants par groupe
        $groupes = $pdo->query("
            SELECT g.*, COUNT(e.id_etudiant) as nb_etudiants 
            FROM groupe g 
            LEFT JOIN etudiant e ON g.id_groupe = e.id_groupe AND e.est_actif = 1 
            GROUP BY g.id_groupe
        ")->fetchAll(PDO::FETCH_ASSOC);

        $salles = $pdo->query("SELECT * FROM salle ORDER BY nom_salle")->fetchAll(PDO::FETCH_ASSOC);

        echo $twig->render('pages/nouveau_placement.html.twig', [
            'user' => $user,
            'promotions' => $promotions,
            'devoirs' => $devoirs,
            'groupes' => $groupes,
            'salles' => $salles,
            'id_devoir_preselect' => $_GET['id_devoir'] ?? null
        ]);
        break;

    case 'generer_placement':
        $id_devoir = (int) ($_GET['devoir'] ?? 0);
        $id_groupe = (int) ($_GET['groupe'] ?? 0);
        $id_promo = (int) ($_GET['promo'] ?? 0);
        $id_salle = (int) ($_GET['salle'] ?? 0);

        if (!$id_devoir || !$id_salle) {
            die("Erreur : Paramètres manquants.");
        }

        $session_key = "placement_cache_{$id_devoir}_{$id_promo}_{$id_groupe}_{$id_salle}";

        if (isset($_GET['reshuffle']) && $_GET['reshuffle'] == '1') {
            unset($_SESSION[$session_key]);
            header("Location: index.php?page=generer_placement&devoir=$id_devoir&promo=$id_promo&groupe=$id_groupe&salle=$id_salle");
            exit;
        }

        $stmtDev = $pdo->prepare("SELECT id_devoir, nom_devoir, DATE_FORMAT(date_devoir, '%d/%m/%Y') as date_fr FROM devoir WHERE id_devoir = :id");
        $stmtDev->execute(['id' => $id_devoir]);
        $devoir = $stmtDev->fetch(PDO::FETCH_ASSOC);

        if (!$devoir) {
            die("Erreur : Devoir introuvable.");
        }

        $stmtSalle = $pdo->prepare("SELECT nom_salle FROM salle WHERE id_salle = :id");
        $stmtSalle->execute(['id' => $id_salle]);
        $salle = $stmtSalle->fetch(PDO::FETCH_ASSOC);

        if (!$salle) {
            die("Erreur : Salle introuvable.");
        }

        if (isset($_SESSION[$session_key])) {
            // SI LE PLACEMENT EXISTE DÉJÀ EN MÉMOIRE, ON LE RÉCUPÈRE !
            $grid = $_SESSION[$session_key]['grid'];
            $warnings = $_SESSION[$session_key]['warnings'];
            $maxX = $_SESSION[$session_key]['maxX'];
            $maxY = $_SESSION[$session_key]['maxY'];

        } else {
            // SINON, ON LANCE L'ALGORITHME LOURD DE GÉNÉRATION

            if ($id_promo > 0 && $id_groupe === 0) {
                $stmtEtu = $pdo->prepare("SELECT e.id_etudiant, e.nom_etudiant, e.prenom_etudiant, e.mob_reduite, e.tiers_temps FROM etudiant e JOIN groupe g ON e.id_groupe = g.id_groupe WHERE g.id_promo = :id AND e.est_actif = 1");
                $stmtEtu->execute(['id' => $id_promo]);
            } else {
                $stmtEtu = $pdo->prepare("SELECT id_etudiant, nom_etudiant, prenom_etudiant, mob_reduite, tiers_temps FROM etudiant WHERE id_groupe = :id AND est_actif = 1");
                $stmtEtu->execute(['id' => $id_groupe]);
            }
            $etudiants = $stmtEtu->fetchAll(PDO::FETCH_ASSOC);

            $stmtSiege = $pdo->prepare("SELECT id_siege, coord_x, coord_y, type_siege FROM siege WHERE id_salle = :id_salle ORDER BY coord_y, coord_x");
            $stmtSiege->execute(['id_salle' => $id_salle]);
            $sieges = $stmtSiege->fetchAll(PDO::FETCH_ASSOC);

            if (empty($sieges)) {
                die("Erreur : Aucun siège trouvé dans cette salle.");
            }

            $maxXTemp = 0;
            $maxYTemp = 0;
            foreach ($sieges as $s) {
                if ($s['coord_x'] > $maxXTemp)
                    $maxXTemp = $s['coord_x'];
                if ($s['coord_y'] > $maxYTemp)
                    $maxYTemp = $s['coord_y'];
            }

            $grid = [];
            for ($y = 1; $y <= $maxYTemp + 1; $y++) {
                for ($x = 1; $x <= $maxXTemp + 1; $x++) {
                    $grid[$y][$x] = ['type' => 'none', 'etudiant' => null];
                }
            }

            $siegesNormaux = [];
            $siegesPMR = [];
            $siegesTiersTemps = [];
            foreach ($sieges as $siege) {
                $x = $siege['coord_x'] + 1;
                $y = $siege['coord_y'] + 1;
                switch ($siege['type_siege']) {
                    case 0:
                        $grid[$y][$x] = ['type' => 'couloir', 'etudiant' => null, 'siege_type' => 0];
                        break;
                    case 1:
                        $grid[$y][$x] = ['type' => 'normal', 'etudiant' => null, 'siege_type' => 1];
                        $siegesNormaux[] = $siege;
                        break;
                    case 2:
                        $grid[$y][$x] = ['type' => 'prof', 'etudiant' => null, 'siege_type' => 2];
                        break;
                    case 3:
                        $grid[$y][$x] = ['type' => 'pmr', 'etudiant' => null, 'siege_type' => 3];
                        $siegesPMR[] = $siege;
                        break;
                    case 4:
                        $grid[$y][$x] = ['type' => 'tiers', 'etudiant' => null, 'siege_type' => 4];
                        $siegesTiersTemps[] = $siege;
                        break;
                }
            }

            $tousLesSieges = array_merge($siegesNormaux, $siegesPMR, $siegesTiersTemps);
            if (count($etudiants) > count($tousLesSieges)) {
                die("Erreur : Pas assez de sièges disponibles.");
            }

            shuffle($etudiants);
            shuffle($tousLesSieges);

            $warnings = [];
            $occupiedPositions = [];

            $calculateDistance = function ($x1, $y1, $x2, $y2) {
                return sqrt(pow($x2 - $x1, 2) + pow($y2 - $y1, 2));
            };

            $findOptimalSeat = function ($tousLesSieges, $occupiedPositions, $calculateDistance) {
                if (empty($occupiedPositions))
                    return array_rand($tousLesSieges);
                $bestIndex = null;
                $bestMinDistance = -1;
                foreach ($tousLesSieges as $index => $siege) {
                    $seatX = $siege['coord_x'];
                    $seatY = $siege['coord_y'];
                    $minDistance = PHP_FLOAT_MAX;
                    foreach ($occupiedPositions as $occupiedPos) {
                        $minDistance = min($minDistance, $calculateDistance($seatX, $seatY, $occupiedPos['x'], $occupiedPos['y']));
                    }
                    if ($minDistance > $bestMinDistance) {
                        $bestMinDistance = $minDistance;
                        $bestIndex = $index;
                    }
                }
                return $bestIndex;
            };

            foreach ($etudiants as $etu) {
                if (!empty($tousLesSieges)) {
                    $optimalIndex = $findOptimalSeat($tousLesSieges, $occupiedPositions, $calculateDistance);
                    $selectedSieges = array_values($tousLesSieges);
                    $siege = $selectedSieges[$optimalIndex];
                    array_splice($tousLesSieges, $optimalIndex, 1);

                    $x = $siege['coord_x'] + 1;
                    $y = $siege['coord_y'] + 1;

                    $occupiedPositions[] = ['x' => $siege['coord_x'], 'y' => $siege['coord_y']];

                    $label = $etu['prenom_etudiant'] . " " . $etu['nom_etudiant'];
                    if ($etu['tiers_temps'] == 1)
                        $label = "⏱️ " . $label;
                    elseif ($etu['mob_reduite'] == 1)
                        $label = "🦽 " . $label;

                    if (!($etu['tiers_temps'] == 1) && $siege['type_siege'] == 4) {
                        $warnings[] = "L'étudiant $label a été placé sur une place Tiers Temps.";
                    } elseif (!($etu['mob_reduite'] == 1) && $siege['type_siege'] == 3) {
                        $warnings[] = "L'étudiant $label a été placé sur une place PMR.";
                    }

                    $grid[$y][$x]['etudiant'] = $label;
                    $grid[$y][$x]['est_pmr'] = ($etu['mob_reduite'] == 1);
                    $grid[$y][$x]['est_tiers_temps'] = ($etu['tiers_temps'] == 1);
                }
            }

            $maxX = $maxXTemp + 1;
            $maxY = $maxYTemp + 1;

            // ON SAUVEGARDE EN MÉMOIRE POUR LE PROCHAIN RAFRAICHISSEMENT F5
            $_SESSION[$session_key] = [
                'grid' => $grid,
                'warnings' => $warnings,
                'maxX' => $maxX,
                'maxY' => $maxY
            ];
        }

        echo $twig->render('pages/resultat_placement.html.twig', [
            'title' => 'Plan de salle',
            'devoir' => $devoir,
            'salle' => $salle,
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