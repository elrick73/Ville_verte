<?php
    require_once __DIR__ . '/includes/commun.php';

    exiger_connexion();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = creer_ville($con, $_SESSION['utilisateur_id'], $_POST['nom'] ?? '');
        if ($id !== false) {
            definir_cookie('ville_active_id', (string) $id);
            rediriger('index.php', 'Ville créée avec succès.');
        }
        rediriger('creer_ville.php', 'Nom invalide ou déjà utilisé.', 'error');
    }
    debut_page('Créer une ville');
?>

<div class="auth-wrapper"><div class="auth-card">
    <h2>Créer une ville</h2>
    <form method="POST">
        <div class="champ"><label>Nom de la ville</label><input type="text" name="nom" maxlength="30" required></div>
        <button type="submit">Créer</button>
    </form>
    <p class="auth-switch"><a class="btn-lien" href="index.php">Retour au jeu</a></p>
</div></div>
</body>
</html>
