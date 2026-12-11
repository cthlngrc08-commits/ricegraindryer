<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
$username = htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8');
$displayName = htmlspecialchars($user['full_name'] ?: $user['username'], ENT_QUOTES, 'UTF-8');
$roleLabel = htmlspecialchars(str_replace('_', ' ', $user['role']), ENT_QUOTES, 'UTF-8');
$csrf = csrf_token();
$availableDevices = authorized_devices(db(), $user);
$selectedDeviceId = isset($_GET['device_id']) ? (int)$_GET['device_id'] : (int)($availableDevices[0]['device_id'] ?? 0);
$selectedIsValid = false;
foreach ($availableDevices as $d) { if ((int)$d['device_id'] === $selectedDeviceId) $selectedIsValid = true; }
if (!$selectedIsValid) $selectedDeviceId = (int)($availableDevices[0]['device_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solar Rice Dryer | Dashboard</title>

    <style>
        :root {
            --ink: #12261d;
            --ink-2: #1c3a2b;
            --ink-3: #2a4d3a;
            --paddy: #2f7d4f;
            --paddy-soft: #e3f1e8;
            --straw: #d9a521;
            --straw-soft: #fbf1d3;
            --bg: #eef2f1;
            --surface: #ffffff;
            --line: #dce4e0;
            --text: #1c2b23;
            --muted: #66756d;
            --danger: #c0392b;
            --danger-soft: #fbe7e4;
            --warn: #a8690f;
            --warn-soft: #fcefd6;
            --info: #1f6f9f;
            --info-soft: #e1f0f8;
            --sidebar-w: 252px;
            --font: "Segoe UI", system-ui, -apple-system, "Helvetica Neue", Arial, sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        html { scroll-behavior: smooth; scroll-padding-top: 84px; }

        body {
            font-family: var(--font);
            background: var(--bg);
            color: var(--text);
            font-size: 15px;
            line-height: 1.45;
            -webkit-font-smoothing: antialiased;
        }

        button, input { font-family: inherit; font-size: inherit; }

        :focus-visible { outline: 3px solid var(--straw); outline-offset: 2px; }

        svg.icon {
            width: 18px; height: 18px; flex: none;
            fill: none; stroke: currentColor; stroke-width: 2;
            stroke-linecap: round; stroke-linejoin: round;
        }

        /* SIDEBAR */
        .sidebar {
            position: fixed; inset: 0 auto 0 0;
            width: var(--sidebar-w);
            background: var(--ink); color: #e8f2ec;
            display: flex; flex-direction: column;
            padding: 22px 14px 18px;
            z-index: 1000;
            transition: transform .25s ease;
        }

        .brand {
            display: flex; align-items: center; gap: 12px;
            padding: 4px 8px 22px;
            border-bottom: 1px solid rgba(255,255,255,.09);
            margin-bottom: 18px;
        }

        .brand-mark {
            width: 42px; height: 42px; border-radius: 12px;
            background: var(--straw); color: var(--ink);
            display: grid; place-items: center; flex: none;
        }

        .brand-mark svg.icon { width: 24px; height: 24px; }
        .brand h2 { font-size: 17px; line-height: 1.2; }
        .brand p { font-size: 12px; color: #a9c4b6; margin-top: 2px; }

        .nav-links { list-style: none; display: grid; gap: 4px; }

        .nav-links a {
            display: flex; align-items: center; gap: 12px;
            padding: 11px 12px; border-radius: 8px;
            color: #cfe1d6; text-decoration: none; font-size: 14px;
            border-left: 3px solid transparent;
            transition: background .15s, color .15s;
        }

        .nav-links a:hover { background: var(--ink-2); color: #fff; }
        .nav-links a.active { background: var(--ink-2); color: #fff; border-left-color: var(--straw); }

        .sidebar-foot {
            margin-top: auto;
            border-top: 1px solid rgba(255,255,255,.09);
            padding-top: 16px;
            display: grid; gap: 12px;
        }

        .user-chip { display: flex; align-items: center; gap: 10px; padding: 0 6px; }

        .avatar {
            width: 34px; height: 34px; border-radius: 50%;
            background: var(--ink-3);
            display: grid; place-items: center;
            font-weight: 600; font-size: 14px; flex: none;
        }

        .user-chip small { display: block; font-size: 11.5px; color: #a9c4b6; }
        .user-chip strong { font-size: 14px; font-weight: 600; overflow-wrap: anywhere; }

        .logout-link {
            display: flex; align-items: center; justify-content: center; gap: 8px;
            padding: 10px; border-radius: 8px; text-decoration: none;
            color: #ffd9d4; border: 1px solid rgba(255,255,255,.16); font-size: 14px;
        }

        .logout-link:hover { background: var(--danger); color: #fff; border-color: var(--danger); }

        .scrim { display: none; position: fixed; inset: 0; background: rgba(10,22,16,.5); z-index: 900; }

        /* MAIN */
        .main-content { margin-left: var(--sidebar-w); padding: 0 28px 40px; }

        .topbar {
            position: sticky; top: 0; z-index: 800;
            display: flex; align-items: center; justify-content: space-between; gap: 14px;
            padding: 14px 0; margin-bottom: 8px;
            background: rgba(238,242,241,.92);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--line);
        }

        .topbar-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .topbar h1 { font-size: 22px; line-height: 1.2; }

        .menu-toggle {
            display: none; place-items: center;
            width: 40px; height: 40px; border-radius: 10px; cursor: pointer;
            background: var(--surface); border: 1px solid var(--line); color: var(--ink);
        }

        .topbar-right { display: flex; align-items: center; gap: 10px; }

        .link-pill {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 7px 12px; border-radius: 999px;
            background: var(--surface); border: 1px solid var(--line);
            font-size: 13px; color: var(--muted); max-width: 320px;
        }

        .link-pill span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        .dot { width: 9px; height: 9px; border-radius: 50%; flex: none; background: #9aa8a0; }

        [data-state="ok"] .dot, .dot[data-state="ok"] { background: #22a35a; box-shadow: 0 0 0 4px rgba(34,163,90,.18); }
        [data-state="bad"] .dot, .dot[data-state="bad"] { background: var(--danger); box-shadow: 0 0 0 4px rgba(192,57,43,.16); }
        [data-state="warn"] .dot, .dot[data-state="warn"] { background: var(--straw); box-shadow: 0 0 0 4px rgba(217,165,33,.2); }

        .bell {
            position: relative; display: grid; place-items: center;
            width: 40px; height: 40px; border-radius: 10px; cursor: pointer;
            background: var(--surface); border: 1px solid var(--line);
            color: var(--ink); text-decoration: none;
        }

        .bell b {
            position: absolute; top: -6px; right: -6px;
            min-width: 20px; height: 20px; padding: 0 5px; border-radius: 999px;
            background: var(--danger); color: #fff; font-size: 11px;
            display: none; place-items: center; font-weight: 600;
        }

        .bell.has-alerts b { display: grid; }

        .section-head { margin: 30px 0 14px; }
        .section-head h2 { font-size: 18px; }
        .section-head p { font-size: 13.5px; color: var(--muted); margin-top: 2px; }

        /* ALERTS */
        .alerts { display: grid; gap: 10px; margin-top: 14px; }

        .alert {
            display: flex; gap: 12px; align-items: flex-start;
            padding: 12px 16px; border-radius: 10px;
            border: 1px solid; border-left-width: 5px; font-size: 14px;
        }

        .alert strong { display: block; font-size: 14px; }
        .alert span { color: inherit; opacity: .9; }

        .alert-danger { background: var(--danger-soft); border-color: #efc2bb; color: #7d231a; }
        .alert-warn { background: var(--warn-soft); border-color: #efd7a6; color: #6b430a; }
        .alert-info { background: var(--info-soft); border-color: #b9d9ea; color: #124a6b; }
        .alert-ok { background: var(--paddy-soft); border-color: #c1dfcc; color: #1d5a37; align-items: center; }

        /* CARDS */
        .grid-overview {
            display: grid; gap: 16px;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            margin-top: 16px;
        }

        .card {
            background: var(--surface); border: 1px solid var(--line);
            border-radius: 14px; padding: 20px; min-width: 0;
        }

        .card-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; }
        .card-head h3 { font-size: 14px; font-weight: 600; color: var(--muted); }
        .card-head .icon { color: var(--paddy); }

        .value { font-size: 34px; font-weight: 700; line-height: 1.1; color: var(--ink); overflow-wrap: anywhere; }
        .value.text { font-size: 24px; }

        .card small { display: block; margin-top: 8px; font-size: 12.5px; color: var(--muted); }

        .card-drying { background: var(--ink); border-color: var(--ink); color: #e8f2ec; }
        .card-drying .card-head h3 { color: #a9c4b6; }
        .card-drying .card-head .icon { color: var(--straw); }
        .card-drying .value { color: #fff; font-size: 26px; }
        .card-drying small { color: #a9c4b6; }
        .card-drying[data-tone="done"] .value { color: #8ee0ae; }
        .card-drying[data-tone="active"] .value { color: var(--straw); }
        .card-drying[data-tone="idle"] .value { color: #cfe1d6; }

        .progress { height: 8px; border-radius: 999px; margin-top: 14px; background: rgba(255,255,255,.14); overflow: hidden; }

        .progress i {
            display: block; height: 100%; width: 0; border-radius: 999px;
            background: var(--straw); transition: width .6s ease;
        }

        .card-drying[data-tone="done"] .progress i { background: #8ee0ae; }

        /* CHARTS */
        .grid-charts { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); }

        .chart-meta { display: flex; gap: 18px; flex-wrap: wrap; font-size: 12.5px; color: var(--muted); margin-bottom: 10px; }
        .chart-meta b { color: var(--text); font-weight: 600; }

        .chart-wrap { position: relative; height: 240px; }
        .chart-wrap canvas { width: 100%; height: 100%; display: block; touch-action: pan-y; }

        .chart-tip {
            position: absolute; pointer-events: none; display: none;
            background: var(--ink); color: #fff; font-size: 12px;
            padding: 6px 9px; border-radius: 7px; white-space: nowrap;
            transform: translate(-50%, -110%); z-index: 3;
        }

        .grid-mini { display: grid; gap: 16px; margin-top: 16px; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); }

        /* DEVICES */
        .grid-devices { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(265px, 1fr)); }

        .status-row {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            padding: 9px 0; border-bottom: 1px solid var(--line); font-size: 14px;
        }

        .status-row:last-of-type { border-bottom: 0; }
        .status-row > span:first-child { color: var(--muted); }
        .status-row strong { font-weight: 600; }

        .badge {
            display: inline-block; padding: 3px 11px; border-radius: 999px;
            font-size: 13px; font-weight: 600; background: #e8edea; color: #4b5a52;
        }

        .badge[data-tone="on"] { background: var(--paddy-soft); color: #1d6b40; }
        .badge[data-tone="busy"] { background: var(--warn-soft); color: var(--warn); }
        .badge[data-tone="off"] { background: #e8edea; color: #4b5a52; }
        .badge[data-tone="auto"] { background: var(--info-soft); color: var(--info); }
        .badge[data-tone="manual"] { background: var(--straw-soft); color: #7a5a06; }
        .badge[data-tone="bad"] { background: var(--danger-soft); color: var(--danger); }

        .mode-switch {
            display: grid; grid-template-columns: 1fr 1fr; gap: 4px;
            padding: 4px; margin-top: 14px; border-radius: 10px; background: #e8edea;
        }

        .mode-switch button {
            border: 0; background: transparent; padding: 9px; border-radius: 7px;
            cursor: pointer; font-weight: 600; color: var(--muted);
        }

        .mode-switch button[aria-pressed="true"] {
            background: var(--surface); color: var(--ink); box-shadow: 0 1px 3px rgba(0,0,0,.14);
        }

        .manual-pad { display: none; margin-top: 12px; }
        .card[data-open="true"] .manual-pad, .manual-pad.always { display: block; }
        .manual-pad p { font-size: 12.5px; color: var(--muted); margin-bottom: 8px; }

        .control-buttons { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }

        .control-btn {
            border: 0; padding: 11px 12px; border-radius: 9px; cursor: pointer;
            font-weight: 600; color: #fff; min-height: 44px;
            transition: filter .15s, transform .05s;
        }

        .control-btn:hover { filter: brightness(1.08); }
        .control-btn:active { transform: translateY(1px); }
        .control-btn:disabled, .mode-switch button:disabled { opacity: .55; cursor: not-allowed; }

        .btn-green { background: #23874f; }
        .btn-red { background: var(--danger); }

        .note { font-size: 12.5px; color: var(--muted); margin-top: 12px; }

        /* DIALOG + TOASTS */
        dialog {
            border: 0; border-radius: 16px; padding: 24px;
            width: min(92vw, 400px); margin: auto;
            box-shadow: 0 20px 60px rgba(0,0,0,.3); color: var(--text);
        }

        dialog::backdrop { background: rgba(10,22,16,.55); }
        dialog h3 { font-size: 18px; margin-bottom: 8px; }
        dialog p { color: var(--muted); margin-bottom: 20px; }

        .dialog-actions { display: flex; gap: 10px; justify-content: flex-end; }

        .dialog-actions button {
            padding: 11px 18px; border-radius: 9px; border: 1px solid var(--line);
            background: var(--surface); cursor: pointer; font-weight: 600; min-height: 44px;
        }

        .dialog-actions button.primary { background: var(--paddy); border-color: var(--paddy); color: #fff; }

        .toasts { position: fixed; right: 20px; bottom: 20px; z-index: 2000; display: grid; gap: 10px; width: min(92vw, 360px); }

        .toast {
            background: var(--ink); color: #fff; padding: 12px 16px; border-radius: 10px;
            font-size: 14px; border-left: 5px solid var(--paddy); box-shadow: 0 8px 24px rgba(0,0,0,.25);
        }

        .toast.error { border-left-color: var(--danger); }
        .footer-note { margin-top: 28px; font-size: 12.5px; color: var(--muted); }

        /* RESPONSIVE */
        @media (max-width: 900px) {
            .sidebar { transform: translateX(-100%); box-shadow: 0 0 40px rgba(0,0,0,.35); }
            body.nav-open .sidebar { transform: translateX(0); }
            body.nav-open .scrim { display: block; }
            .main-content { margin-left: 0; padding: 0 14px 32px; }
            .menu-toggle { display: grid; }
            .topbar h1 { font-size: 19px; }
            .link-pill { max-width: 170px; padding: 7px 10px; }
            .grid-charts { grid-template-columns: 1fr; }
            .chart-wrap { height: 210px; }
            .value { font-size: 30px; }
        }

        @media (max-width: 420px) {
            .link-pill span { display: none; }
            .toasts { right: 10px; left: 10px; bottom: 10px; width: auto; }
        }

        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; scroll-behavior: auto !important; }
        }

        /* ===== DESIGN REFRESH + GUIDE (added) ===== */
/* Solar Rice Dryer: design refresh + guide dialog.
   Load AFTER the page's own <style> so these rules win. */

:root {
    --sidebar-w: 264px;
    --shadow-1: 0 1px 2px rgba(18,38,29,.06), 0 8px 20px -10px rgba(18,38,29,.18);
    --accent: var(--paddy);
}

body { font-size: 15.5px; }

/* ---------- Sidebar ---------- */
.brand-mark { border-radius: 50%; width: 46px; height: 46px; }
.brand h2 { font-size: 18px; letter-spacing: -.01em; }

.nav-links { gap: 6px; }
.nav-links a,
.nav-links button {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    padding: 12px 14px;
    border-radius: 10px;
    border: 0;
    border-left: 3px solid transparent;
    background: transparent;
    color: #cfe1d6;
    font-size: 14.5px;
    text-align: left;
    text-decoration: none;
    cursor: pointer;
    transition: background .15s, color .15s;
}
.nav-links button:hover { background: var(--ink-2); color: #fff; }
.nav-links a.active {
    background: rgba(217,165,33,.15);
    border-left-color: var(--straw);
}
.nav-links li.guide-item {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px solid rgba(255,255,255,.09);
}
.nav-links li.guide-item button { color: var(--straw); font-weight: 600; }

/* ---------- Top bar ---------- */
.topbar { padding: 16px 0; }
.topbar h1 { font-size: 24px; letter-spacing: -.015em; }

.help-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 40px;
    padding: 0 16px;
    border: 0;
    border-radius: 999px;
    background: var(--straw);
    color: var(--ink);
    font-weight: 700;
    cursor: pointer;
    transition: filter .15s;
}
.help-btn:hover { filter: brightness(1.06); }

/* ---------- Section headings ---------- */
.section-head { margin: 38px 0 16px; padding-left: 14px; border-left: 4px solid var(--straw); }
.section-head h2 { font-size: 21px; letter-spacing: -.01em; }

/* ---------- Cards ---------- */
.card {
    border-radius: 16px;
    border-color: transparent;
    box-shadow: var(--shadow-1);
    padding: 22px;
}
.card-head h3 { font-size: 14.5px; }
.value { font-size: 40px; letter-spacing: -.02em; }
.value.text { font-size: 26px; }

/* sensor cards carry a colour tied to what they measure */
.c-temp  { --accent: #d98a2b; }
.c-moist { --accent: #1f6f9f; }
.c-wx    { --accent: #2f7d4f; }
.c-light { --accent: #d9a521; }
.c-rain  { --accent: #3b7fa8; }
.c-temp, .c-moist, .c-wx, .c-light, .c-rain {
    box-shadow: inset 5px 0 0 var(--accent), var(--shadow-1);
    padding-left: 26px;
}

/* ---------- Hero: drying status ---------- */
.card-drying {
    grid-column: 1 / -1;
    border-radius: 22px;
    padding: 28px 30px;
    background-color: var(--ink);
    background-image: repeating-linear-gradient(
        0deg, rgba(255,255,255,.04) 0 2px, transparent 2px 16px);
}
.card-drying .card-head h3 { font-size: 15px; }
.card-drying .value { font-size: clamp(34px, 6vw, 56px); letter-spacing: -.025em; }
.card-drying small { font-size: 14.5px; margin-top: 10px; }

.progress-row { display: flex; align-items: center; gap: 16px; margin-top: 22px; }
.progress-row .progress { flex: 1; margin-top: 0; height: 12px; background: rgba(255,255,255,.16); }
.progress-row .pct { font-size: 20px; min-width: 3.4ch; text-align: right; color: #fff; }

/* ---------- Alerts ---------- */
.alert { padding: 14px 18px; border-radius: 14px; font-size: 14.5px; }
.alert strong { font-size: 15px; margin-bottom: 2px; }

/* ---------- Devices ---------- */
.grid-devices .card { padding: 24px; }
.badge { padding: 4px 12px; }

.mode-switch { border-radius: 12px; padding: 5px; }
.mode-switch button { padding: 11px; min-height: 44px; border-radius: 9px; }
.mode-switch button[aria-pressed="true"] {
    background: var(--ink);
    color: #fff;
    box-shadow: none;
}

.control-btn { min-height: 48px; border-radius: 12px; font-size: 15px; }

/* ---------- Settings ---------- */

/* ---------- Guide dialog ---------- */
dialog.guide {
    width: min(94vw, 760px);
    max-height: min(90vh, 840px);
    padding: 0;
    overflow: hidden;
}
dialog.guide[open] { display: flex; flex-direction: column; }

.guide-head {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    justify-content: space-between;
    gap: 14px;
    padding: 22px 24px 18px;
    background: var(--ink);
    color: #fff;
}
.guide-head h3 { margin: 0; font-size: 22px; color: #fff; letter-spacing: -.01em; }
.guide-head p { margin: 4px 0 0; color: #a9c4b6; font-size: 14px; }

.guide-tools { display: flex; gap: 8px; align-items: center; }
.lang-btn, .guide-x {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-height: 42px;
    padding: 0 14px;
    border-radius: 999px;
    font-weight: 700;
    cursor: pointer;
}
.lang-btn { border: 0; background: var(--straw); color: var(--ink); }
.guide-x { border: 1px solid rgba(255,255,255,.3); background: transparent; color: #fff; }
.guide-x:hover { background: rgba(255,255,255,.12); }

.guide-body { overflow-y: auto; padding: 4px 24px 8px; background: var(--bg); }
.guide-sec h4 { margin: 22px 0 10px; font-size: 17px; color: var(--ink); }

.guide-steps, .guide-list { list-style: none; display: grid; gap: 10px; }
.guide-steps { counter-reset: step; }

.guide-steps li, .guide-list li {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 13px 16px;
}
.guide-steps li {
    counter-increment: step;
    display: grid;
    grid-template-columns: 32px 1fr;
    gap: 14px;
    align-items: start;
}
.guide-steps li::before {
    content: counter(step);
    display: grid;
    place-items: center;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: var(--paddy);
    color: #fff;
    font-weight: 700;
}
.guide-list li { border-left: 5px solid var(--paddy); }
.guide-list li.warn { border-left-color: var(--straw); }
.guide-list li.danger { border-left-color: var(--danger); }

.guide-item-title { font-weight: 700; color: var(--ink); }
.guide-item-text { margin-top: 2px; color: var(--muted); font-size: 14.5px; }

.guide-foot {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 24px 18px;
    background: var(--surface);
    border-top: 1px solid var(--line);
}
.guide-note { font-size: 13px; color: var(--muted); max-width: 46ch; }
.guide-ok {
    min-height: 46px;
    padding: 0 22px;
    border: 0;
    border-radius: 12px;
    background: var(--paddy);
    color: #fff;
    font-weight: 700;
    cursor: pointer;
}

/* ---------- Responsive ---------- */
@media (max-width: 900px) {
    .card-drying { padding: 22px 20px; border-radius: 18px; }
    .value { font-size: 34px; }
    .topbar h1 { font-size: 21px; }
    .section-head { margin-top: 30px; }
}

@media (max-width: 560px) {
    .help-btn { width: 40px; padding: 0; justify-content: center; }
    .help-btn span { display: none; }
    .guide-head, .guide-body, .guide-foot { padding-left: 16px; padding-right: 16px; }
    .guide-tools { width: 100%; }
    .lang-btn { flex: 1; justify-content: center; }
    .guide-ok { width: 100%; }
}

/* ===== DESIGN UPGRADE 2: icons, meters, motion ===== */
@keyframes rise { from { opacity: 0; transform: translateY(12px); } }
@keyframes dspin { to { transform: rotate(360deg); } }

.card { animation: rise .5s ease both; transition: transform .2s, box-shadow .2s; }
.card:hover { transform: translateY(-3px); }
.grid-overview .card:nth-child(2), .grid-devices .card:nth-child(2) { animation-delay: .06s; }
.grid-overview .card:nth-child(3), .grid-devices .card:nth-child(3) { animation-delay: .12s; }
.grid-overview .card:nth-child(4), .grid-devices .card:nth-child(4) { animation-delay: .18s; }

/* icon chips in card headers */
.card-head { justify-content: flex-start; gap: 12px; }
.card-drying .card-head { justify-content: space-between; }
.chip {
    --chip: var(--paddy);
    width: 42px; height: 42px; border-radius: 13px; flex: none;
    display: grid; place-items: center;
    color: var(--chip);
    background: color-mix(in srgb, var(--chip) 14%, white);
}
.chip svg { width: 22px; height: 22px; }
.chip.run svg { animation: dspin 1s linear infinite; }
.chip.run.slow svg { animation-duration: 2.4s; }

/* meters under sensor values */
.meter { height: 7px; border-radius: 999px; margin-top: 14px; background: #e6ece8; overflow: hidden; }
.meter i { display: block; height: 100%; width: 0; border-radius: 999px; background: var(--chip, var(--paddy)); transition: width .6s ease, background .3s; }

/* hero */
.card-drying { position: relative; overflow: hidden; }
.card-drying > * { position: relative; z-index: 1; }
.card-drying::after {
    content: ""; position: absolute; right: -70px; top: -70px; width: 280px; height: 280px;
    opacity: .2; animation: dspin 90s linear infinite;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100' fill='none' stroke='%23d9a521' stroke-width='3' stroke-linecap='round'%3E%3Ccircle cx='50' cy='50' r='16'/%3E%3Cpath d='M50 12v10M50 78v10M12 50h10M78 50h10M23 23l7 7M70 70l7 7M23 77l7-7M70 30l7-7'/%3E%3C/svg%3E") center/contain no-repeat;
}
.hero-chips { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px; }
.hchip {
    display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px;
    border-radius: 999px; font-size: 13.5px; color: #a9c4b6;
    background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.12);
}
.hchip b { color: #fff; font-weight: 600; }
.hchip.on { background: rgba(142,224,174,.14); border-color: rgba(142,224,174,.35); }
.hchip.on svg { color: #8ee0ae; }
.hchip.run svg { animation: dspin 1s linear infinite; }

/* badges get a status dot */
.badge::before { content: ""; display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: currentColor; margin-right: 7px; vertical-align: 1px; }

/* alerts with icons */
.alert-ico { flex: none; width: 36px; height: 36px; border-radius: 10px; display: grid; place-items: center; background: rgba(255,255,255,.65); }
.alert-ico svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

/* greeting */
.greet-wrap { min-width: 0; }
.greet { font-size: 13.5px; color: var(--muted); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.greet b { color: var(--ink); }

/* sidebar health panel */
.side-health { margin-top: auto; padding: 14px; border-radius: 12px; background: var(--ink-2); display: grid; gap: 10px; font-size: 13px; }
.side-health div { display: flex; align-items: center; gap: 10px; color: #cfe1d6; }
.side-health b { margin-left: auto; font-weight: 600; color: #fff; }
.side-health .dot { background: #9aa8a0; }
.sidebar-foot { margin-top: 16px; }

.section-head h2 { display: flex; align-items: center; gap: 10px; }
.section-head h2 svg { color: var(--paddy); width: 22px; height: 22px; }
.footer-note { text-align: center; padding-top: 18px; border-top: 1px solid var(--line); }

@media (prefers-reduced-motion: reduce) {
    .card, .card-drying::after, .chip.run svg, .hchip.run svg { animation: none !important; }
}
@media (max-width: 560px) { .greet .when { display: none; } }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar" aria-label="Main navigation">

    <div class="brand">
        <div class="brand-mark" aria-hidden="true">
            <svg class="icon" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="4"/>
                <path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>
            </svg>
        </div>
        <div>
            <h2>Solar Rice Dryer</h2>
            <p>Monitoring and control</p>
        </div>
    </div>

    <ul class="nav-links">
        <li>
            <a href="#overview" class="active">
                <svg class="icon" viewBox="0 0 24 24">
                    <rect x="3" y="3" width="7" height="7" rx="1"/>
                    <rect x="14" y="3" width="7" height="7" rx="1"/>
                    <rect x="3" y="14" width="7" height="7" rx="1"/>
                    <rect x="14" y="14" width="7" height="7" rx="1"/>
                </svg>
                Overview
            </a>
        </li>
        <li>
            <a href="#sensors">
                <svg class="icon" viewBox="0 0 24 24">
                    <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                </svg>
                Sensors and charts
            </a>
        </li>
        <li>
            <a href="#devices">
                <svg class="icon" viewBox="0 0 24 24">
                    <rect x="4" y="4" width="16" height="16" rx="2"/>
                    <rect x="9" y="9" width="6" height="6"/>
                    <path d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/>
                </svg>
                Devices
            </a>
        </li>
    </ul>

    <div class="sidebar-foot">
        <div class="user-chip">
            <div class="avatar" aria-hidden="true">
                <?= strtoupper(substr($username, 0, 1)) ?>
            </div>
            <div>
                <small><?= $roleLabel ?></small>
                <strong><?= $displayName ?></strong>
            </div>
        </div>

        <?php if ($user['role'] === 'admin'): ?>
        <a class="logout-link" href="user-management.php">Manage users</a>
        <?php endif; ?>
        <?php if (in_array($user['role'], ['admin','cooperative_admin'], true)): ?>
        <a class="logout-link" href="manage-accounts.php">Manage accounts & dryers</a>
        <?php endif; ?>
        <form method="post" action="logout.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
            <button class="logout-link" type="submit" style="width:100%;background:transparent;cursor:pointer">Log out</button>
        </form>
    </div>

</aside>

<div class="scrim" id="scrim"></div>

<!-- MAIN CONTENT -->
<main class="main-content">

    <header class="topbar">
        <div class="topbar-left">
            <button class="menu-toggle" id="menuToggle" aria-label="Open menu" aria-expanded="false">
                <svg class="icon" viewBox="0 0 24 24">
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <line x1="3" y1="12" x2="21" y2="12"/>
                    <line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>
            <h1>Dashboard</h1>
        </div>

        <div class="topbar-right">
            <?php if (count($availableDevices) > 0): ?>
            <select id="deviceSelector" aria-label="Select rice dryer" style="max-width:240px;padding:9px;border:1px solid var(--line);border-radius:8px;background:#fff">
                <?php foreach ($availableDevices as $device): ?>
                <option value="<?= (int)$device['device_id'] ?>" <?= (int)$device['device_id'] === $selectedDeviceId ? 'selected' : '' ?>><?= htmlspecialchars($device['device_name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <div class="link-pill" id="linkPill" data-state="">
                <i class="dot"></i>
                <span id="connectionStatus">Connecting to server...</span>
            </div>

            <a class="bell" id="bell" href="#alertsBox" aria-label="Warnings">
                <svg class="icon" viewBox="0 0 24 24">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                </svg>
                <b id="alertCount">0</b>
            </a>
        </div>
    </header>

    <div class="alerts" id="alertsBox" aria-live="polite"></div>

    <!-- OVERVIEW -->
    <section id="overview">
        <div class="section-head">
            <h2>Overview</h2>
            <p>Latest readings from the dryer.</p>
        </div>

        <div class="grid-overview">
            <div class="card card-drying" id="dryingCard" data-tone="">
                <div class="card-head">
                    <h3>Rice drying status</h3>
                    <svg class="icon" viewBox="0 0 24 24">
                        <path d="M12 2.5s6 6.2 6 11a6 6 0 0 1-12 0c0-4.8 6-11 6-11z"/>
                    </svg>
                </div>
                <div class="value text" id="dryingStatus">--</div>
                <small id="dryingDetail">Waiting for data...</small>
                <div class="progress" aria-hidden="true"><i id="dryingBar"></i></div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Temperature</h3></div>
                <div class="value" id="temperature">-- °C</div>
                <small>DS18B20 sensor</small>
            </div>

            <div class="card">
                <div class="card-head"><h3>Rice moisture</h3></div>
                <div class="value" id="moisture">-- %</div>
                <small id="moistureTarget">Moisture sensor</small>
            </div>

            <div class="card">
                <div class="card-head"><h3>Weather condition</h3></div>
                <div class="value text" id="weatherStatus">--</div>
                <small>Automatic weather detection</small>
            </div>
        </div>
    </section>

    <!-- SENSORS AND CHARTS -->
    <section id="sensors">
        <div class="section-head">
            <h2>Sensors and charts</h2>
            <p>Charts add a point every few seconds while this page is open.</p>
        </div>

        <div class="grid-charts">
            <div class="card">
                <div class="card-head"><h3>Temperature (°C)</h3></div>
                <div class="chart-meta">
                    <span>Now <b id="tempNow">--</b></span>
                    <span>Low <b id="tempMin">--</b></span>
                    <span>High <b id="tempMax">--</b></span>
                </div>
                <div class="chart-wrap">
                    <canvas id="tempChart" role="img" aria-label="Live temperature chart"></canvas>
                    <div class="chart-tip" id="tempTip"></div>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h3>Rice moisture (%)</h3></div>
                <div class="chart-meta">
                    <span>Now <b id="moistNow">--</b></span>
                    <span>Low <b id="moistMin">--</b></span>
                    <span>High <b id="moistMax">--</b></span>
                </div>
                <div class="chart-wrap">
                    <canvas id="moistChart" role="img" aria-label="Live rice moisture chart"></canvas>
                    <div class="chart-tip" id="moistTip"></div>
                </div>
            </div>
        </div>

        <div class="grid-mini">
            <div class="card">
                <div class="card-head"><h3>Light level</h3></div>
                <div class="value" id="lightLevel">--</div>
                <small>LDR sensor</small>
            </div>

            <div class="card">
                <div class="card-head"><h3>Rain detection</h3></div>
                <div class="value text" id="rainStatus">--</div>
                <small>Rain sensor</small>
            </div>
        </div>
    </section>

    <!-- DEVICES -->
    <section id="devices">
        <div class="section-head">
            <h2>Devices</h2>
            <p>Check status and switch between automatic and manual control.</p>
        </div>

        <div class="grid-devices">

            <div class="card">
                <div class="card-head"><h3>Connection</h3></div>
                <div class="status-row">
                    <span>Web server</span>
                    <span class="badge" id="serverBadge" data-tone="off">Checking</span>
                </div>
                <div class="status-row">
                    <span>ESP32 controller</span>
                    <span class="badge" id="espStatus" data-tone="off">Checking</span>
                </div>
                <div class="status-row">
                    <span>Last data received</span>
                    <strong id="lastUpdated">Waiting for data...</strong>
                </div>
                <p class="note" id="espDetail"></p>
            </div>

            <div class="card" id="card-fan" data-open="false">
                <div class="card-head"><h3>Exhaust fans</h3></div>
                <div class="status-row">
                    <span>Status</span>
                    <span class="badge" id="fanStatus" data-tone="off">--</span>
                </div>
                <div class="status-row">
                    <span>Mode</span>
                    <span class="badge" id="fanMode" data-tone="off">--</span>
                </div>

                <div class="mode-switch" role="group" aria-label="Exhaust fan mode">
                    <button type="button" data-mode-auto="fan" aria-pressed="false"
                        onclick="sendCommand('fan', 'AUTO')">Auto</button>
                    <button type="button" data-mode-manual="fan" aria-pressed="false"
                        onclick="toggleManualPad('fan')">Manual</button>
                </div>

                <div class="manual-pad">
                    <p>Choosing On or Off takes manual control.</p>
                    <div class="control-buttons">
                        <button class="control-btn btn-green" onclick="sendCommand('fan', 'ON')">Turn on</button>
                        <button class="control-btn btn-red" onclick="sendCommand('fan', 'OFF')">Turn off</button>
                    </div>
                </div>
            </div>

            <div class="card" id="card-roof" data-open="false">
                <div class="card-head"><h3>Sliding roof</h3></div>
                <div class="status-row">
                    <span>Status</span>
                    <span class="badge" id="roofStatus" data-tone="off">--</span>
                </div>
                <div class="status-row">
                    <span>Mode</span>
                    <span class="badge" id="roofMode" data-tone="off">--</span>
                </div>

                <div class="mode-switch" role="group" aria-label="Sliding roof mode">
                    <button type="button" data-mode-auto="roof" aria-pressed="false"
                        onclick="sendCommand('roof', 'AUTO')">Auto</button>
                    <button type="button" data-mode-manual="roof" aria-pressed="false"
                        onclick="toggleManualPad('roof')">Manual</button>
                </div>

                <div class="manual-pad">
                    <p>Choosing Open or Close takes manual control.</p>
                    <div class="control-buttons">
                        <button class="control-btn btn-green" onclick="sendCommand('roof', 'OPEN')">Open roof</button>
                        <button class="control-btn btn-red" onclick="sendCommand('roof', 'CLOSED')">Close roof</button>
                    </div>
                </div>

                <p class="note">Rain protection and local ESP32 safety logic must remain active.</p>
            </div>

            <div class="card" id="card-mixer">
                <div class="card-head"><h3>Rice grain mixer</h3></div>
                <div class="status-row">
                    <span>Status</span>
                    <span class="badge" id="mixingStatus" data-tone="off">--</span>
                </div>

                <div class="manual-pad always">
                    <div class="control-buttons">
                        <button class="control-btn btn-green" onclick="sendCommand('mixer', 'START')">Start mixer</button>
                        <button class="control-btn btn-red" onclick="sendCommand('mixer', 'STOP')">Stop mixer</button>
                    </div>
                </div>

            </div>

        </div>
    </section>

</main>

<!-- CONFIRM DIALOG -->
<dialog id="confirmDialog" aria-labelledby="confirmTitle">
    <h3 id="confirmTitle">Confirm action</h3>
    <p id="confirmText"></p>
    <div class="dialog-actions">
        <button type="button" id="confirmCancel">Cancel</button>
        <button type="button" id="confirmOk" class="primary">Confirm</button>
    </div>
</dialog>

<div class="toasts" id="toasts" role="status" aria-live="polite"></div>

<script>

    const csrfToken = <?= json_encode($csrf) ?>;
    let selectedDeviceId = <?= (int)$selectedDeviceId ?>;

    const dashboardDataUrl = 'dashboard-data.php';
    const controlUrl = 'dashboard-control.php';

    /* THRESHOLDS */
    const TARGET_MOISTURE = 14;
    const TEMP_WARN_C = 55;
    const ESP_TIMEOUT_S = 30;
    const POLL_MS = 1000;
    const CHART_SAMPLE_MS = 5000;
    const CHART_MAX_POINTS = 180;

    const $ = (id) => document.getElementById(id);

    const deviceSelector = $('deviceSelector');
    if (deviceSelector) {
        deviceSelector.addEventListener('change', function () {
            selectedDeviceId = Number(this.value) || 0;
            window.location.href = 'dashboard.php?device_id=' + encodeURIComponent(selectedDeviceId);
        });
    }

    function setValue(id, value, suffix = '') {
        const element = document.getElementById(id);
        if (!element) return;
        if (value === null || value === undefined || value === '') {
            element.textContent = '--';
            return;
        }
        element.textContent = value + suffix;
    }

    function getField(object, names, fallback = null) {
        if (!object) return fallback;
        for (const name of names) {
            if (
                Object.prototype.hasOwnProperty.call(object, name) &&
                object[name] !== null &&
                object[name] !== undefined
            ) {
                return object[name];
            }
        }
        return fallback;
    }

    /* UI HELPERS */

    function setBadge(id, value, tone) {
        setValue(id, value);
        const el = $(id);
        if (el) {
            el.dataset.tone =
                (value === null || value === undefined || value === '') ? 'off' : tone;
        }
    }

    function statusTone(value) {
        const s = String(value ?? '').toUpperCase();
        if (/OPENING|CLOSING|STARTING|STOPPING|MOVING/.test(s)) return 'busy';
        if (/\b(OFF|CLOSED|STOP|STOPPED|IDLE|INACTIVE)\b/.test(s)) return 'off';
        if (/\b(ON|OPEN|OPENED|RUNNING|ACTIVE|START|STARTED|FORWARD|BACKWARD)\b/.test(s)) return 'on';
        return 'off';
    }

    function isAutoMode(value) {
        return String(value ?? '').toUpperCase().includes('AUTO');
    }

    function fmtNum(value, decimals = 1) {
        const n = Number(value);
        return Number.isFinite(n) ? n.toFixed(decimals) : String(value);
    }

    function isRaining(rain) {
        return (
            rain === 1 ||
            rain === true ||
            String(rain).toUpperCase() === 'RAINING' ||
            String(rain).toUpperCase() === 'YES'
        );
    }

    function showToast(message, isError = false) {
        const toast = document.createElement('div');
        toast.className = 'toast' + (isError ? ' error' : '');
        toast.textContent = message;
        $('toasts').appendChild(toast);
        setTimeout(() => toast.remove(), isError ? 6000 : 3500);
    }

    function askConfirm(title, message) {
        const dialog = $('confirmDialog');

        if (typeof dialog.showModal !== 'function') {
            return Promise.resolve(window.confirm(message));
        }

        $('confirmTitle').textContent = title;
        $('confirmText').textContent = message;
        dialog.returnValue = 'cancel';

        return new Promise((resolve) => {
            dialog.addEventListener('close', () => {
                resolve(dialog.returnValue === 'ok');
            }, { once: true });

            $('confirmOk').onclick = () => {
                dialog.returnValue = 'ok';
                dialog.close();
            };

            $('confirmCancel').onclick = () => {
                dialog.returnValue = 'cancel';
                dialog.close();
            };

            dialog.showModal();
        });
    }

    /* WARNINGS */

    const ALERT_ICONS = {
        danger: '<svg viewBox="0 0 24 24"><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></svg>',
        warn: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>',
        info: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>',
        ok: '<svg viewBox="0 0 24 24"><path d="M22 11v1a10 10 0 1 1-5.9-9.1"/><path d="M22 4L12 14l-3-3"/></svg>'
    };

    function renderAlerts(list) {
        const box = $('alertsBox');
        box.textContent = '';

        const real = list.filter((a) => a.level !== 'ok');

        const items = real.length
            ? real
            : [{ level: 'ok', title: 'All systems normal', text: 'No warnings right now.' }];

        items.forEach((a) => {
            const div = document.createElement('div');
            div.className = 'alert alert-' + a.level;
            div.setAttribute('role', a.level === 'danger' ? 'alert' : 'status');

            const ico = document.createElement('span');
            ico.className = 'alert-ico';
            ico.innerHTML = ALERT_ICONS[a.level] || ALERT_ICONS.info;
            div.appendChild(ico);

            const body = document.createElement('div');
            const title = document.createElement('strong');
            title.textContent = a.title;
            const text = document.createElement('span');
            text.textContent = a.text;

            body.appendChild(title);
            body.appendChild(text);
            div.appendChild(body);
            box.appendChild(div);
        });

        $('alertCount').textContent = real.length;
        $('bell').classList.toggle('has-alerts', real.length > 0);
    }

    /* CONNECTION + ESP32 */

    function setLink(ok, message) {
        $('linkPill').dataset.state = ok ? 'ok' : 'bad';
        $('connectionStatus').textContent = message;
        setBadge('serverBadge', ok ? 'Online' : 'Unreachable', ok ? 'on' : 'bad');
    }

    function parseTime(v) {
        if (typeof v === 'number' || /^\d+$/.test(String(v))) {
            const n = Number(v);
            return n > 1e12 ? n : n * 1000;
        }
        const t = Date.parse(String(v).replace(' ', 'T'));
        return Number.isNaN(t) ? null : t;
    }

    function readEspState(data, sensors, devices) {
        const sources = [devices, sensors, data];

        const flagNames = [
            'esp32_status', 'esp32_online', 'esp32_connected',
            'device_online', 'is_online', 'online'
        ];

        const timeNames = [
            'last_seen', 'last_seen_at', 'last_update', 'last_updated',
            'updated_at', 'recorded_at', 'created_at'
        ];

        for (const src of sources) {
            const flag = getField(src, flagNames);
            if (flag !== null) {
                const s = String(flag).toUpperCase();
                const online =
                    flag === true ||
                    flag === 1 ||
                    s === '1' ||
                    ['ONLINE', 'CONNECTED', 'TRUE', 'ACTIVE'].includes(s);

                return { known: true, online, detail: 'Reported by the controller.' };
            }
        }

        for (const src of sources) {
            const raw = getField(src, timeNames);
            if (raw !== null) {
                const t = parseTime(raw);
                if (t !== null) {
                    const age = Math.max(0, Math.round((Date.now() - t) / 1000));
                    return {
                        known: true,
                        online: age <= ESP_TIMEOUT_S,
                        detail: 'Last reading from the ESP32 was ' + age + ' s ago.'
                    };
                }
            }
        }

        return {
            known: false,
            online: null,
            detail: 'The server does not report ESP32 connection or a last-seen time yet.'
        };
    }

    /* DRYING STATUS */

    function computeDrying(moist, fanOn, roofOpen, mixerOn, raining) {
        if (moist === null) {
            return { text: 'Waiting for data', tone: '', detail: 'No moisture reading received yet.' };
        }

        if (moist <= TARGET_MOISTURE) {
            return {
                text: 'Drying complete',
                tone: 'done',
                detail: 'Moisture is at or below the ' + TARGET_MOISTURE + '% target.'
            };
        }

        const active = [];
        if (fanOn) active.push('fans');
        if (roofOpen) active.push('roof open');
        if (mixerOn) active.push('mixer');

        if (active.length) {
            return {
                text: 'Drying in progress',
                tone: 'active',
                detail: 'Running: ' + active.join(', ') + '.'
            };
        }

        return {
            text: raining ? 'Paused by rain' : 'Idle',
            tone: 'idle',
            detail: 'Moisture is above target and no drying equipment is running.'
        };
    }

    /* CHARTS */

    const charts = {};

    function makeChart(key, canvasId, tipId, opts) {
        const chart = {
            key, opts,
            canvas: $(canvasId),
            tip: $(tipId),
            data: [],
            hover: -1,
            geo: null
        };

        try {
            const saved = JSON.parse(sessionStorage.getItem('rgd_chart_' + key) || '[]');
            if (Array.isArray(saved)) {
                chart.data = saved
                    .filter((p) => p && Number.isFinite(p.t) && Number.isFinite(p.v))
                    .slice(-CHART_MAX_POINTS);
            }
        } catch (e) {}

        const move = (ev) => {
            if (!chart.geo || chart.data.length < 2) return;
            const rect = chart.canvas.getBoundingClientRect();
            const x = ev.clientX - rect.left;
            const g = chart.geo;
            let best = -1;
            let bestDist = Infinity;

            chart.data.forEach((p, i) => {
                const d = Math.abs(g.x(p.t) - x);
                if (d < bestDist) { bestDist = d; best = i; }
            });

            chart.hover = best;
            drawChart(chart);
        };

        const leave = () => {
            chart.hover = -1;
            chart.tip.style.display = 'none';
            drawChart(chart);
        };

        chart.canvas.addEventListener('pointermove', move);
        chart.canvas.addEventListener('pointerleave', leave);

        if (typeof ResizeObserver === 'function') {
            new ResizeObserver(() => drawChart(chart)).observe(chart.canvas);
        }

        charts[key] = chart;
        return chart;
    }

    function drawChart(c) {
        const cv = c.canvas;
        const ctx = cv.getContext('2d');
        const dpr = window.devicePixelRatio || 1;
        const w = cv.clientWidth;
        const h = cv.clientHeight;

        if (!w || !h) return;

        if (cv.width !== Math.round(w * dpr) || cv.height !== Math.round(h * dpr)) {
            cv.width = Math.round(w * dpr);
            cv.height = Math.round(h * dpr);
        }

        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.clearRect(0, 0, w, h);
        ctx.font = '12px ' + getComputedStyle(document.body).fontFamily;

        const pts = c.data;

        if (pts.length < 2) {
            ctx.fillStyle = '#66756d';
            ctx.textAlign = 'center';
            ctx.fillText('Collecting readings...', w / 2, h / 2);
            c.geo = null;
            return;
        }

        const pad = { l: 42, r: 14, t: 12, b: 26 };
        const vals = pts.map((p) => p.v);

        let min = Math.min(...vals);
        let max = Math.max(...vals);

        if (c.opts.threshold !== undefined) {
            min = Math.min(min, c.opts.threshold);
            max = Math.max(max, c.opts.threshold);
        }

        if (max - min < c.opts.minSpan) {
            const mid = (max + min) / 2;
            min = mid - c.opts.minSpan / 2;
            max = mid + c.opts.minSpan / 2;
        }

        const margin = (max - min) * 0.1;
        min -= margin;
        max += margin;

        const t0 = pts[0].t;
        const t1 = pts[pts.length - 1].t;
        const innerW = w - pad.l - pad.r;
        const innerH = h - pad.t - pad.b;

        const x = (t) => pad.l + ((t - t0) / Math.max(1, t1 - t0)) * innerW;
        const y = (v) => pad.t + (1 - (v - min) / (max - min)) * innerH;

        c.geo = { x, y };

        ctx.strokeStyle = '#e4ebe7';
        ctx.fillStyle = '#66756d';
        ctx.lineWidth = 1;
        ctx.textAlign = 'right';

        for (let i = 0; i <= 4; i++) {
            const v = min + ((max - min) * i) / 4;
            const yy = Math.round(y(v)) + 0.5;

            ctx.beginPath();
            ctx.moveTo(pad.l, yy);
            ctx.lineTo(w - pad.r, yy);
            ctx.stroke();

            ctx.fillText(v.toFixed(c.opts.decimals), pad.l - 7, yy + 4);
        }

        const fmtT = (t) => new Date(t).toLocaleTimeString([], {
            hour: '2-digit', minute: '2-digit', second: '2-digit'
        });

        ctx.textAlign = 'left';
        ctx.fillText(fmtT(t0), pad.l, h - 7);
        ctx.textAlign = 'right';
        ctx.fillText(fmtT(t1), w - pad.r, h - 7);

        if (c.opts.threshold !== undefined) {
            const ty = y(c.opts.threshold);

            ctx.save();
            ctx.setLineDash([6, 5]);
            ctx.strokeStyle = c.opts.thresholdColor;
            ctx.lineWidth = 1.5;
            ctx.beginPath();
            ctx.moveTo(pad.l, ty);
            ctx.lineTo(w - pad.r, ty);
            ctx.stroke();
            ctx.restore();

            ctx.fillStyle = c.opts.thresholdColor;
            ctx.textAlign = 'left';
            ctx.fillText(c.opts.thresholdLabel, pad.l + 6, ty - 6);
        }

        const grad = ctx.createLinearGradient(0, pad.t, 0, h - pad.b);
        grad.addColorStop(0, c.opts.color + '40');
        grad.addColorStop(1, c.opts.color + '00');

        ctx.beginPath();
        pts.forEach((p, i) => (i ? ctx.lineTo(x(p.t), y(p.v)) : ctx.moveTo(x(p.t), y(p.v))));
        ctx.lineTo(x(t1), h - pad.b);
        ctx.lineTo(x(t0), h - pad.b);
        ctx.closePath();
        ctx.fillStyle = grad;
        ctx.fill();

        ctx.beginPath();
        pts.forEach((p, i) => (i ? ctx.lineTo(x(p.t), y(p.v)) : ctx.moveTo(x(p.t), y(p.v))));
        ctx.strokeStyle = c.opts.color;
        ctx.lineWidth = 2.5;
        ctx.lineJoin = 'round';
        ctx.stroke();

        const last = pts[pts.length - 1];

        ctx.beginPath();
        ctx.arc(x(last.t), y(last.v), 4.5, 0, Math.PI * 2);
        ctx.fillStyle = c.opts.color;
        ctx.fill();
        ctx.strokeStyle = '#fff';
        ctx.lineWidth = 2;
        ctx.stroke();

        if (c.hover >= 0 && pts[c.hover]) {
            const p = pts[c.hover];

            ctx.beginPath();
            ctx.arc(x(p.t), y(p.v), 5.5, 0, Math.PI * 2);
            ctx.fillStyle = '#fff';
            ctx.fill();
            ctx.strokeStyle = c.opts.color;
            ctx.lineWidth = 2.5;
            ctx.stroke();

            c.tip.textContent = p.v.toFixed(c.opts.decimals) + ' ' + c.opts.unit + ' at ' + fmtT(p.t);
            c.tip.style.left = Math.min(Math.max(x(p.t), 70), w - 70) + 'px';
            c.tip.style.top = y(p.v) + 'px';
            c.tip.style.display = 'block';
        }
    }

    function pushChartPoint(key, value, ids) {
        const c = charts[key];
        const n = Number(value);

        if (!c || value === null || !Number.isFinite(n)) return;

        c.data.push({ t: Date.now(), v: n });

        if (c.data.length > CHART_MAX_POINTS) c.data.shift();

        try {
            sessionStorage.setItem('rgd_chart_' + key, JSON.stringify(c.data));
        } catch (e) {}

        const vals = c.data.map((p) => p.v);

        setValue(ids.min, Math.min(...vals).toFixed(c.opts.decimals));
        setValue(ids.max, Math.max(...vals).toFixed(c.opts.decimals));

        drawChart(c);
    }

    makeChart('temp', 'tempChart', 'tempTip', {
        unit: '°C', decimals: 1, color: '#c9731a', minSpan: 6,
        threshold: TEMP_WARN_C, thresholdColor: '#c0392b',
        thresholdLabel: 'Warning ' + TEMP_WARN_C + '°C'
    });

    makeChart('moist', 'moistChart', 'moistTip', {
        unit: '%', decimals: 1, color: '#1f6f9f', minSpan: 4,
        threshold: TARGET_MOISTURE, thresholdColor: '#2f7d4f',
        thresholdLabel: 'Target ' + TARGET_MOISTURE + '%'
    });

    Object.values(charts).forEach((c) => {
        drawChart(c);

        if (c.data.length) {
            const vals = c.data.map((p) => p.v);
            const ids = c.key === 'temp'
                ? { min: 'tempMin', max: 'tempMax' }
                : { min: 'moistMin', max: 'moistMax' };

            setValue(ids.min, Math.min(...vals).toFixed(c.opts.decimals));
            setValue(ids.max, Math.max(...vals).toFixed(c.opts.decimals));
        }
    });

    let lastSample = 0;

    /* MANUAL PAD + MODE SWITCH */

    function toggleManualPad(device) {
        const card = $('card-' + device);
        card.dataset.open = card.dataset.open === 'true' ? 'false' : 'true';
    }

    function updateMode(device, modeValue) {
        const auto = isAutoMode(modeValue);
        const known = modeValue !== null && modeValue !== undefined && modeValue !== '';
        const card = $('card-' + device);

        document.querySelector('[data-mode-auto="' + device + '"]')
            .setAttribute('aria-pressed', known && auto ? 'true' : 'false');

        document.querySelector('[data-mode-manual="' + device + '"]')
            .setAttribute('aria-pressed', known && !auto ? 'true' : 'false');

        if (known && !auto) {
            card.dataset.open = 'true';
        } else if (known && auto && card.dataset.autoSeen !== 'true') {
            card.dataset.open = 'false';
        }

        card.dataset.autoSeen = known && auto ? 'true' : 'false';
    }

    /* LOAD DASHBOARD DATA */

    let loading = false;

    async function loadDashboardData() {
        if (loading) return;
        loading = true;

        try {
            const response = await fetch(dashboardDataUrl + '?device_id=' + encodeURIComponent(selectedDeviceId), {
                method: 'GET',
                cache: 'no-store',
                headers: { 'Accept': 'application/json' }
            });

            let result;

            try {
                result = await response.json();
            } catch (parseError) {
                throw new Error('Unreadable server response. Your session may have expired.');
            }

            if (!response.ok || result.success !== true) {
                throw new Error(result.message || 'Unable to retrieve dashboard data.');
            }

            const data = result.data || {};
            if (!data.device) {
                setLink(true, 'No dryer registered');
                renderAlerts([{
                    level: 'info',
                    title: 'No rice dryer assigned to this account',
                    text: 'Ask the System Admin or Cooperative Admin to register a dryer for your organization.'
                }]);
                setValue('lastUpdated', new Date().toLocaleTimeString());
                return;
            }
            const sensors = data.sensors || {};
            const devices = data.device_status || {};

            /* SENSOR READINGS */

            const temperature = getField(sensors, ['temperature', 'temperature_value']);
            const moisture = getField(sensors, ['moisture', 'rice_moisture', 'moisture_level']);
            const light = getField(sensors, ['light_level', 'ldr_value', 'light_value']);
            const rain = getField(sensors, ['rain_detected', 'rain_status']);
            const weather = getField(sensors, ['weather_condition', 'weather_status', 'weather']);

            setValue(
                'temperature',
                temperature !== null ? fmtNum(temperature, 1) : null,
                temperature !== null ? ' °C' : ''
            );

            setValue(
                'moisture',
                moisture !== null ? fmtNum(moisture, 1) : null,
                moisture !== null ? ' %' : ''
            );

            setValue('tempNow', temperature !== null ? fmtNum(temperature, 1) + ' °C' : null);
            setValue('moistNow', moisture !== null ? fmtNum(moisture, 1) + ' %' : null);

            $('moistureTarget').textContent =
                'Moisture sensor. Target ' + TARGET_MOISTURE + '% or lower';

            setValue('lightLevel', light);

            const raining = rain !== null && isRaining(rain);

            if (rain !== null) {
                setValue('rainStatus', raining ? 'RAINING' : 'NO RAIN');
            } else {
                setValue('rainStatus', '--');
            }

            setValue('weatherStatus', weather);

            /* DEVICE STATUS */

            const fanStatus = getField(devices, ['fan_status']);
            const fanMode = getField(devices, ['fan_mode']);
            const roofStatus = getField(devices, ['roof_status']);
            const roofMode = getField(devices, ['roof_mode']);
            const mixingStatus = getField(devices, ['mixing_status']);

            setBadge('fanStatus', fanStatus, statusTone(fanStatus));
            setBadge('fanMode', fanMode, isAutoMode(fanMode) ? 'auto' : 'manual');
            setBadge('roofStatus', roofStatus, statusTone(roofStatus));
            setBadge('roofMode', roofMode, isAutoMode(roofMode) ? 'auto' : 'manual');
            setBadge('mixingStatus', mixingStatus, statusTone(mixingStatus));

            updateMode('fan', fanMode);
            updateMode('roof', roofMode);

            /* ESP32 CONNECTION */

            const esp = readEspState(data, sensors, devices);

            if (esp.known) {
                setBadge('espStatus', esp.online ? 'Online' : 'Offline', esp.online ? 'on' : 'bad');
            } else {
                setBadge('espStatus', 'Not reported', 'off');
            }

            $('espDetail').textContent = esp.detail;

            /* CHARTS */

            const now = Date.now();

            if (!lastSample || now - lastSample >= CHART_SAMPLE_MS) {
                lastSample = now;
                pushChartPoint('temp', temperature, { min: 'tempMin', max: 'tempMax' });
                pushChartPoint('moist', moisture, { min: 'moistMin', max: 'moistMax' });
            }

            /* DRYING STATUS */

            const moistNum =
                moisture !== null && Number.isFinite(Number(moisture))
                    ? Number(moisture)
                    : null;

            const roofUpper = String(roofStatus ?? '').toUpperCase();
            const roofOpen = roofUpper === 'OPEN' || roofUpper === 'OPENED';

            const drying = computeDrying(
                moistNum,
                statusTone(fanStatus) === 'on' && fanStatus !== null,
                roofOpen,
                statusTone(mixingStatus) === 'on' && mixingStatus !== null,
                raining
            );

            $('dryingCard').dataset.tone = drying.tone;

            setValue('dryingStatus', drying.text);
            setValue('dryingDetail', drying.detail);

            let progress = 0;

            if (moistNum !== null) {
                const seen = charts.moist.data.map((p) => p.v).concat(moistNum);
                const start = Math.max(...seen);

                progress = moistNum <= TARGET_MOISTURE
                    ? 100
                    : (
                        start > TARGET_MOISTURE
                            ? ((start - moistNum) / (start - TARGET_MOISTURE)) * 100
                            : 0
                    );
            }

            $('dryingBar').style.width = Math.max(0, Math.min(100, progress)) + '%';

            /* WARNINGS */

            const alerts = [];
            const tempNum = temperature !== null ? Number(temperature) : null;

            if (esp.known && !esp.online) {
                alerts.push({
                    level: 'danger',
                    title: 'ESP32 is not sending data',
                    text: 'Check power and Wi-Fi at the dryer. ' + esp.detail
                });
            }

            if (raining && roofOpen) {
                alerts.push({
                    level: 'danger',
                    title: 'Rain detected while the roof is open',
                    text: 'Close the roof to protect the rice.'
                });
            } else if (raining) {
                alerts.push({
                    level: 'info',
                    title: 'Rain detected',
                    text: 'The roof is not open. Drying is paused by weather.'
                });
            }

            if (tempNum !== null && Number.isFinite(tempNum) && tempNum > TEMP_WARN_C) {
                alerts.push({
                    level: 'warn',
                    title: 'High temperature',
                    text: 'Temperature is ' + tempNum.toFixed(1) + ' °C, above the ' +
                        TEMP_WARN_C + ' °C warning level.'
                });
            }

            if (moistNum !== null && moistNum <= TARGET_MOISTURE) {
                alerts.push({
                    level: 'info',
                    title: 'Rice has reached target moisture',
                    text: 'Moisture is ' + moistNum.toFixed(1) + '%. You can stop drying.'
                });
            }

            renderAlerts(alerts);

            setLink(true, 'Connected to server');
            setValue('lastUpdated', new Date().toLocaleTimeString());

        } catch (error) {
            setLink(false, 'Connection problem: ' + error.message);

            renderAlerts([{
                level: 'danger',
                title: 'Cannot reach the dashboard server',
                text: error.message + ' Values on screen may be out of date.'
            }]);

            console.error('Dashboard error:', error);

        } finally {
            loading = false;
        }
    }

    /* SEND DEVICE COMMAND */

    let commandBusy = false;

    const deviceLabels = { fan: 'exhaust fans', roof: 'sliding roof', mixer: 'mixer' };

    const actionLabels = {
        ON: 'turn on', OFF: 'turn off', AUTO: 'switch to automatic mode',
        OPEN: 'open', CLOSED: 'close', START: 'start', STOP: 'stop'
    };

    async function sendCommand(device, action) {
        if (commandBusy) return;

        const confirmed = await askConfirm(
            'Confirm action',
            'Are you sure you want to ' +
                (actionLabels[action] || action) +
                (action === 'AUTO' ? ' for the ' : ' the ') +
                (deviceLabels[device] || device) +
                '?'
        );

        if (!confirmed) return;

        commandBusy = true;

        const buttons = document.querySelectorAll('.control-btn, .mode-switch button');
        buttons.forEach((b) => { b.disabled = true; });

        try {
            const response = await fetch(controlUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({ device: device, action: action, device_id: selectedDeviceId })
            });

            const result = await response.json();

            if (!response.ok || result.success !== true) {
                throw new Error(result.message || 'Command failed.');
            }

            showToast(result.message || 'Command saved successfully.');
            loadDashboardData();

        } catch (error) {
            showToast('Error: ' + error.message, true);
            console.error('Control error:', error);

        } finally {
            commandBusy = false;
            buttons.forEach((b) => { b.disabled = false; });
        }
    }

    /* NAVIGATION */

    function setNav(open) {
        document.body.classList.toggle('nav-open', open);
        $('menuToggle').setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    $('menuToggle').addEventListener('click', () => {
        setNav(!document.body.classList.contains('nav-open'));
    });

    $('scrim').addEventListener('click', () => { setNav(false); });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') setNav(false);
    });

    const navLinks = document.querySelectorAll('.nav-links a');

    function activateNav(id) {
        navLinks.forEach((a) => {
            a.classList.toggle('active', a.getAttribute('href') === '#' + id);
        });
    }

    navLinks.forEach((link) => {
        link.addEventListener('click', function () {
            activateNav(this.getAttribute('href').slice(1));
            setNav(false);
        });
    });

    if (typeof IntersectionObserver === 'function') {
        const spy = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) activateNav(entry.target.id);
            });
        }, { rootMargin: '-25% 0px -65% 0px' });

        ['overview', 'sensors', 'devices'].forEach((id) => spy.observe($(id)));
    }

    /* INITIAL LOAD */

    loadDashboardData();
    setInterval(loadDashboardData, POLL_MS);

</script>

<!-- GUIDE (English / Filipino) + design hooks -->
<script>
/* Solar Rice Dryer: user guide with English / Filipino toggle.
   Add this file AFTER the dashboard's own <script>. It does not touch the
   dashboard's data, polling or control logic. */
(function () {
    'use strict';

    var KEY_LANG = 'srd_guide_lang';
    var KEY_SEEN = 'srd_guide_seen';
    var lang = 'en';

    try { if (localStorage.getItem(KEY_LANG) === 'fil') lang = 'fil'; } catch (e) {}

    var $ = function (id) { return document.getElementById(id); };
    var L = function () { return lang === 'fil' ? 1 : 0; };

    function el(tag, cls, text) {
        var e = document.createElement(tag);
        if (cls) e.className = cls;
        if (text !== undefined) e.textContent = text;
        return e;
    }

    /* ---------- Text: [English, Filipino] ---------- */

    var UI = {
        help:   ['How to use', 'Paano gamitin'],
        nav:    ['Guide', 'Gabay'],
        title:  ['How to use this dashboard', 'Paano gamitin ang dashboard na ito'],
        sub:    ['Short steps for daily use.', 'Maikling hakbang para sa araw-araw na paggamit.'],
        toFil:  ['Translate to Filipino', 'Show in English'],
        close:  ['Close', 'Isara'],
        ok:     ['Got it', 'Sige, nakuha ko'],
        note:   ['Button and label names match what you see on screen.',
                 'Nananatiling English ang mga pangalan ng button at label para tumugma sa screen.']
    };

    /* item = [title EN, title FIL, text EN, text FIL, optional tone] */
    var GUIDE = [
        {
            t: ['Quick start', 'Mabilis na gabay'], steps: true,
            items: [
                ['Check the connection', 'Suriin ang koneksyon',
                 'At the top right, the dot should be green and say Connected to server. Under Devices, the ESP32 controller should say Online.',
                 'Sa kanang itaas, dapat berde ang tuldok at nakasulat na Connected to server. Sa Devices, dapat Online ang ESP32 controller.'],
                ['Read the Overview', 'Basahin ang Overview',
                 'See the drying status, temperature, rice moisture and weather at a glance.',
                 'Makikita agad ang kalagayan ng pagpapatuyo, temperatura, halumigmig ng palay at lagay ng panahon.'],
                ['Watch the warnings', 'Bantayan ang mga babala',
                 'Red and yellow boxes appear under the top bar. The bell shows how many warnings are active. Tap it to jump to them.',
                 'Lumalabas ang pula at dilaw na kahon sa ilalim ng itaas na bar. Ipinapakita ng kampana kung ilan ang aktibong babala. Pindutin ito para pumunta roon.'],
                ['Keep devices on Auto', 'Iwanang Auto ang mga device',
                 'In Auto, the controller opens the roof, runs the fans and reacts to rain by itself.',
                 'Sa Auto, ang controller na ang magbubukas ng bubong, magpapaandar ng fan at tutugon sa ulan.'],
                ['Use Manual only when needed', 'Gamitin lang ang Manual kung kailangan',
                 'Press Manual, then choose Turn on, Turn off, Open roof or Close roof. Press Auto to give control back.',
                 'Pindutin ang Manual, saka piliin ang Turn on, Turn off, Open roof o Close roof. Pindutin ang Auto para ibalik ang kontrol.']
            ]
        },
        {
            t: ['Reading the dashboard', 'Pagbasa ng dashboard'],
            items: [
                ['Rice drying status', 'Kalagayan ng pagpapatuyo',
                 'Shows Idle, Drying in progress, Paused by rain or Drying complete. The bar fills as moisture falls toward the 14% target.',
                 'Ipinapakita kung Idle, Drying in progress, Paused by rain o Drying complete. Napupuno ang bar habang bumababa ang halumigmig papunta sa 14% na target.'],
                ['Temperature', 'Temperatura',
                 'A warning appears above 55 °C.',
                 'May babala kapag lumampas sa 55 °C.'],
                ['Rice moisture', 'Halumigmig ng palay',
                 'Drying is done at 14% or lower. The green dashed line on the chart marks the target.',
                 'Tapos na ang pagpapatuyo kapag 14% o mas mababa. Ang berdeng putol-putol na linya sa chart ang target.'],
                ['Rain and light', 'Ulan at liwanag',
                 'The rain sensor says RAINING or NO RAIN. The light level comes from the LDR sensor.',
                 'Sinasabi ng rain sensor kung RAINING o NO RAIN. Ang antas ng liwanag ay galing sa LDR sensor.'],
                ['Charts', 'Mga chart',
                 'A new point is added every 5 seconds while this page is open. Hover or touch the line to see the exact value and time.',
                 'May bagong punto kada 5 segundo habang bukas ang pahinang ito. Itapat o pindutin ang linya para makita ang eksaktong halaga at oras.']
            ]
        },
        {
            t: ['Controlling the devices', 'Pagkontrol sa mga device'],
            items: [
                ['Auto and Manual', 'Auto at Manual',
                 'Auto lets the controller decide from its sensors. Manual lets you decide.',
                 'Sa Auto, ang controller ang magpapasya base sa mga sensor. Sa Manual, ikaw ang magpapasya.'],
                ['Exhaust fans', 'Mga exhaust fan',
                 'Turn the fans on to move hot, humid air out of the dryer.',
                 'Buksan ang mga fan para mailabas ang mainit at mahalumigmig na hangin sa dryer.'],
                ['Sliding roof', 'Sliding roof (gumagalaw na bubong)',
                 'Open it for sun. Close it to protect the rice from rain. Rain protection on the controller stays active.',
                 'Buksan para sa sikat ng araw. Isara para protektahan ang palay sa ulan. Nananatiling aktibo ang proteksyon sa ulan ng controller.'],
                ['Rice grain mixer', 'Panghalo ng palay',
                 'Start or stop the mixer.',
                 'Simulan o ihinto ang panghalo.'],
                ['Confirm every command', 'Kumpirmahin ang bawat utos',
                 'A box asks you to confirm. After you confirm, wait for the message at the bottom of the screen.',
                 'May lalabas na kahon para kumpirmahin. Pagkatapos, hintayin ang mensahe sa ibaba ng screen.']
            ]
        },
        {
            t: ['Warnings and what to do', 'Mga babala at dapat gawin'],
            items: [
                ['ESP32 is not sending data', 'Walang ipinapadalang data ang ESP32',
                 'Check the power and Wi-Fi at the dryer.',
                 'Suriin ang kuryente at Wi-Fi sa dryer.', 'danger'],
                ['Rain while the roof is open', 'Umuulan habang bukas ang bubong',
                 'Close the roof right away.',
                 'Isara agad ang bubong.', 'danger'],
                ['High temperature', 'Mataas na temperatura',
                 'Above 55 °C. Check the exhaust fans and the roof, and look at the dryer.',
                 'Higit sa 55 °C. Suriin ang mga exhaust fan at bubong, at tingnan ang dryer.', 'warn'],
                ['Target moisture reached', 'Naabot na ang target na halumigmig',
                 'Moisture is 14% or lower. You can stop drying.',
                 '14% o mas mababa na ang halumigmig. Puwede nang itigil ang pagpapatuyo.'],
                ['Cannot reach the server', 'Hindi maabot ang server',
                 'Check your internet. The numbers on screen may be old.',
                 'Suriin ang internet. Maaaring luma na ang mga numero sa screen.', 'warn']
            ]
        },
        {
            t: ['Good to know', 'Magandang malaman'],
            items: [
                ['Phone menu', 'Menu sa phone',
                 'Tap the three-line button at the top left to open the menu.',
                 'Pindutin ang button na may tatlong guhit sa kaliwang itaas para buksan ang menu.'],
                ['Stay safe', 'Mag-ingat',
                 'Press Stop before anyone reaches into the mixer or the roof area.',
                 'Pindutin ang Stop bago may magpasok ng kamay sa panghalo o malapit sa bubong.', 'warn'],
                ['Log out', 'Mag-log out',
                 'Press Log out when you are done, especially on a shared device.',
                 'Pindutin ang Log out kapag tapos na, lalo na sa shared na device.']
            ]
        }
    ];

    /* ---------- Icons ---------- */

    function svg(paths) {
        var s = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        s.setAttribute('class', 'icon');
        s.setAttribute('viewBox', '0 0 24 24');
        s.setAttribute('aria-hidden', 'true');
        s.innerHTML = paths;
        return s;
    }
    var ICON_HELP = '<circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/>';
    var ICON_GLOBE = '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15 15 0 0 1 0 20a15 15 0 0 1 0-20z"/>';

    /* ---------- Build guide dialog ---------- */

    var dlg, helpSpan, navSpan, titleEl, subEl, langLabel, closeLabel, bodyEl, okBtn, noteEl;

    function buildDialog() {
        dlg = el('dialog', 'guide');
        dlg.id = 'guideDialog';
        dlg.setAttribute('aria-labelledby', 'guideTitle');

        var head = el('div', 'guide-head');
        var titles = el('div');
        titleEl = el('h3'); titleEl.id = 'guideTitle';
        subEl = el('p');
        titles.appendChild(titleEl); titles.appendChild(subEl);

        var tools = el('div', 'guide-tools');
        var langBtn = el('button', 'lang-btn');
        langBtn.type = 'button';
        langBtn.id = 'guideLang';
        langBtn.appendChild(svg(ICON_GLOBE));
        langLabel = el('span');
        langBtn.appendChild(langLabel);
        langBtn.addEventListener('click', function () {
            lang = lang === 'en' ? 'fil' : 'en';
            try { localStorage.setItem(KEY_LANG, lang); } catch (e) {}
            render();
            bodyEl.scrollTop = 0;
        });

        var x = el('button', 'guide-x');
        x.type = 'button';
        closeLabel = el('span');
        x.appendChild(closeLabel);
        x.addEventListener('click', function () { dlg.close(); });

        tools.appendChild(langBtn); tools.appendChild(x);
        head.appendChild(titles); head.appendChild(tools);

        bodyEl = el('div', 'guide-body');

        var foot = el('div', 'guide-foot');
        noteEl = el('div', 'guide-note');
        okBtn = el('button', 'guide-ok');
        okBtn.type = 'button';
        okBtn.addEventListener('click', function () { dlg.close(); });
        foot.appendChild(noteEl); foot.appendChild(okBtn);

        dlg.appendChild(head); dlg.appendChild(bodyEl); dlg.appendChild(foot);
        document.body.appendChild(dlg);

        dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
        dlg.addEventListener('close', function () {
            try { localStorage.setItem(KEY_SEEN, '1'); } catch (e) {}
        });
    }

    function render() {
        var i = L();
        dlg.lang = lang === 'fil' ? 'fil' : 'en';

        titleEl.textContent = UI.title[i];
        subEl.textContent = UI.sub[i];
        langLabel.textContent = UI.toFil[i];
        closeLabel.textContent = UI.close[i];
        okBtn.textContent = UI.ok[i];
        noteEl.textContent = UI.note[i];
        if (helpSpan) helpSpan.textContent = UI.help[i];
        if (navSpan) navSpan.textContent = UI.nav[i];

        bodyEl.textContent = '';

        GUIDE.forEach(function (sec) {
            var s = el('section', 'guide-sec');
            s.appendChild(el('h4', '', sec.t[i]));

            var list = el('ol', sec.steps ? 'guide-steps' : 'guide-list');
            sec.items.forEach(function (it) {
                var li = el('li', it[4] || '');
                var box = el('div');
                box.appendChild(el('div', 'guide-item-title', it[i]));
                box.appendChild(el('div', 'guide-item-text', it[i + 2]));
                li.appendChild(box);
                list.appendChild(li);
            });
            s.appendChild(list);
            bodyEl.appendChild(s);
        });
    }

    function openGuide() {
        render();
        if (typeof dlg.showModal === 'function') dlg.showModal();
        bodyEl.scrollTop = 0;
    }

    /* ---------- Entry points ---------- */

    function addEntryPoints() {
        var right = document.querySelector('.topbar-right');
        var bell = $('bell');
        if (right) {
            var btn = el('button', 'help-btn');
            btn.type = 'button';
            btn.id = 'helpBtn';
            btn.appendChild(svg(ICON_HELP));
            helpSpan = el('span');
            btn.appendChild(helpSpan);
            btn.addEventListener('click', openGuide);
            right.insertBefore(btn, bell || null);
        }

        var nav = document.querySelector('.nav-links');
        if (nav) {
            var li = el('li', 'guide-item');
            var b = el('button');
            b.type = 'button';
            b.appendChild(svg(ICON_HELP));
            navSpan = el('span');
            b.appendChild(navSpan);
            b.addEventListener('click', function () {
                document.body.classList.remove('nav-open');
                openGuide();
            });
            li.appendChild(b);
            nav.appendChild(li);
        }
    }

    /* ---------- Design hooks (classes + progress percent) ---------- */

    function tag(id, cls) {
        var n = $(id);
        var card = n && n.closest('.card');
        if (card) card.classList.add(cls);
    }

    function enhanceCards() {
        tag('temperature', 'c-temp');
        tag('moisture', 'c-moist');
        tag('weatherStatus', 'c-wx');
        tag('lightLevel', 'c-light');
        tag('rainStatus', 'c-rain');

        var bar = $('dryingBar');
        var prog = bar && bar.parentElement;
        if (!prog) return;

        var row = el('div', 'progress-row');
        prog.parentNode.insertBefore(row, prog);
        row.appendChild(prog);
        var pct = el('b', 'pct', '0%');
        pct.id = 'dryingPct';
        row.appendChild(pct);

        var sync = function () {
            var w = parseFloat(bar.style.width);
            pct.textContent = (Number.isFinite(w) ? Math.round(w) : 0) + '%';
        };
        new MutationObserver(sync).observe(bar, { attributes: true, attributeFilter: ['style'] });
        sync();
    }

    /* ---------- Start ---------- */

    function init() {
        buildDialog();
        addEntryPoints();
        enhanceCards();
        render();

        var seen = false;
        try { seen = localStorage.getItem(KEY_SEEN) === '1'; } catch (e) {}
        if (!seen) setTimeout(openGuide, 700);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

</script>


<!-- DESIGN UPGRADE 2 -->
<script>
(function () {
    'use strict';
    var $ = function (id) { return document.getElementById(id); };
    var svg = function (p) { return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">' + p + '</svg>'; };

    var P = {
        temp: '<path d="M14 14.76V3.5a2.5 2.5 0 0 0-5 0v11.26a4.5 4.5 0 1 0 5 0z"/>',
        drop: '<path d="M12 2.7s6 6.3 6 11a6 6 0 0 1-12 0c0-4.7 6-11 6-11z"/>',
        cloud: '<path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9z"/>',
        sun: '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        rain: '<path d="M4 14.9A7 7 0 1 1 15.7 8h1.8a4.5 4.5 0 0 1 2.5 8.2"/><path d="M16 14v6M8 14v6M12 16v6"/>',
        wifi: '<path d="M5 12.55a11 11 0 0 1 14 0M1.4 9a16 16 0 0 1 21.2 0M8.5 16.1a6 6 0 0 1 7 0"/><line x1="12" y1="20" x2="12.01" y2="20"/>',
        fan: '<circle cx="12" cy="12" r="1.6"/><ellipse cx="12" cy="6.4" rx="2.4" ry="3.8" transform="rotate(45 12 12)"/><ellipse cx="12" cy="6.4" rx="2.4" ry="3.8" transform="rotate(135 12 12)"/><ellipse cx="12" cy="6.4" rx="2.4" ry="3.8" transform="rotate(225 12 12)"/><ellipse cx="12" cy="6.4" rx="2.4" ry="3.8" transform="rotate(315 12 12)"/>',
        roof: '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M9 20v-6h6v6"/>',
        mix: '<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/>'
    };

    /* icon chips in card headers: [element id, icon, colour, status id that makes it spin, slow?] */
    [
        ['temperature', P.temp, '#d98a2b'], ['moisture', P.drop, '#1f6f9f'],
        ['weatherStatus', P.cloud, '#2f7d4f'], ['lightLevel', P.sun, '#d9a521'],
        ['rainStatus', P.rain, '#3b7fa8'], ['tempChart', P.temp, '#d98a2b'],
        ['moistChart', P.drop, '#1f6f9f'], ['serverBadge', P.wifi, '#2f7d4f'],
        ['card-fan', P.fan, '#1f6f9f', 'fanStatus'], ['card-roof', P.roof, '#b8860b'],
        ['card-mixer', P.mix, '#2f7d4f', 'mixingStatus', true]
    ].forEach(function (c) {
        var el = $(c[0]), card = el && el.closest('.card');
        var head = card && card.querySelector('.card-head');
        if (!head) return;
        var chip = document.createElement('span');
        chip.className = 'chip' + (c[4] ? ' slow' : '');
        chip.style.setProperty('--chip', c[2]);
        chip.innerHTML = svg(c[1]);
        head.insertBefore(chip, head.firstChild);
        card.style.setProperty('--chip', c[2]);
        if (c[3]) chip.dataset.spin = c[3];
    });

    /* meters under temperature, moisture and light */
    var meters = {};
    [['temperature', 70], ['moisture', 40], ['lightLevel', 0]].forEach(function (m) {
        var v = $(m[0]); if (!v) return;
        var bar = document.createElement('div');
        bar.className = 'meter'; bar.innerHTML = '<i></i>';
        v.insertAdjacentElement('afterend', bar);
        meters[m[0]] = { bar: bar.firstChild, max: m[1] };
    });

    /* hero: equipment chips */
    var hero = $('dryingDetail');
    if (hero) {
        var row = document.createElement('div');
        row.className = 'hero-chips';
        [['Fans', 'fanStatus', P.fan, true], ['Roof', 'roofStatus', P.roof], ['Mixer', 'mixingStatus', P.mix, true]].forEach(function (c) {
            var s = document.createElement('span');
            s.className = 'hchip'; s.dataset.src = c[1]; s.dataset.spin = c[3] ? '1' : '';
            s.innerHTML = svg(c[2]) + c[0] + ' <b>--</b>';
            row.appendChild(s);
        });
        hero.insertAdjacentElement('afterend', row);
    }

    /* greeting + date */
    var h1 = document.querySelector('.topbar h1');
    var greet = document.createElement('p');
    greet.className = 'greet';
    if (h1) {
        var wrap = document.createElement('div');
        wrap.className = 'greet-wrap';
        h1.parentNode.insertBefore(wrap, h1);
        wrap.appendChild(h1); wrap.appendChild(greet);
    }
    var nameEl = document.querySelector('.user-chip strong');
    function tickGreeting() {
        var d = new Date(), h = d.getHours();
        var g = h < 12 ? 'Good morning' : h < 18 ? 'Good afternoon' : 'Good evening';
        greet.innerHTML = g + ', <b></b><span class="when"> | ' +
            d.toLocaleDateString([], { weekday: 'long', day: 'numeric', month: 'long' }) + ', ' +
            d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) + '</span>';
        greet.querySelector('b').textContent = nameEl ? nameEl.textContent : '';
    }
    tickGreeting(); setInterval(tickGreeting, 15000);

    /* sidebar health panel */
    var foot = document.querySelector('.sidebar-foot');
    if (foot) {
        var hp = document.createElement('div');
        hp.className = 'side-health';
        hp.innerHTML = '<div><i class="dot" data-h="serverBadge"></i>Server<b></b></div>' +
                       '<div><i class="dot" data-h="espStatus"></i>ESP32<b></b></div>';
        foot.parentNode.insertBefore(hp, foot);
    }

    /* section heading icons reuse the sidebar icons */
    ['overview', 'sensors', 'devices'].forEach(function (id) {
        var ic = document.querySelector('.nav-links a[href="#' + id + '"] svg');
        var h2 = document.querySelector('#' + id + ' .section-head h2');
        if (ic && h2) h2.insertAdjacentHTML('afterbegin', '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">' + ic.innerHTML + '</svg>');
    });

    /* footer */
    var main = document.querySelector('.main-content');
    if (main) {
        var f = document.createElement('p');
        f.className = 'footer-note';
        f.textContent = 'Solar Rice Dryer monitoring and control. Readings refresh every second.';
        main.appendChild(f);
    }

    /* keep everything in sync with the live values */
    var num = function (id) { var e = $(id), m = e && e.textContent.match(/-?\d+(\.\d+)?/); return m ? +m[0] : null; };
    var on = function (id) { var e = $(id); return !!e && typeof statusTone === 'function' && statusTone(e.textContent) === 'on'; };

    function sync() {
        var t = num('temperature'), m = num('moisture'), l = num('lightLevel');
        if (meters.temperature) { meters.temperature.bar.style.width = (t === null ? 0 : Math.min(100, Math.max(0, t / 70 * 100))) + '%'; meters.temperature.bar.style.background = t > 55 ? '#c0392b' : ''; }
        if (meters.moisture) { meters.moisture.bar.style.width = (m === null ? 0 : Math.min(100, Math.max(0, m / 40 * 100))) + '%'; meters.moisture.bar.style.background = (m !== null && m <= 14) ? '#23874f' : ''; }
        if (meters.lightLevel) { var mx = l > 100 ? 4095 : 100; meters.lightLevel.bar.style.width = (l === null ? 0 : Math.min(100, Math.max(0, l / mx * 100))) + '%'; }

        document.querySelectorAll('.chip[data-spin]').forEach(function (c) { c.classList.toggle('run', on(c.dataset.spin)); });
        document.querySelectorAll('.hchip').forEach(function (c) {
            var src = $(c.dataset.src), isOn = on(c.dataset.src);
            c.querySelector('b').textContent = src ? src.textContent : '--';
            c.classList.toggle('on', isOn);
            c.classList.toggle('run', isOn && !!c.dataset.spin);
        });
        document.querySelectorAll('.side-health .dot').forEach(function (d) {
            var b = $(d.dataset.h), tone = b ? b.dataset.tone : '';
            d.dataset.state = tone === 'on' ? 'ok' : tone === 'bad' ? 'bad' : 'warn';
            d.nextSibling && 0;
            var label = d.parentNode.querySelector('b');
            if (label) label.textContent = b ? b.textContent : '--';
        });
    }
    sync(); setInterval(sync, 1000);
})();
</script>

</body>
</html>