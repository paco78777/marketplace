<?php
// F4 — Messagerie interne : liste des conversations et fil de discussion
require_once 'includes/functions.php';
$moi = exiger_connexion();
$mon_id = (int) $moi['id'];

/** Renvoie la conversation si l'utilisateur y participe, sinon null. */
function conversation_de(int $conversation_id, int $utilisateur_id): ?array
{
    $req = db()->prepare(
        'SELECT cv.*, a.titre, a.type, a.statut, a.prix, a.negociable, a.periode_location, a.objet_souhaite
         FROM conversations cv JOIN annonces a ON a.id = cv.annonce_id
         WHERE cv.id = ? AND (cv.acheteur_id = ? OR cv.annonceur_id = ?)'
    );
    $req->execute([$conversation_id, $utilisateur_id, $utilisateur_id]);
    return $req->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $contenu = trim($_POST['contenu'] ?? '');
    if ($contenu === '' || mb_strlen($contenu) > 1000) {
        flash('erreur', 'Le message doit contenir entre 1 et 1000 caractères.');
        rediriger('messages.php' . (isset($_POST['conversation_id']) ? '?c=' . (int) $_POST['conversation_id'] : ''));
    }

    // Premier contact depuis une annonce : on crée la conversation (ou on reprend celle qui existe)
    if (($_POST['action'] ?? '') === 'demarrer') {
        $req = db()->prepare("SELECT * FROM annonces WHERE id = ? AND statut IN ('disponible', 'reserve')");
        $req->execute([(int) ($_POST['annonce_id'] ?? 0)]);
        $annonce = $req->fetch();
        if (!$annonce || (int) $annonce['utilisateur_id'] === $mon_id) {
            flash('erreur', 'Impossible de contacter cet annonceur.');
            rediriger('annonces.php');
        }
        $req = db()->prepare('SELECT id FROM conversations WHERE annonce_id = ? AND acheteur_id = ?');
        $req->execute([$annonce['id'], $mon_id]);
        $conversation_id = (int) $req->fetchColumn();
        if (!$conversation_id) {
            db()->prepare('INSERT INTO conversations (annonce_id, acheteur_id, annonceur_id, date_creation) VALUES (?, ?, ?, ?)')
                ->execute([$annonce['id'], $mon_id, $annonce['utilisateur_id'], maintenant()]);
            $conversation_id = (int) db()->lastInsertId();
        }
    } else {
        $conversation_id = (int) ($_POST['conversation_id'] ?? 0);
        if (!conversation_de($conversation_id, $mon_id)) {
            flash('erreur', 'Conversation introuvable.');
            rediriger('messages.php');
        }
    }

    db()->prepare('INSERT INTO messages (conversation_id, expediteur_id, contenu, date_envoi) VALUES (?, ?, ?, ?)')
        ->execute([$conversation_id, $mon_id, $contenu, maintenant()]);
    rediriger('messages.php?c=' . $conversation_id);
}

// Liste des conversations, la plus récente en premier
$req = db()->prepare(
    'SELECT cv.id, a.titre, a.id AS annonce_id,
            CASE WHEN cv.acheteur_id = ? THEN cv.annonceur_id ELSE cv.acheteur_id END AS autre_id,
            (SELECT contenu FROM messages m WHERE m.conversation_id = cv.id ORDER BY m.id DESC LIMIT 1) AS dernier,
            (SELECT MAX(date_envoi) FROM messages m WHERE m.conversation_id = cv.id) AS date_dernier,
            (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = cv.id AND m.lu = 0 AND m.expediteur_id <> ?) AS non_lus
     FROM conversations cv JOIN annonces a ON a.id = cv.annonce_id
     WHERE cv.acheteur_id = ? OR cv.annonceur_id = ?
     ORDER BY date_dernier DESC'
);
$req->execute([$mon_id, $mon_id, $mon_id, $mon_id]);
$conversations = $req->fetchAll();

$noms = [];
if ($conversations) {
    $ids = array_unique(array_column($conversations, 'autre_id'));
    $req = db()->prepare('SELECT id, prenom, nom, photo FROM utilisateurs WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
    $req->execute(array_values($ids));
    foreach ($req->fetchAll() as $u) {
        $noms[$u['id']] = $u;
    }
}

// Conversation ouverte
$actuelle = null;
$messages = [];
if (isset($_GET['c'])) {
    $actuelle = conversation_de((int) $_GET['c'], $mon_id);
    if ($actuelle) {
        // Les messages reçus deviennent "lus"
        db()->prepare('UPDATE messages SET lu = 1 WHERE conversation_id = ? AND expediteur_id <> ?')->execute([$actuelle['id'], $mon_id]);
        $req = db()->prepare('SELECT * FROM messages WHERE conversation_id = ? ORDER BY id');
        $req->execute([$actuelle['id']]);
        $messages = $req->fetchAll();
        $autre = $noms[$actuelle['acheteur_id'] == $mon_id ? $actuelle['annonceur_id'] : $actuelle['acheteur_id']] ?? null;
    }
}

$titre_page = 'Messages';
require 'includes/header.php';
?>
<h1>Messages</h1>
<div class="messagerie <?= $actuelle ? 'avec-fil' : '' ?>">
    <aside class="liste-conversations">
        <?php if (!$conversations): ?>
            <p class="vide">Aucune conversation. Contacte un annonceur depuis une annonce.</p>
        <?php endif; ?>
        <?php foreach ($conversations as $cv):
            $u = $noms[$cv['autre_id']] ?? ['prenom' => 'Utilisateur', 'nom' => '?', 'photo' => null]; ?>
            <a class="conversation <?= $actuelle && (int) $actuelle['id'] === (int) $cv['id'] ? 'actif' : '' ?>" href="<?= url('messages.php?c=' . $cv['id']) ?>">
                <?= avatar($u) ?>
                <span class="conversation-texte">
                    <strong><?= e($u['prenom'] . ' ' . mb_substr($u['nom'], 0, 1) . '.') ?></strong>
                    <small class="conversation-annonce"><?= e($cv['titre']) ?></small>
                    <small><?= e(mb_strimwidth((string) $cv['dernier'], 0, 45, '…')) ?></small>
                </span>
                <?php if ($cv['non_lus'] > 0 && !($actuelle && (int) $actuelle['id'] === (int) $cv['id'])): ?>
                    <span class="pastille"><?= (int) $cv['non_lus'] ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </aside>

    <section class="fil">
        <?php if (!$actuelle): ?>
            <p class="vide">Choisis une conversation.</p>
        <?php else: ?>
            <header class="fil-entete">
                <a href="<?= url('messages.php') ?>" class="retour" aria-label="Retour aux conversations">←</a>
                <?php if ($autre): ?><?= avatar($autre) ?><?php endif; ?>
                <div>
                    <strong><?= e(($autre['prenom'] ?? '') . ' ' . mb_substr($autre['nom'] ?? '', 0, 1) . '.') ?></strong>
                    <a href="<?= url('annonce.php?id=' . $actuelle['annonce_id']) ?>"><?= e($actuelle['titre']) ?></a>
                    <small><?= e(texte_prix($actuelle)) ?> · <?= e(libelle_statut($actuelle)) ?></small>
                </div>
            </header>
            <div class="fil-messages" id="fil-messages"
                 data-conversation="<?= (int) $actuelle['id'] ?>"
                 data-dernier="<?= $messages ? (int) end($messages)['id'] : 0 ?>"
                 data-api="<?= url('api/messages.php') ?>">
                <?php foreach ($messages as $m): ?>
                    <div class="bulle <?= (int) $m['expediteur_id'] === $mon_id ? 'moi' : '' ?>">
                        <p><?= nl2br(e($m['contenu'])) ?></p>
                        <small><?= heure_fr($m['date_envoi']) ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
            <form method="post" class="fil-saisie" id="form-message">
                <?= csrf_champ() ?>
                <input type="hidden" name="action" value="envoyer">
                <input type="hidden" name="conversation_id" value="<?= (int) $actuelle['id'] ?>">
                <textarea name="contenu" rows="2" placeholder="Écrire un message…" required maxlength="1000" aria-label="Message"></textarea>
                <button class="bouton" type="submit">Envoyer</button>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php require 'includes/footer.php'; ?>
