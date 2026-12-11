@extends('layouts.guest')

@section('title', 'Đăng nhập - Group Order QR')

@section('content')
    <div class="mb-6">
        <h2 class="text-xl font-bold text-slate-900">Đăng nhập</h2>
        <p class="mt-1 text-sm text-slate-500">Nhập tên đăng nhập và mật khẩu để vào Dashboard quản trị.</p>
    </div>

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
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
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">
                Mật khẩu
            </label>
            <input id="password"
                   name="password"
                   type="password"
                   required
                   autocomplete="current-password"
                   placeholder="••••••••"
                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 transition focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
        </div>

        <div class="flex items-center justify-between pt-1">
            <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                <input type="checkbox"
                       name="remember"
                       value="1"
                       class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                <span>Ghi nhớ đăng nhập</span>
            </label>
        </div>

        <button type="submit"
                class="mt-2 flex w-full items-center justify-center rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500/40">
            Đăng nhập
        </button>
    </form>

    <div class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-600">
        Chưa có tài khoản?
        <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:text-brand-700">
            Đăng ký ngay
        </a>
    </div>
@endsection
