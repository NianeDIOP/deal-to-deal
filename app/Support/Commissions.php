<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;

/**
 * Commission DEAL TO DEAL selon la catégorie.
 *
 * Taux d'une catégorie = son propre taux, sinon celui de sa catégorie parente,
 * sinon le taux général des paramètres de paiement.
 * Le taux est figé sur chaque article au moment de la commande : un changement plus tard
 * ne touche jamais les ventes passées.
 */
class Commissions
{
    /** Taux appliqué à chaque catégorie, par identifiant. */
    public static function rates(): array
    {
        $default = PaymentSettings::commissionRate();
        $categories = Category::get(['id', 'parent_id', 'commission_rate'])->keyBy('id');

        return $categories->map(function (Category $c) use ($categories, $default) {
            $own = $c->commission_rate;
            $parent = $c->parent_id ? $categories->get($c->parent_id)?->commission_rate : null;

            return (float) ($own ?? $parent ?? $default);
        })->all();
    }

    public static function rateForCategory(?int $categoryId, ?array $rates = null): float
    {
        $rates ??= self::rates();

        return $categoryId !== null && isset($rates[$categoryId]) ? $rates[$categoryId] : PaymentSettings::commissionRate();
    }

    public static function rateForProduct(?int $productId, ?array $rates = null): ?float
    {
        $categoryId = $productId ? Product::whereKey($productId)->value('category_id') : null;

        return $categoryId ? self::rateForCategory($categoryId, $rates) : null;
    }

    /**
     * Taux moyen d'une commande, pondéré par le montant de chaque article.
     * Sans article (ou ancien article sans taux), le taux figé sur la commande.
     */
    public static function effectiveRate(Order $order): float
    {
        $fallback = (float) ($order->commission_rate ?? PaymentSettings::commissionRate());
        $items = $order->relationLoaded('items') ? $order->items : $order->items()->get(['id', 'order_id', 'line_total', 'commission_rate']);
        $amount = (int) $items->sum('line_total');
        if ($amount <= 0) {
            return $fallback;
        }

        return $items->sum(fn ($item) => $item->line_total * ($item->commission_rate ?? $fallback)) / $amount;
    }

    /** Fige sur la commande son taux moyen, pour l'affichage et les statistiques. */
    public static function freeze(Order $order): void
    {
        $order->unsetRelation('items');
        $order->update(['commission_rate' => round(self::effectiveRate($order), 4)]);
    }

    /** Taux en pourcentage lisible : 0.075 → « 7,5 % ». */
    public static function percent(float $rate): string
    {
        return str_replace('.', ',', (string) round($rate * 100, 2)).' %';
    }

    /**
     * Les taux à montrer aux fournisseurs : un seul s'ils sont tous égaux,
     * sinon un par catégorie principale (et ses sous-catégories qui diffèrent).
     *
     * @return array<int, array{name:string, percent:string, children:array}>
     */
    public static function summary(): array
    {
        $rates = self::rates();
        $roots = Category::roots()->active()->with(['children' => fn ($q) => $q->active()])->get();

        return $roots->map(fn (Category $root) => [
            'name' => $root->name,
            'percent' => self::percent($rates[$root->id]),
            'children' => $root->children->filter(fn (Category $c) => $rates[$c->id] !== $rates[$root->id])
                ->map(fn (Category $c) => ['name' => $c->name, 'percent' => self::percent($rates[$c->id])])->values()->all(),
        ])->values()->all();
    }
}
