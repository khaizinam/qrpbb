<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the authenticated user's dashboard with menus, bills, and summary stats.
     */
    public function index(Request $request): View
    {
        $user = $request->user()->load('setting');

        $menus = $user->menus()
            ->withCount('items')
            ->withCount('groupBills')
            ->with([
                'groupBills' => fn ($query) => $query->orderByDesc('bill_date')->orderByDesc('id'),
                'orders' => fn ($query) => $query
                    ->whereIn('payment_status', Order::OFFICIAL_STATUSES)
                    ->select(['id', 'menu_id', 'group_bill_id', 'total_amount', 'paid_amount', 'payment_status']),
            ])
            ->orderByDesc('is_open')
            ->orderByDesc('menu_date')
            ->orderByDesc('id')
            ->get();

        $totalOfficialOrders = $menus->sum(fn ($menu) => $menu->orders->count());
        $totalConfirmedAmount = $menus->sum(function ($menu) {
            return $menu->orders->sum(function ($order) {
                if ($order->payment_status === Order::STATUS_CONFIRMED) {
                    return (int) ($order->paid_amount ?? $order->total_amount);
                }
                if ($order->payment_status === Order::STATUS_MISMATCH) {
                    return (int) ($order->paid_amount ?? 0);
                }
                return 0;
            });
        });

        return view('dashboard', [
            'user' => $user,
            'setting' => $user->setting,
            'menus' => $menus,
            'totalMenus' => $menus->count(),
            'openMenusCount' => $menus->filter(fn ($m) => $m->isCurrentlyOpen())->count(),
            'totalBillsCount' => $menus->sum('group_bills_count'),
            'totalOfficialOrders' => $totalOfficialOrders,
            'totalConfirmedAmount' => $totalConfirmedAmount,
        ]);
    }
}
