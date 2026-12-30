<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Support\Features;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Statistiques du site : visites (comptées par le site lui-même, sans cookie),
 * appareils utilisés, pages et produits les plus vus, recherches, sites d'origine,
 * et l'activité commerciale de la même période.
 */
class StatsController extends Controller
{
    public const PERIODS = [7, 30, 90];

    public function index(Request $request): Response
    {
        $days = in_array((int) $request->input('jours'), self::PERIODS, true) ? (int) $request->input('jours') : 30;
        $from = now()->subDays($days - 1)->startOfDay();
        $previousFrom = $from->copy()->subDays($days);
        $views = fn () => DB::table('page_views')->where('day', '>=', $from->toDateString());

        // Un visiteur = une empreinte par jour : on additionne donc les visiteurs de chaque jour.
        $daily = $views()->selectRaw('day, count(*) as views, count(distinct visitor) as visitors')
            ->groupBy('day')->orderBy('day')->get()->keyBy(fn ($r) => Carbon::parse($r->day)->toDateString());
        $series = collect(range(0, $days - 1))->map(function ($i) use ($from, $daily) {
            $day = $from->copy()->addDays($i)->toDateString();

            return ['day' => $day, 'views' => (int) ($daily[$day]->views ?? 0), 'visitors' => (int) ($daily[$day]->visitors ?? 0)];
        });
        $previous = DB::table('page_views')->whereBetween('day', [$previousFrom->toDateString(), $from->copy()->subDay()->toDateString()])
            ->selectRaw('day, count(distinct visitor) as visitors')->groupBy('day')->get()->sum('visitors');

        $top = fn ($column, $limit = 10, $where = null) => $views()->when($where, $where)->whereNotNull($column)
            ->selectRaw("{$column} as label, count(*) as views, count(distinct visitor) as visitors")
            ->groupBy($column)->orderByDesc('views')->limit($limit)->get();

        $products = $top('path', 10, fn ($q) => $q->where('path', 'like', '/produits/%'));
        $names = Product::whereIn('slug', $products->map(fn ($p) => substr($p->label, 10)))->pluck('name', 'slug');

        $orders = Order::where('created_at', '>=', $from)->where('status', '!=', OrderStatus::Cancelled);

        return Inertia::render('Admin/Stats', [
            'days' => $days,
            'periods' => self::PERIODS,
            'tracking' => Features::on('visit_stats'),
            'totals' => [
                'visitors' => $series->sum('visitors'),
                'views' => $series->sum('views'),
                'previous' => $previous,
                'today' => $series->last()['visitors'],
                'mobile_share' => ($all = $series->sum('views')) ? round($views()->where('device', '!=', 'ordinateur')->count() * 100 / $all) : 0,
            ],
            'series' => $series,
            'devices' => $views()->selectRaw('device as label, count(*) as views, count(distinct visitor) as visitors')
                ->groupBy('device')->orderByDesc('views')->get(),
            'pages' => $top('path'),
            'products' => $products->map(fn ($p) => [...(array) $p, 'name' => $names[substr($p->label, 10)] ?? substr($p->label, 10)]),
            'searches' => $top('search'),
            'referrers' => $top('referrer'),
            'business' => [
                ['label' => 'Nouveaux acheteurs', 'value' => User::where('role', Role::Buyer)->where('created_at', '>=', $from)->count()],
                ['label' => 'Nouvelles boutiques', 'value' => Shop::where('created_at', '>=', $from)->count()],
                ['label' => 'Commandes', 'value' => (clone $orders)->count()],
                ['label' => 'Montant des commandes', 'value' => (int) (clone $orders)->sum('total'), 'money' => true],
            ],
            'site' => url('/'),
        ]);
    }
}
