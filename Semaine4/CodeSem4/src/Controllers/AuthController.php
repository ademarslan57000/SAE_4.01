<?php
namespace App\Controllers;

use PDO;
use Twig\Environment;

class AuthController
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

    public function login()
    {
        $error = null;
        $success = isset($_GET['success']) ? 'Votre compte a été créé avec succès. Connectez-vous maintenant.' : null;
        $login = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $login = trim($_POST['login'] ?? '');
            $password = trim($_POST['password'] ?? '');

            if (!$login || !$password) {
                $error = 'Veuillez renseigner votre identifiant et mot de passe.';
            } else {
                try {
                    $stmt = $this->pdo->prepare('SELECT id_ens AS id, nom_ens AS nom, prenom_ens AS prenom, login, pass, admin FROM enseignant WHERE login = :login LIMIT 1');
                    $stmt->execute(['login' => $login]);
                    $user_db = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($user_db && (password_verify($password, $user_db['pass']) || md5($password) === $user_db['pass'])) {
                        $_SESSION['prof_id'] = $user_db['id'];
                        $_SESSION['prof_login'] = $user_db['login'];
                        $_SESSION['prof_nom'] = $user_db['nom'];
                        $_SESSION['prof_prenom'] = $user_db['prenom'];
                        $_SESSION['prof_rel'] = $user_db;

                        if (isset($_POST['remember_me'])) {
                            setcookie('remember_me', $user_db['id'], time() + (30 * 24 * 3600), "/");
                        }

                        header('Location: index.php?page=dashboard');
                        exit;
                    }
                    $error = 'Identifiants incorrects.';
                } catch (\PDOException $e) {
                    $error = 'Erreur de connexion : ' . $e->getMessage();
                }
            }
        }

        echo $this->twig->render('pages/login.html.twig', [
            'title' => 'Connexion',
            'error' => $error,
            'login' => $login,
            'success' => $success,
            'base_url' => $this->baseUrl,
        ]);
    }

    public function register()
    {
        $errors = [];
        $success = null;
        $nom = '';
        $prenom = '';
        $login = '';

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
                        $stmt = $this->pdo->prepare('SELECT count(*) FROM enseignant WHERE login = :login');
                        $stmt->execute(['login' => $login]);

                        if ($stmt->fetchColumn() > 0) {
                            $errors['login'] = 'Cet identifiant est déjà utilisé.';
                        } else {
                            $nextIdStmt = $this->pdo->query('SELECT COALESCE(MAX(id_ens), 0) + 1 AS next_id FROM enseignant');
                            $nextId = (int) $nextIdStmt->fetchColumn();
                            $hash = password_hash($password, PASSWORD_DEFAULT);

                            $stmt = $this->pdo->prepare('INSERT INTO enseignant (id_ens, nom_ens, prenom_ens, login, pass, admin) VALUES (:id_ens, :nom, :prenom, :login, :password, 0)');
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
                    } catch (\PDOException $e) {
                        $errors['general'] = 'Erreur de création de compte : ' . $e->getMessage();
                    }
                }
            }
        }

        echo $this->twig->render('pages/register.html.twig', [
            'title' => 'Création de compte',
            'errors' => $errors,
            'nom' => $nom,
            'prenom' => $prenom,
            'login' => $login,
            'base_url' => $this->baseUrl,
        ]);
    }

    public function profile($user)
    {
        if (!$user) {
            header('Location: ' . $this->baseUrl . '?page=login');
            exit;
        }

        echo $this->twig->render('pages/profile.html.twig', [
            'title' => 'Profil',
            'user' => $user,
            'base_url' => $this->baseUrl,
        ]);
    }

    public function editProfile($user)
    {
        if (!$user) {
            header('Location: ' . $this->baseUrl . '?page=login');
            exit;
        }

        $error = null;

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
                    $stmtCheck = $this->pdo->prepare('SELECT COUNT(*) FROM enseignant WHERE login = :login AND id_ens != :id');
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
                        $stmtUpdate = $this->pdo->prepare($sql);
                        $stmtUpdate->execute($params);

                        $_SESSION['prof_nom'] = $nom;
                        $_SESSION['prof_prenom'] = $prenom;
                        $_SESSION['prof_login'] = $login;

                        header('Location: index.php?page=profile&success=Profil mis à jour avec succès !');
                        exit;
                    }
                } catch (\PDOException $e) {
                    $error = 'Erreur lors de la mise à jour : ' . $e->getMessage();
                }
            }
        }

        echo $this->twig->render('pages/edit_profile.html.twig', [
            'title' => 'Modifier mon profil',
            'user' => $user,
            'error' => $error,
            'base_url' => $this->baseUrl
        ]);
    }

    public function logout()
    {
        session_unset();
        session_destroy();
        setcookie('remember_me', '', time() - 3600, '/');
        header('Location: ' . $this->baseUrl . '?page=login');
        exit;
    }
}

?>