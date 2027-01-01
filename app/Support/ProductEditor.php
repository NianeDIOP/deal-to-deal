<?php

namespace App\Support;

use App\Enums\OfferStatus;
use App\Models\Offer;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Règles communes de la fiche produit (nom, catégorie, description, photos) et de l'offre
 * (prix, paliers, stock, délai, promotion), pour le fournisseur comme pour l'administration.
 */
class ProductEditor
{
    public static function validatedProduct(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'unit' => ['required', 'string', 'max:30'],
            'photos' => ['nullable', 'array', 'max:'.Product::MAX_PHOTOS],
            'photos.*' => ['image', 'max:4096'],
            'keep' => ['nullable', 'array'],
            'keep.*' => ['string'],
            'photos_sent' => ['nullable', 'boolean'],
        ], [
            'photos.max' => 'Six photos au maximum.',
        ], [
            'name' => 'nom',
            'category_id' => 'catégorie',
            'unit' => 'unité',
            'photos.*' => 'photo',
        ]);

        $data['name'] = ContactFilter::clean($data['name']);
        $data['description'] = ContactFilter::clean($data['description'] ?? null);

        return collect($data)->except(['photos', 'keep', 'photos_sent'])->all();
    }

    /**
     * Photos du produit : celles gardées (dans l'ordre choisi), puis les nouvelles.
     * Six au maximum ; la première devient la photo principale.
     */
    public static function savePhotos(Request $request, Product $product): void
    {
        $current = $product->photoPaths();
        // « photos_sent » : le formulaire contient la zone photos (une liste vide n'est pas envoyée).
        $keep = $request->boolean('photos_sent') || $request->hasFile('photos')
            ? array_values(array_intersect((array) $request->input('keep', []), $current))
            : $current;

        if (count($request->file('photos', [])) > Product::MAX_PHOTOS - count($keep)) {
            throw ValidationException::withMessages(['photos' => 'Six photos au maximum en tout.']);
        }
        $added = array_map(fn ($f) => $f->store('produits', 'public'), $request->file('photos', []));

        Storage::disk('public')->delete(array_diff($current, $keep));
        $all = [...$keep, ...$added];
        $product->forceFill(['image_path' => $all[0] ?? null, 'gallery' => array_slice($all, 1) ?: null])->save();
    }

    /**
     * @param  array<OfferStatus>  $statuses statuts autorisés
     */
    public static function validatedOffer(Request $request, array $statuses): array
    {
        $data = $request->validate([
            'price' => ['required', 'integer', 'min:1'],
            'min_quantity' => ['required', 'integer', 'min:1'],
            'stock' => ['required', 'integer', 'min:0'],
            'delivery_days' => ['required', 'integer', 'min:0', 'max:60'],
            'status' => ['sometimes', Rule::in(array_map(fn ($s) => $s->value, $statuses))],
            'promo_percent' => ['nullable', 'required_with:promo_ends_at', 'integer', 'min:5', 'max:70'],
            'promo_ends_at' => ['nullable', 'required_with:promo_percent', 'date', 'after_or_equal:today', 'before_or_equal:+60 days'],
            'price_tiers' => ['nullable', 'array', 'max:5'],
            'price_tiers.*.min_quantity' => ['required', 'integer', 'min:2', 'distinct'],
            'price_tiers.*.unit_price' => ['required', 'integer', 'min:1', 'lt:price'],
        ], [
            'price_tiers.*.unit_price.lt' => 'Le prix d\'un palier doit être inférieur au prix de base.',
            'price_tiers.*.min_quantity.distinct' => 'Deux paliers ont la même quantité.',
            'status.in' => 'Cette offre est suspendue par DEAL TO DEAL : contactez l\'équipe.',
        ], [
            'price' => 'prix',
            'min_quantity' => 'quantité minimum',
            'delivery_days' => 'délai de livraison',
            'promo_percent' => 'remise',
            'promo_ends_at' => 'fin de la promotion',
            'price_tiers.*.min_quantity' => 'quantité du palier',
            'price_tiers.*.unit_price' => 'prix du palier',
        ]);
        if (! empty($data['promo_ends_at'])) {
            $data['promo_ends_at'] = Carbon::parse($data['promo_ends_at'])->endOfDay(); // valable toute la journée
        }

        return $data;
    }

    /** Enregistre l'offre et remplace ses paliers de prix. */
    public static function saveOffer(Offer $offer, array $data): void
    {
        $offer->fill(collect($data)->except('price_tiers')->all());
        if (! $offer->exists) {
            $offer->status ??= OfferStatus::Active;
        }
        $offer->save();
        $offer->priceTiers()->delete();
        $offer->priceTiers()->createMany($data['price_tiers'] ?? []);
    }

    /** Forme d'une offre pour un formulaire. */
    public static function offerForm(Offer $offer): array
    {
        return [
            ...$offer->only(['id', 'price', 'min_quantity', 'stock', 'delivery_days']),
            'promo_percent' => $offer->hasPromo() ? $offer->promo_percent : null,
            'promo_ends_at' => $offer->hasPromo() ? $offer->promo_ends_at->toDateString() : null,
            'status' => $offer->status->value,
            'status_label' => $offer->status->label(),
            'price_tiers' => $offer->priceTiers->map->only(['min_quantity', 'unit_price'])->values(),
        ];
    }
}
