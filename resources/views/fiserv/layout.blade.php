<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Miami Life Cosmetic Center · @yield('title', 'Fiserv Commerce Hub Sandbox')</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Newsreader:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Manrope:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap">
    <style>
        :root {
            /* Ops console (default) — dark, denser, brand used only as an accent */
            --bg: #0B0D10;
            --surface: #14171C;
            --surface-raised: #1A1E24;
            --text: #E7E9EC;
            --text-muted: #8B93A0;
            --border: #262B33;
            --accent: #E08A5B;
            --accent-hover: #EFA277;
            --accent-dim: #3A2A20;
            --on-light: #0B0D10;
            --success-bg: #16241A;
            --success-text: #7FCB7A;
            --danger-bg: #2A1613;
            --danger-text: #E88A78;
            --warn-bg: #2A2013;
            --warn-text: #E0B36B;
            --font-display: 'Manrope', -apple-system, sans-serif;
            --radius-card: 12px;
            --shadow-card: none;
        }
        body.theme-customer {
            /* Customer checkout — elevated medspa: warm ivory + terracotta */
            --bg: #F7F3EE;
            --surface: #FFFFFF;
            --surface-raised: #FBF8F4;
            --text: #2A2420;
            --text-muted: #7A7069;
            --border: #E8E0D6;
            --accent: #B2603F;
            --accent-hover: #964F33;
            --accent-dim: #F1DED2;
            --on-light: #FFFFFF;
            --success-bg: #E7F0E4;
            --success-text: #3F6B37;
            --danger-bg: #F8E7E2;
            --danger-text: #9A3324;
            --warn-bg: #FBF0DE;
            --warn-text: #92650A;
            --font-display: 'Newsreader', Georgia, serif;
            --radius-card: 20px;
            --shadow-card: 0 12px 32px rgba(42, 36, 32, 0.08);
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Manrope', -apple-system, "Segoe UI", sans-serif;
            max-width: 780px;
            margin: 40px auto;
            padding: 0 20px;
            color: var(--text);
            background: var(--bg);
        }
        body.narrow { max-width: 480px; }
        body.wide { max-width: 960px; }
        body.theme-customer {
            max-width: none;
            margin: 0;
            padding: 56px 20px 40px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        h1 { font-family: var(--font-display); font-size: 20px; font-weight: 700; margin-bottom: 4px; color: var(--text); }
        body.theme-customer h1 { font-weight: 500; }
        .subtitle { color: var(--text-muted); font-size: 13px; margin-top: 0; margin-bottom: 20px; }
        h2 { font-size: 15px; margin: 0 0 12px; font-weight: 700; color: var(--text); }

        a { color: var(--accent); text-decoration: none; }
        a:hover { color: var(--accent-hover); }

        .invert-on-dark { filter: invert(1) brightness(1.4); }
        body.theme-customer .invert-on-dark { filter: none; }

        /* Top nav, shared across every ops page */
        nav.top-nav {
            display: flex; align-items: center; justify-content: space-between;
            gap: 12px; margin-bottom: 24px; padding-bottom: 12px; border-bottom: 1px solid var(--border);
            flex-wrap: wrap;
        }
        nav.top-nav .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; }
        nav.top-nav .brand img { height: 30px; width: auto; display: block; }
        nav.top-nav .brand-text { display: flex; flex-direction: column; line-height: 1.25; }
        nav.top-nav .brand-text .brand-name { font-weight: 700; font-size: 14px; color: var(--text); }
        nav.top-nav .brand-text .brand-subtitle { font-size: 11px; color: var(--text-muted); }
        nav.top-nav .links { display: flex; gap: 4px; flex-wrap: wrap; }
        nav.top-nav .links a {
            font-size: 13px; text-decoration: none; color: var(--text-muted); padding: 5px 10px; border-radius: 6px;
        }
        nav.top-nav .links a:hover { background: var(--surface-raised); color: var(--text); }
        nav.top-nav .links a.active { background: var(--accent-dim); color: var(--accent); font-weight: 600; }
        nav.top-nav .logout-btn {
            border: none; background: none; cursor: pointer; font-size: 13px; color: var(--text-muted);
            padding: 5px 10px; border-radius: 6px; font-family: inherit;
        }
        nav.top-nav .logout-btn:hover { background: var(--surface-raised); color: var(--text); }

        /* App footer (ops pages) */
        footer.app-footer {
            margin-top: 48px;
            padding-top: 20px;
            padding-bottom: 20px;
            border-top: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            font-size: 12px;
            color: var(--text-muted);
        }
        footer.app-footer .footer-brand { display: flex; align-items: center; gap: 8px; }
        footer.app-footer .footer-brand img { height: 22px; width: auto; }
        footer.app-footer .footer-brand .brand-title { font-weight: 600; color: var(--text); }
        footer.app-footer .env-badge {
            display: inline-flex; align-items: center; gap: 6px;
            background: var(--surface-raised); padding: 3px 10px; border-radius: 12px;
            font-size: 11px; font-weight: 500; color: var(--text-muted);
        }
        footer.app-footer .env-badge .dot { width: 6px; height: 6px; border-radius: 50%; background: var(--success-text); }

        /* Customer brand header / footer (pay pages) */
        .brand-header { display: flex; flex-direction: column; align-items: center; gap: 10px; margin-bottom: 32px; }
        .brand-header img { height: 32px; width: auto; display: block; }
        .brand-header .secure-line {
            display: flex; align-items: center; gap: 6px;
            font-size: 11px; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; color: var(--text-muted);
        }
        .page-footer { margin-top: 28px; display: flex; flex-direction: column; align-items: center; gap: 6px; text-align: center; }
        .page-footer .secured-line { display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: var(--text); }
        .page-footer .fine-print { font-size: 11px; color: var(--text-muted); }

        .status-banner { padding: 10px 14px; border-radius: 8px; font-size: 14px; margin-bottom: 20px; }
        .status-banner.ok { background: var(--success-bg); color: var(--success-text); }
        .status-banner.bad { background: var(--danger-bg); color: var(--danger-text); }
        .status-banner.warn { background: var(--warn-bg); color: var(--warn-text); }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius-card);
            padding: 18px 20px;
            margin-bottom: 16px;
            box-shadow: var(--shadow-card);
        }
        body.theme-customer .card { width: 100%; max-width: 440px; padding: 40px 36px; text-align: center; }

        label { display: block; font-size: 13px; font-weight: 500; margin: 10px 0 4px; color: var(--text); }
        input, select {
            width: 100%; padding: 8px 10px; border: 1px solid var(--border); border-radius: 6px;
            font-size: 14px; box-sizing: border-box; background: var(--surface-raised); color: var(--text);
        }
        input:focus, select:focus { outline: 2px solid var(--accent); outline-offset: 1px; border-color: var(--accent); }

        button[type="submit"] {
            margin-top: 14px; padding: 9px 18px; border: none; border-radius: 8px;
            background: var(--text); color: var(--on-light); cursor: pointer; font-size: 14px; font-weight: 600;
            font-family: inherit;
        }
        body.theme-customer button[type="submit"] { background: var(--accent); color: #fff; }
        button[type="submit"]:disabled { opacity: .6; cursor: wait; }
        button[type="submit"].secondary {
            background: none; color: var(--text); border: 1px solid var(--border);
            margin-left: 8px;
        }
        button[type="submit"].danger { background: var(--danger-text); color: #fff; }
        .hint { font-size: 12px; color: var(--text-muted); margin-top: 4px; }

        .preset-group { margin-bottom: 12px; }
        .preset-group-label { font-size: 11px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: .03em; margin-bottom: 6px; }
        .preset-btn {
            display: inline-block; margin: 0 6px 6px 0; padding: 5px 10px; border-radius: 999px;
            border: 1px solid var(--border); background: var(--surface-raised); color: var(--text); font-size: 12px;
            cursor: pointer; font-family: inherit;
        }
        .preset-btn:hover { border-color: var(--accent); color: var(--accent); }

        .row { display: flex; gap: 12px; }
        .row > div { flex: 1; }

        /* Dashboard stat strip */
        .stats-strip { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 20px; }
        .stat-tile {
            flex: 1; min-width: 108px; background: var(--surface); border: 1px solid var(--border); border-radius: 12px;
            padding: 12px 14px; text-decoration: none; color: inherit; transition: border-color .15s;
        }
        .stat-tile:hover { border-color: var(--accent); }
        .stat-tile .stat-value { font-family: ui-monospace, "JetBrains Mono", monospace; font-size: 20px; font-weight: 700; line-height: 1.2; color: var(--text); }
        .stat-tile .stat-label { font-size: 11px; color: var(--text-muted); text-transform: uppercase; letter-spacing: .03em; margin-top: 2px; }
        .stat-tile.tone-success .stat-value { color: var(--success-text); }
        .stat-tile.tone-danger .stat-value { color: var(--danger-text); }
        .stat-tile.tone-warning .stat-value { color: var(--warn-text); }

        /* Tabs */
        .tabs { display: flex; gap: 4px; margin-bottom: 16px; border-bottom: 1px solid var(--border); flex-wrap: wrap; }
        .tab-btn {
            padding: 9px 14px; border: none; background: none; cursor: pointer; font-size: 13px; font-weight: 600;
            color: var(--text-muted); border-bottom: 2px solid transparent; margin-bottom: -1px; font-family: inherit;
        }
        .tab-btn:hover { color: var(--text); }
        .tab-btn.active { color: var(--text); border-bottom-color: var(--accent); }
        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        /* Result summary card */
        .result-card { display: flex; align-items: flex-start; gap: 14px; flex-wrap: wrap; }

        /* Badge system: three semantic tones (success/danger/warning), plus
           domain-specific aliases so each page's existing status strings
           (approved/paid/processed, declined/failed, pending/invalid_signature)
           map onto the same three colors without rewriting page-level logic. */
        .badge {
            display: inline-block; padding: 3px 10px; border-radius: 999px;
            font-size: 12px; font-weight: 700; letter-spacing: .02em; text-transform: uppercase;
        }
        .badge.success, .badge.approved, .badge.paid, .badge.processed { background: var(--success-bg); color: var(--success-text); }
        .badge.danger, .badge.declined, .badge.failed { background: var(--danger-bg); color: var(--danger-text); }
        .badge.warning, .badge.pending, .badge.invalid_signature { background: var(--warn-bg); color: var(--warn-text); }

        .result-fields { display: grid; grid-template-columns: auto 1fr; gap: 4px 12px; font-size: 13px; margin-top: 10px; }
        .result-fields dt { color: var(--text-muted); }
        .result-fields dd { margin: 0; font-family: ui-monospace, "JetBrains Mono", monospace; color: var(--text); }

        .copy-btn {
            border: 1px solid var(--border); background: var(--surface-raised); border-radius: 5px; font-size: 11px;
            padding: 1px 7px; cursor: pointer; margin-left: 6px; color: var(--text-muted); font-family: inherit;
        }
        .copy-btn:active { background: var(--border); }

        details { margin-top: 14px; }
        summary { cursor: pointer; font-size: 13px; color: var(--text-muted); user-select: none; }
        pre {
            background: #050607; color: #AEB6C2; padding: 12px; border-radius: 8px; overflow-x: auto;
            font-size: 12px; margin-top: 8px; font-family: ui-monospace, "JetBrains Mono", monospace;
            border: 1px solid var(--border);
        }
        body.theme-customer pre { background: var(--surface-raised); color: var(--text-muted); }

        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid var(--border); color: var(--text); }
        th { color: var(--text-muted); font-weight: 600; font-size: 11px; text-transform: uppercase; letter-spacing: .03em; }
        code { font-size: 12px; font-family: ui-monospace, "JetBrains Mono", monospace; color: var(--text); }

        /* Toasts: immediate glanceable feedback for an action (approved/declined/
           pending/error) on page load, separate from the full "Last result" card —
           the toast is the "did it work?" answer, the card is the detail underneath. */
        .toast-container {
            position: fixed; top: 16px; right: 16px; z-index: 1000;
            display: flex; flex-direction: column; gap: 8px;
            width: 340px; max-width: calc(100vw - 32px);
        }
        .toast {
            display: flex; align-items: flex-start; gap: 10px;
            background: var(--surface); border: 1px solid var(--border); border-radius: 10px;
            padding: 12px 14px; box-shadow: 0 6px 20px rgba(0, 0, 0, .28);
            opacity: 0; transform: translateX(16px);
            transition: opacity .18s ease-out, transform .18s ease-out;
        }
        .toast.toast-visible { opacity: 1; transform: translateX(0); }
        .toast-icon {
            flex-shrink: 0; width: 22px; height: 22px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; font-weight: 700; margin-top: 1px;
        }
        .toast-success .toast-icon { background: var(--success-bg); color: var(--success-text); }
        .toast-declined .toast-icon { background: var(--danger-bg); color: var(--danger-text); }
        .toast-warning .toast-icon { background: var(--warn-bg); color: var(--warn-text); }
        .toast-body { flex: 1; min-width: 0; }
        .toast-title { font-size: 13px; font-weight: 600; color: var(--text); }
        .toast-message { font-size: 12px; color: var(--text-muted); margin-top: 2px; word-break: break-word; }
        .toast-close {
            flex-shrink: 0; border: none; background: none; cursor: pointer;
            font-size: 15px; line-height: 1; color: var(--text-muted); padding: 2px;
        }
        .toast-close:hover { color: var(--text); }

        /* Customer checkout components (pay / pay-result) */
        .eyebrow { font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--text-muted); margin: 0 0 8px; }
        .amount-display { font-family: var(--font-display); font-size: 48px; font-weight: 500; line-height: 1.1; margin: 14px 0 22px; color: var(--text); }
        .divider { border: none; border-top: 1px solid var(--border); margin: 0 0 24px; }
        .sandbox-note { display: flex; gap: 10px; text-align: left; background: var(--surface-raised); border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px; margin-bottom: 14px; }
        .sandbox-note svg { flex-shrink: 0; margin-top: 1px; color: var(--accent); }
        .sandbox-note p { margin: 0; font-size: 12.5px; line-height: 1.55; color: var(--text-muted); }
        .session-line { font-family: ui-monospace, "JetBrains Mono", monospace; font-size: 11.5px; color: var(--text-muted); margin: 0 0 22px; }
        .actions { display: flex; flex-direction: column; gap: 10px; }
        .btn {
            display: flex; align-items: center; justify-content: center; gap: 8px;
            border-radius: 10px; padding: 14px; font-size: 14px; font-weight: 600; cursor: pointer;
            border: 1px solid transparent; text-decoration: none; font-family: inherit; width: 100%;
        }
        .btn-primary { background: var(--accent); color: #fff; }
        .btn-primary:hover { background: var(--accent-hover); }
        .btn-outline-danger { background: var(--danger-bg); color: var(--danger-text); border-color: var(--danger-text); }
        .btn-outline { background: none; color: var(--text); border-color: var(--border); }
        .btn-text { background: none; color: var(--text-muted); font-weight: 500; padding: 8px; }
        .btn-text:hover { color: var(--text); background: none; }

        .status-icon { width: 64px; height: 64px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; }
        .status-icon.ok { background: var(--success-bg); }
        .status-icon.bad { background: var(--danger-bg); }
        .result-headline { font-family: var(--font-display); font-size: 24px; font-weight: 500; margin: 0 0 8px; color: var(--text); }
        .result-subcopy { font-size: 13.5px; color: var(--text-muted); margin: 0 0 24px; line-height: 1.5; }

        @stack('styles')
    </style>
</head>
@php $theme = trim($__env->yieldContent('theme', 'ops')); @endphp
<body class="theme-{{ $theme }} @yield('body_class')">
    <div id="toast-container" class="toast-container" aria-live="polite"></div>

    @hasSection('nav')
        @yield('nav')
    @elseif ($theme === 'customer')
        <div class="brand-header">
            <img src="{{ asset('images/miami-life-logo.png') }}" alt="Miami Life Cosmetic Center">
            <div class="secure-line">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="9" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>
                Secure payment
            </div>
        </div>
    @else
        <nav class="top-nav">
            <a class="brand" href="{{ route('fiserv.demo.index') }}">
                <img class="invert-on-dark" src="{{ asset('images/miami-life-icon.png') }}" alt="Miami Life Cosmetic Center">
                <span class="brand-text">
                    <span class="brand-name">Miami Life Cosmetic Center</span>
                    <span class="brand-subtitle">Fiserv Commerce Hub sandbox · Bank of America Merchant Services</span>
                </span>
            </a>
            <div class="links">
                <a href="{{ route('fiserv.demo.index') }}" class="{{ request()->routeIs('fiserv.demo.index') ? 'active' : '' }}">Charge / Capture / Void / Refund</a>
                <a href="{{ route('fiserv.demo.invoices') }}" class="{{ request()->routeIs('fiserv.demo.invoices*') ? 'active' : '' }}">Invoices / payment links</a>
                <a href="{{ route('fiserv.demo.transactions') }}" class="{{ request()->routeIs('fiserv.demo.transactions') ? 'active' : '' }}">Transaction history</a>
                <a href="{{ route('fiserv.demo.webhook-logs') }}" class="{{ request()->routeIs('fiserv.demo.webhook-logs') ? 'active' : '' }}">Webhook logs</a>
            </div>
            <form method="POST" action="{{ route('fiserv.demo.logout') }}" style="margin: 0;">
                @csrf
                <button type="submit" class="logout-btn">Log out</button>
            </form>
        </nav>
    @endif

    @yield('content')

    @if ($theme === 'customer')
        <div class="page-footer">
            <div class="secured-line">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="9" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path></svg>
                Secured by Fiserv Commerce Hub
            </div>
            <div class="fine-print">Bank of America Merchant Services · Sandbox environment</div>
        </div>
    @else
        <footer class="app-footer">
            <div class="footer-brand">
                <img class="invert-on-dark" src="{{ asset('images/miami-life-icon.png') }}" alt="Miami Life Cosmetic Center">
                <span class="brand-title">Miami Life Cosmetic Center</span>
                <span>·</span>
                <span>© {{ date('Y') }}</span>
            </div>
            <div class="env-badge">
                <span class="dot"></span> Fiserv Commerce Hub Sandbox · Bank of America Merchant Services
            </div>
        </footer>
    @endif

    <script>
        // Disable + relabel the submit button while a sandbox round-trip is in
        // flight, so a slow response doesn't invite a double-click/double-charge.
        document.querySelectorAll('form[data-loading-label]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                // event.submitter is the actual button that triggered this submit —
                // matters here because some forms (e.g. Charge vs. Pre-Auth) have more
                // than one submit button with different formaction targets.
                const button = event.submitter || form.querySelector('button[type="submit"]');
                if (!button) return;
                button.disabled = true;
                button.dataset.originalLabel = button.textContent;
                button.textContent = button.dataset.loadingLabel || form.dataset.loadingLabel;
            });
        });

        // Copy-to-clipboard buttons (transaction ids, links, etc.).
        document.querySelectorAll('.copy-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                navigator.clipboard.writeText(btn.dataset.copy).then(() => {
                    const original = btn.textContent;
                    btn.textContent = 'Copied!';
                    setTimeout(() => { btn.textContent = original; }, 1200);
                });
            });
        });

        // Toast notifications — call window.fiservToast(title, message, tone) from any
        // page's own script block (tone: 'success' | 'declined' | 'warning'). Used to
        // surface an immediate pass/fail signal for an action on page load, since these
        // are server-rendered redirects (not AJAX) — there's no in-flight request to
        // react to, just the result already baked into the page when it loads.
        window.fiservToast = function (title, message, tone) {
            const container = document.getElementById('toast-container');
            if (!container) return;

            const toast = document.createElement('div');
            toast.className = 'toast toast-' + tone;

            const icon = document.createElement('div');
            icon.className = 'toast-icon';
            icon.textContent = tone === 'success' ? '✓' : tone === 'warning' ? '…' : '✕';
            toast.appendChild(icon);

            const body = document.createElement('div');
            body.className = 'toast-body';

            const titleEl = document.createElement('div');
            titleEl.className = 'toast-title';
            titleEl.textContent = title;
            body.appendChild(titleEl);

            if (message) {
                const messageEl = document.createElement('div');
                messageEl.className = 'toast-message';
                messageEl.textContent = message;
                body.appendChild(messageEl);
            }

            toast.appendChild(body);

            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'toast-close';
            closeBtn.setAttribute('aria-label', 'Dismiss');
            closeBtn.textContent = '×';
            toast.appendChild(closeBtn);

            container.appendChild(toast);
            requestAnimationFrame(() => toast.classList.add('toast-visible'));

            const dismiss = () => {
                toast.classList.remove('toast-visible');
                setTimeout(() => toast.remove(), 200);
            };
            closeBtn.addEventListener('click', dismiss);
            setTimeout(dismiss, 6000);
        };
    </script>

    @stack('scripts')
</body>
</html>
