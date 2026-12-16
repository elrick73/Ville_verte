# Ville verte

Jeu de gestion de ville en PHP et MySQL, avec comptes utilisateurs, administration et envoi de mail.
Projet réalisé par [Randolf], [L2 informatique].

## Prérequis

- PHP 8.1 ou plus, avec les extensions `mysqli`, `mbstring` et `openssl`
- MySQL ou MariaDB, avec un utilisateur qui peut créer une base de données
- Pour le mail : une adresse Gmail avec la validation en 2 étapes et un mot de passe d'application

## Installation

1. Cloner le dépôt :
   ```
   git clone https://github.com/elrick73/Ville_verte.git
   cd Ville_verte
   ```
2. Créer le fichier de configuration privé :
   ```
   cp config/db.local.example.php config/db.local.php
   ```
3. Ouvrir `config/db.local.php` et remplacer chaque `'a_remplir'` par la vraie valeur :
   - `DB_USER` et `DB_PASS` : l'utilisateur et le mot de passe MySQL
   - `ADMIN_PASS` : le mot de passe du compte administrateur
   - `SMTP_USER` et `SMTP_PASS` : l'adresse Gmail et son mot de passe d'application

   Exemple : `define('DB_USER', 'mon_utilisateur');`. Seule la valeur entre les guillemets change.
4. Lancer le serveur :
   ```
   php -S localhost:8000
   ```
5. Ouvrir **d'abord** `http://localhost:8000/install.php`. La page affiche « reussi avec succes » et crée la base `projet`, les tables, les bâtiments, les catégories et le compte administrateur.
6. Ouvrir `http://localhost:8000/index.php`.

## Comptes

- Administrateur : pseudo `admin`, mot de passe = la valeur de `ADMIN_PASS`.
- Joueur : à créer depuis la page d'inscription.

## Comment jouer

1. Créer une ville.
2. Cliquer sur « Construire », choisir un bâtiment, puis cliquer sur une case de la grille.
3. Cliquer sur « Jour suivant » : les habitants arrivent un peu chaque jour s'il reste de la place, ils paient des impôts, et les bâtiments coûtent leur entretien.
4. Le budget doit rester positif : il faut équilibrer maisons, énergie, eau et commerces.


Gestionnaire de données (ajout, modification, suppression) | `admin.php` : utilisateurs, villes, catégories |
Gestion utilisateur | `inscription.php`, `supprimer_compte.php` |
Cookies (ajout, modification, suppression) | `cookie.php` (mode d'affichage) et ville active |
Relation many-to-many | `types_batiments_categorie` : bâtiments et catégories |
Vue principale | `index.php` |
Administration protégée | `admin.php`, réservée au rôle `admin` |
Mail SMTP automatique | `includes/mail.php` : mail de bienvenue à l'inscription |
Configuration déployable | `install.php` et `config/db.local.example.php` |

## Structure

```
index.php, connexion.php, inscription.php, ...   pages du site
admin.php                                        administration
install.php                                      création de la base
config/db.php                                    connexion MySQL
config/db.local.example.php                      modèle de configuration privée
includes/                                        fonctions (auth, jeu, mail, commun)
script.js, style.css                             interface
```

## Sécurité

- Requêtes préparées (`mysqli_prepare`) contre l'injection SQL
- Mots de passe hachés avec `password_hash`
- Affichage protégé avec `htmlspecialchars`
- Limitation des tentatives de connexion
- Administration protégée par le rôle `admin`
- Mots de passe hors du dépôt, dans `config/db.local.php`, qui est ignoré par Git
