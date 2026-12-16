<?php
    // NOUVEAU : le code partagé par toutes les pages, pour ne pas le recopier
    require_once __DIR__ . '/../config/db.php';
    require_once __DIR__ . '/auth.php';
    require_once __DIR__ . '/jeu.php';
    require_once __DIR__ . '/mail.php';
    demarrer_session();
    $con = db_connect();

    function e($texte) {
        return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
    }

    
    function rediriger($page, $message = '', $type = 'success') {
        if ($message !== '') {
            $_SESSION['flash'] = [$type, $message];
        }
        header('Location: ' . $page);
        exit();
    }

    function exiger_connexion() {
        if (!est_connecte()) {
            rediriger('connexion.php');
        }
    }

    function debut_page($titre) {
        $mode = lire_cookie('mode_affichage', 'complet') === 'compact' ? 'compact' : 'complet';
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8">';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
        echo '<title>' . e($titre) . ' - Ville verte</title><link rel="stylesheet" href="style.css">';
        echo '</head><body class="affichage-' . $mode . '">';
        if (isset($_SESSION['flash'])) {
            [$type, $message] = $_SESSION['flash'];
            echo '<div class="alert alert-' . e($type) . '">' . e($message) . '</div>';
            unset($_SESSION['flash']); 
        }
    }
?>
