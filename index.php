<?php
    // CHANGEMENT : index.php ne contient plus que le jeu
    require_once __DIR__ . '/includes/commun.php';
    exiger_connexion();
    $uid = $_SESSION['utilisateur_id'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $ville = charger_ville($con, $_POST['ville_id'] ?? 0, $uid, est_admin());
        if ($ville === null) {
            rediriger('index.php', 'Ville introuvable ou accès refusé.', 'error');
        }
        $x = (int) ($_POST['x'] ?? -1);
        $y = (int) ($_POST['y'] ?? -1);

        if ($action === 'next_day') {
            $bilan = jour_suivant($con, $ville['id']);
            if ($bilan !== false) {
                rediriger('index.php', 'Jour ' . $bilan['jour'] . ' : solde ' . sprintf('%+d', $bilan['solde']) . '€, habitants ' . $bilan['population'] . ' / ' . $bilan['capacite']);
            }
            rediriger('index.php', "Impossible d'avancer au jour suivant.", 'error');
        } elseif ($action === 'construire') {
            $erreur = placer_batiment($con, $ville, $_POST['code'] ?? '', $x, $y);
            if ($erreur !== '') {
                rediriger('index.php', $erreur, 'error');
            }
        } elseif ($action === 'demolir') {
            demolir_batiment($con, $ville['id'], $x, $y);
        }
        rediriger('index.php');
    }

    // Ville active : celle du cookie, sinon la plus récente
    $ville_active = charger_ville($con, lire_cookie('ville_active_id', 0), $uid, est_admin());
    if ($ville_active === null) {
        $villes = lister_villes_utilisateur($con, $uid);
        if (empty($villes)) {
            rediriger('creer_ville.php');
        }
        $ville_active = $villes[0];
        definir_cookie('ville_active_id', (string) $ville_active['id']);
    }
    $batiments = lister_batiments($con, $ville_active['id']);

    $categories_par_code = array_column(lister_types_batiments($con), 'noms_categories', 'code');

    debut_page('Jeu');
?>
    <div class="topbar">
        <strong>Ville verte - <?= e($_SESSION['pseudo']) ?></strong>
        <div class="topbar-actions">
            <a class="lien-admin" href="creer_ville.php">Créer une ville</a>
            <a class="lien-admin" href="choisir_ville.php">Changer de ville</a>
            <a class="lien-admin" href="supprimer_ville.php">Supprimer une ville</a>
            <a class="lien-admin" href="cookie.php">Affichage</a>
            <a class="lien-admin" href="supprimer_compte.php">Supprimer le compte</a>
            <?php if (est_admin()): ?><a class="lien-admin" href="admin.php">Administration</a><?php endif; ?>
            <form method="POST" action="deconnexion.php"><button type="submit">Se déconnecter</button></form>
        </div>
    </div>

    <header class="stats-groupe <?= lire_cookie('mode_affichage') === 'compact' ? 'affichage-compact' : '' ?>">
        <?php
        $stats = ['Ville' => 'nom', 'Jour' => 'jour', 'Budget' => 'budget', 'Energie' => 'energie', 'Eau' => 'eau',
                  'Ecologie' => 'ecologie', 'Satisfaction' => 'satisfaction', 'Population' => 'population',
                  'Temperature (°C)' => 'temperature', 'Meteo' => 'meteo_label'];
        foreach ($stats as $titre => $colonne): ?>
            <p><?= $titre ?> : <span><?= e($ville_active[$colonne]) ?></span></p>
        <?php endforeach; ?>
    </header>

    <nav class="actions-bar">
        <div id="construction">
            <button type="button" id="Construire">Construire</button>
            <div id="menu-choix">
                <button type="button" id="park">Park: 60€ <small><?= e($categories_par_code['P'] ?? '') ?></small></button>
                <button type="button" id="maison">Maison: 100€ <small><?= e($categories_par_code['M'] ?? '') ?></small></button>
                <button type="button" id="eolienne">Eolienne: 200€ <small><?= e($categories_par_code['Eo'] ?? '') ?></small></button>
                <button type="button" id="commerce">Commerce: 250€ <small><?= e($categories_par_code['C'] ?? '') ?></small></button>
                <button type="button" id="eau">Eau: 180€ <small><?= e($categories_par_code['Ea'] ?? '') ?></small></button>
            </div>
        </div>
        <button type="button" id="demolir">Demolir</button>
        <form method="POST">
            <input type="hidden" name="action" value="next_day">
            <input type="hidden" name="ville_id" value="<?= (int) $ville_active['id'] ?>">
            <button type="submit" id="jourSuivant">Jour suivant</button>
        </form>
        <p>⚡ Maisons alimentées : <span id="val-elec">0</span> / <span id="val-maisons-total">0</span>
           | 💧 en eau : <span id="val-eau">0</span> | 🏬 Commerces : <span id="val-commerces">0</span></p>
    </nav>

    <!-- AJOUT : formulaire caché, rempli par script.js -->
    <form method="POST" id="form-batiment">
        <input type="hidden" name="action">
        <input type="hidden" name="ville_id" value="<?= (int) $ville_active['id'] ?>">
        <input type="hidden" name="x">
        <input type="hidden" name="y">
        <input type="hidden" name="code">
    </form>

    <div id="grid_container" data-taille="<?= (int) $ville_active['taille_grille'] ?>" data-batiments="<?= e(json_encode($batiments)) ?>"></div>
    <script src="script.js"></script>
</body>
</html>