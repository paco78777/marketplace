<?php
// =====================================================================
//  Fonctions utilitaires communes à toutes les pages
// =====================================================================
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/icones.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---------------------------------------------------------------------
// Affichage et navigation
// ---------------------------------------------------------------------

/** Échappe un texte avant de l'afficher (protection contre les failles XSS). */
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

/** Construit une adresse du site : url('annonces.php') -> /dealcampus/annonces.php */
function url(string $chemin = ''): string
{
    return BASE_URL . '/' . ltrim($chemin, '/');
}

function rediriger(string $chemin): void
{
    header('Location: ' . url($chemin));
    exit;
}

/** Date et heure actuelles au format SQL. */
function maintenant(): string
{
    return date('Y-m-d H:i:s');
}

function date_fr(string $date): string
{
    return date('d/m/Y', strtotime($date));
}

function heure_fr(string $date): string
{
    $jour = date('Y-m-d', strtotime($date)) === date('Y-m-d') ? "aujourd'hui" : date('d/m', strtotime($date));
    return $jour . ' à ' . date('H:i', strtotime($date));
}

// ---------------------------------------------------------------------
// Messages flash (affichés une seule fois après une redirection)
// ---------------------------------------------------------------------
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function lire_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// ---------------------------------------------------------------------
// Utilisateur connecté et droits d'accès
// ---------------------------------------------------------------------

/** Renvoie l'utilisateur connecté (relu en base à chaque page) ou null. */
function utilisateur(): ?array
{
    static $utilisateur = false;
    if ($utilisateur === false) {
        $utilisateur = null;
        if (!empty($_SESSION['utilisateur_id'])) {
            $req = db()->prepare('SELECT * FROM utilisateurs WHERE id = ?');
            $req->execute([$_SESSION['utilisateur_id']]);
            $u = $req->fetch();
            // Un compte supprimé ou bloqué est déconnecté immédiatement
            if ($u && $u['statut'] === 'actif') {
                $utilisateur = $u;
            } else {
                unset($_SESSION['utilisateur_id']);
            }
        }
    }
    return $utilisateur;
}

function est_admin(): bool
{
    $u = utilisateur();
    return $u !== null && $u['role'] === 'admin';
}

/** À appeler en haut des pages réservées aux membres. */
function exiger_connexion(): array
{
    $u = utilisateur();
    if ($u === null) {
        flash('info', 'Connecte-toi pour accéder à cette page.');
        $_SESSION['apres_connexion'] = $_SERVER['REQUEST_URI'] ?? '';
        rediriger('connexion.php');
    }
    return $u;
}

/** À appeler en haut des pages du back-office. */
function exiger_admin(): array
{
    $u = exiger_connexion();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        exit('Accès réservé aux administrateurs.');
    }
    return $u;
}

// ---------------------------------------------------------------------
// Protection CSRF des formulaires
// ---------------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Champ caché à mettre dans chaque formulaire POST. */
function csrf_champ(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

/** Vérifie le jeton d'un formulaire POST, sinon arrête la page. */
function verifier_csrf(): void
{
    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Formulaire expiré. Recharge la page et réessaie.');
    }
}

// ---------------------------------------------------------------------
// Libellés affichés
// ---------------------------------------------------------------------
const TYPES = [
    'vente'     => 'Vente',
    'location'  => 'Location',
    'echange'   => 'Échange',
    'recherche' => 'Recherche',
];

const ETATS = [
    'neuf'     => 'Neuf',
    'tres_bon' => 'Très bon état',
    'bon'      => 'Bon état',
    'use'      => 'Usé',
];

const PERIODES = ['jour' => 'jour', 'semaine' => 'semaine', 'mois' => 'mois'];

function libelle_statut(array $annonce): string
{
    if ($annonce['statut'] === 'conclu') {
        return ['vente' => 'Vendu', 'location' => 'Loué', 'echange' => 'Échangé', 'recherche' => 'Trouvé'][$annonce['type']];
    }
    return ['disponible' => 'Disponible', 'reserve' => 'Réservé', 'masque' => 'Masqué par la modération'][$annonce['statut']];
}

function format_tnd(?string $montant): string
{
    // Les dinars s'écrivent avec 3 décimales, on simplifie quand elles valent 0
    $m = (float) $montant;
    return (floor($m) == $m ? number_format($m, 0, ',', ' ') : number_format($m, 2, ',', ' ')) . ' TND';
}

/** Texte du prix selon le type d'annonce. */
function texte_prix(array $a): string
{
    switch ($a['type']) {
        case 'vente':
            return format_tnd($a['prix']) . ($a['negociable'] ? ' · négociable' : '');
        case 'location':
            return format_tnd($a['prix']) . ' / ' . $a['periode_location'];
        case 'echange':
            return 'Contre : ' . $a['objet_souhaite'];
        case 'recherche':
            return $a['prix'] !== null ? 'Budget max : ' . format_tnd($a['prix']) : 'Budget à discuter';
    }
    return '';
}

// ---------------------------------------------------------------------
// Photos
// ---------------------------------------------------------------------

/** Adresse de la première photo d'une annonce, ou null. */
function photo_principale(int $annonce_id): ?string
{
    $req = db()->prepare('SELECT chemin FROM photos WHERE annonce_id = ? ORDER BY id LIMIT 1');
    $req->execute([$annonce_id]);
    $chemin = $req->fetchColumn();
    return $chemin ? url('uploads/' . $chemin) : null;
}

function photo_profil(?array $u): ?string
{
    return !empty($u['photo']) ? url('uploads/' . $u['photo']) : null;
}

/**
 * Vérifie et enregistre une image envoyée.
 * $fichier : un élément de $_FILES (name, tmp_name, size, error).
 * Renvoie le chemin relatif au dossier uploads, ou lève une exception avec un message lisible.
 */
function enregistrer_image(array $fichier, string $sous_dossier): string
{
    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("L'envoi d'une photo a échoué.");
    }
    if ($fichier['size'] > PHOTO_MAX_TAILLE) {
        throw new RuntimeException('Chaque photo doit faire 2 Mo maximum.');
    }
    // On vérifie le vrai type du fichier, pas seulement son extension
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
    if (!isset($types[$mime])) {
        throw new RuntimeException('Seules les photos JPG, PNG ou WEBP sont acceptées.');
    }
    $nom = $sous_dossier . '/' . bin2hex(random_bytes(12)) . '.' . $types[$mime];
    if (!move_uploaded_file($fichier['tmp_name'], UPLOAD_DIR . '/' . $nom)) {
        throw new RuntimeException("Impossible d'enregistrer la photo.");
    }
    return $nom;
}

function supprimer_image(?string $chemin): void
{
    if ($chemin && is_file(UPLOAD_DIR . '/' . $chemin)) {
        unlink(UPLOAD_DIR . '/' . $chemin);
    }
}

/** Transforme $_FILES['photos'] (envoi multiple) en liste de fichiers. */
function fichiers_multiples(string $champ): array
{
    $liste = [];
    if (empty($_FILES[$champ]['name']) || !is_array($_FILES[$champ]['name'])) {
        return $liste;
    }
    foreach ($_FILES[$champ]['name'] as $i => $nom) {
        if ($_FILES[$champ]['error'][$i] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $liste[] = [
            'name'     => $nom,
            'tmp_name' => $_FILES[$champ]['tmp_name'][$i],
            'size'     => $_FILES[$champ]['size'][$i],
            'error'    => $_FILES[$champ]['error'][$i],
        ];
    }
    return $liste;
}

// ---------------------------------------------------------------------
// Messagerie et favoris
// ---------------------------------------------------------------------
function nb_messages_non_lus(int $utilisateur_id): int
{
    $req = db()->prepare(
        'SELECT COUNT(*) FROM messages m
         JOIN conversations c ON c.id = m.conversation_id
         WHERE m.lu = 0 AND m.expediteur_id <> ?
           AND (c.acheteur_id = ? OR c.annonceur_id = ?)'
    );
    $req->execute([$utilisateur_id, $utilisateur_id, $utilisateur_id]);
    return (int) $req->fetchColumn();
}

function est_favori(int $utilisateur_id, int $annonce_id): bool
{
    $req = db()->prepare('SELECT 1 FROM favoris WHERE utilisateur_id = ? AND annonce_id = ?');
    $req->execute([$utilisateur_id, $annonce_id]);
    return (bool) $req->fetchColumn();
}

function nb_favoris(int $utilisateur_id): int
{
    $req = db()->prepare('SELECT COUNT(*) FROM favoris WHERE utilisateur_id = ?');
    $req->execute([$utilisateur_id]);
    return (int) $req->fetchColumn();
}

/** « il y a 3 h », « hier », « le 12/11 »… */
function temps_relatif(string $date): string
{
    $ecart = time() - strtotime($date);
    if ($ecart < 60) return "à l'instant";
    if ($ecart < 3600) return 'il y a ' . floor($ecart / 60) . ' min';
    if ($ecart < 86400) return 'il y a ' . floor($ecart / 3600) . ' h';
    if ($ecart < 172800) return 'hier';
    if ($ecart < 604800) return 'il y a ' . floor($ecart / 86400) . ' jours';
    return 'le ' . date('d/m', strtotime($date));
}

/** Affiche une carte d'annonce (utilisée sur l'accueil, la liste, les favoris...). */
function carte_annonce(array $a): string
{
    $photo = photo_principale((int) $a['id']);
    $image = $photo
        ? '<img src="' . e($photo) . '" alt="' . e($a['titre']) . '" loading="lazy">'
        : '<div class="sans-photo">' . icone_categorie($a['categorie'] ?? '') . '</div>';
    $statut = $a['statut'] !== 'disponible'
        ? '<span class="statut statut-' . e($a['statut']) . '">' . e(libelle_statut($a)) . '</span>' : '';
    return '<a class="carte" href="' . url('annonce.php?id=' . (int) $a['id']) . '">'
        . '<div class="carte-image">' . $image
        . '<span class="badge badge-' . e($a['type']) . '">' . e(TYPES[$a['type']]) . '</span>' . $statut . '</div>'
        . '<div class="carte-corps">'
        . '<p class="carte-categorie">' . e($a['categorie'] ?? '') . '</p>'
        . '<h3>' . e($a['titre']) . '</h3>'
        . '<p class="prix">' . e(texte_prix($a)) . '</p>'
        . '<p class="meta">' . icone('horloge', 'icone mini') . ' ' . e(temps_relatif($a['date_publication'])) . '</p>'
        . '</div></a>';
}

// ---------------------------------------------------------------------
// Réputation : note moyenne, nombre d'avis et de transactions
// ---------------------------------------------------------------------

/** Renvoie ['moyenne' => float|null, 'nb_avis' => int, 'transactions' => int] pour un utilisateur. */
function reputation(int $utilisateur_id): array
{
    static $cache = [];
    if (!isset($cache[$utilisateur_id])) {
        $req = db()->prepare('SELECT AVG(note), COUNT(*) FROM avis WHERE cible_id = ?');
        $req->execute([$utilisateur_id]);
        [$moyenne, $nb] = $req->fetch(PDO::FETCH_NUM);
        // Une transaction = une annonce conclue, comme vendeur ou comme acheteur
        $req = db()->prepare("SELECT COUNT(*) FROM annonces WHERE statut = 'conclu' AND (utilisateur_id = ? OR acheteur_id = ?)");
        $req->execute([$utilisateur_id, $utilisateur_id]);
        $cache[$utilisateur_id] = [
            'moyenne'      => $moyenne !== null ? round((float) $moyenne, 1) : null,
            'nb_avis'      => (int) $nb,
            'transactions' => (int) $req->fetchColumn(),
        ];
    }
    return $cache[$utilisateur_id];
}

/** Cinq étoiles remplies selon la note (ex. 4,5 -> quatre étoiles et demie). */
function etoiles(?float $note, string $classe = ''): string
{
    $note = $note ?? 0;
    return '<span class="etoiles ' . $classe . '" style="--note: ' . $note . '" role="img" aria-label="Note : '
        . number_format($note, 1, ',', '') . ' sur 5"></span>';
}

/** Ligne courte : ★★★★½ 4,6 (12 avis) · 15 transactions */
function ligne_reputation(int $utilisateur_id): string
{
    $r = reputation($utilisateur_id);
    $transactions = $r['transactions'] . ' transaction' . ($r['transactions'] > 1 ? 's' : '');
    if ($r['nb_avis'] === 0) {
        return '<span class="reputation"><span class="nouveau">Nouveau membre</span> · ' . $transactions . '</span>';
    }
    return '<span class="reputation">' . etoiles($r['moyenne']) . ' <strong>' . number_format($r['moyenne'], 1, ',', '')
        . '</strong> <small>(' . $r['nb_avis'] . ' avis) · ' . $transactions . '</small></span>';
}

/** Avatar : la photo de profil, sinon l'initiale. */
function avatar(array $u, string $classe = ''): string
{
    if (!empty($u['photo'])) {
        return '<img class="avatar ' . $classe . '" src="' . e(url('uploads/' . $u['photo'])) . '" alt="">';
    }
    return '<span class="avatar ' . $classe . '">' . e(mb_substr($u['prenom'] ?? '?', 0, 1)) . '</span>';
}
