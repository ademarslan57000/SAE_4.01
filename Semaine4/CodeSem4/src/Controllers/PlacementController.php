<?php
namespace App\Controllers;

use PDO;
use Twig\Environment;

class PlacementController
{
    private $pdo;
    private $twig;

    public function __construct(PDO $pdo, Environment $twig)
    {
        $this->pdo = $pdo;
        $this->twig = $twig;
    }
    public function placement($user)
    {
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
            $duree_secondes = 0;

            if (count($duree_parts) >= 2) {
                $duree_secondes = ((int) $duree_parts[0] * 3600) + ((int) $duree_parts[1] * 60);
                $end_timestamp = $start_timestamp + $duree_secondes;
                $heure_fin_estimee = date('H:i', $end_timestamp);
            }

            $jour_semaine = 0;
            if (!empty($date_devoir)) {
                $jour_semaine = (int) date('N', strtotime($date_devoir));
            }
            $stmtCheck = $this->pdo->prepare("SELECT COUNT(*) FROM devoir WHERE nom_devoir = :nom AND date_devoir = :date AND heure_devoir = :heure AND id_ens = :id_ens");
            $stmtCheck->execute([
                'nom' => $nom_devoir,
                'date' => $date_devoir,
                'heure' => $heure_devoir,
                'id_ens' => $_SESSION['prof_id']
            ]);
            $est_un_doublon = $stmtCheck->fetchColumn() > 0;

            if (empty($nom_devoir) || empty($date_devoir) || empty($heure_devoir) || empty($duree_devoir)) {
                $error = "Veuillez remplir tous les champs obligatoires.";
            } elseif (mb_strlen($nom_devoir) > 100) {
                $error = "Le nom de l'examen est trop long (100 caractères max).";
            } elseif ($est_un_doublon) {
                $error = "Doublon : L'examen '$nom_devoir' existe déjà à cette heure exacte.";
            } elseif ($date_devoir < $aujourdhui) {
                $error = "La date de l'examen est déjà passée.";
            } elseif ($jour_semaine === 7) {
                $error = "L'IUT est fermé le dimanche.";
            } elseif ($heure_devoir < '08:00' || $heure_fin_estimee > '18:00') {
                $error = "L'IUT est ouverte de 08:00 à 18:00 (Fin estimée : $heure_fin_estimee).";
            } elseif ($jour_semaine === 6 && $heure_fin_estimee > '12:00') {
                $error = "Le samedi, l'IUT ferme à 12:00 (Fin estimée : $heure_fin_estimee).";

            } elseif ($duree_secondes <= 0) {
                $error = "La durée de l'examen ne peut pas être de 0 minute.";
            } elseif ($duree_secondes > (4 * 3600)) {
                $error = "Durée excessive : un examen ne peut pas dépasser 4h00 (Règlement des études).";
            } else {
                try {
                    $stmt = $this->pdo->prepare("INSERT INTO devoir (nom_devoir, date_devoir, heure_devoir, duree_devoir, id_ens) VALUES (:nom, :date, :heure, :duree, :id_ens)");
                    $stmt->execute([
                        'nom' => $nom_devoir,
                        'date' => $date_devoir,
                        'heure' => $heure_devoir,
                        'duree' => $duree_devoir,
                        'id_ens' => $_SESSION['prof_id']
                    ]);

                    $id_nouveau_devoir = $this->pdo->lastInsertId();

                    header('Location: index.php?page=nouveau_placement&id_devoir=' . $id_nouveau_devoir . '&success=' . urlencode('Examen créé ! Étape 2 : Configurez le placement.'));
                    exit;
                } catch (\PDOException $e) {
                    $error = "Erreur de base de données : " . $e->getMessage();
                }
            }
        }
        echo $this->twig->render('pages/placement.html.twig', [
            'title' => 'Nouveau Placement',
            'user' => $user,
            'error' => $error,
            'val_nom' => $nom_devoir ?? '',
            'val_date' => $date_devoir ?? '',
            'val_heure' => $heure_devoir ?? '',
            'val_duree' => $duree_devoir ?? '02:00'
        ]);
    }
    public function nouveauPlacement($user)
    {
        $error = $_GET['error'] ?? null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id_devoir = (int) $_POST['id_devoir'];
            $id_promo = (int) $_POST['id_promo'];
            $id_groupe = $_POST['id_groupe'];
            $id_salle = (int) $_POST['id_salle'];

            $groupes_post = $_POST['id_groupe'] ?? '0';

            if (is_array($groupes_post)) {
                $id_groupe = implode(',', array_map('intval', $groupes_post));
            } else {
                $id_groupe = trim((string) $groupes_post);
            }

            $stmtDevoir = $this->pdo->prepare("SELECT date_devoir, heure_devoir, duree_devoir FROM devoir WHERE id_devoir = ?");
            $stmtDevoir->execute([$id_devoir]);
            $leDevoir = $stmtDevoir->fetch(PDO::FETCH_ASSOC);

            if ($leDevoir) {
                $start_A = $leDevoir['heure_devoir'];
                $duree_secondes = strtotime($leDevoir['duree_devoir']) - strtotime('TODAY');
                $end_A = date('H:i:s', strtotime($start_A) + $duree_secondes);
                $date_A = $leDevoir['date_devoir'];
                try {
                    $sqlCollision = "
                        SELECT nom_devoir, heure_devoir, duree_devoir, id_ens 
                        FROM devoir 
                        WHERE id_salle = :salle 
                          AND date_devoir = :date_A
                          AND id_devoir != :id_devoir
                          AND heure_devoir < :end_A 
                          AND ADDTIME(heure_devoir, duree_devoir) > :start_A
                    ";

                    $stmtCol = $this->pdo->prepare($sqlCollision);
                    $stmtCol->execute([
                        'salle' => $id_salle,
                        'date_A' => $date_A,
                        'id_devoir' => $id_devoir,
                        'end_A' => $end_A,
                        'start_A' => $start_A
                    ]);
                    $collision = $stmtCol->fetch(PDO::FETCH_ASSOC);

                    if ($collision) {
                        $heure_fin_collision = date('H:i', strtotime($collision['heure_devoir']) + (strtotime($collision['duree_devoir']) - strtotime('TODAY')));
                        if ($collision['id_ens'] == $_SESSION['prof_id']) {
                            $msgError = "Vous avez déjà réservé cette salle pour votre examen '{$collision['nom_devoir']}' de " . date('H:i', strtotime($collision['heure_devoir'])) . " à {$heure_fin_collision}.";
                        } else {
                            $msgError = "Impossible : Cette salle est déjà réservée par un autre enseignant pour l'examen '{$collision['nom_devoir']}' de " . date('H:i', strtotime($collision['heure_devoir'])) . " à {$heure_fin_collision}.";
                        }
                        header("Location: index.php?page=nouveau_placement&id_devoir=$id_devoir&error=" . urlencode($msgError));
                        exit;

                    } else {
                        $this->pdo->prepare("UPDATE devoir SET id_salle = ? WHERE id_devoir = ?")->execute([$id_salle, $id_devoir]);
                        header("Location: index.php?page=generer_placement&devoir=$id_devoir&promo=$id_promo&groupe=$id_groupe&salle=$id_salle");
                        exit;
                    }
                } catch (\PDOException $e) {
                    header("Location: index.php?page=nouveau_placement&id_devoir=$id_devoir&error=" . urlencode("Erreur SQL : " . $e->getMessage()));
                    exit;
                }
            }
        }
        $promotions = $this->pdo->query("SELECT p.*, COUNT(e.id_etudiant) as nb_etudiants FROM promotion p LEFT JOIN groupe g ON p.id_promo = g.id_promo LEFT JOIN etudiant e ON g.id_groupe = e.id_groupe GROUP BY p.id_promo")->fetchAll(PDO::FETCH_ASSOC);
        $devoirs = $this->pdo->query("SELECT * FROM devoir ORDER BY id_devoir DESC")->fetchAll(PDO::FETCH_ASSOC);
        $groupes = $this->pdo->query("SELECT g.*, COUNT(e.id_etudiant) as nb_etudiants FROM groupe g LEFT JOIN etudiant e ON g.id_groupe = e.id_groupe GROUP BY g.id_groupe")->fetchAll(PDO::FETCH_ASSOC);
        $salles = $this->pdo->query("SELECT * FROM salle ORDER BY nom_salle")->fetchAll(PDO::FETCH_ASSOC);

        $stmtSieges = $this->pdo->query("SELECT id_salle, coord_x, coord_y, type_siege FROM siege ORDER BY id_salle, coord_y, coord_x");
        $allSieges = $stmtSieges->fetchAll(PDO::FETCH_ASSOC);
        $siegesBySalle = [];
        foreach ($allSieges as $siege) {
            $idSalle = (int) $siege['id_salle'];
            if (!isset($siegesBySalle[$idSalle])) {
                $siegesBySalle[$idSalle] = [];
            }
            $siegesBySalle[$idSalle][] = [
                'coord_x' => (int) $siege['coord_x'],
                'coord_y' => (int) $siege['coord_y'],
                'type_siege' => (int) $siege['type_siege']
            ];
        }

        echo $this->twig->render('pages/nouveau_placement.html.twig', [
            'user' => $user,
            'promotions' => $promotions,
            'devoirs' => $devoirs,
            'groupes' => $groupes,
            'salles' => $salles,
            'sieges_by_salle' => $siegesBySalle,
            'id_devoir_preselect' => $_GET['id_devoir'] ?? null,
            'error' => $error
        ]);
    }

    public function genererPlacement($user)
    {
        $id_devoir = (int) ($_GET['devoir'] ?? 0);
        $id_groupe_str = $_GET['groupe'] ?? '0';
        $id_promo = (int) ($_GET['promo'] ?? 0);
        $id_salle = (int) ($_GET['salle'] ?? 0);


        if (!$id_devoir || !$id_salle) {
            die("Erreur : Paramètres manquants.");
        }

        $session_key = "placement_cache_{$id_devoir}_{$id_promo}_{$id_groupe_str}_{$id_salle}";
        if (isset($_GET['reshuffle']) && $_GET['reshuffle'] == '1') {
            unset($_SESSION[$session_key]);
            header("Location: index.php?page=generer_placement&devoir=$id_devoir&promo=$id_promo&groupe=$id_groupe_str&salle=$id_salle");
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['placements_json'])) {
            $placements = json_decode($_POST['placements_json'], true);

            if (is_array($placements)) {
                try {
                    $this->pdo->beginTransaction();

                    $stmtDel = $this->pdo->prepare("DELETE FROM placement WHERE id_devoir = ?");
                    $stmtDel->execute([$id_devoir]);

                    $stmtIns = $this->pdo->prepare("INSERT INTO placement (id_devoir, id_etudiant, id_siege) VALUES (?, ?, ?)");
                    foreach ($placements as $p) {
                        if (!empty($p['id_etudiant']) && !empty($p['id_siege'])) {
                            $stmtIns->execute([$id_devoir, $p['id_etudiant'], $p['id_siege']]);
                        }
                    }

                    $this->pdo->commit();
                    unset($_SESSION[$session_key]);
                    header("Location: index.php?page=dashboard&success=" . urlencode("Le plan de salle a été enregistré définitivement !"));
                    exit;

                } catch (\PDOException $e) {
                    $this->pdo->rollBack();
                    die("Erreur lors de la sauvegarde : " . $e->getMessage());
                }
            }
        }
        $stmtDev = $this->pdo->prepare("SELECT id_devoir, nom_devoir, DATE_FORMAT(date_devoir, '%d/%m/%Y') as date_fr FROM devoir WHERE id_devoir = :id");
        $stmtDev->execute(['id' => $id_devoir]);
        $devoir = $stmtDev->fetch(PDO::FETCH_ASSOC);

        if (!$devoir) {
            die("Erreur : Devoir introuvable.");
        }

        $stmtSalle = $this->pdo->prepare("SELECT nom_salle FROM salle WHERE id_salle = :id");
        $stmtSalle->execute(['id' => $id_salle]);
        $salle = $stmtSalle->fetch(PDO::FETCH_ASSOC);

        if (!$salle) {
            die("Erreur : Salle introuvable.");
        }
        $stmtSaved = $this->pdo->prepare("
            SELECT p.id_etudiant, p.id_siege, e.nom_etudiant, e.prenom_etudiant, e.tiers_temps, e.mob_reduite, s.coord_x, s.coord_y 
            FROM placement p 
            JOIN etudiant e ON p.id_etudiant = e.id_etudiant 
            JOIN siege s ON p.id_siege = s.id_siege 
            WHERE p.id_devoir = ?
        ");
        $stmtSaved->execute([$id_devoir]);
        $savedPlacement = $stmtSaved->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($savedPlacement) && !isset($_GET['reshuffle'])) {
            $stmtSiege = $this->pdo->prepare("SELECT id_siege, coord_x, coord_y, type_siege FROM siege WHERE id_salle = :id_salle");
            $stmtSiege->execute(['id_salle' => $id_salle]);
            $tousLesSieges = $stmtSiege->fetchAll(PDO::FETCH_ASSOC);

            $maxX = 0;
            $maxY = 0;
            foreach ($tousLesSieges as $s) {
                if ($s['coord_x'] > $maxX)
                    $maxX = $s['coord_x'];
                if ($s['coord_y'] > $maxY)
                    $maxY = $s['coord_y'];
            }
            $maxX++;
            $maxY++;

            $grid = [];
            foreach ($tousLesSieges as $s) {
                $grid[$s['coord_y'] + 1][$s['coord_x'] + 1] = [
                    'id_siege' => $s['id_siege'],
                    'type' => ($s['type_siege'] == 0 ? 'couloir' : ($s['type_siege'] == 3 ? 'pmr' : ($s['type_siege'] == 4 ? 'tiers' : 'normal'))),
                    'etudiant' => null
                ];
            }

            foreach ($savedPlacement as $p) {
                $label = $p['prenom_etudiant'] . " " . $p['nom_etudiant'];
                if ($p['tiers_temps'])
                    $label = "⏱️ " . $label;
                if ($p['mob_reduite'])
                    $label = "🦽 " . $label;

                $grid[$p['coord_y'] + 1][$p['coord_x'] + 1]['etudiant'] = $label;
                $grid[$p['coord_y'] + 1][$p['coord_x'] + 1]['id_etudiant'] = $p['id_etudiant'];
                $grid[$p['coord_y'] + 1][$p['coord_x'] + 1]['est_pmr'] = $p['mob_reduite'];
                $grid[$p['coord_y'] + 1][$p['coord_x'] + 1]['est_tiers_temps'] = $p['tiers_temps'];
            }
            $warnings = ["Note : Ce plan est chargé depuis la base de données."];
        } elseif (isset($_SESSION[$session_key])) {
            $grid = $_SESSION[$session_key]['grid'];
            $warnings = $_SESSION[$session_key]['warnings'];
            $maxX = $_SESSION[$session_key]['maxX'];
            $maxY = $_SESSION[$session_key]['maxY'];
        } else {
            if ($id_promo > 0 && $id_groupe_str === '0') {
                $stmtEtu = $this->pdo->prepare("SELECT e.id_etudiant, e.nom_etudiant, e.prenom_etudiant, e.mob_reduite, e.tiers_temps FROM etudiant e JOIN groupe g ON e.id_groupe = g.id_groupe WHERE g.id_promo = :id");
                $stmtEtu->execute(['id' => $id_promo]);
            } else {
                if (preg_match('/^[\d,]+$/', $id_groupe_str)) {
                    $stmtEtu = $this->pdo->query("SELECT id_etudiant, nom_etudiant, prenom_etudiant, mob_reduite, tiers_temps FROM etudiant WHERE id_groupe IN ($id_groupe_str)");
                } else {
                    die("Erreur : Format de groupe invalide.");
                }
            }
            $etudiants = $stmtEtu->fetchAll(PDO::FETCH_ASSOC);

            $stmtSiege = $this->pdo->prepare("SELECT id_siege, coord_x, coord_y, type_siege FROM siege WHERE id_salle = :id_salle ORDER BY coord_y, coord_x");
            $stmtSiege->execute(['id_salle' => $id_salle]);
            $sieges = $stmtSiege->fetchAll(PDO::FETCH_ASSOC);

            if (empty($sieges)) {
                die("Erreur : Aucun siège trouvé.");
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
                $grid[$y][$x]['id_siege'] = $siege['id_siege'];
                switch ($siege['type_siege']) {
                    case 0:
                        $grid[$y][$x]['type'] = 'couloir';
                        break;
                    case 1:
                        $grid[$y][$x]['type'] = 'normal';
                        $siegesNormaux[] = $siege;
                        break;
                    case 2:
                        $grid[$y][$x]['type'] = 'prof';
                        break;
                    case 3:
                        $grid[$y][$x]['type'] = 'pmr';
                        $siegesPMR[] = $siege;
                        break;
                    case 4:
                        $grid[$y][$x]['type'] = 'tiers';
                        $siegesTiersTemps[] = $siege;
                        break;
                }
            }

            $tousLesSieges = array_merge($siegesNormaux, $siegesPMR, $siegesTiersTemps);
            if (count($etudiants) > count($tousLesSieges)) {
                header("Location: index.php?page=nouveau_placement&id_devoir=" . $id_devoir . "&error=" . urlencode("La salle est trop petite (Capacité : " . count($tousLesSieges) . ")."));
                exit();
            }

            shuffle($etudiants);
            $warnings = [];

            $etudiantsPMR = [];
            $etudiantsTiersTemps = [];
            $etudiantsStandards = [];

            foreach ($etudiants as $etu) {
                if ((int) $etu['mob_reduite'] === 1) {
                    $etudiantsPMR[] = $etu;
                } elseif ((int) $etu['tiers_temps'] === 1) {
                    $etudiantsTiersTemps[] = $etu;
                } else {
                    $etudiantsStandards[] = $etu;
                }
            }

            if (count($etudiantsPMR) > count($siegesPMR)) {
                header("Location: index.php?page=nouveau_placement&id_devoir=" . $id_devoir . "&error=" . urlencode("Nombre de places PMR insuffisant pour les étudiants PMR."));
                exit();
            }

            if (count($etudiantsTiersTemps) > count($siegesTiersTemps)) {
                header("Location: index.php?page=nouveau_placement&id_devoir=" . $id_devoir . "&error=" . urlencode("Nombre de places Tiers Temps insuffisant pour les étudiants concernés."));
                exit();
            }

            $buildLabel = function ($etu) {
                $label = $etu['prenom_etudiant'] . " " . $etu['nom_etudiant'];
                if ((int) $etu['mob_reduite'] === 1)
                    return "🦽(PMR) " . $label;
                if ((int) $etu['tiers_temps'] === 1)
                    return "⏱️(TT) " . $label;
                return $label;
            };

            $assignFixedSeat = function ($etu, $siege) use (&$grid, $buildLabel) {
                $x = (int) $siege['coord_x'] + 1;
                $y = (int) $siege['coord_y'] + 1;
                $grid[$y][$x]['etudiant'] = $buildLabel($etu);
                $grid[$y][$x]['id_etudiant'] = $etu['id_etudiant'];
                $grid[$y][$x]['id_siege'] = $siege['id_siege'];
                $grid[$y][$x]['est_pmr'] = ((int) $etu['mob_reduite'] === 1);
                $grid[$y][$x]['est_tiers_temps'] = ((int) $etu['tiers_temps'] === 1);
            };

            $isAmphi = stripos($salle['nom_salle'] ?? '', 'amphi') !== false;

            if ($isAmphi) {
                $countByParity = [0 => 0, 1 => 0];
                foreach ($tousLesSieges as $siege) {
                    $parity = ((int) $siege['coord_x']) % 2;
                    $countByParity[$parity]++;
                }

                $primaryParity = ($countByParity[0] >= $countByParity[1]) ? 0 : 1;

                $primarySeats = [];
                $secondarySeats = [];
                foreach ($tousLesSieges as $siege) {
                    $parity = ((int) $siege['coord_x']) % 2;
                    if ($parity === $primaryParity) {
                        $primarySeats[] = $siege;
                    } else {
                        $secondarySeats[] = $siege;
                    }
                }

                $sortFrontRows = function ($a, $b) {
                    if ((int) $a['coord_y'] === (int) $b['coord_y']) {
                        return (int) $a['coord_x'] <=> (int) $b['coord_x'];
                    }
                    return (int) $a['coord_y'] <=> (int) $b['coord_y'];
                };

                usort($primarySeats, $sortFrontRows);
                usort($secondarySeats, $sortFrontRows);

                if (count($etudiants) > count($primarySeats)) {
                    $warnings[] = "Capacité en colonnes alternées insuffisante : extension sur les autres colonnes.";
                }

                $orderedSeats = array_merge($primarySeats, $secondarySeats);

                $orderedPMR = array_values(array_filter($orderedSeats, function ($s) {
                    return (int) $s['type_siege'] === 3;
                }));
                $orderedTiers = array_values(array_filter($orderedSeats, function ($s) {
                    return (int) $s['type_siege'] === 4;
                }));

                foreach ($etudiantsPMR as $index => $etu) {
                    $assignFixedSeat($etu, $orderedPMR[$index]);
                }

                foreach ($etudiantsTiersTemps as $index => $etu) {
                    $assignFixedSeat($etu, $orderedTiers[$index]);
                }

                $usedSeatIds = [];
                foreach ($orderedPMR as $idx => $siege) {
                    if ($idx < count($etudiantsPMR)) {
                        $usedSeatIds[(int) $siege['id_siege']] = true;
                    }
                }
                foreach ($orderedTiers as $idx => $siege) {
                    if ($idx < count($etudiantsTiersTemps)) {
                        $usedSeatIds[(int) $siege['id_siege']] = true;
                    }
                }

                $restantEtudiants = $etudiantsStandards;
                $orderedRemainingSeats = [];
                foreach ($orderedSeats as $siege) {
                    if (!isset($usedSeatIds[(int) $siege['id_siege']])) {
                        $orderedRemainingSeats[] = $siege;
                    }
                }

                foreach ($restantEtudiants as $index => $etu) {
                    if (!isset($orderedRemainingSeats[$index])) {
                        break;
                    }

                    $siege = $orderedRemainingSeats[$index];
                    $assignFixedSeat($etu, $siege);

                    $label = $buildLabel($etu);
                    if ((int) $siege['type_siege'] === 4) {
                        $warnings[] = "L'étudiant $label a été placé sur une place Tiers Temps.";
                    } elseif ((int) $siege['type_siege'] === 3) {
                        $warnings[] = "L'étudiant $label a été placé sur une place PMR.";
                    }
                }
            } else {
                $availableSeats = array_values($tousLesSieges);
                $occupiedByRow = [];

                $countNeighbors = function ($coordX, $coordY, $occupiedByRow) {
                    $rowKey = (int) $coordY;
                    $x = (int) $coordX;
                    $neighbors = 0;

                    if (isset($occupiedByRow[$rowKey])) {
                        if (isset($occupiedByRow[$rowKey][$x - 1]))
                            $neighbors++;
                        if (isset($occupiedByRow[$rowKey][$x + 1]))
                            $neighbors++;
                    }

                    return $neighbors;
                };

                $reserveSeatForStudent = function ($etu, $candidateSeats) use (&$availableSeats, &$occupiedByRow, $assignFixedSeat) {
                    if (empty($candidateSeats)) {
                        return;
                    }

                    $selectedId = (int) $candidateSeats[0]['id_siege'];
                    $selectedSeat = null;
                    $selectedIndex = null;

                    foreach ($availableSeats as $index => $seat) {
                        if ((int) $seat['id_siege'] === $selectedId) {
                            $selectedSeat = $seat;
                            $selectedIndex = $index;
                            break;
                        }
                    }

                    if ($selectedSeat === null) {
                        return;
                    }

                    array_splice($availableSeats, $selectedIndex, 1);

                    $coordX = (int) $selectedSeat['coord_x'];
                    $coordY = (int) $selectedSeat['coord_y'];
                    if (!isset($occupiedByRow[$coordY])) {
                        $occupiedByRow[$coordY] = [];
                    }
                    $occupiedByRow[$coordY][$coordX] = true;

                    $assignFixedSeat($etu, $selectedSeat);
                };

                $sortFrontRows = function ($a, $b) {
                    if ((int) $a['coord_y'] === (int) $b['coord_y']) {
                        return (int) $a['coord_x'] <=> (int) $b['coord_x'];
                    }
                    return (int) $a['coord_y'] <=> (int) $b['coord_y'];
                };

                $orderedPMRSeats = $siegesPMR;
                $orderedTiersSeats = $siegesTiersTemps;
                usort($orderedPMRSeats, $sortFrontRows);
                usort($orderedTiersSeats, $sortFrontRows);

                foreach ($etudiantsPMR as $index => $etu) {
                    $reserveSeatForStudent($etu, [
                        $orderedPMRSeats[$index]
                    ]);
                }

                foreach ($etudiantsTiersTemps as $index => $etu) {
                    $reserveSeatForStudent($etu, [
                        $orderedTiersSeats[$index]
                    ]);
                }

                foreach ($etudiantsStandards as $etu) {
                    if (empty($availableSeats)) {
                        break;
                    }

                    $bestIndex = 0;
                    $bestScore = PHP_INT_MAX;

                    foreach ($availableSeats as $index => $candidate) {
                        $cx = (int) $candidate['coord_x'];
                        $cy = (int) $candidate['coord_y'];
                        $neighbors = $countNeighbors($cx, $cy, $occupiedByRow);

                        $adjacencyPenalty = $neighbors * 1000;
                        $frontRowWeight = $cy * 100;

                        $score = $adjacencyPenalty + $frontRowWeight;

                        if ($score < $bestScore) {
                            $bestScore = $score;
                            $bestIndex = $index;
                        }
                    }

                    $selectedSeats = array_values($availableSeats);
                    $siege = $selectedSeats[$bestIndex];
                    array_splice($availableSeats, $bestIndex, 1);

                    $coordX = (int) $siege['coord_x'];
                    $coordY = (int) $siege['coord_y'];
                    if (!isset($occupiedByRow[$coordY])) {
                        $occupiedByRow[$coordY] = [];
                    }
                    $occupiedByRow[$coordY][$coordX] = true;

                    $x = $coordX + 1;
                    $y = $coordY + 1;

                    $label = $buildLabel($etu);
                    if ($siege['type_siege'] == 4) {
                        $warnings[] = "L'étudiant $label a été placé sur une place Tiers Temps.";
                    } elseif ($siege['type_siege'] == 3) {
                        $warnings[] = "L'étudiant $label a été placé sur une place PMR.";
                    }

                    $grid[$y][$x]['etudiant'] = $label;
                    $grid[$y][$x]['id_etudiant'] = $etu['id_etudiant'];
                    $grid[$y][$x]['id_siege'] = $siege['id_siege'];
                    $grid[$y][$x]['est_pmr'] = ((int) $etu['mob_reduite'] === 1);
                    $grid[$y][$x]['est_tiers_temps'] = ((int) $etu['tiers_temps'] === 1);
                }
            }

            $maxX = $maxXTemp + 1;
            $maxY = $maxYTemp + 1;
            $_SESSION[$session_key] = ['grid' => $grid, 'warnings' => $warnings, 'maxX' => $maxX, 'maxY' => $maxY];
        }

        echo $this->twig->render('pages/resultat_placement.html.twig', [
            'title' => 'Plan de salle',
            'devoir' => $devoir,
            'salle' => $salle,
            'grid' => $grid,
            'maxX' => $maxX,
            'maxY' => $maxY,
            'warnings' => $warnings,
            'user' => $user
        ]);
    }
    public function nouveauDevoir($user)
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom_devoir = trim($_POST['nom_devoir'] ?? '');
            $date_devoir = $_POST['date_devoir'] ?? '';
            $heure_devoir = $_POST['heure_devoir'] ?? '';
            $duree_devoir = $_POST['duree_devoir'] ?? '';

            if (!empty($nom_devoir) && !empty($date_devoir)) {
                $stmt = $this->pdo->prepare("INSERT INTO devoir (nom_devoir, date_devoir, heure_devoir, duree_devoir, id_ens) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([
                    $nom_devoir,
                    $date_devoir,
                    $heure_devoir,
                    $duree_devoir,
                    $_SESSION['prof_id']
                ]);

                header('Location: index.php?page=nouveau_placement&success=' . urlencode('Examen créé avec succès ! Sélectionnez-le ci-dessous.'));
                exit;
            }
        }

        echo $this->twig->render('pages/nouveau_devoir.html.twig', [
            'title' => 'Créer un examen',
            'user' => $user
        ]);
    }

    public function mesPlacements($user)
    {
        $profId = $_SESSION['prof_id'] ?? 0;
        $error = $_GET['error'] ?? null;

        $stmt = $this->pdo->prepare("\n            SELECT\n                d.id_devoir,\n                d.nom_devoir,\n                DATE_FORMAT(d.date_devoir, '%d/%m/%Y') as date_fr,\n                d.date_devoir,\n                d.heure_devoir,\n                d.id_salle,\n                s.nom_salle,\n                COUNT(p.id_devoir) as nb_placements\n            FROM devoir d\n            LEFT JOIN salle s ON s.id_salle = d.id_salle\n            LEFT JOIN placement p ON p.id_devoir = d.id_devoir\n            WHERE d.id_ens = :prof_id\n            GROUP BY d.id_devoir, d.nom_devoir, d.date_devoir, d.heure_devoir, d.id_salle, s.nom_salle\n            ORDER BY d.date_devoir DESC, d.heure_devoir DESC, d.id_devoir DESC\n        ");
        $stmt->execute(['prof_id' => $profId]);
        $placements = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo $this->twig->render('pages/mes_placements.html.twig', [
            'title' => 'Mes placements',
            'user' => $user,
            'placements' => $placements,
            'error' => $error,
            'current_page' => 'mes_placements'
        ]);
    }

    public function supprimerPlacement($user)
    {
        $profId = $_SESSION['prof_id'] ?? 0;
        $idDevoir = (int) ($_GET['id'] ?? 0);

        if ($idDevoir <= 0) {
            header('Location: index.php?page=mes_placements&error=' . urlencode('Placement introuvable.'));
            exit;
        }

        $stmtOwn = $this->pdo->prepare("SELECT id_devoir FROM devoir WHERE id_devoir = :id_devoir AND id_ens = :id_ens LIMIT 1");
        $stmtOwn->execute([
            'id_devoir' => $idDevoir,
            'id_ens' => $profId
        ]);

        if (!$stmtOwn->fetch(PDO::FETCH_ASSOC)) {
            header('Location: index.php?page=mes_placements&error=' . urlencode('Suppression refusée : ce placement ne vous appartient pas.'));
            exit;
        }

        try {
            $this->pdo->beginTransaction();

            $stmtDelPlacements = $this->pdo->prepare("DELETE FROM placement WHERE id_devoir = :id_devoir");
            $stmtDelPlacements->execute(['id_devoir' => $idDevoir]);

            $stmtDelDevoir = $this->pdo->prepare("DELETE FROM devoir WHERE id_devoir = :id_devoir AND id_ens = :id_ens");
            $stmtDelDevoir->execute([
                'id_devoir' => $idDevoir,
                'id_ens' => $profId
            ]);

            $this->pdo->commit();
            header('Location: index.php?page=mes_placements&success=' . urlencode('Placement supprimé avec succès.'));
            exit;
        } catch (\PDOException $e) {
            $this->pdo->rollBack();
            header('Location: index.php?page=mes_placements&error=' . urlencode('Erreur lors de la suppression du placement.'));
            exit;
        }
    }

    private function initialiserGrilleVide($id_salle)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM siege WHERE id_salle = ? ORDER BY coord_y, coord_x");
        $stmt->execute([$id_salle]);
        $sieges = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $maxX = 0;
        $maxY = 0;
        foreach ($sieges as $s) {
            if ($s['coord_x'] > $maxX)
                $maxX = $s['coord_x'];
            if ($s['coord_y'] > $maxY)
                $maxY = $s['coord_y'];
        }

        $grid = [];
        for ($y = 1; $y <= $maxY + 1; $y++) {
            for ($x = 1; $x <= $maxX + 1; $x++) {
                $grid[$y][$x] = ['type' => 'none', 'etudiant' => null];
            }
        }

        foreach ($sieges as $siege) {
            $x = $siege['coord_x'] + 1;
            $y = $siege['coord_y'] + 1;
            $typeStr = ($siege['type_siege'] == 0) ? 'couloir' :
                (($siege['type_siege'] == 1) ? 'normal' :
                    (($siege['type_siege'] == 2) ? 'prof' :
                        (($siege['type_siege'] == 3) ? 'pmr' : 'tiers')));

            $grid[$y][$x] = [
                'type' => $typeStr,
                'siege_type' => $siege['type_siege'],
                'id_siege' => $siege['id_siege'],
                'etudiant' => null
            ];
        }
        return ['grid' => $grid, 'maxX' => $maxX + 1, 'maxY' => $maxY + 1];
    }
}
?>