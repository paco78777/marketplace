<?php
// F4 — Petite API JSON utilisée par main.js pour la messagerie sans rechargement
//   GET  api/messages.php?c=ID&apres=ID  -> nouveaux messages d'une conversation
//   POST api/messages.php (csrf, conversation_id, contenu) -> envoie un message
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');

$moi = utilisateur();
if (!$moi) {
    http_response_code(401);
    exit(json_encode(['erreur' => 'Non connecté']));
}
$mon_id = (int) $moi['id'];

function participe(int $conversation_id, int $utilisateur_id): bool
{
    $req = db()->prepare('SELECT 1 FROM conversations WHERE id = ? AND (acheteur_id = ? OR annonceur_id = ?)');
    $req->execute([$conversation_id, $utilisateur_id, $utilisateur_id]);
    return (bool) $req->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit(json_encode(['erreur' => 'Jeton invalide']));
    }
    $cid = (int) ($_POST['conversation_id'] ?? 0);
    $contenu = trim($_POST['contenu'] ?? '');
    if (!participe($cid, $mon_id) || $contenu === '' || mb_strlen($contenu) > 1000) {
        http_response_code(400);
        exit(json_encode(['erreur' => 'Message invalide']));
    }
    db()->prepare('INSERT INTO messages (conversation_id, expediteur_id, contenu, date_envoi) VALUES (?, ?, ?, ?)')
        ->execute([$cid, $mon_id, $contenu, maintenant()]);
    exit(json_encode(['ok' => true]));
}

$cid = (int) ($_GET['c'] ?? 0);
$apres = (int) ($_GET['apres'] ?? 0);
if (!participe($cid, $mon_id)) {
    http_response_code(403);
    exit(json_encode(['erreur' => 'Accès refusé']));
}

db()->prepare('UPDATE messages SET lu = 1 WHERE conversation_id = ? AND expediteur_id <> ?')->execute([$cid, $mon_id]);
$req = db()->prepare('SELECT id, expediteur_id, contenu, date_envoi FROM messages WHERE conversation_id = ? AND id > ? ORDER BY id');
$req->execute([$cid, $apres]);

$resultat = [];
foreach ($req->fetchAll() as $m) {
    $resultat[] = [
        'id'      => (int) $m['id'],
        'moi'     => (int) $m['expediteur_id'] === $mon_id,
        'contenu' => $m['contenu'],           // le JavaScript l'insère en texte (pas en HTML)
        'heure'   => heure_fr($m['date_envoi']),
    ];
}
echo json_encode(['messages' => $resultat]);
