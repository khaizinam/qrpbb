@extends('layouts.app')

@section('title', 'Dashboard - Group Order QR')
@section('page_title', 'Dashboard của tôi')

@section('content')
    <!-- Hero / Welcome Card with Logout test action -->
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-brand-600 text-base font-bold text-white uppercase shadow-sm">
                    {{ mb_substr($user->username ?? $user->name, 0, 2) }}
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-900 sm:text-xl">
                        Xin chào, {{ $user->username ?? $user->name }}!
                    </h2>
                    <p class="text-sm text-slate-500">
                        Tài khoản đã được xác thực và lưu trữ trên MySQL (ID #{{ $user->id }}).
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="sm:shrink-0">
                @csrf
                <button type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 sm:w-auto">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span>Đăng xuất (Test Auth)</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Responsive Stats Grid -->
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tài khoản đăng nhập</div>
            <div class="mt-2 text-lg font-bold text-slate-900">{{ '@' . ($user->username ?? $user->name) }}</div>
            <div class="mt-1 text-xs text-slate-500">
                Tạo lúc: {{ $user->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Kết nối Database</div>
            <div class="mt-2 flex items-center gap-2">
                <span class="inline-block h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                <span class="text-lg font-bold text-slate-900 uppercase">{{ config('database.default') }}</span>
            </div>
            <div class="mt-1 text-xs text-slate-500">
                Session &amp; Auth hoạt động ổn định
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:col-span-2 xl:col-span-1">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Cấu hình SePay Webhook</div>
            <div class="mt-2 text-lg font-bold text-slate-900">
                {{ $setting?->sepay_enabled ? 'Đã kích hoạt' : 'Chưa kích hoạt' }}
            </div>
            <div class="mt-1 truncate text-xs text-slate-500">
                Prefix mã đơn: <span class="font-semibold text-slate-700">{{ $setting?->sepay_payment_prefix ?? 'QR' }}</span>
                &bull; Token đã khởi tạo
            </div>
        </div>
    </div>

    <!-- Placeholder / Next steps card -->
    <div class="rounded-2xl border border-dashed border-slate-300 bg-white/70 p-6 text-center sm:p-8">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
            </svg>
        </div>
        <h3 class="mt-3 text-base font-semibold text-slate-900">Khung Dashboard &amp; User Auth đã sẵn sàng</h3>
        <p class="mx-auto mt-1 max-w-lg text-sm text-slate-500">
            Các partials (<code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-700">head</code>,
            <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-700">sidebar</code>,
            <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-700">navbar</code>,
            <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-700">flash</code>,
            <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-700">footer</code>) đã được tách riêng để dùng chung cho các màn hình quản lý Menu, Đặt món QR và Đối soát tiếp theo.
        </p>
    </div>
@endsection
