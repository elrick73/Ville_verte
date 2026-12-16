<?php
    require_once __DIR__ . '/includes/commun.php';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (inscrire_utilisateur($con, $_POST['pseudo'] ?? '', $_POST['email'] ?? '', $_POST['mot_de_passe'] ?? '')) {
            rediriger('connexion.php', 'Inscription réussie ! Vous pouvez vous connecter.');
        }
        rediriger('inscription.php', "Échec de l'inscription. Vérifiez les champs ou si le compte existe déjà.", 'error');
    }
    envoyer_mail($_POST['email'], 'Bienvenue', 'Bonjour ' . $_POST['pseudo'] . ', ton compte est créé.');
    debut_page('Inscription');
?>
<div class="auth-wrapper"><div class="auth-card">
    <h2>Inscription</h2>
    <form method="POST">
        <div class="champ"><label>Pseudo (3 à 30 caractères)</label><input type="text" name="pseudo" required></div>
        <div class="champ"><label>Email</label><input type="email" name="email" required></div>
        <div class="champ"><label>Mot de passe (8 minimum)</label><input type="password" name="mot_de_passe" required></div>
        <button type="submit">Créer le compte</button>
    </form>
    <p class="auth-switch">Déjà un compte ? <a class="btn-lien" href="connexion.php">Connexion</a></p>
</div></div>
</body>
</html>
