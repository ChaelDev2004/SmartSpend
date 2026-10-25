<style>
    .sec-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .8rem; margin-bottom: 1rem; }
    .sec-stat, .sec-panel { background: #fff; border: 1px solid #d7e4df; border-radius: 16px; }
    .sec-stat { padding: .9rem 1rem; }
    .sec-stat span, .sec-label { display: block; color: #5d6f68; font-size: .78rem; font-weight: 800; letter-spacing: .03em; text-transform: uppercase; }
    .sec-stat strong { display: block; margin-top: .2rem; font-size: 1.45rem; }
    .sec-panel { padding: 1rem; margin-bottom: 1rem; }
    .sec-row { display: flex; flex-wrap: wrap; gap: .7rem; align-items: end; }
    .sec-row form, .sec-form { display: grid; gap: .7rem; }
    .sec-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .7rem; }
    .sec-field { display: grid; gap: .3rem; }
    .sec-field.is-wide { grid-column: 1 / -1; }
    label { font-size: .78rem; font-weight: 800; color: #5d6f68; }
    input, select, textarea {
        width: 100%; border: 1px solid #d7e4df; border-radius: 10px;
        padding: .6rem .7rem; font: inherit; background: #fff; color: #102018;
    }
    button, .sec-btn {
        border: 0; border-radius: 10px; padding: .65rem .9rem; font: inherit; font-weight: 800;
        background: #0e7c6b; color: #fff; text-decoration: none; display: inline-flex;
        align-items: center; gap: .4rem; cursor: pointer;
    }
    .sec-btn.secondary, button.secondary { background: #eef3f2; color: #102018; }
    .sec-table { width: 100%; border-collapse: collapse; }
    .sec-table th, .sec-table td { text-align: left; padding: .8rem .7rem; border-bottom: 1px solid #e6eeeb; vertical-align: top; }
    .sec-table th { font-size: .75rem; letter-spacing: .04em; text-transform: uppercase; color: #5d6f68; }
    .sec-badge { display: inline-flex; border-radius: 999px; padding: .15rem .55rem; font-size: .75rem; font-weight: 800; }
    .sec-badge.ok { background: #e5f6ef; color: #0b6b45; }
    .sec-badge.wait { background: #fff6e8; color: #8a5a00; }
    .sec-badge.off { background: #fde8e6; color: #9a3412; }
    .sec-alert { background: #e5f6ef; color: #0b6b45; border-radius: 12px; padding: .8rem 1rem; margin-bottom: 1rem; }
    .sec-error { color: #9a3412; font-size: .82rem; }
    .sec-muted { color: #5d6f68; }
    .sec-split { display: grid; grid-template-columns: .9fr 1.1fr; gap: 1rem; align-items: start; }
    a.sec-link { color: #0e7c6b; font-weight: 800; }
    @media (max-width: 900px) {
        .sec-stats, .sec-grid, .sec-split { grid-template-columns: 1fr; }
    }
    @media print {
        .sec-panel form, .sec-row, button, .sec-btn { display: none !important; }
    }
</style>
