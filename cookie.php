<?php
    require_once __DIR__ . '/includes/commun.php';
    
    exiger_connexion();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        if ($action === 'supprimer_cookie') {
            supprimer_cookie('mode_affichage');
            rediriger('cookie.php', 'Cookie mode_affichage supprimé.');
        }
        $mode = ($_POST['mode_affichage'] ?? '') === 'compact' ? 'compact' : 'complet';
        definir_cookie('mode_affichage', $mode);
        rediriger('cookie.php', 'Cookie mode_affichage enregistré (' . $mode . ').');
    }
    debut_page('Affichage (cookie)');
?>

<div class="auth-wrapper"><div class="auth-card">
    <h2>Affichage (cookie)</h2>
    <p>Valeur actuelle : <?= e(lire_cookie('mode_affichage', 'non défini')) ?></p>
    <form method="POST">
        <select name="mode_affichage">
            <option value="complet">complet</option>
            <option value="compact">compact</option>
        </select>
        <button type="submit" name="action" value="ajouter_cookie">Ajouter</button>
        <button type="submit" name="action" value="modifier_cookie">Modifier</button>
        <button type="submit" name="action" value="supprimer_cookie">Supprimer</button>
    </form>
    <p class="auth-switch"><a class="btn-lien" href="index.php">Retour au jeu</a></p>
</div></div>
</body>
</html>
