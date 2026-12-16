<?php
    require_once __DIR__ . '/includes/commun.php';
    exiger_connexion();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $ville = charger_ville($con, $_POST['ville_id'] ?? 0, $_SESSION['utilisateur_id'], est_admin());
        if ($ville !== null) {
            definir_cookie('ville_active_id', (string) $ville['id']);
            rediriger('index.php', 'Ville sélectionnée.');
        }
        rediriger('choisir_ville.php', 'Ville introuvable ou accès refusé.', 'error');
    }
    $villes = lister_villes_utilisateur($con, $_SESSION['utilisateur_id']);
    debut_page('Changer de ville');
?>
<div class="auth-wrapper"><div class="auth-card">
    <h2>Changer de ville</h2>
    <form method="POST">
        <select name="ville_id" required>
            <?php foreach ($villes as $v): ?>
                <option value="<?= (int) $v['id'] ?>"><?= e($v['nom']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Choisir</button>
    </form>
    <p class="auth-switch"><a class="btn-lien" href="index.php">Retour au jeu</a></p>
</div></div>
</body>
</html>
