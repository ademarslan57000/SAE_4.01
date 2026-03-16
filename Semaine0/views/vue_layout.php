<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <link rel="stylesheet" href="public/css/s_index.css">
    <link rel="stylesheet" href="public/css/s_menu.css">
    <link rel="stylesheet" href="public/css/s_generique.css">
    <title>InfoPlacement - Accueil</title>
</head>
<body>
    <?php if (isset($doitChangerMdp) && $doitChangerMdp): ?>
        <div id="fondOpaque" style="position:fixed; width:100%; height:100%; background:rgba(0,0,0,0.7); z-index:10;"></div>
        <div style="z-index: 20; position: absolute; width: 100%;">
            <div style="text-align: center; background-color: #888; border-radius: 8px; width: 550px; margin: 15% auto; padding: 20px; color: white;">
                <h3>Première connexion, veuillez changer votre mot de passe !</h3>
                <form action="index.php?action=update_password" method="post">
                    <input type="text" name="login" value="<?= htmlspecialchars($_SESSION['login']) ?>" readonly>
                    <input type="password" name="newpass" placeholder="Nouveau mot de passe" required>
                    <input type="submit" value="Valider">
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="topbar">
        <a href="index.php?p=home"><div class="btnbar_l"><img src="public/images/home.png" height="20"></div></a>
        
        <?php if($_SESSION['droit']): ?>
            <div id="btngest" class="btnbar_l">Gestion</div>
            <a href="index.php?p=gest_ens">Enseignant</a>
        <?php endif; ?>

        <a href="index.php?p=util_placement"><div class="btnbar_l">Placement</div></a>
        <a href="index.php?p=logout"><div class="btnbar_r">Déconnexion</div></a>
    </div>

    <div id="content">
        <?php 
            // Ici, le contrôleur aura défini quelle sous-vue charger
            // Si on est sur home, on affiche vue_home.php
            require_once('views/vue_home.php'); 
        ?>
    </div>

    <script src="public/javascript/jquery-1.7.1.js"></script>
    <script src="public/javascript/index.js"></script>
</body>
</html>