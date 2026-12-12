<?php

namespace App\Http\Controllers;

use App\Models\GroupBill;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\OrderItem;
use App\Models\PaymentTransaction;
use App\Services\ReconciliationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function __construct(
        protected ReconciliationService $reconciliationService,
    ) {}

    /**
     * Show the form to create a new menu (requires SePay settings to be completed first).
     */
    public function create(Request $request): View|RedirectResponse
    {
        $setting = $request->user()->setting()->first();

        if (! $setting || ! $setting->isSepayConfigured()) {
            return redirect()->route('settings.edit')
                ->with('error', 'Vui lòng hoàn tất cài đặt SePay (Secret Key, Mã ngân hàng, Số tài khoản, Tên chủ sở hữu, Prefix) trước khi tạo menu.');
        }

        return view('menus.create', [
            'setting' => $setting,
            'defaultDate' => Carbon::today()->toDateString(),
        ]);
    }

    /**
     * Store a newly created menu with optional auto open/close schedule, items, and initial GroupBill.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $setting = $user->setting()->first();

        if (! $setting || ! $setting->isSepayConfigured()) {
            return redirect()->route('settings.edit')
                ->with('error', 'Bạn cần cài đặt đầy đủ thông tin SePay trước khi tạo menu.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'menu_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:2000'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date', Rule::when($request->filled('opens_at'), ['after:opens_at'])],
            'items' => ['nullable', 'array'],
            'items.*.name' => ['nullable', 'string', 'max:200'],
            'items.*.price' => ['nullable', 'integer', 'min:0'],
            'bulk_items' => ['nullable', 'string', 'max:20000'],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề menu.',
            'menu_date.required' => 'Vui lòng chọn ngày cho menu.',
            'closes_at.after' => 'Thời gian tự khóa menu phải sau thời gian tự mở.',
            'items.*.price.integer' => 'Giá món phải là số nguyên VND.',
            'items.*.price.min' => 'Giá món không được âm.',
        ]);

        $bulkItems = MenuItem::parseBulkText($validated['bulk_items'] ?? null);

        $menu = DB::transaction(function () use ($validated, $bulkItems, $user, $setting) {
            $menu = Menu::create([
                'user_id' => $user->id,
                'title' => trim($validated['title']),
                'menu_date' => $validated['menu_date'],
                'description' => $validated['description'] ?? null,
                'share_token' => $this->reconciliationService->generateUniqueShareToken(),
                'bank_code' => $setting?->default_bank_code,
                'bank_account_number' => $setting?->default_bank_account_number,
                'bank_account_name' => $setting?->default_bank_account_name,
                'is_open' => true,
                'opens_at' => ! empty($validated['opens_at']) ? Carbon::parse($validated['opens_at']) : null,
                'closes_at' => ! empty($validated['closes_at']) ? Carbon::parse($validated['closes_at']) : null,
            ]);

            $sort = 1;
            foreach ($validated['items'] ?? [] as $row) {
                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $menu->items()->create([
                    'name' => $name,
                    'price' => (int) ($row['price'] ?? 0),
                    'is_available' => true,
                    'sort_order' => $sort++,
                ]);
            }

            foreach ($bulkItems as $row) {
                $menu->items()->create([
                    'name' => $row['name'],
                    'price' => $row['price'],
                    'is_available' => true,
                    'sort_order' => $sort++,
                ]);
            }

            GroupBill::create([
                'menu_id' => $menu->id,
                'title' => $menu->title,
                'bill_date' => $menu->menu_date->toDateString(),
                'status' => GroupBill::STATUS_OPEN,
            ]);

            return $menu;
        });

        return redirect()->route('menus.edit', $menu)
            ->with('success', 'Đã tạo menu mới! Bạn có thể thêm/sửa món hoặc chia sẻ link đặt món ngay.');
    }

    /**
     * Show the menu management page.
     */
    public function edit(Request $request, Menu $menu): View
    {
        $this->authorize('update', $menu);

        $menu->load([
            'items',
            'groupBills' => fn ($query) => $query->withCount([
                'orders as official_orders_count' => fn ($q) => $q->whereIn('payment_status', \App\Models\Order::OFFICIAL_STATUSES),
            ])->orderByDesc('bill_date')->orderByDesc('id'),
        ]);

        return view('menus.edit', [
            'menu' => $menu,
            'setting' => $request->user()->setting,
            'activeBill' => $menu->activeBill(),
            'shareUrl' => route('public.menu.show', ['shareToken' => $menu->share_token]),
            'todayDate' => Carbon::today()->toDateString(),
        ]);
    }

    /**
     * Update menu metadata and auto open/close schedule.
     */
    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $this->authorize('update', $menu);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'menu_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:2000'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date', Rule::when($request->filled('opens_at'), ['after:opens_at'])],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề menu.',
            'menu_date.required' => 'Vui lòng chọn ngày cho menu.',
            'closes_at.after' => 'Thời gian tự khóa menu phải sau thời gian tự mở.',
        ]);

        $menu->update([
            'title' => trim($validated['title']),
            'menu_date' => $validated['menu_date'],
            'description' => $validated['description'] ?? null,
            'opens_at' => ! empty($validated['opens_at']) ? Carbon::parse($validated['opens_at']) : null,
            'closes_at' => ! empty($validated['closes_at']) ? Carbon::parse($validated['closes_at']) : null,
        ]);

        return redirect()->route('menus.edit', $menu)
            ->with('success', 'Đã cập nhật thông tin & lịch đóng/mở menu.');
    }

    /**
     * Toggle menu open/closed status; handles expired/scheduled menus cleanly.
     */
    public function toggleStatus(Request $request, Menu $menu): RedirectResponse
    {
        $this->authorize('update', $menu);

        $state = $menu->availabilityState();

        if ($state === Menu::STATE_OPEN) {
            $menu->update([
                'is_open' => false,
                'closed_at' => now(),
            ]);

            return back()->with('success', 'Đã đóng đặt món cho menu này.');
        }

        DB::transaction(function () use ($menu, $state) {
            $update = [
                'is_open' => true,
                'closed_at' => null,
            ];

            if ($state === Menu::STATE_SCHEDULED) {
                $update['opens_at'] = now();
            }

            if ($menu->closes_at && $menu->closes_at->lte(now())) {
                $update['closes_at'] = null;
            }

            $menu->update($update);
            $this->reconciliationService->ensureActiveBill($menu);
        });

        return back()->with('success', 'Đã mở lại menu cho khách đặt món.');
    }

    /**
     * Clone a menu with all items, custom title, date, and optional schedule.
     */
    public function clone(Request $request, Menu $menu): RedirectResponse
    {
        $this->authorize('view', $menu);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'menu_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:2000'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date', Rule::when($request->filled('opens_at'), ['after:opens_at'])],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề cho menu mới.',
            'menu_date.required' => 'Vui lòng chọn ngày cho menu mới.',
            'closes_at.after' => 'Thời gian tự khóa menu phải sau thời gian tự mở.',
        ]);

        $newMenu = $this->reconciliationService->cloneMenu($menu, [
            'title' => trim($validated['title']),
            'menu_date' => $validated['menu_date'],
            'description' => $validated['description'] ?? $menu->description,
            'opens_at' => ! empty($validated['opens_at']) ? Carbon::parse($validated['opens_at']) : null,
            'closes_at' => ! empty($validated['closes_at']) ? Carbon::parse($validated['closes_at']) : null,
        ]);

        return redirect()->route('menus.edit', $newMenu)
            ->with('success', 'Đã clone toàn bộ ' . $newMenu->items->count() . ' món sang menu mới!');
    }

    /**
     * Reuse the same menu by closing any open bill and starting a new bill round.
     */
    public function newBill(Request $request, Menu $menu): RedirectResponse
    {
        $this->authorize('update', $menu);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'bill_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date', Rule::when($request->filled('opens_at'), ['after:opens_at'])],
        ], [
            'title.required' => 'Vui lòng nhập tên/tiêu đề cho đợt bill mới.',
            'bill_date.required' => 'Vui lòng chọn ngày cho đợt bill mới.',
            'closes_at.after' => 'Thời gian tự khóa menu phải sau thời gian tự mở.',
        ]);

        $newBill = $this->reconciliationService->reopenMenuWithNewBill($menu, [
            'title' => trim($validated['title']),
            'bill_date' => $validated['bill_date'],
            'note' => $validated['note'] ?? null,
            'opens_at' => ! empty($validated['opens_at']) ? Carbon::parse($validated['opens_at']) : null,
            'closes_at' => ! empty($validated['closes_at']) ? Carbon::parse($validated['closes_at']) : null,
        ]);

        return redirect()->route('menus.reconcile', ['menu' => $menu, 'bill_id' => $newBill->id])
            ->with('success', 'Đã mở đợt bill mới trên menu "' . $menu->title . '" và mở lại link đặt món!');
    }

    /**
     * Permanently delete a menu and its related items, bills, and orders from the database.
     */
    public function destroy(Menu $menu): RedirectResponse
    {
        $this->authorize('delete', $menu);

        $title = $menu->title;

        DB::transaction(function () use ($menu) {
            $orderIds = $menu->orders()->pluck('id');
            if ($orderIds->isNotEmpty()) {
                OrderItem::whereIn('order_id', $orderIds)->delete();
                PaymentTransaction::whereIn('matched_order_id', $orderIds)
                    ->update(['matched_order_id' => null]);
                $menu->orders()->delete();
            }

            $menu->items()->delete();
            $menu->groupBills()->delete();
            $menu->delete();
        });

        return redirect()->route('dashboard')
            ->with('success', 'Đã xóa menu "' . $title . '" khỏi hệ thống.');
    }
}
