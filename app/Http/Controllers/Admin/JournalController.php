<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Journal d'activité : connexions, actions de l'équipe et changements de paramètres, du plus récent au plus ancien. */
class JournalController extends Controller
{
    public function index(Request $request): Response
    {
        $category = $request->input('type');
        $term = trim((string) $request->input('q'));

        $logs = DB::table('activity_logs')->select('id', 'created_at', 'user_id', 'category', 'summary', 'ip');
        $settings = DB::table('setting_changes')->selectRaw("id, created_at, user_id, 'parametres' as category, summary, ip");
        $all = DB::query()->fromSub($logs->unionAll($settings), 'j')
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($term !== '', fn ($q) => $q->where('summary', 'like', "%{$term}%"))
            ->orderByDesc('created_at')->orderByDesc('id');

        $page = $all->paginate(50)->withQueryString();
        $users = User::whereIn('id', collect($page->items())->pluck('user_id')->filter()->unique())->get(['id', 'name', 'role'])->keyBy('id');
        $categories = [...Activity::CATEGORIES, 'parametres' => 'Paramètres'];

        return Inertia::render('Admin/Journal', [
            'entries' => $page->through(fn ($e) => [
                'key' => $e->category.'-'.$e->id,
                'at' => Carbon::parse($e->created_at)->toIso8601String(),
                'category' => $categories[$e->category] ?? $e->category,
                'type' => $e->category,
                'summary' => $e->summary,
                'by' => $e->user_id ? ($users->get($e->user_id)?->name ?? 'Compte supprimé') : '—',
                'role' => $users->get($e->user_id)?->role?->label(),
                'ip' => $e->ip,
            ]),
            'categories' => collect($categories)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            'filters' => ['type' => $category, 'q' => $term],
        ]);
    }
}
