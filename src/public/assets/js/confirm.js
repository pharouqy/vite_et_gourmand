/**
 * confirm.js — Demande une confirmation avant une action sensible.
 *
 * Remplace les attributs onsubmit="return confirm(…)" écrits dans les pages,
 * interdits par notre politique de sécurité (script-src 'self').
 *
 * Usage :
 *   <form data-confirm="Supprimer ce menu ?"> … </form>
 *   <button type="submit" data-confirm="Refuser cet avis ?"> … </button>
 */

// Boutons et liens portant data-confirm
document.addEventListener('click', (evenement) => {
    const element = evenement.target.closest('button[data-confirm], a[data-confirm]');

    if (element && !window.confirm(element.dataset.confirm)) {
        evenement.preventDefault();   // annule l'envoi du formulaire ou la navigation
    }
});

// Formulaires portant data-confirm
document.addEventListener('submit', (evenement) => {
    const formulaire = evenement.target;

    if (formulaire.dataset && formulaire.dataset.confirm
        && !window.confirm(formulaire.dataset.confirm)) {
        evenement.preventDefault();
    }
});