<?php

namespace App\Http\Controllers;

use App\Models\GroupBill;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\OrderItem;
use App\Models\PaymentTransaction;
use App\Services\ReconciliationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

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
        $user = $request->user();
        $setting = $user->setting()->first();

        if (! $setting || ! $setting->isSepayConfigured()) {
            return redirect()->route('settings.edit')
                ->with('error', 'Vui lòng hoàn tất cài đặt SePay (Secret Key, Mã ngân hàng, Số tài khoản, Tên chủ sở hữu, Prefix) trước khi tạo menu.');
        }

        $bankTemplates = Menu::query()
            ->where('is_starred', true)
            ->with('user:id,username,name')
            ->withCount('items')
            ->orderByDesc('items_count')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12);

        $selectedTemplate = null;
        $preselectedTemplateId = (int) old('template_menu_id', $request->query('template_menu_id', 0));
        if ($preselectedTemplateId > 0) {
            $selectedTemplate = Menu::query()
                ->where('id', $preselectedTemplateId)
                ->where('is_starred', true)
                ->with('user:id,username,name')
                ->withCount('items')
                ->first();
        }

        return view('menus.create', [
            'setting' => $setting,
            'defaultDate' => Carbon::today()->toDateString(),
            'bankTemplates' => $bankTemplates,
            'selectedTemplate' => $selectedTemplate,
        ]);
    }

    /**
     * Show the dedicated Menu Bank page listing all starred menus with LIKE search by title.
     */
    public function bankPage(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) preg_replace('/\s+/', ' ', (string) $request->query('q', '')));

        $totalStarredCount = Menu::query()
            ->where('is_starred', true)
            ->count();

        $query = Menu::query()
            ->where('is_starred', true)
            ->with('user:id,username,name')
            ->withCount('items');

        if ($search !== '') {
            $normalized = str_replace(['đ', 'Đ'], ['d', 'D'], $search);
            $escaped = addcslashes($normalized, '%_\\');
            $query->whereRaw("REPLACE(REPLACE(title, 'đ', 'd'), 'Đ', 'D') LIKE ?", ['%' . $escaped . '%']);
        }

        $menus = $query
            ->orderByDesc('items_count')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('menus.bank', [
            'user' => $user,
            'menus' => $menus,
            'search' => $search,
            'totalStarredCount' => $totalStarredCount,
        ]);
    }

    /**
     * Search starred template menus in the Menu Bank (by menus.title, Vietnamese đ/d normalized).
     */
    public function bank(Request $request): JsonResponse
    {
        $user = $request->user();
        $search = trim((string) preg_replace('/\s+/', ' ', (string) $request->query('q', '')));

        $query = Menu::query()
            ->where('is_starred', true)
            ->with('user:id,username,name')
            ->withCount('items');

        if ($search !== '') {
            $normalized = str_replace(['đ', 'Đ'], ['d', 'D'], $search);
            $escaped = addcslashes($normalized, '%_\\');
            $query->whereRaw("REPLACE(REPLACE(title, 'đ', 'd'), 'Đ', 'D') LIKE ?", ['%' . $escaped . '%']);
        }

        $paginator = $query
            ->orderByDesc('items_count')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12);

        $data = $paginator->getCollection()->map(fn (Menu $menu) => [
            'id' => $menu->id,
            'title' => $menu->title,
            'creator_username' => $menu->user?->username ?: ($menu->user?->name ?? 'unknown'),
            'is_own' => $menu->user_id === $user->id,
            'items_count' => (int) $menu->items_count,
            'created_at' => $menu->created_at?->format('d/m/Y'),
        ])->values();

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ]);
    }

    /**
     * Preview items of a starred template menu before cloning.
     */
    public function bankItems(Request $request, Menu $menu): JsonResponse
    {
        abort_unless($menu->is_starred, 404);

        $menu->load(['user:id,username,name', 'items']);

        return response()->json([
            'id' => $menu->id,
            'title' => $menu->title,
            'creator_username' => $menu->user?->username ?: ($menu->user?->name ?? 'unknown'),
            'items_count' => $menu->items->count(),
            'items' => $menu->items->map(fn (MenuItem $item) => [
                'id' => $item->id,
                'name' => $item->name,
                'price' => (int) $item->price,
                'is_available' => (bool) $item->is_available,
            ])->values(),
        ]);
    }

    /**
     * Store a newly created menu with optional auto open/close schedule, Menu Bank template items, manual items, and initial GroupBill.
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
            'is_starred' => ['nullable', 'boolean'],
            'template_menu_id' => [
                'nullable',
                'integer',
                Rule::exists('menus', 'id')->where(fn ($query) => $query->where('is_starred', true)),
            ],
            'items' => ['nullable', 'array'],
            'items.*.name' => ['nullable', 'string', 'max:200'],
            'items.*.price' => ['nullable', 'integer', 'min:0'],
            'bulk_items' => ['nullable', 'string', 'max:20000'],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề menu.',
            'menu_date.required' => 'Vui lòng chọn ngày cho menu.',
            'closes_at.after' => 'Thời gian tự khóa menu phải sau thời gian tự mở.',
            'template_menu_id.exists' => 'Menu mẫu không tồn tại hoặc chưa được đánh dấu sao trong ngân hàng menu.',
            'items.*.price.integer' => 'Giá món phải là số nguyên VND.',
            'items.*.price.min' => 'Giá món không được âm.',
        ]);

        $bulkItems = MenuItem::parseBulkText($validated['bulk_items'] ?? null);

        $templateMenu = null;
        if (! empty($validated['template_menu_id'])) {
            $templateMenu = Menu::query()
                ->where('id', (int) $validated['template_menu_id'])
                ->where('is_starred', true)
                ->with('items')
                ->first();
        }

        $clonedItemsCount = 0;

        $menu = DB::transaction(function () use ($request, $validated, $bulkItems, $user, $setting, $templateMenu, &$clonedItemsCount) {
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
                'is_starred' => $request->boolean('is_starred'),
                'opens_at' => ! empty($validated['opens_at']) ? Carbon::parse($validated['opens_at']) : null,
                'closes_at' => ! empty($validated['closes_at']) ? Carbon::parse($validated['closes_at']) : null,
            ]);

            $now = now();
            $rowsToInsert = [];
            $sort = 1;

            if ($templateMenu) {
                foreach ($templateMenu->items as $templateItem) {
                    $rowsToInsert[] = [
                        'menu_id' => $menu->id,
                        'name' => $templateItem->name,
                        'price' => (int) $templateItem->price,
                        'is_available' => (bool) $templateItem->is_available,
                        'sort_order' => $sort++,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                $clonedItemsCount = $templateMenu->items->count();
            }

            foreach ($validated['items'] ?? [] as $row) {
                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $rowsToInsert[] = [
                    'menu_id' => $menu->id,
                    'name' => $name,
                    'price' => (int) ($row['price'] ?? 0),
                    'is_available' => true,
                    'sort_order' => $sort++,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach ($bulkItems as $row) {
                $rowsToInsert[] = [
                    'menu_id' => $menu->id,
                    'name' => $row['name'],
                    'price' => (int) $row['price'],
                    'is_available' => true,
                    'sort_order' => $sort++,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($rowsToInsert, 500) as $chunk) {
                MenuItem::insert($chunk);
            }

            GroupBill::create([
                'menu_id' => $menu->id,
                'title' => $menu->title,
                'bill_date' => $menu->menu_date->toDateString(),
                'status' => GroupBill::STATUS_OPEN,
            ]);

            return $menu;
        });

        $successMessage = $templateMenu
            ? 'Đã tạo menu mới từ mẫu "' . $templateMenu->title . '" (clone ' . $clonedItemsCount . ' món)! Bạn có thể chỉnh sửa món hoặc chia sẻ link đặt món ngay.'
            : 'Đã tạo menu mới! Bạn có thể thêm/sửa món hoặc chia sẻ link đặt món ngay.';

        return redirect()->route('menus.edit', $menu)
            ->with('success', $successMessage);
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
     * Update menu metadata, auto open/close schedule, and bulk-update all edited menu items in one request.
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
            'is_starred' => ['nullable', 'boolean'],
            'items' => ['nullable', 'array'],
            'items.*.name' => ['required', 'string', 'max:200'],
            'items.*.price' => ['required', 'integer', 'min:0'],
            'items.*.is_available' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Vui lòng nhập tiêu đề menu.',
            'menu_date.required' => 'Vui lòng chọn ngày cho menu.',
            'closes_at.after' => 'Thời gian tự khóa menu phải sau thời gian tự mở.',
            'items.*.name.required' => 'Tên món không được để trống.',
            'items.*.price.required' => 'Giá tiền món không được để trống.',
            'items.*.price.integer' => 'Giá món phải là số nguyên VND.',
            'items.*.price.min' => 'Giá món không được nhỏ hơn 0.',
        ]);

        $updateData = [
            'title' => trim($validated['title']),
            'menu_date' => $validated['menu_date'],
            'description' => $validated['description'] ?? null,
            'opens_at' => ! empty($validated['opens_at']) ? Carbon::parse($validated['opens_at']) : null,
            'closes_at' => ! empty($validated['closes_at']) ? Carbon::parse($validated['closes_at']) : null,
        ];

        if ($request->has('is_starred')) {
            $updateData['is_starred'] = $request->boolean('is_starred');
        }

        $updatedItemsCount = 0;

        DB::transaction(function () use ($menu, $updateData, $validated, &$updatedItemsCount) {
            $menu->update($updateData);

            if (! empty($validated['items']) && is_array($validated['items'])) {
                $existingItems = $menu->items()->get()->keyBy('id');

                foreach ($validated['items'] as $itemId => $row) {
                    $item = $existingItems->get((int) $itemId);
                    if (! $item) {
                        continue;
                    }

                    $newName = trim((string) $row['name']);
                    $newPrice = (int) $row['price'];
                    $newAvailable = filter_var($row['is_available'] ?? false, FILTER_VALIDATE_BOOLEAN);

                    if (
                        $item->name !== $newName
                        || (int) $item->price !== $newPrice
                        || (bool) $item->is_available !== $newAvailable
                    ) {
                        $item->update([
                            'name' => $newName,
                            'price' => $newPrice,
                            'is_available' => $newAvailable,
                        ]);
                        $updatedItemsCount++;
                    }
                }
            }
        });

        $successMessage = $updatedItemsCount > 0
            ? 'Đã cập nhật thông tin menu và ' . $updatedItemsCount . ' món.'
            : 'Đã cập nhật thông tin & lịch đóng/mở menu.';

        return redirect()->route('menus.edit', $menu)
            ->with('success', $successMessage);
    }

    /**
     * Toggle starred status so the menu can be shared in (or hidden from) the public Menu Bank.
     */
    public function toggleStar(Menu $menu): RedirectResponse
    {
        $this->authorize('update', $menu);

        $nextState = ! $menu->is_starred;
        $menu->update(['is_starred' => $nextState]);

        $message = $nextState
            ? 'Đã gắn sao menu "' . $menu->title . '" — menu này đã hiển thị trong Ngân hàng Menu mẫu.'
            : 'Đã bỏ dấu sao menu "' . $menu->title . '" — menu này đã ẩn khỏi Ngân hàng Menu mẫu.';

        return back()->with('success', $message);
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

        if ($menu->is_starred) {
            return redirect()->route('dashboard')
                ->with('error', 'Không thể xóa vĩnh viễn menu "' . $title . '" khi đang gắn sao. Vui lòng tắt gắn sao trước khi xóa.');
        }

        DB::beginTransaction();

        try {
            $lockedMenu = Menu::query()->whereKey($menu->id)->lockForUpdate()->first();
            if (! $lockedMenu) {
                DB::rollBack();

                return redirect()->route('dashboard')
                    ->with('error', 'Menu "' . $title . '" không còn tồn tại trong hệ thống.');
            }

            if ($lockedMenu->is_starred) {
                DB::rollBack();

                return redirect()->route('dashboard')
                    ->with('error', 'Không thể xóa vĩnh viễn menu "' . $title . '" khi đang gắn sao. Vui lòng tắt gắn sao trước khi xóa.');
            }

            $orderIds = $lockedMenu->orders()->pluck('id');
            if ($orderIds->isNotEmpty()) {
                OrderItem::whereIn('order_id', $orderIds)->delete();
                PaymentTransaction::whereIn('matched_order_id', $orderIds)
                    ->update(['matched_order_id' => null]);
                $lockedMenu->orders()->delete();
            }

            $lockedMenu->items()->delete();
            $lockedMenu->groupBills()->delete();
            $lockedMenu->delete();

            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('dashboard')
                ->with('error', 'Không thể xóa menu "' . $title . '" do xảy ra lỗi hệ thống. Toàn bộ dữ liệu đã được hoàn tác, vui lòng thử lại.');
        }

        return redirect()->route('dashboard')
            ->with('success', 'Đã xóa menu "' . $title . '" khỏi hệ thống.');
    }
}
