@php
    $isDemo = $isDemoAccount ?? (method_exists($user, 'isDemoAccount')
        ? $user->isDemoAccount()
        : in_array(
            strtolower((string) $user->email),
            config('auth.demo_accounts', ['guru.demo@socratesread.id', 'siswa.demo@socratesread.id']),
            true
        ));
@endphp

<section class="password-edit-panel bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 sm:p-8 mt-6" aria-labelledby="change-password-heading">
    <div class="flex items-center justify-between gap-3 pb-5 border-b border-slate-100">
        <div class="min-w-0">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 m-0">KEAMANAN AKUN</p>
            <h2 id="change-password-heading" class="text-xl font-bold text-slate-900 mt-1 m-0">Kelola Akses Akun</h2>
            <p class="text-xs text-slate-500 mt-0.5 m-0">Perbarui email dan kata sandi untuk melindungi privasi akun Anda.</p>
        </div>
        <span class="w-10 h-10 text-slate-400 flex items-center justify-center shrink-0">
            <x-icon name="shield-check" class="w-5 h-5" />
        </span>
    </div>

    @if ($isDemo)
        <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50/80 px-4 py-3.5 flex items-start gap-3" role="note">
            <x-icon name="triangle-alert" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
            <div class="text-xs text-amber-900 leading-relaxed">
                <strong class="font-bold">Mode Akun Demo:</strong> Perubahan alamat email dan kata sandi dinonaktifkan untuk akun demo bersama agar akses tetap konsisten bagi seluruh pengguna.
            </div>
        </div>
    @endif

    {{-- Form 1: Alamat Email --}}
    <div class="account-email-section mt-6 pt-2">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div class="min-w-0">
                <h3 class="text-base font-bold text-slate-800 m-0">Alamat Email</h3>
                <p class="text-xs text-slate-500 mt-0.5 m-0 break-all min-w-0">
                    Email aktif saat ini: <strong class="text-slate-800 font-semibold break-all">{{ $user->email }}</strong>
                </p>
            </div>
            <span class="inline-flex items-center gap-1 text-[11px] font-medium text-slate-500">
                <x-icon name="check" class="w-3 h-3 text-slate-500" />
                Terverifikasi
            </span>
        </div>

        <form method="POST" action="{{ route('settings.email.update') }}" class="profile-form mt-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email Baru</label>
                    <input id="email" 
                           name="email" 
                           type="email" 
                           class="w-full px-4 py-2.5 rounded-xl border @error('email') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror bg-white text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all disabled:bg-slate-50 disabled:text-slate-400 disabled:cursor-not-allowed" 
                           value="{{ old('email', $user->email) }}" 
                           autocomplete="email" 
                           @disabled($isDemo)
                           required>
                    @error('email')
                        <small class="text-xs text-rose-600 font-medium mt-1 block">{{ $message }}</small>
                    @enderror
                </div>

                <div>
                    <label for="email_current_password" class="block text-xs font-semibold text-slate-700 mb-1.5">Konfirmasi Kata Sandi Saat Ini</label>
                    <input id="email_current_password" 
                           name="email_current_password" 
                           type="password" 
                           class="w-full px-4 py-2.5 rounded-xl border @error('email_current_password') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror bg-white text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all disabled:bg-slate-50 disabled:text-slate-400 disabled:cursor-not-allowed" 
                           placeholder="Masukkan sandi saat ini"
                           autocomplete="current-password" 
                           @disabled($isDemo)
                           required>
                    @error('email_current_password')
                        <small class="text-xs text-rose-600 font-medium mt-1 block">{{ $message }}</small>
                    @enderror
                </div>
            </div>

            <div class="mt-4 flex justify-end">
                <button type="submit"
                        @disabled($isDemo)
                        class="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-bold text-white bg-slate-800 hover:bg-slate-900 active:scale-98 rounded-xl shadow-xs transition-all cursor-pointer disabled:bg-slate-300 disabled:hover:bg-slate-300 disabled:cursor-not-allowed disabled:active:scale-100">
                    <x-icon name="check" class="w-3.5 h-3.5" />
                    <span>Simpan Alamat Email</span>
                </button>
            </div>
        </form>

        @if (! $isDemo && ! empty($pendingEmailChange))
            <div class="mt-5 rounded-2xl border border-blue-200 bg-blue-50/60 p-4 sm:p-5" aria-labelledby="pending-email-otp-heading">
                <div class="flex items-start justify-between gap-3 flex-wrap">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-blue-700 m-0">VERIFIKASI PERUBAHAN EMAIL</p>
                        <h4 id="pending-email-otp-heading" class="text-sm font-bold text-slate-900 mt-1 m-0">
                            Masukkan Kode OTP 6 Digit
                        </h4>
                        <p class="text-xs text-slate-600 mt-1 m-0">
                            Kami telah mengirim kode OTP ke <strong class="text-slate-900">{{ $pendingEmailChange['email'] }}</strong>. Berlaku selama 15 menit.
                        </p>
                        <p class="mt-1.5 text-xs text-amber-800 m-0">
                            Belum menerima email? Cek juga folder <strong class="font-semibold">Spam</strong> atau <strong class="font-semibold">Junk</strong>.
                        </p>
                    </div>
                </div>

                <form method="POST" action="{{ route('settings.email.verify') }}" class="mt-4 flex flex-col sm:flex-row sm:items-start gap-3">
                    @csrf
                    <div class="flex-1 max-w-xs">
                        <label for="email_otp" class="sr-only">Kode OTP Perubahan Email</label>
                        <input id="email_otp"
                               name="email_otp"
                               type="text"
                               inputmode="numeric"
                               pattern="[0-9]{6}"
                               maxlength="6"
                               autocomplete="one-time-code"
                               placeholder="000000"
                               class="w-full px-4 py-2.5 rounded-xl border @error('email_otp') border-rose-300 ring-2 ring-rose-100 @else border-blue-200 @enderror bg-white text-sm font-mono font-bold tracking-[0.3em] text-center text-slate-900 placeholder:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/25 focus:border-blue-600 transition-all"
                               required>
                        @error('email_otp')
                            <small class="text-xs text-rose-600 font-medium mt-1.5 block">{{ $message }}</small>
                        @enderror
                    </div>

                    <button type="submit" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 active:scale-98 rounded-xl shadow-xs transition-all cursor-pointer shrink-0">
                        <x-icon name="check" class="w-3.5 h-3.5" />
                        <span>Verifikasi OTP</span>
                    </button>
                </form>

                <div class="mt-3 pt-3 border-t border-blue-200/70 flex items-center gap-4 flex-wrap">
                    <form method="POST" action="{{ route('settings.email.resend') }}" class="inline">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-700 hover:text-blue-900 bg-transparent border-0 p-0 cursor-pointer">
                            <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                            <span>Kirim Ulang OTP</span>
                        </button>
                    </form>

                    <form method="POST" action="{{ route('settings.email.cancel') }}" class="inline">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-rose-600 bg-transparent border-0 p-0 cursor-pointer">
                            <x-icon name="x" class="w-3.5 h-3.5" />
                            <span>Batalkan Perubahan</span>
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <div class="h-px bg-slate-100 my-6" role="separator"></div>

    {{-- Form 2: Ubah Kata Sandi --}}
    <div class="account-password-section">
        <div>
            <h3 class="text-base font-bold text-slate-800 m-0">Ubah Kata Sandi</h3>
            <p class="text-xs text-slate-500 mt-0.5 m-0">Gunakan minimal 8 karakter dengan kombinasi huruf dan angka.</p>
        </div>

        <form method="POST" action="{{ route('settings.password.update') }}" class="profile-form mt-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-3 items-end gap-4">
                <div>
                    <label for="current_password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi Saat Ini</label>
                    <input id="current_password" 
                           name="current_password" 
                           type="password" 
                           class="w-full px-4 py-2.5 rounded-xl border @error('current_password') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror bg-white text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all disabled:bg-slate-50 disabled:text-slate-400 disabled:cursor-not-allowed" 
                           placeholder="Sandi saat ini"
                           autocomplete="current-password" 
                           @disabled($isDemo)
                           required>
                    @error('current_password')
                        <small class="text-xs text-rose-600 font-medium mt-1 block">{{ $message }}</small>
                    @enderror
                </div>

                <div>
                    <label for="new_password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi Baru</label>
                    <input id="new_password" 
                           name="new_password" 
                           type="password" 
                           class="w-full px-4 py-2.5 rounded-xl border @error('new_password') border-rose-300 ring-2 ring-rose-100 @else border-slate-200 @enderror bg-white text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all disabled:bg-slate-50 disabled:text-slate-400 disabled:cursor-not-allowed" 
                           placeholder="Minimal 8 karakter"
                           autocomplete="new-password" 
                           minlength="8" 
                           @disabled($isDemo)
                           required>
                    @error('new_password')
                        <small class="text-xs text-rose-600 font-medium mt-1 block">{{ $message }}</small>
                    @enderror
                </div>

                <div>
                    <label for="new_password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">Konfirmasi Kata Sandi Baru</label>
                    <input id="new_password_confirmation" 
                           name="new_password_confirmation" 
                           type="password" 
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition-all disabled:bg-slate-50 disabled:text-slate-400 disabled:cursor-not-allowed" 
                           placeholder="Ulangi kata sandi baru"
                           autocomplete="new-password" 
                           minlength="8" 
                           @disabled($isDemo)
                           required>
                </div>
            </div>

            <div class="mt-4 flex justify-end">
                <button type="submit"
                        @disabled($isDemo)
                        class="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-bold text-white bg-slate-800 hover:bg-slate-900 active:scale-98 rounded-xl shadow-xs transition-all cursor-pointer disabled:bg-slate-300 disabled:hover:bg-slate-300 disabled:cursor-not-allowed disabled:active:scale-100">
                    <x-icon name="shield-check" class="w-3.5 h-3.5" />
                    <span>Simpan Kata Sandi</span>
                </button>
            </div>
        </form>
    </div>
</section>
