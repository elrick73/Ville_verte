<?php
    function lire_cookie($nom, $default = null) {
        if (isset($_COOKIE[$nom])) {
            return $_COOKIE[$nom];
        }else{
            return $default;
        }
    }

    function definir_cookie($nom, $valeur, $jours = 30) {
        setcookie($nom, $valeur, ['expires'  => time() + ($jours * 86400), 'path'     => '/', 'httponly' => false, 'samesite' => 'Lax',]);
        $_COOKIE[$nom] = $valeur;
    }

    function supprimer_cookie($nom) {
        setcookie($nom, '', ['expires'  => time() - 3600, 'path'     => '/', 'samesite' => 'Lax',]);
        unset($_COOKIE[$nom]);
    }

    function lister_villes_utilisateur($con, $utilisateur_id){
        $uid = (int) $utilisateur_id;
        $uti = mysqli_prepare($con, 'SELECT * FROM villes WHERE utilisateur_id = ? ORDER BY id DESC') ;   
        mysqli_stmt_bind_param($uti,'i', $uid);
        mysqli_stmt_execute($uti);
        $res = mysqli_stmt_get_result($uti);
        $villes = [];
        while ($row = mysqli_fetch_assoc($res)) { 
            $villes[] = $row; 
        }
        mysqli_free_result($res);
        mysqli_stmt_close($uti);
        return $villes;
    }

    function charger_ville($con, $ville_id, $utilisateur_id, $est_admin = false){
        $vid = (int) $ville_id;
        $uid = (int) $utilisateur_id;
        $ville = mysqli_prepare($con, 'SELECT * FROM villes WHERE id = ? LIMIT 1') ;
        mysqli_stmt_bind_param($ville,'i', $vid);
        $ok = mysqli_stmt_execute($ville);
        $res = mysqli_stmt_get_result($ville);
        $ville_e = mysqli_fetch_assoc($res);
        mysqli_free_result($res);
        mysqli_stmt_close($ville);
        if (!$ok || !$ville_e) {
            return null;
        }
        if (!$est_admin && (int) $ville_e['utilisateur_id'] !== $uid) {
            return null;
        }
        
        return $ville_e;
    }
    function creer_ville($con, $utilisateur_id, $nom) {
        $nom = trim($nom);
        $uid = (int) $utilisateur_id;
        if (mb_strlen($nom) < 1 || mb_strlen($nom) > 30){
            return false;
        }
        $valide = mysqli_prepare($con, 'SELECT id FROM villes WHERE nom = ?');
        mysqli_stmt_bind_param($valide,'s', $nom);
        mysqli_stmt_execute($valide);
        mysqli_stmt_store_result($valide);
        
        if (mysqli_stmt_num_rows($valide) > 0) {

            mysqli_stmt_close($valide);
            return false;
        }else{
            $jour = 1;
            $meteo_code_ini = 0;
            $temperature_ini = 27.5;
            $meteo_verrouillee = 0;	
            $ville_u = mysqli_prepare($con,'INSERT INTO villes (utilisateur_id, nom, jour, meteo_code, temperature, meteo_verrouillee) VALUES (?, ?, ?, ?, ?, ?)');
            mysqli_stmt_bind_param($ville_u,'isiidi', $uid, $nom, $jour, $meteo_code_ini, $temperature_ini, $meteo_verrouillee);
            $ok = mysqli_stmt_execute($ville_u);
            mysqli_stmt_close($ville_u);
            if ($ok){
                return mysqli_insert_id($con);
            }
            return false;
        }
        
    }
    function libelle_meteo($code) {
        $labels = [
            0 => 'Ensoleillé',
            1 => 'Nuageux',
            2 => 'Averses tropicales',
            3 => 'Orage',
        ];
        return $labels[(int) $code] ?? 'Variable';
    }

    function jour_suivant($con, $ville_id) {
        $vid = (int) $ville_id;
        if ($vid <= 0) {
            return false;
        }

        // 1. Charger la ville actuelle
        $stmt_ville = mysqli_prepare($con, 'SELECT * FROM villes WHERE id = ? LIMIT 1');
        if (!$stmt_ville) {
            return false;
        }
        mysqli_stmt_bind_param($stmt_ville, 'i', $vid);
        mysqli_stmt_execute($stmt_ville);
        $res_ville = mysqli_stmt_get_result($stmt_ville);
        $ville = mysqli_fetch_assoc($res_ville);
        mysqli_free_result($res_ville);
        mysqli_stmt_close($stmt_ville);

        if (!$ville) {
            return false;
        }

        // 2. Récupérer les bâtiments placés et leurs effets
        $stmt_bat = mysqli_prepare(
            $con,
            'SELECT bp.*, tb.*
            FROM batiments_places bp
            INNER JOIN types_batiments tb ON bp.type_batiment_id = tb.id
            WHERE bp.ville_id = ?'
        );
        $batiments = [];
        if ($stmt_bat) {
            mysqli_stmt_bind_param($stmt_bat, 'i', $vid);
            mysqli_stmt_execute($stmt_bat);
            $res_bat = mysqli_stmt_get_result($stmt_bat);
            while ($row = mysqli_fetch_assoc($res_bat)) {
                $batiments[] = $row;
            }
            mysqli_free_result($res_bat);
            mysqli_stmt_close($stmt_bat);
        }

        // 3. Cumul des effets des bâtiments
        $depenses = 0;
        $revenus_activites = [];
        $delta_energie = 0;
        $delta_eau = 0;
        $delta_ecologie = 0.0;
        $delta_satisfaction = 0;
        $delta_pop_max = 0;

        foreach ($batiments as $bat) {
            $depenses           += (int)   $bat['cout_entretien'];
            $delta_energie      += (int)   $bat['prod_energie'] - (int) $bat['conso_energie'];
            $delta_eau          += (int)   $bat['prod_eau'] - (int) $bat['conso_eau'];
            $delta_ecologie     += (float) $bat['effet_ecologie'];
            $delta_satisfaction += (int)   $bat['effet_satisfaction'];
            $delta_pop_max      += (int)   $bat['capacite_population'];
            // les maisons rapportent par les impôts, les autres activités par leurs clients
            if ($bat['code'] !== 'M' && $bat['prod_budget'] > 0) {
                $revenus_activites[] = (int) $bat['prod_budget'];
            }
        }

        // 4. Météo & température (respect de meteo_verrouillee)
        $meteo_code = (int) ($ville['meteo_code'] ?? 0);
        $temperature = (float) ($ville['temperature'] ?? 27.5);
        $meteo_verrouillee = !empty($ville['meteo_verrouillee']);

        if (!$meteo_verrouillee) {
            $meteo_code = ($meteo_code + random_int(0, 1)) % 4;
            $variation_temp = random_int(-15, 15) / 10.0;
            $temperature = round(max(15.0, min(42.0, $temperature + $variation_temp)), 1);
        }
        $meteo_label = libelle_meteo($meteo_code);

        // 5. Mise à jour cohérente des indicateurs
        $population   = max(0, (int) ($ville['population'] ?? 0));
        $budget       = (float) ($ville['budget'] ?? 0);
        $energie      = (int) ($ville['energie'] ?? 0);
        $eau          = (int) ($ville['eau'] ?? 0);
        $ecologie     = (float) ($ville['ecologie'] ?? 100.0);
        $satisfaction = (int) ($ville['satisfaction'] ?? 90);

        // Réglages de l'équilibre du jeu
        $taxe_par_habitant = 2;
        $habitants_par_commerce = 20;
        $arrivees_par_jour = 3;

        $nouvelle_energie = $energie + $delta_energie;
        $nouvelle_eau     = $eau + $delta_eau;
        $penurie = $nouvelle_energie < 0 || $nouvelle_eau < 0;
        $nouvelle_energie = max(0, $nouvelle_energie);
        $nouvelle_eau     = max(0, $nouvelle_eau);

        $delta_sat_climat = ($temperature > 34.0 || $temperature < 20.0) ? -2 : 1;

        if ($penurie) {
            $delta_sat_climat -= 5;
            $population -= $arrivees_par_jour;
        } elseif ($satisfaction >= 50) {
            $population += $arrivees_par_jour;
        }
        // jamais plus d'habitants que de places, jamais moins de 0
        $population = max(0, min($delta_pop_max, $population));

        $commerces_actifs = (int) floor($population / $habitants_par_commerce);
        $solde = $population * $taxe_par_habitant
               + array_sum(array_slice($revenus_activites, 0, $commerces_actifs))
               - $depenses;

        $nouveau_budget        = (int) ($budget + $solde);
        $nouvelle_ecologie     = round(max(0.0, min(100.0, $ecologie + $delta_ecologie)), 2);
        $nouvelle_satisfaction = max(0, min(100, $satisfaction + $delta_satisfaction + $delta_sat_climat));
        $nouveau_jour          = (int) ($ville['jour'] ?? 1) + 1;

        // 6. Sauvegarde en base
        // jour(i), budget(d), energie(i), eau(i), ecologie(d), satisfaction(i),
        // population(i), temperature(d), meteo_code(i), meteo_label(s), id(i) => "idiidiidisi"
        $stmt_upd = mysqli_prepare(
            $con,
            'UPDATE villes
            SET jour = ?,
                budget = ?,
                energie = ?,
                eau = ?,
                ecologie = ?,
                satisfaction = ?,
                population = ?,
                temperature = ?,
                meteo_code = ?,
                meteo_label = ?
            WHERE id = ?'
        );
        if (!$stmt_upd) {
            return false;
        }

        mysqli_stmt_bind_param(
            $stmt_upd,
            'idiidiidisi', // CHANGEMENT : types dans le bon ordre
            $nouveau_jour,
            $nouveau_budget,
            $nouvelle_energie,
            $nouvelle_eau,
            $nouvelle_ecologie,
            $nouvelle_satisfaction,
            $population,
            $temperature,
            $meteo_code,
            $meteo_label,
            $vid
        );
        $ok = mysqli_stmt_execute($stmt_upd);
        mysqli_stmt_close($stmt_upd);

        if (!$ok) {
            return false;
        }

        return [
            'jour'         => $nouveau_jour,
            'solde'        => $solde,
            'capacite'     => $delta_pop_max,
            'budget'       => $nouveau_budget,
            'energie'      => $nouvelle_energie,
            'eau'          => $nouvelle_eau,
            'ecologie'     => $nouvelle_ecologie,
            'satisfaction' => $nouvelle_satisfaction,
            'population'   => $population,
            'temperature'  => $temperature,
            'meteo_code'   => $meteo_code,
            'meteo_label'  => $meteo_label,
        ];
    }

    function lister_types_batiments($con) {
        $requete = mysqli_prepare($con, "SELECT tb.id, tb.code, tb.nom, GROUP_CONCAT(c.id) AS categorie_ids, GROUP_CONCAT(c.nom SEPARATOR ', ') AS noms_categories
            FROM types_batiments tb
            LEFT JOIN types_batiments_categorie tbc ON tbc.type_batiment_id = tb.id
            LEFT JOIN categories c ON c.id = tbc.categorie_id
            GROUP BY tb.id, tb.code, tb.nom");
        mysqli_stmt_execute($requete);
        return mysqli_fetch_all(mysqli_stmt_get_result($requete), MYSQLI_ASSOC);
    }

    // AJOUT : lire les bâtiments enregistrés d'une ville
    function lister_batiments($con, $ville_id) {
        $stmt = mysqli_prepare($con, 'SELECT bp.x, bp.y, tb.code FROM batiments_places bp INNER JOIN types_batiments tb ON bp.type_batiment_id = tb.id WHERE bp.ville_id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $ville_id);
        mysqli_stmt_execute($stmt);
        return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    }

    // AJOUT : enregistrer un bâtiment et payer. Retourne '' si tout va bien, sinon l'erreur.
    function placer_batiment($con, $ville, $code, $x, $y) {
        $taille = (int) $ville['taille_grille'];
        if ($x < 0 || $y < 0 || $x >= $taille || $y >= $taille) {
            return 'Case invalide.';
        }
        $stmt = mysqli_prepare($con, 'SELECT id, cout_achat FROM types_batiments WHERE code = ?');
        mysqli_stmt_bind_param($stmt, 's', $code);
        mysqli_stmt_execute($stmt);
        $type = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if (!$type) {
            return 'Bâtiment inconnu (lancer install.php).';
        }
        if ($ville['budget'] < $type['cout_achat']) {
            return 'Fonds insuffisants.';
        }
        // IGNORE : si la case est déjà prise, aucune ligne n'est ajoutée
        $stmt = mysqli_prepare($con, 'INSERT IGNORE INTO batiments_places (ville_id, type_batiment_id, x, y) VALUES (?, ?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'iiii', $ville['id'], $type['id'], $x, $y);
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_affected_rows($stmt) !== 1) {
            return 'Case occupée.';
        }
        $stmt = mysqli_prepare($con, 'UPDATE villes SET budget = budget - ? WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'ii', $type['cout_achat'], $ville['id']);
        mysqli_stmt_execute($stmt);
        return '';
    }

    // AJOUT : démolir le bâtiment d'une case
    function demolir_batiment($con, $ville_id, $x, $y) {
        $stmt = mysqli_prepare($con, 'DELETE FROM batiments_places WHERE ville_id = ? AND x = ? AND y = ?');
        mysqli_stmt_bind_param($stmt, 'iii', $ville_id, $x, $y);
        return mysqli_stmt_execute($stmt);
    }

    // AJOUT : supprimer une ville du joueur (ses bâtiments partent avec, ON DELETE CASCADE)
    function supprimer_ville($con, $ville_id, $utilisateur_id) {
        $stmt = mysqli_prepare($con, 'DELETE FROM villes WHERE id = ? AND utilisateur_id = ?');
        mysqli_stmt_bind_param($stmt, 'ii', $ville_id, $utilisateur_id);
        mysqli_stmt_execute($stmt);
        return mysqli_stmt_affected_rows($stmt) === 1;
    }
?>