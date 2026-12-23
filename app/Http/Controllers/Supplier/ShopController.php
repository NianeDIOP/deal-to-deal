<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Support\ContactFilter;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * « Ma boutique » : la présentation que voient les acheteurs (texte, logo, ville, quartier ou marché)
 * et les informations réservées à l'équipe (adresse, téléphone, NINEA, RCCM).
 * Aucune coordonnée dans la présentation : elles sont masquées, comme dans la messagerie.
 */
class ShopController extends Controller
{
    public function edit(Request $request): Response
    {
        $shop = $this->shop($request);

        return Inertia::render('Supplier/Shop', [
            'shop' => [
                ...$shop->only(['id', 'name', 'slug', 'description', 'city', 'area', 'address', 'phone', 'ninea', 'rccm']),
                'logo_url' => $shop->logo_url,
                'status' => $shop->status->value,
                'status_label' => $shop->status->label(),
                'identity_locked' => $shop->identityLocked(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $shop = $this->shop($request);
        $locked = $shop->identityLocked();

        $data = $request->validate([
            'name' => [$locked ? 'nullable' : 'required', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'city' => ['required', 'string', 'max:100'],
            'area' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', function (string $attribute, mixed $value, \Closure $fail) {
                if (filled($value) && Phone::normalize($value) === null) {
                    $fail('Indiquez un numéro sénégalais à 9 chiffres, par exemple 77 123 45 67.');
                }
            }],
            'ninea' => ['nullable', 'string', 'max:50'],
            'rccm' => ['nullable', 'string', 'max:50'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=100,min_height=100'],
            'remove_logo' => ['boolean'],
        ], [
            'logo.dimensions' => 'Le logo doit faire au moins 100 × 100 pixels.',
            'logo.max' => 'Le logo ne doit pas dépasser 2 Mo.',
        ], [
            'name' => 'nom de la boutique', 'description' => 'présentation', 'city' => 'ville', 'area' => 'quartier ou marché',
            'address' => 'adresse', 'phone' => 'téléphone', 'logo' => 'logo',
        ]);

        // Boutique validée : le nom et les numéros officiels ne changent plus que par l'équipe.
        if ($locked) {
            foreach (['name' => 'son nom', 'ninea' => 'son NINEA', 'rccm' => 'son RCCM'] as $field => $label) {
                if (filled($data[$field] ?? null) && trim($data[$field]) !== (string) $shop->{$field}) {
                    throw ValidationException::withMessages([$field => "Votre boutique est validée : pour changer {$label}, écrivez à l'équipe DEAL TO DEAL."]);
                }
            }
        }

        // La présentation et le quartier sont publics : pas de téléphone, d'e-mail ni de lien.
        [$description, $maskedDescription] = ContactFilter::scan(trim((string) ($data['description'] ?? '')));
        [$area, $maskedArea] = ContactFilter::scan(trim((string) ($data['area'] ?? '')));

        $changes = [
            'description' => $description !== '' ? $description : null,
            'city' => trim($data['city']),
            'area' => $area !== '' ? $area : null,
            'address' => $data['address'] ?? null,
            'phone' => filled($data['phone'] ?? null) ? Phone::format(Phone::normalize($data['phone'])) : null,
        ];
        if (! $locked) {
            $changes['ninea'] = filled($data['ninea'] ?? null) ? Str::upper(trim($data['ninea'])) : null;
            $changes['rccm'] = filled($data['rccm'] ?? null) ? Str::upper(trim($data['rccm'])) : null;
            $name = trim($data['name']);
            if ($name !== $shop->name) {
                $changes['name'] = $name;
                $changes['slug'] = $this->uniqueSlug($name, $shop);
            }
        }

        if ($request->hasFile('logo')) {
            $changes['logo_path'] = $request->file('logo')->store('boutiques', 'public');
        } elseif ($request->boolean('remove_logo')) {
            $changes['logo_path'] = null;
        }
        $oldLogo = $shop->logo_path;
        $shop->update($changes);
        if (array_key_exists('logo_path', $changes) && $oldLogo && $oldLogo !== $shop->logo_path) {
            Storage::disk('public')->delete($oldLogo);
        }

        return back()->with($maskedDescription || $maskedArea ? 'error' : 'success', $maskedDescription || $maskedArea
            ? 'Présentation enregistrée. Les coordonnées ont été masquées : les acheteurs vous contactent par la messagerie DEAL TO DEAL.'
            : 'Présentation de la boutique enregistrée.');
    }

    private function shop(Request $request): Shop
    {
        $shop = $request->user()->shop;
        abort_unless($shop, 403, 'Aucune boutique n\'est liée à ce compte.');

        return $shop;
    }

    private function uniqueSlug(string $name, Shop $shop): string
    {
        $base = Str::slug($name) ?: 'boutique';
        $slug = $base;
        $i = 2;
        while (Shop::where('slug', $slug)->whereKeyNot($shop->id)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
