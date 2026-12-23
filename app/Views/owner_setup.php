<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#145aa8">
    <link rel="icon" type="image/png" href="<?= base_url('images/pharmacy-logo.png') ?>">
    <title>Register first owner | Mark Louie Pharmacy</title>
    <style>
        :root { --navy: #123f76; --blue: #145aa8; --accent-red: #df202b; --ink: #16191d; --muted: #657487; --line: #dce5ef; --paper: #fff; --canvas: #f3f8fc; }
        :root[data-theme="dark"] { color-scheme: dark; --navy: #b6d3f2; --blue: #79b9f5; --ink: #e6edf5; --muted: #a6b5c7; --line: #34455a; --paper: #182433; --canvas: #101923; }
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; padding: 32px 18px; display: grid; place-items: center; background: linear-gradient(145deg, #edf6fc, #f8fafc); color: var(--ink); font-family: Inter, "Segoe UI", Arial, sans-serif; }
        main { width: min(100%, 460px); padding: 38px; border: 1px solid var(--line); border-top: 4px solid var(--accent-red); border-radius: 12px; background: var(--paper); box-shadow: 0 18px 55px rgb(16 43 76 / 10%); }
        .brand { display: flex; align-items: center; gap: 13px; margin-bottom: 32px; color: var(--navy); font-size: 13px; font-weight: 750; letter-spacing: .1em; }
        .mark { width: 62px; height: 62px; display: block; border-radius: 50%; object-fit: contain; }
        .kicker { margin: 0 0 9px; color: var(--blue); font-size: 11px; font-weight: 750; letter-spacing: .13em; text-transform: uppercase; }
        h1 { margin: 0; color: var(--navy); font-size: 30px; letter-spacing: -.04em; }
        .intro { margin: 12px 0 24px; color: var(--muted); font-size: 14px; line-height: 1.65; }
        label { display: block; margin: 17px 0 7px; color: #35465a; font-size: 13px; font-weight: 650; }
        input { width: 100%; height: 46px; padding: 0 13px; border: 1px solid var(--line); border-radius: 7px; background: var(--paper); color: var(--ink); font: inherit; outline: none; }
        input:focus { border-color: var(--blue); box-shadow: 0 0 0 3px rgb(12 84 138 / 12%); }
        button { width: 100%; height: 48px; margin-top: 24px; border: 0; border-radius: 7px; background: var(--accent-red); color: #fff; font: inherit; font-weight: 750; cursor: pointer; }
        .message { margin: 0 0 15px; color: #a12b25; font-size: 13px; line-height: 1.5; }
        .note { margin: 17px 0 0; color: var(--muted); font-size: 12px; line-height: 1.6; }
        a { color: var(--blue); font-size: 13px; text-decoration: none; }
        a:hover { text-decoration: underline; }
        [data-theme="dark"] body { background: linear-gradient(145deg, #111e2a, #101923); }
        [data-theme="dark"] label { color: #c1ccda; }
        [data-theme="dark"] .message { color: #ffaaa5; }
        @media (max-width: 480px) { main { padding: 29px 23px; } }
    </style>
    <?= view('partials/theme_controls') ?>
</head>
<body>
    <?= view('partials/theme_toggle', ['themeToggleClass' => 'theme-toggle-fixed']) ?>
    <main>
        <div class="brand"><img class="mark" src="<?= base_url('images/pharmacy-logo.png') ?>" alt=""><span>MARK LOUIE NATIVIDAD<br>PHARMACY</span></div>
        <p class="kicker">Initial setup</p>
        <h1>Register the first account</h1>
        <p class="intro">The first registered account becomes the workspace owner. After this account is created, registration closes and the owner creates all future accounts.</p>

        <?php if (! empty($error)): ?>
            <p class="message" role="alert"><?= esc($error) ?></p>
        <?php endif; ?>
        <?php foreach ($errors as $message): ?>
            <p class="message" role="alert"><?= esc($message) ?></p>
        <?php endforeach; ?>

        <form action="<?= site_url('register') ?>" method="post">
            <?= csrf_field() ?>
            <label for="username">Owner username</label>
            <input id="username" name="username" type="text" autocomplete="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" value="<?= esc(old('username') ?? '') ?>" required>

            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>

            <label for="password_confirm">Confirm password</label>
            <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>

            <button type="submit">Register as owner</button>
        </form>
        <p class="note">Choose a username using letters, numbers, periods, underscores, or hyphens, and a password of at least 12 characters.</p>
        <a href="<?= site_url('/') ?>">Back to sign in</a>
    </main>
</body>
</html>
