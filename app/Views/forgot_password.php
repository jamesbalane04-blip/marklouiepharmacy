<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#145aa8">
    <link rel="icon" type="image/png" href="<?= base_url('images/pharmacy-logo.png') ?>">
    <title>Forgot password | Mark Louie Pharmacy</title>
    <style>
        :root {
            color-scheme: light;
            --blue: #145aa8;
            --navy: #123f76;
            --ink: #16191d;
            --muted: #657487;
            --line: #dce5ef;
            --paper: #fff;
            --canvas: #f3f8fc;
        }
        :root[data-theme="dark"] {
            color-scheme: dark;
            --blue: #79b9f5;
            --navy: #b6d3f2;
            --ink: #e6edf5;
            --muted: #a6b5c7;
            --line: #34455a;
            --paper: #182433;
            --canvas: #101923;
        }
        * { box-sizing: border-box; }
        body { display: grid; min-width: 320px; min-height: 100vh; place-items: center; margin: 0; padding: 24px; background: var(--canvas); color: var(--ink); font-family: Inter, "Segoe UI", Arial, sans-serif; }
        main { width: min(100%, 520px); padding: 32px; border: 1px solid var(--line); border-radius: 12px; background: var(--paper); box-shadow: 0 18px 48px rgb(16 43 76 / 10%); }
        .brand { display: flex; align-items: center; gap: 12px; margin-bottom: 28px; color: var(--navy); font-weight: 750; }
        .brand img { width: 42px; height: 42px; object-fit: contain; }
        .eyebrow { margin: 0 0 7px; color: var(--blue); font-size: 12px; font-weight: 750; letter-spacing: .08em; text-transform: uppercase; }
        h1 { margin: 0 0 12px; color: var(--navy); font-size: 26px; }
        p { color: var(--muted); font-size: 14px; line-height: 1.65; }
        .recovery-note { margin: 20px 0; padding: 15px; border: 1px solid var(--line); border-radius: 8px; background: var(--canvas); }
        .recovery-note strong { color: var(--ink); }
        .back-link { display: inline-flex; min-height: 44px; align-items: center; justify-content: center; padding: 0 18px; border-radius: 7px; background: var(--blue); color: #fff; font-size: 14px; font-weight: 700; text-decoration: none; }
        .back-link:hover { filter: brightness(.94); }
        .back-link:focus-visible { outline: 3px solid #78b9f1; outline-offset: 3px; }
        [data-theme="dark"] .back-link { color: #101923; }
        @media (max-width: 480px) { main { padding: 24px 20px; } h1 { font-size: 23px; } }
    </style>
    <?= view('partials/theme_controls') ?>
</head>
<body>
    <?= view('partials/theme_toggle', ['themeToggleClass' => 'theme-toggle-fixed']) ?>
    <main>
        <div class="brand"><img src="<?= base_url('images/pharmacy-logo.png') ?>" alt=""><span>Mark Louie Pharmacy</span></div>
        <p class="eyebrow">Login &amp; recovery</p>
        <h1>Forgot your password?</h1>
        <p>Password recovery is not self-service in this workspace. Contact your account Owner or administrator for help restoring access to your account.</p>
        <div class="recovery-note">
            <strong>Email password recovery is not available.</strong>
            <p>Once you can sign in again, you can update your password under Settings → Account → Change password.</p>
        </div>
        <a class="back-link" href="<?= site_url('/') ?>">Back to sign in</a>
    </main>
</body>
</html>
