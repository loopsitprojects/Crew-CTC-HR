<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <!-- Error Alert -->
    @if (session('error'))
        <div class="mb-5 p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/80 text-rose-700 dark:text-rose-300 text-xs font-semibold flex items-start gap-2.5">
            <svg class="w-4 h-4 shrink-0 text-rose-600 dark:text-rose-400 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <div class="leading-relaxed">{{ session('error') }}</div>
        </div>
    @endif

    <div class="mb-6">
        <h2 class="crew-auth-title">Sign in</h2>
    </div>

    <!-- Work Account SSO Button (Google) -->
    <div class="space-y-4">
        <a href="{{ route('auth.google') }}" class="crew-auth-sso">
            <i data-lucide="lock" class="w-4 h-4 text-slate-600 dark:text-slate-300"></i>
            <span>Continue with your work account</span>
        </a>

        <!-- Divider -->
        <div class="relative flex items-center justify-center py-0.5">
            <div class="border-t crew-divider w-full"></div>
            <span class="px-3 text-xs font-medium text-slate-400 shrink-0" style="background-color:var(--crew-surface);font-size:11.5px;">or use email</span>
            <div class="border-t crew-divider w-full"></div>
        </div>
    </div>

    <form method="POST" action="{{ route('login') }}" x-data="{ loginVal: '{{ old('login', '') }}', showPass: false, showDemo: false }" class="space-y-4 mt-4">
        @csrf

        <!-- Email or Username -->
        <div class="space-y-1.5">
            <label for="login" class="crew-auth-label">Email</label>
            <input id="login"
                   type="text"
                   name="login"
                   x-model="loginVal"
                   required
                   autofocus
                   autocomplete="username"
                   placeholder="you@ceylontalentconnect.com"
                   class="crew-auth-input" />
            <x-input-error :messages="$errors->get('login')" class="mt-1" />
            <x-input-error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <!-- Password -->
        <div class="space-y-1.5">
            <div class="flex items-center justify-between">
                <label for="password" class="crew-auth-label">Password</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="crew-auth-link">Forgot password?</a>
                @endif
            </div>
            <div class="relative flex items-center">
                <input id="password"
                       :type="showPass ? 'text' : 'password'"
                       name="password"
                       required
                       autocomplete="current-password"
                       placeholder="••••••••••••"
                       class="crew-auth-input pr-14" />
                <button type="button"
                        @click="showPass = !showPass"
                        class="absolute right-3.5 crew-auth-link focus:outline-none cursor-pointer"
                        x-text="showPass ? 'Hide' : 'Show'">
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <!-- Keep me signed in -->
        <div class="pt-0.5">
            <label for="remember_me" class="inline-flex items-center gap-2.5 cursor-pointer">
                <input id="remember_me"
                       type="checkbox"
                       name="remember"
                       checked
                       class="crew-auth-checkbox">
                <span class="text-xs font-medium text-slate-600 dark:text-slate-300" style="font-size:12.5px;">Keep me signed in on this device for 12 hours</span>
            </label>
        </div>

        <!-- Primary Submit Button -->
        <div class="pt-1.5">
            <button type="submit"
                    class="crew-btn-primary w-full py-2.5 px-4 flex items-center justify-center gap-2 cursor-pointer" style="font-size:13.5px;">
                <span>Sign in</span>
            </button>
        </div>

        <!-- Subtle Footer Links -->
        <div class="pt-3 flex items-center justify-between gap-3 font-medium" style="font-size:11.5px;">
            <div class="flex items-center gap-3.5">
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="crew-auth-link" style="font-size:11.5px;">Need help signing in?</a>
                @endif
                <span class="text-slate-400">English</span>
            </div>
            <button type="button"
                    @click="showDemo = !showDemo"
                    class="text-slate-400 hover:text-blue-600 dark:hover:text-blue-400 transition-colors cursor-pointer"
                    title="Quick fill UAT demo accounts">
                <span x-text="showDemo ? 'Hide accounts' : 'Demo accounts'"></span>
            </button>
        </div>

        <!-- Collapsible Quick Switcher (Preserves UAT / QA Convenience) -->
        <div x-show="showDemo" x-collapse x-cloak class="pt-3 border-t crew-divider">
            <div class="grid grid-cols-2 gap-2 text-xs">
                <button type="button"
                        @click="loginVal = 'admin'; document.getElementById('password').value = 'password';"
                        :class="loginVal === 'admin' ? 'is-selected' : ''"
                        class="crew-demo-card">
                    <div class="flex items-center gap-1.5 mb-0.5">
                        <span class="w-2 h-2 rounded-full bg-blue-600 shrink-0"></span>
                        <span class="font-bold text-slate-900 dark:text-slate-100" style="font-size:11.5px;">Super Admin</span>
                    </div>
                    <span class="text-slate-500 dark:text-slate-400 block truncate font-mono" style="font-size:10px;">admin</span>
                </button>

                <button type="button"
                        @click="loginVal = 'supuni'; document.getElementById('password').value = 'password';"
                        :class="loginVal === 'supuni' ? 'is-selected' : ''"
                        class="crew-demo-card">
                    <div class="flex items-center gap-1.5 mb-0.5">
                        <span class="w-2 h-2 rounded-full bg-purple-600 shrink-0"></span>
                        <span class="font-bold text-slate-900 dark:text-slate-100" style="font-size:11.5px;">HR Lead</span>
                    </div>
                    <span class="text-slate-500 dark:text-slate-400 block truncate font-mono" style="font-size:10px;">supuni</span>
                </button>

                <button type="button"
                        @click="loginVal = 'madara'; document.getElementById('password').value = 'password';"
                        :class="loginVal === 'madara' ? 'is-selected' : ''"
                        class="crew-demo-card">
                    <div class="flex items-center gap-1.5 mb-0.5">
                        <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                        <span class="font-bold text-slate-900 dark:text-slate-100" style="font-size:11.5px;">Manager</span>
                    </div>
                    <span class="text-slate-500 dark:text-slate-400 block truncate font-mono" style="font-size:10px;">madara</span>
                </button>

                <button type="button"
                        @click="loginVal = 'shimal'; document.getElementById('password').value = 'password';"
                        :class="loginVal === 'shimal' ? 'is-selected' : ''"
                        class="crew-demo-card">
                    <div class="flex items-center gap-1.5 mb-0.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                        <span class="font-bold text-slate-900 dark:text-slate-100" style="font-size:11.5px;">Employee</span>
                    </div>
                    <span class="text-slate-500 dark:text-slate-400 block truncate font-mono" style="font-size:10px;">shimal</span>
                </button>
            </div>
        </div>
    </form>
</x-guest-layout>
