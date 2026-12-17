<?php

namespace Database\Seeders\Demo;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Photos des produits de démonstration. Elles ne sont pas dans le dépôt : elles
 * sont téléchargées une fois depuis photos.json, réduites, puis gardées dans
 * storage/app/public/produits/demo. Sans connexion, le produit garde le dessin
 * de sa catégorie.
 *
 * À remplacer avant la mise en ligne : les photos DummyJSON ne sont prévues que
 * pour des démonstrations et montrent des marques.
 */
class DemoPhotos
{
    private const SIZE = 800;

    /** @var array<string, array{url: string}> */
    private array $photos;

    public int $missing = 0;

    public function __construct()
    {
        $this->photos = json_decode(file_get_contents(__DIR__.'/photos.json'), true);
    }

    /** Chemin de la photo sur le disque public, ou null si elle n'a pas pu être obtenue. */
    public function path(?string $key): ?string
    {
        if ($key === null || ! isset($this->photos[$key])) {
            return null;
        }
        $path = 'produits/demo/'.Str::slug($key).'.webp';
        if (Storage::disk('public')->exists($path)) {
            return $path;
        }

        try {
            $response = Http::withUserAgent('demo-catalog/1.0')->timeout(30)
                ->retry(3, fn (int $attempt) => $attempt * 3000)->get($this->photos[$key]['url']);
            Storage::disk('public')->put($path, $this->shrink($response->body()));
            usleep(250_000); // on ménage les serveurs qui offrent ces photos

            return $path;
        } catch (Throwable) {
            $this->missing++;

            return null;
        }
    }

    /** Réduit à 800 px, sur fond blanc, en WebP : des pages légères même en 3G. */
    private function shrink(string $bytes): string
    {
        $source = imagecreatefromstring($bytes);
        $scale = min(1, self::SIZE / max(imagesx($source), imagesy($source)));
        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));

        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        ob_start();
        imagewebp($image, null, 80);

        return ob_get_clean();
    }
}
