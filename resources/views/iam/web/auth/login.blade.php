@php($title = 'IAM Monitoring Login')

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen bg-slate-950 text-slate-100">
        <div class="relative flex min-h-screen items-center justify-center overflow-hidden px-4 py-10">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_top,_rgba(14,165,233,0.22),_transparent_35%),radial-gradient(circle_at_bottom_left,_rgba(16,185,129,0.18),_transparent_30%),linear-gradient(135deg,_#020617,_#111827,_#0f172a)]"></div>

            <div class="relative grid w-full max-w-5xl overflow-hidden rounded-[2rem] border border-white/10 bg-slate-900/75 shadow-2xl shadow-cyan-950/40 backdrop-blur xl:grid-cols-[1.05fr_0.95fr]">
                <section class="hidden xl:flex xl:flex-col xl:justify-between border-r border-white/10 bg-white/5 p-10">
                    <div class="space-y-6">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-[0.4em] text-cyan-300">Superapps Kampus</p>
                            <h1 class="mt-4 text-4xl font-semibold leading-tight text-white">IAM Monitoring Console</h1>
                        </div>

                        <p class="max-w-xl text-base leading-7 text-slate-300">
                            Internal monitoring access for trusted superusers. Use your IAM username or email to continue into the protected web session area.
                        </p>
                    </div>

                    <div class="grid gap-4">
                        <div class="rounded-3xl border border-white/10 bg-slate-950/40 p-5">
                            <p class="text-sm font-medium text-white">Separate Guard Boundary</p>
                            <p class="mt-2 text-sm leading-6 text-slate-400">API access remains bearer-token based. This page only creates a session-backed `auth:web` login.</p>
                        </div>
                        <div class="rounded-3xl border border-amber-400/20 bg-amber-400/10 p-5 text-sm leading-6 text-amber-100">
                            Monitoring pages are restricted to active superuser access only.
                        </div>
                    </div>
                </section>

                <section class="p-6 sm:p-8 lg:p-10">
                    <div class="mx-auto max-w-md space-y-8">
                        <div class="space-y-3">
                            <p class="text-xs font-semibold uppercase tracking-[0.35em] text-cyan-300 xl:hidden">Superapps Kampus</p>
                            <h2 class="text-3xl font-semibold text-white">Sign in to monitoring</h2>
                            <p class="text-sm leading-6 text-slate-400">Enter your IAM credentials to access the internal monitoring dashboard.</p>
                        </div>

                        @if ($errors->any())
                            <div class="rounded-2xl border border-rose-400/30 bg-rose-400/10 px-4 py-3 text-sm text-rose-100">
                                {{ $errors->first() }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('iam.web.login.attempt') }}" class="space-y-5">
                            @csrf

                            <div class="space-y-2">
                                <label for="identifier" class="text-sm font-medium text-slate-200">Username or email</label>
                                <input
                                    id="identifier"
                                    name="identifier"
                                    type="text"
                                    value="{{ old('identifier') }}"
                                    autocomplete="username"
                                    required
                                    class="w-full rounded-2xl border border-white/10 bg-slate-950/70 px-4 py-3 text-sm text-white outline-none transition placeholder:text-slate-500 focus:border-cyan-400/60"
                                    placeholder="superadmin atau superadmin@local.test"
                                >
                            </div>

                            <div class="space-y-2">
                                <label for="password" class="text-sm font-medium text-slate-200">Password</label>
                                <div class="relative">
                                    <input
                                        id="password"
                                        name="password"
                                        type="password"
                                        autocomplete="current-password"
                                        required
                                        class="w-full rounded-2xl border border-white/10 bg-slate-950/70 px-4 py-3 pr-20 text-sm text-white outline-none transition placeholder:text-slate-500 focus:border-cyan-400/60"
                                        placeholder="Masukkan password"
                                    >
                                    <button
                                        type="button"
                                        data-password-toggle
                                        class="absolute inset-y-2 right-2 rounded-xl border border-white/10 bg-white/5 px-3 text-xs font-semibold uppercase tracking-[0.2em] text-slate-300 transition hover:bg-white/10"
                                    >
                                        Show
                                    </button>
                                </div>
                            </div>

                            <label class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-sm text-slate-300">
                                <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-white/20 bg-slate-950 text-cyan-400" @checked(old('remember'))>
                                <span>Keep this internal session signed in</span>
                            </label>

                            <div class="rounded-2xl border border-cyan-400/20 bg-cyan-400/10 px-4 py-3 text-sm leading-6 text-cyan-50">
                                This monitoring surface is intended for internal superuser access only. Failed login responses stay generic for security reasons.
                            </div>

                            <button
                                type="submit"
                                class="w-full rounded-2xl bg-cyan-400 px-4 py-3 text-sm font-semibold text-slate-950 transition hover:bg-cyan-300"
                            >
                                Continue to dashboard
                            </button>
                        </form>
                    </div>
                </section>
            </div>
        </div>

        <script>
            document.querySelector('[data-password-toggle]')?.addEventListener('click', function () {
                const input = document.getElementById('password');

                if (!input) {
                    return;
                }

                const showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                this.textContent = showing ? 'Show' : 'Hide';
            });
        </script>
    </body>
</html>
