<?php
    require_once __DIR__ . '/includes/commun.php';
    exiger_connexion();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (supprimer_compte($con, $_SESSION['utilisateur_id'])) {
            rediriger('connexion.php?info=supprime');
        }
        rediriger('supprimer_compte.php', 'Erreur lors de la suppression.', 'error');
    }
    debut_page('Supprimer le compte');
?>
<div class="auth-wrapper"><div class="auth-card">
    <h2>Supprimer le compte</h2>
    <form method="POST">
        <p>Votre compte et vos villes seront effacés.</p>
        <button type="submit" class="btn-danger">Confirmer la suppression</button>
    </form>
    <p class="auth-switch"><a class="btn-lien" href="index.php">Retour au jeu</a></p>
</div></div>
</body>
</html>
