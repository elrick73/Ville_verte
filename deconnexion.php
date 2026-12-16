<?php
    require_once __DIR__ . '/includes/commun.php';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        deconnecter_utilisateur();
        rediriger('connexion.php?info=deconnexion');
    }
    rediriger('index.php');
?>
