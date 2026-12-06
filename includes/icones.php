<?php
// =====================================================================
//  Icônes SVG du site (dessinées à la main, aucune image externe)
//  icone('coeur')            -> petite icône d'interface (24 px, couleur du texte)
//  icone_categorie('Livres') -> grande icône de catégorie (trait foncé + touche jaune)
// =====================================================================

function icone(string $nom, string $classe = 'icone'): string
{
    $traces = [
        'utilisateur' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
        'coeur'       => '<path d="M12 20s-7-4.4-9-9a4.7 4.7 0 0 1 9-3 4.7 4.7 0 0 1 9 3c-2 4.6-9 9-9 9z"/>',
        'message'     => '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 9.5h8M8 12.5h5"/>',
        'recherche'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'menu'        => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'plus'        => '<path d="M12 5v14M5 12h14"/>',
        'chevron'     => '<path d="M9 6l6 6-6 6"/>',
        'chevron-g'   => '<path d="M15 6l-6 6 6 6"/>',
        'chevron-bas' => '<path d="M6 9l6 6 6-6"/>',
        'eclair'      => '<path d="M13 3L5 14h6l-1 7 8-11h-6z"/>',
        'tag'         => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="7.5" r="1.4"/>',
        'cle'         => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3M14 9l2 2"/>',
        'echange'     => '<path d="M4 8h13l-3-3M20 16H7l3 3"/>',
        'loupe-plus'  => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4M11 8v6M8 11h6"/>',
        'bouclier'    => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'etudiants'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.5 3-6 7-6s7 2.5 7 6"/><circle cx="17" cy="9" r="2.5"/><path d="M17 14c2.5 0 5 1.8 5 5"/>',
        'aide'        => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6V14"/><path d="M12 17h.01"/>',
        'lieu'        => '<path d="M12 21s-7-6-7-11a7 7 0 0 1 14 0c0 5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'horloge'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'portefeuille'=> '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M16 14.5h2"/>',
        'cadeau'      => '<rect x="4" y="10" width="16" height="10" rx="1"/><path d="M3 7h18v3H3zM12 7v13M12 7c-2-4-6-3-5 0M12 7c2-4 6-3 5 0"/>',
        'photo'       => '<rect x="3" y="6" width="18" height="14" rx="2"/><circle cx="12" cy="13" r="3.5"/><path d="M8 6l1.5-2h5L16 6"/>',
        'drapeau'     => '<path d="M5 21V4M5 4h12l-2 4 2 4H5"/>',
        'crayon'      => '<path d="M4 20l1-5L16 4l4 4L9 19z"/><path d="M14 6l4 4"/>',
        'poubelle'    => '<path d="M4 7h16M10 7V4h4v3M6 7l1 13h10l1-13"/>',
        'sortie'      => '<path d="M10 4H5v16h5M14 8l4 4-4 4M18 12H9"/>',
        'tableau'     => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'envoyer'     => '<path d="M21 3L3 11l7 2 2 7z"/><path d="M10 13l11-10"/>',
        'oeil'        => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'mail'        => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
    ];
    $contenu = $traces[$nom] ?? $traces['tag'];
    return '<svg class="' . $classe . '" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" '
         . 'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $contenu . '</svg>';
}

/** Choisit le dessin d'une catégorie à partir de son nom (les catégories ajoutées par l'admin ont l'icône "autres"). */
function cle_categorie(string $nom): string
{
    $n = mb_strtolower($nom);
    $regles = [
        'accessoires'  => ['sac', 'bijou', 'accessoire', 'montre'],
        'snacks'       => ['snack', 'boisson', 'nourriture', 'aliment'],
        'jeux'         => ['jeux vidéo', 'jeu vidéo', 'console'],
        'musique'      => ['musique', 'instrument'],
        'deco'         => ['déco', 'deco', 'cuisine'],
        'jouets'       => ['peluche', 'jouet'],
        'livres'       => ['livre', 'cours', 'polycop'],
        'informatique' => ['info', 'électro', 'electro', 'ordi', 'téléphone'],
        'fournitures'  => ['fourniture', 'papeterie'],
        'meubles'      => ['meuble', 'logement', 'maison'],
        'vetements'    => ['vêtement', 'vetement', 'mode', 'habit'],
        'sport'        => ['sport', 'loisir'],
        'transport'    => ['transport', 'vélo', 'velo', 'trottinette'],
    ];
    foreach ($regles as $cle => $mots) {
        foreach ($mots as $mot) {
            if (str_contains($n, $mot)) return $cle;
        }
    }
    return 'autres';
}

function icone_categorie(string $nom_categorie, string $classe = 'icone-cat'): string
{
    // Chaque dessin : d'abord les touches de couleur (fill), puis le trait (stroke)
    $dessins = [
        'livres' =>
            '<rect x="9" y="29" width="30" height="8" rx="1.5" class="t"/>'
          . '<g class="s"><rect x="9" y="29" width="30" height="8" rx="1.5"/><rect x="12" y="21" width="26" height="8" rx="1.5"/>'
          . '<path d="M10.5 13.5l23-3 1 8-23 3z"/><path d="M14 33h16M16 25h14"/></g>',
        'informatique' =>
            '<rect x="14" y="15" width="20" height="12" rx="1" class="t"/>'
          . '<g class="s"><rect x="11" y="12" width="26" height="18" rx="2"/><path d="M6 34h36l-2.5 4h-31z"/><path d="M21 36h6"/></g>',
        'fournitures' =>
            '<path d="M13 35l19-19 4 4-19 19-5 1z" class="t"/>'
          . '<g class="s"><path d="M13 35l19-19 4 4-19 19-5 1z"/><path d="M29 19l4 4M12 40l1-5"/>'
          . '<rect x="8" y="8" width="8" height="22" rx="1.5" transform="rotate(-0 12 19)"/><path d="M8 13h3M8 17h4M8 21h3M8 25h4"/></g>',
        'meubles' =>
            '<rect x="7" y="23" width="34" height="9" rx="3" class="t"/>'
          . '<g class="s"><path d="M11 23v-5a4 4 0 0 1 4-4h18a4 4 0 0 1 4 4v5"/><rect x="7" y="23" width="34" height="9" rx="3"/>'
          . '<path d="M11 32v5M37 32v5M17 23v-3h14v3"/></g>',
        'vetements' =>
            '<path d="M18 10l-9 5 3 7 4-2v18h16V20l4 2 3-7-9-5c-1 3-3.5 4.5-6 4.5S19 13 18 10z" class="t"/>'
          . '<g class="s"><path d="M18 10l-9 5 3 7 4-2v18h16V20l4 2 3-7-9-5c-1 3-3.5 4.5-6 4.5S19 13 18 10z"/><path d="M16 20v0M32 20v0"/></g>',
        'sport' =>
            '<circle cx="24" cy="24" r="13" class="t"/>'
          . '<g class="s"><circle cx="24" cy="24" r="13"/><path d="M11.5 20.5c8 3 17 3 25 0M11.5 27.5c8-3 17-3 25 0M24 11c-4 4-4 22 0 26"/></g>',
        'transport' =>
            '<circle cx="14" cy="31" r="6" class="t"/><circle cx="34" cy="31" r="6" class="t"/>'
          . '<g class="s"><circle cx="14" cy="31" r="6"/><circle cx="34" cy="31" r="6"/><path d="M14 31l6-11h10l4 11M20 20l-2-4h-4M27 15h5l-2 5M24 31l-4-11"/></g>',
        'accessoires' =>
            '<path d="M10 20h28l-2.5 18h-23z" class="t"/>'
          . '<g class="s"><path d="M10 20h28l-2.5 18h-23z"/><path d="M18 20v-4a6 6 0 0 1 12 0v4M21 27h6"/></g>',
        'snacks' =>
            '<rect x="16" y="17" width="16" height="14" rx="7" class="t"/>'
          . '<g class="s"><rect x="16" y="17" width="16" height="14" rx="7"/><path d="M16 24l-8-6v12zM32 24l8-6v12zM21 21l6 6"/></g>',
        'jeux' =>
            '<path d="M14 17h20a8 8 0 0 1 7.6 10.5l-2 6a4 4 0 0 1-6.9 1.2L29 31H19l-3.7 3.7a4 4 0 0 1-6.9-1.2l-2-6A8 8 0 0 1 14 17z" class="t"/>'
          . '<g class="s"><path d="M14 17h20a8 8 0 0 1 7.6 10.5l-2 6a4 4 0 0 1-6.9 1.2L29 31H19l-3.7 3.7a4 4 0 0 1-6.9-1.2l-2-6A8 8 0 0 1 14 17z"/>'
          . '<path d="M15 21.5v6M12 24.5h6"/><circle cx="31" cy="22.5" r="1.2"/><circle cx="34.5" cy="26" r="1.2"/></g>',
        'musique' =>
            '<circle cx="15" cy="34" r="5" class="t"/><circle cx="33" cy="30" r="5" class="t"/>'
          . '<g class="s"><circle cx="15" cy="34" r="5"/><circle cx="33" cy="30" r="5"/><path d="M20 34V13l18-4v21M20 19l18-4"/></g>',
        'deco' =>
            '<path d="M17 9h14l5 14H12z" class="t"/>'
          . '<g class="s"><path d="M17 9h14l5 14H12z"/><path d="M24 23v13M15 38h18"/></g>',
        'jouets' =>
            '<circle cx="24" cy="27" r="11" class="t"/>'
          . '<g class="s"><circle cx="15" cy="15" r="4.5"/><circle cx="33" cy="15" r="4.5"/><circle cx="24" cy="27" r="11"/>'
          . '<path d="M20 25v.1M28 25v.1M21 31c2 1.5 4 1.5 6 0"/></g>',
        'autres' =>
            '<path d="M8 16l16 7 16-7-16-7z" class="t"/>'
          . '<g class="s"><path d="M8 16l16-7 16 7v17l-16 7-16-7z"/><path d="M8 16l16 7 16-7M24 23v17M16 12.5l16 7"/></g>',
    ];
    return '<svg class="' . $classe . '" viewBox="0 0 48 48" width="48" height="48" aria-hidden="true">'
         . $dessins[cle_categorie($nom_categorie)] . '</svg>';
}
