<html>
<head>
    <title>Authentification</title>
    <link rel="stylesheet" href="public/css/s_login.css">
</head>
<body>
    <br><br><br>
    <h1>Service d'authentification</h1>
    
    <?php if (isset($erreur)): ?>
        <p style="color:red;"><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <div id="bloc1">
        <br><br>
        <form action="index.php?action=connexion" method="post">
            <input id="champ" type="text" name="login" placeholder="Login" 
                   value="<?= htmlspecialchars($login_saisi ?? '') ?>">
            
            <input id="champ" type="password" name="pass" placeholder="Mot de passe">
            
            <input id="bouton" type="submit" name="connexion" value="Connexion">
        </form>
    </div>
</body>
</html>