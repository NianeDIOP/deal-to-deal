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
    pause: 'gray',
    suspendue: 'red',
};

/** Pluriel simple des unités : pièce -> pièces, rouleau -> rouleaux. */
export function plural(unit) {
    if (!unit) return '';
    if (unit.endsWith('s') || unit.endsWith('x')) return unit;
    if (unit.endsWith('eau')) return `${unit}x`;
    return `${unit}s`;
}
