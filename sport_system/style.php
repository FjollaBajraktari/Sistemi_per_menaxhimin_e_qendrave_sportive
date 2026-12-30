<?php
// Kombinimi: Dark Green (#0a2216) + Lime Green (#84cc16) + White (#ffffff) + Light Green (#86efac)
?>
<style>
    :root {
        --bg-page: #0a2216;
        --bg-surface: #123524;
        --bg-muted: #1b4d34;
        --bg-soft-emerald: rgba(134, 239, 172, 0.16);
        --border-subtle: #235c40;
        --border-strong: #327d58;
        --border-emerald: #86efac;
        --text-main: #ffffff;
        --text-strong: #ffffff;
        --text-muted: #86efac;
        --accent-emerald: #84cc16;
        --accent-emerald-hover: #65a30d;
        --shadow-card: 0 6px 18px rgba(3, 12, 7, 0.48);
    }

    *, *::before, *::after {
        box-sizing: border-box;
    }

    html, body {
        margin: 0;
        padding: 0;
        min-height: 100vh;
        background-color: var(--bg-page) !important;
        color: var(--text-main) !important;
        font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        line-height: 1.5;
    }

    body {
        position: relative;
        isolation: isolate;
    }

    body::before {
        content: "";
        position: fixed;
        inset: 0;
        z-index: 0;
        pointer-events: none;
        background-image: url("/sport_system/sport_system/img/background.png");
        background-repeat: repeat;
        background-size: 480px 480px;
        opacity: 0.22;
        mix-blend-mode: screen;
    }

    body > * {
        position: relative;
        z-index: 1;
    }

    a {
        color: inherit;
        text-decoration: none;
    }

    .page-wrap {
        max-width: 1180px;
        margin: 28px auto 64px;
        padding: 0 18px;
    }

    .page-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        margin-bottom: 20px;
        padding-bottom: 14px;
        border-bottom: 1px solid var(--border-subtle);
    }

    .page-title {
        margin: 0;
        font-size: 1.55rem;
        font-weight: 800;
        color: var(--text-strong);
    }

    .page-subtitle {
        margin: 4px 0 0;
        color: var(--text-muted);
        font-size: 0.92rem;
    }

    .card-box {
        background-color: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 14px;
        padding: 20px;
        box-shadow: var(--shadow-card);
    }

    .btn-primary {
        display: inline-block;
        padding: 10px 16px;
        border-radius: 10px;
        border: 1px solid #a3e635;
        background-color: var(--accent-emerald);
        color: #07170e;
        font-weight: 800;
        font-size: 0.9rem;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .btn-primary:hover {
        background-color: var(--accent-emerald-hover);
        border-color: #bef264;
        color: #ffffff;
    }

    .btn-secondary {
        display: inline-block;
        padding: 9px 14px;
        border-radius: 10px;
        border: 1px solid var(--border-strong);
        background-color: var(--bg-surface);
        color: var(--text-strong);
        font-weight: 600;
        font-size: 0.88rem;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .btn-secondary:hover {
        background-color: var(--bg-muted);
    }

    input, select, textarea {
        font-family: inherit;
        color: var(--text-strong);
        background-color: #081b12;
        border: 1px solid var(--border-strong);
        border-radius: 10px;
        padding: 9px 12px;
    }

    input:focus, select:focus, textarea:focus {
        outline: 2px solid rgba(132, 204, 22, 0.35);
        border-color: var(--accent-emerald);
    }

    table {
        width: 100%;
        border-collapse: collapse;
        background-color: var(--bg-surface);
        border: 1px solid var(--border-subtle);
        border-radius: 12px;
        overflow: hidden;
    }

    th, td {
        padding: 11px 14px;
        text-align: left;
        border-bottom: 1px solid var(--border-subtle);
    }

    th {
        background-color: var(--bg-soft-emerald);
        color: #86efac;
        font-weight: 700;
        font-size: 0.86rem;
    }

    tr:last-child td {
        border-bottom: none;
    }

    @media (max-width: 600px) {
        body::before {
            background-size: 340px 340px;
        }
    }

    @media print {
        body::before {
            display: none;
        }
    }
</style>
