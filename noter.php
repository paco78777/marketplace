<?php
// Avis : après une transaction conclue, l'acheteur et le vendeur peuvent se noter (1 à 5 étoiles)
require_once 'includes/functions.php';
$moi = exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('index.php');
}
verifier_csrf();

$annonce_id = (int) ($_POST['annonce_id'] ?? 0);
$note = (int) ($_POST['note'] ?? 0);
$commentaire = trim($_POST['commentaire'] ?? '');

$req = db()->prepare("SELECT * FROM annonces WHERE id = ? AND statut = 'conclu' AND acheteur_id IS NOT NULL");
$req->execute([$annonce_id]);
$annonce = $req->fetch();

// Seuls le vendeur et l'acheteur de cette transaction peuvent noter, et chacun note l'autre
$cible = null;
if ($annonce && (int) $annonce['utilisateur_id'] === (int) $moi['id']) {
    $cible = (int) $annonce['acheteur_id'];
} elseif ($annonce && (int) $annonce['acheteur_id'] === (int) $moi['id']) {
    $cible = (int) $annonce['utilisateur_id'];
}

if ($cible === null) {
    flash('erreur', 'Tu ne peux pas noter cette transaction.');
} elseif ($note < 1 || $note > 5) {
    flash('erreur', 'Choisis une note entre 1 et 5 étoiles.');
} elseif (mb_strlen($commentaire) > 500) {
    flash('erreur', 'Le commentaire doit faire 500 caractères au maximum.');
} else {
    $req = db()->prepare('SELECT 1 FROM avis WHERE annonce_id = ? AND auteur_id = ?');
    $req->execute([$annonce_id, $moi['id']]);
    if ($req->fetchColumn()) {
        flash('info', 'Tu as déjà noté cette transaction.');
    } else {
        db()->prepare('INSERT INTO avis (annonce_id, auteur_id, cible_id, note, commentaire, date_avis) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$annonce_id, $moi['id'], $cible, $note, $commentaire ?: null, maintenant()]);
        flash('succes', 'Merci pour ton avis !');
    }
}
rediriger('annonce.php?id=' . $annonce_id);
