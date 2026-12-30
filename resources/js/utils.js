const number = new Intl.NumberFormat('fr-FR');

/** 12500 -> "12 500 FCFA" */
export function fcfa(value) {
    return `${number.format(Math.round(value || 0))} FCFA`;
}

export function formatNumber(value) {
    return number.format(value || 0);
}

export function formatDate(iso, withTime = false) {
    if (!iso) return '';
    const options = { day: 'numeric', month: 'short', year: 'numeric' };
    if (withTime) Object.assign(options, { hour: '2-digit', minute: '2-digit' });
    return new Intl.DateTimeFormat('fr-FR', options).format(new Date(iso));
}

/** Date de livraison au plus tôt : 2 -> « sam. 19 déc. » */
export function deliveryDate(days) {
    const date = new Date();
    date.setDate(date.getDate() + (days || 0));
    return new Intl.DateTimeFormat('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' }).format(date);
}

/** « il y a 12 min », « il y a 3 h », « il y a 2 j » */
export function timeAgo(iso) {
    const minutes = Math.max(0, Math.floor((Date.now() - new Date(iso)) / 60000));
    if (minutes < 1) return "à l'instant";
    if (minutes < 60) return `il y a ${minutes} min`;
    if (minutes < 1440) return `il y a ${Math.floor(minutes / 60)} h`;
    return `il y a ${Math.floor(minutes / 1440)} j`;
}

/** Prix unitaire selon la quantité (prix dégressifs), comme côté serveur. */
export function unitPriceFor(product, quantity) {
    let price = product.price;
    for (const tier of product.price_tiers || []) {
        if (quantity >= tier.min_quantity && tier.unit_price < price) price = tier.unit_price;
    }
    return price;
}

export const statusTones = {
    en_attente: 'amber',
    confirmee: 'blue',
    expediee: 'indigo',
    livree: 'green',
    annulee: 'red',
    publie: 'green',
    brouillon: 'gray',
    refuse: 'red',
    valide: 'green',
    suspendu: 'red',
    paye: 'green',
    rembourse: 'gray',
    active: 'green',
    ouverte: 'blue',
    attente_fournisseur: 'amber',
    mediation: 'blue',
    resolue: 'green',
    retiree: 'gray',
    attribuee: 'green',
    fermee: 'gray',
    expiree: 'gray',
    envoye: 'amber',
    accepte: 'green',
    decline: 'gray',
    pause: 'gray',
    suspendue: 'red',
};

/** Pluriel simple des unités : pièce -> pièces, rouleau -> rouleaux. */
// Avec une quantité : « 1 pièce », « 12 pièces ».
export function plural(unit, count) {
    if (!unit) return '';
    if (count !== undefined && Number(count) < 2) return unit;
    if (unit.endsWith('s') || unit.endsWith('x')) return unit;
    if (unit.endsWith('eau')) return `${unit}x`;
    return `${unit}s`;
}
