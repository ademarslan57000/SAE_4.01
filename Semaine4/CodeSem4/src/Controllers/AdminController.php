<?php
namespace App\Controllers;

use PDO;
use Twig\Environment;

class AdminController
{
    private $pdo;
    private $twig;

    public function __construct(PDO $pdo, Environment $twig)
    {
        $this->pdo = $pdo;
        $this->twig = $twig;
    }

    public function departements($user)
    {
        $departementDAO = new \DepartementDAO($this->pdo);
        $erreur = null;
        $success = $_GET['success'] ?? null;

        if (isset($_GET['erreur'])) {
            if ($_GET['erreur'] === 'doublon')
                $erreur = "Ce département existe déjà !";
            elseif ($_GET['erreur'] === 'trop_long')
                $erreur = "Le nom ne doit pas dépasser 30 caractères !";
            else
                $erreur = $_GET['erreur'];
        }

        if (isset($_GET['action']) && $_GET['action'] === 'ajouter' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_dpt = trim($_POST['nom_dpt'] ?? '');
            if (!empty($nom_dpt)) {
                if (mb_strlen($nom_dpt) > 30) {
                    header('Location: index.php?page=departements&erreur=trop_long');
                    exit;
                }
                $stmtCheck = $this->pdo->prepare("SELECT COUNT(*) FROM departement WHERE nom_dpt = :nom");
                $stmtCheck->execute(['nom' => $nom_dpt]);

                if ($stmtCheck->fetchColumn() == 0) {
                    $nouveauDpt = new \Departement(0, $nom_dpt);
                    $departementDAO->create($nouveauDpt);
                    header('Location: index.php?page=departements&success=' . urlencode('Département ajouté avec succès !'));
                    exit;
                } else {
                    header('Location: index.php?page=departements&erreur=doublon');
                    exit;
                }
            }
        }

        if (isset($_GET['action']) && $_GET['action'] === 'modifier' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_dpt = trim($_POST['nom_dpt'] ?? '');
            if ($nom_dpt) {
                $dptUpdate = new \Departement((int) $_GET['id'], $nom_dpt);
                $departementDAO->update($dptUpdate);
            }
            header('Location: index.php?page=departements&success=' . urlencode('Département modifié avec succès !'));
            exit;
        }

        if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
            try {
                $departementDAO->delete((int) $_GET['id']);
                header('Location: index.php?page=departements&success=' . urlencode('Département supprimé avec succès !'));
                exit;
            } catch (\PDOException $e) {
                header('Location: index.php?page=departements&erreur=' . urlencode('Impossible de supprimer : des promotions y sont liées.'));
                exit;
            }
        }

        echo $this->twig->render('pages/departements.html.twig', [
            'title' => 'Départements',
            'departements' => $departementDAO->getAll(),
            'user' => $user,
            'erreur' => $erreur,
            'success' => $success,
            'current_page' => 'departements'
        ]);
    }

    public function batiments($user)
    {
        $batimentDAO = new \BatimentDAO($this->pdo);
        $erreur = null;
        $success = $_GET['success'] ?? null;

        if (isset($_GET['erreur'])) {
            if ($_GET['erreur'] === 'doublon')
                $erreur = "Ce bâtiment existe déjà !";
            elseif ($_GET['erreur'] === 'trop_long')
                $erreur = "Le nom (max 30) ou l'adresse (max 100) est trop long !";
            else
                $erreur = $_GET['erreur'];
        }

        if (isset($_GET['action']) && $_GET['action'] === 'ajouter' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_bat = trim($_POST['nom_bat'] ?? '');
            $ad_bat = trim($_POST['ad_bat'] ?? 'Adresse non spécifiée');

            if (!empty($nom_bat)) {
                if (mb_strlen($nom_bat) > 30 || mb_strlen($ad_bat) > 100) {
                    header('Location: index.php?page=batiments&erreur=trop_long');
                    exit;
                }
                $stmtCheck = $this->pdo->prepare("SELECT COUNT(*) FROM batiment WHERE nom_bat = :nom AND ad_bat = :ad");
                $stmtCheck->execute(['nom' => $nom_bat, 'ad' => $ad_bat]);

                if ($stmtCheck->fetchColumn() == 0) {
                    $nouveauBat = new \Batiment(0, $nom_bat, $ad_bat);
                    $batimentDAO->create($nouveauBat);
                    header('Location: index.php?page=batiments&success=Bâtiment ajouté avec succès !');
                    exit;
                } else {
                    header('Location: index.php?page=batiments&erreur=doublon');
                    exit;
                }
            }
        }

        if (isset($_GET['action']) && $_GET['action'] === 'modifier' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_bat = trim($_POST['nom_bat'] ?? '');
            $ad_bat = trim($_POST['ad_bat'] ?? '');

            if ($nom_bat && $ad_bat) {
                $batimentUpdate = new \Batiment((int) $_GET['id'], $nom_bat, $ad_bat);
                $batimentDAO->update($batimentUpdate);
            }
            header('Location: index.php?page=batiments&success=' . urlencode('Bâtiment modifié avec succès !'));
            exit;
        }

        if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
            try {
                $batimentDAO->delete((int) $_GET['id']);
                header('Location: index.php?page=batiments&success=' . urlencode('Bâtiment supprimé avec succès !'));
                exit;
            } catch (\PDOException $e) {
                header('Location: index.php?page=batiments&erreur=' . urlencode('Impossible de supprimer : des salles y sont liées.'));
                exit;
            }
        }

        echo $this->twig->render('pages/batiments.html.twig', [
            'title' => 'Bâtiments',
            'batiments' => $batimentDAO->getAll(),
            'user' => $user,
            'erreur' => $erreur,
            'success' => $success,
            'current_page' => 'batiments'
        ]);
    }

    public function promotions($user)
    {
        $promotionDAO = new \PromotionDAO($this->pdo);
        $departementDAO = new \DepartementDAO($this->pdo);
        $erreur = null;
        $success = $_GET['success'] ?? null;

        if (isset($_GET['erreur'])) {
            if ($_GET['erreur'] === 'doublon')
                $erreur = "Cette promotion existe déjà !";
            elseif ($_GET['erreur'] === 'annee_invalide')
                $erreur = "L'année doit être comprise entre 2021 et 2100 !";
            elseif ($_GET['erreur'] === 'trop_long')
                $erreur = "Le nom est trop long (30 max) !";
            else
                $erreur = $_GET['erreur'];
        }

        if (isset($_GET['action']) && $_GET['action'] === 'ajouter' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_promo = trim($_POST['nom_promo'] ?? '');
            $annee = (int) ($_POST['annee'] ?? 2025);
            $id_dpt = (int) ($_POST['id_dpt'] ?? 0);

            if (!empty($nom_promo) && $id_dpt > 0) {
                if ($annee <= 2020 || $annee > 2100) {
                    header('Location: index.php?page=promotions&erreur=annee_invalide');
                    exit;
                }

                $stmtCheck = $this->pdo->prepare("SELECT COUNT(*) FROM promotion WHERE nom_promo = :nom AND annee = :annee AND id_dpt = :id_dpt");
                $stmtCheck->execute(['nom' => $nom_promo, 'annee' => $annee, 'id_dpt' => $id_dpt]);

                if ($stmtCheck->fetchColumn() == 0) {
                    $nouvellePromo = new \Promotion(0, $nom_promo, $annee, $id_dpt);
                    $promotionDAO->create($nouvellePromo);
                    header('Location: index.php?page=promotions&success=' . urlencode('Promotion ajoutée avec succès !'));
                    exit;
                } else {
                    header('Location: index.php?page=promotions&erreur=doublon');
                    exit;
                }
            }
        }

        if (isset($_GET['action']) && $_GET['action'] === 'modifier' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_promo = trim($_POST['nom_promo'] ?? '');
            $annee = (int) ($_POST['annee'] ?? 0);
            $id_dpt = (int) ($_POST['id_dpt'] ?? 0);

            if (!empty($nom_promo) && $id_dpt > 0) {
                if ($annee <= 2020 || $annee > 2100) {
                    header('Location: index.php?page=promotions&id=' . $_GET['id'] . '&erreur=annee_invalide');
                    exit;
                }
                $promoUpdate = new \Promotion((int) $_GET['id'], $nom_promo, $annee, $id_dpt);
                $promotionDAO->update($promoUpdate);
            }
            header('Location: index.php?page=promotions&success=' . urlencode('Promotion modifiée avec succès !'));
            exit;
        }

        if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
            $id_promo_a_supprimer = (int) $_GET['id'];
            try {
                $this->pdo->prepare("DELETE FROM etudiant WHERE id_groupe IN (SELECT id_groupe FROM groupe WHERE id_promo = ?)")->execute([$id_promo_a_supprimer]);
                $this->pdo->prepare("DELETE FROM groupe WHERE id_promo = ?")->execute([$id_promo_a_supprimer]);
                $promotionDAO->delete($id_promo_a_supprimer);

                header('Location: index.php?page=promotions&success=' . urlencode('Promotion et ses données supprimées !'));
                exit;
            } catch (\PDOException $e) {
                header('Location: index.php?page=promotions&erreur=' . urlencode('Erreur lors de la suppression.'));
                exit;
            }
        }

        echo $this->twig->render('pages/promotions.html.twig', [
            'title' => 'Promotions',
            'promotions' => $promotionDAO->getAll(),
            'departements' => $departementDAO->getAll(),
            'user' => $user,
            'erreur' => $erreur,
            'success' => $success,
            'current_page' => 'promotions'
        ]);
    }

    public function salles($user)
    {
        $salleDAO = new \SalleDAO($this->pdo);
        $batimentDAO = new \BatimentDAO($this->pdo);
        $erreur = null;
        $success = $_GET['success'] ?? null;

        if (isset($_GET['action']) && $_GET['action'] === 'modifier' && isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $id_salle = (int) $_GET['id'];
            $nom_salle = trim($_POST['nom_salle'] ?? '');
            $id_bat = (int) $_POST['id_bat'];
            $etage = (int) $_POST['etage'];
            $capacite = (int) $_POST['capacite'];

            if (!empty($nom_salle) && $id_bat > 0) {
                $salle = $salleDAO->getById($id_salle);
                if ($salle) {
                    $salleUpdate = new \Salle($id_salle, $nom_salle, $etage, $id_bat, $salle->getIdDpt(), $capacite);
                    $salleDAO->update($salleUpdate);
                    header('Location: index.php?page=salles&success=' . urlencode('Salle modifiée avec succès !'));
                    exit;
                }
            }
        }

        if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
            try {
                $this->pdo->prepare("DELETE FROM siege WHERE id_salle = ?")->execute([(int) $_GET['id']]);
                $salleDAO->delete((int) $_GET['id']);
                header('Location: index.php?page=salles&success=' . urlencode('Salle supprimée avec succès !'));
                exit;
            } catch (\PDOException $e) {
                header('Location: index.php?page=salles&erreur=' . urlencode('Erreur lors de la suppression.'));
                exit;
            }
        }

        $salles = $salleDAO->getAll();
        $batiments = $batimentDAO->getAll();

        $batimentNamesById = [];
        foreach ($batiments as $bat) {
            $batimentNamesById[$bat['id_bat']] = $bat['nom_bat'];
        }

        $extractSalleParts = function ($nomSalle) {
            $nomSalle = trim($nomSalle);
            if ($nomSalle === '') {
                return ['', 0];
            }

            $pieces = preg_split('/\s+/', $nomSalle, 2);
            $type = $pieces[0];
            $numero = 0;

            if (isset($pieces[1])) {
                if (preg_match('/(\d+)/', $pieces[1], $m)) {
                    $numero = (int) $m[1];
                } elseif (is_numeric($pieces[1])) {
                    $numero = (int) $pieces[1];
                }
            } else {
                if (preg_match('/(\d+)/', $nomSalle, $m)) {
                    $numero = (int) $m[1];
                }
            }

            return [strtolower($type), $numero];
        };

        usort($salles, function ($a, $b) use ($batimentNamesById, $extractSalleParts) {
            $batA = strtolower($batimentNamesById[$a->getIdBat()] ?? '');
            $batB = strtolower($batimentNamesById[$b->getIdBat()] ?? '');

            if ($batA !== $batB) {
                return $batA <=> $batB;
            }

            [$typeA, $numA] = $extractSalleParts($a->getNomSalle());
            [$typeB, $numB] = $extractSalleParts($b->getNomSalle());

            if ($typeA !== $typeB) {
                return $typeA <=> $typeB;
            }

            if ($numA !== $numB) {
                return $numA <=> $numB;
            }

            return strtolower($a->getNomSalle()) <=> strtolower($b->getNomSalle());
        });

        echo $this->twig->render('pages/salles.html.twig', [
            'title' => 'Salles',
            'salles' => $salles,
            'batiments' => $batiments,
            'user' => $user,
            'erreur' => $erreur,
            'success' => $success,
            'current_page' => 'salles'
        ]);
    }

    public function configSalle($user)
    {
        $salleDAO = new \SalleDAO($this->pdo);
        $id_salle = (int) ($_GET['id'] ?? 0);
        $error = null;
        $batiments = $this->pdo->query("SELECT * FROM batiment ORDER BY nom_bat")->fetchAll(PDO::FETCH_ASSOC);
        $departements = $this->pdo->query("SELECT * FROM departement ORDER BY nom_dpt")->fetchAll(PDO::FETCH_ASSOC);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$id_salle && isset($_POST['nom_salle']) && !isset($_POST['grid'])) {
            $nom_salle = trim($_POST['nom_salle']);
            $etage = (int) $_POST['etage'];
            $id_bat = (int) $_POST['id_bat'];
            $id_dpt = (int) $_POST['id_dpt'];

            if (empty($nom_salle) || $id_bat <= 0 || $id_dpt <= 0) {
                $error = "Veuillez remplir tous les champs correctement.";
            } else {
                try {
                    $stmt = $this->pdo->prepare("INSERT INTO salle (nom_salle, etage, id_bat, id_dpt, capacite) VALUES (:nom, :etage, :id_bat, :id_dpt, 0)");
                    $stmt->execute(['nom' => $nom_salle, 'etage' => $etage, 'id_bat' => $id_bat, 'id_dpt' => $id_dpt]);
                    $id_salle = (int) $this->pdo->lastInsertId();
                    header('Location: index.php?page=config_salle&id=' . $id_salle . '&success=' . urlencode('Salle créée ! Configurez le plan maintenant.'));
                    exit;
                } catch (\Exception $e) {
                    $error = "Erreur lors de la création de la salle : " . $e->getMessage();
                }
            }
        }

        if (!$id_salle) {
            echo $this->twig->render('pages/config_salle.html.twig', [
                'title' => 'Ajouter une salle',
                'batiments' => $batiments,
                'departements' => $departements,
                'user' => $user,
                'error' => $error,
                'current_page' => 'config_salle'
            ]);
            return;
        }

        $salle = $salleDAO->getById($id_salle);
        if (!$salle) {
            header('Location: index.php?page=salles');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nom_salle']) && !isset($_POST['grid'])) {
            $nom_salle = trim($_POST['nom_salle'] ?? '');
            $etage = (int) ($_POST['etage'] ?? 0);
            $id_bat = (int) ($_POST['id_bat'] ?? 0);
            $id_dpt = (int) ($_POST['id_dpt'] ?? 0);

            if (empty($nom_salle) || $id_bat <= 0 || $id_dpt <= 0) {
                $error = "Veuillez remplir tous les champs correctement.";
            } else {
                $salleUpdate = new \Salle($id_salle, $nom_salle, $etage, $id_bat, $id_dpt, $salle->getCapacite());
                $salleDAO->update($salleUpdate);
                header('Location: index.php?page=config_salle&id=' . $id_salle . '&success=' . urlencode('Salle modifiée avec succès !'));
                exit;
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grid'])) {
            $grid = json_decode($_POST['grid'], true);
            $this->pdo->prepare("DELETE FROM siege WHERE id_salle = :id_salle")->execute(['id_salle' => $id_salle]);

            $capacite = 0;
            $stmtSiege = $this->pdo->prepare("INSERT INTO siege (id_salle, coord_x, coord_y, type_siege) VALUES (?, ?, ?, ?)");
            foreach ($grid as $y => $row) {
                foreach ($row as $x => $type) {
                    $stmtSiege->execute([$id_salle, $x, $y, $type]);
                    if ($type === 1 || $type === 3 || $type === 4)
                        $capacite++;
                }
            }
            $this->pdo->prepare("UPDATE salle SET capacite = :capacite WHERE id_salle = :id_salle")->execute(['capacite' => $capacite, 'id_salle' => $id_salle]);
            header('Location: index.php?page=salles&success=' . urlencode('Plan de salle sauvegardé !'));
            exit;
        }

        $stmtSieges = $this->pdo->prepare("SELECT coord_x, coord_y, type_siege FROM siege WHERE id_salle = :id_salle ORDER BY coord_y, coord_x");
        $stmtSieges->execute(['id_salle' => $id_salle]);
        $sieges = $stmtSieges->fetchAll(PDO::FETCH_ASSOC);

        echo $this->twig->render('pages/config_salle.html.twig', [
            'title' => 'Configuration de la salle',
            'salle' => $salle,
            'sieges' => $sieges,
            'batiments' => $batiments,
            'departements' => $departements,
            'user' => $user,
            'error' => $error,
            'current_page' => 'config_salle'
        ]);
    }
}