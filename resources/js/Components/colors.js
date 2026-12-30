// Pastilles de couleur des icônes (menu, cartes, titres). Les classes sont écrites en entier
// pour que Tailwind les garde dans la feuille de style.
const chips = {
    blue: 'bg-blue-100 text-blue-700',
    indigo: 'bg-indigo-100 text-indigo-700',
    sky: 'bg-sky-100 text-sky-700',
    teal: 'bg-teal-100 text-teal-700',
    emerald: 'bg-emerald-100 text-emerald-700',
    green: 'bg-green-100 text-green-700',
    amber: 'bg-amber-100 text-amber-700',
    yellow: 'bg-yellow-100 text-yellow-700',
    orange: 'bg-orange-100 text-orange-700',
    rose: 'bg-rose-100 text-rose-700',
    red: 'bg-red-100 text-red-700',
    violet: 'bg-violet-100 text-violet-700',
    pink: 'bg-pink-100 text-pink-700',
    slate: 'bg-slate-100 text-slate-700',
    navy: 'bg-navy-100 text-navy-900',
    gold: 'bg-gold-100 text-amber-800',
};

export const chip = (color) => chips[color] || chips.slate;
