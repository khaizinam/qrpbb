@extends('layouts.app')

@section('title', 'Quản lý User (Superadmin) - Group Order QR')
@section('page_title', 'Quản lý User toàn hệ thống')

@section('content')
    <div class="space-y-6">
        <!-- Summary Stats -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tổng số tài khoản</div>
                <div class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($totalUsers) }}</div>
                <div class="mt-1 text-xs text-slate-500">Toàn bộ user trong hệ thống</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Superadmin (role = 0)</div>
                <div class="mt-2 text-2xl font-bold text-purple-600">{{ number_format($superAdminCount) }}</div>
                <div class="mt-1 text-xs text-slate-500">Quyền quản trị hệ thống</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Đang hoạt động</div>
                <div class="mt-2 text-2xl font-bold text-emerald-600">{{ number_format($activeUserCount) }}</div>
                <div class="mt-1 text-xs text-slate-500">Có thể đăng nhập bình thường</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Đang đóng băng</div>
                <div class="mt-2 text-2xl font-bold text-rose-600">{{ number_format($frozenUserCount) }}</div>
                <div class="mt-1 text-xs text-slate-500">Đã tạm khóa truy cập</div>
            </div>
        </div>

        <!-- Users Table Card -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs">
            <div class="border-b border-slate-200 px-5 py-4 space-y-3">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Danh sách User</h2>
                        <p class="text-xs text-slate-500">Tạo nhanh tài khoản, đổi mật khẩu hoặc đóng băng/mở lại quyền đăng nhập.</p>
                    </div>

                    <button type="button"
                            onclick="openCreateUserModal()"
                            class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-brand-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-brand-700">
                        <span>+ Tạo nhanh User</span>
                    </button>
                </div>

                <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-2">
                    <input name="q"
                           type="text"
                           value="{{ $search }}"
                           placeholder="Tìm theo username hoặc tên..."
                           class="min-w-[200px] flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:max-w-xs">
                    <select name="role"
                            class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-brand-500 focus:outline-none">
                        <option value="all" {{ $roleFilter === 'all' ? 'selected' : '' }}>Tất cả role</option>
                        <option value="0" {{ $roleFilter === '0' ? 'selected' : '' }}>Superadmin (0)</option>
                        <option value="1" {{ $roleFilter === '1' ? 'selected' : '' }}>User (1)</option>
                    </select>
                    <select name="status"
                            class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-brand-500 focus:outline-none">
                        <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Tất cả trạng thái</option>
                        <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>Đang hoạt động</option>
                        <option value="frozen" {{ $statusFilter === 'frozen' ? 'selected' : '' }}>Đang đóng băng</option>
                    </select>
                    <button type="submit"
                            class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                        Lọc
                    </button>
                    @if ($search !== '' || $roleFilter !== 'all' || $statusFilter !== 'all')
                        <a href="{{ route('admin.users.index') }}"
                           class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Xóa lọc
                        </a>
                    @endif
                </form>
            </div>

            @if ($users->isEmpty())
                <div class="p-8 text-center text-sm text-slate-500">
                    Không tìm thấy tài khoản nào phù hợp.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-3">ID</th>
                                <th class="px-4 py-3">Username / Tên</th>
                                <th class="px-4 py-3">Role</th>
                                <th class="px-4 py-3">Trạng thái</th>
                                <th class="px-4 py-3 text-center">Số Menu</th>
                                <th class="px-4 py-3">SePay</th>
                                <th class="px-4 py-3">Ngày tạo</th>
                                <th class="px-4 py-3 text-right">Hành động</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($users as $item)
                                @php
                                    $sepayConfigured = $item->setting && $item->setting->isSepayConfigured();
                                    $isCurrentUser = $item->id === auth()->id();
                                    $displayUsername = $item->username ?? $item->name;
                                @endphp
                                <tr class="transition {{ $item->isFrozen() ? 'bg-rose-50/40 hover:bg-rose-50/70' : 'hover:bg-slate-50/70' }}">
                                    <td class="px-4 py-3.5 font-mono text-xs text-slate-500">#{{ $item->id }}</td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-bold text-slate-900">{{ '@' . $displayUsername }}</span>
                                            @if ($isCurrentUser)
                                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">Bạn</span>
                                            @endif
                                        </div>
                                        @if ($item->name && $item->name !== $item->username)
                                            <div class="text-xs text-slate-500">{{ $item->name }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @if ($item->isSuperAdmin())
                                            <span class="inline-flex items-center rounded-full bg-purple-100 px-2.5 py-0.5 text-xs font-semibold text-purple-800">
                                                Superadmin (0)
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                                User (1)
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @if ($item->isFrozen())
                                            <span class="inline-flex items-center rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                                                Đã đóng băng
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                                Đang hoạt động
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                        <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700">
                                            {{ number_format($item->menus_count) }} menu
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                                        @if ($sepayConfigured)
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 font-semibold text-emerald-700">
                                                {{ $item->setting->default_bank_code }}
                                            </span>
                                        @else
                                            <span class="rounded-full bg-amber-50 px-2.5 py-0.5 font-medium text-amber-700">
                                                Chưa cấu hình
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-xs text-slate-500 whitespace-nowrap">
                                        {{ $item->created_at?->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    data-password-url="{{ route('admin.users.password', $item) }}"
                                                    data-username="{{ $displayUsername }}"
                                                    onclick="openEditPasswordModal(this)"
                                                    class="rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100">
                                                Sửa mật khẩu
                                            </button>

                                            @if (! $isCurrentUser)
                                                <button type="button"
                                                        data-freeze-url="{{ route('admin.users.toggle-freeze', $item) }}"
                                                        data-username="{{ $displayUsername }}"
                                                        data-is-frozen="{{ $item->isFrozen() ? '1' : '0' }}"
                                                        onclick="openFreezeUserModal(this)"
                                                        class="rounded-xl border px-3 py-1.5 text-xs font-semibold transition {{ $item->isFrozen() ? 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' }}">
                                                    {{ $item->isFrozen() ? 'Mở tài khoản' : 'Đóng băng' }}
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($users->hasPages())
                    <div class="border-t border-slate-200 px-5 py-4">
                        {{ $users->onEachSide(1)->links('partials.pagination') }}
                    </div>
                @endif
            @endif
        </div>
    </div>

    <!-- Quick Create User Modal -->
    <div id="create-user-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="create-user-modal-title"
         onclick="if (event.target === this) closeCreateUserModal()"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="mb-4 flex items-start justify-between gap-3">
                <div>
                    <h3 id="create-user-modal-title" class="text-lg font-bold text-slate-900">Tạo nhanh tài khoản User</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Tài khoản sẽ được khởi tạo sẵn cấu hình SePay mặc định.</p>
                </div>
                <button type="button"
                        onclick="closeCreateUserModal()"
                        aria-label="Đóng"
                        class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_modal" value="create_user">

                <div>
                    <label for="create-username" class="mb-1 block text-xs font-semibold text-slate-700">
                        Tên đăng nhập (Username) <span class="text-rose-500">*</span>
                    </label>
                    <input id="create-username"
                           name="username"
                           type="text"
                           required
                           value="{{ old('_modal') === 'create_user' ? old('username') : '' }}"
                           placeholder="vd: nguyenvana (không dấu, 3-50 ký tự)"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                </div>

                <div>
                    <label for="create-name" class="mb-1 block text-xs font-semibold text-slate-700">
                        Tên hiển thị (tùy chọn)
                    </label>
                    <input id="create-name"
                           name="name"
                           type="text"
                           value="{{ old('_modal') === 'create_user' ? old('name') : '' }}"
                           placeholder="Để trống sẽ dùng giống username"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                </div>

                <div>
                    <label for="create-password" class="mb-1 block text-xs font-semibold text-slate-700">
                        Mật khẩu <span class="text-rose-500">*</span>
                    </label>
                    <input id="create-password"
                           name="password"
                           type="password"
                           required
                           minlength="6"
                           placeholder="Tối thiểu 6 ký tự"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                </div>

                <div>
                    <label for="create-role" class="mb-1 block text-xs font-semibold text-slate-700">
                        Quyền hạn (Role)
                    </label>
                    <select id="create-role"
                            name="role"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                        <option value="1" {{ old('_modal') === 'create_user' && old('role') === '0' ? '' : 'selected' }}>User thường (1)</option>
                        <option value="0" {{ old('_modal') === 'create_user' && old('role') === '0' ? 'selected' : '' }}>Superadmin (0)</option>
                    </select>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button"
                            onclick="closeCreateUserModal()"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Hủy
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">
                        Tạo tài khoản
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit User Password Modal -->
    <div id="edit-password-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="edit-password-modal-title"
         onclick="if (event.target === this) closeEditPasswordModal()"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="mb-4 flex items-start justify-between gap-3">
                <div>
                    <h3 id="edit-password-modal-title" class="text-lg font-bold text-slate-900">Đổi mật khẩu tài khoản</h3>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Cập nhật mật khẩu mới cho tài khoản <span id="edit-password-username" class="font-bold text-slate-800"></span>.
                    </p>
                </div>
                <button type="button"
                        onclick="closeEditPasswordModal()"
                        aria-label="Đóng"
                        class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="edit-password-form" method="POST" action="" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="new-user-password" class="mb-1 block text-xs font-semibold text-slate-700">
                        Mật khẩu mới <span class="text-rose-500">*</span>
                    </label>
                    <input id="new-user-password"
                           name="password"
                           type="password"
                           required
                           minlength="6"
                           placeholder="Tối thiểu 6 ký tự"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                </div>

                <div>
                    <label for="new-user-password-confirm" class="mb-1 block text-xs font-semibold text-slate-700">
                        Nhập lại mật khẩu mới <span class="text-rose-500">*</span>
                    </label>
                    <input id="new-user-password-confirm"
                           name="password_confirmation"
                           type="password"
                           required
                           minlength="6"
                           placeholder="Nhập lại mật khẩu mới"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button"
                            onclick="closeEditPasswordModal()"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Hủy
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                        Lưu mật khẩu mới
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Freeze / Unfreeze Confirmation Modal -->
    <div id="freeze-user-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="freeze-user-modal-title"
         onclick="if (event.target === this) closeFreezeUserModal()"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="mb-4 flex items-start justify-between gap-3">
                <div>
                    <h3 id="freeze-user-modal-title" class="text-lg font-bold text-slate-900">Xác nhận thao tác</h3>
                    <p id="freeze-user-modal-desc" class="mt-1 text-sm text-slate-600"></p>
                </div>
                <button type="button"
                        onclick="closeFreezeUserModal()"
                        aria-label="Đóng"
                        class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form id="freeze-user-form" method="POST" action="" class="flex items-center justify-end gap-2 pt-2">
                @csrf
                <button type="button"
                        onclick="closeFreezeUserModal()"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Hủy
                </button>
                <button type="submit"
                        id="freeze-user-submit-btn"
                        class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-rose-700">
                    Xác nhận
                </button>
            </form>
        </div>
    </div>

    <script>
        function openCreateUserModal() {
            const modal = document.getElementById('create-user-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.getElementById('create-username')?.focus();
        }

        function closeCreateUserModal() {
            const modal = document.getElementById('create-user-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openEditPasswordModal(trigger) {
            const modal = document.getElementById('edit-password-modal');
            const form = document.getElementById('edit-password-form');
            const usernameEl = document.getElementById('edit-password-username');

            form.action = trigger.dataset.passwordUrl || '';
            usernameEl.textContent = '@' + (trigger.dataset.username || '');
            document.getElementById('new-user-password').value = '';
            document.getElementById('new-user-password-confirm').value = '';

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.getElementById('new-user-password')?.focus();
        }

        function closeEditPasswordModal() {
            const modal = document.getElementById('edit-password-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openFreezeUserModal(trigger) {
            const modal = document.getElementById('freeze-user-modal');
            const form = document.getElementById('freeze-user-form');
            const titleEl = document.getElementById('freeze-user-modal-title');
            const descEl = document.getElementById('freeze-user-modal-desc');
            const submitBtn = document.getElementById('freeze-user-submit-btn');

            const username = trigger.dataset.username || '';
            const isFrozen = trigger.dataset.isFrozen === '1';

            form.action = trigger.dataset.freezeUrl || '';
            if (isFrozen) {
                titleEl.textContent = 'Mở lại tài khoản';
                descEl.textContent = 'Bạn có chắc muốn mở lại tài khoản @' + username + '? Người dùng này sẽ có thể đăng nhập lại bình thường.';
                submitBtn.textContent = 'Mở tài khoản';
                submitBtn.className = 'rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700';
            } else {
                titleEl.textContent = 'Đóng băng tài khoản';
                descEl.textContent = 'Bạn có chắc muốn đóng băng tài khoản @' + username + '? Tài khoản sẽ bị đăng xuất ngay và không thể đăng nhập cho đến khi được mở lại.';
                submitBtn.textContent = 'Đóng băng';
                submitBtn.className = 'rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-rose-700';
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeFreezeUserModal() {
            const modal = document.getElementById('freeze-user-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeCreateUserModal();
                closeEditPasswordModal();
                closeFreezeUserModal();
            }
        });

        @if ($errors->any() && old('_modal') === 'create_user')
            openCreateUserModal();
        @endif
    </script>
@endsection
