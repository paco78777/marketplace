<?php
require_once 'includes/functions.php';
$titre_page = 'À propos et contact';
require 'includes/header.php';
?>
<section class="texte">
    <h1>À propos de DealCampus</h1>
    <p>DealCampus est la marketplace des étudiants de l'université. Elle permet de <strong>vendre</strong>,
       <strong>acheter</strong>, <strong>louer</strong> et <strong>échanger</strong> des objets entre étudiants,
       sans passer par les groupes Facebook ou WhatsApp où les annonces se perdent.</p>

    <h2>Comment ça marche ?</h2>
    <ol>
        <li>Crée un compte avec ton adresse e-mail universitaire.</li>
        <li>Publie une annonce ou parcours celles des autres étudiants.</li>
        <li>Discute avec l'annonceur grâce à la messagerie interne.</li>
        <li>Rencontrez-vous sur le campus : paiement en dinars ou échange, en main propre.</li>
    </ol>

    <h2 id="securite">Conseils de sécurité</h2>
    <ul>
        <li>Rencontre l'autre étudiant dans un lieu public du campus.</li>
        <li>Vérifie l'objet avant de payer.</li>
        <li>Ne paie jamais à l'avance et ne partage pas tes mots de passe.</li>
        <li>Signale toute annonce suspecte avec le bouton « Signaler l'annonce ».</li>
    </ul>

    <h2 id="contact">Contact</h2>
    <p>Une question ou un problème ? Écris à <a href="mailto:contact@dealcampus.tn">contact@dealcampus.tn</a>.</p>
    <p class="meta">Projet réalisé dans le cadre du mini-projet de développement web — ISI, 2026-2027.</p>
</section>
<?php require 'includes/footer.php'; ?>
