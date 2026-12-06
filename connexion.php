<?php
// F1 — Connexion
require_once 'includes/functions.php';

if (utilisateur()) {
    rediriger('index.php');
}

$erreur = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $mdp = $_POST['mot_de_passe'] ?? '';

    $req = db()->prepare('SELECT * FROM utilisateurs WHERE email = ?');
    $req->execute([$email]);
    $u = $req->fetch();

    if (!$u || !password_verify($mdp, $u['mot_de_passe'])) {
        $erreur = 'E-mail ou mot de passe incorrect.';
    } elseif ($u['statut'] === 'bloque') {
        $erreur = 'Ce compte a été bloqué par un administrateur.';
    } else {
        session_regenerate_id(true); // nouvel identifiant de session après connexion
        $_SESSION['utilisateur_id'] = (int) $u['id'];
        flash('succes', 'Content de te revoir, ' . $u['prenom'] . ' !');

        // Retour à la page demandée avant la connexion, si elle est sur le site
        $retour = $_SESSION['apres_connexion'] ?? '';
        unset($_SESSION['apres_connexion']);
        if ($retour !== '' && strpos($retour, BASE_URL . '/') === 0) {
            header('Location: ' . $retour);
            exit;
        }
        rediriger($u['role'] === 'admin' ? 'admin/index.php' : 'index.php');
    }
}

$titre_page = 'Connexion';
require 'includes/header.php';
?>
<section class="formulaire-carte etroit">
    <h1>Connexion</h1>
    <?php if ($erreur): ?><div class="alerte alerte-erreur"><?= e($erreur) ?></div><?php endif; ?>
    <form method="post">
        <?= csrf_champ() ?>
        <label>E-mail <input type="email" name="email" value="<?= e($email) ?>" required autofocus></label>
        <label>Mot de passe <input type="password" name="mot_de_passe" required></label>
        <button class="bouton bouton-large" type="submit">Se connecter</button>
    </form>
    <p class="lien-bas">Pas encore de compte ? <a href="<?= url('inscription.php') ?>">S'inscrire</a></p>
</section>
<?php require 'includes/footer.php'; ?>
