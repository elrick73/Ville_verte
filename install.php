<?php
    require_once __DIR__ . '/config/db.php';
    $con = db_connect_server();
    if (!$con) {
        exit('Impossible de se connecter au serveur MySQL.');
    }
    mysqli_query($con, "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    mysqli_select_db($con, DB_NAME);
    mysqli_query($con, "CREATE TABLE IF NOT EXISTS utilisateurs (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, pseudo VARCHAR(50) NOT NULL UNIQUE, email VARCHAR(120) NOT NULL UNIQUE, mot_de_passe VARCHAR(255) NOT NULL, role ENUM('joueur', 'admin') NOT NULL DEFAULT 'joueur' , date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    mysqli_query($con, "CREATE TABLE IF NOT EXISTS categories (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, nom VARCHAR(60) NOT NULL UNIQUE, description VARCHAR(255) DEFAULT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    mysqli_query($con,"CREATE TABLE IF NOT EXISTS types_batiments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    nom VARCHAR(60) NOT NULL,
    icone VARCHAR(16) NOT NULL,
    cout_achat INT NOT NULL DEFAULT 100,
    cout_entretien INT NOT NULL DEFAULT 10,
    prod_budget INT NOT NULL DEFAULT 0,
    prod_energie INT NOT NULL DEFAULT 0,
    conso_energie INT NOT NULL DEFAULT 0,
    prod_eau INT NOT NULL DEFAULT 0,
    conso_eau INT NOT NULL DEFAULT 0,
    capacite_population INT NOT NULL DEFAULT 0,
    effet_ecologie INT NOT NULL DEFAULT 0,
    effet_satisfaction INT NOT NULL DEFAULT 0,
    emplois INT NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    mysqli_query($con,"CREATE TABLE IF NOT EXISTS types_batiments_categorie (type_batiment_id INT UNSIGNED NOT NULL, categorie_id INT UNSIGNED NOT NULL, PRIMARY KEY (type_batiment_id, categorie_id), FOREIGN KEY (type_batiment_id) REFERENCES types_batiments(id) ON DELETE CASCADE, FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    mysqli_query($con,"CREATE TABLE IF NOT EXISTS villes (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL,
    nom VARCHAR(80) NOT NULL DEFAULT 'Cayenne',
    taille_grille INT NOT NULL DEFAULT 10,
    jour INT NOT NULL DEFAULT 1,
    budget INT NOT NULL DEFAULT 1000,
    energie INT NOT NULL DEFAULT 100,
    eau INT NOT NULL DEFAULT 100,
    ecologie DECIMAL(5,2) NOT NULL DEFAULT 100.00,
    satisfaction INT NOT NULL DEFAULT 90,
    population INT NOT NULL DEFAULT 0,
    temperature DECIMAL(4,1) NOT NULL DEFAULT 28.5,
    meteo_code INT NOT NULL DEFAULT 0,
    meteo_label VARCHAR(80) NOT NULL DEFAULT 'Ensoleillé',
    meteo_verrouillee TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    mysqli_query($con,"CREATE TABLE IF NOT EXISTS batiments_places (ville_id INT UNSIGNED NOT NULL, type_batiment_id INT UNSIGNED NOT NULL, x INT NOT NULL, y INT NOT NULL, id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, UNIQUE KEY unique_case_ville (ville_id, x, y), FOREIGN KEY (ville_id) REFERENCES villes(id) ON DELETE CASCADE, FOREIGN KEY (type_batiment_id) REFERENCES types_batiments(id) ON DELETE CASCADE)ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    mysqli_query($con,"CREATE TABLE IF NOT EXISTS connexions_log (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED DEFAULT NULL,
    identifiant_saisi VARCHAR(120) NOT NULL,
    statut ENUM('succes', 'echec') NOT NULL,
    adresse_ip VARCHAR(45) NOT NULL,
    user_agent VARCHAR(255) NOT NULL,
    date_connexion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL)ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    mysqli_query($con, "INSERT IGNORE INTO categories (nom, description) VALUES
    ('Énergie', 'Production et distribution électrique'),
    ('Eau', 'Approvisionnement et gestion de l\'eau'),
    ('Habitat', 'Logements pour les habitants'),
    ('Économie', 'Commerces et activités générant des revenus'),
    ('Écologie', 'Espaces verts et infrastructures durables')
    ");
   mysqli_query($con, "INSERT IGNORE INTO types_batiments (code, nom, icone, cout_achat, cout_entretien, prod_budget, prod_energie, conso_energie, prod_eau, conso_eau, capacite_population, effet_ecologie, effet_satisfaction, emplois) VALUES
   ('M', 'Maison', '🏠', 100, 5, 10, 0, 5, 0, 5, 10, 0, 1, 0),
   ('P', 'Park', '🌳', 60, 3, 0, 0, 0, 0, 1, 0, 4, 3, 1),
   ('Eo', 'Eolienne', '⚡', 200, 10, 0, 15, 0, 0, 0, 0, 2, 0, 2),
   ('Ea', 'Eau', '💧', 180, 8, 0, 0, 2, 15, 0, 0, 1, 1, 2),
   ('C', 'Commerces', '🏬', 250, 12, 25, 0, 5, 0, 4, 0, -1, 2, 6)
   ");
    mysqli_query($con, "INSERT IGNORE INTO types_batiments_categorie (type_batiment_id, categorie_id)
    SELECT tb.id, c.id
    FROM types_batiments tb
    JOIN categories c ON (
        (tb.code = 'M'  AND c.nom = 'Habitat') OR
        (tb.code = 'P'  AND c.nom IN ('Écologie', 'Habitat')) OR
        (tb.code = 'Eo' AND c.nom IN ('Énergie', 'Écologie')) OR
        (tb.code = 'Ea' AND c.nom IN ('Eau', 'Écologie')) OR
        (tb.code = 'C'  AND c.nom = 'Économie')
    )
    ");
    $pseudo_admin = 'admin';
    $email_admin = 'admin@villeverte.local';
    $mot_de_passe_admin = ADMIN_PASS;
    $requete_admin = mysqli_prepare($con, "INSERT IGNORE INTO utilisateurs (pseudo, email, mot_de_passe, role) VALUES (?, ?, ?, 'admin')");
    mysqli_stmt_bind_param($requete_admin, 'sss', $pseudo_admin, $email_admin, $mot_de_passe_admin);
    mysqli_stmt_execute($requete_admin);
    mysqli_stmt_close($requete_admin);
    echo"reussi avec succes";
?>