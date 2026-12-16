<?php
    require_once __DIR__ . '/config/db.php';
    require_once __DIR__ . '/includes/auth.php';
    require_once __DIR__ . '/includes/jeu.php';
    demarrer_session();
    $con = db_connect();

    if (!est_connecte() || !est_admin()) {
        header('Location: index.php');
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'ajouter_categorie') {
            $nom_cat = trim($_POST['nom_categorie'] ?? '');
            $desc_cat = trim($_POST['description_categorie'] ?? '');
            if ($nom_cat !== '') {
                $stmt = mysqli_prepare($con, 'INSERT INTO categories (nom, description) VALUES (?, ?)');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'ss', $nom_cat, $desc_cat);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
        } elseif ($action === 'modifier_categorie') {
            $id_cat = (int) ($_POST['id'] ?? 0);
            $nom_cat = trim($_POST['nom_categorie'] ?? '');
            $desc_cat = trim($_POST['description_categorie'] ?? '');
            if ($id_cat > 0 && $nom_cat !== '') {
                $stmt = mysqli_prepare($con, 'UPDATE categories SET nom = ?, description = ? WHERE id = ?');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'ssi', $nom_cat, $desc_cat, $id_cat);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
        } elseif ($action === 'supprimer_categorie') {
            $id_cat = (int) ($_POST['id'] ?? 0);
            if ($id_cat > 0) {
                $stmt = mysqli_prepare($con, 'DELETE FROM categories WHERE id = ?');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'i', $id_cat);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
        } elseif ($action === 'modifier_ville') {
            $id_ville = (int) ($_POST['id'] ?? 0);
            $nom_ville = trim($_POST['nom'] ?? '');
            $budget_ville = (int) ($_POST['budget'] ?? 0);
            if ($id_ville > 0 && $nom_ville !== '') {
                $stmt = mysqli_prepare($con, 'UPDATE villes SET nom = ?, budget = ? WHERE id = ?');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'sii', $nom_ville, $budget_ville, $id_ville);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
        } elseif ($action === 'supprimer_ville') {
            $id_ville = (int) ($_POST['id'] ?? 0);
            if ($id_ville > 0) {
                $stmt = mysqli_prepare($con, 'DELETE FROM villes WHERE id = ?');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'i', $id_ville);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
        } elseif ($action === 'ajouter_ville') {
            $id_utilisateur = (int) ($_POST['utilisateur_id'] ?? 0);
            if ($id_utilisateur <= 0 || creer_ville($con, $id_utilisateur, $_POST['nom'] ?? '') === false) {
                $_SESSION['erreur_admin'] = 'Ville non créée (nom invalide ou déjà utilisé).';
            }
        } elseif ($action === 'ajouter_utilisateur') {
            $email = trim($_POST['email'] ?? '');
            if (!inscrire_utilisateur($con, $_POST['pseudo'] ?? '', $email, $_POST['mot_de_passe'] ?? '')) {
                $_SESSION['erreur_admin'] = 'Utilisateur non créé (champs invalides ou déjà utilisés).';
            } elseif (($_POST['role'] ?? '') === 'admin') {
                $stmt = mysqli_prepare($con, "UPDATE utilisateurs SET role = 'admin' WHERE email = ?");
                mysqli_stmt_bind_param($stmt, 's', $email);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        } elseif ($action === 'modifier_utilisateur') {
            $id_utilisateur = (int) ($_POST['id'] ?? 0);
            $pseudo = trim($_POST['pseudo'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $nouveau_mot_de_passe = $_POST['mot_de_passe'] ?? '';
            $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'joueur';
            if ($id_utilisateur === (int) $_SESSION['utilisateur_id']) {
                $role = 'admin';
            }

            $stmt = mysqli_prepare($con, 'SELECT id FROM utilisateurs WHERE (pseudo = ? OR email = ?) AND id <> ?');
            mysqli_stmt_bind_param($stmt, 'ssi', $pseudo, $email, $id_utilisateur);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            $deja_pris = mysqli_stmt_num_rows($stmt) > 0;
            mysqli_stmt_close($stmt);

            $mot_de_passe_trop_court = $nouveau_mot_de_passe !== '' && mb_strlen($nouveau_mot_de_passe) < 8;
            if ($deja_pris || $mot_de_passe_trop_court || mb_strlen($pseudo) < 3 || mb_strlen($pseudo) > 30 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['erreur_admin'] = 'Modification refusée (champs invalides ou déjà utilisés).';
            } else {
                $stmt = mysqli_prepare($con, 'UPDATE utilisateurs SET pseudo = ?, email = ?, role = ? WHERE id = ?');
                mysqli_stmt_bind_param($stmt, 'sssi', $pseudo, $email, $role, $id_utilisateur);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                if ($nouveau_mot_de_passe !== '') {
                    $mot_de_passe_hache = password_hash($nouveau_mot_de_passe, PASSWORD_DEFAULT);
                    $stmt = mysqli_prepare($con, 'UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?');
                    mysqli_stmt_bind_param($stmt, 'si', $mot_de_passe_hache, $id_utilisateur);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
        } elseif ($action === 'supprimer_utilisateur') {
            $id_utilisateur = (int) ($_POST['id'] ?? 0);
            if ($id_utilisateur === (int) $_SESSION['utilisateur_id']) {
                $_SESSION['erreur_admin'] = 'Vous ne pouvez pas supprimer votre propre compte ici.';
            } else {
                supprimer_compte($con, $id_utilisateur);
            }
        } elseif ($action === 'modifier_categories_batiment') {
            $id_type_batiment = (int) ($_POST['id'] ?? 0);
            $stmt = mysqli_prepare($con, 'DELETE FROM types_batiments_categorie WHERE type_batiment_id = ?');
            mysqli_stmt_bind_param($stmt, 'i', $id_type_batiment);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            foreach ($_POST['categories'] ?? [] as $id_categorie) {
                $id_categorie = (int) $id_categorie;
                $stmt = mysqli_prepare($con, 'INSERT IGNORE INTO types_batiments_categorie (type_batiment_id, categorie_id) VALUES (?, ?)');
                mysqli_stmt_bind_param($stmt, 'ii', $id_type_batiment, $id_categorie);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }

        header('Location: admin.php');
        exit();
    }

    $utilisateurs = [];
    $uti = mysqli_prepare($con, 'SELECT id, pseudo, email, role, date_creation FROM utilisateurs ORDER BY id DESC');
    if ($uti) {
        mysqli_stmt_execute($uti);
        $all_uti = mysqli_stmt_get_result($uti);
        $utilisateurs = mysqli_fetch_all($all_uti, MYSQLI_ASSOC);
        mysqli_free_result($all_uti);
        mysqli_stmt_close($uti);
    }

    $villes = [];
    $ville = mysqli_prepare($con, 'SELECT id, utilisateur_id, nom, jour, budget, population FROM villes ORDER BY id DESC');
    if ($ville) {
        mysqli_stmt_execute($ville);
        $all_villes = mysqli_stmt_get_result($ville);
        $villes = mysqli_fetch_all($all_villes, MYSQLI_ASSOC);
        mysqli_free_result($all_villes);
        mysqli_stmt_close($ville);
    }

    $categories = [];
    $cat = mysqli_prepare($con, 'SELECT id, nom, description FROM categories ORDER BY id DESC');
    if ($cat) {
        mysqli_stmt_execute($cat);
        $all_cat = mysqli_stmt_get_result($cat);
        $categories = mysqli_fetch_all($all_cat, MYSQLI_ASSOC);
        mysqli_free_result($all_cat);
        mysqli_stmt_close($cat);
    }

    $connexion_logs = [];
    $con_log = mysqli_prepare($con, 'SELECT id, utilisateur_id, identifiant_saisi, statut, adresse_ip, date_connexion FROM connexions_log ORDER BY id DESC LIMIT 200');
    if ($con_log) {
        mysqli_stmt_execute($con_log);
        $all_conlog = mysqli_stmt_get_result($con_log);
        $connexion_logs = mysqli_fetch_all($all_conlog, MYSQLI_ASSOC);
        mysqli_free_result($all_conlog);
        mysqli_stmt_close($con_log);
    }

    $types_batiments = lister_types_batiments($con);
    $erreur_admin = $_SESSION['erreur_admin'] ?? '';
    unset($_SESSION['erreur_admin']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - Ville verte</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <p><a href="index.php">Retour au jeu</a></p>

    <?php if ($erreur_admin !== ''): ?>
        <div class="alert alert-error"><?= htmlspecialchars((string) $erreur_admin, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <h2>Utilisateurs</h2>
    <form method="POST" action="">
        <input type="hidden" name="action" value="ajouter_utilisateur">
        <input type="text" name="pseudo" placeholder="Pseudo" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="mot_de_passe" placeholder="Mot de passe" required>
        <select name="role">
            <option value="joueur">joueur</option>
            <option value="admin">admin</option>
        </select>
        <button type="submit">Ajouter</button>
    </form>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Pseudo</th>
                <th>Email</th>
                <th>Rôle</th>
                <th>Inscription</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($utilisateurs as $u): ?>
                <tr>
                    <td><?= (int) ($u['id'] ?? 0) ?></td>
                    <td><?= htmlspecialchars((string) ($u['pseudo'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($u['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($u['role'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($u['date_creation'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="modifier_utilisateur">
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <input type="text" name="pseudo" value="<?= htmlspecialchars((string) $u['pseudo'], ENT_QUOTES, 'UTF-8') ?>" required>
                            <input type="email" name="email" value="<?= htmlspecialchars((string) $u['email'], ENT_QUOTES, 'UTF-8') ?>" required>
                            <input type="password" name="mot_de_passe" placeholder="Nouveau mot de passe">
                            <select name="role">
                                <option value="joueur" <?= $u['role'] === 'joueur' ? 'selected' : '' ?>>joueur</option>
                                <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
                            </select>
                            <button type="submit">Modifier</button>
                        </form>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="supprimer_utilisateur">
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <button type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Villes</h2>
    <form method="POST" action="">
        <input type="hidden" name="action" value="ajouter_ville">
        <select name="utilisateur_id">
            <?php foreach ($utilisateurs as $u): ?>
                <option value="<?= (int) $u['id'] ?>"><?= htmlspecialchars((string) $u['pseudo'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="nom" placeholder="Nom de la ville" required>
        <button type="submit">Ajouter</button>
    </form>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>ID Utilisateur</th>
                <th>Nom</th>
                <th>Jour</th>
                <th>Budget</th>
                <th>Population</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($villes as $v): ?>
                <tr>
                    <td><?= (int) ($v['id'] ?? 0) ?></td>
                    <td><?= (int) ($v['utilisateur_id'] ?? 0) ?></td>
                    <td><?= htmlspecialchars((string) ($v['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int) ($v['jour'] ?? 0) ?></td>
                    <td><?= htmlspecialchars((string) ($v['budget'] ?? 0), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int) ($v['population'] ?? 0) ?></td>
                    <td>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="modifier_ville">
                            <input type="hidden" name="id" value="<?= (int) ($v['id'] ?? 0) ?>">
                            <input type="text" name="nom" value="<?= htmlspecialchars((string) ($v['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                            <input type="number" name="budget" value="<?= (int) ($v['budget'] ?? 0) ?>" required>
                            <button type="submit">Modifier</button>
                        </form>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="supprimer_ville">
                            <input type="hidden" name="id" value="<?= (int) ($v['id'] ?? 0) ?>">
                            <button type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Logs de connexion</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>ID Utilisateur</th>
                <th>Identifiant saisi</th>
                <th>Statut</th>
                <th>Adresse IP</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($connexion_logs as $log): ?>
                <tr>
                    <td><?= (int) ($log['id'] ?? 0) ?></td>
                    <td><?= isset($log['utilisateur_id']) ? (int) $log['utilisateur_id'] : '-' ?></td>
                    <td><?= htmlspecialchars((string) ($log['identifiant_saisi'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($log['statut'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($log['adresse_ip'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($log['date_connexion'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Categories</h2>
    <form method="POST" action="">
        <input type="hidden" name="action" value="ajouter_categorie">
        <div>
            <label for="nom_categorie">Nom catégorie</label>
            <input type="text" id="nom_categorie" name="nom_categorie" required>
        </div>
        <div>
            <label for="description_categorie">Description</label>
            <input type="text" id="description_categorie" name="description_categorie">
        </div>
        <button type="submit">Ajouter</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nom</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><?= (int) ($cat['id'] ?? 0) ?></td>
                    <td><?= htmlspecialchars((string) ($cat['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars((string) ($cat['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="modifier_categorie">
                            <input type="hidden" name="id" value="<?= (int) ($cat['id'] ?? 0) ?>">
                            <input type="text" name="nom_categorie" value="<?= htmlspecialchars((string) ($cat['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                            <input type="text" name="description_categorie" value="<?= htmlspecialchars((string) ($cat['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit">Modifier</button>
                        </form>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="supprimer_categorie">
                            <input type="hidden" name="id" value="<?= (int) ($cat['id'] ?? 0) ?>">
                            <button type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Catégories des bâtiments</h2>
    <table>
        <tbody>
            <?php foreach ($types_batiments as $type_batiment): ?>
                <?php $categories_cochees = explode(',', (string) $type_batiment['categorie_ids']); ?>
                <tr>
                    <td><?= htmlspecialchars((string) $type_batiment['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="modifier_categories_batiment">
                            <input type="hidden" name="id" value="<?= (int) $type_batiment['id'] ?>">
                            <?php foreach ($categories as $categorie): ?>
                                <label>
                                    <input type="checkbox" name="categories[]" value="<?= (int) $categorie['id'] ?>" <?= in_array((string) $categorie['id'], $categories_cochees, true) ? 'checked' : '' ?>>
                                    <?= htmlspecialchars((string) $categorie['nom'], ENT_QUOTES, 'UTF-8') ?>
                                </label>
                            <?php endforeach; ?>
                            <button type="submit">Enregistrer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>