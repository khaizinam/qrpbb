@extends('layouts.app')

@section('title', 'Xác thực Access Password - Group Order QR')
@section('page_title', 'Xác thực mật khẩu truy cập')

@section('content')
    <div class="mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
        <h2 class="text-lg font-bold text-slate-900">Nhập Access Password</h2>
        <p class="mt-1 text-sm text-slate-500">Khu vực đối soát và đóng/mở menu được bảo vệ bởi Access Password.</p>

        <form method="POST" action="{{ route('access.verify.post') }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="access_password" class="mb-1.5 block text-sm font-medium text-slate-700">Mật khẩu truy cập</label>
                <input id="access_password"
                       name="access_password"
                       type="password"
                       required
                       autofocus
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
            </div>

            <button type="submit"
                    class="w-full rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">
                Mở khóa
            </button>
        </form>
    </div>
@endsection
