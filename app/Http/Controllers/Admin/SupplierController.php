<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ShopStatus;
use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SupplierController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->input('statut');

        $shops = Shop::with('owner:id,name,email,phone')
            ->withCount('offers as products_count')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'en_attente' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Shop $s) => [
                ...$s->only(['id', 'name', 'slug', 'city', 'phone', 'ninea', 'rccm', 'products_count']),
                'status' => $s->status->value,
                'status_label' => $s->status->label(),
                'owner' => $s->owner?->only(['name', 'email', 'phone']),
                'created_at' => $s->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Admin/Suppliers', [
            'shops' => $shops,
            'filters' => ['statut' => $status],
            'statuses' => collect(ShopStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
        ]);
    }

    public function update(Request $request, Shop $shop): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ShopStatus::class)],
        ]);
        $status = ShopStatus::from($data['status']);

        $shop->update([
            'status' => $status,
            'verified_at' => $status === ShopStatus::Approved ? ($shop->verified_at ?? now()) : $shop->verified_at,
        ]);

        if ($shop->wasChanged('status')) {
            Notify::shopReviewed($shop);
        }

        return back()->with('success', "{$shop->name} : {$status->label()}.");
    }
}
