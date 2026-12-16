<?php

    function demarrer_session() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
    }

    function enregistrer_connexion($con, $utilisateur_id, $identifiant, $statut) {
        $stmt = mysqli_prepare($con, "INSERT INTO connexions_log (utilisateur_id, identifiant_saisi, statut, adresse_ip, user_agent) VALUES (?, ?, ?, ?, ?)");
        if (!$stmt) {
            return false;
        }
        $remote_add = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        mysqli_stmt_bind_param($stmt, 'issss', $utilisateur_id, $identifiant, $statut, $remote_add, $user_agent);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $ok;
    }

    function trop_de_tentatives($con, $identifiant, $adresse_ip, $max_tentatives = 5, $minutes = 15) {
        $sql = "SELECT COUNT(*) AS total
                FROM connexions_log
                WHERE statut = 'echec'
                  AND date_connexion >= (NOW() - INTERVAL ? MINUTE)
                  AND (adresse_ip = ? OR identifiant_saisi = ?)";
        $stmt = mysqli_prepare($con, $sql);
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, 'iss', $minutes, $adresse_ip, $identifiant);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($res);
        mysqli_free_result($res);
        mysqli_stmt_close($stmt);

        return ((int) ($row['total'] ?? 0)) >= $max_tentatives;
    }

    function inscrire_utilisateur($con, $pseudo, $email, $mot_de_passe) {
        $pseudo = trim($pseudo); // CHANGEMENT : avant, les lettres n, r, t, v étaient coupées
        $email = trim($email); // CHANGEMENT : avant, les lettres n, r, t, v étaient coupées
        if (mb_strlen($pseudo) < 3 || mb_strlen($pseudo) > 30) {
            return false;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        if (mb_strlen($mot_de_passe) < 8) {
            return false;
        }
        $mot_de_passe = password_hash($mot_de_passe, PASSWORD_DEFAULT);

        $pse = mysqli_prepare($con, 'SELECT id FROM utilisateurs WHERE pseudo = ? OR email = ?');
        mysqli_stmt_bind_param($pse, 'ss', $pseudo, $email);
        mysqli_stmt_execute($pse);
        mysqli_stmt_store_result($pse);
        if (mysqli_stmt_num_rows($pse) > 0) {
            mysqli_stmt_close($pse);
            return false;
        } else {
            mysqli_stmt_close($pse);
            $role = 'joueur';
            $utilisateur = mysqli_prepare($con, 'INSERT INTO utilisateurs (pseudo, email, mot_de_passe, role) VALUES (?, ?, ?, ?)');
            mysqli_stmt_bind_param($utilisateur, 'ssss', $pseudo, $email, $mot_de_passe, $role);
            $ok = mysqli_stmt_execute($utilisateur);
            mysqli_stmt_close($utilisateur);
            if ($ok) {
                return true;
            }
            return false;
        }
    }

    function connecter_utilisateur($con, $identifiant, $mot_de_passe) {
        demarrer_session();
        $identifiant = trim($identifiant); // CHANGEMENT : avant, les lettres n, r, t, v étaient coupées
        $adresse_ip = $_SERVER['REMOTE_ADDR'] ?? '';

        if (trop_de_tentatives($con, $identifiant, $adresse_ip)) {
            enregistrer_connexion($con, null, $identifiant, 'echec');
            return false;
        }

        if ($identifiant === '' || $mot_de_passe === '') {
            enregistrer_connexion($con, null, $identifiant, 'echec');
            return false;
        }

        $utilisateur_valide = mysqli_prepare($con, 'SELECT id, pseudo, email, mot_de_passe, role FROM utilisateurs WHERE pseudo = ? OR email = ? LIMIT 1');
        mysqli_stmt_bind_param($utilisateur_valide, 'ss', $identifiant, $identifiant);
        mysqli_stmt_execute($utilisateur_valide);
        $res = mysqli_stmt_get_result($utilisateur_valide);
        $user = mysqli_fetch_assoc($res);
        mysqli_free_result($res);
        mysqli_stmt_close($utilisateur_valide);

        if ($user !== null && password_verify($mot_de_passe, $user['mot_de_passe'])) {
            enregistrer_connexion($con, $user['id'], $identifiant, 'succes');
            session_regenerate_id(true);
            $_SESSION['utilisateur_id'] = (int) $user['id'];
            $_SESSION['pseudo'] = $user['pseudo'];
            $_SESSION['role'] = $user['role'];
            return true;
        } else {
            enregistrer_connexion($con, $user['id'] ?? null, $identifiant, 'echec');
            return false;
        }
    }

    function est_connecte() {
        demarrer_session();
        if (isset($_SESSION['utilisateur_id']) && (int) $_SESSION['utilisateur_id'] > 0) {
            return true;
        }
        return false;
    }

    function est_admin() {
        if (est_connecte() && ($_SESSION['role'] ?? '') === 'admin') {
            return true;
        }
        return false;
    }

    function deconnecter_utilisateur() {
        demarrer_session();
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        if (ini_get('session.use_cookies')) {
            setcookie(session_name(), '', time() - 42000, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
        }
        session_destroy();
    }

    function supprimer_compte($con, $utilisateur_id) {
        $id = (int) $utilisateur_id;
        $supr = mysqli_prepare($con, 'DELETE FROM utilisateurs WHERE id = ?');
        mysqli_stmt_bind_param($supr, 'i', $id);
        $ok = mysqli_stmt_execute($supr);
        mysqli_stmt_close($supr);
        if ($ok && isset($_SESSION['utilisateur_id']) && (int) $_SESSION['utilisateur_id'] === $id) {
            deconnecter_utilisateur();
        }
        return $ok;
    }

?>