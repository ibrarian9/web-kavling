<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('code') — @yield('title') | PT. Atlantik Perkasa Abadi</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        .err-shell {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }
        .err-card {
            width: 100%;
            max-width: 520px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 8px 24px -12px rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }
        .err-header {
            padding: 20px 28px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .err-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }
        .err-brand-mark {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: #0f172a;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .err-brand-text {
            min-width: 0;
        }
        .err-brand-name {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.01em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .err-brand-sub {
            font-size: 11px;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .err-code {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 14px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            padding: 4px 10px;
            border-radius: 8px;
            flex-shrink: 0;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #334155;
        }
        .err-code--danger {
            background: #fff1f2;
            border-color: #fecdd3;
            color: #be123c;
        }
        .err-code--warning {
            background: #fffbeb;
            border-color: #fde68a;
            color: #b45309;
        }
        .err-body {
            padding: 28px;
        }
        .err-title {
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #0f172a;
            line-height: 1.25;
            margin-bottom: 10px;
        }
        .err-message {
            font-size: 14px;
            color: #475569;
            margin-bottom: 16px;
        }
        .err-detail {
            font-size: 13px;
            color: #334155;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 20px;
            word-break: break-word;
        }
        .err-detail strong {
            color: #0f172a;
            font-weight: 600;
        }
        .err-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            padding-top: 4px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 44px;
            padding: 10px 18px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
        }
        .btn:focus-visible {
            outline: 2px solid #059669;
            outline-offset: 2px;
        }
        .btn-primary {
            background: #059669;
            color: #ffffff;
        }
        .btn-primary:hover {
            background: #047857;
        }
        .btn-secondary {
            background: #ffffff;
            color: #334155;
            border-color: #cbd5e1;
        }
        .btn-secondary:hover {
            background: #f8fafc;
            border-color: #94a3b8;
            color: #0f172a;
        }
        .err-footer {
            padding: 14px 28px;
            background: #f8fafc;
            border-top: 1px solid #f1f5f9;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 11px;
            color: #64748b;
        }
        .err-meta {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
            font-variant-numeric: tabular-nums;
        }
        @media (max-width: 480px) {
            .err-header, .err-body, .err-footer { padding-left: 20px; padding-right: 20px; }
            .err-title { font-size: 19px; }
            .err-actions { flex-direction: column; }
            .btn { width: 100%; }
        }
    </style>
</head>
<body>
@php
    $isAuthenticated = false;
    try {
        $isAuthenticated = auth()->check();
    } catch (\Throwable $e) {
        $isAuthenticated = false;
    }
    $homeUrl = $isAuthenticated ? url('/dashboard') : url('/login');
    $homeLabel = $isAuthenticated ? 'Kembali ke Dashboard' : 'Ke Halaman Login';
    $tone = trim($__env->yieldContent('tone', 'neutral'));
    $codeClass = match ($tone) {
        'danger' => 'err-code err-code--danger',
        'warning' => 'err-code err-code--warning',
        default => 'err-code',
    };
@endphp
    <main class="err-shell" role="main">
        <section class="err-card" aria-labelledby="err-heading">
            <header class="err-header">
                <div class="err-brand">
                    <div class="err-brand-mark" aria-hidden="true">
                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5m0 0h5m-5 0v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                    <div class="err-brand-text">
                        <div class="err-brand-name">PT. Atlantik Perkasa Abadi</div>
                        <div class="err-brand-sub">SIM Proyek Properti &amp; Keuangan</div>
                    </div>
                </div>
                <span class="{{ $codeClass }}">HTTP @yield('code')</span>
            </header>

            <div class="err-body">
                <h1 id="err-heading" class="err-title">@yield('title')</h1>
                <p class="err-message">@yield('message')</p>

                @hasSection('detail')
                    <div class="err-detail">@yield('detail')</div>
                @endif

                <div class="err-actions">
                    @hasSection('actions')
                        @yield('actions')
                    @else
                        <a href="{{ $homeUrl }}" class="btn btn-primary">{{ $homeLabel }}</a>
                        <button type="button" onclick="window.history.length > 1 ? window.history.back() : (window.location.href = '{{ $homeUrl }}')" class="btn btn-secondary">
                            Halaman Sebelumnya
                        </button>
                    @endif
                </div>
            </div>

            <footer class="err-footer">
                <span>&copy; {{ date('Y') }} PT. Atlantik Perkasa Abadi</span>
                <span class="err-meta">{{ now()->format('d/m/Y H:i') }} WIB</span>
            </footer>
        </section>
    </main>
</body>
</html>

