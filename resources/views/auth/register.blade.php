@extends('layouts.guest')

@section('title', 'Đăng ký tài khoản - Group Order QR')

@section('content')
    <div class="mb-6">
        <h2 class="text-xl font-bold text-slate-900">Đăng ký tài khoản</h2>
        <p class="mt-1 text-sm text-slate-500">Tạo tài khoản nhanh chỉ với username và mật khẩu.</p>
    </div>

    <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="username" class="mb-1.5 block text-sm font-medium text-slate-700">
                Tên đăng nhập (Username)
            </label>
            <input id="username"
                   name="username"
                   type="text"
                   value="{{ old('username') }}"
                   required
                   autofocus
                   autocomplete="username"
                   placeholder="vd: khaizinam"
                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 transition focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
            <p class="mt-1 text-xs text-slate-400">Tối thiểu 3 ký tự (chữ không dấu, số, - hoặc _).</p>
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">
                Mật khẩu
            </label>
            <input id="password"
                   name="password"
                   type="password"
                   required
                   autocomplete="new-password"
                   placeholder="Tối thiểu 6 ký tự"
                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 transition focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
        </div>

        <div>
            <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-700">
                Nhập lại mật khẩu (Repass)
            </label>
            <input id="password_confirmation"
                   name="password_confirmation"
                   type="password"
                   required
                   autocomplete="new-password"
                   placeholder="Nhập lại mật khẩu ở trên"
                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 transition focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
        </div>

        <button type="submit"
                class="mt-2 flex w-full items-center justify-center rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500/40">
            Đăng ký tài khoản
        </button>
    </form>

    <div class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-600">
        Đã có tài khoản?
        <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-700">
            Đăng nhập
        </a>
    </div>
@endsection
