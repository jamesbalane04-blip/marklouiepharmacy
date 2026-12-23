<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#145aa8">
    <title>Sales Management | Mark Louie Pharmacy</title>
    <style>
        :root { color-scheme:light; --navy:#123f76; --blue:#145aa8; --ink:#182433; --muted:#657487; --line:#dce5ef; --canvas:#f3f8fc; --paper:#fff; --subtle:#fbfdff; --shadow:0 8px 24px rgb(16 43 76 / 6%); }
        :root[data-theme="dark"] { color-scheme:dark; --navy:#b7d2ef; --blue:#79b9f5; --ink:#e6edf5; --muted:#a6b5c7; --line:#34465b; --canvas:#101923; --paper:#182433; --subtle:#1b2b3c; --shadow:0 8px 24px rgb(0 0 0 / 20%); }
        * { box-sizing:border-box; }
        body { min-width:320px; margin:0; background:var(--canvas); color:var(--ink); font-family:Inter,"Segoe UI",Arial,sans-serif; }
        button { font:inherit; }
        .shell { width:min(1320px,100%); margin:0 auto; padding:28px clamp(16px,3vw,40px) 48px; }
        .topline { display:flex; align-items:center; justify-content:space-between; gap:16px; margin-bottom:30px; }
        .topline-meta { display:flex; align-items:center; gap:12px; }
        .back-link { display:inline-flex; min-height:40px; align-items:center; gap:8px; padding:0 14px; border:1px solid var(--line); border-radius:8px; background:var(--paper); color:var(--navy); font-size:13px; font-weight:700; text-decoration:none; }
        .back-link:hover { border-color:var(--blue); }
        .identity { color:var(--muted); font-size:13px; }
        .page-head { display:flex; align-items:flex-end; justify-content:space-between; gap:20px; margin-bottom:24px; }
        .eyebrow { margin:0 0 6px; color:var(--blue); font-size:11px; font-weight:800; letter-spacing:.1em; text-transform:uppercase; }
        .heading { margin:0 0 7px; color:var(--navy); font-size:clamp(26px,3vw,34px); letter-spacing:-.03em; }
        .subtitle { margin:0; color:var(--muted); font-size:14px; line-height:1.55; }
        .business-date { flex:0 0 auto; padding:10px 13px; border:1px solid var(--line); border-radius:8px; background:var(--paper); color:var(--muted); font-size:12px; font-weight:700; }
        .branch-sales-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,360px),1fr)); gap:16px; }
        .branch-card { min-width:0; overflow:hidden; border:1px solid var(--line); border-radius:13px; background:var(--paper); box-shadow:var(--shadow); }
        .branch-card-header { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:19px 20px; border-bottom:1px solid var(--line); }
        .branch-card-header h2 { min-width:0; overflow:hidden; margin:0; color:var(--navy); font-size:17px; line-height:1.4; text-overflow:ellipsis; white-space:nowrap; }
        .branch-card-label { flex:0 0 auto; padding:5px 8px; border-radius:999px; background:var(--subtle); color:var(--muted); font-size:9px; font-weight:800; letter-spacing:.08em; }
        .branch-card-metrics { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; padding:16px; }
        .branch-metric { display:grid; min-width:0; align-content:start; gap:9px; padding:14px; border:1px solid var(--line); border-radius:9px; background:var(--subtle); }
        .branch-metric-label { color:var(--muted); font-size:11px; font-weight:750; }
        .branch-metric-value { color:var(--ink); font-size:clamp(18px,2vw,24px); font-weight:850; letter-spacing:-.03em; overflow-wrap:anywhere; }
        .branch-metric-value--empty { font-size:clamp(13px,1.1vw,15px); letter-spacing:-.04em; white-space:nowrap; }
        .branch-metric-note { color:var(--muted); font-size:10px; line-height:1.45; white-space:nowrap; }
        .branch-metric--total { border-color:rgb(20 90 168 / 35%); background:var(--paper); }
        .branch-metric--total .branch-metric-value { color:var(--blue); }
        @media (max-width:620px) {
            .topline,.page-head { align-items:flex-start; flex-direction:column; }
            .business-date { align-self:flex-start; }
        }
        @media (max-width:420px) {
            .branch-card-metrics { grid-template-columns:1fr; }
        }
    </style>
    <?= view('partials/theme_controls') ?>
</head>
<body>
<main class="shell">
    <div class="topline">
        <a class="back-link" href="<?= esc($dashboardUrl, 'attr') ?>" aria-label="Back to dashboard">← <span>Dashboard</span></a>
        <div class="topline-meta">
            <?= view('partials/theme_toggle') ?>
            <span class="identity">Signed in as <?= esc($currentUser['first_name'] ?: $currentUser['username']) ?></span>
        </div>
    </div>

    <header class="page-head">
        <div>
            <p class="eyebrow">Sales Management</p>
            <h1 class="heading">Branch Sales Overview</h1>
            <p class="subtitle">Beginning balance and running sales total for each authorized branch.</p>
        </div>
        <p class="business-date">Business date · <?= esc($businessDate) ?></p>
    </header>

    <section class="branch-sales-grid" aria-label="Branch sales overview">
        <?php foreach ($branchSales as $branch): ?>
            <article class="branch-card">
                <header class="branch-card-header">
                    <h2 title="<?= esc($branch['name'], 'attr') ?>"><?= esc($branch['name']) ?></h2>
                    <span class="branch-card-label">BRANCH</span>
                </header>
                <div class="branch-card-metrics">
                    <div class="branch-metric" role="group" aria-label="Beginning balance">
                        <span class="branch-metric-label">Beginning Balance</span>
                        <strong class="branch-metric-value <?= $branch['beginning_balance'] === null ? 'branch-metric-value--empty' : '' ?>">
                            <?= $branch['beginning_balance'] === null
                                ? 'No beginning balance'
                                : '₱' . esc(number_format((float) $branch['beginning_balance'], 2)) ?>
                        </strong>
                        <?php if ($branch['beginning_balance'] === null): ?>
                            <small class="branch-metric-note">No balance entered today.</small>
                        <?php endif; ?>
                    </div>
                    <div class="branch-metric branch-metric--total" role="group" aria-label="Running total sales">
                        <span class="branch-metric-label">Running Total Sales</span>
                        <strong class="branch-metric-value">₱<?= esc(number_format((float) $branch['running_total'], 2)) ?></strong>
                        <small class="branch-metric-note">Balance + today's sales.</small>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
</main>
</body>
</html>
