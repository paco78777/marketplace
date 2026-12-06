</main>

<section class="bandeau-confiance">
    <div class="conteneur confiance-grille">
        <div><?= icone('etudiants', 'icone grande') ?><p><strong>100 % étudiants</strong><small>Inscription avec l'e-mail universitaire</small></p></div>
        <div><?= icone('portefeuille', 'icone grande') ?><p><strong>Paiement en main propre</strong><small>Aucun frais, aucune carte bancaire</small></p></div>
        <div><?= icone('message', 'icone grande') ?><p><strong>Messagerie intégrée</strong><small>Ton numéro reste privé</small></p></div>
        <div><?= icone('bouclier', 'icone grande') ?><p><strong>Annonces modérées</strong><small>Signale tout abus en un clic</small></p></div>
    </div>
</section>

<footer class="pied">
    <div class="conteneur pied-grille">
        <div class="pied-marque">
            <a href="<?= url('index.php') ?>" class="logo logo-clair">
                <img src="<?= url('assets/img/logo.svg') ?>" alt="" width="40" height="40">
                <span><strong>DealCampus</strong><small>Marketplace étudiante</small></span>
            </a>
            <p>Achète, vends, loue et échange tout ce dont tu as besoin pour tes études, directement entre étudiants de l'université.</p>
            <p class="pied-contact"><?= icone('mail') ?> contact@dealcampus.tn</p>
        </div>
        <div>
            <h3>Explorer</h3>
            <a href="<?= url('annonces.php') ?>">Toutes les annonces</a>
            <a href="<?= url('annonces.php?type=vente') ?>">Ventes</a>
            <a href="<?= url('annonces.php?type=location') ?>">Locations</a>
            <a href="<?= url('annonces.php?type=echange') ?>">Échanges</a>
            <a href="<?= url('annonces.php?type=recherche') ?>">Recherches</a>
        </div>
        <div>
            <h3>Mon compte</h3>
            <?php if (utilisateur()): ?>
                <a href="<?= url('publier.php') ?>">Publier une annonce</a>
                <a href="<?= url('mes-annonces.php') ?>">Mes annonces</a>
                <a href="<?= url('messages.php') ?>">Mes messages</a>
                <a href="<?= url('favoris.php') ?>">Mes favoris</a>
            <?php else: ?>
                <a href="<?= url('inscription.php') ?>">Créer un compte</a>
                <a href="<?= url('connexion.php') ?>">Se connecter</a>
                <a href="<?= url('publier.php') ?>">Publier une annonce</a>
            <?php endif; ?>
        </div>
        <div>
            <h3>Aide</h3>
            <a href="<?= url('a-propos.php') ?>">Comment ça marche</a>
            <a href="<?= url('a-propos.php#securite') ?>">Conseils de sécurité</a>
            <a href="<?= url('a-propos.php#contact') ?>">Nous contacter</a>
        </div>
    </div>
    <div class="pied-bas">
        <div class="conteneur pied-bas-ligne">
            <span>© <?= date('Y') ?> DealCampus — Mini-projet de développement web, ISI</span>
            <span>Fait avec HTML, CSS, JavaScript, PHP et MySQL</span>
        </div>
    </div>
</footer>
<script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>
