<?php

namespace App\Http\Controllers;

use App\Models\DeviceCode;
use App\Models\Game;
use App\Models\GameDlc;
use App\Models\GameShare;
use App\Models\GameUpdate;
use App\Models\ModuleBuild;
use App\Models\TinfoilResource;
use App\Support\StorageProviderCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class GameShareController extends Controller
{
    private const COMMUNITY_PROVIDERS = StorageProviderCatalog::COMMUNITY;
    private const CATALOG_SORTS = ['featured', 'recent', 'downloads', 'release_year_desc', 'title_asc', 'title_desc', 'mirrors_desc'];
    private const AGE_RATING_OPTIONS = ['', 'L', '10+', '12+', '14+', '16+', '18+'];

    public function community(Request $request)
    {
        $user = Auth::user();
        $canUseSysmoduleQueue = $user->hasReachedAnnualSupport();

        $activeConsole = $request->query('console');
        if (empty($activeConsole) && !$request->has('q')) {
            $activeConsole = 'Switch';
        }

        $letters = array_merge(['#'], range('A', 'Z'));
        $letterRequest = strtoupper(substr($request->query('letter', ''), 0, 1));
        $activeLetter = in_array($letterRequest, $letters, true) ? $letterRequest : null;
        $activeTab = strtolower(trim((string) $request->query('tab', 'all')));
        if (!in_array($activeTab, ['all', 'genre'], true)) {
            $activeTab = 'all';
        }
        $selectedGenres = $this->selectedGenresFromRequest($request);
        $activeGenre = count($selectedGenres) === 1 ? $selectedGenres[0] : '';
        $activeYear = (int) $request->query('year', 0);
        $activeYearRange = $this->normalizeYearRange((string) $request->query('year_range', ''));
        $activeSizeBucket = $this->normalizeSizeBucket((string) $request->query('size_bucket', ''));
        $activeAgeRating = $this->normalizeAgeRatingFilter((string) $request->query('age_rating', ''));
        $activeEshop = strtolower(trim((string) $request->query('eshop', '')));
        $activeSort = $this->normalizeCatalogSort((string) $request->query('sort', 'featured'));
        if (!in_array($activeEshop, ['br', 'missing', 'priced'], true)) {
            $activeEshop = null;
        }

        $allConsoles = DB::table('games')
            ->join('game_shares', 'games.id', '=', 'game_shares.game_id')
            ->where('game_shares.is_active', true)

            ->where('games.status', 'active')
            ->whereIn('games.storage_provider', self::COMMUNITY_PROVIDERS)
            ->select('games.console')
            ->distinct()
            ->pluck('games.console')
            ->map(fn($c) => trim((string)$c) ?: 'Switch')
            ->unique()
            ->toArray();
        $allConsoles = array_filter($allConsoles, fn($c) => $c !== 'Switch');
        sort($allConsoles);
        array_unshift($allConsoles, 'Switch');

        $baseQuery = Game::query()
            ->join('game_shares', 'games.id', '=', 'game_shares.game_id')
            ->where('game_shares.is_active', true)
            
            ->where('games.status', 'active');

        if ($activeConsole && $activeConsole !== 'all') {
            $baseQuery->where('games.console', $activeConsole);
        }

        $baseQuery->whereIn('games.storage_provider', self::COMMUNITY_PROVIDERS);

        $search = $request->query('q');
        if (!empty($search)) {
            $like = '%' . str_replace('%', '\\%', $search) . '%';
            $baseQuery->where(function ($q) use ($like) {
                $q->where('games.title', 'like', $like)
                    ->orWhere('games.titleid', 'like', $like)
                    ->orWhere('games.filename', 'like', $like)
                    ->orWhere('game_shares.description', 'like', $like);
            });
        }

        if ($activeLetter) {
            $base = "LEFT(COALESCE(NULLIF(games.title, ''), games.filename, ''), 1)";
            if ($activeLetter === '#') {
                $baseQuery->whereRaw("($base = '' OR $base REGEXP '^[^A-Za-z]')");
            } else {
                $baseQuery->whereRaw("UPPER($base) = ?", [$activeLetter]);
            }
        }

        if ($activeEshop !== null && Schema::hasTable('eshop_titles')) {
            if ($activeEshop === 'br') {
                $baseQuery->whereExists(function ($eshop) {
                    $eshop->select(DB::raw(1))
                        ->from('eshop_titles')
                        ->whereColumn('eshop_titles.nsuid', 'games.eshop_nsuid')
                        ->whereRaw("UPPER(TRIM(COALESCE(eshop_titles.region, ''))) = 'BR'");
                });
            } elseif ($activeEshop === 'priced') {
                $baseQuery->whereExists(function ($eshop) {
                    $eshop->select(DB::raw(1))
                        ->from('eshop_titles')
                        ->whereColumn('eshop_titles.nsuid', 'games.eshop_nsuid')
                        ->whereRaw("UPPER(TRIM(COALESCE(eshop_titles.region, ''))) = 'BR'")
                        ->where(function ($price) {
                            $price->whereNotNull('eshop_titles.price_discount')
                                ->orWhereNotNull('eshop_titles.price_base');
                        });
                });
            } else {
                $baseQuery->where(function ($missing) {
                    $missing->whereNull('games.eshop_nsuid')
                        ->orWhereRaw("TRIM(COALESCE(games.eshop_nsuid, '')) = ''")
                        ->orWhereNotExists(function ($eshop) {
                            $eshop->select(DB::raw(1))
                                ->from('eshop_titles')
                                ->whereColumn('eshop_titles.nsuid', 'games.eshop_nsuid')
                                ->whereRaw("UPPER(TRIM(COALESCE(eshop_titles.region, ''))) = 'BR'");
                        });
                });
            }
        }

        $availableGenres = $this->buildGenreFacets(clone $baseQuery);

        $this->applyGenreFilter($baseQuery, $selectedGenres);
        $this->applyYearRangeFilter($baseQuery, $activeYearRange);
        $this->applySizeBucketFilter($baseQuery, $activeSizeBucket);
        $this->applyAgeRatingFilter($baseQuery, $activeAgeRating);

        $availableYears = (clone $baseQuery)
            ->join('retro_game_metadata as rm', 'rm.titleid', '=', 'games.titleid')
            ->selectRaw('rm.release_year as release_year')
            ->whereNotNull('rm.release_year')
            ->where('rm.release_year', '>', 0)
            ->groupBy('rm.release_year')
            ->orderByDesc('rm.release_year')
            ->limit(40)
            ->pluck('release_year');

        if ($activeYear > 0) {
            $baseQuery->whereHas('retroMetadata', function ($retro) use ($activeYear) {
                $retro->where('release_year', $activeYear);
            });
        }

        $baseQuery->leftJoin('retro_game_metadata as catalog_rm', 'catalog_rm.titleid', '=', 'games.titleid');

        $downloadStats = $this->downloadStatsSubquery();
        $baseQuery->leftJoinSub($downloadStats, 'download_stats', 'download_stats.titleid', '=', 'games.titleid');


        $baseQuery->select([
            'games.titleid',
            'games.console',
            DB::raw('MAX(games.title) as title'),
            DB::raw('MAX(games.id) as representative_id'),
            DB::raw("COUNT(DISTINCT LOWER(TRIM(COALESCE(NULLIF(games.storage_provider, ''), 'google')))) as mirrors_count"),
            DB::raw('MAX(game_shares.created_at) as latest_share'),
            DB::raw('MAX(game_shares.id) as representative_share_id'),
            DB::raw('MAX(catalog_rm.release_year) as release_year'),
            DB::raw('MAX(CAST(COALESCE(games.fileSize, 0) AS UNSIGNED)) as package_size_bytes'),
            DB::raw('0 as library_additions_count'),
            DB::raw('MAX(COALESCE(download_stats.downloads_count, 0)) as download_grants_count'),
            DB::raw('MAX(COALESCE(download_stats.downloads_score, 0)) as top_downloads_score'),
            DB::raw('(
                (MAX(COALESCE(download_stats.downloads_count, 0)) * 8) +
                (COUNT(game_shares.id) * 5) +
                (CASE
                    WHEN MAX(game_shares.created_at) >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 18
                    WHEN MAX(game_shares.created_at) >= DATE_SUB(NOW(), INTERVAL 90 DAY) THEN 10
                    ELSE 0
                END) +
                (CASE
                    WHEN MAX(catalog_rm.release_year) >= YEAR(CURDATE()) - 1 THEN 10
                    WHEN MAX(catalog_rm.release_year) >= YEAR(CURDATE()) - 4 THEN 5
                    ELSE 0
                END)
            ) as featured_score'),
        ]);
        $baseQuery->groupByRaw('IFNULL(games.titleid, games.id), games.console');
        $this->applyCatalogSort($baseQuery, $activeSort);

        $groupedGames = $baseQuery->paginate(24);

        $titleIds = $groupedGames->pluck('titleid')->filter()->unique()->values()->all();

        $saveProgressByTitle = !empty($titleIds)
            ? \App\Models\Save::query()
                ->where('user_id', $user->id)
                ->whereIn(DB::raw('UPPER(TRIM(title_id))'), array_map('strtoupper', $titleIds))
                ->whereNotNull('progress_percent')
                ->selectRaw('UPPER(TRIM(title_id)) as tid, MAX(progress_percent) as progress')
                ->groupBy('tid')
                ->pluck('progress', 'tid')
            : collect();
        $representativeIds = $groupedGames->pluck('representative_id')->filter()->unique()->values()->all();

        $games = Game::with(['updates', 'dlcs', 'gameData', 'retroMetadata', 'purchaseLinks'])
            ->whereIn('id', $representativeIds)
            ->get()
            ->keyBy('id');

        $userGameTitleIds = Game::query()
            
            ->where(function ($query) use ($user) {
                $query->where(function ($owned) use ($user) {
                    $owned->where('games.user_id', $user->id);
                })->orWhereExists(function ($linked) use ($user) {
                    $linked->select(DB::raw(1))
                        ->from('user_titles')
                        ->whereColumn('user_titles.titleid', 'games.titleid')
                        ->where('user_titles.user_id', $user->id);
                });
            })
            ->pluck('titleid')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $resources = TinfoilResource::whereIn('title_id', $titleIds)
            ->get()
            ->keyBy('title_id');

        $moduleBuilds = ModuleBuild::with(['entries' => fn($q) => $q->orderBy('module_type')])
            ->whereIn('title_id', $titleIds)
            ->get()
            ->groupBy('title_id');

        foreach ($groupedGames as $item) {
            $item->userHasGame = in_array($item->titleid, $userGameTitleIds, true);
            $item->representative_game = $games->get($item->representative_id);
            $item->representative_share_id = $item->representative_share_id;

            $resource = $resources->get($item->titleid);
            if ($resource) {
                $item->metadata = [
                    'banner_path' => $resource->banner_path ? Storage::disk('public')->url($resource->banner_path) : null,
                    'icon_path' => $resource->icon_path ? Storage::disk('public')->url($resource->icon_path) : null,
                    'description' => $resource->description,
                    'fields' => $resource->fields,
                ];
            } else {
                $item->metadata = null;
            }

            $item->modules = $moduleBuilds->get($item->titleid) ?? collect();
        }

        $eshopStats = [
            'enabled' => Schema::hasTable('eshop_titles'),
            'br' => 0,
            'priced' => 0,
            'missing' => 0,
        ];

        if ($eshopStats['enabled']) {
            $statsQuery = Game::query()
                ->join('game_shares', 'games.id', '=', 'game_shares.game_id')
                ->where('game_shares.is_active', true)
                
                ->where('games.status', 'active')
                ->whereIn('games.storage_provider', self::COMMUNITY_PROVIDERS);

            if ($activeConsole && $activeConsole !== 'all') {
                $statsQuery->where('games.console', $activeConsole);
            }
            if (!empty($search)) {
                $like = '%' . str_replace('%', '\\%', $search) . '%';
                $statsQuery->where(function ($q) use ($like) {
                    $q->where('games.title', 'like', $like)
                        ->orWhere('games.titleid', 'like', $like)
                        ->orWhere('games.filename', 'like', $like)
                        ->orWhere('game_shares.description', 'like', $like);
                });
            }
            if ($activeLetter) {
                $base = "LEFT(COALESCE(NULLIF(games.title, ''), games.filename, ''), 1)";
                if ($activeLetter === '#') {
                    $statsQuery->whereRaw("($base = '' OR $base REGEXP '^[^A-Za-z]')");
                } else {
                    $statsQuery->whereRaw("UPPER($base) = ?", [$activeLetter]);
                }
            }
            if ($activeGenre !== '') {
                $statsQuery->whereHas('retroMetadata', function ($retro) use ($activeGenre) {
                    $retro->where('genre', 'like', '%' . str_replace('%', '\\%', $activeGenre) . '%');
                });
            }
            if ($activeYear > 0) {
                $statsQuery->whereHas('retroMetadata', function ($retro) use ($activeYear) {
                    $retro->where('release_year', $activeYear);
                });
            }

            $eshopStats['br'] = (clone $statsQuery)->whereExists(function ($eshop) {
                $eshop->select(DB::raw(1))
                    ->from('eshop_titles')
                    ->whereColumn('eshop_titles.nsuid', 'games.eshop_nsuid')
                    ->whereRaw("UPPER(TRIM(COALESCE(eshop_titles.region, ''))) = 'BR'");
            })->distinct('games.titleid')->count('games.titleid');

            $eshopStats['priced'] = (clone $statsQuery)->whereExists(function ($eshop) {
                $eshop->select(DB::raw(1))
                    ->from('eshop_titles')
                    ->whereColumn('eshop_titles.nsuid', 'games.eshop_nsuid')
                    ->whereRaw("UPPER(TRIM(COALESCE(eshop_titles.region, ''))) = 'BR'")
                    ->where(function ($price) {
                        $price->whereNotNull('eshop_titles.price_discount')
                            ->orWhereNotNull('eshop_titles.price_base');
                    });
            })->distinct('games.titleid')->count('games.titleid');

            $eshopStats['missing'] = (clone $statsQuery)->where(function ($missing) {
                $missing->whereNull('games.eshop_nsuid')
                    ->orWhereRaw("TRIM(COALESCE(games.eshop_nsuid, '')) = ''")
                    ->orWhereNotExists(function ($eshop) {
                        $eshop->select(DB::raw(1))
                            ->from('eshop_titles')
                            ->whereColumn('eshop_titles.nsuid', 'games.eshop_nsuid')
                            ->whereRaw("UPPER(TRIM(COALESCE(eshop_titles.region, ''))) = 'BR'");
                    });
            })->distinct('games.titleid')->count('games.titleid');
        }

        return response()->view('shares.community', [
            'shares' => $groupedGames,
            'saveProgressByTitle' => $saveProgressByTitle,
            'allConsoles' => $allConsoles,
            'activeConsole' => $activeConsole,
            'activeTab' => $activeTab,
            'letters' => $letters,
            'activeLetter' => $activeLetter,
            'activeGenre' => $activeGenre,
            'selectedGenres' => $selectedGenres,
            'activeYear' => $activeYear,
            'activeYearRange' => $activeYearRange,
            'activeSizeBucket' => $activeSizeBucket,
            'activeAgeRating' => $activeAgeRating,
            'activeEshop' => $activeEshop,
            'activeSort' => $activeSort,
            'availableGenres' => $availableGenres,
            'availableYears' => $availableYears,
            'ageRatingOptions' => self::AGE_RATING_OPTIONS,
            'sortOptions' => $this->catalogSortOptions(),
            'yearRangeOptions' => $this->yearRangeOptions(),
            'sizeBucketOptions' => $this->sizeBucketOptions(),
            'eshopStats' => $eshopStats,
            'isPremiumDonor' => $user->hasReachedAnnualSupport(),
            'canUseSysmoduleQueue' => $canUseSysmoduleQueue,
            'sysmoduleQueueDevices' => $canUseSysmoduleQueue
                ? $this->resolveUserSysmoduleDevices($user->id)
                : collect(),
        ], 200, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => 'Fri, 01 Jan 1990 00:00:00 GMT',
        ]);
    }

    public function premium(Request $request)
    {
        $user = Auth::user();
        $canUseSysmoduleQueue = (bool) ($user?->hasReachedAnnualSupport());

        $isPremiumDonor = $this->hasEffectivePremiumAccess($user);
        $premiumSupportSnapshot = $user->annualSupportStatusSnapshot();

        $activeConsole = $request->query('console');
        if (empty($activeConsole) && !$request->has('q')) {
            $activeConsole = 'Switch';
        }

        $letters = array_merge(['#'], range('A', 'Z'));
        $letterRequest = strtoupper(substr($request->query('letter', ''), 0, 1));
        $activeLetter = in_array($letterRequest, $letters, true) ? $letterRequest : null;
        $activeTab = strtolower(trim((string) $request->query('tab', 'all')));
        if (!in_array($activeTab, ['all', 'genre'], true)) {
            $activeTab = 'all';
        }
        $selectedGenres = $this->selectedGenresFromRequest($request);
        $activeGenre = count($selectedGenres) === 1 ? $selectedGenres[0] : '';
        $activeYear = (int) $request->query('year', 0);
        $activeYearRange = $this->normalizeYearRange((string) $request->query('year_range', ''));
        $activeSizeBucket = $this->normalizeSizeBucket((string) $request->query('size_bucket', ''));
        $activeAgeRating = $this->normalizeAgeRatingFilter((string) $request->query('age_rating', ''));
        $activeEshop = strtolower(trim((string) $request->query('eshop', '')));
        $activeSort = $this->normalizeCatalogSort((string) $request->query('sort', 'featured'));
        if (!in_array($activeEshop, ['br', 'missing', 'priced'], true)) {
            $activeEshop = null;
        }

        // Get Consoles for Premium Games Only
        $allConsoles = DB::table('games')
            ->join('game_shares', 'games.id', '=', 'game_shares.game_id')
            ->where('game_shares.is_active', true)
            
            ->where('games.status', 'active')
            ->whereIn('games.storage_provider', $this->premiumProviders())
            ->select('games.console')
            ->distinct()
            ->pluck('games.console')
            ->map(fn($c) => trim((string)$c) ?: 'Switch')
            ->unique()
            ->toArray();
        $allConsoles = array_filter($allConsoles, fn($c) => $c !== 'Switch');
        sort($allConsoles);
        array_unshift($allConsoles, 'Switch');

        $baseQuery = Game::query()
            ->join('game_shares', 'games.id', '=', 'game_shares.game_id')
            ->where('game_shares.is_active', true)
            
            ->where('games.status', 'active')
            ->whereIn('games.storage_provider', $this->premiumProviders());

        if ($activeConsole && $activeConsole !== 'all') {
            $baseQuery->where('games.console', $activeConsole);
        }

        $search = $request->query('q');
        if (!empty($search)) {
            $like = '%' . str_replace('%', '\\%', $search) . '%';
            $baseQuery->where(function ($q) use ($like) {
                $q->where('games.title', 'like', $like)
                    ->orWhere('games.titleid', 'like', $like)
                    ->orWhere('games.filename', 'like', $like)
                    ->orWhere('game_shares.description', 'like', $like);
            });
        }

        if ($activeLetter) {
            $base = "LEFT(COALESCE(NULLIF(games.title, ''), games.filename, ''), 1)";
            if ($activeLetter === '#') {
                $baseQuery->whereRaw("($base = '' OR $base REGEXP '^[^A-Za-z]')");
            } else {
                $baseQuery->whereRaw("UPPER($base) = ?", [$activeLetter]);
            }
        }

        if ($activeEshop !== null && Schema::hasTable('eshop_titles')) {
            if ($activeEshop === 'br') {
                $baseQuery->whereExists(function ($eshop) {
                    $eshop->select(DB::raw(1))
                        ->from('eshop_titles')
                        ->whereColumn('eshop_titles.nsuid', 'games.eshop_nsuid')
                        ->whereRaw("UPPER(TRIM(COALESCE(eshop_titles.region, ''))) = 'BR'");
                });
            } elseif ($activeEshop === 'priced') {
                $baseQuery->whereExists(function ($eshop) {
                    $eshop->select(DB::raw(1))
                        ->from('eshop_titles')
                        ->whereColumn('eshop_titles.nsuid', 'games.eshop_nsuid')
                        ->whereRaw("UPPER(TRIM(COALESCE(eshop_titles.region, ''))) = 'BR'")
                        ->where(function ($price) {
                            $price->whereNotNull('eshop_titles.price_discount')
                                ->orWhereNotNull('eshop_titles.price_base');
                        });
                });
            } else {
                $baseQuery->where(function ($missing) {
                    $missing->whereNull('games.eshop_nsuid')
                        ->orWhereRaw("TRIM(COALESCE(games.eshop_nsuid, '')) = ''")
                        ->orWhereNotExists(function ($eshop) {
                            $eshop->select(DB::raw(1))
                                ->from('eshop_titles')
                                ->whereColumn('eshop_titles.nsuid', 'games.eshop_nsuid')
                                ->whereRaw("UPPER(TRIM(COALESCE(eshop_titles.region, ''))) = 'BR'");
                        });
                });
            }
        }

        $availableGenres = $this->buildGenreFacets(clone $baseQuery);

        $this->applyGenreFilter($baseQuery, $selectedGenres);
        $this->applyYearRangeFilter($baseQuery, $activeYearRange);
        $this->applySizeBucketFilter($baseQuery, $activeSizeBucket);
        $this->applyAgeRatingFilter($baseQuery, $activeAgeRating);

        $availableYears = (clone $baseQuery)
            ->join('retro_game_metadata as rm', 'rm.titleid', '=', 'games.titleid')
            ->selectRaw('rm.release_year as release_year')
            ->whereNotNull('rm.release_year')
            ->where('rm.release_year', '>', 0)
            ->groupBy('rm.release_year')
            ->orderByDesc('rm.release_year')
            ->limit(40)
            ->pluck('release_year');

        if ($activeYear > 0) {
            $baseQuery->whereHas('retroMetadata', function ($retro) use ($activeYear) {
                $retro->where('release_year', $activeYear);
            });
        }

        $baseQuery->leftJoin('retro_game_metadata as catalog_rm', 'catalog_rm.titleid', '=', 'games.titleid');

        $downloadStats = $this->downloadStatsSubquery();
        $baseQuery->leftJoinSub($downloadStats, 'download_stats', 'download_stats.titleid', '=', 'games.titleid');


        $baseQuery->select([
            'games.titleid',
            'games.console',
            DB::raw('MAX(games.title) as title'),
            DB::raw('MAX(games.id) as representative_id'),
            DB::raw("COUNT(DISTINCT LOWER(TRIM(COALESCE(NULLIF(games.storage_provider, ''), 'google')))) as mirrors_count"),
            DB::raw('MAX(game_shares.created_at) as latest_share'),
            DB::raw('MAX(game_shares.id) as representative_share_id'),
            DB::raw('MAX(catalog_rm.release_year) as release_year'),
            DB::raw('MAX(CAST(COALESCE(games.fileSize, 0) AS UNSIGNED)) as package_size_bytes'),
            DB::raw('0 as library_additions_count'),
            DB::raw('MAX(COALESCE(download_stats.downloads_count, 0)) as download_grants_count'),
            DB::raw('MAX(COALESCE(download_stats.downloads_score, 0)) as top_downloads_score'),
            DB::raw('(
                (MAX(COALESCE(download_stats.downloads_count, 0)) * 8) +
                (COUNT(game_shares.id) * 5) +
                (CASE
                    WHEN MAX(game_shares.created_at) >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 18
                    WHEN MAX(game_shares.created_at) >= DATE_SUB(NOW(), INTERVAL 90 DAY) THEN 10
                    ELSE 0
                END) +
                (CASE
                    WHEN MAX(catalog_rm.release_year) >= YEAR(CURDATE()) - 1 THEN 10
                    WHEN MAX(catalog_rm.release_year) >= YEAR(CURDATE()) - 4 THEN 5
                    ELSE 0
                END)
            ) as featured_score'),
        ]);
        $baseQuery->groupByRaw('IFNULL(games.titleid, games.id), games.console');
        $this->applyCatalogSort($baseQuery, $activeSort);

        $groupedGames = $baseQuery->paginate(24);

        $titleIds = $groupedGames->pluck('titleid')->filter()->unique()->values()->all();

        $saveProgressByTitle = !empty($titleIds)
            ? \App\Models\Save::query()
                ->where('user_id', $user->id)
                ->whereIn(DB::raw('UPPER(TRIM(title_id))'), array_map('strtoupper', $titleIds))
                ->whereNotNull('progress_percent')
                ->selectRaw('UPPER(TRIM(title_id)) as tid, MAX(progress_percent) as progress')
                ->groupBy('tid')
                ->pluck('progress', 'tid')
            : collect();
        $representativeIds = $groupedGames->pluck('representative_id')->filter()->unique()->values()->all();

        $games = Game::with(['updates', 'dlcs', 'gameData', 'retroMetadata', 'purchaseLinks'])
            ->whereIn('id', $representativeIds)
            ->get()
            ->keyBy('id');

        $userGameTitleIds = Game::query()
            
            ->where(function ($query) use ($user) {
                $query->where(function ($owned) use ($user) {
                    $owned->where('games.user_id', $user->id);
                })->orWhereExists(function ($linked) use ($user) {
                    $linked->select(DB::raw(1))
                        ->from('user_titles')
                        ->whereColumn('user_titles.titleid', 'games.titleid')
                        ->where('user_titles.user_id', $user->id);
                });
            })
            ->pluck('titleid')
            ->filter()
            ->unique()
            ->values()
            ->all();

        // Metadata logic (reused)
        $resources = TinfoilResource::whereIn('title_id', $titleIds)
            ->get()
            ->keyBy('title_id');

        $moduleBuilds = ModuleBuild::with(['entries' => fn($q) => $q->orderBy('module_type')])
            ->whereIn('title_id', $titleIds)
            ->get()
            ->groupBy('title_id');

        foreach ($groupedGames as $item) {
            $item->userHasGame = in_array($item->titleid, $userGameTitleIds, true);
            $item->representative_game = $games->get($item->representative_id);
            $item->representative_share_id = $item->representative_share_id; // Keeping the ID for adding

            $resource = $resources->get($item->titleid);
            if ($resource) {
                $item->metadata = [
                    'banner_path' => $resource->banner_path ? Storage::disk('public')->url($resource->banner_path) : null,
                    'icon_path' => $resource->icon_path ? Storage::disk('public')->url($resource->icon_path) : null,
                    'description' => $resource->description,
                    'fields' => $resource->fields,
                ];
            } else {
                $item->metadata = null;
            }

            $item->modules = $moduleBuilds->get($item->titleid) ?? collect();
        }

        $eshopStats = [
            'enabled' => Schema::hasTable('eshop_titles'),
            'br' => 0,
            'priced' => 0,
            'missing' => 0,
        ];

        if ($eshopStats['enabled']) {
            $statsQuery = Game::query()
                ->join('game_shares', 'games.id', '=', 'game_shares.game_id')
                ->where('game_shares.is_active', true)
                
                ->where('games.status', 'active')
                ->whereIn('games.storage_provider', $this->premiumProviders());

            if ($activeConsole && $activeConsole !== 'all') {
                $statsQuery->where('games.console', $activeConsole);
            }
            if (!empty($search)) {
                $like = '%' . str_replace('%', '\\%', $search) . '%';
                $statsQuery->where(function ($q) use ($like) {
                    $q->where('games.title', 'like', $like)
                        ->orWhere('games.titleid', 'like', $like)
                        ->orWhere('games.filename', 'like', $like)
                        ->orWhere('game_shares.description', 'like', $like);
                });
            }
            if ($activeLetter) {
                $base = "LEFT(COALESCE(NULLIF(games.title, ''), games.filename, ''), 1)";
                if ($activeLetter === '#') {
                    $statsQuery->whereRaw("($base = '' OR $base REGEXP '^[^A-Za-z]')");
                } else {
                    $statsQuery->whereRaw("UPPER($base) = ?", [$activeLetter]);
                }
            }
            if ($activeGenre !== '') {
                $statsQuery->whereHas('retroMetadata', function ($retro) use ($activeGenre) {
                    $retro->where('genre', 'like', '%' . str_replace('%', '\\%', $activeGenre) . '%');
                });
            }
            if ($activeYear > 0) {
                $statsQuery->whereHas('retroMetadata', function ($retro) use ($activeYear) {
                    $retro->where('release_year', $activeYear);
                });
            }

            $eshopStats['br'] = (clone $statsQuery)->whereExists(function ($eshop) {
                $eshop->select(DB::raw(1))
                    ->from('eshop_titles')
                    ->whereColumn('eshop_titles.nsuid', 'games.eshop_nsuid')
                    ->whereRaw("UPPER(TRIM(COALESCE(eshop_titles.region, ''))) = 'BR'");
            })->distinct('games.titleid')->count('games.titleid');

            $eshopStats['priced'] = (clone $statsQuery)->whereExists(function ($eshop) {
                $eshop->select(DB::raw(1))
                    ->from('eshop_titles')
                    ->whereColumn('eshop_titles.nsuid', 'games.eshop_nsuid')
                    ->whereRaw("UPPER(TRIM(COALESCE(eshop_titles.region, ''))) = 'BR'")
                    ->where(function ($price) {
                        $price->whereNotNull('eshop_titles.price_discount')
                            ->orWhereNotNull('eshop_titles.price_base');
                    });
            })->distinct('games.titleid')->count('games.titleid');

            $eshopStats['missing'] = (clone $statsQuery)->where(function ($missing) {
                $missing->whereNull('games.eshop_nsuid')
                    ->orWhereRaw("TRIM(COALESCE(games.eshop_nsuid, '')) = ''")
                    ->orWhereNotExists(function ($eshop) {
                        $eshop->select(DB::raw(1))
                            ->from('eshop_titles')
                            ->whereColumn('eshop_titles.nsuid', 'games.eshop_nsuid')
                            ->whereRaw("UPPER(TRIM(COALESCE(eshop_titles.region, ''))) = 'BR'");
                    });
            })->distinct('games.titleid')->count('games.titleid');
        }

        return response()->view('shares.premium', [
            'shares' => $groupedGames,
            'saveProgressByTitle' => $saveProgressByTitle,
            'allConsoles' => $allConsoles,
            'activeConsole' => $activeConsole,
            'activeTab' => $activeTab,
            'letters' => $letters,
            'activeLetter' => $activeLetter,
            'activeGenre' => $activeGenre,
            'selectedGenres' => $selectedGenres,
            'activeYear' => $activeYear,
            'activeYearRange' => $activeYearRange,
            'activeSizeBucket' => $activeSizeBucket,
            'activeAgeRating' => $activeAgeRating,
            'activeEshop' => $activeEshop,
            'activeSort' => $activeSort,
            'availableGenres' => $availableGenres,
            'availableYears' => $availableYears,
            'ageRatingOptions' => self::AGE_RATING_OPTIONS,
            'sortOptions' => $this->catalogSortOptions(),
            'yearRangeOptions' => $this->yearRangeOptions(),
            'sizeBucketOptions' => $this->sizeBucketOptions(),
            'eshopStats' => $eshopStats,
            'isPremiumDonor' => $isPremiumDonor,
            'premiumSupportSnapshot' => $premiumSupportSnapshot,
            'canUseSysmoduleQueue' => $canUseSysmoduleQueue,
            'sysmoduleQueueDevices' => $canUseSysmoduleQueue
                ? $this->resolveUserSysmoduleDevices($user->id)
                : collect(),
        ], 200, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => 'Fri, 01 Jan 1990 00:00:00 GMT',
        ]);
    }

    public function communityDetailModal(Request $request, string $titleId)
    {
        return $this->sharedDetailModal($request, $titleId, self::COMMUNITY_PROVIDERS);
    }

    public function premiumDetailModal(Request $request, string $titleId)
    {
        return $this->sharedDetailModal($request, $titleId, $this->premiumProviders());
    }

    public function communityDetailPage(Request $request, string $titleId)
    {
        return $this->sharedDetailPage($request, $titleId, self::COMMUNITY_PROVIDERS, 'shares.community', false);
    }

    public function premiumDetailPage(Request $request, string $titleId)
    {
        return $this->sharedDetailPage($request, $titleId, $this->premiumProviders(), 'shares.premium', true);
    }

    public function addToLibrary(Request $request, $shareId)
    {
        $user = Auth::user();

        $share = GameShare::where('id', $shareId)
            ->where('is_active', true)
            ->with(['game.updates', 'game.dlcs'])
            ->firstOrFail();

        $sourceGame = $share->game;
        $usedCommunityB2Fallback = false;

        if ($this->shouldTryCommunityB2Fallback($sourceGame)) {
            $requestedGameId = (int) ($sourceGame->id ?? 0);
            $fallbackGame = $this->resolveCommunityB2FallbackGame($sourceGame);
            if ($fallbackGame) {
                $sourceGame = $fallbackGame;
                $usedCommunityB2Fallback = strtolower(trim((string) ($sourceGame->storage_provider ?? ''))) === 'b2';

                if ($usedCommunityB2Fallback && (int) $sourceGame->id !== $requestedGameId) {
                    \Log::info('Aplicada prioridade B2 para importacao da biblioteca comunitaria.', [
                        'requested_share_id' => (int) $share->id,
                        'requested_game_id' => $requestedGameId,
                        'fallback_game_id' => (int) $sourceGame->id,
                        'titleid' => (string) ($sourceGame->titleid ?? ''),
                        'import_user_id' => (int) ($user->id ?? 0),
                    ]);
                }
            }
        }

        $sourceTitleId = strtoupper(trim((string) $sourceGame->titleid));

        // Verificar se o usuário já possui este jogo (importado próprio ou vínculo de biblioteca por titleid)
        $alreadyOwnedOrLinked = Game::where('user_id', $user->id)
            ->whereRaw('UPPER(TRIM(titleid)) = ?', [$sourceTitleId])
            ->exists() || DB::table('user_titles')
            ->where('user_id', $user->id)
            ->whereRaw('UPPER(TRIM(titleid)) = ?', [$sourceTitleId])
            ->exists();

        if ($alreadyOwnedOrLinked) {
            return redirect()->back()
                ->with('warning', 'Você já possui este jogo em sua biblioteca!');
        }

        // Check if Premium (Bunny) and enforce donation logic
        // We allow games from the Community Library (even if premium mirror) to be added by anyone
        $isPremiumSource = StorageProviderCatalog::isPremium((string) $sourceGame->storage_provider);
        $isCommunityProvider = StorageProviderCatalog::isCommunity((string) $sourceGame->storage_provider);

        if ($isPremiumSource && !$isCommunityProvider && !$usedCommunityB2Fallback) {
            if (!$this->hasEffectivePremiumAccess($user)) {
                return redirect()->back()
                    ->with('error', 'Este jogo é exclusivo da Biblioteca Premium (assinatura, convite referral ou concessão manual).');
            }
        }

        try {
            DB::transaction(function () use ($sourceTitleId, $sourceGame, $share, $user) {
                DB::table('user_titles')->updateOrInsert(
                    [
                        'user_id' => (int) $user->id,
                        'titleid' => $sourceTitleId,
                    ],
                    [
                        'source_share_id' => (int) $share->id,
                        'updated_at' => now(),
                    ]
                );
            });

            app(\App\Services\Social\ActivityRecorder::class)
                ->recordLibrary((int) $user->id, $sourceTitleId, (string) ($sourceGame->title ?? ''));

            return redirect()->back()
                ->with('success', 'Jogo adicionado à sua biblioteca com sucesso!');

        } catch (\Exception $e) {
            \Log::error('Erro ao adicionar jogo da comunidade: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Erro ao adicionar jogo: ' . $e->getMessage());
        }
    }

    private function shouldTryCommunityB2Fallback(Game $game): bool
    {
        $provider = strtolower(trim((string) ($game->storage_provider ?? '')));
        if (!in_array($provider, self::COMMUNITY_PROVIDERS, true)) {
            return false;
        }

        return trim((string) ($game->titleid ?? '')) !== '';
    }

    private function resolveCommunityB2FallbackGame(Game $game): ?Game
    {
        $normalizedTitleId = strtoupper(trim((string) ($game->titleid ?? '')));
        if ($normalizedTitleId === '') {
            return null;
        }

        return Game::query()
            ->with(['updates', 'dlcs'])
            ->whereRaw('UPPER(TRIM(titleid)) = ?', [$normalizedTitleId])
            
            ->where('status', 'active')
            ->where('storage_provider', 'b2')
            ->whereExists(function ($share) {
                $share->select(DB::raw(1))
                    ->from('game_shares')
                    ->whereColumn('game_shares.game_id', 'games.id')
                    ->where('game_shares.is_active', true);
            })
            ->orderByDesc('id')
            ->first();
    }

    private function resolveUserSysmoduleDevices(int $userId): array
    {
        return DeviceCode::query()
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->whereIn('status', ['approved', 'active', 'enabled', 'ok'])
            ->orderByDesc('updated_at')
            ->get(['device_id', 'console_name', 'switch_model'])
            ->map(function (DeviceCode $device) {
                $name = trim((string) ($device->console_name ?? ''));
                $model = trim((string) ($device->switch_model ?? ''));

                return [
                    'device_id' => (string) $device->device_id,
                    'label' => $name !== '' ? $name : ('Switch ' . ((string) $device->device_id)),
                    'model' => $model !== '' ? $model : null,
                ];
            })
            ->values()
            ->all();
    }

    private function normalizeCatalogSort(string $sort): string
    {
        $sort = strtolower(trim($sort));

        return in_array($sort, self::CATALOG_SORTS, true) ? $sort : 'featured';
    }

    private function catalogSortOptions(): array
    {
        return [
            'featured' => __('Destaques'),
            'downloads' => __('Mais baixados'),
            'recent' => __('Novidades'),
            'release_year_desc' => __('Lançamento'),
            'mirrors_desc' => __('Mais fontes'),
            'title_asc' => __('Nome A-Z'),
            'title_desc' => __('Nome Z-A'),
        ];
    }

    private function applyCatalogSort($query, string $sort): void
    {
        switch ($sort) {
            case 'downloads':
                $query->orderByDesc('download_grants_count')
                    ->orderByDesc('top_downloads_score')
                    ->orderByDesc('latest_share')
                    ->orderBy('title');
                return;
            case 'recent':
                $query->orderByDesc('latest_share')
                    ->orderByDesc('download_grants_count')
                    ->orderBy('title');
                return;
            case 'release_year_desc':
                $query->orderByDesc(DB::raw('COALESCE(release_year, 0)'))
                    ->orderByDesc('download_grants_count')
                    ->orderBy('title');
                return;
            case 'title_desc':
                $query->orderByDesc('title');
                return;
            case 'mirrors_desc':
                $query->orderByDesc('mirrors_count')
                    ->orderByDesc('download_grants_count')
                    ->orderBy('title');
                return;
            case 'title_asc':
                $query->orderBy('title');
                return;
            case 'featured':
            default:
                $query->orderByDesc('featured_score')
                    ->orderByDesc('download_grants_count')
                    ->orderByDesc('latest_share')
                    ->orderByDesc(DB::raw('COALESCE(release_year, 0)'))
                    ->orderBy('title');
                return;
        }
    }

    private function downloadStatsSubquery()
    {
        return DB::table('download_grants as dg')
            ->selectRaw('dg.file_id as titleid, COUNT(*) as downloads_count, COALESCE(SUM(dg.bytes_accounted), 0) as downloads_score')
            ->whereIn('dg.status', ['active', 'completed'])
            ->groupBy('dg.file_id');
    }

    private function selectedGenresFromRequest(Request $request): array
    {
        $raw = $request->input('genres', []);
        if (!is_array($raw)) {
            $raw = [];
        }

        $single = trim((string) $request->query('genre', ''));
        if ($single !== '') {
            $raw[] = $single;
        }

        return collect($raw)
            ->map(fn ($genre) => trim((string) $genre))
            ->filter()
            ->unique()
            ->take(6)
            ->values()
            ->all();
    }

    private function normalizeAgeRatingFilter(string $value): ?string
    {
        $normalized = strtoupper(trim($value));
        if ($normalized === '') {
            return null;
        }

        return in_array($normalized, self::AGE_RATING_OPTIONS, true) && $normalized !== ''
            ? $normalized
            : null;
    }

    private function applyAgeRatingFilter($query, ?string $ageRating): void
    {
        if ($ageRating === null) {
            return;
        }

        $cap = $this->ageRatingRank($ageRating);
        $query->where(function ($ageQuery) use ($cap) {
            $ageQuery->whereRaw(
                "(CASE UPPER(TRIM(COALESCE(games.age_rating, ''))) " .
                "WHEN '18+' THEN 18 WHEN '16+' THEN 16 WHEN '14+' THEN 14 " .
                "WHEN '12+' THEN 12 WHEN '10+' THEN 10 WHEN 'L' THEN 0 ELSE 0 END) <= ?",
                [$cap]
            )->orWhereHas('gameData', function ($gd) use ($cap) {
                    $gd->whereRaw(
                        "(CASE UPPER(TRIM(COALESCE(age_rating, ''))) " .
                        "WHEN '18+' THEN 18 WHEN '16+' THEN 16 WHEN '14+' THEN 14 " .
                        "WHEN '12+' THEN 12 WHEN '10+' THEN 10 WHEN 'L' THEN 0 ELSE 0 END) <= ?",
                        [$cap]
                    );
                });
        });
    }

    private function ageRatingRank(string $rating): int
    {
        return match (strtoupper(trim($rating))) {
            'L' => 0,
            '10+' => 10,
            '12+' => 12,
            '14+' => 14,
            '16+' => 16,
            '18+' => 18,
            default => 0,
        };
    }

    private function applyGenreFilter($query, array $genres): void
    {
        if ($genres === []) {
            return;
        }

        $query->where(function ($genreQuery) use ($genres) {
            foreach ($genres as $genre) {
                $genreQuery->orWhereHas('retroMetadata', function ($retro) use ($genre) {
                    $retro->where('genre', 'like', '%' . str_replace('%', '\\%', $genre) . '%');
                });
            }
        });
    }

    private function buildGenreFacets($query)
    {
        $rows = $query
            ->join('retro_game_metadata as rm', 'rm.titleid', '=', 'games.titleid')
            ->whereNotNull('rm.genre')
            ->whereRaw("TRIM(rm.genre) <> ''")
            ->distinct()
            ->get([
                'games.titleid',
                DB::raw('rm.genre as genre'),
            ]);

        $counts = [];
        foreach ($rows as $row) {
            $titleId = strtoupper(trim((string) ($row->titleid ?? '')));
            if ($titleId === '') {
                continue;
            }

            foreach ($this->explodeGenres((string) ($row->genre ?? '')) as $genre) {
                $counts[$genre] ??= [];
                $counts[$genre][$titleId] = true;
            }
        }

        return collect($counts)
            ->map(fn (array $titles, string $genre) => (object) [
                'genre' => $genre,
                'games_count' => count($titles),
            ])
            ->sort(function ($a, $b) {
                $countCmp = $b->games_count <=> $a->games_count;
                if ($countCmp !== 0) {
                    return $countCmp;
                }

                return strnatcasecmp((string) $a->genre, (string) $b->genre);
            })
            ->take(40)
            ->values();
    }

    private function explodeGenres(string $genreString): array
    {
        return collect(preg_split('/\s*[,\/|]\s*/', $genreString))
            ->map(fn ($genre) => trim((string) $genre))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function normalizeYearRange(string $range): ?string
    {
        $range = trim($range);
        $options = array_keys($this->yearRangeOptions());

        return in_array($range, $options, true) ? $range : null;
    }

    private function yearRangeOptions(): array
    {
        $currentYear = (int) now()->year;

        return [
            '2023_' . $currentYear => __('2023 até hoje'),
            '2020_2022' => __('2020 a 2022'),
            '2015_2019' => __('2015 a 2019'),
            '2010_2014' => __('2010 a 2014'),
            '2000_2009' => __('2000 a 2009'),
            '1990_1999' => __('1990 a 1999'),
            '1980_1989' => __('1980 a 1989'),
            'before_1980' => __('Antes de 1980'),
        ];
    }

    private function applyYearRangeFilter($query, ?string $range): void
    {
        if ($range === null) {
            return;
        }

        if ($range === 'before_1980') {
            $query->whereHas('retroMetadata', fn ($retro) => $retro->where('release_year', '<', 1980));
            return;
        }

        [$from, $to] = array_pad(explode('_', $range, 2), 2, null);
        $fromYear = (int) $from;
        $toYear = (int) $to;
        if ($fromYear <= 0 || $toYear <= 0) {
            return;
        }

        $query->whereHas('retroMetadata', fn ($retro) => $retro->whereBetween('release_year', [$fromYear, $toYear]));
    }

    private function normalizeSizeBucket(string $bucket): ?string
    {
        $bucket = trim($bucket);
        $options = array_keys($this->sizeBucketOptions());

        return in_array($bucket, $options, true) ? $bucket : null;
    }

    private function sizeBucketOptions(): array
    {
        return [
            'under_4gb' => __('Até 4 GB'),
            '4_8gb' => __('4 a 8 GB'),
            '8_16gb' => __('8 a 16 GB'),
            '16gb_plus' => __('16+ GB'),
        ];
    }

    private function applySizeBucketFilter($query, ?string $bucket): void
    {
        if ($bucket === null) {
            return;
        }

        $gb = 1024 * 1024 * 1024;

        match ($bucket) {
            'under_4gb' => $query->whereRaw('CAST(COALESCE(games.fileSize, 0) AS UNSIGNED) < ?', [4 * $gb]),
            '4_8gb' => $query->whereRaw('CAST(COALESCE(games.fileSize, 0) AS UNSIGNED) BETWEEN ? AND ?', [4 * $gb, (8 * $gb) - 1]),
            '8_16gb' => $query->whereRaw('CAST(COALESCE(games.fileSize, 0) AS UNSIGNED) BETWEEN ? AND ?', [8 * $gb, (16 * $gb) - 1]),
            '16gb_plus' => $query->whereRaw('CAST(COALESCE(games.fileSize, 0) AS UNSIGNED) >= ?', [16 * $gb]),
            default => null,
        };
    }

    private function sharedDetailModal(Request $request, string $titleId, array $providers)
    {
        $payload = $this->resolveSharedDetailPayload($request, $titleId, $providers);

        return view('partials.modals.share_detail', [
            ...$payload,
        ]);
    }

    private function sharedDetailPage(Request $request, string $titleId, array $providers, string $backRoute, bool $isPremium): \Illuminate\Contracts\View\View
    {
        $payload = $this->resolveSharedDetailPayload($request, $titleId, $providers);

        return view('shares.game_detail_page', [
            ...$payload,
            'isPremium' => $isPremium,
            'backRoute' => $backRoute,
        ]);
    }

    private function resolveSharedDetailPayload(Request $request, string $titleId, array $providers): array
    {
        $normalizedTitleId = strtoupper(trim($titleId));

        $game = Game::with(['updates', 'dlcs', 'gameData', 'retroMetadata'])
            ->where('titleid', $normalizedTitleId)
            ->where('status', 'active')
            ->whereIn('storage_provider', $providers)
            ->whereExists(function ($share) {
                $share->select(DB::raw(1))
                    ->from('game_shares')
                    ->whereColumn('game_shares.game_id', 'games.id')
                    ->where('game_shares.is_active', true);
            })
            ->orderByDesc('id')
            ->firstOrFail();

        $normalizedProviders = collect($providers)
            ->map(fn ($provider) => strtolower(trim((string) $provider)))
            ->filter()
            ->values()
            ->all();

        $normalizedChildrenProviderFilter = function ($query) use ($normalizedProviders): void {
            $query->where(function ($providerQuery) use ($normalizedProviders) {
                $providerQuery->whereNull('storage_provider')
                    ->orWhereRaw("TRIM(COALESCE(storage_provider, '')) = ''");

                if (!empty($normalizedProviders)) {
                    $providerQuery->orWhereIn(DB::raw('LOWER(TRIM(COALESCE(storage_provider, \'\')))'), $normalizedProviders);
                }
            });
        };

        $updates = GameUpdate::query()
            ->whereRaw('UPPER(TRIM(base_title_id)) = ?', [$normalizedTitleId])
            ->where($normalizedChildrenProviderFilter)
            ->orderByDesc('version_int')
            ->orderByDesc('id')
            ->get();

        $dlcs = GameDlc::query()
            ->whereRaw('UPPER(TRIM(base_title_id)) = ?', [$normalizedTitleId])
            ->where($normalizedChildrenProviderFilter)
            ->orderBy('name')
            ->orderByDesc('id')
            ->get();

        $game->setRelation('updates', $updates);
        $game->setRelation('dlcs', $dlcs);

        $mirrorsCount = (int) (GameShare::query()
            ->join('games', 'games.id', '=', 'game_shares.game_id')
            ->where('game_shares.is_active', true)
            ->where('games.status', 'active')
            ->where('games.titleid', $normalizedTitleId)
            ->whereIn('games.storage_provider', $providers)
            ->selectRaw("COUNT(DISTINCT LOWER(TRIM(COALESCE(NULLIF(games.storage_provider, ''), 'google')))) as aggregate")
            ->value('aggregate') ?? 0);

        $hasGame = Game::where('user_id', (int) $request->user()->id)
            ->whereRaw('UPPER(TRIM(games.titleid)) = ?', [$normalizedTitleId])
            ->exists() || DB::table('user_titles')
            ->where('user_id', (int) $request->user()->id)
            ->whereRaw('UPPER(TRIM(titleid)) = ?', [$normalizedTitleId])
            ->exists();

        $firstShare = GameShare::query()
            ->where('game_id', $game->id)
            ->where('is_active', true)
            ->first();

        return [
            'game' => $game,
            'mirrorsCount' => $mirrorsCount,
            'hasGame' => $hasGame,
            'firstShare' => $firstShare,
            'isPremium' => $providers === $this->premiumProviders(),
            'isPremiumDonor' => $this->hasEffectivePremiumAccess($request->user()),
        ];
    }

    private function hasEffectivePremiumAccess($user): bool
    {
        if (!$user) {
            return false;
        }

        if ((bool) ($user->premium_grant_lifetime ?? false)) {
            return true;
        }

        if (method_exists($user, 'hasManualPremiumAccess') && $user->hasManualPremiumAccess()) {
            return true;
        }

        return $user->hasReachedAnnualSupport();
    }

    private function premiumProviders(): array
    {
        return StorageProviderCatalog::premium();
    }
}
