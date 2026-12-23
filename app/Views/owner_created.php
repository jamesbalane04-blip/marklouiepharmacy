<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#145aa8">
    <link rel="icon" type="image/png" href="<?= base_url('images/pharmacy-logo.png') ?>">
    <title>Owner account ready | Mark Louie Pharmacy</title>
    <style>
        :root { --paper: #fff; --ink: #16191d; }
        :root[data-theme="dark"] { color-scheme: dark; --paper: #182433; --ink: #e6edf5; }
        body { min-height: 100vh; margin: 0; display: grid; place-items: center; padding: 24px; background: linear-gradient(145deg, #edf6fc, #f8fafc); color: var(--ink); font-family: Inter, "Segoe UI", Arial, sans-serif; }
        main { width: min(100%, 520px); padding: 42px; border: 1px solid #dce5ef; border-top: 4px solid #df202b; border-radius: 12px; background: var(--paper); box-shadow: 0 18px 55px rgb(16 43 76 / 10%); }
        .brand { display: flex; align-items: center; gap: 13px; margin: 0 0 34px; color: #123f76; font-size: 13px; font-weight: 750; letter-spacing: .1em; }
        .brand img { width: 62px; height: 62px; border-radius: 50%; object-fit: contain; }
        .kicker { margin: 0 0 9px; color: #145aa8; font-size: 11px; font-weight: 750; letter-spacing: .13em; text-transform: uppercase; }
        h1 { margin: 0; color: #123f76; font-size: 32px; letter-spacing: -.04em; }
        .intro { margin: 14px 0 28px; color: #718096; font-size: 14px; line-height: 1.65; }
        .actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 12px; }
        .button { min-height: 46px; display: inline-flex; align-items: center; justify-content: center; padding: 0 18px; border: 0; border-radius: 7px; font: inherit; font-size: 14px; font-weight: 700; text-decoration: none; cursor: pointer; }
        .dashboard { background: #df202b; color: #fff; }
        .dashboard:hover { background: #c91622; }
        .sign-out { border: 1px solid #dce5ef; background: #fff; color: #35465a; }
        .sign-out:hover { background: #f3f8fc; }
        [data-theme="dark"] body { background: linear-gradient(145deg, #111e2a, #101923); }
        [data-theme="dark"] main { border-color: #34455a; }
        [data-theme="dark"] h1 { color: #b6d3f2; }
        [data-theme="dark"] .intro { color: #a6b5c7; }
        [data-theme="dark"] .sign-out { border-color: #40536a; background: #182433; color: #c1ccda; }
        [data-theme="dark"] .sign-out:hover { background: #24364a; }
        @media (max-width: 480px) { main { padding: 32px 25px; } .actions { flex-direction: column; } }
    </style>
    <?= view('partials/theme_controls') ?>
</head>
<body>
    <?= view('partials/theme_toggle', ['themeToggleClass' => 'theme-toggle-fixed']) ?>
    <main>
        <div class="brand"><img src="<?= base_url('images/pharmacy-logo.png') ?>" alt=""><span>MARK LOUIE NATIVIDAD<br>PHARMACY</span></div>
        <p class="kicker">Registration complete</p>
        <h1>Your owner account is ready</h1>
        <p class="intro">Welcome, <?= esc(session()->get('username')) ?>. Go to your dashboard to start managing the workspace. Sign in with your username and password next time.</p>
        <div class="actions">
            <form action="<?= site_url('logout') ?>" method="post">
                <?= csrf_field() ?>
                <button class="button sign-out" type="submit">Sign out</button>
            </form>
            <a class="button dashboard" href="<?= site_url('owner') ?>">Go to dashboard</a>
        </div>
    </main>
</body>
</html>
