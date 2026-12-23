<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#145aa8">
    <link rel="icon" type="image/png" href="<?= base_url('images/pharmacy-logo.png') ?>">
    <title>Log in | Mark Louie Pharmacy</title>
    <style>
        :root {
            color-scheme: light;
            --navy: #123f76;
            --navy-deep: #102b4c;
            --blue: #145aa8;
            --accent-red: #df202b;
            --accent-red-dark: #c91622;
            --ink: #16191d;
            --muted: #657487;
            --line: #dce5ef;
            --paper: #ffffff;
            --canvas: #f3f8fc;
        }

        :root[data-theme="dark"] {
            color-scheme: dark;
            --navy: #b6d3f2;
            --navy-deep: #d7e6f7;
            --blue: #79b9f5;
            --ink: #e6edf5;
            --muted: #a6b5c7;
            --line: #34455a;
            --paper: #182433;
            --canvas: #101923;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-width: 320px;
            min-height: 100vh;
            margin: 0;
            color: var(--ink);
            background: var(--canvas);
            font-family: Inter, "Segoe UI", Arial, sans-serif;
        }

        .page {
            display: grid;
            min-height: 100vh;
            grid-template-columns: minmax(0, 1.05fr) minmax(420px, 0.95fr);
        }

        .brand-panel {
            position: relative;
            display: flex;
            min-height: 100vh;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            padding: 48px clamp(36px, 7vw, 104px) 36px;
            color: var(--ink);
            background:
                radial-gradient(ellipse at 12% 84%, rgb(54 165 214 / 12%), transparent 38%),
                linear-gradient(145deg, #fff 0%, #f5faff 100%);
        }

        .brand-panel::before,
        .brand-panel::after {
            position: absolute;
            z-index: 0;
            width: 520px;
            height: 520px;
            border: 1px solid rgb(20 90 168 / 10%);
            border-radius: 50%;
            content: "";
            pointer-events: none;
        }

        .brand-panel::before {
            right: -210px;
            bottom: -240px;
            box-shadow: 0 0 0 24px rgb(20 90 168 / 3%), 0 0 0 49px rgb(20 90 168 / 3%);
        }

        .brand-panel::after {
            top: -365px;
            left: -285px;
            width: 600px;
            height: 600px;
            border-color: rgb(223 32 43 / 18%);
        }

        .brand-header,
        .brand-copy,
        .brand-footer {
            position: relative;
            z-index: 1;
        }

        .brand-header {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .brand-mark {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            object-fit: contain;
            background: #fff;
            box-shadow: 0 4px 16px rgb(16 43 76 / 10%);
        }

        .brand-name {
            font-size: 15px;
            font-weight: 750;
            letter-spacing: 0.15em;
        }

        .brand-copy {
            max-width: 560px;
            margin: 72px 0 80px;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin: 0 0 22px;
            color: var(--blue);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.16em;
            text-transform: uppercase;
        }

        .eyebrow::before {
            width: 25px;
            height: 2px;
            background: #39a9dc;
            content: "";
        }

        h1 {
            max-width: 520px;
            margin: 0;
            font-size: clamp(40px, 5.1vw, 68px);
            font-weight: 650;
            letter-spacing: -0.055em;
            line-height: 1.08;
        }

        h1 span {
            color: var(--accent-red);
        }

        .brand-description {
            max-width: 430px;
            margin: 24px 0 0;
            color: #526579;
            font-size: 16px;
            line-height: 1.8;
        }

        .brand-footer {
            color: #758398;
            font-size: 12px;
            letter-spacing: 0.025em;
        }

        .form-panel {
            display: grid;
            min-height: 100vh;
            place-items: center;
            padding: 48px 32px;
            background:
                linear-gradient(145deg, #edf6fc 0%, #f7fafc 100%);
        }

        .login-card {
            width: min(100%, 410px);
            padding: 44px 42px;
            border: 1px solid rgb(20 90 168 / 13%);
            border-top: 4px solid var(--accent-red);
            border-radius: 12px;
            background: var(--paper);
            box-shadow: 0 22px 60px rgb(16 43 76 / 11%);
        }

        .card-kicker {
            margin: 0 0 11px;
            color: var(--blue);
            font-size: 11px;
            font-weight: 750;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }

        h2 {
            margin: 0;
            color: var(--navy-deep);
            font-size: 30px;
            font-weight: 700;
            letter-spacing: -0.04em;
        }

        .login-intro {
            margin: 12px 0 30px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.65;
        }

        .field {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #35465a;
            font-size: 13px;
            font-weight: 650;
        }

        input {
            width: 100%;
            height: 48px;
            padding: 0 14px;
            border: 1px solid var(--line);
            border-radius: 7px;
            outline: none;
            background: var(--paper);
            color: var(--ink);
            font: inherit;
            font-size: 14px;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }

        select {
            width: 100%;
            height: 48px;
            padding: 0 14px;
            border: 1px solid var(--line);
            border-radius: 7px;
            outline: none;
            background: var(--paper);
            color: var(--ink);
            font: inherit;
            font-size: 14px;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }

        input::placeholder {
            color: #a0acba;
        }

        input:focus,
        select:focus {
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgb(12 84 138 / 12%);
        }

        .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 3px 0 25px;
            font-size: 12px;
        }

        .remember {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            color: #526276;
            font-weight: 500;
        }

        .remember input {
            width: 15px;
            height: 15px;
            margin: 0;
            accent-color: var(--blue);
        }

        .forgot-link {
            color: var(--blue);
            font-weight: 650;
            text-decoration: none;
        }

        .forgot-link:hover {
            text-decoration: underline;
        }

        .sign-in-button {
            display: flex;
            width: 100%;
            height: 49px;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 7px;
            background: var(--accent-red);
            color: #fff;
            cursor: pointer;
            font: inherit;
            font-size: 14px;
            font-weight: 750;
            text-decoration: none;
            transition: background 150ms ease, transform 150ms ease;
        }

        .sign-in-button:hover { background: var(--accent-red-dark); transform: translateY(-1px); }
        .setup-note {
            margin: 16px 0 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
            text-align: center;
        }

        .login-error {
            margin: 18px 0;
            padding: 11px 13px;
            border: 1px solid #f1c7c4;
            border-radius: 7px;
            background: #fff3f2;
            color: #a12b25;
            font-size: 13px;
            line-height: 1.5;
        }

        .login-success { margin: 18px 0; padding: 11px 13px; border: 1px solid #b9ddc3; border-radius: 7px; background: #eef9f0; color: #25643a; font-size: 13px; line-height: 1.5; }

        .security-note {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin: 29px 0 0;
            color: #8190a0;
            font-size: 11px;
        }

        .security-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--accent-red-dark);
        }

        [data-theme="dark"] .brand-panel {
            background:
                radial-gradient(ellipse at 12% 84%, rgb(54 165 214 / 9%), transparent 38%),
                linear-gradient(145deg, #182433 0%, #14202d 100%);
        }

        [data-theme="dark"] .form-panel { background: linear-gradient(145deg, #111e2a 0%, #101923 100%); }
        [data-theme="dark"] .brand-description,
        [data-theme="dark"] .remember,
        [data-theme="dark"] label { color: #c1ccda; }
        [data-theme="dark"] .brand-footer,
        [data-theme="dark"] .security-note { color: #9cacc0; }
        [data-theme="dark"] .login-card { border-color: #34455a; box-shadow: 0 22px 60px rgb(0 0 0 / 25%); }
        [data-theme="dark"] input { border-color: #40536a; }
        [data-theme="dark"] input::placeholder { color: #8293a8; }
        [data-theme="dark"] .login-error { border-color: #703b3c; background: #382427; color: #ffaaa5; }

        @media (min-width: 701px) and (max-height: 820px) {
            .brand-panel { padding-top: 30px; padding-bottom: 24px; }
            .brand-copy { margin: 42px 0 40px; }
            .form-panel { padding: 14px 28px; }
            .login-card { padding: 27px 34px; }
            .card-kicker { margin-bottom: 6px; }
            .login-intro { margin: 8px 0 16px; line-height: 1.5; }
            .field { margin-bottom: 14px; }
            label { margin-bottom: 6px; font-size: 12px; }
            input, select { height: 42px; }
            .form-options { margin: 0 0 17px; }
            .sign-in-button { height: 45px; }
            .login-error, .login-success { margin: 12px 0; padding: 8px 10px; }
            .setup-note { margin-top: 10px; }
            .security-note { margin-top: 18px; }
        }

        @media (max-width: 900px) {
            .page {
                grid-template-columns: minmax(0, 0.9fr) minmax(390px, 1.1fr);
            }

            .brand-panel {
                padding-right: 38px;
                padding-left: 38px;
            }
        }

        @media (max-width: 700px) {
            .page {
                grid-template-columns: 1fr;
            }

            .brand-panel {
                min-height: auto;
                padding: 25px 26px 36px;
            }

            .brand-copy {
                margin: 54px 0 8px;
            }

            h1 {
                font-size: clamp(38px, 11vw, 54px);
            }

            .brand-description {
                margin-top: 16px;
                font-size: 14px;
            }

            .brand-footer {
                display: none;
            }

            .form-panel {
                min-height: auto;
                padding: 34px 20px 46px;
            }

            .login-card {
                padding: 34px 26px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
    <?= view('partials/theme_controls') ?>
</head>
<body>
    <?= view('partials/theme_toggle', ['themeToggleClass' => 'theme-toggle-fixed']) ?>
    <main class="page">
        <section class="brand-panel" aria-labelledby="welcome-heading">
            <header class="brand-header" aria-label="Branch selected for sign in">
                <img class="brand-mark" id="login-branch-logo" src="<?= base_url('images/pharmacy-logo.png') ?>" alt="">
                <span class="brand-name" id="login-branch-name">MARK LOUIE NATIVIDAD<br>PHARMACY</span>
            </header>

            <div class="brand-copy">
                <p class="eyebrow">Inventory management</p>
                <h1 id="welcome-heading">Make every move <span>count.</span></h1>
                <p class="brand-description">
                    A clearer view of your pharmacy inventory starts here. Log in to continue to your workspace.
                </p>
            </div>

            <footer class="brand-footer">Mark Louie Pharmacy &copy; <?= date('Y') ?>. All rights reserved.</footer>
        </section>

        <section class="form-panel" aria-labelledby="login-heading">
            <div class="login-card">
                <p class="card-kicker">Welcome back</p>
                <h2 id="login-heading">Log in</h2>
                <p class="login-intro">You cannot log in until the Owner creates your account and assigns you a role and branch access.</p>

                <?php if (! empty($error)): ?>
                    <p class="login-error" role="alert"><?= esc($error) ?></p>
                <?php endif; ?>
                <?php if (! empty($success)): ?>
                    <p class="login-success" role="status"><?= esc($success) ?></p>
                <?php endif; ?>

                <form action="<?= site_url('login') ?>" method="post" aria-label="Log in form">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="branch_id">Branch</label>
                        <select id="branch_id" name="branch_id" required>
                            <option value="">Select your branch</option>
                            <?php foreach ($branches as $branch): ?>
                                <option value="<?= esc((string) $branch['id']) ?>"
                                    data-branch-name="<?= esc($branch['name'], 'attr') ?>"
                                    data-branch-logo="<?= esc(base_url(! empty($branch['logo_path']) ? $branch['logo_path'] : 'images/pharmacy-logo.png'), 'attr') ?>"
                                    <?= old('branch_id') === (string) $branch['id'] ? 'selected' : '' ?>>
                                    <?= esc($branch['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['branch_id'])): ?>
                            <p class="setup-note" role="alert"><?= esc($errors['branch_id']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="username">Username</label>
                        <input id="username" name="username" type="text" autocomplete="username" placeholder="Enter your username" value="<?= esc(old('username') ?? '') ?>" required>
                        <?php if (isset($errors['username'])): ?>
                            <p class="setup-note" role="alert"><?= esc($errors['username']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
                        <?php if (isset($errors['password'])): ?>
                            <p class="setup-note" role="alert"><?= esc($errors['password']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-options">
                        <label class="remember">
                            <input type="checkbox" name="remember">
                            <span>Remember me</span>
                        </label>
                        <a class="forgot-link" href="<?= site_url('forgot-password') ?>">Forgot your password?</a>
                    </div>

                    <button class="sign-in-button" type="submit">Log in</button>
                </form>

                <?php if ($ownerSetup): ?>
                    <a class="forgot-link" href="<?= site_url('register') ?>">Register the first owner account</a>
                <?php endif; ?>

                <p class="security-note"><span class="security-dot" aria-hidden="true"></span>Your workspace login starts here</p>
            </div>
        </section>
    </main>
    <script>
        const loginBranchSelect = document.getElementById('branch_id');
        const loginBranchName = document.getElementById('login-branch-name');
        const loginBranchLogo = document.getElementById('login-branch-logo');
        if (loginBranchSelect) {
            const updateLoginBranchDisplay = () => {
                const option = loginBranchSelect.selectedOptions[0];
                if (option && option.value) {
                    if (loginBranchName) {
                        loginBranchName.textContent = option.dataset.branchName;
                    }
                    if (loginBranchLogo) {
                        loginBranchLogo.src = option.dataset.branchLogo;
                    }
                }
            };
            loginBranchSelect.addEventListener('change', updateLoginBranchDisplay);
            updateLoginBranchDisplay();
        }
    </script>
</body>
</html>
