<?php
// Kombinimi #4: Krem/Fildish i ngrohtë (#f6f3ec) + E gjelbër smeraldi (#1f6f54) + Gri e ngrohtë (#292524)
?>
<style>
    :root {
        --bg-page: #f6f3ec;
        --bg-surface: #ffffff;
        --bg-muted: #ebe5d8;
        --bg-soft-emerald: #e6f2ed;
        --border-subtle: #e5dfd3;
        --border-strong: #d5cec0;
        --border-emerald: #bfe0d3;
        --text-main: #292524;
        --text-strong: #1c1917;
        --text-muted: #686058;
        --accent-emerald: #1f6f54;
        --accent-emerald-hover: #175641;
        --shadow-card: 0 4px 14px rgba(41, 37, 36, 0.05);
    }

    *, *::before, *::after {
        box-sizing: border-box;
    }

    html, body {
        margin: 0;
        padding: 0;
        background-color: var(--bg-page);
        color: var(--text-main);
        font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        line-height: 1.5;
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
        border: 1px solid var(--accent-emerald);
        background-color: var(--accent-emerald);
        color: #ffffff;
        font-weight: 700;
        font-size: 0.9rem;
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .btn-primary:hover {
        background-color: var(--accent-emerald-hover);
        border-color: var(--accent-emerald-hover);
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
        background-color: var(--bg-surface);
        border: 1px solid var(--border-strong);
        border-radius: 10px;
        padding: 9px 12px;
    }

    input:focus, select:focus, textarea:focus {
        outline: 2px solid rgba(31, 111, 84, 0.25);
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
        color: var(--accent-emerald);
        font-weight: 700;
        font-size: 0.86rem;
    }

    tr:last-child td {
        border-bottom: none;
    }
</style>