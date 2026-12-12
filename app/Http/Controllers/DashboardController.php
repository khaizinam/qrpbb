<?php

namespace App\Http\Controllers;

use App\Models\GroupBill;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public const ALLOWED_PER_PAGE = [10, 20, 50, 100];

    public const SORT_OPTIONS = [
        'created_desc' => 'Ngày tạo: Mới nhất',
        'created_asc' => 'Ngày tạo: Cũ nhất',
        'open_first' => 'Đang mở trước (mới nhất)',
        'menu_date_desc' => 'Ngày menu: Mới nhất',
        'menu_date_asc' => 'Ngày menu: Cũ nhất',
        'title_asc' => 'Tên menu: A → Z',
    ];

    /**
     * Show the authenticated user's dashboard with scalable SQL stats, filtering, sorting, and pagination.
     */
    public function index(Request $request): View
    {
        $user = $request->user()->load('setting');
        $now = now();

        // Read & normalize filter / sort / pagination parameters
        $search = trim((string) $request->query('q', ''));
        $createdDateInput = trim((string) $request->query('created_date', ''));
        $createdFromInput = trim((string) $request->query('created_from', ''));
        $createdToInput = trim((string) $request->query('created_to', ''));

        if ($createdDateInput !== '' && $createdFromInput === '' && $createdToInput === '') {
            $createdFromInput = $createdDateInput;
            $createdToInput = $createdDateInput;
        }

        $createdFrom = $this->parseDate($createdFromInput);
        $createdTo = $this->parseDate($createdToInput);

        $status = (string) $request->query('status', 'all');
        if (! in_array($status, ['all', 'open', 'scheduled', 'closed'], true)) {
            $status = 'all';
        }

        $sort = (string) $request->query('sort', 'created_desc');
        if (! array_key_exists($sort, self::SORT_OPTIONS)) {
            $sort = 'created_desc';
        }

        $perPage = (int) $request->query('per_page', 20);
        if (! in_array($perPage, self::ALLOWED_PER_PAGE, true)) {
            $perPage = 20;
        }

        // Summary stats computed purely in SQL so >1,000 menus stay O(1) in PHP memory
        $totalMenus = $user->menus()->count();

        $openMenusCount = $user->menus()
            ->where('is_open', true)
            ->where(fn ($query) => $query->whereNull('opens_at')->orWhere('opens_at', '<=', $now))
            ->where(fn ($query) => $query->whereNull('closes_at')->orWhere('closes_at', '>', $now))
            ->count();

        $totalBillsCount = GroupBill::query()
            ->join('menus', 'menus.id', '=', 'group_bills.menu_id')
            ->where('menus.user_id', $user->id)
            ->count();

        $orderStats = Order::query()
            ->join('menus', 'menus.id', '=', 'orders.menu_id')
            ->where('menus.user_id', $user->id)
            ->whereIn('orders.payment_status', Order::OFFICIAL_STATUSES)
            ->selectRaw(
                'COUNT(orders.id) AS official_orders_count, '
                . 'COALESCE(SUM(CASE '
                . 'WHEN orders.payment_status = ? THEN COALESCE(orders.paid_amount, orders.total_amount, 0) '
                . 'WHEN orders.payment_status = ? THEN COALESCE(orders.paid_amount, 0) '
                . 'ELSE 0 END), 0) AS confirmed_amount',
                [Order::STATUS_CONFIRMED, Order::STATUS_MISMATCH]
            )
            ->first();

        $totalOfficialOrders = (int) ($orderStats->official_orders_count ?? 0);
        $totalConfirmedAmount = (int) ($orderStats->confirmed_amount ?? 0);

        // Build scalable paginated menu query
        $menusQuery = $user->menus()
            ->withCount('items')
            ->withCount('groupBills')
            ->withCount([
                'orders as official_orders_count' => fn ($query) => $query->whereIn('payment_status', Order::OFFICIAL_STATUSES),
            ])
            ->withExists([
                'groupBills as has_closed_bill' => fn ($query) => $query->where('status', GroupBill::STATUS_CLOSED),
            ])
            ->with('latestGroupBill');

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $menusQuery->where('title', 'like', '%' . $escaped . '%');
        }

        if ($createdFrom !== null) {
            $menusQuery->where('created_at', '>=', $createdFrom->copy()->startOfDay());
        }

        if ($createdTo !== null) {
            $menusQuery->where('created_at', '<=', $createdTo->copy()->endOfDay());
        }

        if ($status === 'open') {
            $menusQuery
                ->where('is_open', true)
                ->where(fn ($query) => $query->whereNull('opens_at')->orWhere('opens_at', '<=', $now))
                ->where(fn ($query) => $query->whereNull('closes_at')->orWhere('closes_at', '>', $now));
        } elseif ($status === 'scheduled') {
            $menusQuery
                ->where('is_open', true)
                ->whereNotNull('opens_at')
                ->where('opens_at', '>', $now);
        } elseif ($status === 'closed') {
            $menusQuery->where(function ($query) use ($now) {
                $query->where('is_open', false)
                    ->orWhere(function ($q) use ($now) {
                        $q->where('is_open', true)
                            ->whereNotNull('closes_at')
                            ->where('closes_at', '<=', $now);
                    });
            });
        }

        match ($sort) {
            'created_asc' => $menusQuery->orderBy('created_at')->orderBy('id'),
            'open_first' => $menusQuery->orderByDesc('is_open')->orderByDesc('created_at')->orderByDesc('id'),
            'menu_date_desc' => $menusQuery->orderByDesc('menu_date')->orderByDesc('created_at')->orderByDesc('id'),
            'menu_date_asc' => $menusQuery->orderBy('menu_date')->orderBy('created_at')->orderBy('id'),
            'title_asc' => $menusQuery->orderBy('title')->orderByDesc('created_at')->orderByDesc('id'),
            default => $menusQuery->orderByDesc('created_at')->orderByDesc('id'),
        };

        $menus = $menusQuery->paginate($perPage)->withQueryString();

        $hasActiveFilters = $search !== ''
            || $createdFrom !== null
            || $createdTo !== null
            || $status !== 'all';

        return view('dashboard', [
            'user' => $user,
            'setting' => $user->setting,
            'menus' => $menus,
            'totalMenus' => $totalMenus,
            'openMenusCount' => $openMenusCount,
            'totalBillsCount' => $totalBillsCount,
            'totalOfficialOrders' => $totalOfficialOrders,
            'totalConfirmedAmount' => $totalConfirmedAmount,
            'filters' => [
                'q' => $search,
                'created_from' => $createdFrom?->toDateString() ?? '',
                'created_to' => $createdTo?->toDateString() ?? '',
                'status' => $status,
                'sort' => $sort,
                'per_page' => $perPage,
            ],
            'hasActiveFilters' => $hasActiveFilters,
            'sortOptions' => self::SORT_OPTIONS,
            'perPageOptions' => self::ALLOWED_PER_PAGE,
        ]);
    }

    /**
     * Safely parse a Y-m-d date string in the application timezone.
     */
    protected function parseDate(string $value): ?Carbon
    {
        if ($value === '') {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('!Y-m-d', $value);

            return $parsed && $parsed->format('Y-m-d') === $value ? $parsed : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
