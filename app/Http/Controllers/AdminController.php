<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminController extends Controller
{
    /**
     * List all users in the system (Superadmin only).
     */
    public function users(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $roleFilter = (string) $request->query('role', 'all');
        if (! in_array($roleFilter, ['all', '0', '1'], true)) {
            $roleFilter = 'all';
        }

        $statusFilter = (string) $request->query('status', 'all');
        if (! in_array($statusFilter, ['all', 'active', 'frozen'], true)) {
            $statusFilter = 'all';
        }

        $totalUsers = User::count();
        $superAdminCount = User::where('role', User::ROLE_SUPERADMIN)->count();
        $activeUserCount = User::where('is_frozen', false)->count();
        $frozenUserCount = User::where('is_frozen', true)->count();

        $query = User::query()
            ->with('setting:id,user_id,sepay_enabled,sepay_api_key,default_bank_code,default_bank_account_number,default_bank_account_name,sepay_payment_prefix')
            ->withCount('menus');

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('username', 'like', '%' . $escaped . '%')
                    ->orWhere('name', 'like', '%' . $escaped . '%');
            });
        }

        if ($roleFilter === '0' || $roleFilter === '1') {
            $query->where('role', (int) $roleFilter);
        }

        if ($statusFilter === 'active') {
            $query->where('is_frozen', false);
        } elseif ($statusFilter === 'frozen') {
            $query->where('is_frozen', true);
        }

        $users = $query
            ->orderBy('role')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'search' => $search,
            'roleFilter' => $roleFilter,
            'statusFilter' => $statusFilter,
            'totalUsers' => $totalUsers,
            'superAdminCount' => $superAdminCount,
            'activeUserCount' => $activeUserCount,
            'frozenUserCount' => $frozenUserCount,
        ]);
    }

    /**
     * Quick-create a new user account with default UserSetting (Superadmin only).
     */
    public function storeUser(Request $request): RedirectResponse
    {
        $request->merge([
            'username' => trim((string) $request->input('username', '')),
            'name' => trim((string) $request->input('name', '')),
        ]);

        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash:ascii', 'unique:users,username'],
            'name' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'integer', 'in:0,1'],
        ], [
            'username.required' => 'Vui lòng nhập tên đăng nhập.',
            'username.min' => 'Tên đăng nhập phải có ít nhất 3 ký tự.',
            'username.max' => 'Tên đăng nhập tối đa 50 ký tự.',
            'username.alpha_dash' => 'Tên đăng nhập chỉ được chứa chữ cái không dấu, số, dấu gạch ngang (-) hoặc gạch dưới (_).',
            'username.unique' => 'Tên đăng nhập này đã tồn tại.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'role.in' => 'Role không hợp lệ.',
        ]);

        $displayName = $validated['name'] !== '' ? $validated['name'] : $validated['username'];

        $user = DB::transaction(function () use ($validated, $displayName) {
            $user = User::create([
                'name' => $displayName,
                'username' => $validated['username'],
                'password' => $validated['password'],
                'role' => (int) $validated['role'],
                'is_frozen' => false,
            ]);

            UserSetting::create([
                'user_id' => $user->id,
                'sepay_webhook_token' => UserSetting::generateUniqueWebhookToken(),
                'sepay_payment_prefix' => 'QR',
            ]);

            return $user;
        });

        return redirect()->route('admin.users.index')
            ->with('success', 'Đã tạo nhanh tài khoản @' . $user->username . ' (' . $user->roleLabel() . ') thành công!');
    }

    /**
     * Update a user's password (Superadmin only).
     */
    public function updateUserPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.required' => 'Vui lòng nhập mật khẩu mới.',
            'password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự.',
            'password.confirmed' => 'Mật khẩu nhập lại không khớp.',
        ]);

        $user->update([
            'password' => $validated['password'],
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', 'Đã cập nhật mật khẩu mới cho tài khoản @' . ($user->username ?? $user->name) . '.');
    }

    /**
     * Freeze or unfreeze a user account (Superadmin only; cannot freeze own account).
     */
    public function toggleFreezeUser(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Không thể tự đóng băng tài khoản đang đăng nhập.');
        }

        $nextFrozen = ! $user->isFrozen();

        DB::transaction(function () use ($user, $nextFrozen) {
            $user->update(['is_frozen' => $nextFrozen]);

            if ($nextFrozen && config('session.driver') === 'database' && Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        });

        $label = '@' . ($user->username ?? $user->name);
        $message = $nextFrozen
            ? "Đã đóng băng tài khoản {$label} — người dùng này không thể đăng nhập hay sử dụng hệ thống."
            : "Đã mở lại tài khoản {$label} — người dùng có thể đăng nhập lại bình thường.";

        return redirect()->route('admin.users.index')
            ->with('success', $message);
    }

    /**
     * List all menus across all users in the system (Superadmin only).
     */
    public function menus(Request $request): View
    {
        $now = now();
        $search = trim((string) preg_replace('/\s+/', ' ', (string) $request->query('q', '')));
        $statusFilter = (string) $request->query('status', 'all');
        if (! in_array($statusFilter, ['all', 'open', 'closed', 'starred'], true)) {
            $statusFilter = 'all';
        }

        $totalMenus = Menu::count();
        $openMenusCount = Menu::query()
            ->where('is_open', true)
            ->where(fn ($q) => $q->whereNull('opens_at')->orWhere('opens_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('closes_at')->orWhere('closes_at', '>', $now))
            ->count();
        $starredMenusCount = Menu::where('is_starred', true)->count();

        $query = Menu::query()
            ->with(['user:id,username,name,role', 'latestGroupBill'])
            ->withCount('items')
            ->withCount('groupBills')
            ->withCount([
                'orders as official_orders_count' => fn ($q) => $q->whereIn('payment_status', Order::OFFICIAL_STATUSES),
            ]);

        if ($search !== '') {
            $normalized = str_replace(['đ', 'Đ'], ['d', 'D'], $search);
            $escaped = addcslashes($normalized, '%_\\');
            $rawEscaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped, $rawEscaped) {
                $q->whereRaw("REPLACE(REPLACE(title, 'đ', 'd'), 'Đ', 'D') LIKE ?", ['%' . $escaped . '%'])
                    ->orWhereHas('user', fn ($u) => $u->where('username', 'like', '%' . $rawEscaped . '%'));
            });
        }

        if ($statusFilter === 'open') {
            $query
                ->where('is_open', true)
                ->where(fn ($q) => $q->whereNull('opens_at')->orWhere('opens_at', '<=', $now))
                ->where(fn ($q) => $q->whereNull('closes_at')->orWhere('closes_at', '>', $now));
        } elseif ($statusFilter === 'closed') {
            $query->where(function ($q) use ($now) {
                $q->where('is_open', false)
                    ->orWhere(function ($sub) use ($now) {
                        $sub->where('is_open', true)
                            ->whereNotNull('closes_at')
                            ->where('closes_at', '<=', $now);
                    });
            });
        } elseif ($statusFilter === 'starred') {
            $query->where('is_starred', true);
        }

        $menus = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.menus', [
            'menus' => $menus,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'totalMenus' => $totalMenus,
            'openMenusCount' => $openMenusCount,
            'starredMenusCount' => $starredMenusCount,
        ]);
    }
}
