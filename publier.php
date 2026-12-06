<?php
// F2 — Publier une annonce, ou modifier une annonce existante (publier.php?id=…)
require_once 'includes/functions.php';
$moi = exiger_connexion();

$categories = db()->query('SELECT * FROM categories ORDER BY nom')->fetchAll();
$ids_categories = array_map('intval', array_column($categories, 'id'));

$id = (int) ($_GET['id'] ?? 0);
$photos_existantes = [];
$v = [
    'type' => 'vente', 'titre' => '', 'categorie_id' => '', 'description' => '', 'etat' => 'bon',
    'prix' => '', 'negociable' => 0, 'periode_location' => 'jour', 'caution' => '', 'objet_souhaite' => '',
];

// Modification : on charge l'annonce et on vérifie qu'elle appartient bien à l'étudiant connecté
if ($id) {
    $req = db()->prepare('SELECT * FROM annonces WHERE id = ? AND utilisateur_id = ?');
    $req->execute([$id, $moi['id']]);
    $annonce = $req->fetch();
    if (!$annonce) {
        flash('erreur', "Cette annonce n'existe pas ou ne t'appartient pas.");
        rediriger('mes-annonces.php');
    }
    foreach ($v as $champ => $_) {
        $v[$champ] = $annonce[$champ] ?? $v[$champ];
    }
    $req = db()->prepare('SELECT * FROM photos WHERE annonce_id = ? ORDER BY id');
    $req->execute([$id]);
    $photos_existantes = $req->fetchAll();
}

$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    foreach (['type', 'titre', 'categorie_id', 'description', 'etat', 'prix', 'periode_location', 'caution', 'objet_souhaite'] as $champ) {
        $v[$champ] = trim($_POST[$champ] ?? '');
    }
    $v['negociable'] = isset($_POST['negociable']) ? 1 : 0;

    // --- Vérifications communes
    if (!array_key_exists($v['type'], TYPES)) $erreurs[] = 'Choisis un type d\'annonce.';
    if (mb_strlen($v['titre']) < 3 || mb_strlen($v['titre']) > 120) $erreurs[] = 'Le titre doit faire entre 3 et 120 caractères.';
    if (!in_array((int) $v['categorie_id'], $ids_categories, true)) $erreurs[] = 'Choisis une catégorie.';
    if (mb_strlen($v['description']) < 10) $erreurs[] = 'La description doit faire au moins 10 caractères.';
    if (!array_key_exists($v['etat'], ETATS)) $erreurs[] = "Choisis l'état de l'objet.";

    // --- Vérifications selon le type
    $prix = $v['prix'] === '' ? null : str_replace(',', '.', $v['prix']);
    $caution = $v['caution'] === '' ? null : str_replace(',', '.', $v['caution']);
    if ($prix !== null && (!is_numeric($prix) || $prix < 0)) $erreurs[] = 'Le prix doit être un nombre positif.';
    if ($caution !== null && (!is_numeric($caution) || $caution < 0)) $erreurs[] = 'La caution doit être un nombre positif.';

    switch ($v['type']) {
        case 'vente':
            if ($prix === null) $erreurs[] = 'Indique le prix de vente.';
            $periode = null; $caution = null; $objet = null;
            break;
        case 'location':
            if ($prix === null) $erreurs[] = 'Indique le prix de la location.';
            if (!array_key_exists($v['periode_location'], PERIODES)) $erreurs[] = 'Choisis la période de location.';
            $periode = $v['periode_location']; $objet = null; $v['negociable'] = 0;
            break;
        case 'echange':
            if ($v['objet_souhaite'] === '') $erreurs[] = 'Indique ce que tu veux recevoir en échange.';
            $prix = null; $periode = null; $caution = null; $objet = $v['objet_souhaite']; $v['negociable'] = 0;
            break;
        default: // recherche : le prix est le budget maximum, facultatif
            $periode = null; $caution = null; $objet = null; $v['negociable'] = 0;
    }

    // --- Photos
    $nouvelles = fichiers_multiples('photos');
    $a_supprimer = array_map('intval', $_POST['supprimer_photos'] ?? []);
    $restantes = count(array_filter($photos_existantes, fn($p) => !in_array((int) $p['id'], $a_supprimer, true)));
    if ($restantes + count($nouvelles) > PHOTO_MAX_NOMBRE) {
        $erreurs[] = 'Une annonce peut avoir ' . PHOTO_MAX_NOMBRE . ' photos au maximum.';
    }

    $chemins = [];
    if (!$erreurs) {
        try {
            foreach ($nouvelles as $f) {
                $chemins[] = enregistrer_image($f, 'annonces');
            }
        } catch (RuntimeException $ex) {
            foreach ($chemins as $c) supprimer_image($c); // on annule les photos déjà copiées
            $chemins = [];
            $erreurs[] = $ex->getMessage();
        }
    }

    if (!$erreurs) {
        $donnees = [$v['categorie_id'], $v['titre'], $v['description'], $v['type'], $prix, $v['negociable'], $periode, $caution, $objet, $v['etat']];
        if ($id) {
            $req = db()->prepare(
                'UPDATE annonces SET categorie_id = ?, titre = ?, description = ?, type = ?, prix = ?, negociable = ?,
                 periode_location = ?, caution = ?, objet_souhaite = ?, etat = ? WHERE id = ? AND utilisateur_id = ?'
            );
            $req->execute(array_merge($donnees, [$id, $moi['id']]));
            foreach ($photos_existantes as $p) {
                if (in_array((int) $p['id'], $a_supprimer, true)) {
                    db()->prepare('DELETE FROM photos WHERE id = ?')->execute([$p['id']]);
                    supprimer_image($p['chemin']);
                }
            }
        } else {
            $req = db()->prepare(
                'INSERT INTO annonces (categorie_id, titre, description, type, prix, negociable, periode_location, caution,
                 objet_souhaite, etat, utilisateur_id, date_publication) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $req->execute(array_merge($donnees, [$moi['id'], maintenant()]));
            $id = (int) db()->lastInsertId();
        }
        $req = db()->prepare('INSERT INTO photos (annonce_id, chemin) VALUES (?, ?)');
        foreach ($chemins as $c) {
            $req->execute([$id, $c]);
        }
        flash('succes', isset($annonce) ? 'Annonce modifiée.' : 'Ton annonce est en ligne !');
        rediriger('annonce.php?id=' . $id);
    }
}

$titre_page = $id ? "Modifier l'annonce" : 'Publier une annonce';
require 'includes/header.php';
?>
<section class="formulaire-carte large">
    <h1><?= e($titre_page) ?></h1>

    <?php if ($erreurs): ?>
        <div class="alerte alerte-erreur"><ul><?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" id="form-annonce">
        <?= csrf_champ() ?>

        <fieldset class="choix-type">
            <legend>Que veux-tu faire ?</legend>
            <?php
            $explications = ['vente' => 'Vendre un objet', 'location' => 'Louer un objet', 'echange' => 'Échanger un objet', 'recherche' => 'Chercher un objet'];
            foreach (TYPES as $cle => $nom): ?>
                <label class="type-option">
                    <input type="radio" name="type" value="<?= $cle ?>" <?= $v['type'] === $cle ? 'checked' : '' ?>>
                    <span><?= icone(['vente' => 'tag', 'location' => 'cle', 'echange' => 'echange', 'recherche' => 'loupe-plus'][$cle], 'icone grande') ?><strong><?= e($nom) ?></strong><small><?= e($explications[$cle]) ?></small></span>
                </label>
            <?php endforeach; ?>
        </fieldset>

        <label>Titre <input type="text" name="titre" value="<?= e($v['titre']) ?>" required maxlength="120" placeholder="ex. Calculatrice Casio fx-991"></label>

        <div class="grille-2">
            <label>Catégorie
                <select name="categorie_id" required>
                    <option value="">Choisir…</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (int) $v['categorie_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>État de l'objet
                <select name="etat">
                    <?php foreach (ETATS as $cle => $nom): ?>
                        <option value="<?= $cle ?>" <?= $v['etat'] === $cle ? 'selected' : '' ?>><?= e($nom) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <!-- Champs qui changent selon le type (affichés/masqués par main.js) -->
        <div class="champs-type" data-types="vente location recherche">
            <label><span data-libelle-vente>Prix (TND)</span><span data-libelle-location>Prix de la location (TND)</span><span data-libelle-recherche>Budget maximum (TND, facultatif)</span>
                <input type="text" inputmode="decimal" name="prix" value="<?= e($v['prix']) ?>">
            </label>
        </div>
        <div class="champs-type" data-types="vente">
            <label class="case"><input type="checkbox" name="negociable" <?= $v['negociable'] ? 'checked' : '' ?>> Prix négociable</label>
        </div>
        <div class="champs-type grille-2" data-types="location">
            <label>Par
                <select name="periode_location">
                    <?php foreach (PERIODES as $cle => $nom): ?>
                        <option value="<?= $cle ?>" <?= $v['periode_location'] === $cle ? 'selected' : '' ?>><?= e($nom) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Caution (TND, facultatif) <input type="text" inputmode="decimal" name="caution" value="<?= e($v['caution']) ?>"></label>
        </div>
        <div class="champs-type" data-types="echange">
            <label>Objet souhaité en échange <input type="text" name="objet_souhaite" value="<?= e($v['objet_souhaite']) ?>" maxlength="255" placeholder="ex. Ballon de foot"></label>
        </div>

        <label>Description <textarea name="description" rows="5" required><?= e($v['description']) ?></textarea></label>

        <?php if ($photos_existantes): ?>
            <fieldset>
                <legend>Photos actuelles (coche celles à supprimer)</legend>
                <div class="apercu-photos">
                    <?php foreach ($photos_existantes as $p): ?>
                        <label class="photo-existante">
                            <img src="<?= e(url('uploads/' . $p['chemin'])) ?>" alt="">
                            <span><input type="checkbox" name="supprimer_photos[]" value="<?= $p['id'] ?>"> Supprimer</span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
        <?php endif; ?>

        <label>Ajouter des photos <small>(JPG, PNG ou WEBP, 2 Mo max., <?= PHOTO_MAX_NOMBRE ?> au total)</small>
            <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple id="champ-photos">
        </label>
        <div class="apercu-photos" id="apercu-photos"></div>

        <button class="bouton bouton-large" type="submit"><?= $id ? 'Enregistrer les modifications' : 'Publier l\'annonce' ?></button>
    </form>
</section>
<?php require 'includes/footer.php'; ?>
