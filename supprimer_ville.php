<?php
    require_once __DIR__ . '/includes/commun.php';
    exiger_connexion();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (supprimer_ville($con, (int) ($_POST['ville_id'] ?? 0), $_SESSION['utilisateur_id'])) {
            rediriger('index.php', 'Ville supprimée.');
        }
        rediriger('supprimer_ville.php', 'Suppression impossible.', 'error');
    }
    $villes = lister_villes_utilisateur($con, $_SESSION['utilisateur_id']);
    debut_page('Supprimer une ville');
?>
<div class="auth-wrapper"><div class="auth-card">
    <h2>Supprimer une ville</h2>
    <form method="POST">
        <select name="ville_id" required>
            <?php foreach ($villes as $v): ?>
                <option value="<?= (int) $v['id'] ?>"><?= e($v['nom']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-danger">Supprimer définitivement</button>
    </form>
    <p class="auth-switch"><a class="btn-lien" href="index.php">Retour au jeu</a></p>
</div></div>
</body>
</html>
