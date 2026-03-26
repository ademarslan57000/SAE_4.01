<?php
namespace App\Controllers;

use PDO;
use Twig\Environment;

class DashboardController
{
    private $pdo;
    private $twig;
    private $baseUrl;

    public function __construct(PDO $pdo, Environment $twig, $baseUrl)
    {
        $this->pdo = $pdo;
        $this->twig = $twig;
        $this->baseUrl = $baseUrl;
    }

    // --- PAGE D'ACCUEIL DU TABLEAU DE BORD ---
    public function index($user)
    {
        $prof_id = $_SESSION['prof_id'] ?? 0;

        // 1. Récupération des 5 prochaines activités du professeur 
        $stmtAct = $this->pdo->prepare("
                        SELECT 
                                d.nom_devoir as titre, 
                                DATE_FORMAT(d.date_devoir, '%d/%m/%Y') as date_fr,
                                d.id_devoir,
                                d.date_devoir,
                                d.id_salle,
                                COUNT(p.id_devoir) as nb_placements
                        FROM devoir d
                        LEFT JOIN placement p ON p.id_devoir = d.id_devoir
                        WHERE d.date_devoir IS NOT NULL 
                            AND d.date_devoir != '0000-00-00'
                            AND d.id_ens = :prof_id
                        GROUP BY d.id_devoir, d.nom_devoir, d.date_devoir, d.id_salle
                        ORDER BY ABS(DATEDIFF(d.date_devoir, NOW())) ASC
                        LIMIT 5
                ");
        $stmtAct->execute(['prof_id' => $prof_id]);
        $activites = $stmtAct->fetchAll(PDO::FETCH_ASSOC);

        // 2. Calcul des statistiques globales pour les compteurs 
        $nb_enseignants = $this->pdo->query("SELECT COUNT(*) FROM enseignant")->fetchColumn();
        $nb_salles = $this->pdo->query("SELECT COUNT(*) FROM salle")->fetchColumn();
        $nb_promotions = $this->pdo->query("SELECT COUNT(*) FROM promotion")->fetchColumn();
        $nb_etudiants = $this->pdo->query("SELECT COUNT(*) FROM etudiant")->fetchColumn();

        // 3. Affichage via Twig 
        echo $this->twig->render('pages/dashboard.html.twig', [
            'title' => 'Tableau de bord',
            'stats' => [
                'enseignants' => $nb_enseignants,
                'salles' => $nb_salles,
                'promotions' => $nb_promotions,
                'etudiants' => $nb_etudiants
            ],
            'user' => $user,
            'activites' => $activites,
            'base_url' => $this->baseUrl,
            'current_page' => 'dashboard',
        ]);
    }

    // --- API POUR RÉCUPÉRER LES ACTIVITÉS (JSON) ---
    public function apiActivites()
    {
        $prof_id = $_SESSION['prof_id'] ?? 0;

        $stmt = $this->pdo->prepare("
                        SELECT 
                                d.nom_devoir as titre, 
                                DATE_FORMAT(d.date_devoir, '%d/%m/%Y') as date_fr,
                                d.id_devoir,
                                d.date_devoir,
                                d.id_salle,
                                COUNT(p.id_devoir) as nb_placements
                        FROM devoir d
                        LEFT JOIN placement p ON p.id_devoir = d.id_devoir
                        WHERE d.date_devoir IS NOT NULL 
                            AND d.date_devoir != '0000-00-00'
                            AND d.id_ens = :prof_id
                        GROUP BY d.id_devoir, d.nom_devoir, d.date_devoir, d.id_salle
                        ORDER BY ABS(DATEDIFF(d.date_devoir, NOW())) ASC
                        LIMIT 5
                ");

        $stmt->execute(['prof_id' => $prof_id]);
        $activites = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode($activites);
        exit;
    }
}