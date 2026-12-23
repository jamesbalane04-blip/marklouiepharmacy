<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#145aa8">
    <link rel="icon" type="image/png" href="<?= base_url('images/pharmacy-logo.png') ?>">
    <title>Workspace | Mark Louie Pharmacy</title>
    <style>
        :root { --paper: #fff; --ink: #16191d; }
        :root[data-theme="dark"] { color-scheme: dark; --paper: #182433; --ink: #e6edf5; }
        body { min-height: 100vh; margin: 0; display: grid; place-items: center; background: linear-gradient(145deg, #edf6fc, #f8fafc); color: var(--ink); font-family: Inter, "Segoe UI", Arial, sans-serif; }
        main { width: min(100% - 36px, 520px); padding: 38px; border: 1px solid #dce5ef; border-top: 4px solid #df202b; border-radius: 12px; background: var(--paper); box-shadow: 0 12px 35px rgb(16 43 76 / 8%); }
        h1 { color: #123f76; }
        p { color: #718096; line-height: 1.6; }
        strong { color: #145aa8; text-transform: capitalize; }
        a { display: inline-block; margin: 0 0 18px; color: #145aa8; font-weight: 650; text-decoration: none; }
        a:hover { text-decoration: underline; }
        .brand { display: flex; align-items: center; gap: 12px; color: #123f76; font-size: 13px; font-weight: 750; letter-spacing: .1em; }
        .brand img { width: 62px; height: 62px; border-radius: 50%; object-fit: contain; }
        button { padding: 11px 16px; border: 0; border-radius: 6px; background: #df202b; color: #fff; font: inherit; font-weight: 700; cursor: pointer; }
        [data-theme="dark"] body { background: linear-gradient(145deg, #111e2a, #101923); }
        [data-theme="dark"] main { border-color: #34455a; }
        [data-theme="dark"] h1, [data-theme="dark"] .brand { color: #b6d3f2; }
        [data-theme="dark"] p { color: #a6b5c7; }
        [data-theme="dark"] strong { color: #79b9f5; }
    </style>
    <?= view('partials/theme_controls') ?>
</head>
<body>
    <?= view('partials/theme_toggle', ['themeToggleClass' => 'theme-toggle-fixed']) ?>
    <main>
        <div class="brand"><img src="<?= base_url('images/pharmacy-logo.png') ?>" alt=""><span>MARK LOUIE NATIVIDAD<br>PHARMACY</span></div>
        <?php if (! empty($error)): ?><p role="alert"><?= esc($error) ?></p><?php endif; ?>
        <?php if (! empty($success)): ?><p role="status"><?= esc($success) ?></p><?php endif; ?>
        <?php $displayName = trim((string) ($currentUser['first_name'] ?? '')) ?: (string) $currentUser['username']; ?>
        <h1>Welcome, <?= esc($displayName) ?></h1>
        <p>Your assigned workspace role is <strong><?= esc(session()->get('user_role')) ?></strong>.</p>
        <p>Sign in with the username and password provided by the Owner.</p>
        <form action="<?= site_url('logout') ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit">Sign out</button>
        </form>
    </main>
</body>
</html>
