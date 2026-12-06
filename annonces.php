<?php
// F3 — Liste des annonces : recherche, filtres, tri et pagination
require_once 'includes/functions.php';

$categories = db()->query('SELECT * FROM categories ORDER BY nom')->fetchAll();

// Lecture des filtres dans l'adresse (méthode GET)
$q         = trim($_GET['q'] ?? '');
$type      = array_key_exists($_GET['type'] ?? '', TYPES) ? $_GET['type'] : '';
$categorie = (int) ($_GET['categorie'] ?? 0);
$etat      = array_key_exists($_GET['etat'] ?? '', ETATS) ? $_GET['etat'] : '';
$prix_min  = is_numeric($_GET['prix_min'] ?? '') ? (float) $_GET['prix_min'] : null;
$prix_max  = is_numeric($_GET['prix_max'] ?? '') ? (float) $_GET['prix_max'] : null;
$tris = [
    'recent'     => 'a.date_publication DESC, a.id DESC',
    'prix_asc'   => 'a.prix IS NULL, a.prix ASC',
    'prix_desc'  => 'a.prix DESC',
];
$tri = array_key_exists($_GET['tri'] ?? '', $tris) ? $_GET['tri'] : 'recent';
$page = max(1, (int) ($_GET['page'] ?? 1));

// Construction de la requête : chaque filtre ajoute une condition et un paramètre
$conditions = ["a.statut IN ('disponible', 'reserve')", "u.statut = 'actif'"];
$params = [];
if ($q !== '') {
    $conditions[] = '(a.titre LIKE ? OR a.description LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($type !== '')      { $conditions[] = 'a.type = ?';          $params[] = $type; }
if ($categorie > 0)    { $conditions[] = 'a.categorie_id = ?';  $params[] = $categorie; }
if ($etat !== '')      { $conditions[] = 'a.etat = ?';          $params[] = $etat; }
if ($prix_min !== null){ $conditions[] = 'a.prix >= ?';         $params[] = $prix_min; }
if ($prix_max !== null){ $conditions[] = 'a.prix <= ?';         $params[] = $prix_max; }

$from = 'FROM annonces a
         JOIN categories c ON c.id = a.categorie_id
         JOIN utilisateurs u ON u.id = a.utilisateur_id
         WHERE ' . implode(' AND ', $conditions);

$req = db()->prepare("SELECT COUNT(*) $from");
$req->execute($params);
$total = (int) $req->fetchColumn();
$nb_pages = max(1, (int) ceil($total / ANNONCES_PAR_PAGE));
$page = min($page, $nb_pages);
$offset = ($page - 1) * ANNONCES_PAR_PAGE;

// LIMIT et OFFSET sont des entiers calculés par le script : on peut les écrire directement
$req = db()->prepare("SELECT a.*, c.nom AS categorie $from ORDER BY {$tris[$tri]} LIMIT " . ANNONCES_PAR_PAGE . " OFFSET $offset");
$req->execute($params);
$annonces = $req->fetchAll();

/** Garde les filtres actuels en changeant seulement certains paramètres. */
function lien_filtre(array $changements): string
{
    $p = array_merge($_GET, $changements);
    $p = array_filter($p, fn($val) => $val !== '' && $val !== null);
    return url('annonces.php' . ($p ? '?' . http_build_query($p) : ''));
}

$titre_page = $q !== '' ? 'Recherche « ' . $q . ' »' : 'Annonces';
$description_page = 'Toutes les annonces de vente, location, échange et recherche entre étudiants.';
require 'includes/header.php';
?>
<div class="liste-grille">
    <aside class="filtres">
        <button class="filtres-bouton" type="button" aria-expanded="false">Filtres</button>
        <form method="get" class="filtres-form">
            <h2>Filtres</h2>
            <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
            <label>Type
                <select name="type">
                    <option value="">Tous</option>
                    <?php foreach (TYPES as $cle => $nom): ?>
                        <option value="<?= $cle ?>" <?= $type === $cle ? 'selected' : '' ?>><?= e($nom) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Catégorie
                <select name="categorie">
                    <option value="">Toutes</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $categorie === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <fieldset>
                <legend>Prix (TND)</legend>
                <div class="grille-2">
                    <input type="number" name="prix_min" min="0" step="0.5" placeholder="Min" value="<?= e($_GET['prix_min'] ?? '') ?>" aria-label="Prix minimum">
                    <input type="number" name="prix_max" min="0" step="0.5" placeholder="Max" value="<?= e($_GET['prix_max'] ?? '') ?>" aria-label="Prix maximum">
                </div>
            </fieldset>
            <label>État
                <select name="etat">
                    <option value="">Tous</option>
                    <?php foreach (ETATS as $cle => $nom): ?>
                        <option value="<?= $cle ?>" <?= $etat === $cle ? 'selected' : '' ?>><?= e($nom) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <input type="hidden" name="tri" value="<?= e($tri) ?>">
            <button class="bouton bouton-large" type="submit">Appliquer</button>
            <a class="lien-discret" href="<?= url('annonces.php') ?>">Réinitialiser</a>
        </form>
    </aside>

    <section>
        <div class="titre-ligne">
            <h1><?= $q !== '' ? 'Résultats pour « ' . e($q) . ' »' : 'Annonces' ?> <small>(<?= $total ?>)</small></h1>
            <form method="get" class="tri">
                <?php foreach ($_GET as $cle => $val): if ($cle !== 'tri' && $cle !== 'page' && is_string($val)): ?>
                    <input type="hidden" name="<?= e($cle) ?>" value="<?= e($val) ?>">
                <?php endif; endforeach; ?>
                <label>Trier :
                    <select name="tri" class="auto-submit">
                        <option value="recent" <?= $tri === 'recent' ? 'selected' : '' ?>>Plus récentes</option>
                        <option value="prix_asc" <?= $tri === 'prix_asc' ? 'selected' : '' ?>>Prix croissant</option>
                        <option value="prix_desc" <?= $tri === 'prix_desc' ? 'selected' : '' ?>>Prix décroissant</option>
                    </select>
                </label>
                <noscript><button class="bouton" type="submit">OK</button></noscript>
            </form>
        </div>

        <?php if ($annonces): ?>
            <div class="grille-cartes">
                <?php foreach ($annonces as $a) echo carte_annonce($a); ?>
            </div>
            <?php if ($page < $nb_pages): ?>
                <div class="charger-plus">
                    <a class="bouton bouton-secondaire" href="<?= lien_filtre(['page' => $page + 1]) ?>" data-charger-plus>
                        Afficher plus d'annonces <small>(<?= $total - $offset - count($annonces) ?> restantes)</small>
                    </a>
                </div>
            <?php endif; ?>
            <?php if ($nb_pages > 1): ?>
                <nav class="pagination" aria-label="Pages">
                    <?php for ($i = 1; $i <= $nb_pages; $i++): ?>
                        <a href="<?= lien_filtre(['page' => $i]) ?>" class="<?= $i === $page ? 'actif' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <p class="vide">Aucune annonce ne correspond à ta recherche.</p>
        <?php endif; ?>
    </section>
</div>
<?php require 'includes/footer.php'; ?>
