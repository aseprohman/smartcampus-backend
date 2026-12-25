<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ?? 'IAM Monitoring' }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen bg-slate-950 text-slate-100">
        <div class="relative min-h-screen overflow-hidden">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_top,_rgba(14,165,233,0.18),_transparent_40%),radial-gradient(circle_at_bottom_right,_rgba(16,185,129,0.16),_transparent_30%)]"></div>

            <div class="relative mx-auto flex min-h-screen max-w-7xl flex-col lg:flex-row">
                @auth('web')
                    <aside class="border-b border-white/10 bg-slate-900/80 backdrop-blur lg:min-h-screen lg:w-72 lg:border-r lg:border-b-0">
                        <div class="space-y-8 p-6">
                            <div class="space-y-2">
                                <p class="text-xs font-semibold uppercase tracking-[0.3em] text-cyan-300">Superapps Kampus</p>
                                <div>
                                    <h1 class="text-2xl font-semibold text-white">IAM Monitoring</h1>
                                    <p class="text-sm text-slate-300">Internal read-only operations surface for web superusers.</p>
                                </div>
                            </div>

                            <nav class="space-y-2">
                                @php($navLinks = [
                                    ['label' => 'Dashboard', 'route' => route('iam.web.admin.dashboard'), 'enabled' => true],
                                    ['label' => 'Horizon', 'route' => url('/'.trim((string) config('iam.web_monitoring.packages.horizon.path', 'horizon'), '/')), 'enabled' => (bool) config('iam.web_monitoring.packages.horizon.enabled', true)],
                                    ['label' => 'Pulse', 'route' => url('/'.trim((string) config('iam.web_monitoring.packages.pulse.path', 'pulse'), '/')), 'enabled' => (bool) config('iam.web_monitoring.packages.pulse.enabled', true)],
                                    ['label' => 'Sentry Status', 'route' => route('iam.web.admin.sentry'), 'enabled' => true],
                                    ['label' => 'Uptime Kuma', 'route' => route('iam.web.admin.uptime'), 'enabled' => true],
                                ])

                                @foreach ($navLinks as $link)
                                    @continue(! $link['enabled'])

                                    <a
                                        href="{{ $link['route'] }}"
                                        class="flex items-center justify-between rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-sm text-slate-200 transition hover:border-cyan-400/40 hover:bg-cyan-400/10 hover:text-white"
                                    >
                                        <span>{{ $link['label'] }}</span>
                                        <span class="text-xs uppercase tracking-[0.2em] text-slate-400">Open</span>
                                    </a>
                                @endforeach
                            </nav>

                            <div class="rounded-3xl border border-amber-400/20 bg-amber-400/10 p-4 text-sm text-amber-100">
                                <p class="font-medium">Environment: {{ app()->environment() }}</p>
                                <p class="mt-1 text-amber-50/80">Do not expose this panel outside trusted internal access.</p>
                            </div>
                        </div>
                    </aside>
                @endauth

                <main class="flex-1 p-4 sm:p-6 lg:p-10">
                    @auth('web')
                        <header class="mb-8 flex flex-col gap-4 rounded-3xl border border-white/10 bg-slate-900/70 p-5 shadow-2xl shadow-slate-950/30 backdrop-blur md:flex-row md:items-center md:justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.3em] text-emerald-300">Authenticated Web Session</p>
                                <h2 class="mt-2 text-2xl font-semibold text-white">{{ $heading ?? 'Monitoring Overview' }}</h2>
                            </div>

                            <div class="flex items-center gap-4">
                                <div class="text-right">
                                    <p class="text-sm font-medium text-white">{{ auth('web')->user()?->username }}</p>
                                    <p class="text-xs uppercase tracking-[0.2em] text-slate-400">{{ auth('web')->user()?->email }}</p>
                                </div>

                                <form method="POST" action="{{ route('iam.web.logout') }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="rounded-2xl border border-rose-400/30 bg-rose-400/10 px-4 py-2 text-sm font-medium text-rose-100 transition hover:bg-rose-400/20"
                                    >
                                        Logout
                                    </button>
                                </form>
                            </div>
                        </header>
                    @endauth

                    @if (session('status'))
                        <div class="mb-6 rounded-2xl border border-emerald-400/30 bg-emerald-400/10 px-4 py-3 text-sm text-emerald-100">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-6 rounded-2xl border border-rose-400/30 bg-rose-400/10 px-4 py-3 text-sm text-rose-100">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    {{ $slot ?? '' }}
                    @yield('content')
                </main>
            </div>
        </div>
    </body>
</html>
