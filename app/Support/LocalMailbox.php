<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * En développement, garde une copie des derniers e-mails pour les lire sur
 * /emails-test. Réservé à ce PC : les liens de mot de passe y sont visibles.
 */
class LocalMailbox
{
    private const FOLDER = 'emails-test';

    private const KEEP = 100;

    public static function enabled(): bool
    {
        return app()->isLocal();
    }

    public static function allows(Request $request): bool
    {
        return self::enabled() && in_array($request->ip(), ['127.0.0.1', '::1'], true);
    }

    public static function store(MessageSent $event): void
    {
        $message = $event->message;
        $disk = Storage::disk('local');
        $disk->put(self::FOLDER.'/'.now()->format('YmdHisv').'-'.Str::lower(Str::random(6)).'.json', json_encode([
            'to' => implode(', ', array_map(fn ($a) => $a->getAddress(), $message->getTo())),
            'subject' => $message->getSubject(),
            'at' => now()->toIso8601String(),
            'html' => (string) $message->getHtmlBody(),
        ], JSON_UNESCAPED_UNICODE));

        $files = collect($disk->files(self::FOLDER))->sort()->values();
        $disk->delete($files->take(max(0, $files->count() - self::KEEP))->all());
    }

    public static function all(): array
    {
        return collect(Storage::disk('local')->files(self::FOLDER))->sortDesc()
            ->map(fn (string $file) => ['id' => basename($file, '.json'), ...json_decode(Storage::disk('local')->get($file), true)])
            ->values()->all();
    }

    public static function find(string $id): ?array
    {
        return json_decode(Storage::disk('local')->get(self::FOLDER."/{$id}.json") ?? 'null', true);
    }
}
