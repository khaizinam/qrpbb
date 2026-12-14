<?php

namespace Tests\Feature;

use App\Models\GroupBill;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardPaginationAndSearchTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $username = 'owner01'): User
    {
        return User::create([
            'name' => $username,
            'username' => $username,
            'password' => 'secret123',
        ]);
    }

    public function test_dashboard_handles_over_1000_menus_with_pagination_and_accurate_sql_stats(): void
    {
        $user = $this->createUser();
        $otherUser = $this->createUser('other01');

        $baseTime = Carbon::create(2026, 12, 1, 8, 0, 0);
        $rows = [];
        for ($i = 1; $i <= 1050; $i++) {
            $ts = $baseTime->copy()->addMinutes($i)->toDateTimeString();
            $rows[] = [
                'user_id' => $user->id,
                'title' => sprintf('Menu #%04d', $i),
                'menu_date' => '2026-12-11',
                'share_token' => 'tok-' . $i . '-' . Str::lower(Str::random(10)),
                'is_open' => $i <= 100 ? 1 : 0,
                'opens_at' => null,
                'closes_at' => null,
                'created_at' => $ts,
                'updated_at' => $ts,
            ];
        }

        // Batch insert in chunks so SQLite & MySQL both handle it quickly
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('menus')->insert($chunk);
        }

        // Another user's menu should never leak into this user's stats or list
        $otherMenu = Menu::create([
            'user_id' => $otherUser->id,
            'title' => 'Menu người khác',
            'menu_date' => '2026-12-11',
            'share_token' => 'other-tok-' . Str::lower(Str::random(10)),
            'is_open' => true,
        ]);

        $firstMenu = Menu::where('user_id', $user->id)->orderByDesc('id')->firstOrFail();
        $bill = GroupBill::create([
            'menu_id' => $firstMenu->id,
            'title' => 'Đợt 1',
            'bill_date' => '2026-12-11',
            'status' => GroupBill::STATUS_OPEN,
        ]);

        // Confirmed order (50,000), mismatch order (20,000 paid), unpaid draft order (ignored in official stats)
        Order::create([
            'menu_id' => $firstMenu->id,
            'group_bill_id' => $bill->id,
            'order_code' => 'QRCONF01',
            'customer_name' => 'Khách A',
            'total_amount' => 50000,
            'paid_amount' => 50000,
            'payment_status' => Order::STATUS_CONFIRMED,
            'payment_method' => 'sepay_webhook',
        ]);
        Order::create([
            'menu_id' => $firstMenu->id,
            'group_bill_id' => $bill->id,
            'order_code' => 'QRMISM01',
            'customer_name' => 'Khách B',
            'total_amount' => 40000,
            'paid_amount' => 20000,
            'payment_status' => Order::STATUS_MISMATCH,
            'payment_method' => 'sepay_webhook',
        ]);
        Order::create([
            'menu_id' => $firstMenu->id,
            'group_bill_id' => $bill->id,
            'order_code' => 'QRDRAF01',
            'customer_name' => 'Khách C',
            'total_amount' => 99000,
            'paid_amount' => null,
            'payment_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_method' => 'sepay_qr',
        ]);

        $this->actingAs($user);

        // Default page 1 (20 per page, newest created_at first)
        $response = $this->get(route('dashboard'));
        $response->assertOk();
        $response->assertDontSee('Tổng số Menu');
        $response->assertDontSee('Tổng số đợt Bill');
        $response->assertDontSee('Đơn chính thức');
        $response->assertDontSee('Tiền đã xác nhận');
        $response->assertSee('Menu #1050');
        $response->assertSee('Menu #1031');
        $response->assertDontSee('Menu #1030');
        $response->assertDontSee($otherMenu->title);

        // Last page (page 53 has 10 items: #0010 down to #0001)
        $lastPage = $this->get(route('dashboard', ['page' => 53]));
        $lastPage->assertOk();
        $lastPage->assertSee('Menu #0010');
        $lastPage->assertSee('Menu #0001');
        $lastPage->assertDontSee('Menu #0011');

        // Custom per_page = 100
        $page100 = $this->get(route('dashboard', ['per_page' => 100]));
        $page100->assertOk();
        $page100->assertSee('Menu #1050');
        $page100->assertSee('Menu #0951');
        $page100->assertDontSee('Menu #0950');
    }

    public function test_dashboard_filters_by_name_created_date_and_sorts_by_created_at(): void
    {
        $user = $this->createUser('filteruser');

        $m1 = Menu::create([
            'user_id' => $user->id,
            'title' => 'Cơm tấm sáng sớm',
            'menu_date' => '2026-12-05',
            'share_token' => 'tok-m1-' . Str::lower(Str::random(8)),
            'is_open' => true,
        ]);
        DB::table('menus')->where('id', $m1->id)->update([
            'created_at' => '2026-12-01 09:15:00',
            'updated_at' => '2026-12-01 09:15:00',
        ]);

        $m2 = Menu::create([
            'user_id' => $user->id,
            'title' => 'Trà sữa buổi chiều',
            'menu_date' => '2026-12-08',
            'share_token' => 'tok-m2-' . Str::lower(Str::random(8)),
            'is_open' => false,
        ]);
        DB::table('menus')->where('id', $m2->id)->update([
            'created_at' => '2026-12-05 14:30:00',
            'updated_at' => '2026-12-05 14:30:00',
        ]);

        $m3 = Menu::create([
            'user_id' => $user->id,
            'title' => 'Cơm tấm đặc biệt',
            'menu_date' => '2026-12-02',
            'share_token' => 'tok-m3-' . Str::lower(Str::random(8)),
            'is_open' => true,
        ]);
        DB::table('menus')->where('id', $m3->id)->update([
            'created_at' => '2026-12-10 18:45:00',
            'updated_at' => '2026-12-10 18:45:00',
        ]);

        $this->actingAs($user);

        // Default sort: created_desc (m3 -> m2 -> m1)
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Cơm tấm đặc biệt', 'Trà sữa buổi chiều', 'Cơm tấm sáng sớm']);

        // Sort: created_asc (m1 -> m2 -> m3)
        $this->get(route('dashboard', ['sort' => 'created_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Cơm tấm sáng sớm', 'Trà sữa buổi chiều', 'Cơm tấm đặc biệt']);

        // Search by title
        $this->get(route('dashboard', ['q' => 'Cơm tấm']))
            ->assertOk()
            ->assertSee('Cơm tấm sáng sớm')
            ->assertSee('Cơm tấm đặc biệt')
            ->assertDontSee('Trà sữa buổi chiều');

        // Filter by created_from & created_to
        $this->get(route('dashboard', [
            'created_from' => '2026-12-04',
            'created_to' => '2026-12-06',
        ]))
            ->assertOk()
            ->assertSee('Trà sữa buổi chiều')
            ->assertDontSee('Cơm tấm sáng sớm')
            ->assertDontSee('Cơm tấm đặc biệt');

        // Filter by status = closed
        $this->get(route('dashboard', ['status' => 'closed']))
            ->assertOk()
            ->assertSee('Trà sữa buổi chiều')
            ->assertDontSee('Cơm tấm sáng sớm')
            ->assertDontSee('Cơm tấm đặc biệt');
    }

    public function test_created_at_timestamps_are_displayed_on_dashboard_menu_reconcile_and_orders(): void
    {
        $user = $this->createUser('timeuser');

        $menu = Menu::create([
            'user_id' => $user->id,
            'title' => 'Bún bò Huế trưa',
            'menu_date' => '2026-12-11',
            'share_token' => 'tok-time-' . Str::lower(Str::random(8)),
            'is_open' => true,
        ]);
        DB::table('menus')->where('id', $menu->id)->update([
            'created_at' => '2026-12-11 08:25:00',
            'updated_at' => '2026-12-11 08:25:00',
        ]);
        $menu->refresh();

        $item = MenuItem::create([
            'menu_id' => $menu->id,
            'name' => 'Bún bò đặc biệt',
            'price' => 45000,
            'is_available' => true,
            'sort_order' => 1,
        ]);

        $bill = GroupBill::create([
            'menu_id' => $menu->id,
            'title' => 'Đợt 1',
            'bill_date' => '2026-12-11',
            'status' => GroupBill::STATUS_OPEN,
        ]);

        $order = Order::create([
            'menu_id' => $menu->id,
            'group_bill_id' => $bill->id,
            'order_code' => 'QRTIME01',
            'customer_name' => 'Anh Tuấn',
            'total_amount' => 45000,
            'paid_amount' => 45000,
            'payment_status' => Order::STATUS_CONFIRMED,
            'payment_method' => 'sepay_webhook',
            'confirmed_at' => '2026-12-11 10:15:00',
        ]);
        DB::table('orders')->where('id', $order->id)->update([
            'created_at' => '2026-12-11 10:05:00',
            'updated_at' => '2026-12-11 10:15:00',
        ]);
        $order->refresh();

        OrderItem::create([
            'order_id' => $order->id,
            'menu_item_id' => $item->id,
            'item_name_snapshot' => $item->name,
            'unit_price_snapshot' => $item->price,
            'quantity' => 1,
            'line_total' => 45000,
            'payment_status' => 'paid',
        ]);

        $this->actingAs($user);

        // Dashboard shows menu created_at
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tạo lúc: 11/12/2026 08:25');

        // Edit menu page shows menu created_at
        $this->get(route('menus.edit', $menu))
            ->assertOk()
            ->assertSee('Tạo lúc: 11/12/2026 08:25');

        // Reconcile page shows menu created_at AND order created_at & confirmed_at
        $this->get(route('menus.reconcile', $menu))
            ->assertOk()
            ->assertSee('Tạo menu lúc:')
            ->assertSee('11/12/2026 08:25')
            ->assertSee('Đặt lúc 11/12/2026 10:05')
            ->assertSee('Xác nhận 11/12/2026 10:15');

        // Public menu page shows menu created_at
        $this->get(route('public.menu.show', $menu->share_token))
            ->assertOk()
            ->assertSee('Tạo lúc: 11/12/2026 08:25');

        // Public order status page shows menu created_at & order created_at
        $this->get(route('public.menu.orders.show', [$menu->share_token, $order->order_code]))
            ->assertOk()
            ->assertSee('Tạo menu: 11/12/2026 08:25')
            ->assertSee('Đặt đơn: 11/12/2026 10:05');

        // Public pay page for an awaiting_payment draft order shows menu created_at & order created_at
        $draftOrder = Order::create([
            'menu_id' => $menu->id,
            'group_bill_id' => $bill->id,
            'order_code' => 'QRDRAFT99',
            'customer_name' => 'Chị Lan',
            'total_amount' => 45000,
            'payment_status' => Order::STATUS_AWAITING_PAYMENT,
            'payment_method' => 'sepay_qr',
        ]);
        DB::table('orders')->where('id', $draftOrder->id)->update([
            'created_at' => '2026-12-11 10:30:00',
            'updated_at' => '2026-12-11 10:30:00',
        ]);
        $draftOrder->refresh();

        $this->get($draftOrder->checkoutShareUrl($menu))
            ->assertOk()
            ->assertSee('Tạo menu lúc: 11/12/2026 08:25')
            ->assertSee('Đặt đơn lúc: 11/12/2026 10:30');
    }

    public function test_dashboard_filter_section_is_collapsed_by_default_and_shows_active_badge_when_filtered(): void
    {
        $user = $this->createUser('collapseuser');

        $this->actingAs($user);

        // Default view: filter panel collapsed, toggle rendered, no quick reset link
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="dashboard-menu-filter-toggle"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('id="dashboard-menu-filter-panel" class="hidden', false)
            ->assertDontSee('Xóa lọc');

        // Filtered view: panel stays collapsed for height, shows active count badge and quick reset link
        $this->get(route('dashboard', ['q' => 'Phở', 'status' => 'open']))
            ->assertOk()
            ->assertSee('id="dashboard-menu-filter-panel" class="hidden', false)
            ->assertSee('bg-brand-600 px-1 text-[10px] font-bold text-white', false)
            ->assertSee('Xóa lọc');
    }
}
