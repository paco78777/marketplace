// =====================================================================
//  DealCampus — interactions côté navigateur (JavaScript sans framework)
// =====================================================================

// --- Menu mobile -----------------------------------------------------
const menuBouton = document.querySelector('.menu-bouton');
if (menuBouton) {
    menuBouton.addEventListener('click', () => {
        const ouvert = document.body.classList.toggle('menu-ouvert');
        menuBouton.setAttribute('aria-expanded', ouvert);
    });
}

// --- Filtres repliables sur mobile -----------------------------------
const filtresBouton = document.querySelector('.filtres-bouton');
if (filtresBouton) {
    filtresBouton.addEventListener('click', () => {
        const ouvert = filtresBouton.parentElement.classList.toggle('ouvert');
        filtresBouton.setAttribute('aria-expanded', ouvert);
    });
}

// --- Listes déroulantes qui envoient leur formulaire directement ------
document.querySelectorAll('select.auto-submit').forEach((select) => {
    select.addEventListener('change', () => select.form.submit());
});

// --- Confirmation avant une action dangereuse -------------------------
document.querySelectorAll('form[data-confirmer]').forEach((form) => {
    form.addEventListener('submit', (ev) => {
        if (!confirm(form.dataset.confirmer)) ev.preventDefault();
    });
});
document.querySelectorAll('button[data-confirmer-bouton]').forEach((bouton) => {
    bouton.addEventListener('click', (ev) => {
        if (!confirm(bouton.dataset.confirmerBouton)) ev.preventDefault();
    });
});

// --- Formulaire de publication : champs selon le type d'annonce -------
const formAnnonce = document.getElementById('form-annonce');
if (formAnnonce) {
    const mettreAJourType = () => {
        const type = formAnnonce.querySelector('input[name="type"]:checked')?.value || 'vente';
        formAnnonce.querySelectorAll('.champs-type').forEach((bloc) => {
            bloc.hidden = !bloc.dataset.types.split(' ').includes(type);
        });
        ['vente', 'location', 'recherche'].forEach((t) => {
            formAnnonce.querySelectorAll(`[data-libelle-${t}]`).forEach((el) => { el.hidden = t !== type; });
        });
    };
    formAnnonce.querySelectorAll('input[name="type"]').forEach((radio) => radio.addEventListener('change', mettreAJourType));
    mettreAJourType();

    // Aperçu des photos choisies avant l'envoi
    const champPhotos = document.getElementById('champ-photos');
    const apercu = document.getElementById('apercu-photos');
    champPhotos?.addEventListener('change', () => {
        apercu.innerHTML = '';
        Array.from(champPhotos.files).forEach((fichier) => {
            const img = document.createElement('img');
            img.src = URL.createObjectURL(fichier);
            img.alt = fichier.name;
            if (fichier.size > 2 * 1024 * 1024) img.classList.add('trop-lourd');
            apercu.appendChild(img);
        });
        if (champPhotos.files.length > 4) alert('4 photos maximum par annonce.');
    });
}

// --- Galerie de la page détail -----------------------------------------
const principale = document.querySelector('.galerie-principale');
document.querySelectorAll('.vignette').forEach((v) => {
    v.addEventListener('click', () => {
        principale.src = v.dataset.src;
        document.querySelectorAll('.vignette').forEach((x) => x.classList.remove('actif'));
        v.classList.add('actif');
    });
});

// --- Messagerie : envoi sans rechargement + nouveaux messages toutes les 4 s
const fil = document.getElementById('fil-messages');
const formMessage = document.getElementById('form-message');
if (fil && formMessage) {
    const api = fil.dataset.api;
    const conversation = fil.dataset.conversation;
    let dernier = Number(fil.dataset.dernier);
    const enBas = () => { fil.scrollTop = fil.scrollHeight; };
    enBas();

    const ajouterBulle = (m) => {
        const bulle = document.createElement('div');
        bulle.className = 'bulle' + (m.moi ? ' moi' : '');
        const p = document.createElement('p');
        p.textContent = m.contenu;            // textContent : pas d'injection de HTML
        const heure = document.createElement('small');
        heure.textContent = m.heure;
        bulle.append(p, heure);
        fil.appendChild(bulle);
    };

    const charger = async () => {
        try {
            const rep = await fetch(`${api}?c=${conversation}&apres=${dernier}`);
            if (!rep.ok) return;
            const donnees = await rep.json();
            donnees.messages.forEach((m) => { ajouterBulle(m); dernier = m.id; });
            if (donnees.messages.length) enBas();
        } catch (e) { /* réseau coupé : on réessaiera au prochain tour */ }
    };
    setInterval(charger, 4000);

    const zone = formMessage.querySelector('textarea');
    formMessage.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        if (!zone.value.trim()) return;
        const rep = await fetch(api, { method: 'POST', body: new FormData(formMessage) });
        if (rep.ok) {
            zone.value = '';
            await charger();
        } else {
            formMessage.submit(); // en cas de souci, envoi classique
        }
    });
    // Entrée = envoyer, Maj + Entrée = retour à la ligne
    zone.addEventListener('keydown', (ev) => {
        if (ev.key === 'Enter' && !ev.shiftKey) {
            ev.preventDefault();
            formMessage.requestSubmit();
        }
    });
}

// --- « Afficher plus d'annonces » : charge la page suivante sans recharger ------
const boutonPlus = document.querySelector('[data-charger-plus]');
if (boutonPlus) {
    document.querySelector('.pagination')?.setAttribute('hidden', '');
    boutonPlus.addEventListener('click', async (ev) => {
        ev.preventDefault();
        boutonPlus.classList.add('chargement');
        try {
            const rep = await fetch(boutonPlus.href);
            const page = new DOMParser().parseFromString(await rep.text(), 'text/html');
            const grille = document.querySelector('.grille-cartes');
            page.querySelectorAll('.grille-cartes > .carte').forEach((carte) => grille.appendChild(carte));
            const suivant = page.querySelector('[data-charger-plus]');
            if (suivant) {
                boutonPlus.href = suivant.href;
                boutonPlus.innerHTML = suivant.innerHTML;
                boutonPlus.classList.remove('chargement');
            } else {
                boutonPlus.parentElement.remove();
            }
        } catch (e) {
            window.location = boutonPlus.href; // en cas de souci : la page suivante classique
        }
    });
}
