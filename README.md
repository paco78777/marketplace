# DealCampus

Marketplace étudiante pour **vendre, acheter, louer et échanger** des objets entre étudiants de l'université.
Mini-projet de développement web — ISI, 2026-2027.
Réalisé par **Dhia Hasnaoui** (projet individuel).

Technologies : HTML5, CSS3, JavaScript (sans framework), PHP 8 (sans framework, PDO), MySQL.

---

## Installation avec XAMPP

1. **Installer XAMPP** : https://www.apachefriends.org (choisir la version avec PHP 8).
2. **Copier le dossier** `dealcampus` dans `C:\xampp\htdocs\`
   → tu dois avoir `C:\xampp\htdocs\dealcampus\index.php`.
3. **Démarrer** Apache et MySQL dans le panneau de contrôle XAMPP (boutons *Start*, ils passent au vert).
4. **Créer la base** :
   - ouvrir http://localhost/phpmyadmin
   - onglet **Importer** → choisir `dealcampus/database/dealcampus.sql` → **Importer**.
5. **Ouvrir le site** : http://localhost/dealcampus/

Si ton MySQL a un mot de passe ou si le dossier porte un autre nom, modifie `config/config.php`.

## Comptes de démonstration

La base contient **1 administrateur, 20 étudiants, 105 annonces (100 avec photo)**, des conversations et des favoris.
La liste complète des e-mails et mots de passe est dans **`database/comptes-demo.md`**. Exemples :

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur | admin@dealcampus.tn | Admin123! |
| Étudiant | yassine.benali@dealcampus.tn | Yassine2601! |
| Étudiante | mariem.trabelsi@dealcampus.tn | Mariem2608! |

Les photos des annonces de démonstration sont dans `uploads/annonces/demo-*.jpg`.
Astuce pour tester la messagerie : connecte-toi avec Yassine dans un navigateur et Mariem dans une fenêtre privée
(ils ont déjà une conversation sur le PC HP).

## Fonctionnalités (cahier des charges)

| Fonction | Pages |
|---|---|
| F1 — Comptes utilisateurs | `inscription.php`, `connexion.php`, `deconnexion.php`, `profil.php` |
| F2 — Publication et gestion des annonces | `publier.php` (création et modification), `mes-annonces.php` |
| F3 — Consultation et recherche | `index.php`, `annonces.php` (recherche, filtres, tri, pagination), `annonce.php`, `utilisateur.php` |
| F4 — Messagerie interne | `messages.php`, `api/messages.php` (actualisation automatique en JavaScript) |
| F5 — Favoris et signalements | `favoris.php`, `signaler.php` |
| F6 — Back-office administrateur | `admin/index.php`, `admin/utilisateurs.php`, `admin/annonces.php`, `admin/categories.php`, `admin/signalements.php` |

Quatre types d'annonce : **Vente** (prix, négociable), **Location** (prix par jour/semaine/mois, caution),
**Échange** (objet souhaité), **Recherche** (budget maximum). Le paiement se fait en main propre.

## Organisation des fichiers

```
dealcampus/
├── config/config.php        Réglages (base de données, adresse du site, limites des photos)
├── includes/
│   ├── db.php               Connexion PDO à MySQL
│   ├── functions.php        Fonctions communes (sécurité, sessions, photos, affichage)
│   ├── header.php           En-tête et menu de toutes les pages
│   └── footer.php           Pied de page
├── database/dealcampus.sql  Création des 8 tables + données de démonstration
├── assets/
│   ├── css/style.css        Design et responsive (couleurs dans :root)
│   ├── js/main.js           Interactions : menu mobile, formulaire dynamique, messagerie
│   └── img/logo.svg         Logo
├── uploads/                 Photos envoyées par les utilisateurs
├── admin/                   Back-office (réservé au rôle admin)
├── api/messages.php         API JSON de la messagerie
└── *.php                    Pages du site
```

Le code suit l'idée du modèle **MVC** sans framework : chaque page fait d'abord ses traitements PHP
(contrôleur + accès aux données avec PDO), puis affiche le HTML (vue).

## Sécurité

- Requêtes préparées PDO partout (protection contre les **injections SQL**).
- Tout texte affiché passe par `e()` = `htmlspecialchars` (protection contre les failles **XSS**).
- Mots de passe chiffrés avec `password_hash` / `password_verify`.
- Jeton **CSRF** dans chaque formulaire POST.
- Photos vérifiées par leur vrai type (JPG, PNG, WEBP), 2 Mo et 4 photos maximum, renommées au hasard ;
  `uploads/.htaccess` interdit l'exécution de scripts dans ce dossier.
- Contrôle d'accès : un étudiant ne modifie que ses annonces, ne lit que ses conversations ;
  le back-office vérifie le rôle admin ; un compte bloqué est déconnecté immédiatement.

## Changer les couleurs

Toutes les couleurs sont au début de `assets/css/style.css` (variables `--principale`, `--vente`, etc.).
Change `--principale` pour changer la couleur dominante du site.
