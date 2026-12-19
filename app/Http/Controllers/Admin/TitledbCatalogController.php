<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\GameUpdate;
use App\Models\TitledbEntry;
use App\Models\TitledbVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TitledbCatalogController extends Controller
{
    private const PER_PAGE = 50;

    public function index(Request $request)
    {
        $tab    = $request->input('tab', 'updates');
        $search = trim((string) $request->input('q', ''));

        $stats = Cache::remember('titledb_catalog_stats', 300, fn () => $this->buildStats());

        $missingUpdates  = null;
        $missingTitles   = null;

        if ($tab === 'updates') {
            $missingUpdates = $this->missingUpdatesQuery($search)->paginate(self::PER_PAGE)->withQueryString();
        } else {
            $missingTitles = $this->missingTitlesQuery($search)->paginate(self::PER_PAGE)->withQueryString();
        }

        $lastSynced = TitledbVersion::max('updated_at');

        return view('admin.titledb.catalog', compact(
            'stats',
            'tab',
            'search',
            'missingUpdates',
            'missingTitles',
            'lastSynced',
        ));
    }

    public function sync()
    {
        Artisan::queue('titledb:sync-versions');
        return back()->with('success', 'Sincronização titledb enfileirada.');
    }

    public function syncEnrich()
    {
        Artisan::queue('titledb:sync-versions --enrich');
        return back()->with('success', 'Sincronização com enriquecimento de metadados enfileirada (pode demorar).');
    }

    // ─── Queries ─────────────────────────────────────────────────────────────

    /**
     * Jogos que temos em B2 mas cuja versão do titledb é maior que a que temos.
     * Retorna: base_titleid, our_latest, titledb_latest, gap, title
     */
    private function missingUpdatesQuery(string $search)
    {
        $query = DB::table('games as g')
            ->join('titledb_versions as tv', function ($join) {
                // O titleid do update é a base com sufixo 800
                $join->on(DB::raw("CONCAT(SUBSTRING(g.titleid, 1, 13), '800')"), '=', 'tv.titleid')
                     ->where('tv.type', '=', 'update');
            })
            ->leftJoin(
                DB::raw('(SELECT base_title_id, MAX(version_int) as our_max FROM game_updates WHERE storage_provider = \'b2\' GROUP BY base_title_id) as gu'),
                'gu.base_title_id', '=', 'g.titleid'
            )
            ->leftJoin('titledb_entries as te', DB::raw('LOWER(te.titleid)'), '=', DB::raw('LOWER(g.titleid)'))
            ->where('g.storage_provider', 'b2')
            ->where('g.status', 'active')
            ->whereNull('g.deleted_at')
            ->whereRaw('tv.version_int > COALESCE(gu.our_max, 0)')
            ->select([
                'g.titleid as base_titleid',
                'g.title as game_title',
                'te.title as titledb_title',
                'te.icon_url',
                DB::raw('COALESCE(gu.our_max, 0) as our_latest'),
                'tv.version_int as titledb_latest',
                DB::raw('tv.version_int - COALESCE(gu.our_max, 0) as gap'),
            ])
            ->orderByDesc('gap');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('g.title', 'like', "%{$search}%")
                  ->orWhere('te.title', 'like', "%{$search}%")
                  ->orWhere('g.titleid', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    /**
     * TitleIDs base que estão no titledb mas não temos em B2.
     * Retorna: titleid, title (do titledb_entries ou NULL), icon_url, latest_update
     */
    private function missingTitlesQuery(string $search)
    {
        $query = DB::table('titledb_versions as tv')
            ->leftJoin('games as g', function ($join) {
                $join->on('g.titleid', '=', 'tv.titleid')
                     ->where('g.storage_provider', '=', 'b2')
                     ->whereNull('g.deleted_at');
            })
            ->leftJoin('titledb_entries as te', DB::raw('LOWER(te.titleid)'), '=', DB::raw('LOWER(tv.titleid)'))
            // Latest update version for this base game
            ->leftJoin('titledb_versions as tv_upd', function ($join) {
                $join->on(DB::raw("CONCAT(SUBSTRING(tv.titleid, 1, 13), '800')"), '=', 'tv_upd.titleid')
                     ->where('tv_upd.type', '=', 'update');
            })
            ->where('tv.type', 'base')
            ->whereNull('g.id')
            ->select([
                'tv.titleid',
                'te.title as titledb_title',
                'te.icon_url',
                'te.publisher',
                'te.release_date',
                'te.rating',
                DB::raw('COALESCE(tv_upd.version_int, 0) as latest_update_version'),
            ])
            ->orderByDesc('te.rating');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('te.title', 'like', "%{$search}%")
                  ->orWhere('tv.titleid', 'like', "%{$search}%")
                  ->orWhere('te.publisher', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    // ─── Stats ───────────────────────────────────────────────────────────────

    private function buildStats(): array
    {
        $totalInTitledb = TitledbVersion::where('type', 'base')->count();

        $totalInB2 = Game::where('storage_provider', 'b2')
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->count();

        // Jogos em B2 que têm update mais novo no titledb
        $needsUpdate = DB::table('games as g')
            ->join('titledb_versions as tv', function ($join) {
                $join->on(DB::raw("CONCAT(SUBSTRING(g.titleid, 1, 13), '800')"), '=', 'tv.titleid')
                     ->where('tv.type', '=', 'update');
            })
            ->leftJoin(
                DB::raw('(SELECT base_title_id, MAX(version_int) as our_max FROM game_updates WHERE storage_provider = \'b2\' GROUP BY base_title_id) as gu'),
                'gu.base_title_id', '=', 'g.titleid'
            )
            ->where('g.storage_provider', 'b2')
            ->where('g.status', 'active')
            ->whereNull('g.deleted_at')
            ->whereRaw('tv.version_int > COALESCE(gu.our_max, 0)')
            ->count();

        // Títulos no titledb que não temos
        $missingCount = DB::table('titledb_versions as tv')
            ->leftJoin('games as g', function ($join) {
                $join->on('g.titleid', '=', 'tv.titleid')
                     ->where('g.storage_provider', '=', 'b2')
                     ->whereNull('g.deleted_at');
            })
            ->where('tv.type', 'base')
            ->whereNull('g.id')
            ->count();

        // Quantos do titledb têm metadados (título conhecido)
        $withMetadata = DB::table('titledb_versions as tv')
            ->join('titledb_entries as te', DB::raw('LOWER(te.titleid)'), '=', DB::raw('LOWER(tv.titleid)'))
            ->where('tv.type', 'base')
            ->whereNotNull('te.title')
            ->count();

        return compact('totalInTitledb', 'totalInB2', 'needsUpdate', 'missingCount', 'withMetadata');
    }
}
