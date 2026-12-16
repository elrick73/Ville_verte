<?php
    require_once __DIR__ . '/includes/commun.php';
    if (est_connecte()) rediriger('index.php');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (connecter_utilisateur($con, $_POST['identifiant'] ?? '', $_POST['mot_de_passe'] ?? '')) {
            rediriger('index.php', 'Connexion réussie !');
        }
        rediriger('connexion.php', 'Échec de connexion. Vérifiez votre identifiant ou mot de passe.', 'error');
    }
    $infos = ['deconnexion' => 'Déconnexion réussie.', 'supprime' => 'Compte supprimé.'];
    $info = $_GET['info'] ?? '';
    if (isset($infos[$info])) $_SESSION['flash'] = ['success', $infos[$info]];
    debut_page('Connexion');
?>
<div class="auth-wrapper"><div class="auth-card">
    <h2>Connexion</h2>
    <form method="POST">
        <div class="champ"><label>Pseudo ou email</label><input type="text" name="identifiant" required></div>
        <div class="champ"><label>Mot de passe</label><input type="password" name="mot_de_passe" required></div>
        <button type="submit">Se connecter</button>
    </form>
    <p class="auth-switch">Pas de compte ? <a class="btn-lien" href="inscription.php">Inscription</a></p>
</div></div>
</body>
</html>
