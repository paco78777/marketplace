<?php
// F1 — Inscription d'un étudiant
require_once 'includes/functions.php';

if (utilisateur()) {
    rediriger('index.php');
}

$erreurs = [];
$v = ['nom' => '', 'prenom' => '', 'email' => '', 'filiere' => '', 'telephone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    foreach ($v as $champ => $_) {
        $v[$champ] = trim($_POST[$champ] ?? '');
    }
    $mdp  = $_POST['mot_de_passe'] ?? '';
    $mdp2 = $_POST['confirmation'] ?? '';

    if ($v['nom'] === '' || $v['prenom'] === '') $erreurs[] = 'Le nom et le prénom sont obligatoires.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $erreurs[] = "L'adresse e-mail n'est pas valide.";
    if ($v['filiere'] === '') $erreurs[] = 'Indique ta filière.';
    if ($v['telephone'] !== '' && !preg_match('/^[0-9 +]{8,15}$/', $v['telephone'])) $erreurs[] = 'Le numéro de téléphone n\'est pas valide.';
    if (strlen($mdp) < 8) $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    if ($mdp !== $mdp2) $erreurs[] = 'Les deux mots de passe ne sont pas identiques.';

    if (!$erreurs) {
        $req = db()->prepare('SELECT 1 FROM utilisateurs WHERE email = ?');
        $req->execute([$v['email']]);
        if ($req->fetchColumn()) {
            $erreurs[] = 'Un compte existe déjà avec cette adresse e-mail.';
        }
    }

    if (!$erreurs) {
        $req = db()->prepare(
            'INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, filiere, telephone, date_inscription)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $req->execute([
            $v['nom'], $v['prenom'], strtolower($v['email']),
            password_hash($mdp, PASSWORD_DEFAULT),   // mot de passe chiffré
            $v['filiere'], $v['telephone'] ?: null, maintenant(),
        ]);
        session_regenerate_id(true);
        $_SESSION['utilisateur_id'] = (int) db()->lastInsertId();
        flash('succes', 'Bienvenue sur DealCampus, ' . $v['prenom'] . ' !');
        rediriger('index.php');
    }
}

$titre_page = 'Inscription';
require 'includes/header.php';
?>
<section class="formulaire-carte">
    <h1>Créer un compte</h1>
    <p class="sous-titre">Réservé aux étudiants de l'université. Utilise ton adresse e-mail universitaire.</p>

    <?php if ($erreurs): ?>
        <div class="alerte alerte-erreur"><ul><?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" novalidate>
        <?= csrf_champ() ?>
        <div class="grille-2">
            <label>Prénom <input type="text" name="prenom" value="<?= e($v['prenom']) ?>" required maxlength="60"></label>
            <label>Nom <input type="text" name="nom" value="<?= e($v['nom']) ?>" required maxlength="60"></label>
        </div>
        <label>E-mail universitaire <input type="email" name="email" value="<?= e($v['email']) ?>" required maxlength="120"></label>
        <div class="grille-2">
            <label>Filière et niveau <input type="text" name="filiere" value="<?= e($v['filiere']) ?>" placeholder="ex. Génie logiciel 2" required maxlength="80"></label>
            <label>Téléphone <small>(facultatif)</small> <input type="tel" name="telephone" value="<?= e($v['telephone']) ?>" maxlength="15"></label>
        </div>
        <div class="grille-2">
            <label>Mot de passe <input type="password" name="mot_de_passe" required minlength="8"></label>
            <label>Confirmation <input type="password" name="confirmation" required minlength="8"></label>
        </div>
        <button class="bouton bouton-large" type="submit">Créer mon compte</button>
    </form>
    <p class="lien-bas">Déjà inscrit ? <a href="<?= url('connexion.php') ?>">Se connecter</a></p>
</section>
<?php require 'includes/footer.php'; ?>
