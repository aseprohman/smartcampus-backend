@php($title = 'Uptime Kuma Status')
@php($heading = 'Uptime Kuma Status')

@extends('iam.web.layouts.app')

@section('content')
    <section class="space-y-6">
        <article class="rounded-3xl border border-white/10 bg-slate-900/75 p-6 shadow-xl shadow-slate-950/20">
            <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.3em] text-slate-400">Read-only Integration</p>
                    <h3 class="mt-3 text-3xl font-semibold text-white">{{ $status['enabled'] ? 'Configured' : 'Disabled' }}</h3>
                    <p class="mt-3 text-sm leading-7 text-slate-300">{{ $status['summary'] }}</p>
                </div>

                <span class="rounded-full px-3 py-1 text-xs font-semibold uppercase tracking-[0.2em] {{ $status['ok'] ? 'bg-emerald-400/15 text-emerald-200' : 'bg-slate-400/15 text-slate-300' }}">
                    {{ $status['ok'] ? 'Healthy' : 'Attention' }}
                </span>
            </div>

            <dl class="mt-6 grid gap-4 text-sm text-slate-300 md:grid-cols-3">
                <div class="rounded-2xl border border-white/10 bg-slate-950/60 p-4">
                    <dt class="text-slate-400">Source</dt>
                    <dd class="mt-2 font-medium text-white">{{ $status['source'] ?? 'n/a' }}</dd>
                </div>
                <div class="rounded-2xl border border-white/10 bg-slate-950/60 p-4">
                    <dt class="text-slate-400">Last Checked</dt>
                    <dd class="mt-2 font-medium text-white">{{ $status['last_checked_at'] ?? 'n/a' }}</dd>
                </div>
                <div class="rounded-2xl border border-white/10 bg-slate-950/60 p-4">
                    <dt class="text-slate-400">Error</dt>
                    <dd class="mt-2 font-medium text-white">{{ $status['error'] ?? 'None' }}</dd>
                </div>
            </dl>
        </article>

        @if (! empty($status['monitors']))
            <article class="rounded-3xl border border-white/10 bg-slate-900/75 p-6 shadow-xl shadow-slate-950/20">
                <h4 class="text-lg font-semibold text-white">Monitors</h4>
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full text-left text-sm text-slate-300">
                        <thead class="text-xs uppercase tracking-[0.2em] text-slate-400">
                            <tr>
                                <th class="pb-3 pr-4">Name</th>
                                <th class="pb-3 pr-4">Status</th>
                                <th class="pb-3 pr-4">Message</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($status['monitors'] as $monitor)
                                <tr class="border-t border-white/10">
                                    <td class="py-3 pr-4">{{ data_get($monitor, 'name', data_get($monitor, 'title', 'Monitor')) }}</td>
                                    <td class="py-3 pr-4">{{ data_get($monitor, 'status', data_get($monitor, 'active', 'n/a')) }}</td>
                                    <td class="py-3 pr-4">{{ data_get($monitor, 'message', data_get($monitor, 'description', '-')) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </article>
        @endif
    </section>
@endsection
