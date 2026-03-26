<?php
namespace App\Controllers;

use PDO;
use Twig\Environment;

class EtudiantController
{
    private $pdo;
    private $twig;

    public function __construct(PDO $pdo, Environment $twig)
    {
        $this->pdo = $pdo;
        $this->twig = $twig;
    }

    public function voirGroupes($user)
    {
        if (!isset($_GET['id'])) {
            header('Location: index.php?page=promotions');
            exit;
        }

        $id_promo = (int) $_GET['id'];
        $groupeDAO = new \GroupeDAO($this->pdo);
        $etudiantDAO = new \EtudiantDAO($this->pdo);
        $promotionDAO = new \PromotionDAO($this->pdo);

        $error = $_GET['error'] ?? null;
        $success = $_GET['success'] ?? null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
            $action = $_POST['action'];

            if ($action === 'ajouter_groupe') {
                $nom_groupe = trim($_POST['nom_groupe'] ?? '');
                if (!empty($nom_groupe)) {
                    $stmtCheck = $this->pdo->prepare("SELECT COUNT(*) FROM groupe WHERE nom_groupe = ? AND id_promo = ?");
                    $stmtCheck->execute([$nom_groupe, $id_promo]);
                    if ($stmtCheck->fetchColumn() > 0) {
                        header("Location: index.php?page=voir_groupes&id=$id_promo&error=" . urlencode("Ce nom de groupe existe déjà."));
                    } else {
                        $this->pdo->prepare("INSERT INTO groupe (nom_groupe, id_promo) VALUES (?, ?)")->execute([$nom_groupe, $id_promo]);
                        header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("Groupe ajouté !"));
                    }
                    exit;
                }
            }

            if ($action === 'modifier_groupe') {
                $id_groupe = (int) $_POST['id_groupe'];
                $nom_groupe = trim($_POST['nom_groupe'] ?? '');

                if ($id_groupe > 0 && !empty($nom_groupe)) {
                    $stmtCheck = $this->pdo->prepare("SELECT COUNT(*) FROM groupe WHERE nom_groupe = ? AND id_promo = ? AND id_groupe != ?");
                    $stmtCheck->execute([$nom_groupe, $id_promo, $id_groupe]);

                    if ($stmtCheck->fetchColumn() > 0) {
                        header("Location: index.php?page=voir_groupes&id=$id_promo&error=" . urlencode("Ce nom de groupe existe déjà."));
                    } else {
                        $this->pdo->prepare("UPDATE groupe SET nom_groupe = ? WHERE id_groupe = ?")->execute([$nom_groupe, $id_groupe]);
                        header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("Nom du groupe mis à jour !"));
                    }
                    exit;
                }
            }

            if ($action === 'ajouter_etudiant') {
                $nom = trim($_POST['nom'] ?? '');
                $prenom = trim($_POST['prenom'] ?? '');
                $id_grp = (int) $_POST['id_groupe'];
                $tt = isset($_POST['tiers_temps']) ? 1 : 0;
                $pmr = isset($_POST['mob_reduite']) ? 1 : 0;
                if (!empty($nom) && !empty($prenom) && $id_grp > 0) {
                    $this->pdo->prepare("INSERT INTO etudiant (nom_etudiant, prenom_etudiant, id_groupe, tiers_temps, mob_reduite) VALUES (?, ?, ?, ?, ?)")
                        ->execute([$nom, $prenom, $id_grp, $tt, $pmr]);
                    header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("Étudiant ajouté !"));
                    exit;
                }
            }

            if ($action === 'modifier_etudiant') {
                $id_etu = (int) $_POST['id_etudiant'];
                $nom = trim($_POST['nom'] ?? '');
                $prenom = trim($_POST['prenom'] ?? '');
                $tt = isset($_POST['tiers_temps']) ? 1 : 0;
                $pmr = isset($_POST['mob_reduite']) ? 1 : 0;

                if ($id_etu > 0 && !empty($nom)) {
                    $this->pdo->prepare("UPDATE etudiant SET nom_etudiant = ?, prenom_etudiant = ?, tiers_temps = ?, mob_reduite = ? WHERE id_etudiant = ?")
                        ->execute([$nom, $prenom, $tt, $pmr, $id_etu]);
                    header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("Étudiant mis à jour !"));
                    exit;
                }
            }

            if ($action === 'sauvegarder_deplacements') {
                $mouvements = json_decode($_POST['mouvements'], true);
                if (is_array($mouvements)) {
                    $stmt = $this->pdo->prepare("UPDATE etudiant SET id_groupe = ? WHERE id_etudiant = ?");
                    foreach ($mouvements as $m) {
                        $stmt->execute([$m['id_groupe'], $m['id_etudiant']]);
                    }
                    header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("Placements sauvegardés !"));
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

                        if ($id_etu > 0 && !empty($nom)) {
                            $stmtG = $this->pdo->prepare("SELECT id_groupe FROM groupe WHERE nom_groupe = ? AND id_promo = ?");
                            $stmtG->execute([$nom_grp, $id_promo]);
                            $id_grp = $stmtG->fetchColumn();

                            if (!$id_grp) {
                                $this->pdo->prepare("INSERT INTO groupe (nom_groupe, id_promo) VALUES (?, ?)")->execute([$nom_grp, $id_promo]);
                                $id_grp = $this->pdo->lastInsertId();
                            }

                            $stmtE = $this->pdo->prepare("INSERT INTO etudiant (id_etudiant, nom_etudiant, prenom_etudiant, id_groupe, tiers_temps, mob_reduite) VALUES (?, ?, ?, ?, 0, 0) ON DUPLICATE KEY UPDATE id_groupe = ?, nom_etudiant = ?, prenom_etudiant = ?");
                            $stmtE->execute([$id_etu, $nom, $prenom, $id_grp, $id_grp, $nom, $prenom]);
                            $count++;
                        }
                    }
                    fclose($handle);
                    header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("$count étudiants importés !"));
                    exit;
                }
            }
        }

        if (isset($_GET['action'])) {
            if ($_GET['action'] === 'supprimer_etudiant' && isset($_GET['id_etudiant'])) {
                $this->pdo->prepare("DELETE FROM etudiant WHERE id_etudiant = ?")->execute([(int) $_GET['id_etudiant']]);
                header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("Étudiant supprimé."));
                exit;
            }
            if ($_GET['action'] === 'supprimer_groupe' && isset($_GET['id_groupe'])) {
                $id_grp = (int) $_GET['id_groupe'];
                $this->pdo->prepare("DELETE FROM etudiant WHERE id_groupe = ?")->execute([$id_grp]);
                $this->pdo->prepare("DELETE FROM groupe WHERE id_groupe = ?")->execute([$id_grp]);
                header("Location: index.php?page=voir_groupes&id=$id_promo&success=" . urlencode("Groupe supprimé."));
                exit;
            }
        }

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

        echo $this->twig->render('pages/voir_groupes.html.twig', [
            'title' => 'Groupes - ' . $promo->getNomPromo(),
            'promo' => $promo,
            'groupes' => $groupes,
            'etudiantsParGroupe' => $etudiantsParGroupe,
            'user' => $user,
            'error' => $error,
            'success' => $success
        ]);
    }

    public function apiGetEtudiant($user)
    {
        if (isset($_GET['id']) && $user) {
            $id = (int) $_GET['id'];
            $etudiantDAO = new \EtudiantDAO($this->pdo);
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
    }
}
?>