<style>
    .sec-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .8rem; margin-bottom: 1rem; }
    .sec-stat, .sec-panel {
        background: var(--sec-surface);
        border: 1px solid var(--sec-line);
        border-radius: 16px;
        color: var(--sec-ink);
        box-shadow: var(--sec-shadow-sm);
    }
    .sec-stat { padding: .9rem 1rem; }
    .sec-stat span, .sec-label {
        display: block;
        color: var(--sec-muted);
        font-size: .78rem;
        font-weight: 800;
        letter-spacing: .03em;
        text-transform: uppercase;
    }
    .sec-stat strong { display: block; margin-top: .2rem; font-size: 1.45rem; color: var(--sec-ink); }
    .sec-panel { padding: 1rem; margin-bottom: 1rem; }
    .sec-row { display: flex; flex-wrap: wrap; gap: .7rem; align-items: end; }
    .sec-row form, .sec-form { display: grid; gap: .7rem; }
    .sec-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .7rem; }
    .sec-field { display: grid; gap: .3rem; }
    .sec-field.is-wide { grid-column: 1 / -1; }
    label { font-size: .78rem; font-weight: 800; color: var(--sec-muted); }
    input, select, textarea {
        width: 100%;
        border: 1px solid var(--sec-line);
        border-radius: 10px;
        padding: .6rem .7rem;
        font: inherit;
        background: var(--sec-surface);
        color: var(--sec-ink);
    }
    button, .sec-btn {
        border: 0; border-radius: 10px; padding: .65rem .9rem; font: inherit; font-weight: 800;
        background: var(--sec-accent); color: var(--sec-on-accent); text-decoration: none; display: inline-flex;
        align-items: center; gap: .4rem; cursor: pointer;
    }
    .sec-btn.secondary, button.secondary {
        background: var(--sec-surface-2);
        color: var(--sec-ink);
        border: 1px solid var(--sec-line);
    }
    .sec-table { width: 100%; border-collapse: collapse; }
    .sec-table th, .sec-table td {
        text-align: left; padding: .8rem .7rem;
        border-bottom: 1px solid var(--sec-line);
        vertical-align: top;
        color: var(--sec-ink);
    }
    .sec-table th {
        font-size: .75rem; letter-spacing: .04em; text-transform: uppercase; color: var(--sec-muted);
    }
    .sec-badge { display: inline-flex; border-radius: 999px; padding: .15rem .55rem; font-size: .75rem; font-weight: 800; }
    .sec-badge.ok { background: var(--sec-ok-bg); color: var(--sec-ok-ink); }
    .sec-badge.wait { background: var(--sec-wait-bg); color: var(--sec-wait-ink); }
    .sec-badge.off { background: rgba(180, 35, 24, 0.14); color: var(--sec-danger); }
    .sec-alert { background: var(--sec-ok-bg); color: var(--sec-ok-ink); border-radius: 12px; padding: .8rem 1rem; margin-bottom: 1rem; }
    .sec-error { color: var(--sec-danger); font-size: .82rem; }
    .sec-muted { color: var(--sec-muted); }
    .sec-split { display: grid; grid-template-columns: .9fr 1.1fr; gap: 1rem; align-items: start; }
    a.sec-link { color: var(--sec-accent); font-weight: 800; }
    h2 { color: var(--sec-ink); }
    @media (max-width: 900px) {
        .sec-stats, .sec-grid, .sec-split { grid-template-columns: 1fr; }
    }
    @media print {
        .sec-panel form, .sec-row, button, .sec-btn { display: none !important; }
    }
</style>
