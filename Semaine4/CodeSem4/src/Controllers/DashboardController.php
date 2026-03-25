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

        $stmt->execute(['prof_id' => $prof_id]);
        $activites = $stmt->fetchAll(PDO::FETCH_ASSOC);

        header('Content-Type: application/json');
        echo json_encode($activites);
        exit;
    }
}