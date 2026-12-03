@extends('layouts.app')

@section('title', 'Ganti Password - MANXMARKET')
@section('page_title', 'Ganti Password Saya')

@section('content')
<div class="flex flex-col gap-6 max-w-xl mx-auto w-full">
    <div class="bg-surface-white dark:bg-slate-900 rounded-3xl p-6 border border-border-subtle dark:border-slate-800 shadow-sm transition-colors">
        <div class="flex items-start gap-3.5">
            <div class="w-11 h-11 rounded-2xl bg-blue-50 dark:bg-blue-950/60 text-secondary dark:text-blue-400 border border-blue-100 dark:border-blue-900/40 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[26px]" aria-hidden="true">key</span>
            </div>
            <div>
                <h1 class="font-bold text-xl text-text-main dark:text-white tracking-tight">Ganti Password Akun</h1>
                <p class="text-xs text-text-muted mt-0.5 leading-relaxed">
                    Berlaku untuk akun <span class="font-mono font-semibold text-text-main dark:text-slate-200">&#64;{{ Auth::user()->username }}</span>.
                    Setelah tersimpan, password lama langsung tidak berlaku.
                </p>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200 px-4 py-3.5 rounded-2xl flex items-center gap-2.5 text-xs font-semibold shadow-xs" role="status">
            <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400 text-[20px]" aria-hidden="true">check_circle</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-900 dark:text-red-200 px-4 py-3.5 rounded-2xl text-xs font-semibold shadow-xs" role="alert">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-red-600 dark:text-red-400 text-[20px]" aria-hidden="true">error</span>
                <span>{{ $errors->first() }}</span>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" id="changePasswordForm" class="bg-surface-white dark:bg-slate-900 rounded-3xl border border-border-subtle dark:border-slate-800 shadow-sm p-6 flex flex-col gap-4">
        @csrf
        @method('PUT')

        <div>
            <label class="form-label !text-xs !font-bold !text-text-main dark:!text-slate-200" for="current_password">Password Saat Ini *</label>
            <div class="relative">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 dark:text-slate-400 text-[18px] pointer-events-none" aria-hidden="true">lock</span>
                <input type="password" id="current_password" name="current_password" autocomplete="current-password" required autofocus
                       class="form-control !pl-10 !pr-11 font-mono" placeholder="Ketik password yang dipakai login sekarang"
                       aria-describedby="currentPasswordHint">
                <button type="button" data-pw-toggle="current_password" class="absolute right-2 top-1/2 -translate-y-1/2 grid place-items-center min-h-9 min-w-9 rounded-lg text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white focus-visible:outline-2 focus-visible:outline-blue-600 dark:focus-visible:outline-blue-400 transition-colors cursor-pointer" aria-label="Tampilkan atau sembunyikan password saat ini">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
                </button>
            </div>
            <p id="currentPasswordHint" class="text-[11px] text-text-muted mt-1.5">Dipakai untuk memastikan yang mengganti password adalah pemilik akun.</p>
        </div>

        <div class="pt-3 border-t border-border-subtle dark:border-slate-800 flex flex-col gap-4">
            <div>
                <label class="form-label !text-xs !font-bold !text-text-main dark:!text-slate-200" for="password">Password Baru *</label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 dark:text-slate-400 text-[18px] pointer-events-none" aria-hidden="true">lock_reset</span>
                    <input type="password" id="password" name="password" autocomplete="new-password" required
                           class="form-control !pl-10 !pr-11 font-mono" placeholder="Minimal 8 karakter, kombinasi huruf & angka"
                           aria-describedby="newPasswordRules">
                    <button type="button" data-pw-toggle="password" class="absolute right-2 top-1/2 -translate-y-1/2 grid place-items-center min-h-9 min-w-9 rounded-lg text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white focus-visible:outline-2 focus-visible:outline-blue-600 dark:focus-visible:outline-blue-400 transition-colors cursor-pointer" aria-label="Tampilkan atau sembunyikan password baru">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
                    </button>
                </div>
                <ul id="newPasswordRules" class="mt-2 flex flex-col gap-1 text-[11px] font-medium">
                    <li data-rule="length" class="flex items-center gap-1.5 text-text-muted">
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">radio_button_unchecked</span>
                        <span>Minimal 8 karakter</span>
                    </li>
                    <li data-rule="letter" class="flex items-center gap-1.5 text-text-muted">
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">radio_button_unchecked</span>
                        <span>Mengandung huruf</span>
                    </li>
                    <li data-rule="number" class="flex items-center gap-1.5 text-text-muted">
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">radio_button_unchecked</span>
                        <span>Mengandung angka</span>
                    </li>
                </ul>
            </div>

            <div>
                <label class="form-label !text-xs !font-bold !text-text-main dark:!text-slate-200" for="password_confirmation">Ulangi Password Baru *</label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 dark:text-slate-400 text-[18px] pointer-events-none" aria-hidden="true">done_all</span>
                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required
                           class="form-control !pl-10 !pr-11 font-mono" placeholder="Ketik ulang password baru"
                           aria-describedby="confirmMatchHint">
                    <button type="button" data-pw-toggle="password_confirmation" class="absolute right-2 top-1/2 -translate-y-1/2 grid place-items-center min-h-9 min-w-9 rounded-lg text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white focus-visible:outline-2 focus-visible:outline-blue-600 dark:focus-visible:outline-blue-400 transition-colors cursor-pointer" aria-label="Tampilkan atau sembunyikan ulangi password baru">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
                    </button>
                </div>
                <p id="confirmMatchHint" class="text-[11px] mt-1.5 text-text-muted">Harus sama persis dengan password baru.</p>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-border-subtle dark:border-slate-800">
            <button type="submit" id="changePasswordSubmit" class="min-h-11 px-5 py-2.5 rounded-xl bg-primary hover:bg-primary-hover dark:bg-blue-600 dark:hover:bg-blue-700 text-white font-bold text-xs shadow-xs transition-all flex items-center gap-1.5 cursor-pointer active:scale-95 focus-visible:outline-2 focus-visible:outline-blue-600 dark:focus-visible:outline-blue-400">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>
                <span>Simpan Password Baru</span>
            </button>
        </div>
    </form>

    <div class="bg-surface-white dark:bg-slate-900 rounded-2xl border border-border-subtle dark:border-slate-800 p-4 flex items-start gap-2.5 text-[11px] leading-relaxed text-text-muted">
        <span class="material-symbols-outlined text-[18px] text-slate-500 dark:text-slate-400 shrink-0" aria-hidden="true">info</span>
        <p>
            Lupa password dan tidak bisa login? Hanya Owner yang dapat mereset password akun staf dari halaman
            <span class="font-semibold text-text-main dark:text-slate-200">Manajemen Pengguna &amp; Role</span>.
            Hubungi Owner toko untuk meminta reset.
        </p>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('password_confirmation');
    const confirmHint = document.getElementById('confirmMatchHint');
    const form = document.getElementById('changePasswordForm');
    const submitBtn = document.getElementById('changePasswordSubmit');

    document.querySelectorAll('[data-pw-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById(btn.dataset.pwToggle);
            if (!input) return;
            const icon = btn.querySelector('.material-symbols-outlined');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            if (icon) icon.textContent = show ? 'visibility_off' : 'visibility';
            btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        });
    });

    const rules = {
        length: function (value) { return value.length >= 8; },
        letter: function (value) { return /[A-Za-z]/.test(value); },
        number: function (value) { return /[0-9]/.test(value); }
    };

    function paintRule(name, passed) {
        const item = document.querySelector('[data-rule="' + name + '"]');
        if (!item) return;
        const icon = item.querySelector('.material-symbols-outlined');
        item.className = 'flex items-center gap-1.5 ' + (passed ? 'text-emerald-700 dark:text-emerald-400 font-semibold' : 'text-text-muted');
        if (icon) icon.textContent = passed ? 'check_circle' : 'radio_button_unchecked';
    }

    function refreshRules() {
        if (!passwordInput) return;
        const value = passwordInput.value;
        Object.keys(rules).forEach(function (name) { paintRule(name, rules[name](value)); });
        refreshMatch();
    }

    function refreshMatch() {
        if (!confirmInput || !confirmHint) return;
        if (confirmInput.value === '') {
            confirmHint.textContent = 'Harus sama persis dengan password baru.';
            confirmHint.className = 'text-[11px] mt-1.5 text-text-muted';
            return;
        }
        const matches = confirmInput.value === passwordInput.value;
        confirmHint.textContent = matches ? 'Konfirmasi password sudah cocok.' : 'Konfirmasi password belum cocok dengan password baru.';
        confirmHint.className = 'text-[11px] mt-1.5 font-semibold ' + (matches ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-700 dark:text-red-400');
    }

    passwordInput?.addEventListener('input', refreshRules);
    confirmInput?.addEventListener('input', refreshMatch);

    form?.addEventListener('submit', function () {
        if (!submitBtn) return;
        submitBtn.disabled = true;
        submitBtn.querySelector('span:last-child').textContent = 'Menyimpan...';
    });

    refreshRules();
})();
</script>
@endpush
