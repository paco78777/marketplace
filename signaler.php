<?php
// F5 — Signalement d'une annonce (traité ensuite dans le back-office)
require_once 'includes/functions.php';
$moi = exiger_connexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('annonces.php');
}
verifier_csrf();

$annonce_id = (int) ($_POST['annonce_id'] ?? 0);
$motifs = ['Arnaque ou fraude', 'Objet interdit', 'Contenu inapproprié', 'Fausse annonce', 'Autre'];
$motif = in_array($_POST['motif'] ?? '', $motifs, true) ? $_POST['motif'] : 'Autre';

$req = db()->prepare('SELECT 1 FROM annonces WHERE id = ?');
$req->execute([$annonce_id]);
if (!$req->fetchColumn()) {
    rediriger('annonces.php');
}

// Un seul signalement en attente par étudiant et par annonce
$req = db()->prepare("SELECT 1 FROM signalements WHERE annonce_id = ? AND utilisateur_id = ? AND statut = 'en_attente'");
$req->execute([$annonce_id, $moi['id']]);
if ($req->fetchColumn()) {
    flash('info', 'Tu as déjà signalé cette annonce. Elle sera examinée rapidement.');
} else {
    db()->prepare('INSERT INTO signalements (annonce_id, utilisateur_id, motif, date_signalement) VALUES (?, ?, ?, ?)')
        ->execute([$annonce_id, $moi['id'], $motif, maintenant()]);
    flash('succes', 'Merci, ton signalement a été transmis à l\'équipe de modération.');
}
rediriger('annonce.php?id=' . $annonce_id);
