@php($title = 'IAM Monitoring Dashboard')
@php($heading = 'Monitoring Dashboard')

@extends('iam.web.layouts.app')

@section('content')
    <section class="space-y-8">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <div class="rounded-3xl border border-rose-400/20 bg-rose-400/10 p-5">
                <p class="text-xs font-semibold uppercase tracking-[0.3em] text-rose-200">Environment</p>
                <p class="mt-3 text-2xl font-semibold text-white">{{ $dashboard['environment'] }}</p>
                <p class="mt-2 text-sm text-rose-100/80">
                    {{ $dashboard['is_production'] ? 'Production requires extra caution on every monitoring action.' : 'Non-production mode allows safer diagnostics and testing.' }}
                </p>
            </div>

            <div class="rounded-3xl border border-emerald-400/20 bg-emerald-400/10 p-5">
                <p class="text-xs font-semibold uppercase tracking-[0.3em] text-emerald-200">Queue Connection</p>
                <p class="mt-3 text-2xl font-semibold text-white">{{ $dashboard['queue_connection'] }}</p>
                <p class="mt-2 text-sm text-emerald-100/80">Read-only runtime summary for operations visibility.</p>
            </div>

            <div class="rounded-3xl border border-cyan-400/20 bg-cyan-400/10 p-5">
                <p class="text-xs font-semibold uppercase tracking-[0.3em] text-cyan-200">Cache Driver</p>
                <p class="mt-3 text-2xl font-semibold text-white">{{ $dashboard['cache_driver'] }}</p>
                <p class="mt-2 text-sm text-cyan-100/80">No cache debug or mutation controls are exposed here.</p>
            </div>
        </div>

        <div class="grid gap-5 xl:grid-cols-2">
            @foreach ($dashboard['cards'] as $card)
                <article class="rounded-3xl border border-white/10 bg-slate-900/75 p-6 shadow-xl shadow-slate-950/20">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-slate-400">{{ $card['label'] }}</p>
                            <h3 class="mt-3 text-2xl font-semibold text-white">
                                {{ $card['enabled'] ? 'Enabled' : 'Disabled' }}
                            </h3>
                        </div>

                        <span class="rounded-full px-3 py-1 text-xs font-semibold uppercase tracking-[0.2em] {{ $card['enabled'] ? 'bg-emerald-400/15 text-emerald-200' : 'bg-slate-400/15 text-slate-300' }}">
                            {{ $card['installed'] ? 'Installed' : 'Missing' }}
                        </span>
                    </div>

                    <p class="mt-4 text-sm leading-6 text-slate-300">{{ $card['summary'] }}</p>

                    <dl class="mt-5 space-y-2 text-sm text-slate-400">
                        <div class="flex items-center justify-between gap-4">
                            <dt>Path</dt>
                            <dd class="font-mono text-slate-200">{{ $card['path'] }}</dd>
                        </div>
                    </dl>

                    @if ($card['enabled'] && $card['url'])
                        <div class="mt-6">
                            <a
                                href="{{ $card['url'] }}"
                                class="inline-flex items-center rounded-2xl border border-cyan-400/30 bg-cyan-400/10 px-4 py-2 text-sm font-medium text-cyan-100 transition hover:bg-cyan-400/20"
                            >
                                Open {{ $card['label'] }}
                            </a>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    </section>
@endsection
