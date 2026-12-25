@php($title = 'Sentry Status')
@php($heading = 'Sentry Status')

@extends('iam.web.layouts.app')

@section('content')
    <section class="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
        <article class="rounded-3xl border border-white/10 bg-slate-900/75 p-6 shadow-xl shadow-slate-950/20">
            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-slate-400">Integration Summary</p>
            <h3 class="mt-3 text-3xl font-semibold text-white">{{ $status['enabled'] ? 'Enabled' : 'Disabled' }}</h3>

            <dl class="mt-6 space-y-4 text-sm text-slate-300">
                <div class="flex items-center justify-between gap-4">
                    <dt>Installed</dt>
                    <dd>{{ $status['installed'] ? 'Yes' : 'No' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt>Environment</dt>
                    <dd>{{ $status['environment'] }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt>Traces Sample Rate</dt>
                    <dd>{{ $status['traces_sample_rate'] }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt>Profiles Sample Rate</dt>
                    <dd>{{ $status['profiles_sample_rate'] }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt>Test Event Allowed</dt>
                    <dd>{{ $status['test_event_enabled'] ? 'Yes' : 'No' }}</dd>
                </div>
            </dl>
        </article>

        <article class="rounded-3xl border border-white/10 bg-slate-900/75 p-6 shadow-xl shadow-slate-950/20">
            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-slate-400">Safety</p>
            <p class="mt-3 text-sm leading-7 text-slate-300">
                The DSN value is intentionally hidden. This page only shows boolean/config summary and the last local log summary if it is already available on disk.
            </p>

            <div class="mt-6 rounded-2xl border border-white/10 bg-slate-950/60 p-4 text-sm text-slate-300">
                <p class="font-medium text-white">Last local error summary</p>
                <p class="mt-2 break-words text-slate-400">{{ $status['last_local_error_summary'] ?? 'No readable local log summary found.' }}</p>
            </div>

            @if ($status['test_event_enabled'] && ! app()->isProduction())
                <form method="POST" action="{{ route('iam.web.admin.sentry.test-event') }}" class="mt-6">
                    @csrf
                    <button
                        type="submit"
                        class="rounded-2xl border border-amber-400/30 bg-amber-400/10 px-4 py-2 text-sm font-medium text-amber-100 transition hover:bg-amber-400/20"
                    >
                        Send test event
                    </button>
                </form>
            @endif
        </article>
    </section>
@endsection
