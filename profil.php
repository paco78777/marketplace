<?php
// F1 — Modification du profil, de la photo et du mot de passe
require_once 'includes/functions.php';
$moi = exiger_connexion();

$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();

    if (($_POST['action'] ?? '') === 'profil') {
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $filiere = trim($_POST['filiere'] ?? '');
        $tel = trim($_POST['telephone'] ?? '');

        if ($nom === '' || $prenom === '' || $filiere === '') $erreurs[] = 'Nom, prénom et filière sont obligatoires.';
        if ($tel !== '' && !preg_match('/^[0-9 +]{8,15}$/', $tel)) $erreurs[] = 'Le numéro de téléphone n\'est pas valide.';

        $photo = $moi['photo'];
        if (!$erreurs && !empty($_FILES['photo']['name'])) {
            try {
                $photo = enregistrer_image($_FILES['photo'], 'profils');
                supprimer_image($moi['photo']);
            } catch (RuntimeException $ex) {
                $erreurs[] = $ex->getMessage();
            }
        }

        if (!$erreurs) {
            $req = db()->prepare('UPDATE utilisateurs SET nom = ?, prenom = ?, filiere = ?, telephone = ?, photo = ? WHERE id = ?');
            $req->execute([$nom, $prenom, $filiere, $tel ?: null, $photo, $moi['id']]);
            flash('succes', 'Profil mis à jour.');
            rediriger('profil.php');
        }
    }

    if (($_POST['action'] ?? '') === 'mot_de_passe') {
        if (!password_verify($_POST['actuel'] ?? '', $moi['mot_de_passe'])) {
            $erreurs[] = 'Le mot de passe actuel est incorrect.';
        } elseif (strlen($_POST['nouveau'] ?? '') < 8) {
            $erreurs[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        } elseif ($_POST['nouveau'] !== ($_POST['confirmation'] ?? '')) {
            $erreurs[] = 'Les deux nouveaux mots de passe ne sont pas identiques.';
        } else {
            $req = db()->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?');
            $req->execute([password_hash($_POST['nouveau'], PASSWORD_DEFAULT), $moi['id']]);
            flash('succes', 'Mot de passe modifié.');
            rediriger('profil.php');
        }
    }
}

$titre_page = 'Mon profil';
require 'includes/header.php';
$photo = photo_profil($moi);
?>
<h1>Mon profil</h1>
<?php if ($erreurs): ?>
    <div class="alerte alerte-erreur"><ul><?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="profil-grille">
    <section class="formulaire-carte">
        <h2>Mes informations</h2>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_champ() ?>
            <input type="hidden" name="action" value="profil">
            <div class="avatar-ligne">
                <?php if ($photo): ?>
                    <img class="avatar grand" src="<?= e($photo) ?>" alt="Ma photo de profil">
                <?php else: ?>
                    <span class="avatar grand"><?= e(mb_substr($moi['prenom'], 0, 1)) ?></span>
                <?php endif; ?>
                <label>Photo de profil <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
            </div>
            <div class="grille-2">
                <label>Prénom <input type="text" name="prenom" value="<?= e($moi['prenom']) ?>" required maxlength="60"></label>
                <label>Nom <input type="text" name="nom" value="<?= e($moi['nom']) ?>" required maxlength="60"></label>
            </div>
            <label>E-mail <input type="email" value="<?= e($moi['email']) ?>" disabled></label>
            <div class="grille-2">
                <label>Filière <input type="text" name="filiere" value="<?= e($moi['filiere']) ?>" required maxlength="80"></label>
                <label>Téléphone <input type="tel" name="telephone" value="<?= e($moi['telephone']) ?>" maxlength="15"></label>
            </div>
            <button class="bouton" type="submit">Enregistrer</button>
        </form>
    </section>

    <section class="formulaire-carte">
        <h2>Changer de mot de passe</h2>
        <form method="post">
            <?= csrf_champ() ?>
            <input type="hidden" name="action" value="mot_de_passe">
            <label>Mot de passe actuel <input type="password" name="actuel" required></label>
            <label>Nouveau mot de passe <input type="password" name="nouveau" required minlength="8"></label>
            <label>Confirmation <input type="password" name="confirmation" required minlength="8"></label>
            <button class="bouton bouton-secondaire" type="submit">Modifier le mot de passe</button>
        </form>
        <p class="meta">Membre depuis le <?= date_fr($moi['date_inscription']) ?> ·
            <a href="<?= url('utilisateur.php?id=' . $moi['id']) ?>">Voir mon profil public</a></p>
    </section>
</div>
<?php require 'includes/footer.php'; ?>
