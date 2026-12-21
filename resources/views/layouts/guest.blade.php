<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Crew') }} — People, connected.</title>

        <script>
            if (localStorage.getItem('theme') === 'dark') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        </script>

        <!-- Favicon & Icons -->
        <link rel="icon" type="image/svg+xml" href="{{ app_icon() }}">
        <link rel="apple-touch-icon" href="{{ app_icon() }}">

        <!-- Fonts: Plus Jakarta Sans -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <!-- Scripts & Styles -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <link rel="stylesheet" href="{{ asset('css/crew-theme.css') }}">

        <!-- Lucide Icons -->
        <script src="https://unpkg.com/lucide@latest"></script>

        <style>
            [x-cloak] { display: none !important; }
        </style>
    </head>
    <body class="h-full antialiased selection:bg-blue-600 selection:text-white"
          x-data="{
              theme: localStorage.getItem('theme') || 'light',
              colomboTime: '',
              melbourneTime: '',
              updateClocks() {
                  const now = new Date();
                  try {
                      this.colomboTime = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Colombo', hour: '2-digit', minute: '2-digit', hour12: false }).format(now);
                      this.melbourneTime = new Intl.DateTimeFormat('en-GB', { timeZone: 'Australia/Melbourne', hour: '2-digit', minute: '2-digit', hour12: false }).format(now);
                  } catch (e) {}
              },
              toggleTheme() {
                  this.theme = this.theme === 'light' ? 'dark' : 'light';
                  localStorage.setItem('theme', this.theme);
                  document.documentElement.classList.toggle('dark', this.theme === 'dark');
                  this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
              }
          }"
          x-init="updateClocks(); setInterval(() => updateClocks(), 30000); $nextTick(() => { if (window.lucide) lucide.createIcons(); })">

        <div class="crew-auth-shell">
            <!-- Left Midnight Navy Brand Panel (Matches Crew PDF Page 1–2) -->
            <section class="crew-auth-hero hidden lg:flex flex-col justify-between p-12 xl:p-16">
                <!-- Top Brand Wordmark -->
                <div>
                    <a href="{{ url('/') }}" class="inline-flex flex-col group focus:outline-none">
                        <x-crew-logo variant="dark" size="lg" />
                    </a>
                </div>

                <!-- Center Messaging -->
                <div class="max-w-md space-y-6 my-auto py-12">
                    <h1 class="crew-auth-headline">
                        Great teams aren't<br>bound by borders.
                    </h1>

                    <ul class="space-y-3.5 crew-auth-bullet">
                        <li class="flex items-center gap-3">
                            <span class="crew-auth-check">
                                <svg class="w-3 h-3" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 10.5l3.5 3.5 7.5-7.5"/></svg>
                            </span>
                            <span>Clock in on your client's hours, in their timezone</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="crew-auth-check">
                                <svg class="w-3 h-3" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 10.5l3.5 3.5 7.5-7.5"/></svg>
                            </span>
                            <span>Leave, payslips and training in one place</span>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="crew-auth-check">
                                <svg class="w-3 h-3" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 10.5l3.5 3.5 7.5-7.5"/></svg>
                            </span>
                            <span>Every client covered, every day</span>
                        </li>
                    </ul>
                </div>

                <!-- Bottom Live Dual-Timezone & CTC Attribution -->
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-medium text-slate-400 tabular-nums">
                    <span x-show="colomboTime">Colombo <strong class="text-slate-200 font-semibold" x-text="colomboTime"></strong></span>
                    <span x-show="melbourneTime">Melbourne <strong class="text-slate-200 font-semibold" x-text="melbourneTime"></strong></span>
                    <span class="text-slate-400/90">By Ceylon Talent Connect</span>
                </div>
            </section>

            <!-- Right Form Panel (Subtle Lavender-Blue Glow + Floating White Card) -->
            <section class="crew-auth-panel flex flex-col justify-center items-center px-5 py-10 sm:px-8 min-h-screen relative">
                <!-- Theme Toggle -->
                <div class="absolute top-5 right-5 z-20">
                    <button type="button"
                            @click="toggleTheme()"
                            class="crew-auth-toggle-btn transition-all cursor-pointer shadow-xs"
                            :title="theme === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode'">
                        <i data-lucide="sun" x-show="theme === 'dark'" x-cloak class="w-4 h-4 text-amber-400"></i>
                        <i data-lucide="moon" x-show="theme !== 'dark'" class="w-4 h-4 text-slate-600"></i>
                    </button>
                </div>

                <div class="crew-auth-wrap relative z-10 space-y-6">
                    <!-- Mobile Brand Header -->
                    <div class="flex lg:hidden flex-col items-center text-center mb-2">
                        <a href="{{ url('/') }}" class="inline-flex flex-col items-center">
                            <x-crew-logo variant="light" size="lg" class="dark:hidden items-center" />
                            <x-crew-logo variant="dark" size="lg" class="hidden dark:inline-flex items-center" />
                        </a>
                    </div>

                    <!-- Floating Auth Card -->
                    <div class="crew-auth-card p-7 sm:p-9">
                        {{ $slot }}
                    </div>

                    <!-- Mobile Footer -->
                    <p class="text-center text-[11px] font-medium text-slate-500 dark:text-slate-400 lg:hidden tabular-nums">
                        <span x-show="colomboTime">Colombo <span x-text="colomboTime"></span> &middot; </span>
                        <span x-show="melbourneTime">Melbourne <span x-text="melbourneTime"></span> &middot; </span>
                        By Ceylon Talent Connect
                    </p>
                </div>
            </section>
        </div>
    </body>
</html>
