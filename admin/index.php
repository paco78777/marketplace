<?php
// F6 — Tableau de bord de l'administrateur
require_once __DIR__ . '/inc.php';

$compter = fn(string $sql) => (int) db()->query($sql)->fetchColumn();
$stats = [
    'Étudiants inscrits'       => $compter("SELECT COUNT(*) FROM utilisateurs WHERE role = 'etudiant'"),
    'Annonces en ligne'        => $compter("SELECT COUNT(*) FROM annonces WHERE statut IN ('disponible', 'reserve')"),
    'Transactions conclues'    => $compter("SELECT COUNT(*) FROM annonces WHERE statut = 'conclu'"),
    'Messages échangés'        => $compter('SELECT COUNT(*) FROM messages'),
    'Signalements en attente'  => $compter("SELECT COUNT(*) FROM signalements WHERE statut = 'en_attente'"),
];

$par_type = db()->query('SELECT type, COUNT(*) AS total FROM annonces GROUP BY type')->fetchAll(PDO::FETCH_KEY_PAIR);
$max = max(1, ...array_values($par_type ?: [0]));

$derniers_inscrits = db()->query('SELECT prenom, nom, filiere, date_inscription FROM utilisateurs ORDER BY id DESC LIMIT 5')->fetchAll();
$dernieres_annonces = db()->query(
    'SELECT a.id, a.titre, a.type, u.prenom FROM annonces a JOIN utilisateurs u ON u.id = a.utilisateur_id ORDER BY a.date_publication DESC, a.id DESC LIMIT 5'
)->fetchAll();

$titre_page = 'Back-office';
require __DIR__ . '/../includes/header.php';
menu_admin('index.php');
?>
<h1>Tableau de bord</h1>
<div class="stats">
    <?php foreach ($stats as $nom => $valeur): ?>
        <div class="stat <?= $nom === 'Signalements en attente' && $valeur ? 'alerte-stat' : '' ?>">
            <strong><?= $valeur ?></strong><span><?= e($nom) ?></span>
        </div>
    <?php endforeach; ?>
</div>

<div class="grille-2 admin-blocs">
    <section class="bloc">
        <h2>Annonces par type</h2>
        <?php foreach (TYPES as $cle => $nom): $n = (int) ($par_type[$cle] ?? 0); ?>
            <div class="barre-ligne">
                <span><?= e($nom) ?></span>
                <div class="barre"><div class="barre-remplie badge-<?= $cle ?>" style="width: <?= round($n / $max * 100) ?>%"></div></div>
                <strong><?= $n ?></strong>
            </div>
        <?php endforeach; ?>
    </section>
    <section class="bloc">
        <h2>Dernières annonces</h2>
        <ul class="liste-simple">
            <?php foreach ($dernieres_annonces as $a): ?>
                <li><span class="badge badge-<?= e($a['type']) ?>"><?= e(TYPES[$a['type']]) ?></span>
                    <a href="<?= url('annonce.php?id=' . $a['id']) ?>"><?= e($a['titre']) ?></a> <small>par <?= e($a['prenom']) ?></small></li>
            <?php endforeach; ?>
        </ul>
        <h2>Derniers inscrits</h2>
        <ul class="liste-simple">
            <?php foreach ($derniers_inscrits as $u): ?>
                <li><?= e($u['prenom'] . ' ' . $u['nom']) ?> <small><?= e($u['filiere']) ?> · <?= date_fr($u['date_inscription']) ?></small></li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
