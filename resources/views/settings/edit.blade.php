@extends('layouts.app')

@section('title', 'Cài đặt SePay - Group Order QR')
@section('page_title', 'Cài đặt SePay & Tài khoản nhận tiền')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <!-- Callback URL Card -->
        <div class="rounded-2xl border border-indigo-200 bg-indigo-50/70 p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-semibold uppercase tracking-wider text-indigo-700">Link Callback (Webhook URL dán lên SePay)</div>
                    <div class="mt-1 break-all font-mono text-sm font-semibold text-slate-900">{{ $callbackUrl }}</div>
                    <p class="mt-1 text-xs text-indigo-700/80">Link cố định và duy nhất cho tài khoản của bạn (không thể thay đổi để tránh gián đoạn kết nối SePay).</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button"
                            onclick="navigator.clipboard?.writeText('{{ $callbackUrl }}').then(() => { this.textContent = 'Đã copy!'; setTimeout(() => this.textContent = 'Copy Link', 1500); })"
                            class="rounded-xl bg-white px-3.5 py-2 text-xs font-semibold text-indigo-700 shadow-2xs hover:bg-indigo-100">
                        Copy Link
                    </button>
                </div>
            </div>
        </div>

        <!-- 5 Required SePay Fields -->
        <form method="POST" action="{{ route('settings.update') }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs sm:p-6 space-y-5">
            @csrf
            @method('PUT')

            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Thông tin kết nối SePay</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Cần điền đủ cả 5 thông tin bên dưới để có thể tạo Menu và hiển thị mã QR thanh toán.</p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $setting->isSepayConfigured() ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                    {{ $setting->isSepayConfigured() ? 'Đã hoàn tất cài đặt' : 'Chưa hoàn tất' }}
                </span>
            </div>

            <div>
                <label for="sepay_api_key" class="mb-1.5 block text-sm font-medium text-slate-700">
                    Secret Key (SePay API Key) <span class="text-rose-500">*</span>
                </label>
                <div class="flex flex-col gap-2 sm:flex-row sm:items-stretch">
                    <div class="relative flex-1">
                        <input id="sepay_api_key"
                               name="sepay_api_key"
                               type="password"
                               autocomplete="new-password"
                               required
                               value="{{ old('sepay_api_key', $setting->sepay_api_key) }}"
                               placeholder="Nhập Secret Key / API Key từ SePay"
                               class="w-full rounded-xl border border-slate-300 py-2.5 pl-3.5 pr-11 font-mono text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                        <button id="toggle-sepay-api-key"
                                type="button"
                                aria-label="Hiện Secret Key"
                                aria-pressed="false"
                                title="Hiện / Ẩn Secret Key"
                                class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 hover:text-slate-600 focus:outline-none">
                            <svg id="sepay-eye-show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <svg id="sepay-eye-hide" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <button id="random-sepay-api-key"
                                type="button"
                                title="Tạo ngẫu nhiên 12 ký tự bảo mật"
                                class="inline-flex flex-1 sm:flex-none items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-slate-50">
                            <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span>Random</span>
                        </button>
                        <button id="copy-sepay-api-key"
                                type="button"
                                title="Sao chép Secret Key để dán qua SePay"
                                class="inline-flex flex-1 sm:flex-none items-center justify-center gap-1.5 rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2.5 text-xs font-semibold text-indigo-700 shadow-2xs transition hover:bg-indigo-100">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                            <span id="copy-sepay-api-key-label">Sao chép</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @php
                    $selectedBankCode = old('default_bank_code', $setting->default_bank_code);
                    $selectedBankLabel = $banks[$selectedBankCode] ?? null;
                @endphp
                <div class="relative" id="bank-select-wrapper">
                    <label for="bank-select-trigger" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Ngân hàng <span class="text-rose-500">*</span>
                    </label>

                    <select id="default_bank_code"
                            name="default_bank_code"
                            class="sr-only"
                            tabindex="-1"
                            aria-hidden="true">
                        <option value="">-- Chọn ngân hàng --</option>
                        @foreach ($banks as $code => $label)
                            <option value="{{ $code }}" {{ $selectedBankCode === $code ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>

                    <button id="bank-select-trigger"
                            type="button"
                            aria-haspopup="listbox"
                            aria-expanded="false"
                            class="flex w-full items-center justify-between gap-2 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-left text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                        <span id="bank-select-label" class="truncate {{ $selectedBankLabel ? 'text-slate-900' : 'text-slate-400' }}">
                            {{ $selectedBankLabel ?? 'Chọn ngân hàng...' }}
                        </span>
                        <svg id="bank-select-chevron" class="h-4 w-4 shrink-0 text-slate-400 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div id="bank-select-dropdown"
                         class="hidden absolute left-0 right-0 z-30 mt-1.5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg">
                        <div class="border-b border-slate-100 p-2">
                            <div class="relative">
                                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                                <input id="bank-select-search"
                                       type="text"
                                       autocomplete="off"
                                       placeholder="Tìm theo mã hoặc tên ngân hàng..."
                                       class="w-full rounded-lg border border-slate-200 bg-slate-50 py-2 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                            </div>
                        </div>

                        <ul id="bank-select-options"
                            role="listbox"
                            class="max-h-64 overflow-y-auto py-1 text-sm">
                            @foreach ($banks as $code => $label)
                                @php
                                    $parts = explode(' - ', $label, 2);
                                    $bankName = $parts[1] ?? $label;
                                    $isSelected = $selectedBankCode === $code;
                                @endphp
                                <li role="option"
                                    data-bank-code="{{ $code }}"
                                    data-bank-label="{{ $label }}"
                                    aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                                    class="bank-option flex cursor-pointer items-start justify-between gap-2 px-3 py-2 transition {{ $isSelected ? 'bg-brand-50 text-brand-700' : 'text-slate-700 hover:bg-slate-50' }}">
                                    <div class="min-w-0">
                                        <div class="font-semibold leading-snug">{{ $code }}</div>
                                        <div class="truncate text-xs text-slate-500">{{ $bankName }}</div>
                                    </div>
                                    <svg class="bank-check h-4 w-4 shrink-0 mt-0.5 text-brand-600 {{ $isSelected ? '' : 'hidden' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                </li>
                            @endforeach
                        </ul>

                        <div id="bank-select-empty" class="hidden px-3 py-4 text-center text-xs text-slate-500">
                            Không tìm thấy ngân hàng phù hợp.
                        </div>
                    </div>

                    @if ($selectedBankCode && ! $selectedBankLabel)
                        <p class="mt-1 text-xs text-amber-700">
                            Mã ngân hàng cũ ({{ $selectedBankCode }}) chưa khớp danh sách chuẩn, vui lòng chọn lại từ danh sách.
                        </p>
                    @endif
                    <p id="bank-select-error" class="mt-1 hidden text-xs font-medium text-rose-600">
                        Vui lòng chọn ngân hàng từ danh sách.
                    </p>
                </div>

                <div>
                    <label for="default_bank_account_number" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Số tài khoản <span class="text-rose-500">*</span>
                    </label>
                    <input id="default_bank_account_number"
                           name="default_bank_account_number"
                           type="text"
                           required
                           value="{{ old('default_bank_account_number', $setting->default_bank_account_number) }}"
                           placeholder="Nhập số tài khoản nhận tiền"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="default_bank_account_name" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Tên chủ sở hữu <span class="text-rose-500">*</span>
                    </label>
                    <input id="default_bank_account_name"
                           name="default_bank_account_name"
                           type="text"
                           required
                           value="{{ old('default_bank_account_name', $setting->default_bank_account_name) }}"
                           placeholder="VD: NGUYEN VAN A"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                    <p class="mt-1 text-xs text-slate-500">Tự động chuyển sang viết hoa không dấu (VD: NGUYEN VAN A).</p>
                </div>

                <div>
                    <label for="sepay_payment_prefix" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Prefix (Tiền tố nội dung CK) <span class="text-rose-500">*</span>
                    </label>
                    <input id="sepay_payment_prefix"
                           name="sepay_payment_prefix"
                           type="text"
                           required
                           value="{{ old('sepay_payment_prefix', $setting->sepay_payment_prefix ?? 'QR') }}"
                           placeholder="VD: QR"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit"
                        class="rounded-xl bg-brand-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">
                    Lưu cài đặt SePay
                </button>
            </div>
        </form>
    </div>

    <script>
        (function () {
            // 0. Secret Key: Toggle visibility, Random 12-char secure key, Copy to clipboard
            const secretKeyInput = document.getElementById('sepay_api_key');
            const toggleSecretKeyBtn = document.getElementById('toggle-sepay-api-key');
            const randomSecretKeyBtn = document.getElementById('random-sepay-api-key');
            const copySecretKeyBtn = document.getElementById('copy-sepay-api-key');
            const copySecretKeyLabel = document.getElementById('copy-sepay-api-key-label');
            const eyeShowIcon = document.getElementById('sepay-eye-show');
            const eyeHideIcon = document.getElementById('sepay-eye-hide');

            function setSecretKeyVisible(visible) {
                if (!secretKeyInput || !toggleSecretKeyBtn) return;
                secretKeyInput.type = visible ? 'text' : 'password';
                toggleSecretKeyBtn.setAttribute('aria-pressed', visible ? 'true' : 'false');
                toggleSecretKeyBtn.setAttribute('aria-label', visible ? 'Ẩn Secret Key' : 'Hiện Secret Key');
                eyeShowIcon?.classList.toggle('hidden', visible);
                eyeHideIcon?.classList.toggle('hidden', !visible);
            }

            function randomIndex(max) {
                if (window.crypto && window.crypto.getRandomValues) {
                    const buf = new Uint32Array(1);
                    const limit = Math.floor(0x100000000 / max) * max;
                    let value;
                    do {
                        window.crypto.getRandomValues(buf);
                        value = buf[0];
                    } while (value >= limit);
                    return value % max;
                }
                return Math.floor(Math.random() * max);
            }

            function generateSecureSecretKey(length = 12) {
                const upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
                const lower = 'abcdefghijkmnopqrstuvwxyz';
                const digits = '23456789';
                const all = upper + lower + digits;

                const chars = [
                    upper[randomIndex(upper.length)],
                    lower[randomIndex(lower.length)],
                    digits[randomIndex(digits.length)],
                ];

                while (chars.length < length) {
                    chars.push(all[randomIndex(all.length)]);
                }

                for (let i = chars.length - 1; i > 0; i--) {
                    const j = randomIndex(i + 1);
                    [chars[i], chars[j]] = [chars[j], chars[i]];
                }

                return chars.join('');
            }

            function copyTextToClipboard(text) {
                if (navigator.clipboard && window.isSecureContext) {
                    return navigator.clipboard.writeText(text);
                }

                return new Promise((resolve, reject) => {
                    const temp = document.createElement('textarea');
                    temp.value = text;
                    temp.style.position = 'fixed';
                    temp.style.opacity = '0';
                    document.body.appendChild(temp);
                    temp.select();
                    try {
                        const ok = document.execCommand('copy');
                        document.body.removeChild(temp);
                        ok ? resolve() : reject(new Error('copy failed'));
                    } catch (err) {
                        document.body.removeChild(temp);
                        reject(err);
                    }
                });
            }

            if (secretKeyInput && toggleSecretKeyBtn) {
                toggleSecretKeyBtn.addEventListener('click', function () {
                    setSecretKeyVisible(secretKeyInput.type === 'password');
                });
            }

            if (secretKeyInput && randomSecretKeyBtn) {
                randomSecretKeyBtn.addEventListener('click', function () {
                    secretKeyInput.value = generateSecureSecretKey(12);
                    setSecretKeyVisible(true);
                    secretKeyInput.focus();
                });
            }

            if (secretKeyInput && copySecretKeyBtn) {
                let copyResetTimer = null;
                copySecretKeyBtn.addEventListener('click', function () {
                    const val = secretKeyInput.value.trim();
                    if (!val) {
                        secretKeyInput.focus();
                        return;
                    }

                    copyTextToClipboard(val).then(() => {
                        if (copySecretKeyLabel) copySecretKeyLabel.textContent = 'Đã sao chép!';
                        if (copyResetTimer) clearTimeout(copyResetTimer);
                        copyResetTimer = setTimeout(() => {
                            if (copySecretKeyLabel) copySecretKeyLabel.textContent = 'Sao chép';
                        }, 1500);
                    });
                });
            }

            function removeDiacritics(value) {
                return value
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .replace(/[đĐ]/g, 'D');
            }

            // 1. Auto uppercase & remove diacritics for Account Name on keyup
            const accountNameInput = document.getElementById('default_bank_account_name');

            function normalizeAccountName(value) {
                return removeDiacritics(value).toUpperCase();
            }

            if (accountNameInput) {
                function formatAccountNameInput() {
                    const raw = accountNameInput.value;
                    const formatted = normalizeAccountName(raw);
                    if (formatted === raw) return;

                    const start = accountNameInput.selectionStart;
                    const end = accountNameInput.selectionEnd;

                    accountNameInput.value = formatted;

                    if (start !== null && end !== null) {
                        const newStart = normalizeAccountName(raw.slice(0, start)).length;
                        const newEnd = normalizeAccountName(raw.slice(0, end)).length;
                        accountNameInput.setSelectionRange(newStart, newEnd);
                    }
                }

                accountNameInput.addEventListener('keyup', function (e) {
                    if (e.isComposing) return;
                    formatAccountNameInput();
                });

                accountNameInput.addEventListener('compositionend', formatAccountNameInput);
                accountNameInput.addEventListener('change', formatAccountNameInput);
                accountNameInput.addEventListener('blur', formatAccountNameInput);
                accountNameInput.addEventListener('paste', function () {
                    setTimeout(formatAccountNameInput, 0);
                });
            }

            // 2. Searchable Bank Select (search by code or name, pick from list)
            const wrapper = document.getElementById('bank-select-wrapper');
            const selectEl = document.getElementById('default_bank_code');
            const trigger = document.getElementById('bank-select-trigger');
            const labelEl = document.getElementById('bank-select-label');
            const chevron = document.getElementById('bank-select-chevron');
            const dropdown = document.getElementById('bank-select-dropdown');
            const searchInput = document.getElementById('bank-select-search');
            const emptyState = document.getElementById('bank-select-empty');
            const errorEl = document.getElementById('bank-select-error');
            const optionItems = Array.from(document.querySelectorAll('#bank-select-options .bank-option'));

            if (!wrapper || !selectEl || !trigger || !dropdown || !searchInput) return;

            const searchableItems = optionItems.map((el) => {
                const code = el.dataset.bankCode || '';
                const label = el.dataset.bankLabel || '';
                const haystack = removeDiacritics(code + ' ' + label).toLowerCase();
                return { el, code, label, haystack };
            });

            let isOpen = false;
            let activeIndex = -1;

            function getVisibleItems() {
                return searchableItems.filter((item) => !item.el.classList.contains('hidden'));
            }

            function updateActiveHighlight(visibleItems) {
                searchableItems.forEach((item) => item.el.classList.remove('bg-slate-100'));
                if (activeIndex >= 0 && activeIndex < visibleItems.length) {
                    const activeEl = visibleItems[activeIndex].el;
                    if (activeEl.dataset.bankCode !== selectEl.value) {
                        activeEl.classList.add('bg-slate-100');
                    }
                    activeEl.scrollIntoView({ block: 'nearest' });
                }
            }

            function filterOptions(query) {
                const tokens = removeDiacritics(query.trim()).toLowerCase().split(/\s+/).filter(Boolean);
                let visibleCount = 0;

                searchableItems.forEach((item) => {
                    const matched = tokens.every((token) => item.haystack.includes(token));
                    item.el.classList.toggle('hidden', !matched);
                    if (matched) visibleCount++;
                });

                emptyState.classList.toggle('hidden', visibleCount > 0);
                activeIndex = visibleCount > 0 ? 0 : -1;
                updateActiveHighlight(getVisibleItems());
            }

            function openDropdown() {
                isOpen = true;
                dropdown.classList.remove('hidden');
                trigger.setAttribute('aria-expanded', 'true');
                chevron?.classList.add('rotate-180');
                searchInput.value = '';
                filterOptions('');
                setTimeout(() => searchInput.focus(), 0);
            }

            function closeDropdown(returnFocus = false) {
                if (!isOpen) return;
                isOpen = false;
                dropdown.classList.add('hidden');
                trigger.setAttribute('aria-expanded', 'false');
                chevron?.classList.remove('rotate-180');
                activeIndex = -1;
                if (returnFocus) trigger.focus();
            }

            function selectBank(code, label) {
                selectEl.value = code;
                labelEl.textContent = label;
                labelEl.classList.remove('text-slate-400');
                labelEl.classList.add('text-slate-900');
                errorEl?.classList.add('hidden');
                trigger.classList.remove('border-rose-400');

                searchableItems.forEach((item) => {
                    const selected = item.code === code;
                    item.el.setAttribute('aria-selected', selected ? 'true' : 'false');
                    item.el.classList.toggle('bg-brand-50', selected);
                    item.el.classList.toggle('text-brand-700', selected);
                    item.el.classList.toggle('text-slate-700', !selected);
                    const check = item.el.querySelector('.bank-check');
                    if (check) check.classList.toggle('hidden', !selected);
                });

                closeDropdown(true);
            }

            trigger.addEventListener('click', function () {
                if (isOpen) {
                    closeDropdown(false);
                } else {
                    openDropdown();
                }
            });

            searchInput.addEventListener('input', function () {
                filterOptions(searchInput.value);
            });

            searchInput.addEventListener('keydown', function (e) {
                const visibleItems = getVisibleItems();
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (visibleItems.length > 0) {
                        activeIndex = (activeIndex + 1) % visibleItems.length;
                        updateActiveHighlight(visibleItems);
                    }
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (visibleItems.length > 0) {
                        activeIndex = (activeIndex - 1 + visibleItems.length) % visibleItems.length;
                        updateActiveHighlight(visibleItems);
                    }
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (visibleItems.length > 0) {
                        const chosen = visibleItems[activeIndex >= 0 ? activeIndex : 0];
                        selectBank(chosen.code, chosen.label);
                    }
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    closeDropdown(true);
                }
            });

            searchableItems.forEach((item) => {
                item.el.addEventListener('click', function () {
                    selectBank(item.code, item.label);
                });
            });

            document.addEventListener('click', function (e) {
                if (isOpen && !wrapper.contains(e.target)) {
                    closeDropdown(false);
                }
            });

            const form = selectEl.closest('form');
            if (form) {
                form.addEventListener('submit', function (e) {
                    if (!selectEl.value) {
                        e.preventDefault();
                        errorEl?.classList.remove('hidden');
                        trigger.classList.add('border-rose-400');
                        openDropdown();
                    }
                });
            }
        })();
    </script>
@endsection
