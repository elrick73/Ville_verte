<?php
    function lire_reponse($connexion) {
        $reponse = '';
        while (($ligne = fgets($connexion, 515)) !== false) {
            $reponse .= $ligne;
            if (substr($ligne, 3, 1) === ' ') {
                break;
            }
        }
        return $reponse;
    }

    function envoyer_commande($connexion, $commande) {
        fwrite($connexion, $commande . "\r\n");
        return lire_reponse($connexion);
    }
    function commande_ok($connexion, $commande, $code_attendu) {
        $reponse = envoyer_commande($connexion, $commande);
        return substr($reponse, 0, 3) === $code_attendu;
    }

    function envoyer_mail($destinataire, $sujet, $message) {
        $connexion = fsockopen('ssl://smtp.gmail.com', 465, $numero_erreur, $texte_erreur, 10);
        if (!$connexion) {
            error_log('SMTP : connexion impossible : ' . $texte_erreur);
            return false;
        }
        
        lire_reponse($connexion);


        if (!commande_ok($connexion, 'EHLO localhost', '250')) {
            fclose($connexion);
            return false;
        }
        if (!commande_ok($connexion, 'AUTH LOGIN', '334')) {
            fclose($connexion);
            return false;
        }
        $contenu = "From: " . SMTP_USER . "\r\n"
         . "To: " . $destinataire . "\r\n"
         . "Subject: =?UTF-8?B?" . base64_encode($sujet) . "?=\r\n"
         . "Content-Type: text/plain; charset=UTF-8\r\n"
         . "\r\n"
         . $message . "\r\n"
         . ".";

        if (!commande_ok($connexion, base64_encode(SMTP_USER), '334')) {
            fclose($connexion);
            return false;
        }
        if (!commande_ok($connexion, base64_encode(SMTP_PASS), '235')) {
            fclose($connexion);
            return false;
        }
        if (!commande_ok($connexion, 'MAIL FROM:<' . SMTP_USER . '>', '250')) {
            fclose($connexion);
            return false;
        }
        if (!commande_ok($connexion, 'RCPT TO:<' . $destinataire . '>', '250')) {
            fclose($connexion);
            return false;
        }
        if (!commande_ok($connexion, 'DATA', '354')) {
            fclose($connexion);
            return false;
        }
        if (!commande_ok($connexion, $contenu, '250')) {
            fclose($connexion);
            return false;
        }
        envoyer_commande($connexion, 'QUIT');
        fclose($connexion);
        return true;
    
    }
?>