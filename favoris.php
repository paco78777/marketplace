<?php
// F5 — Favoris : ajout/retrait (POST) et liste (GET)
require_once 'includes/functions.php';
$moi = exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $annonce_id = (int) ($_POST['annonce_id'] ?? 0);
    if (est_favori((int) $moi['id'], $annonce_id)) {
        db()->prepare('DELETE FROM favoris WHERE utilisateur_id = ? AND annonce_id = ?')->execute([$moi['id'], $annonce_id]);
        flash('info', 'Annonce retirée de tes favoris.');
    } else {
        $req = db()->prepare('SELECT 1 FROM annonces WHERE id = ?');
        $req->execute([$annonce_id]);
        if ($req->fetchColumn()) {
            db()->prepare('INSERT INTO favoris (utilisateur_id, annonce_id, date_ajout) VALUES (?, ?, ?)')
                ->execute([$moi['id'], $annonce_id, maintenant()]);
            flash('succes', 'Annonce ajoutée à tes favoris.');
        }
    }
    rediriger('annonce.php?id=' . $annonce_id);
}

$req = db()->prepare(
    "SELECT a.*, c.nom AS categorie FROM favoris f
     JOIN annonces a ON a.id = f.annonce_id
     JOIN categories c ON c.id = a.categorie_id
     WHERE f.utilisateur_id = ? AND a.statut <> 'masque'
     ORDER BY f.date_ajout DESC"
);
$req->execute([$moi['id']]);
$annonces = $req->fetchAll();

$titre_page = 'Mes favoris';
require 'includes/header.php';
?>
<h1>Mes favoris <small>(<?= count($annonces) ?>)</small></h1>
<?php if ($annonces): ?>
    <div class="grille-cartes">
        <?php foreach ($annonces as $a) echo carte_annonce($a); ?>
    </div>
<?php else: ?>
    <p class="vide">Aucun favori. Clique sur « Ajouter aux favoris » sur une annonce pour la retrouver ici.</p>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
