<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReferralCommercialAdminController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $donationAgg = DB::table('donations as d')
            ->selectRaw('d.referral_user_id')
            ->selectRaw('COUNT(*) as referral_sales_count')
            ->selectRaw('COUNT(DISTINCT d.user_id) as referred_buyers_count')
            ->selectRaw('COALESCE(SUM(d.amount), 0) as gross_revenue')
            ->selectRaw('COALESCE(SUM(d.referral_commission_amount), 0) as commission_generated')
            ->selectRaw('COALESCE(SUM(d.referral_discount_applied), 0) as discount_generated')
            ->selectRaw('COALESCE(SUM(d.referral_bonus_bytes), 0) as bonus_bytes_generated')
            ->selectRaw('MAX(d.paid_at) as last_referral_at')
            ->whereNotNull('d.referral_user_id')
            ->where('d.status', 'approved')
            ->whereNotNull('d.paid_at')
            ->groupBy('d.referral_user_id');

        $referrerQuery = User::query()
            ->from('users')
            ->leftJoinSub($donationAgg, 'ref_stats', function ($join) {
                $join->on('ref_stats.referral_user_id', '=', 'users.id');
            })
            ->selectRaw('users.id')
            ->selectRaw('users.name')
            ->selectRaw('users.email')
            ->selectRaw('users.type')
            ->selectRaw('users.referral_code')
            ->selectRaw('COALESCE(users.referral_commission_balance, 0) as referral_commission_balance')
            ->selectRaw('COALESCE(ref_stats.referral_sales_count, 0) as referral_sales_count')
            ->selectRaw('COALESCE(ref_stats.referred_buyers_count, 0) as referred_buyers_count')
            ->selectRaw('COALESCE(ref_stats.gross_revenue, 0) as gross_revenue')
            ->selectRaw('COALESCE(ref_stats.commission_generated, 0) as commission_generated')
            ->selectRaw('COALESCE(ref_stats.discount_generated, 0) as discount_generated')
            ->selectRaw('COALESCE(ref_stats.bonus_bytes_generated, 0) as bonus_bytes_generated')
            ->selectRaw('ref_stats.last_referral_at as last_referral_at')
            ->selectSub(function ($query) {
                $query->from('users as referred_users')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('referred_users.referred_by_user_id', 'users.id');
            }, 'referred_accounts_count')
            ->where(function ($query) {
                $query->whereRaw('COALESCE(ref_stats.referral_sales_count, 0) > 0')
                    ->orWhereExists(function ($subQuery) {
                        $subQuery->from('users as referred_users')
                            ->selectRaw('1')
                            ->whereColumn('referred_users.referred_by_user_id', 'users.id');
                    });
            });

        if ($search !== '') {
            $normalized = Str::lower($search);
            $numericCandidate = ltrim($search, '#');

            $referrerQuery->where(function ($query) use ($normalized, $numericCandidate) {
                $query->whereRaw("LOWER(TRIM(COALESCE(users.name, ''))) LIKE ?", ['%' . $normalized . '%'])
                    ->orWhereRaw("LOWER(TRIM(COALESCE(users.email, ''))) LIKE ?", ['%' . $normalized . '%'])
                    ->orWhereRaw("LOWER(TRIM(COALESCE(users.referral_code, ''))) LIKE ?", ['%' . $normalized . '%']);

                if (ctype_digit($numericCandidate)) {
                    $query->orWhere('users.id', (int) $numericCandidate);
                }
            });
        }

        $referrerQuery
            ->orderByDesc('commission_generated')
            ->orderByDesc('gross_revenue')
            ->orderByDesc('referral_sales_count')
            ->orderBy('users.id');

        $referrers = $referrerQuery->paginate(30)->withQueryString();

        $globalSummary = DB::table('donations as d')
            ->whereNotNull('d.referral_user_id')
            ->where('d.status', 'approved')
            ->whereNotNull('d.paid_at')
            ->selectRaw('COUNT(*) as referral_sales_total')
            ->selectRaw('COUNT(DISTINCT d.referral_user_id) as active_referrers_total')
            ->selectRaw('COUNT(DISTINCT d.user_id) as referred_buyers_total')
            ->selectRaw('COALESCE(SUM(d.amount), 0) as gross_revenue_total')
            ->selectRaw('COALESCE(SUM(d.referral_commission_amount), 0) as commission_generated_total')
            ->selectRaw('COALESCE(SUM(d.referral_discount_applied), 0) as discount_generated_total')
            ->selectRaw('COALESCE(SUM(d.referral_bonus_bytes), 0) as bonus_bytes_total')
            ->first();

        $totalReferredAccounts = (int) User::query()
            ->whereNotNull('referred_by_user_id')
            ->count();

        return view('admin.commercial.referrals', [
            'referrers' => $referrers,
            'search' => $search,
            'summary' => $globalSummary,
            'totalReferredAccounts' => $totalReferredAccounts,
        ]);
    }
}
