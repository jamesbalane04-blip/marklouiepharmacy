<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#145aa8">
    <link rel="icon" type="image/png" href="<?= base_url('images/pharmacy-logo.png') ?>">
    <title><?= esc(ucfirst($currentUser['role'])) ?> dashboard | Mark Louie Pharmacy</title>
    <style>
        :root {
            color-scheme: light;
            --navy: #123f76;
            --navy-deep: #102b4c;
            --blue: #145aa8;
            --accent-red: #df202b;
            --ink: #16191d;
            --muted: #657487;
            --line: #dce5ef;
            --canvas: #f3f8fc;
            --paper: #fff;
            --cash-ink: #176b3a;
            --cash-bg: #effaf3;
            --cash-border: #b7dfc7;
            --change-ink: #98550c;
            --change-bg: #fff7e9;
            --change-border: #f0d7b1;
            --sidebar-width: 258px;
        }

        :root[data-theme="dark"] {
            color-scheme: dark;
            --navy: #b6d3f2;
            --navy-deep: #d7e6f7;
            --blue: #79b9f5;
            --ink: #e6edf5;
            --muted: #a6b5c7;
            --line: #34455a;
            --canvas: #101923;
            --paper: #182433;
            --cash-ink: #a4ddb2;
            --cash-bg: #172a22;
            --cash-border: #315d43;
            --change-ink: #f2c27a;
            --change-bg: #302719;
            --change-border: #66502a;
        }

        * { box-sizing: border-box; }

        body {
            min-width: 320px;
            min-height: 100vh;
            margin: 0;
            background: var(--canvas);
            color: var(--ink);
            font-family: Inter, "Segoe UI", Arial, sans-serif;
        }

        button, input, select { font: inherit; }

        .app-shell { min-height: 100vh; }

        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            z-index: 5;
            display: flex;
            width: var(--sidebar-width);
            flex-direction: column;
            overflow-y: auto;
            padding: 20px 15px 16px;
            border-right: 1px solid var(--line);
            background: var(--paper);
            color: var(--ink);
            transition: transform 220ms ease;
        }

        .brand {
            display: grid;
            grid-template-columns: 48px minmax(0, 1fr);
            align-items: center;
            gap: 8px 10px;
            margin: 0 5px 26px;
            padding: 0;
            border: 0;
            background: transparent;
            color: var(--navy);
            cursor: pointer;
            font-size: 13px;
            font-weight: 750;
            letter-spacing: .07em;
            text-align: left;
        }

        .brand:focus-visible, .nav-toggle:focus-visible { outline: 3px solid var(--accent-red); outline-offset: 3px; }

        .brand-mark { width: 48px; height: 48px; flex: 0 0 48px; border-radius: 50%; object-fit: contain; background: #fff; }
        .brand-name { min-width: 0; overflow-wrap: anywhere; }
        .brand-location { display: flex; grid-column: 1 / -1; align-items: flex-start; gap: 7px; margin: 0 2px; color: var(--muted); font-size: 11px; font-weight: 500; letter-spacing: 0; line-height: 1.45; text-align: left; }
        .brand-location svg { width: 15px; height: 15px; flex: 0 0 15px; margin-top: 1px; fill: none; stroke: var(--blue); stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .brand-location span { min-width: 0; overflow-wrap: anywhere; }

        .nav-group { margin: 0 0 20px; }

        .nav-heading {
            margin: 0 9px 8px;
            color: #69798b;
            font-size: 10px;
            font-weight: 750;
            letter-spacing: .13em;
        }

        .nav-list { display: grid; gap: 3px; }

        .nav-link {
            display: flex;
            min-height: 39px;
            align-items: center;
            gap: 11px;
            padding: 0 10px;
            border-radius: 6px;
            color: #37485c;
            font-size: 13px;
            text-decoration: none;
            transition: background 140ms ease, color 140ms ease;
        }

        .nav-link:hover,
        .nav-link[aria-current="page"] {
            background: #eaf4fb;
            color: var(--blue);
        }

        .nav-link[aria-current="page"] {
            box-shadow: inset 3px 0 0 var(--accent-red);
        }

        .nav-icon {
            display: grid;
            width: 20px;
            flex: 0 0 20px;
            place-items: center;
            color: var(--blue);
        }

        .nav-icon svg {
            width: 18px;
            height: 18px;
            fill: none;
            stroke: currentColor;
            stroke-linecap: round;
            stroke-linejoin: round;
            stroke-width: 1.7;
        }

        .sidebar-footer { margin-top: auto; padding-top: 12px; }

        .logout-form { margin-top: 8px; }

        .logout-button {
            width: 100%;
            min-height: 40px;
            padding: 0 10px;
            border: 0;
            border-radius: 6px;
            background: transparent;
            color: #bd1823;
            cursor: pointer;
            text-align: left;
        }

        .logout-button:hover { background: #fff0f0; }

        .main-area { min-height: 100vh; margin-left: var(--sidebar-width); transition: margin-left 220ms ease; }
        .app-shell.sidebar-hidden .content { width: 100%; max-width: none; }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 4;
            display: flex;
            min-height: 66px;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 32px;
            border-bottom: 1px solid var(--line);
            background: var(--paper);
        }

        .topbar-leading { display: flex; min-width: 0; align-items: center; gap: 10px; }

        .nav-toggle {
            display: none;
            width: 40px;
            height: 40px;
            place-items: center;
            border: 1px solid var(--line);
            border-radius: 7px;
            background: #fff;
            cursor: pointer;
        }

        .nav-toggle .brand-mark { width: 32px; height: 32px; flex-basis: 32px; }
        .app-shell.sidebar-hidden .sidebar { transform: translateX(-100%); }
        .app-shell.sidebar-hidden .main-area { margin-left: 0; }
        .app-shell.sidebar-hidden .nav-toggle { display: grid; }

        .owner-chip {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            color: #506174;
            font-size: 13px;
        }
        .topbar-trailing { display: flex; min-width: 0; align-items: center; gap: 14px; }
        .notification-center { position: relative; flex: 0 0 auto; }
        .notification-button { position: relative; display: grid; width: 40px; height: 40px; place-items: center; border: 1px solid var(--line); border-radius: 8px; background: var(--paper); color: var(--navy); cursor: pointer; }
        .notification-button:hover, .notification-button[aria-expanded="true"] { background: var(--canvas); }
        .notification-button svg { width: 19px; height: 19px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .notification-count { position: absolute; top: -5px; right: -5px; display: grid; min-width: 18px; height: 18px; place-items: center; padding: 0 4px; border: 2px solid var(--paper); border-radius: 999px; background: var(--accent-red); color: #fff; font-size: 9px; font-weight: 750; line-height: 1; }
        .notification-count[hidden], .notification-panel[hidden] { display: none; }
        .notification-panel { position: absolute; top: calc(100% + 10px); right: 0; z-index: 20; width: min(360px, calc(100vw - 32px)); max-height: min(65vh, 480px); overflow-y: auto; padding: 13px; border: 1px solid var(--line); border-radius: 10px; background: var(--paper); box-shadow: 0 16px 40px rgb(16 43 76 / 20%); }
        .notification-panel-heading { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 8px; color: var(--navy); font-size: 13px; font-weight: 750; }
        .notification-panel-heading span { color: var(--muted); font-size: 11px; font-weight: 500; }
        .notification-list { display: grid; gap: 7px; }
        .notification-empty { margin: 0; padding: 12px 4px; color: var(--muted); font-size: 12px; }
        .notification-entry { display: grid; width: 100%; gap: 4px; padding: 10px; border: 1px solid var(--line); border-radius: 7px; background: var(--paper); color: var(--ink); cursor: pointer; text-align: left; }
        .notification-entry:hover, .notification-entry.is-unread { background: var(--canvas); }
        .notification-entry-title { color: var(--navy); font-size: 12px; font-weight: 750; }
        .notification-entry-message { font-size: 11px; line-height: 1.45; overflow-wrap: anywhere; }
        .notification-entry-time { color: var(--muted); font-size: 10px; }
        .branch-switch-form { display: inline-flex; margin: 0; }
        .branch-switch-form select { min-width: 130px; max-width: 210px; height: 34px; padding: 0 8px; border: 1px solid var(--line); border-radius: 6px; background: var(--paper); color: var(--ink); font: inherit; font-size: 12px; }
        .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
        .inventory-filters { position: sticky; top: 66px; z-index: 3; display: flex; min-height: 72px; flex-wrap: wrap; align-items: center; gap: 10px; margin: 0 0 16px; padding: 10px 0; border-bottom: 1px solid var(--line); background: var(--paper); }
        .inventory-search { width: min(100%, 340px); margin: 0; }
        .inventory-category-filter { width: min(100%, 220px); margin: 0; }
        select[multiple] { height: auto; min-height: 110px; padding: 8px; }

        .owner-avatar {
            display: grid;
            width: 32px;
            height: 32px;
            place-items: center;
            border-radius: 50%;
            background: #eaf4fb;
            color: var(--blue);
            font-size: 12px;
            font-weight: 750;
        }

        .content { width: min(100%, 1260px); margin: 0 auto; padding: 34px 32px 48px; }

        .page-heading { margin-bottom: 24px; }

        .page-heading-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 18px;
        }

        .page-heading-row .page-heading { margin-bottom: 24px; }
        .sales-home { display: flex; flex-direction: column; }
        .sales-home-heading { width: 100%; margin: 0; text-align: left; }
        .sales-home-card { display: grid; width: min(100%, 980px); gap: 22px; margin: 16px auto 0; padding: clamp(20px, 3vw, 30px); border: 1px solid var(--line); border-radius: 16px; background: var(--paper); box-shadow: 0 8px 24px rgb(16 43 76 / 6%); }
        .sales-balance-stage { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .sales-balance-stage--with-gcash { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .sales-balance-card { display: grid; min-width: 0; min-height: 112px; align-content: center; justify-items: center; gap: 8px; padding: 16px; border: 1px solid var(--line); border-radius: 12px; background: var(--canvas); text-align: center; }
        .sales-balance-card--button { width: 100%; color: var(--ink); cursor: pointer; font: inherit; }
        .sales-balance-card--button:hover { border-color: var(--blue); box-shadow: 0 0 0 2px rgb(20 90 168 / 14%); }
        .sales-balance-card--button:focus-visible { outline: 3px solid var(--blue); outline-offset: 3px; }
        .branch-sales-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr)); gap: 16px; }
        .branch-sales-card { min-width: 0; overflow: hidden; border: 1px solid var(--line); border-radius: 12px; background: var(--paper); box-shadow: 0 8px 24px rgb(16 43 76 / 6%); }
        .branch-sales-card-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 18px 20px; border-bottom: 1px solid var(--line); }
        .branch-sales-card-header h2 { min-width: 0; overflow: hidden; margin: 0; color: var(--navy); font-size: 17px; line-height: 1.4; text-overflow: ellipsis; white-space: nowrap; }
        .branch-sales-card-label { flex: 0 0 auto; padding: 5px 8px; border-radius: 999px; background: var(--canvas); color: var(--muted); font-size: 9px; font-weight: 800; letter-spacing: .08em; }
        .branch-sales-metrics { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; padding: 16px; }
        .branch-sales-metric { display: grid; min-width: 0; align-content: start; gap: 9px; padding: 14px; border: 1px solid var(--line); border-radius: 9px; background: var(--canvas); }
        .branch-sales-metric-label { color: var(--muted); font-size: 11px; font-weight: 750; }
        .branch-sales-metric-value { color: var(--ink); font-size: clamp(18px, 2vw, 24px); font-weight: 850; letter-spacing: -.03em; overflow-wrap: anywhere; }
        .branch-sales-metric-value--empty { font-size: clamp(13px, 1.1vw, 15px); letter-spacing: -.04em; white-space: nowrap; }
        .branch-sales-metric-note { color: var(--muted); font-size: 10px; line-height: 1.45; white-space: nowrap; }
        .branch-sales-metric--total { border-color: rgb(20 90 168 / 35%); background: var(--paper); }
        .branch-sales-metric--total .branch-sales-metric-value { color: var(--blue); }
        .sales-balance-card .add-account-button { margin-top: 12px; }
        .beginning-balance-summary { display: grid; justify-items: center; gap: 2px; text-align: center; white-space: nowrap; }
        .beginning-balance-label { color: var(--muted); font-size: 16px; font-weight: 700; }
        .beginning-balance-value { color: var(--ink); font-size: 28px; font-weight: 800; line-height: 1.15; }
        .beginning-balance-value--empty { font-size: clamp(13px, 1.4vw, 16px); letter-spacing: -.03em; white-space: nowrap; }
        .sales-balance-caption { color: var(--muted); font-size: 11px; line-height: 1.4; }
        .sales-home-actions { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 360px)); justify-content: center; gap: 14px; }
        .sales-action-card { display: flex; min-height: 96px; align-items: center; justify-content: space-between; gap: 16px; padding: 18px 20px; border: 1px solid var(--line); border-radius: 12px; background: var(--paper); color: var(--ink); box-shadow: 0 8px 24px rgb(16 43 76 / 6%); cursor: pointer; text-align: left; transition: border-color .16s ease, box-shadow .16s ease, transform .16s ease; }
        .sales-action-card:hover:not(:disabled) { transform: translateY(-2px); border-color: var(--blue); box-shadow: 0 12px 28px rgb(16 43 76 / 12%); }
        .sales-action-card:disabled { cursor: not-allowed; opacity: .58; }
        .sales-action-card:focus-visible { outline: 3px solid var(--blue); outline-offset: 3px; }
        .sales-action-card-content { display: grid; gap: 5px; }
        .sales-action-card-content strong { color: var(--navy); font-size: 15px; }
        .sales-action-card-content span { color: var(--muted); font-size: 12px; line-height: 1.4; }
        .sales-action-card-arrow { color: var(--blue); font-size: 24px; font-weight: 700; }
        .sales-action-card--primary { border-left: 4px solid var(--accent-red); }
        .inventory-heading-row {
            align-items: center;
            padding: 12px 0;
            background: var(--canvas);
        }
        .inventory-heading-row .page-heading { flex: 0 0 auto; margin: 0; }
        .inventory-heading-main { display: flex; min-width: 0; flex: 1; align-items: center; gap: 20px; }

        .kicker {
            margin: 0 0 8px;
            color: var(--blue);
            font-size: 10px;
            font-weight: 750;
            letter-spacing: .14em;
            text-transform: uppercase;
        }

        h1 {
            margin: 0;
            color: var(--navy);
            font-size: clamp(26px, 3vw, 34px);
            letter-spacing: -.04em;
        }

        .intro { margin: 9px 0 0; color: var(--muted); font-size: 14px; line-height: 1.6; }

        .view-panel[hidden] { display: none; }

        .active-branch-card {
            display: flex;
            min-height: 142px;
            align-items: center;
            gap: 20px;
            margin-bottom: 22px;
            padding: 26px 30px;
            overflow: hidden;
            border: 1px solid rgb(20 90 168 / 18%);
            border-left: 5px solid var(--accent-red);
            border-radius: 10px;
            background: linear-gradient(115deg, #eaf4fb 0%, var(--paper) 78%);
            box-shadow: 0 8px 24px rgb(16 43 76 / 6%);
        }

        .active-branch-icon {
            display: grid;
            width: 58px;
            height: 58px;
            flex: 0 0 58px;
            place-items: center;
            border-radius: 12px;
            background: var(--blue);
            color: #fff;
        }

        .active-branch-logo {
            width: 58px;
            height: 58px;
            flex: 0 0 58px;
            padding: 3px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #fff;
            object-fit: contain;
        }

        .active-branch-icon svg { width: 30px; height: 30px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.7; }
        .active-branch-label { margin: 0 0 6px; color: var(--blue); font-size: 11px; font-weight: 750; letter-spacing: .14em; text-transform: uppercase; }
        .active-branch-name { margin: 0; color: var(--navy); font-size: clamp(26px, 4vw, 40px); font-weight: 750; letter-spacing: -.04em; line-height: 1.12; overflow-wrap: anywhere; }
        .active-branch-description { margin: 7px 0 0; color: var(--muted); font-size: 13px; }

        .stat-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 22px;
        }

        .stat-grid--three {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .inventory-heading-row .inventory-summary-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
            flex: 1;
            max-width: 590px;
            gap: 8px;
            margin: 0;
        }
        .inventory-summary-grid .stat-card { min-width: 0; padding: 9px 12px; box-shadow: none; }
        .inventory-summary-grid .stat-label { display: block; overflow: hidden; margin-bottom: 4px; font-size: 11px; text-overflow: ellipsis; white-space: nowrap; }
        .inventory-summary-grid .stat-number { display: block; font-size: 21px; line-height: 1.15; }
        .inventory-summary-grid .inventory-summary-card { border-left: 3px solid var(--summary-accent); background: var(--summary-surface); }
        .inventory-summary-grid .inventory-summary-card .stat-number { color: var(--summary-accent); }
        .inventory-summary-card--items { --summary-accent: #2878bd; --summary-surface: #edf6ff; }
        .inventory-summary-card--units { --summary-accent: #25845c; --summary-surface: #edf8f2; }
        .inventory-summary-card--low-stock { --summary-accent: #d93036; --summary-surface: #fff1ef; }
        button.inventory-summary-card { width: 100%; cursor: pointer; font: inherit; text-align: left; }
        button.inventory-summary-card:hover { border-color: var(--summary-accent); }
        button.inventory-summary-card:focus-visible { outline: 3px solid var(--summary-accent); outline-offset: 2px; }
        button.inventory-summary-card[aria-pressed="true"] { box-shadow: 0 0 0 2px var(--summary-accent); }

        .stat-card, .content-card {
            border: 1px solid var(--line);
            border-radius: 10px;
            background: var(--paper);
            box-shadow: 0 8px 24px rgb(16 43 76 / 5%);
        }

        .stat-card { padding: 18px; }
        .stat-label { margin: 0 0 12px; color: var(--muted); font-size: 12px; }
        .stat-number { margin: 0; color: var(--navy); font-size: 28px; font-weight: 750; letter-spacing: -.04em; }
        .content-card { margin-bottom: 20px; padding: 22px; }
        .card-heading { margin: 0 0 5px; color: var(--navy); font-size: 17px; }
        .card-description { margin: 0 0 18px; color: var(--muted); font-size: 13px; line-height: 1.55; }

        .account-settings-layout { display: grid; min-height: 480px; grid-template-columns: minmax(220px, 28%) minmax(0, 1fr); overflow: hidden; border: 1px solid var(--line); border-radius: 14px; background: var(--paper); }
        .account-settings-sidebar { padding: 30px 18px; border-right: 1px solid var(--line); background: var(--paper); }
        .account-settings-eyebrow { margin: 0 10px 6px; color: var(--blue); font-size: 10px; font-weight: 750; letter-spacing: .13em; }
        .account-settings-sidebar-title { margin: 0 10px 20px; color: var(--navy); font-size: 23px; }
        .account-settings-nav { display: grid; gap: 5px; }
        .account-settings-nav-link { display: flex; min-height: 54px; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 9px; color: var(--ink); font-size: 13px; font-weight: 650; text-decoration: none; }
        .account-settings-nav-link:hover { background: var(--canvas); }
        .account-settings-nav-link[aria-current="page"] { background: var(--canvas); color: var(--blue); box-shadow: inset 3px 0 0 var(--blue); }
        .account-settings-nav-link:focus-visible { outline: 3px solid var(--blue); outline-offset: 2px; }
        .account-settings-nav-link svg { width: 21px; height: 21px; flex: 0 0 21px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .account-settings-main { min-width: 0; padding: clamp(24px, 4vw, 46px); }
        .account-settings-main > h2 { margin: 0 0 28px; color: var(--navy); font-size: 26px; }
        .account-settings-section-heading { margin: 0 0 15px; }
        .account-settings-section-heading h3 { margin: 0 0 5px; color: var(--ink); font-size: 17px; }
        .account-settings-section-heading p { margin: 0; color: var(--muted); font-size: 13px; line-height: 1.5; }
        .account-security-list { overflow: hidden; border: 1px solid var(--line); border-radius: 10px; background: var(--paper); }
        .account-security-item + .account-security-item { border-top: 1px solid var(--line); }
        .account-security-item > summary { display: flex; min-height: 62px; align-items: center; justify-content: space-between; gap: 18px; padding: 12px 16px; color: var(--ink); text-align: left; }
        .account-security-item > summary { cursor: pointer; list-style: none; }
        .account-security-item > summary::-webkit-details-marker { display: none; }
        .account-security-item > summary:hover { background: var(--canvas); }
        .account-security-item > summary:focus-visible { outline: 3px solid var(--blue); outline-offset: -3px; }
        .account-security-item > summary > span:first-child { display: grid; gap: 4px; }
        .account-security-item > summary strong { font-size: 14px; }
        .account-security-item > summary small { color: var(--muted); font-size: 12px; line-height: 1.4; }
        .account-security-chevron { width: 19px; height: 19px; flex: 0 0 19px; fill: none; stroke: var(--muted); stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; transition: transform .18s ease; }
        .account-security-item[open] > summary .account-security-chevron { transform: rotate(90deg); }
        .account-security-body { padding: 4px 16px 18px; border-top: 1px solid var(--line); }
        .account-security-body .account-details-grid { margin-top: 14px; }
        .account-security-body .field { margin-top: 13px; }
        .account-security-body .dialog-actions { justify-content: flex-start; }
        .account-security-body .primary-button { margin-top: 0; }
        .branch-assignment-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 14px 0 8px; }
        .branch-assignment-heading label { margin: 0; }
        .select-all-branches { min-height: 30px; padding: 0 10px; font-size: 11px; }
        .branch-assignment-list { display: grid; max-height: 150px; gap: 3px; overflow-y: auto; padding: 6px; border: 1px solid var(--line); border-radius: 7px; background: var(--canvas); }
        .branch-assignment-option { display: flex; min-width: 0; align-items: center; gap: 9px; margin: 0; padding: 8px 9px; border-radius: 5px; color: var(--ink); cursor: pointer; font-size: 12px; font-weight: 500; line-height: 1.4; }
        .branch-assignment-option:hover { background: var(--paper); }
        .branch-assignment-option input { width: 16px; height: 16px; flex: 0 0 16px; margin: 0; accent-color: var(--blue); }
        .branch-assignment-option input:focus-visible { outline: 3px solid rgb(12 84 138 / 24%); outline-offset: 2px; }
        .branch-assignment-option span { overflow-wrap: anywhere; }
        .account-details-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin: 0 0 20px; }
        .account-detail { min-width: 0; padding: 14px 15px; border: 1px solid var(--line); border-radius: 7px; background: var(--canvas); }
        .account-detail dt { margin-bottom: 6px; color: var(--muted); font-size: 11px; font-weight: 700; }
        .account-detail dd { overflow-wrap: anywhere; margin: 0; color: var(--ink); font-size: 13px; font-weight: 650; }
        .account-details-actions { display: flex; justify-content: flex-end; margin: -4px 0 14px; }
        #profile-details-form[hidden] { display: none !important; }

        .section-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(280px, .7fr); gap: 18px; align-items: start; }
        .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 14px; }
        .stock-in-mode-panel { min-width: 0; margin: 0; padding: 0; border: 0; }
        .stock-in-mode-panel[hidden] { display: none; }
        .transfer-detail-fields { min-width: 0; margin: 0; padding: 0; border: 0; }
        .transfer-detail-fields[hidden] { display: none; }
        .stock-in-source-options { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
        .stock-in-source-heading { display: block; margin: 14px 0 7px; color: var(--ink); font-size: 12px; font-weight: 650; }
        .stock-in-source-button { min-height: 40px; padding: 0 13px; border: 1px solid var(--line); border-radius: 6px; background: var(--paper); color: var(--ink); cursor: pointer; font-size: 13px; font-weight: 650; }
        .stock-in-source-button[aria-pressed="true"] { border-color: var(--blue); background: var(--blue); color: #fff; }
        .stock-in-source-button:focus-visible { outline: 3px solid rgb(12 84 138 / 24%); outline-offset: 2px; }
        .stock-in-source-button:disabled { cursor: not-allowed; opacity: .55; }
        .stock-in-source-button[aria-pressed="true"]:disabled { cursor: default; opacity: 1; }
        .transfer-available-label { display: block; margin: 14px 0 7px; color: var(--ink); font-size: 12px; font-weight: 650; }
        .transfer-readonly-field { display: flex; min-height: 42px; align-items: center; padding: 0 11px; border: 1px solid #d5e0ea; border-radius: 6px; background: #fff; color: var(--ink); font-size: 13px; font-weight: 650; }
        .transfer-destination-heading-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .transfer-destination-heading-row .stock-in-source-heading { margin: 14px 0 7px; }
        .transfer-change-destination-button {
            display: inline-flex;
            min-height: 34px;
            align-items: center;
            justify-content: center;
            gap: 7px;
            margin-top: 7px;
            padding: 0 11px;
            border: 1px solid #e3aa43;
            border-radius: 999px;
            background: #fff7e8;
            color: #7a4b00;
            cursor: pointer;
            font-size: 12px;
            font-weight: 750;
            white-space: nowrap;
            box-shadow: 0 2px 8px rgb(122 75 0 / 8%);
        }
        .transfer-change-destination-button[hidden] { display: none; }
        .transfer-change-destination-button:hover { border-color: #ca8a1a; background: #fff1cf; }
        .transfer-change-destination-button:focus-visible { outline: 3px solid rgb(202 138 26 / 24%); outline-offset: 2px; }
        .transfer-change-destination-button svg { width: 14px; height: 14px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 2; }
        [data-theme="dark"] .transfer-change-destination-button { border-color: #80622f; background: #352919; color: #f2c27a; box-shadow: none; }
        [data-theme="dark"] .transfer-change-destination-button:hover { border-color: #b58a42; background: #463720; }
        .stock-in-mode-button { min-height: 40px; padding: 0 13px; border: 1px solid var(--line); border-radius: 6px; background: var(--paper); color: var(--ink); cursor: pointer; font-size: 13px; font-weight: 650; }
        .stock-in-mode-button[aria-pressed="true"] { border-color: var(--blue); background: var(--blue); color: #fff; }
        .stock-in-mode-button:focus-visible { outline: 3px solid rgb(12 84 138 / 24%); outline-offset: 2px; }
        .stock-in-mode-button:disabled { cursor: not-allowed; opacity: .55; }
        .field { min-width: 0; }
        .field-full { grid-column: 1 / -1; }
        .no-expiry-option {
            display: inline-flex;
            min-height: 36px;
            align-items: center;
            gap: 9px;
            margin: 9px 0 0;
            padding: 6px 10px;
            border: 1px solid var(--line);
            border-radius: 7px;
            background: var(--canvas);
            color: var(--ink);
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.3;
        }
        .no-expiry-option:hover { border-color: var(--blue); background: var(--paper); }
        .no-expiry-option:focus-within { outline: 3px solid rgb(12 84 138 / 18%); outline-offset: 2px; }
        .no-expiry-option input[type="checkbox"] {
            width: 17px;
            height: 17px;
            flex: 0 0 17px;
            margin: 0;
            padding: 0;
            accent-color: var(--blue);
        }
        .sale-product-search-wrap { position: relative; }
        .stock-in-product-search-wrap { position: relative; }
        .stock-in-product-search-wrap:focus-within { z-index: 30; }
        .stock-in-product-dropdown { position: absolute; z-index: 30; top: calc(100% + 4px); right: 0; left: 0; display: flex; flex-direction: column; max-height: min(42vh, 300px); overflow: hidden; padding: 5px; border: 1px solid var(--line); border-radius: 8px; background: var(--paper); box-shadow: 0 12px 28px rgb(16 43 76 / 20%); }
        .stock-in-product-dropdown[hidden] { display: none; }
        .stock-in-batch-search-wrap { display: grid; flex: 0 0 auto; grid-template-columns: auto minmax(0, 1fr); gap: 9px; align-items: center; padding: 8px; border-bottom: 1px solid var(--line); background: var(--paper); }
        .stock-in-batch-search-label { color: var(--muted); font-size: 11px; font-weight: 700; white-space: nowrap; }
        .stock-in-batch-search { width: 100%; min-height: 38px; padding: 8px 10px; border: 1px solid var(--line); border-radius: 6px; background: var(--paper); color: var(--ink); font: inherit; font-size: 12px; }
        .stock-in-product-options { display: grid; flex: 1 1 auto; min-height: 0; gap: 3px; overflow-y: auto; }
        .stock-in-product-group { display: grid; gap: 4px; padding: 6px; border-bottom: 1px solid var(--line); }
        .stock-in-product-group-title { padding: 7px 8px; border-radius: 5px; background: var(--canvas); color: var(--navy); font-size: 12px; font-weight: 750; line-height: 1.4; overflow-wrap: anywhere; }
        .transfer-product-group { display: grid; gap: 4px; padding: 6px; border-bottom: 1px solid var(--line); }
        .transfer-batch-option { display: grid; grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr) minmax(0, .8fr); gap: 12px; align-items: start; }
        .transfer-batch-available { text-align: right; }
        @media (max-width: 520px) {
            .transfer-batch-option { grid-template-columns: minmax(0, 1fr); gap: 6px; }
            .transfer-batch-available { text-align: left; }
        }
        .stock-in-product-option { width: 100%; padding: 10px 12px; border: 0; border-radius: 6px; background: transparent; color: var(--ink); cursor: pointer; font: inherit; line-height: 1.4; overflow-wrap: anywhere; text-align: left; }
        .stock-in-batch-option { display: grid; gap: 4px; font-size: 12px; }
        .stock-in-batch-number { font-weight: 750; }
        .stock-in-batch-details { color: var(--muted); font-size: 11px; }
        .stock-in-add-batch-option { border: 1px dashed var(--blue); background: transparent; color: var(--blue); font-size: 12px; font-weight: 700; }
        .stock-in-add-batch-option:hover, .stock-in-add-batch-option.is-active { background: var(--canvas); }
        .stock-in-product-option:hover, .stock-in-product-option.is-active, .stock-in-product-option[aria-selected="true"] { background: var(--canvas); color: var(--blue); }
        .stock-in-product-option:focus-visible { outline: 2px solid var(--blue); outline-offset: -2px; }
        .stock-in-product-option:disabled { background: var(--canvas); color: var(--muted); cursor: not-allowed; opacity: .7; }
        .stock-in-review-view { margin-top: 18px; }
        .stock-in-review-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
        .stock-in-review-heading h3 { margin: 0 0 4px; color: var(--navy); font-size: 16px; }
        .stock-in-review-heading .card-description { margin: 0; }
        .stock-in-review-count { flex: 0 0 auto; padding: 5px 9px; border-radius: 999px; background: var(--canvas); color: var(--navy); font-size: 11px; font-weight: 700; }
        .stock-in-review-list { display: grid; gap: 10px; }
        .stock-in-review-item { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 14px; align-items: center; padding: 13px; border: 1px solid var(--line); border-radius: 8px; background: var(--canvas); }
        .stock-in-review-item-name { margin: 0 0 6px; color: var(--navy); font-size: 13px; font-weight: 750; overflow-wrap: anywhere; }
        .stock-in-review-item-details { display: flex; flex-wrap: wrap; gap: 5px 12px; color: var(--muted); font-size: 11px; }
        .stock-in-review-item-actions { display: flex; flex-wrap: wrap; gap: 7px; }
        .stock-in-review-item-actions button { min-height: 34px; padding: 0 10px; font-size: 11px; }
        .stock-in-compose-actions { flex-wrap: wrap; }
        .stock-in-compose-actions [hidden] { display: none; }
        .transfer-product-option-cell { display: grid; min-width: 0; gap: 3px; }
        .transfer-product-option-cell small { color: var(--muted); font-size: 10px; font-weight: 400; letter-spacing: .04em; line-height: 1.2; text-transform: uppercase; }
        .transfer-product-option-cell strong { color: inherit; font-size: 12px; font-weight: 400; line-height: 1.35; overflow-wrap: anywhere; }
        .stock-in-product-empty { margin: 0; padding: 10px 12px; color: var(--muted); font-size: 12px; }
        .sale-search-note, .sale-cart-empty, .sale-products-empty { margin-top: 12px; }
        .sale-search-results { position: absolute; z-index: 20; top: calc(100% + 4px); right: 0; left: 0; display: grid; max-height: min(55vh, 430px); grid-template-columns: repeat(auto-fill, minmax(min(100%, 155px), 1fr)); gap: 10px; overflow-x: hidden; overflow-y: auto; box-sizing: border-box; padding: 10px; border: 1px solid var(--line); border-radius: 8px; background: var(--paper); box-shadow: 0 12px 28px rgb(16 43 76 / 18%); }
        .sale-search-results[hidden] { display: none; }
        .sale-search-result { width: auto; border: 1px solid var(--line); border-radius: 8px; }
        .sale-search-result:hover, .sale-search-result:focus-visible { background: var(--canvas); outline: none; }
        .sale-search-result-meta { color: var(--muted); font-size: 11px; line-height: 1.4; }
        .sale-cart-wrap { min-height: 0; flex: 0 0 auto; max-height: 340px; margin-top: 0; overflow: auto; }
        .sale-category-tabs { display: flex; gap: 8px; overflow-x: auto; margin: 15px 0 12px; padding-bottom: 7px; border-bottom: 1px solid var(--line); }
        .sale-category-button { flex: 0 0 auto; padding: 9px 13px; border: 0; border-bottom: 3px solid transparent; background: transparent; color: var(--muted); cursor: pointer; font-size: 12px; font-weight: 750; text-transform: uppercase; }
        .sale-category-button[aria-pressed="true"] { border-bottom-color: var(--blue); color: var(--blue); }
        .sale-category-button:focus-visible, .sale-product-tile:focus-visible { outline: 3px solid var(--blue); outline-offset: 2px; }
        .sale-product-grid { display: grid; flex: 1; max-height: none; min-height: 100px; min-width: 0; grid-template-columns: repeat(auto-fill, minmax(min(100%, 155px), 1fr)); grid-auto-rows: minmax(160px, max-content); align-content: start; gap: 10px; overflow-x: hidden; overflow-y: auto; padding: 2px; }
        .sale-product-tile { display: flex; min-width: 0; min-height: 160px; flex-direction: column; gap: 8px; padding: 13px; border: 1px solid var(--line); border-radius: 8px; background: var(--paper); color: var(--ink); cursor: pointer; text-align: left; overflow-wrap: anywhere; }
        .sale-product-tile:hover, .sale-product-tile[aria-pressed="true"] { border-color: var(--blue); box-shadow: 0 0 0 1px var(--blue); }
        .sale-product-tile strong { color: var(--navy); font-size: 13px; line-height: 1.4; }
        .sale-product-tile span { color: var(--muted); font-size: 11px; line-height: 1.4; }
        .sale-product-tile .sale-product-tile-price { align-self: flex-start; margin-top: auto; color: var(--blue); font-size: 15px; font-weight: 800; }
        .sale-product-tile .sale-product-tile-added { color: #25845c; font-weight: 750; }
        .sale-product-tile--added .sale-product-tile-added { margin-top: auto; }
        .sale-product-tile--added .sale-product-tile-price { margin-top: 0; }
        .sale-cart-table { min-width: 620px; }
        .sale-cart-table input { width: 105px; height: 38px; }
        .sale-cart-product { display: grid; gap: 4px; }
        .sale-cart-product strong { color: var(--ink); }
        .sale-cart-product span { color: var(--muted); font-size: 11px; }
        .sale-empty-state { display: grid; min-height: 260px; flex: 1; align-content: center; justify-items: center; gap: 12px; padding: 24px; border: 1px dashed var(--line); border-radius: 12px; background: var(--canvas); color: var(--muted); text-align: center; }
        .sale-empty-state[hidden] { display: none; }
        .sale-empty-state-illustration { display: grid; width: 104px; height: 104px; place-items: center; border: 1px solid var(--line); border-radius: 50%; background: var(--paper); color: var(--blue); box-shadow: 0 0 0 9px var(--canvas), 0 0 0 10px var(--line); }
        .sale-empty-state-illustration svg { width: 44px; height: 44px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .sale-empty-state-title { color: var(--navy); font-size: 16px; font-weight: 750; }
        .sale-empty-state-caption { max-width: 32ch; color: var(--muted); font-size: 12px; line-height: 1.5; }
        .sale-remove-button { min-height: 32px; padding: 0 10px; border: 1px solid var(--line); border-radius: 5px; background: var(--paper); color: var(--accent-red); cursor: pointer; font-size: 11px; font-weight: 700; }
        .sale-remove-button:hover { border-color: var(--accent-red); }
        .sale-cart-total { color: var(--ink); font-size: 16px; font-weight: 750; }
        .sale-cart-total-amount { color: var(--navy); font-size: 22px; font-weight: 850; white-space: nowrap; }
        .sale-cart-error { margin: 10px 0 0; color: var(--accent-red); font-size: 12px; font-weight: 650; }
        .sale-payment-panel { display: grid; min-width: 0; grid-template-columns: minmax(0, .95fr) minmax(0, 1.05fr); gap: 12px 18px; margin-top: 0; padding: 16px; border: 1px solid var(--line); border-radius: 8px; background: var(--canvas); }
        .sale-payment-panel[hidden] { display: none; }
        .sale-payment-panel h3 { grid-column: 1 / -1; margin: 0; color: var(--navy); font-size: 15px; }
        .sale-payment-inputs { display: grid; min-width: 0; align-self: start; align-content: start; gap: 12px; padding: 14px; border: 1px solid var(--line); border-radius: 7px; background: var(--paper); }
        .sale-payment-inputs .field { min-width: 0; }
        .sale-payment-inputs label { margin: 0 0 7px; }
        .sale-discount-options { display: grid; min-width: 0; grid-column: 1 / -1; grid-template-columns: minmax(0, 1fr); gap: 12px; margin: 0; padding: 14px; border: 1px solid var(--line); border-radius: 7px; background: var(--paper); }
        .sale-discount-title { margin: 0; color: var(--navy); font-size: 13px; font-weight: 750; }
        .sale-discount-question { margin: 0; color: var(--muted); font-size: 12px; font-weight: 650; }
        .sale-discount-choices { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 150px), 1fr)); gap: 8px; }
        .sale-discount-choice { display: flex; min-width: 0; min-height: 42px; align-items: center; gap: 9px; margin: 0; padding: 9px 12px; border: 1px solid var(--line); border-radius: 7px; background: var(--canvas); color: var(--ink); cursor: pointer; font-size: 12px; font-weight: 700; }
        .sale-discount-choice.is-selected { border-color: var(--blue); box-shadow: 0 0 0 2px rgb(20 90 168 / 12%); }
        .sale-discount-choice:focus-within { outline: 2px solid var(--blue); outline-offset: 2px; }
        .sale-discount-choice input[type="radio"] { width: 18px; height: 18px; min-height: 18px; flex: 0 0 18px; margin: 0; padding: 0; accent-color: var(--blue); }
        .sale-discount-choice-copy { display: grid; gap: 2px; }
        .sale-discount-fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 190px), 1fr)); gap: 12px; }
        .sale-discount-fields[hidden] { display: none; }
        .sale-discount-application { display: grid; grid-column: 1 / -1; gap: 10px; margin: 0; padding: 14px; border: 1px solid var(--line); border-radius: 7px; background: var(--paper); }
        .sale-discount-application[hidden] { display: none; }
        .sale-discount-application-title { margin: 0; color: var(--navy); font-size: 12px; font-weight: 750; }
        .sale-discount-application-note { margin: 0; color: var(--muted); font-size: 11px; line-height: 1.45; }
        .sale-discount-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .sale-discount-actions button { min-height: 36px; margin: 0; padding: 0 12px; font-size: 11px; }
        .sale-discount-rows { display: grid; gap: 8px; }
        .sale-discount-row { display: grid; min-width: 0; grid-template-columns: minmax(0, 1.3fr) minmax(90px, .7fr) minmax(95px, .7fr) auto; gap: 9px; align-items: end; padding: 10px; border: 1px solid var(--line); border-radius: 7px; background: var(--canvas); }
        .sale-discount-row .field label { margin-top: 0; }
        .sale-discount-row .field input { min-height: 36px; }
        .sale-discount-applied { display: grid; min-height: 36px; align-content: center; color: var(--navy); font-size: 12px; font-weight: 750; }
        .sale-discount-remove { min-height: 36px; margin: 0; padding: 0 9px; font-size: 11px; }
        .sale-payment-fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 190px), 1fr)); gap: 12px; }
        .sale-payment-summary { display: grid; min-width: 0; grid-template-columns: repeat(2, minmax(0, 1fr)); align-content: start; gap: 8px; margin: 0; }
        .sale-payment-summary > div:last-child { grid-column: 1 / -1; }
        .sale-payment-summary div { min-width: 0; padding: 11px 12px; border: 1px solid var(--line); border-radius: 6px; background: var(--paper); }
        .sale-payment-summary dt { margin-bottom: 5px; color: var(--muted); font-size: 11px; font-weight: 700; }
        .sale-payment-summary dd { margin: 0; color: var(--navy); font-size: 15px; font-weight: 750; overflow-wrap: anywhere; }
        .sale-payment-summary > .sale-payment-cash { border-color: var(--cash-border); background: var(--cash-bg); }
        .sale-payment-summary > .sale-payment-cash dt, .sale-payment-summary > .sale-payment-cash dd { color: var(--cash-ink); }
        .sale-payment-summary > .sale-payment-change { border-color: var(--change-border); background: var(--change-bg); }
        .sale-payment-summary > .sale-payment-change dt, .sale-payment-summary > .sale-payment-change dd { color: var(--change-ink); }
        .sale-payment-summary > div:last-child dd { font-size: 22px; }
        .sale-payment-error { min-width: 0; grid-column: 1 / -1; margin: 0; color: var(--accent-red); font-size: 12px; font-weight: 650; line-height: 1.45; overflow-wrap: anywhere; }

        label { display: block; margin: 14px 0 7px; color: #35465a; font-size: 12px; font-weight: 650; }

        input, select {
            width: 100%;
            height: 42px;
            padding: 0 11px;
            border: 1px solid #d5e0ea;
            border-radius: 6px;
            outline: none;
            background: #fff;
            color: var(--ink);
            font-size: 13px;
        }

        input:focus, select:focus { border-color: var(--blue); box-shadow: 0 0 0 3px rgb(12 84 138 / 11%); }

        .primary-button {
            min-height: 43px;
            margin-top: 18px;
            padding: 0 17px;
            border: 0;
            border-radius: 6px;
            background: var(--accent-red);
            color: #fff;
            cursor: pointer;
            font-size: 13px;
            font-weight: 750;
        }

        .primary-button:hover { background: #c91622; }

        .add-account-button {
            min-height: 42px;
            flex: 0 0 auto;
            margin-top: 5px;
            padding: 0 16px;
            border: 0;
            border-radius: 6px;
            background: var(--accent-red);
            color: #fff;
            cursor: pointer;
            font-size: 13px;
            font-weight: 750;
        }

        .add-account-button:hover { background: #c91622; }

        .inventory-link { display: inline-flex; align-items: center; text-decoration: none; }

        .account-dialog {
            width: min(100% - 32px, 480px);
            max-height: min(90vh, 760px);
            overflow-y: auto;
            padding: 0;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: var(--paper);
            color: var(--ink);
            box-shadow: 0 24px 80px rgb(16 43 76 / 20%);
        }
        #stock-in-dialog { width: min(100% - 32px, 760px); max-height: min(94vh, 900px); }
        #stock-in-dialog .stock-in-product-dropdown { position: static; max-height: min(42vh, 320px); margin-top: 4px; }
        #transfer-dialog { width: min(100% - 32px, 760px); max-height: min(94vh, 900px); }
        #transfer-dialog .stock-in-product-dropdown { position: static; max-height: min(42vh, 320px); margin-top: 4px; }

        .sale-dialog {
            position: fixed;
            inset: 0;
            width: 100vw;
            height: 100vh;
            height: 100dvh;
            max-width: none;
            max-height: none;
            margin: 0;
            overflow: hidden;
            border: 0;
            border-radius: 0;
        }
        .sale-dialog .dialog-content {
            display: flex;
            flex-direction: column;
            box-sizing: border-box;
            width: 100%;
            height: 100%;
            overflow: hidden;
            overscroll-behavior: contain;
            padding: clamp(18px, 2.5vw, 36px);
        }
        .sale-dialog form { display: flex; flex: 1; min-height: 0; margin: 0; }
        .sale-pos-layout { display: grid; flex: 1; min-height: 0; grid-template-columns: minmax(0, 1fr) minmax(500px, .95fr); gap: 18px; }
        .sale-pos-layout.has-selected-items { grid-template-columns: minmax(300px, .8fr) minmax(620px, 1.2fr); }
        .sale-catalog-panel, .sale-checkout-panel { min-width: 0; min-height: 0; padding: 18px; border: 1px solid var(--line); border-radius: 12px; background: var(--paper); box-shadow: 0 8px 24px rgb(16 43 76 / 5%); }
        .sale-catalog-panel { display: flex; flex-direction: column; overflow: auto; }
        .sale-checkout-panel { display: flex; flex-direction: column; gap: 14px; overflow: auto; }
        .sale-checkout-heading { margin: 0; color: var(--navy); font-size: 17px; }
        .sale-catalog-panel .sale-product-search-wrap label { margin-top: 0; }
        .sale-catalog-panel .sale-search-note, .sale-catalog-panel .sale-cart-empty, .sale-catalog-panel .sale-products-empty { margin-top: 10px; }
        .sale-checkout-panel .sale-empty-state { margin: 0; }
        .sale-dialog .dialog-header { align-items: flex-start; justify-content: flex-start; gap: 14px; }
        .sale-dialog-back { flex: 0 0 auto; align-self: flex-start; margin: 0; }
        .sale-history-dialog { width: min(100% - 32px, 1200px); }
        .sale-history-dialog .dialog-content { padding: 25px; }
        .sale-history-date-controls { display: flex; align-items: flex-end; gap: 8px; margin-bottom: 8px; }
        .sale-history-date-field { margin: 0; }
        .sale-history-date-field label { margin: 0 0 6px; }
        .sale-history-date-picker { display: grid; width: 244px; grid-template-columns: 32px minmax(0, 1fr) 32px; align-items: center; gap: 2px; padding: 3px; border: 1px solid var(--line); border-radius: 8px; background: var(--canvas); }
        .sale-history-date-picker:focus-within { border-color: var(--blue); box-shadow: 0 0 0 3px rgb(12 84 138 / 11%); }
        .sale-history-date-picker button { display: grid; width: 30px; min-height: 30px; margin: 0; padding: 0; place-items: center; border: 0; border-radius: 5px; background: transparent; color: var(--muted); cursor: pointer; font-size: 15px; }
        .sale-history-date-picker button:hover:not(:disabled) { background: var(--paper); color: var(--navy); }
        .sale-history-date-picker button:disabled { cursor: not-allowed; opacity: .45; }
        .sale-history-date-input { width: 100%; height: 34px; min-width: 0; padding: 0 5px; border: 0; border-radius: 4px; background: transparent; font-size: 12px; box-shadow: none; }
        .sale-history-date-input:focus { border-color: transparent; box-shadow: none; }
        .sale-history-date-controls .sale-history-today { width: auto; min-width: 68px; min-height: 36px; margin: 0 0 1px; padding: 0 10px; font-size: 12px; }
        .sale-history-date-summary { min-height: 20px; margin: 0 0 12px; color: var(--muted); font-size: 12px; }
        .sale-history-error { margin: 0 0 12px; }
        .sale-history-search { margin: 0 0 14px; }
        .sale-history-search label { margin-top: 0; }
        .sale-history-no-results { margin: 12px 0 0; }
        .sale-history-table-wrap { max-height: min(60vh, 560px); overflow: auto; }
        .sale-history-table { min-width: 640px; }
        .branch-dialog { width: min(100% - 32px, 760px); }
        .branch-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 14px; margin-top: 20px; }
        .branch-card { min-width: 0; padding: 18px; border: 1px solid var(--line); border-radius: 9px; background: var(--canvas); }
        .branch-card-logo { display: grid; width: 38px; height: 38px; margin-bottom: 10px; place-items: center; border-radius: 9px; background: #eaf4fb; color: var(--blue); }
        .branch-card-logo { object-fit: contain; }
        .branch-card-address { display: flex; align-items: flex-start; gap: 5px; margin: 0 0 12px; color: var(--muted); font-size: 11px; line-height: 1.45; overflow-wrap: anywhere; }
        .branch-card-address svg { width: 14px; height: 14px; flex: 0 0 14px; margin-top: 1px; fill: none; stroke: var(--blue); stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .branch-card-name { margin: 0 0 6px; color: var(--navy); font-size: 15px; font-weight: 750; overflow-wrap: anywhere; }
        .branch-delete-dialog { width: min(100% - 32px, 480px); }
        .branch-delete-warning { margin: 14px 0 0; padding: 12px; border: 1px solid #f3c3c6; border-radius: 6px; background: #fff3f3; color: #9f1d27; font-size: 12px; line-height: 1.5; }
        .branch-delete-confirm { min-height: 42px; padding: 0 15px; border: 1px solid var(--accent-red); border-radius: 6px; background: var(--accent-red); color: #fff; cursor: pointer; font-size: 13px; font-weight: 700; }
        .branch-delete-confirm:hover { background: #bd1823; }
        .branch-delete-confirm:focus-visible { outline: 3px solid #39a9dc; outline-offset: 3px; }
        .branch-card-meta { margin: 0; color: var(--muted); font-size: 12px; }
        .branch-card-actions { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 8px; margin-top: 16px; }
        .branch-edit-dialog { width: min(100% - 32px, 520px); }
        .branch-edit-form { margin-top: 8px; }
        .branch-edit-form input { height: 42px; }
        .branch-logo-upload {
            position: relative;
            display: flex;
            min-height: 48px;
            align-items: center;
            gap: 12px;
            margin: 0;
            padding: 6px 9px;
            border: 1px solid #d5e0ea;
            border-radius: 6px;
            background: var(--paper);
            color: var(--ink);
            cursor: pointer;
        }
        .branch-logo-upload:focus-within { outline: 3px solid rgb(20 90 168 / 18%); border-color: var(--blue); }
        .branch-logo-upload-action { display: inline-flex; min-height: 34px; flex: 0 0 auto; align-items: center; padding: 0 11px; border: 1px solid var(--line); border-radius: 5px; background: var(--canvas); color: var(--ink); font-size: 12px; font-weight: 700; }
        .branch-logo-upload-name { min-width: 0; overflow: hidden; color: var(--muted); font-size: 12px; text-overflow: ellipsis; white-space: nowrap; }
        .branch-logo-file { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); clip-path: inset(50%); white-space: nowrap; }
        .branch-logo-preview { position: relative; width: 132px; height: 132px; margin-top: 12px; padding: 6px; border: 1px solid var(--line); border-radius: 8px; background: var(--canvas); }
        .branch-logo-preview[hidden] { display: none; }
        .branch-logo-preview img { display: block; width: 118px; height: 118px; border-radius: 5px; background: #fff; object-fit: contain; }
        .branch-logo-preview-remove { position: absolute; top: 2px; right: 2px; display: grid; width: 28px; height: 28px; place-items: center; border: 1px solid #d5e0ea; border-radius: 50%; background: #fff; color: #bd1823; cursor: pointer; font-size: 19px; font-weight: 700; line-height: 1; }
        .branch-logo-preview-remove:hover { background: #fff0f0; }
        .branch-logo-preview-remove:focus-visible { outline: 3px solid var(--accent-red); outline-offset: 2px; }
        .branch-create-form { margin-top: 8px; }
        .branch-dialog-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 12px; }
        .branch-dialog-actions .primary-button { margin-top: 0; }
        .branch-dialog-header-actions { display: flex; align-items: flex-start; gap: 10px; }

        .account-dialog::backdrop { background: rgb(16 43 76 / 48%); }

        .dialog-content { padding: 25px; }

        .dialog-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 4px;
        }

        .dialog-close {
            display: grid;
            width: 34px;
            height: 34px;
            flex: 0 0 34px;
            place-items: center;
            border: 1px solid var(--line);
            border-radius: 6px;
            background: #fff;
            color: var(--muted);
            cursor: pointer;
            font-size: 20px;
            line-height: 1;
        }

        .dialog-close:hover { background: var(--canvas); color: var(--navy); }

        .dialog-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }

        .secondary-button {
            min-height: 42px;
            padding: 0 15px;
            border: 1px solid var(--line);
            border-radius: 6px;
            background: #fff;
            color: #435367;
            cursor: pointer;
            font-size: 13px;
            font-weight: 650;
        }

        .dialog-actions .primary-button { margin-top: 0; }

        .notice { margin: 0 0 16px; padding: 11px 13px; border: 1px solid #f3c3c6; border-radius: 6px; background: #fff3f3; color: #9f1d27; font-size: 13px; line-height: 1.5; }
        .notice.success { background: #e7f5eb; color: #25643a; }
        .notice--flash {
            position: fixed;
            top: 82px;
            left: calc(var(--sidebar-width) + 32px);
            z-index: 50;
            display: flex;
            width: min(1260px, calc(100vw - var(--sidebar-width) - 64px));
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin: 0 auto;
            box-shadow: 0 8px 24px rgb(0 0 0 / 24%);
        }
        .notice-dismiss {
            display: grid;
            width: 26px;
            height: 26px;
            flex: 0 0 26px;
            place-items: center;
            padding: 0;
            border: 0;
            border-radius: 5px;
            background: transparent;
            color: inherit;
            cursor: pointer;
            font-size: 19px;
            line-height: 1;
        }
        .notice-dismiss:hover { background: rgb(0 0 0 / 8%); }
        .notice-dismiss:focus-visible { outline: 2px solid currentColor; outline-offset: 2px; }
        .app-shell.sidebar-hidden .content > .notice--flash { left: 32px; width: min(1260px, calc(100vw - 64px)); }
        .error-list { margin: 0 0 16px; padding-left: 20px; color: #a12b25; font-size: 12px; }
        .table-wrap { overflow-x: auto; }
        .inventory-table-wrap { overflow-x: visible; }
        .inventory-table-wrap thead th { position: sticky; top: 138px; z-index: 2; background: var(--paper); }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        .activity-log-table-wrap { margin-top: 16px; -webkit-overflow-scrolling: touch; overscroll-behavior-x: contain; }
        .activity-log-table-wrap:focus-visible { outline: 2px solid var(--blue); outline-offset: 3px; }
        .activity-log-table { min-width: 0; table-layout: fixed; }
        .activity-log-table th:nth-child(1), .activity-log-table td:nth-child(1) { width: 13%; }
        .activity-log-table th:nth-child(2), .activity-log-table td:nth-child(2) { width: 16%; }
        .activity-log-table th:nth-child(3), .activity-log-table td:nth-child(3) { width: 19%; }
        .activity-log-table th:nth-child(4), .activity-log-table td:nth-child(4) { width: 14%; }
        .activity-log-table th:nth-child(5), .activity-log-table td:nth-child(5) { width: 38%; }
        .activity-log-table td { padding: 12px 10px; color: var(--ink); vertical-align: top; border-bottom-color: var(--line); overflow-wrap: anywhere; }
        .activity-log-time { display: grid; gap: 3px; white-space: nowrap; }
        .activity-log-actor { overflow-wrap: anywhere; }
        .activity-log-event { display: inline-flex; max-width: 100%; padding: 5px 8px; border: 1px solid var(--line); border-radius: 999px; background: var(--canvas); color: var(--blue); font-size: 11px; font-weight: 650; }
        .activity-log-target { display: grid; gap: 4px; }
        .activity-log-target-id { color: var(--muted); font-size: 11px; }
        .audit-details { display: grid; grid-template-columns: repeat(auto-fit, minmax(145px, 1fr)); gap: 7px; margin: 0; }
        .audit-details > div { min-width: 0; padding: 7px 9px; border: 1px solid var(--line); border-radius: 7px; background: var(--canvas); }
        .audit-details dt { color: var(--muted); font-size: 10px; font-weight: 700; }
        .audit-details dd { margin: 3px 0 0; color: var(--ink); font-size: 12px; font-weight: 600; overflow-wrap: anywhere; }
        .activity-log-empty, .activity-log-raw-details { color: var(--muted); font-size: 12px; }
        .activity-log-raw-details { margin: 0; white-space: pre-wrap; overflow-wrap: anywhere; }
        .activity-log-details { display: grid; gap: 10px; }
        .activity-log-details summary { display: inline-flex; width: fit-content; min-height: 34px; align-items: center; padding: 6px 10px; border: 1px solid var(--line); border-radius: 6px; background: var(--canvas); color: var(--blue); cursor: pointer; font-size: 11px; font-weight: 700; list-style: none; }
        .activity-log-details summary::-webkit-details-marker { display: none; }
        .activity-log-details summary:focus-visible { outline: 2px solid var(--blue); outline-offset: 2px; }
        .activity-log-view-link { display: inline-flex; margin-top: 9px; padding: 7px 10px; border: 1px solid var(--blue); border-radius: 6px; background: var(--paper); color: var(--blue); font-size: 11px; font-weight: 700; text-decoration: none; }
        .activity-log-view-link:hover { background: var(--canvas); }
        .activity-log-view-link:focus-visible { outline: 2px solid var(--blue); outline-offset: 2px; }
        .inventory-table { width: 100%; min-width: 0; table-layout: fixed; }
        .inventory-table th, .inventory-table td { padding: 8px 5px; font-size: 10px; line-height: 1.3; overflow-wrap: anywhere; }
        .inventory-table tr.inventory-row--low-stock > td { background: #fff1ef; }
        .inventory-table tr.inventory-row--low-stock > td:first-child { border-left: 4px solid #d93036; }
        .inventory-table th:nth-child(1), .inventory-table td:nth-child(1) { width: 5%; }
        .inventory-table th:nth-child(2), .inventory-table td:nth-child(2) { width: 11%; }
        .inventory-table th:nth-child(3), .inventory-table td:nth-child(3) { width: 10%; }
        .inventory-table th:nth-child(4), .inventory-table td:nth-child(4) { width: 10%; }
        .inventory-table th:nth-child(5), .inventory-table td:nth-child(5) { width: 7%; }
        .inventory-table th:nth-child(6), .inventory-table td:nth-child(6) { width: 10%; }
        .inventory-table th:nth-child(7), .inventory-table td:nth-child(7) { width: 8%; }
        .inventory-table th:nth-child(8), .inventory-table td:nth-child(8) { width: 10%; }
        .inventory-table th:nth-child(9), .inventory-table td:nth-child(9) { width: 8%; }
        .inventory-table th:nth-child(10), .inventory-table td:nth-child(10) { width: 6%; }
        .inventory-table th:nth-child(11), .inventory-table td:nth-child(11) { width: 7%; }
        .inventory-table th:nth-child(12), .inventory-table td:nth-child(12) { width: 8%; }
        .inventory-table--actions th:nth-child(1), .inventory-table--actions td:nth-child(1) { width: 4%; }
        .inventory-table--actions th:nth-child(2), .inventory-table--actions td:nth-child(2) { width: 9%; }
        .inventory-table--actions th:nth-child(3), .inventory-table--actions td:nth-child(3) { width: 8%; }
        .inventory-table--actions th:nth-child(4), .inventory-table--actions td:nth-child(4) { width: 8%; }
        .inventory-table--actions th:nth-child(5), .inventory-table--actions td:nth-child(5) { width: 7%; }
        .inventory-table--actions th:nth-child(6), .inventory-table--actions td:nth-child(6) { width: 7%; }
        .inventory-table--actions th:nth-child(7), .inventory-table--actions td:nth-child(7) { width: 7%; }
        .inventory-table--actions th:nth-child(8), .inventory-table--actions td:nth-child(8) { width: 8%; }
        .inventory-table--actions th:nth-child(9), .inventory-table--actions td:nth-child(9) { width: 7%; }
        .inventory-table--actions th:nth-child(10), .inventory-table--actions td:nth-child(10) { width: 5%; }
        .inventory-table--actions th:nth-child(11), .inventory-table--actions td:nth-child(11) { width: 6%; }
        .inventory-table--actions th:nth-child(12), .inventory-table--actions td:nth-child(12) { width: 6%; }
        .inventory-table--actions th:nth-child(13), .inventory-table--actions td:nth-child(13) { width: 18%; }
        .inventory-row-actions { display: flex; width: 100%; align-items: center; gap: 7px; white-space: nowrap; }
        .inventory-row-actions > .duplicate-inventory-button, .inventory-row-actions > .edit-inventory-button, .inventory-row-actions > form { min-width: 0; flex: 1 1 0; }
        .inventory-row-actions form { margin: 0; }
        .inventory-row-actions .account-action { width: 100%; min-height: 32px; padding: 0 6px; font-size: 10px; }
        .inventory-edit-image-preview { display: block; width: 84px; height: 84px; border: 1px solid var(--line); border-radius: 8px; object-fit: cover; }
        .inventory-image-cell { display: grid; width: 52px; height: 52px; place-items: center; }
        .inventory-thumbnail, .inventory-image-initial { display: grid; width: 52px; height: 52px; place-items: center; border: 1px solid var(--line); border-radius: 50%; object-fit: cover; }
        .inventory-image-initial { background: var(--canvas); color: var(--blue); font-size: 21px; font-weight: 750; }
        .inventory-image-picker { position: relative; display: flex; min-height: 46px; align-items: center; gap: 10px; margin: 0; padding: 0 12px; overflow: hidden; border: 1px dashed var(--line); border-radius: 7px; background: var(--canvas); color: var(--blue); cursor: pointer; font-size: 12px; font-weight: 700; }
        .inventory-image-picker svg { width: 18px; height: 18px; flex: 0 0 18px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .inventory-image-picker input { position: absolute; inset: 0; width: 100%; height: 100%; padding: 0; border: 0; opacity: 0; cursor: pointer; }
        .inventory-image-picker:focus-within { outline: 2px solid var(--blue); outline-offset: 2px; }
        .inventory-image-filename { min-width: 0; margin-left: auto; overflow: hidden; color: var(--muted); font-size: 11px; font-weight: 400; text-overflow: ellipsis; white-space: nowrap; }
        .inventory-upload-preview-wrap { position: relative; width: 104px; margin-top: 12px; }
        .inventory-upload-preview-wrap[hidden] { display: none; }
        .inventory-upload-preview { display: block; width: 104px; height: 104px; border: 1px solid var(--line); border-radius: 8px; object-fit: cover; }
        .inventory-upload-preview-remove { position: absolute; top: -8px; right: -8px; display: grid; width: 27px; height: 27px; place-items: center; padding: 0; border: 2px solid var(--paper); border-radius: 50%; background: var(--accent-red); color: #fff; cursor: pointer; font-size: 18px; font-weight: 700; line-height: 1; box-shadow: 0 2px 6px rgb(0 0 0 / 22%); }
        .inventory-upload-preview-remove:hover { background: #bd1823; }
        .inventory-upload-preview-remove:focus-visible { outline: 2px solid var(--blue); outline-offset: 2px; }
        .sales-pie-layout { display: grid; grid-template-columns: minmax(220px, 320px) minmax(240px, 1fr); align-items: center; gap: clamp(24px, 5vw, 56px); max-width: 860px; margin: 12px auto 0; }
        .sales-pie-chart { display: block; width: min(100%, 300px); height: auto; margin: auto; }
        .sales-pie-slice { stroke: var(--paper); stroke-width: 2; }
        .sales-pie-empty { fill: #dce5ef; }
        .sales-pie-legend { display: grid; gap: 12px; margin: 0; padding: 0; list-style: none; }
        .sales-pie-legend-item { display: grid; grid-template-columns: 12px minmax(0, 1fr) auto; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px solid var(--line); }
        .sales-pie-swatch { width: 12px; height: 12px; border-radius: 3px; background: var(--slice-color); }
        .sales-pie-category { color: var(--ink); font-size: 13px; font-weight: 700; }
        .sales-pie-amount { display: block; margin-top: 3px; color: var(--muted); font-size: 11px; }
        .sales-pie-percentage { color: var(--navy); font-size: 15px; font-weight: 750; }
        .sales-category-breakdown { margin-top: 24px; }
        .sales-category-breakdown .card-description { margin-bottom: 14px; }
        .inventory-category-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
        .inventory-category-card { position: relative; min-width: 0; padding: 15px; overflow: hidden; border: 1px solid var(--line); border-radius: 11px; background: var(--paper); }
        .inventory-category-card::before { position: absolute; inset: 0 0 auto; height: 3px; background: var(--category-accent); content: ""; }
        .inventory-category-card--generics { --category-accent: #2878bd; }
        .inventory-category-card--branded { --category-accent: #df5361; }
        .inventory-category-card--galenicals { --category-accent: #31a27c; }
        .inventory-category-card--grocery { --category-accent: #d89020; }
        .inventory-category-heading { display: flex; align-items: center; gap: 8px; margin: 0 0 14px; color: var(--ink); font-size: 13px; font-weight: 750; }
        .inventory-category-dot { width: 9px; height: 9px; flex: 0 0 9px; border-radius: 50%; background: var(--category-accent); }
        .inventory-category-stock { display: flex; align-items: baseline; gap: 6px; margin-bottom: 13px; }
        .inventory-category-stock strong { color: var(--navy); font-size: 23px; line-height: 1; }
        .inventory-category-stock span { color: var(--muted); font-size: 11px; }
        .inventory-category-values { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; padding-top: 11px; border-top: 1px solid var(--line); }
        .inventory-category-value { min-width: 0; }
        .inventory-category-value span { display: block; margin-bottom: 4px; color: var(--muted); font-size: 10px; }
        .inventory-category-value strong { color: var(--ink); font-size: 12px; font-weight: 700; overflow-wrap: anywhere; }
        .inventory-category-profit { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 12px; padding: 9px 10px; border-radius: 7px; background: var(--canvas); }
        .inventory-category-profit span { color: var(--muted); font-size: 10px; }
        .inventory-category-profit strong { color: var(--category-accent); font-size: 13px; }
        .inventory-category-total { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-top: 12px; padding: 14px 15px; border: 1px solid var(--line); border-radius: 10px; background: var(--canvas); }
        .inventory-category-total-item span { display: block; margin-bottom: 5px; color: var(--muted); font-size: 10px; }
        .inventory-category-total-item strong { color: var(--ink); font-size: 13px; font-weight: 750; overflow-wrap: anywhere; }
        .inventory-category-total-item--profit strong { color: #218250; }
        .dashboard-stock-value { margin-bottom: 16px; padding: 20px; border: 1px solid var(--line); border-radius: 12px; background: linear-gradient(120deg, #edf7fc 0%, var(--paper) 62%); }
        .dashboard-stock-value-header { display: flex; align-items: center; justify-content: space-between; gap: 14px; }
        .dashboard-stock-value-title { margin: 0; color: var(--navy); font-size: 17px; }
        .dashboard-stock-value-description { margin: 5px 0 0; color: var(--muted); font-size: 11px; line-height: 1.5; }
        .dashboard-report-button {
            display: inline-flex;
            min-height: 40px;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin: 0;
            padding: 0 14px;
            border: 1px solid var(--accent-red);
            border-radius: 7px;
            background: var(--accent-red);
            color: #fff;
            text-decoration: none;
            font-size: 12px;
            font-weight: 750;
            line-height: 1;
            box-shadow: 0 5px 14px rgb(223 32 43 / 16%);
            transition: background 140ms ease, border-color 140ms ease, box-shadow 140ms ease, transform 140ms ease;
        }
        .dashboard-report-button svg {
            width: 15px;
            height: 15px;
            fill: none;
            stroke: currentColor;
            stroke-linecap: round;
            stroke-linejoin: round;
            stroke-width: 2;
        }
        .dashboard-report-button:hover {
            border-color: #c91622;
            background: #c91622;
            box-shadow: 0 7px 18px rgb(223 32 43 / 22%);
            transform: translateY(-1px);
        }
        .dashboard-report-button:focus-visible {
            outline: 3px solid rgb(20 90 168 / 28%);
            outline-offset: 3px;
        }
        .dashboard-stock-value-metrics { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-top: 16px; }
        .dashboard-stock-value-metric { min-width: 0; padding: 12px 14px; border: 1px solid var(--line); border-radius: 9px; background: var(--paper); }
        .dashboard-stock-value-metric span { display: block; margin-bottom: 5px; color: var(--muted); font-size: 10px; }
        .dashboard-stock-value-metric strong { color: var(--ink); font-size: clamp(15px, 2vw, 19px); overflow-wrap: anywhere; }
        .dashboard-stock-value-metric--profit strong { color: #218250; }
        .dashboard-stock-value-categories { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin-top: 10px; }
        .dashboard-stock-value-category { display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 8px; padding: 9px 10px; border-radius: 7px; background: var(--canvas); color: var(--muted); font-size: 11px; }
        .dashboard-stock-value-category strong { color: var(--ink); font-size: 11px; }
        .supplier-page { margin: -34px -32px -48px; padding: 22px 24px; background: var(--canvas); color: var(--ink); }
        .supplier-page-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 14px; }
        .supplier-page h1 { color: var(--navy); font-size: clamp(22px, 2.5vw, 28px); }
        .supplier-eyebrow { margin: 0 0 7px; color: var(--blue); font-size: 10px; font-weight: 750; letter-spacing: .14em; text-transform: uppercase; }
        .supplier-page-description { margin: 5px 0 0; color: var(--muted); font-size: 12px; line-height: 1.45; }
        .supplier-card-list { display: grid; gap: 11px; }
        .supplier-card { min-width: 0; padding: 11px 14px; border: 1px solid var(--line); border-radius: 12px; background: var(--paper); }
        .supplier-card-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
        .supplier-card-identity { min-width: 0; }
        .supplier-card-identity h2 { margin: 1px 0 0; color: var(--navy); font-size: 16px; font-weight: 700; line-height: 1.25; overflow-wrap: anywhere; }
        .supplier-card-identity p { margin: 4px 0 0; color: var(--ink); font-size: 12px; }
        .supplier-status { flex: 0 0 auto; padding: 3px 8px; border-radius: 999px; background: #e7f5eb; color: #176b3a; font-size: 11px; font-weight: 650; }
        .supplier-status--inactive { background: #fff0f0; color: #bd1823; }
        .supplier-latest-file { position: relative; display: flex; min-height: 36px; align-items: center; gap: 10px; margin: 5px 0 8px; padding: 0 2px; }
        .supplier-file-icon { display: grid; width: 20px; height: 25px; flex: 0 0 20px; place-items: center; border-radius: 4px; color: #fff; font-size: 7px; font-weight: 850; }
        .supplier-file-icon--pdf { background: #f04444; }
        .supplier-file-icon--excel { background: #16834b; }
        .supplier-file-copy { display: grid; min-width: 0; gap: 2px; }
        .supplier-file-copy strong { color: var(--ink); font-size: 14px; font-weight: 650; line-height: 1.25; overflow-wrap: anywhere; }
        .supplier-file-copy span { color: var(--muted); font-size: 12px; line-height: 1.3; }
        .supplier-no-file { color: var(--muted); font-size: 12px; }
        .supplier-file-menu { position: relative; flex: 0 0 auto; margin-left: auto; }
        .supplier-file-menu summary { display: grid; width: 34px; height: 36px; place-items: center; border-radius: 6px; color: var(--ink); cursor: pointer; list-style: none; }
        .supplier-file-menu summary::-webkit-details-marker { display: none; }
        .supplier-file-menu summary:hover, .supplier-file-menu[open] summary { background: var(--canvas); }
        .supplier-file-menu summary:focus-visible { outline: 2px solid var(--blue); outline-offset: 2px; }
        .supplier-file-menu summary svg { width: 18px; height: 18px; fill: currentColor; }
        .supplier-file-menu-popover { position: absolute; top: calc(100% + 4px); right: 0; z-index: 8; display: grid; min-width: 150px; gap: 2px; padding: 5px; border: 1px solid var(--line); border-radius: 8px; background: var(--paper); box-shadow: 0 12px 30px rgb(0 0 0 / 18%); }
        .supplier-file-menu-popover a, .supplier-file-menu-popover label, .supplier-file-menu-popover button { display: block; width: 100%; padding: 9px 10px; border: 0; border-radius: 5px; background: transparent; color: var(--ink); cursor: pointer; font-size: 12px; font-weight: 500; text-align: left; text-decoration: none; }
        .supplier-file-menu-popover a:hover, .supplier-file-menu-popover label:hover, .supplier-file-menu-popover button:hover { background: var(--canvas); }
        .supplier-file-menu-popover form { margin: 0; }
        .supplier-file-menu-popover button { color: #bd1823; }
        .supplier-card-footer { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: 2px; padding-top: 9px; border-top: 1px solid var(--line); }
        .supplier-actions-label { color: var(--ink); font-size: 14px; font-weight: 700; }
        .supplier-action-buttons { display: flex; align-items: center; gap: 6px; }
        .supplier-action-buttons form { display: inline-flex; margin: 0; }
        .supplier-action-button { display: inline-flex; min-height: 24px; align-items: center; justify-content: center; padding: 0 8px; border: 1px solid transparent; border-radius: 999px; background: var(--canvas); color: var(--ink); cursor: pointer; font: inherit; font-size: 12px; font-weight: 650; line-height: 1; text-decoration: none; }
        .supplier-action-button:hover { border-color: var(--line); background: var(--paper); }
        .supplier-action-button:focus-visible, .supplier-primary-button:focus-visible, .supplier-secondary-button:focus-visible, .supplier-delete-confirm-button:focus-visible { outline: 2px solid var(--blue); outline-offset: 3px; }
        .supplier-action-button--delete { color: #bd1823; background: #fff0f0; }
        .supplier-action-button--delete:hover { border-color: #e5afb3; background: #ffe4e5; }
        .supplier-primary-button, .supplier-secondary-button, .supplier-delete-confirm-button { display: inline-flex; min-height: 38px; align-items: center; justify-content: center; padding: 0 14px; border: 1px solid var(--line); border-radius: 7px; background: var(--canvas); color: var(--ink); cursor: pointer; font: inherit; font-size: 13px; font-weight: 700; }
        .supplier-primary-button { background: var(--paper); }
        .supplier-primary-button:hover, .supplier-secondary-button:hover { background: var(--canvas); }
        .supplier-delete-confirm-button { border-color: #a62626; background: #b82020; color: #fff; }
        .supplier-delete-confirm-button:hover { background: #951919; }
        .supplier-empty-state { display: grid; min-height: 130px; align-content: center; justify-items: center; gap: 7px; padding: 18px; border: 1px dashed var(--line); border-radius: 12px; background: var(--paper); color: var(--muted); text-align: center; }
        .supplier-empty-state strong { color: var(--ink); font-size: 14px; }
        .supplier-empty-state span { max-width: 420px; font-size: 12px; line-height: 1.5; }
        .supplier-dialog { width: min(100% - 32px, 480px); max-height: min(88vh, 760px); padding: 0; overflow: auto; border: 1px solid var(--line); border-radius: 12px; background: var(--paper); color: var(--ink); box-shadow: 0 24px 70px rgb(0 0 0 / 35%); }
        .supplier-dialog::backdrop { background: rgb(0 0 0 / 72%); }
        .supplier-dialog-content { padding: 22px; }
        .supplier-dialog-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
        .supplier-dialog-header h2 { margin: 0; color: var(--navy); font-size: 18px; line-height: 1.35; }
        .supplier-dialog-header p { margin: 6px 0 0; color: var(--muted); font-size: 12px; line-height: 1.5; }
        .supplier-dialog-close { display: grid; width: 30px; height: 30px; flex: 0 0 30px; place-items: center; border: 1px solid var(--line); border-radius: 6px; background: var(--canvas); color: var(--ink); cursor: pointer; font-size: 21px; line-height: 1; }
        .supplier-dialog label { display: block; margin: 0 0 6px; color: var(--ink); font-size: 12px; font-weight: 650; }
        .supplier-dialog input, .supplier-dialog select { width: 100%; min-height: 40px; margin: 0 0 15px; padding: 0 10px; border: 1px solid var(--line); border-radius: 6px; background: var(--canvas); color: var(--ink); font: inherit; font-size: 13px; }
        .supplier-dialog-actions { display: flex; justify-content: flex-end; gap: 9px; margin-top: 20px; }
        .supplier-confirm-dialog .supplier-dialog-header { margin-bottom: 0; }
        .supplier-history-dialog { width: min(100% - 32px, 680px); }
        .supplier-history-empty { margin: 0; padding: 15px 0; color: var(--muted); font-size: 13px; }
        .supplier-history-list { display: grid; gap: 8px; margin: 0; padding: 0; list-style: none; }
        .supplier-history-list li { display: grid; grid-template-columns: auto minmax(0, 1fr) auto auto; align-items: center; gap: 10px; padding: 11px; border: 1px solid var(--line); border-radius: 8px; background: var(--canvas); }
        .supplier-history-version { padding: 4px 7px; border-radius: 999px; background: var(--paper); color: var(--muted); font-size: 10px; font-weight: 700; }
        .supplier-history-copy { display: grid; min-width: 0; gap: 4px; }
        .supplier-history-copy strong { color: var(--ink); font-size: 12px; overflow-wrap: anywhere; }
        .supplier-history-copy span { color: var(--muted); font-size: 10px; line-height: 1.4; }
        .supplier-history-download, .supplier-history-delete { padding: 6px 8px; border: 0; border-radius: 5px; background: var(--paper); color: var(--ink); cursor: pointer; font-size: 11px; font-weight: 650; text-decoration: none; }
        .supplier-history-delete { color: #bd1823; }
        .supplier-history-list form { margin: 0; }
        [data-theme="dark"] .supplier-status { background: #1d3628; color: #a4ddb2; }
        [data-theme="dark"] .supplier-status--inactive { background: #382427; color: #ff9297; }
        [data-theme="dark"] .supplier-file-menu-popover button,
        [data-theme="dark"] .supplier-action-button--delete,
        [data-theme="dark"] .supplier-history-delete { color: #ff9297; }
        [data-theme="dark"] .supplier-action-button--delete { background: #382427; }
        [data-theme="dark"] .supplier-action-button--delete:hover { border-color: #703b3c; background: #4a2d30; }
        [data-theme="dark"] .sales-pie-empty { fill: #34485e; }
        [data-theme="dark"] .inventory-category-total-item--profit strong { color: #66d19e; }
        [data-theme="dark"] .dashboard-stock-value { border-color: #344f6d; background: linear-gradient(120deg, #1d3145 0%, var(--paper) 72%); }
        [data-theme="dark"] .dashboard-stock-value-metric--profit strong { color: #66d19e; }
        .product-delete-button { color: #a12b25; }
        th, td { padding: 12px 11px; border-bottom: 1px solid #edf1f5; font-size: 12px; vertical-align: middle; }
        th { color: var(--muted); font-size: 10px; font-weight: 750; letter-spacing: .07em; text-transform: uppercase; }
        td { color: #35465a; }
        .role-badge, .status-badge { display: inline-flex; align-items: center; padding: 5px 9px; border-radius: 20px; background: #eff5fa; color: var(--blue); font-size: 10px; font-weight: 700; text-transform: capitalize; }
        .status-badge { background: #eaf4fb; color: var(--blue); text-transform: none; }
        .transfer-status--pending { background: #fff3d6; color: #805500; }
        .transfer-status--packing { background: #e7f0ff; color: #2455a3; }
        .transfer-status--ready { background: #f0e9ff; color: #6238a0; }
        .transfer-status--delivered { background: #e5f5e9; color: #24633a; }
        .transfer-status--rejected { background: #fde9e8; color: #a12b25; }
        .transfer-status--default { background: #edf0f3; color: #4c5968; }
        .account-status { display: inline-flex; align-items: center; padding: 5px 9px; border-radius: 20px; background: #e7f5eb; color: #25643a; font-size: 10px; font-weight: 700; }
        .account-status.disabled { background: #feecec; color: #a12b25; }
        .account-action-form { margin: 0; }
        .user-actions { display: flex; align-items: center; gap: 7px; white-space: nowrap; }
        .user-actions .account-action-form { display: inline-flex; }
        .account-action { min-height: 31px; padding: 0 10px; border: 1px solid #d5e0ea; border-radius: 5px; background: #fff; color: #435367; cursor: pointer; font-size: 11px; font-weight: 650; }
        .account-action:hover { background: var(--canvas); }
        .account-action.enable { border-color: #b7ddc1; color: #25643a; }
        .account-action:disabled { cursor: not-allowed; opacity: .55; }
        .empty-row { padding: 24px 12px; color: var(--muted); text-align: center; }
        .module-note { margin: 0; padding: 13px 15px; border-left: 3px solid #39a9dc; border-radius: 0 6px 6px 0; background: #eff8fd; color: #37536c; font-size: 12px; line-height: 1.6; }
        .module-placeholder { min-height: 180px; display: grid; place-items: center; border: 1px dashed #cbd7e2; border-radius: 8px; background: #fbfcfe; color: var(--muted); font-size: 13px; text-align: center; }
        .module-placeholder span { display: block; margin-top: 6px; color: #96a2af; font-size: 11px; }

        [data-theme="dark"] .sidebar,
        [data-theme="dark"] .topbar,
        [data-theme="dark"] .account-dialog,
        [data-theme="dark"] .dialog-close,
        [data-theme="dark"] .secondary-button,
        [data-theme="dark"] .account-action { background: var(--paper); color: var(--ink); }
        [data-theme="dark"] .nav-heading,
        [data-theme="dark"] .nav-link,
        [data-theme="dark"] .owner-chip,
        [data-theme="dark"] label,
        [data-theme="dark"] .secondary-button,
        [data-theme="dark"] .dialog-close,
        [data-theme="dark"] td,
        [data-theme="dark"] .account-action { color: #c1ccda; }
        [data-theme="dark"] .nav-link:hover,
        [data-theme="dark"] .nav-link[aria-current="page"],
        [data-theme="dark"] .owner-avatar,
        [data-theme="dark"] .role-badge,
        [data-theme="dark"] .status-badge { background: #24364a; }
        [data-theme="dark"] .status-badge.transfer-status--pending { background: #493b20; color: #f5d78e; }
        [data-theme="dark"] .status-badge.transfer-status--packing { background: #1d3858; color: #a9ccff; }
        [data-theme="dark"] .status-badge.transfer-status--ready { background: #3b2b55; color: #d3baff; }
        [data-theme="dark"] .status-badge.transfer-status--delivered { background: #203d2a; color: #a8dfb4; }
        [data-theme="dark"] .status-badge.transfer-status--rejected { background: #4b2929; color: #ffb6b0; }
        [data-theme="dark"] .status-badge.transfer-status--default { background: #344253; color: #c1ccda; }
        [data-theme="dark"] .nav-link:hover,
        [data-theme="dark"] .nav-link[aria-current="page"] { color: var(--blue); }
        [data-theme="dark"] input,
        [data-theme="dark"] select { border-color: #40536a; background: #111e2a; color: var(--ink); color-scheme: dark; }
        [data-theme="dark"] .transfer-readonly-field { border-color: #40536a; background: #111e2a; }
        [data-theme="dark"] input::placeholder { color: #8293a8; }
        [data-theme="dark"] .nav-toggle { border-color: var(--line); background: var(--paper); }
        [data-theme="dark"] .stat-card,
        [data-theme="dark"] .content-card { box-shadow: 0 8px 24px rgb(0 0 0 / 16%); }
        [data-theme="dark"] .inventory-summary-card--items { --summary-accent: #79b9f5; --summary-surface: #1b3042; }
        [data-theme="dark"] .inventory-summary-card--units { --summary-accent: #79d6a5; --summary-surface: #1d3628; }
        [data-theme="dark"] .inventory-summary-card--low-stock { --summary-accent: #ff9297; --summary-surface: #382427; }
        [data-theme="dark"] .inventory-table tr.inventory-row--low-stock > td { background: #382427; }
        [data-theme="dark"] .inventory-table tr.inventory-row--low-stock > td:first-child { border-left-color: #ff9297; }
        [data-theme="dark"] .settings-account-entry { box-shadow: 0 8px 24px rgb(0 0 0 / 16%); }
        [data-theme="dark"] .settings-account-icon { background: #24364a; }
        [data-theme="dark"] .settings-account-copy strong { color: var(--navy); }
        [data-theme="dark"] .account-detail { background: #14202d; }
        [data-theme="dark"] .active-branch-card { border-color: #344f6d; border-left-color: var(--accent-red); background: linear-gradient(115deg, #1d3145 0%, var(--paper) 78%); }
        [data-theme="dark"] th,
        [data-theme="dark"] td { border-color: #2b3a4b; }
        [data-theme="dark"] .module-note { border-left-color: #39a9dc; background: #1b3042; color: #c4d5e5; }
        [data-theme="dark"] .module-placeholder { border-color: #40536a; background: #14202d; }
        [data-theme="dark"] .module-placeholder span { color: #9cacc0; }
        [data-theme="dark"] .notice { border-color: #703b3c; background: #382427; color: #ffaaa5; }
        [data-theme="dark"] .notice.success { border-color: #315d43; background: #1d3628; color: #a4ddb2; }
        [data-theme="dark"] .error-list { color: #ffaaa5; }
        [data-theme="dark"] .account-status { background: #1d3628; color: #a4ddb2; }
        [data-theme="dark"] .account-status.disabled { background: #382427; color: #ffaaa5; }
        [data-theme="dark"] .account-action.enable { border-color: #315d43; color: #a4ddb2; }
        [data-theme="dark"] .logout-button:hover { background: #382427; }
        [data-theme="dark"] .branch-card { background: #14202d; }

        @media (max-width: 1100px) {
            .stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .section-grid { grid-template-columns: 1fr; }
            .sale-dialog .dialog-content { overflow-y: auto; }
            .sale-dialog form { display: block; min-height: 0; }
            .sale-pos-layout, .sale-pos-layout.has-selected-items { grid-template-columns: minmax(0, 1fr); min-height: 0; }
            .sale-catalog-panel, .sale-checkout-panel { min-height: auto; overflow: visible; }
            .sale-product-grid { flex: 0 0 auto; max-height: 40vh; }
            .inventory-table-wrap thead th { position: static; }
        }

        @media (max-width: 520px) {
            .sale-history-dialog .dialog-content { padding: 18px; }
            .sale-history-date-controls { flex-wrap: wrap; }
            .sale-history-date-picker { width: min(244px, calc(100vw - 90px)); }
            .sales-report-card .inventory-category-grid { grid-template-columns: minmax(0, 1fr); }
            .sales-report-card .inventory-category-total { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .dashboard-stock-value-header { align-items: stretch; flex-direction: column; }
            .dashboard-stock-value-header .dashboard-report-button { align-self: flex-start; }
            .dashboard-stock-value-metrics { grid-template-columns: minmax(0, 1fr); }
            .dashboard-stock-value-categories { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 760px) {
            .stat-grid,
            .stat-grid--three { grid-template-columns: minmax(0, 1fr); }
            .notice--flash,
            .app-shell.sidebar-hidden .content > .notice--flash { top: 66px; left: 18px; width: calc(100vw - 36px); }
            .supplier-page { margin: -26px -18px -38px; padding: 18px; }
            .supplier-page-header { align-items: flex-start; }
            .supplier-card-footer { align-items: center; flex-direction: row; }
            .supplier-history-list li { grid-template-columns: auto minmax(0, 1fr) auto; }
            .supplier-history-list li form { grid-column: 3; }
            .activity-log-table-wrap { overflow: visible; }
            .activity-log-table, .activity-log-table tbody { display: block; }
            .activity-log-table thead { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
            .activity-log-table tbody { display: grid; gap: 10px; }
            .activity-log-table tbody tr { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); border: 1px solid var(--line); border-radius: 8px; background: var(--paper); }
            .activity-log-table tbody td { display: grid; min-width: 0; gap: 5px; padding: 10px; border: 0; }
            .activity-log-table tbody td::before { content: attr(data-label); color: var(--muted); font-size: 10px; font-weight: 750; letter-spacing: .04em; text-transform: uppercase; }
            .activity-log-table tbody td[data-label="Details"] { grid-column: 1 / -1; border-top: 1px solid var(--line); }
            .activity-log-table tbody tr.activity-log-empty-row td { grid-column: 1 / -1; }
            .account-settings-layout { min-height: 0; grid-template-columns: minmax(0, 1fr); }
            .account-settings-sidebar { padding: 18px; border-right: 0; border-bottom: 1px solid var(--line); }
            .account-settings-sidebar-title { margin-bottom: 12px; font-size: 20px; }
            .account-settings-nav-link { min-height: 46px; }
            .account-settings-main { padding: 22px 18px; }
            .account-settings-main > h2 { margin-bottom: 22px; font-size: 21px; }
            .sales-pie-layout { grid-template-columns: minmax(0, 1fr); gap: 20px; }
            .inventory-category-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .inventory-category-total { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .dashboard-stock-value-categories { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .sales-pie-chart { width: min(100%, 240px); }
            .sale-payment-panel { grid-template-columns: minmax(0, 1fr); }
            .sale-payment-panel h3, .sale-payment-error { grid-column: auto; }
            .sale-payment-fields { grid-template-columns: minmax(0, 1fr); }
            .inventory-filters { top: 54px; }
            .inventory-heading-row { flex-wrap: wrap; }
            .inventory-heading-main { min-width: 100%; flex-wrap: wrap; gap: 10px; }
            .inventory-heading-row .inventory-summary-grid { width: 100%; max-width: none; flex-basis: 100%; }
            .inventory-table-wrap { overflow-x: auto; }
            .sidebar { width: min(var(--sidebar-width), 85vw); max-height: 100vh; padding: 18px 14px 12px; box-shadow: 8px 0 24px rgb(16 43 76 / 18%); }
            .brand { margin: 0 7px 22px; }
            .nav-groups { display: grid; gap: 0; overflow-x: visible; padding-bottom: 0; }
            .nav-group { min-width: 0; margin-bottom: 16px; }
            .nav-heading { margin-bottom: 8px; }
            .nav-list { display: grid; gap: 3px; }
            .nav-link { min-height: 39px; padding: 0 10px; font-size: 13px; }
            .sidebar-footer { padding-top: 12px; }
            .logout-form { margin-top: 8px; }
            .logout-button { width: 100%; min-height: 40px; padding: 0 10px; font-size: 13px; }
            .main-area { margin-left: 0; }
            .topbar { min-height: 54px; padding: 9px 18px; }
            .topbar-leading .theme-toggle { width: 38px; min-height: 38px; padding: 0; }
            .topbar-leading .theme-toggle [data-theme-label] { display: none; }
            .content { padding: 26px 18px 38px; }
            .sale-discount-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .sale-discount-row .sale-discount-label { grid-column: 1 / -1; }
            .sale-discount-row .sale-discount-remove { justify-self: start; }
        }

        @media (max-width: 900px) {
            .sales-balance-stage--with-gcash { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 480px) {
            .stat-grid { gap: 10px; }
            .stat-card { padding: 14px; }
            .stat-number { font-size: 24px; }
            .supplier-page-header { flex-direction: column; }
            .supplier-page-header .supplier-primary-button { align-self: stretch; }
            .supplier-card { padding: 10px 12px; }
            .supplier-card-footer { align-items: flex-start; flex-direction: column; gap: 8px; }
            .supplier-action-buttons { width: 100%; flex-wrap: wrap; gap: 7px; }
            .supplier-action-buttons > * { flex: 0 0 auto; }
            .supplier-file-copy strong { font-size: 14px; }
            .supplier-file-copy span { font-size: 12px; }
            .supplier-history-list li { grid-template-columns: auto minmax(0, 1fr); }
            .supplier-history-list li > a, .supplier-history-list li > form { grid-column: 2; justify-self: start; }
            .branch-sales-metrics { grid-template-columns: minmax(0, 1fr); }
            .sales-balance-stage, .sales-balance-stage--with-gcash { grid-template-columns: minmax(0, 1fr); }
            .active-branch-card { min-height: 120px; gap: 14px; padding: 20px 16px; }
            .active-branch-icon, .active-branch-logo { width: 46px; height: 46px; flex-basis: 46px; border-radius: 10px; }
            .active-branch-icon svg { width: 25px; height: 25px; }
            .content-card { padding: 17px; }
            .account-details-grid { grid-template-columns: 1fr; gap: 9px; }
            .form-grid { grid-template-columns: 1fr; }
            .field-full { grid-column: auto; }
            .page-heading-row { align-items: center; }
            .add-account-button { min-height: 39px; padding: 0 11px; font-size: 12px; }
            .dialog-content { padding: 20px; }
        }

        @media (prefers-reduced-motion: reduce) {
            .sidebar, .main-area { transition: none; }
        }
    </style>
    <?= view('partials/theme_controls') ?>
</head>
<body>
    <?php if ($needsDisplayName): ?>
        <dialog class="account-dialog" id="display-name-prompt" aria-labelledby="display-name-prompt-title">
            <div class="dialog-content">
                <div class="dialog-header">
                    <div>
                        <h2 class="card-heading" id="display-name-prompt-title">What name do you want us to call you?</h2>
                        <p class="card-description">This display name will appear in your workspace.</p>
                    </div>
                </div>
                <form action="<?= site_url('account/profile') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="username" value="<?= esc($currentUser['username'], 'attr') ?>">
                    <label for="display-name-prompt-input">Display name</label>
                    <input id="display-name-prompt-input" name="first_name" type="text" maxlength="50" autocomplete="given-name" value="<?= esc(old('first_name', '')) ?>" required>
                    <?php if (! empty($profileErrors['first_name'])): ?>
                        <p class="notice" role="alert"><?= esc($profileErrors['first_name']) ?></p>
                    <?php endif; ?>
                    <div class="dialog-actions">
                        <button class="secondary-button" id="skip-display-name-prompt" type="button">Not now</button>
                        <button class="primary-button" type="submit">Save name</button>
                    </div>
                </form>
            </div>
        </dialog>
    <?php endif; ?>
    <div class="app-shell">
        <aside class="sidebar" aria-label="<?= esc(ucfirst($currentUser['role'])) ?> navigation">
            <button class="brand" id="sidebar-logo-toggle" type="button" aria-controls="primary-navigation" aria-expanded="true" aria-label="Hide navigation">
                <img class="brand-mark" src="<?= base_url(! empty($currentBranch['logo_path']) ? $currentBranch['logo_path'] : 'images/pharmacy-logo.png') ?>" alt="">
                <span class="brand-name"><?= esc($currentBranch['name']) ?></span>
                <?php if (! empty($currentBranch['address'])): ?>
                    <span class="brand-location">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        <span><?= esc($currentBranch['address']) ?></span>
                    </span>
                <?php endif; ?>
            </button>

            <div class="nav-groups" id="primary-navigation">
                <nav class="nav-group" aria-label="Main menu">
                    <h2 class="nav-heading"><?= $currentUser['role'] === 'purchaser' ? 'INVENTORY' : 'MAIN MENU' ?></h2>
                    <div class="nav-list">
                        <?php if ($currentUser['role'] !== 'purchaser'): ?>
                            <a class="nav-link" href="#dashboard" data-view-link="dashboard" aria-current="page"><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="7" height="7" rx="1"/><rect x="13.5" y="3.5" width="7" height="7" rx="1"/><rect x="3.5" y="13.5" width="7" height="7" rx="1"/><rect x="13.5" y="13.5" width="7" height="7" rx="1"/></svg></span>Dashboard</a>
                        <?php endif; ?>
                        <a class="nav-link" href="#inventory" data-view-link="inventory"><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 4.5h10a2 2 0 0 1 2 2v14H5v-14a2 2 0 0 1 2-2Z"/><path d="M9 4.5V3h6v1.5M8.5 10h7M8.5 14h7M8.5 18h4"/></svg></span>Inventory</a>
                        <?php if ($canRecordStockMovements): ?>
                            <a class="nav-link" href="#stock-in" data-view-link="stock-in"><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 14v5h16v-5M12 16V3m-5 5 5-5 5 5"/></svg></span>Stock Received</a>
                            <a class="nav-link" href="#stock-out" data-view-link="stock-out"><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 10V5h16v5M12 3v13m-5-5 5 5 5-5"/></svg></span>Record Transfer</a>
                        <?php endif; ?>
                        <?php if ($canRecordSales): ?>
                            <a class="nav-link" href="#sales" data-view-link="sales"><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 5h16l-1.5 15h-13L4 5Z"/><path d="M8 8V6a4 4 0 0 1 8 0v2M8 12h8"/></svg></span>Sales</a>
                        <?php endif; ?>
                        <?php if ($isOwner || $isAdmin): ?>
                            <a class="nav-link" href="#sales-management" data-view-link="sales-management"><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 19V5M4 19h16M8 15v-4m4 4V7m4 8V9m4 6v-3"/></svg></span>Sales Management</a>
                        <?php endif; ?>
                    </div>
                </nav>

                <?php if ($isOwner || $isAdmin): ?>
                <nav class="nav-group" aria-label="Purchasing management">
                    <h2 class="nav-heading">PURCHASING MANAGEMENT</h2>
                    <div class="nav-list">
                        <a class="nav-link" href="#suppliers" data-view-link="suppliers"><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 6h11v11H3zM14 10h4l3 3v4h-7z"/><circle cx="7.5" cy="18" r="1.5"/><circle cx="17.5" cy="18" r="1.5"/></svg></span>Suppliers</a>
                    </div>
                </nav>
                <?php endif; ?>

                <?php if ($isOwner): ?>
                <nav class="nav-group" aria-label="Administration">
                    <h2 class="nav-heading">ADMINISTRATION</h2>
                    <div class="nav-list">
                        <?php if ($isOwner): ?>
                            <a class="nav-link" href="#user-management" data-view-link="user-management"><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 5.2a3.5 3.5 0 0 1 0 6.6M17 14a5.5 5.5 0 0 1 4.5 5.4"/></svg></span>User Management</a>
                        <?php endif; ?>
                    </div>
                </nav>

                <nav class="nav-group" aria-label="Reports and settings">
                    <h2 class="nav-heading">REPORTS &amp; SETTINGS</h2>
                    <div class="nav-list">
                        <a class="nav-link" href="#reports" data-view-link="reports"><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 20V11h4v9M10 20V4h4v16M16 20v-7h4v7M2.5 20.5h19"/></svg></span>Reports</a>
                        <?php if ($isOwner): ?>
                            <a class="nav-link" href="#activity-logs" data-view-link="activity-logs"><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg></span>Activity Logs</a>
                        <?php endif; ?>
                    </div>
                </nav>
                <?php endif; ?>

                <nav class="nav-group" aria-label="Account settings">
                    <h2 class="nav-heading">ACCOUNT</h2>
                    <div class="nav-list">
                        <a class="nav-link" href="#settings" data-view-link="settings"><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.2.9-1.2 2.1-1.4-.5a7.5 7.5 0 0 1-1.6.9l-.2 1.5h-2.5l-.2-1.5a7.5 7.5 0 0 1-1.6-.9l-1.4.5-1.2-2.1 1.2-.9a7 7 0 0 1 0-1.8l-1.2-.9 1.2-2.1 1.4.5a7.5 7.5 0 0 1 1.6-.9l.2-1.5h2.5l.2 1.5a7.5 7.5 0 0 1 1.6.9l1.4-.5 1.2 2.1-1.2.9a7 7 0 0 1 0 1.8Z"/></svg></span>Settings</a>
                    </div>
                </nav>
            </div>

            <div class="sidebar-footer">
                <form class="logout-form" action="<?= site_url('logout') ?>" method="post">
                    <?= csrf_field() ?>
                    <button class="logout-button" type="submit"><span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M10 17l5-5-5-5M15 12H3M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg></span> Logout</button>
                </form>
            </div>
        </aside>

        <div class="main-area">
            <header class="topbar">
                <div class="topbar-leading">
                    <button class="nav-toggle" id="topbar-logo-toggle" type="button" aria-controls="primary-navigation" aria-expanded="false" aria-label="Show navigation">
                        <img class="brand-mark" src="<?= base_url(! empty($currentBranch['logo_path']) ? $currentBranch['logo_path'] : 'images/pharmacy-logo.png') ?>" alt="">
                    </button>
                    <?= view('partials/theme_toggle') ?>
                </div>
                <div class="topbar-trailing">
                <?php if (in_array($currentUser['role'], ['owner', 'admin'], true)): ?>
                    <div class="notification-center" id="notification-center">
                        <button class="notification-button" id="notification-toggle" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="notification-panel">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>
                            <span class="notification-count" id="notification-count" aria-live="polite" hidden>0</span>
                        </button>
                        <section class="notification-panel" id="notification-panel" aria-label="Notifications" hidden>
                            <div class="notification-panel-heading"><strong>Notifications</strong><span>Recent updates</span></div>
                            <div class="notification-list" id="notification-list">
                                <p class="notification-empty">Loading notifications…</p>
                            </div>
                        </section>
                    </div>
                <?php endif; ?>
                <span class="owner-chip">
                    <?php $displayName = trim((string) ($currentUser['first_name'] ?? '')) ?: (string) $currentUser['username']; ?>
                    <span class="owner-avatar" aria-hidden="true"><?= esc(strtoupper(substr($displayName, 0, 1))) ?></span>
                    <?= esc($displayName) ?>
                    <?php if ($currentUser['role'] !== 'purchaser'): ?>
                        <span class="role-badge"><?= esc($currentUser['role']) ?></span>
                    <?php endif; ?>
                    <?php if (count($branches) > 1): ?>
                        <form action="<?= site_url('owner/branch') ?>" method="post" class="branch-switch-form">
                            <?= csrf_field() ?>
                            <label class="sr-only" for="active-branch">Active branch</label>
                            <select id="active-branch" name="branch_id" onchange="this.form.submit()">
                                <?php foreach ($branches as $branch): ?>
                                    <option value="<?= esc((string) $branch['id']) ?>" <?= (int) $branch['id'] === (int) $currentBranch['id'] ? 'selected' : '' ?>><?= esc($branch['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    <?php else: ?>
                        <span class="status-badge"><?= esc($currentBranch['name']) ?></span>
                    <?php endif; ?>
                </span>
                </div>
            </header>

            <main class="content">
                <?php if (! empty($error)): ?>
                    <div class="notice notice--flash" role="alert">
                        <span><?= esc($error) ?></span>
                        <button class="notice-dismiss" type="button" aria-label="Dismiss message">&times;</button>
                    </div>
                <?php endif; ?>
                <?php if (! empty($success)): ?>
                    <div class="notice notice--flash success" role="status">
                        <span><?= esc($success) ?></span>
                        <button class="notice-dismiss" type="button" aria-label="Dismiss message">&times;</button>
                    </div>
                <?php endif; ?>

                <?php if ($currentUser['role'] !== 'purchaser'): ?>
                <section class="view-panel" id="dashboard" data-view-panel="dashboard" aria-labelledby="active-branch-name">
                    <section class="active-branch-card" aria-label="Currently selected branch">
                        <img
                            class="active-branch-logo"
                            src="<?= esc(base_url(! empty($currentBranch['logo_path']) ? $currentBranch['logo_path'] : 'images/pharmacy-logo.png'), 'attr') ?>"
                            alt="<?= esc(! empty($currentBranch['logo_path']) ? $currentBranch['name'] . ' logo' : 'Mark Louie Pharmacy logo', 'attr') ?>"
                        >
                        <div>
                            <p class="active-branch-label">You are viewing</p>
                            <h2 class="active-branch-name"><?= esc($currentBranch['name']) ?></h2>
                            <p class="active-branch-description">Branch dashboard and inventory</p>
                        </div>
                    </section>
                    <?php if ($isOwner): ?>
                    <div class="stat-grid stat-grid--three">
                        <article class="stat-card"><p class="stat-label">Workspace accounts</p><p class="stat-number"><?= esc((string) $totalUsers) ?></p></article>
                        <article class="stat-card"><p class="stat-label">Admins</p><p class="stat-number"><?= esc((string) ($roleCounts['admin'] ?? 0)) ?></p></article>
                        <article class="stat-card"><p class="stat-label">Staff</p><p class="stat-number"><?= esc((string) ($roleCounts['staff'] ?? 0)) ?></p></article>
                    </div>
                    <?php else: ?>
                    <div class="stat-grid">
                        <article class="stat-card"><p class="stat-label">Inventory items</p><p class="stat-number"><?= esc((string) $reportSummary['item_count']) ?></p></article>
                        <article class="stat-card"><p class="stat-label">Units in stock</p><p class="stat-number"><?= esc((string) $reportSummary['total_quantity']) ?></p></article>
                        <article class="stat-card"><p class="stat-label">Low stock</p><p class="stat-number"><?= esc((string) $reportSummary['low_stock']) ?></p></article>
                        <article class="stat-card"><p class="stat-label">Transactions (30 days)</p><p class="stat-number"><?= esc((string) $reportSummary['transactions']) ?></p></article>
                    </div>
                    <?php endif; ?>
                    <?php if ($isOwner): ?>
                        <?php
                            $dashboardInventoryCategories = $reportSummary['inventory_by_category'];
                            $dashboardInventoryCost = array_sum(array_map(
                                static fn (array $category): float => (float) $category['cost_amount'],
                                $dashboardInventoryCategories
                            ));
                            $dashboardInventorySrp = array_sum(array_map(
                                static fn (array $category): float => (float) $category['srp_amount'],
                                $dashboardInventoryCategories
                            ));
                            $dashboardInventoryProfit = array_sum(array_map(
                                static fn (array $category): float => (float) $category['profit_amount'],
                                $dashboardInventoryCategories
                            ));
                        ?>
                        <section class="dashboard-stock-value" aria-labelledby="dashboard-stock-value-title">
                            <div class="dashboard-stock-value-header">
                                <div>
                                    <p class="kicker">Inventory snapshot</p>
                                    <h2 class="dashboard-stock-value-title" id="dashboard-stock-value-title">Current stock value</h2>
                                    <p class="dashboard-stock-value-description">Estimated value of active inventory in this branch.</p>
                                </div>
                                <a class="dashboard-report-button" href="#reports" data-view-link="reports">
                                    <span>View full report</span>
                                    <svg aria-hidden="true" viewBox="0 0 24 24">
                                        <path d="M5 12h14M14 7l5 5-5 5"/>
                                    </svg>
                                </a>
                            </div>
                            <div class="dashboard-stock-value-metrics">
                                <div class="dashboard-stock-value-metric">
                                    <span>Estimated cost</span>
                                    <strong>₱<?= esc(number_format($dashboardInventoryCost, 2)) ?></strong>
                                </div>
                                <div class="dashboard-stock-value-metric">
                                    <span>Value at SRP</span>
                                    <strong>₱<?= esc(number_format($dashboardInventorySrp, 2)) ?></strong>
                                </div>
                                <div class="dashboard-stock-value-metric dashboard-stock-value-metric--profit">
                                    <span>Potential profit</span>
                                    <strong>₱<?= esc(number_format($dashboardInventoryProfit, 2)) ?></strong>
                                </div>
                            </div>
                            <div class="dashboard-stock-value-categories" aria-label="Units in stock by category">
                                <?php foreach ($dashboardInventoryCategories as $inventoryCategory): ?>
                                    <div class="dashboard-stock-value-category">
                                        <span><?= esc($inventoryCategory['category']) ?></span>
                                        <strong><?= esc(number_format((int) $inventoryCategory['quantity_in_stock'])) ?> units</strong>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    <?php endif; ?>
                    <section class="content-card" aria-labelledby="dashboard-inventory-title">
                        <div class="page-heading-row">
                            <div>
                                <h2 class="card-heading" id="dashboard-inventory-title">Inventory</h2>
                                <p class="card-description">Current inventory items and quantities.</p>
                            </div>
                            <a class="add-account-button inventory-link" href="#inventory" data-view-link="inventory">View Inventory</a>
                        </div>
                        <?= view('partials/inventory_items_table', ['inventoryItems' => array_slice($inventoryItems, 0, 5)]) ?>
                    </section>
                </section>
                <?php endif; ?>

                <?php if ($isOwner || $isAdmin): ?>
                <section class="view-panel" id="sales-management" data-view-panel="sales-management" aria-labelledby="sales-management-title" hidden>
                    <div class="page-heading">
                        <p class="kicker">Main Menu</p>
                        <h1 id="sales-management-title">Sales Management</h1>
                        <p class="module-note">Branch beginning balances and running total sales · Business date <?= esc($businessDate) ?></p>
                    </div>
                    <section class="branch-sales-grid" aria-label="Branch sales overview">
                        <?php foreach ($salesManagementBranchCards as $branchCard): ?>
                            <article class="branch-sales-card">
                                <header class="branch-sales-card-header">
                                    <h2 title="<?= esc($branchCard['name'], 'attr') ?>"><?= esc($branchCard['name']) ?></h2>
                                    <span class="branch-sales-card-label">BRANCH</span>
                                </header>
                                <div class="branch-sales-metrics">
                                    <div class="branch-sales-metric" role="group" aria-label="Beginning balance">
                                        <span class="branch-sales-metric-label">Beginning Balance</span>
                                        <strong class="branch-sales-metric-value <?= $branchCard['beginning_balance'] === null ? 'branch-sales-metric-value--empty' : '' ?>">
                                            <?= $branchCard['beginning_balance'] === null
                                                ? 'No beginning balance'
                                                : '₱' . esc(number_format((float) $branchCard['beginning_balance'], 2)) ?>
                                        </strong>
                                        <?php if ($branchCard['beginning_balance'] === null): ?>
                                            <small class="branch-sales-metric-note">No balance entered today.</small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="branch-sales-metric branch-sales-metric--total" role="group" aria-label="Running total sales">
                                        <span class="branch-sales-metric-label">Running Total Sales</span>
                                        <strong class="branch-sales-metric-value">₱<?= esc(number_format((float) $branchCard['running_total'], 2)) ?></strong>
                                        <small class="branch-sales-metric-note">Balance + today's sales.</small>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </section>
                </section>
                <?php endif; ?>

                <?php if ($isOwner): ?>
                <section class="view-panel" id="user-management" data-view-panel="user-management" aria-labelledby="users-title" hidden>
                    <div class="page-heading-row">
                        <div class="page-heading">
                            <p class="kicker">Administration</p>
                            <h1 id="users-title">User Management</h1>
                        </div>
                        <div class="branch-dialog-header-actions">
                            <button class="add-account-button" id="open-branches-dialog" type="button" aria-haspopup="dialog" aria-controls="branches-dialog">View Branches</button>
                            <button class="add-account-button" id="open-account-dialog" type="button" aria-haspopup="dialog" aria-controls="account-dialog">Add Account</button>
                        </div>
                    </div>

                    <dialog class="account-dialog branch-dialog" id="branches-dialog" aria-labelledby="branches-dialog-title">
                        <div class="dialog-content">
                            <div class="dialog-header">
                                <div>
                                    <h2 class="card-heading" id="branches-dialog-title">Branches</h2>
                                    <p class="card-description">Deleting a branch moves its inventory and transaction history to the default branch. The default branch cannot be deleted.</p>
                                </div>
                                <div class="branch-dialog-header-actions">
                                    <button class="add-account-button" id="show-add-branch" type="button" aria-haspopup="dialog" aria-controls="branch-create-dialog">Add a Branch</button>
                                    <button class="dialog-close" id="close-branches-dialog" type="button" aria-label="Close dialog">&times;</button>
                                </div>
                            </div>

                            <div class="branch-list">
                                <?php foreach ($branches as $branch): ?>
                                    <article class="branch-card">
                                        <img
                                            class="branch-card-logo"
                                            src="<?= esc(base_url(! empty($branch['logo_path']) ? $branch['logo_path'] : 'images/pharmacy-logo.png'), 'attr') ?>"
                                            alt="<?= esc(! empty($branch['logo_path']) ? $branch['name'] . ' logo' : 'Mark Louie Pharmacy logo', 'attr') ?>"
                                        >
                                        <?php if (! empty($branch['address'])): ?>
                                            <p class="branch-card-address"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg><?= esc($branch['address']) ?></p>
                                        <?php endif; ?>
                                        <h3 class="branch-card-name"><?= esc($branch['name']) ?></h3>
                                        <p class="branch-card-meta">Added <?= esc(date('M j, Y', strtotime($branch['created_at']))) ?></p>
                                        <div class="branch-card-actions">
                                            <button
                                                class="account-action branch-edit-button"
                                                type="button"
                                                aria-haspopup="dialog"
                                                aria-controls="branch-edit-dialog"
                                                data-branch-id="<?= esc((string) $branch['id'], 'attr') ?>"
                                                data-edit-url="<?= esc(site_url('owner/branches/' . $branch['id'] . '/rename'), 'attr') ?>"
                                                data-branch-name="<?= esc($branch['name'], 'attr') ?>"
                                                data-branch-address="<?= esc($branch['address'] ?? '', 'attr') ?>"
                                            >Edit branch</button>
                                            <form class="branch-delete-form" action="<?= site_url('owner/branches/' . $branch['id'] . '/delete') ?>" method="post">
                                                <?= csrf_field() ?>
                                                <button class="account-action branch-delete-button" type="submit" data-confirm-branch-delete="<?= esc($branch['name'], 'attr') ?>" <?= (int) $branch['id'] === (int) $defaultBranchId ? 'disabled title="The default branch cannot be deleted."' : '' ?>>Delete branch</button>
                                            </form>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                                <?php if ($branches === []): ?>
                                    <p class="card-description">No branches have been added yet.</p>
                                <?php endif; ?>
                            </div>

                        </div>
                    </dialog>

                    <dialog class="account-dialog branch-edit-dialog" id="branch-create-dialog" aria-labelledby="branch-create-dialog-title">
                        <div class="dialog-content">
                            <div class="dialog-header">
                                <div>
                                    <h2 class="card-heading" id="branch-create-dialog-title">Add a Branch</h2>
                                    <p class="card-description">Add a branch name, location, and optional logo.</p>
                                </div>
                                <button class="dialog-close" id="close-branch-create-dialog" type="button" aria-label="Close add branch dialog">&times;</button>
                            </div>
                            <form class="branch-create-form" id="branch-create-form" action="<?= site_url('owner/branches') ?>" method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <label for="new-branch-name">Branch name</label>
                                <input id="new-branch-name" name="branch_name" type="text" maxlength="120" value="<?= esc(old('branch_name') ?? '') ?>" required>
                                <label for="new-branch-address">Address / location (optional)</label>
                                <input id="new-branch-address" name="branch_address" type="text" maxlength="255" value="<?= esc(old('branch_address') ?? '') ?>" autocomplete="street-address">
                                <label for="new-branch-logo">Branch logo (optional)</label>
                                <label class="branch-logo-upload" for="new-branch-logo">
                                    <span class="branch-logo-upload-action">Choose photo</span>
                                    <span class="branch-logo-upload-name" id="new-branch-logo-name">No photo selected</span>
                                    <input class="branch-logo-file" id="new-branch-logo" name="branch_logo" type="file" accept="image/jpeg,image/png,image/webp">
                                </label>
                                <div class="branch-logo-preview" id="new-branch-logo-preview" hidden>
                                    <img id="new-branch-logo-preview-image" alt="Selected branch logo preview">
                                    <button class="branch-logo-preview-remove" id="remove-new-branch-logo" type="button" aria-label="Remove selected branch logo" title="Remove photo">&times;</button>
                                </div>
                                <p class="card-description">JPG, PNG, or WebP up to 2 MB.</p>
                                <div class="branch-dialog-actions">
                                    <button class="secondary-button" id="cancel-add-branch" type="button">Cancel</button>
                                    <button class="primary-button" type="submit">Add Branch</button>
                                </div>
                            </form>
                        </div>
                    </dialog>

                    <dialog class="account-dialog branch-edit-dialog" id="branch-edit-dialog" aria-labelledby="branch-edit-dialog-title">
                        <div class="dialog-content">
                            <div class="dialog-header">
                                <div>
                                    <h2 class="card-heading" id="branch-edit-dialog-title">Edit branch</h2>
                                    <p class="card-description">Update the branch name or replace its logo.</p>
                                </div>
                                <button class="dialog-close" id="close-branch-edit-dialog" type="button" aria-label="Close edit branch dialog">&times;</button>
                            </div>
                            <form class="branch-edit-form" id="branch-edit-form" method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <label for="edit-branch-name">Branch name</label>
                                <input id="edit-branch-name" name="branch_name" type="text" maxlength="120" required>
                                <label for="edit-branch-address">Address / location (optional)</label>
                                <input id="edit-branch-address" name="branch_address" type="text" maxlength="255" autocomplete="street-address">
                                <label for="edit-branch-logo">Replace branch logo (optional)</label>
                                <label class="branch-logo-upload" for="edit-branch-logo">
                                    <span class="branch-logo-upload-action">Choose photo</span>
                                    <span class="branch-logo-upload-name" id="edit-branch-logo-name">No photo selected</span>
                                    <input class="branch-logo-file" id="edit-branch-logo" name="branch_logo" type="file" accept="image/jpeg,image/png,image/webp">
                                </label>
                                <div class="branch-logo-preview" id="edit-branch-logo-preview" hidden>
                                    <img id="edit-branch-logo-preview-image" alt="Selected branch logo preview">
                                    <button class="branch-logo-preview-remove" id="remove-edit-branch-logo" type="button" aria-label="Remove selected branch logo" title="Remove photo">&times;</button>
                                </div>
                                <p class="card-description">JPG, PNG, or WebP up to 2 MB. Leave empty to keep the current logo.</p>
                                <div class="branch-dialog-actions">
                                    <button class="secondary-button" id="cancel-branch-edit" type="button">Cancel</button>
                                    <button class="primary-button" type="submit">Save changes</button>
                                </div>
                            </form>
                        </div>
                    </dialog>

                    <dialog class="account-dialog branch-delete-dialog" id="branch-delete-dialog" aria-labelledby="branch-delete-dialog-title" aria-describedby="branch-delete-description">
                        <div class="dialog-content">
                            <div class="dialog-header">
                                <div>
                                    <h2 class="card-heading" id="branch-delete-dialog-title">Delete this branch?</h2>
                                    <p class="card-description" id="branch-delete-description">Are you sure you want to delete <strong id="branch-delete-name"></strong>?</p>
                                </div>
                                <button class="dialog-close" id="close-branch-delete-dialog" type="button" aria-label="Cancel branch deletion">&times;</button>
                            </div>
                            <p class="branch-delete-warning">Its users, inventory, and transaction history will be moved to the default branch.</p>
                            <div class="dialog-actions">
                                <button class="secondary-button" id="cancel-branch-delete" type="button">Cancel</button>
                                <button class="branch-delete-confirm" id="confirm-branch-delete" type="button">Delete branch</button>
                            </div>
                        </div>
                    </dialog>

                    <section class="content-card" aria-labelledby="accounts-title">
                        <h2 class="card-heading" id="accounts-title">Workspace accounts</h2>
                        <p class="card-description">Accounts currently registered in this workspace.</p>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>Username</th><th>Role</th><th>Branch</th><th>Created</th><th>Status</th><th>Actions</th></tr></thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td><?= esc($user['username']) ?></td>
                                            <td><span class="role-badge"><?= esc($user['role']) ?></span></td>
                                            <td><?= esc($user['branch_name']) ?></td>
                                            <td><?= esc(date('M j, Y', strtotime($user['created_at']))) ?></td>
                                            <td>
                                                <span class="account-status <?= (int) $user['is_active'] === 1 ? '' : 'disabled' ?>">
                                                    <?= (int) $user['is_active'] === 1 ? 'Active' : 'Disabled' ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="user-actions">
                                                    <?php if ($user['role'] !== 'owner'): ?>
                                                        <button
                                                            class="account-action edit-user-button"
                                                            type="button"
                                                            data-user-id="<?= esc((string) $user['id'], 'attr') ?>"
                                                            data-username="<?= esc($user['username'], 'attr') ?>"
                                                            data-role="<?= esc($user['role'], 'attr') ?>"
                                                            data-branch-ids="<?= esc(json_encode($user['branch_ids']), 'attr') ?>"
                                                            data-is-current="<?= (int) $user['id'] === (int) session()->get('user_id') ? 'true' : 'false' ?>"
                                                        >Edit role / branch</button>
                                                    <?php endif; ?>
                                                    <?php if ((int) $user['id'] === (int) session()->get('user_id')): ?>
                                                        <span class="card-description">Current account</span>
                                                    <?php else: ?>
                                                        <form class="account-action-form" action="<?= site_url('owner/users/' . $user['id'] . '/status') ?>" method="post">
                                                            <?= csrf_field() ?>
                                                            <button class="account-action <?= (int) $user['is_active'] === 1 ? '' : 'enable' ?>" type="submit">
                                                                <?= (int) $user['is_active'] === 1 ? 'Disable' : 'Enable' ?>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if ($users === []): ?>
                                        <tr><td class="empty-row" colspan="6">No accounts have been created.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                    <dialog class="account-dialog" id="account-dialog" aria-labelledby="create-account-title">
                        <div class="dialog-content">
                            <div class="dialog-header">
                                <div>
                                    <h2 class="card-heading" id="create-account-title">Create an account</h2>
                                    <p class="card-description">Set a username and initial password, then choose a role. Assign branches to non-owner accounts; Owners automatically have access to all branches.</p>
                                </div>
                                <button class="dialog-close" id="close-account-dialog" type="button" aria-label="Close dialog">&times;</button>
                            </div>

                            <?php if (! empty($errors)): ?>
                                <ul class="error-list" role="alert">
                                    <?php foreach ($errors as $message): ?><li><?= esc($message) ?></li><?php endforeach; ?>
                                </ul>
                            <?php endif; ?>

                            <form action="<?= site_url('owner/users') ?>" method="post">
                                <?= csrf_field() ?>
                                <div class="form-grid">
                                    <div class="field field-full">
                                        <label for="new-username">Username</label>
                                        <input id="new-username" name="username" type="text" autocomplete="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" value="<?= esc(old('username') ?? '') ?>" required>
                                    </div>
                                    <div class="field field-full">
                                        <label for="new-user-password">Initial password</label>
                                        <input id="new-user-password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
                                        <p class="card-description">Use at least 12 characters. Share the password privately with the user.</p>
                                    </div>
                                    <div class="field field-full">
                                        <label for="new-role">Assign role</label>
                                        <select id="new-role" name="role" required>
                                            <?php foreach ($creatableRoles as $role): ?>
                                                <option value="<?= esc($role) ?>" <?= old('role') === $role ? 'selected' : '' ?>><?= esc(ucfirst($role)) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="field field-full" id="new-user-branches-field">
                                        <div class="branch-assignment-heading">
                                            <label id="new-user-branches-label">Assign branches</label>
                                            <button class="secondary-button select-all-branches" type="button" data-select-all-branches="new-user-branches">Select all</button>
                                        </div>
                                        <div class="branch-assignment-list" id="new-user-branches" role="group" aria-labelledby="new-user-branches-label">
                                            <?php foreach ($branches as $branch): ?>
                                                <label class="branch-assignment-option">
                                                    <input type="checkbox" name="branch_ids[]" value="<?= esc((string) $branch['id']) ?>" <?= in_array((string) $branch['id'], array_map('strval', (array) old('branch_ids')), true) ? 'checked' : '' ?>>
                                                    <span><?= esc($branch['name']) ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <p class="card-description field-full" id="owner-branch-note" hidden>Owner accounts automatically have access to all branches.</p>
                                </div>
                                <div class="dialog-actions">
                                    <button class="secondary-button" id="cancel-account-dialog" type="button">Cancel</button>
                                    <button class="primary-button" type="submit">Create account</button>
                                </div>
                            </form>
                        </div>
                    </dialog>
                    <dialog class="account-dialog" id="edit-user-dialog" aria-labelledby="edit-user-title">
                        <div class="dialog-content">
                            <div class="dialog-header">
                                <div>
                                    <h2 class="card-heading" id="edit-user-title">Edit account access</h2>
                                    <p class="card-description" id="edit-user-description">Update this account's role and assigned branches.</p>
                                </div>
                                <button class="dialog-close" id="close-edit-user-dialog" type="button" aria-label="Close dialog">&times;</button>
                            </div>
                            <form id="edit-user-form" method="post">
                                <?= csrf_field() ?>
                                <div class="field">
                                    <label for="edit-user-username">Username</label>
                                    <input id="edit-user-username" name="username" type="text" maxlength="254" autocomplete="username" required>
                                </div>
                                <div class="field">
                                    <label for="edit-user-role">Role</label>
                                    <select id="edit-user-role" name="role" required>
                                        <option value="" disabled selected>Select a role</option>
                                        <?php foreach ($roles as $role): ?>
                                            <option value="<?= esc($role) ?>"><?= esc(ucfirst($role)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="field">
                                    <div class="branch-assignment-heading">
                                        <label id="edit-user-branches-label">Assigned branches</label>
                                        <button class="secondary-button select-all-branches" type="button" data-select-all-branches="edit-user-branches">Select all</button>
                                    </div>
                                    <div class="branch-assignment-list" id="edit-user-branches" role="group" aria-labelledby="edit-user-branches-label">
                                        <?php foreach ($branches as $branch): ?>
                                            <label class="branch-assignment-option">
                                                <input type="checkbox" name="branch_ids[]" value="<?= esc((string) $branch['id']) ?>">
                                                <span><?= esc($branch['name']) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="dialog-actions">
                                    <button class="secondary-button" id="cancel-edit-user-dialog" type="button">Cancel</button>
                                    <button class="primary-button" type="submit">Save changes</button>
                                </div>
                            </form>
                        </div>
                    </dialog>
                </section>
                <?php endif; ?>

                <?php if ($canViewRoles): ?>
                <section class="view-panel" id="roles-permissions" data-view-panel="roles-permissions" aria-labelledby="roles-title" hidden>
                    <div class="page-heading">
                        <p class="kicker">Administration</p>
                        <h1 id="roles-title">Roles &amp; Permissions</h1>
                    </div>

                    <section class="content-card" aria-labelledby="roles-table-title">
                        <h2 class="card-heading" id="roles-table-title">Roles</h2>
                        <p class="card-description">Owners have full system access. Only an existing Owner can create Owner accounts or assign other roles.</p>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>Role</th><th>Type</th><th>Accounts</th><th>Assignment</th></tr></thead>
                                <tbody>
                                    <tr><td><span class="role-badge">Owner</span></td><td>Full system access</td><td><?= esc((string) ($roleCounts['owner'] ?? 0)) ?></td><td>Owner assigned</td></tr>
                                    <tr><td><span class="role-badge">Admin</span></td><td>Inventory and supplier manager</td><td><?= esc((string) ($roleCounts['admin'] ?? 0)) ?></td><td>Owner assigned</td></tr>
                                    <tr><td><span class="role-badge">Staff</span></td><td>Assignable role</td><td><?= esc((string) ($roleCounts['staff'] ?? 0)) ?></td><td>Owner assigned</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                    <section class="content-card" aria-labelledby="permissions-table-title">
                        <h2 class="card-heading" id="permissions-table-title">Permission areas</h2>
                        <p class="card-description">The Owner can manage accounts, suppliers, and all branches. Admins manage inventory, suppliers, and Sales Management for assigned branches. Staff can access inventory and sales in assigned branches, but cannot record stock movements or edit or delete inventory.</p>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>Permission area</th><th>Menu group</th><th>Access rules</th></tr></thead>
                                <tbody>
                                    <tr><td>Dashboard</td><td>Main Menu</td><td><span class="status-badge">Catalog only</span></td></tr>
                                    <tr><td>Inventory</td><td>Main Menu</td><td><span class="status-badge">Catalog only</span></td></tr>
                                    <tr><td>Stock Received</td><td>Main Menu</td><td><span class="status-badge">Owner &amp; Admin</span></td></tr>
                                    <tr><td>Record Transfer</td><td>Main Menu</td><td><span class="status-badge">Owner &amp; Admin</span></td></tr>
                                    <tr><td>Sales Management</td><td>Main Menu</td><td><span class="status-badge">Owner &amp; Admin · assigned branches</span></td></tr>
                                    <tr><td>Suppliers</td><td>Purchasing Management</td><td><span class="status-badge">Owner &amp; Admin</span></td></tr>
                                    <tr><td>User Management</td><td>Administration</td><td><span class="status-badge">Owner only</span></td></tr>
                                    <tr><td>Roles &amp; Permissions</td><td>Administration</td><td><span class="status-badge">Owner only</span></td></tr>
                                    <tr><td>Reports</td><td>Reports &amp; Settings</td><td><span class="status-badge">Catalog only</span></td></tr>
                                    <tr><td>Activity Logs</td><td>Reports &amp; Settings</td><td><span class="status-badge">Catalog only</span></td></tr>
                                    <tr><td>Settings</td><td>Reports &amp; Settings</td><td><span class="status-badge">Catalog only</span></td></tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </section>
                <?php endif; ?>

                <?php
                    $plannedViews = [
                        'sales'          => ['Sales', 'Main Menu'],
                        'stock-in'       => ['Stock Received', 'Main Menu'],
                        'stock-out'      => ['Record Transfer', 'Main Menu'],
                        'suppliers'      => ['Suppliers', 'Purchasing Management'],
                        'reports'        => ['Reports', 'Reports & Settings'],
                        'activity-logs'  => ['Activity Logs', 'Reports & Settings'],
                        'settings'       => ['Settings', 'Reports & Settings'],
                    ];
                ?>
                <section class="view-panel" id="inventory" data-view-panel="inventory" aria-labelledby="inventory-title" hidden>
                    <div class="page-heading-row inventory-heading-row">
                        <div class="inventory-heading-main">
                            <div class="page-heading">
                                <p class="kicker">Main Menu</p>
                                <h1 id="inventory-title">Inventory</h1>
                            </div>
                            <section class="stat-grid inventory-summary-grid" aria-label="Inventory summary">
                                <article class="stat-card inventory-summary-card inventory-summary-card--items"><p class="stat-label">Inventory items</p><p class="stat-number"><?= esc((string) $reportSummary['item_count']) ?></p></article>
                                <article class="stat-card inventory-summary-card inventory-summary-card--units"><p class="stat-label">Units in stock</p><p class="stat-number"><?= esc((string) $reportSummary['total_quantity']) ?></p></article>
                                <button class="stat-card inventory-summary-card inventory-summary-card--low-stock" id="low-stock-filter" type="button" aria-pressed="false" aria-controls="inventory-items-table" data-low-stock-threshold="<?= esc((string) $reportSummary['low_stock_threshold'], 'attr') ?>">
                                    <span class="stat-label">Low stock (<?= esc((string) $reportSummary['low_stock_threshold']) ?> or fewer)</span>
                                    <span class="stat-number"><?= esc((string) $reportSummary['low_stock']) ?></span>
                                </button>
                            </section>
                        </div>
                        <?php if ($canAddInventory): ?>
                            <button class="add-account-button" id="open-inventory-dialog" type="button" aria-haspopup="dialog" aria-controls="inventory-dialog">Add inventory item</button>
                        <?php endif; ?>
                    </div>
                    <section class="content-card" aria-labelledby="inventory-table-title">
                        <h2 class="card-heading" id="inventory-table-title">Inventory items</h2>
                        <p class="sr-only" id="inventory-filter-status" aria-live="polite"></p>
                        <div class="inventory-filters">
                            <label class="sr-only" for="inventory-search">Search inventory</label>
                            <input class="inventory-search" id="inventory-search" type="search" placeholder="Search name, brand, manufacturer, batch or expiry">
                            <label class="sr-only" for="inventory-category-filter">Filter inventory by category</label>
                            <select class="inventory-category-filter" id="inventory-category-filter">
                                <option value="">All categories</option>
                                <?php foreach (['Branded', 'Generics', 'Galenicals', 'Grocery'] as $categoryOption): ?>
                                    <option value="<?= esc(strtolower($categoryOption), 'attr') ?>"><?= esc($categoryOption) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?= view('partials/inventory_items_table', [
                            'inventoryItems' => $inventoryItems,
                            'showActions' => true,
                            'canManageInventory' => $canManageInventory,
                            'canDuplicateInventory' => $canAddInventory,
                            'tableId' => 'inventory-items-table',
                        ]) ?>
                    </section>

                    <?php if ($canManageInventory): ?>
                        <dialog class="account-dialog" id="edit-inventory-dialog" aria-labelledby="edit-inventory-dialog-title">
                            <div class="dialog-content">
                                <div class="dialog-header">
                                    <div>
                                        <h2 class="card-heading" id="edit-inventory-dialog-title">Edit inventory item</h2>
                                        <p class="card-description">Update item details and replace its image if needed. Quantity changes are recorded in stock history.</p>
                                    </div>
                                    <button class="dialog-close" id="close-edit-inventory-dialog" type="button" aria-label="Close dialog">&times;</button>
                                </div>
                                <form id="edit-inventory-form" method="post" enctype="multipart/form-data">
                                    <?= csrf_field() ?>
                                    <div class="form-grid">
                                        <div class="field field-full">
                                            <label for="edit-inventory-generics-name">Generics Name (optional)</label>
                                            <input id="edit-inventory-generics-name" name="generics_name" type="text" maxlength="120" placeholder="Leave blank or enter None if unavailable">
                                        </div>
                                        <div class="field">
                                            <label for="edit-inventory-brand-name">Brand Name</label>
                                            <input id="edit-inventory-brand-name" name="brand_name" type="text" maxlength="120">
                                        </div>
                                        <div class="field">
                                            <label for="edit-inventory-manufactured-by">Manufactured By</label>
                                            <input id="edit-inventory-manufactured-by" name="manufactured_by" type="text" maxlength="120">
                                        </div>
                                        <div class="field field-full">
                                            <label for="edit-inventory-category">Category</label>
                                            <select id="edit-inventory-category" name="category" required>
                                                <?php foreach (['Branded', 'Generics', 'Galenicals', 'Grocery'] as $categoryOption): ?>
                                                    <option value="<?= esc($categoryOption, 'attr') ?>"><?= esc($categoryOption) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="field field-full">
                                            <label for="edit-inventory-strength-dosage">Strength / dosage / details</label>
                                            <input id="edit-inventory-strength-dosage" name="strength_dosage" type="text" maxlength="120" placeholder="e.g. 500 mg or N/A" required>
                                        </div>
                                        <div class="field">
                                            <label for="edit-inventory-expiry">Expiry</label>
                                            <input id="edit-inventory-expiry" name="expiry" type="date" required>
                                            <label class="no-expiry-option" for="edit-inventory-no-expiry"><input id="edit-inventory-no-expiry" name="no_expiry" type="checkbox" value="1" data-no-expiry-toggle data-expiry-input="edit-inventory-expiry"><span>No expiry date</span></label>
                                        </div>
                                        <div class="field">
                                            <label for="edit-inventory-batch-number">Batch No. / Lot Number</label>
                                            <input id="edit-inventory-batch-number" name="batch_number" type="text" maxlength="100" required>
                                        </div>
                                        <div class="field field-full">
                                            <label for="edit-inventory-supplier">Supplier</label>
                                            <input id="edit-inventory-supplier" name="supplier" type="text" maxlength="120" required>
                                        </div>
                                        <div class="field">
                                            <label for="edit-inventory-quantity">Quantity</label>
                                            <input id="edit-inventory-quantity" name="quantity" type="number" min="0" max="4294967295" step="1" required>
                                        </div>
                                        <div class="field">
                                            <label for="edit-inventory-cost-price">Cost Price</label>
                                            <input id="edit-inventory-cost-price" name="cost_price" type="number" min="0" step="0.01" required>
                                        </div>
                                        <div class="field">
                                            <label for="edit-inventory-srp">SRP</label>
                                            <input id="edit-inventory-srp" name="srp" type="number" min="0" step="0.01" required>
                                        </div>
                                        <div class="field field-full">
                                            <label for="edit-inventory-product-image">Product Image</label>
                                            <div id="edit-inventory-image-preview" hidden></div>
                                            <input id="edit-inventory-product-image" name="product_image" type="file" accept="image/jpeg,image/png,image/webp">
                                            <p class="card-description">Optional. JPG, PNG, or WebP up to 2 MB. Leave blank to keep the current image.</p>
                                        </div>
                                    </div>
                                    <div class="dialog-actions">
                                        <button class="secondary-button" id="cancel-edit-inventory-dialog" type="button">Cancel</button>
                                        <button class="primary-button" type="submit">Save changes</button>
                                    </div>
                                </form>
                            </div>
                        </dialog>
                    <?php endif; ?>

                    <?php if ($canAddInventory): ?>
                        <dialog class="account-dialog" id="inventory-dialog" aria-labelledby="inventory-dialog-title">
                            <div class="dialog-content">
                                <div class="dialog-header">
                                    <div>
                                        <h2 class="card-heading" id="inventory-dialog-title">Add inventory item</h2>
                                        <p class="card-description" id="inventory-dialog-description">Enter the item, batch, supplier, and pricing details.</p>
                                    </div>
                                    <button class="dialog-close" id="close-inventory-dialog" type="button" aria-label="Close dialog">&times;</button>
                                </div>

                                <?php if (! empty($inventoryErrors)): ?>
                                    <ul class="error-list inventory-error-list" role="alert">
                                        <?php foreach ($inventoryErrors as $message): ?><li><?= esc($message) ?></li><?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>

                                <form id="create-inventory-form" action="<?= site_url('owner/inventory') ?>" method="post" enctype="multipart/form-data">
                                    <?= csrf_field() ?>
                                    <div class="form-grid">
                                        <div class="field field-full">
                                            <label for="inventory-generics-name">Generics Name (optional)</label>
                                            <input id="inventory-generics-name" name="generics_name" type="text" maxlength="120" value="<?= esc(old('generics_name') ?? '') ?>" placeholder="Leave blank or enter None if unavailable">
                                        </div>
                                        <div class="field">
                                            <label for="inventory-brand-name">Brand Name</label>
                                            <input id="inventory-brand-name" name="brand_name" type="text" maxlength="120" value="<?= esc(old('brand_name') ?? '') ?>">
                                        </div>
                                        <div class="field">
                                            <label for="inventory-manufactured-by">Manufactured By</label>
                                            <input id="inventory-manufactured-by" name="manufactured_by" type="text" maxlength="120" value="<?= esc(old('manufactured_by') ?? '') ?>">
                                        </div>
                                        <div class="field field-full">
                                            <label for="inventory-category">Category</label>
                                            <?php $inventoryCategory = (string) (old('category') ?? ''); ?>
                                            <select id="inventory-category" name="category" required>
                                                <option value="">Select category</option>
                                                <?php foreach (['Branded', 'Generics', 'Galenicals', 'Grocery'] as $category): ?>
                                                    <option value="<?= esc($category, 'attr') ?>" <?= $inventoryCategory === $category ? 'selected' : '' ?>><?= esc($category) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="field field-full">
                                            <label for="inventory-strength-dosage">Strength / dosage / details</label>
                                            <input id="inventory-strength-dosage" name="strength_dosage" type="text" maxlength="120" value="<?= esc(old('strength_dosage') ?? '') ?>" placeholder="e.g. 500 mg or N/A" required>
                                        </div>
                                        <div class="field">
                                            <label for="inventory-expiry">Expiry</label>
                                            <input id="inventory-expiry" name="expiry" type="date" value="<?= esc(old('expiry') ?? '') ?>" required>
                                            <label class="no-expiry-option" for="inventory-no-expiry"><input id="inventory-no-expiry" name="no_expiry" type="checkbox" value="1" data-no-expiry-toggle data-expiry-input="inventory-expiry" <?= old('no_expiry') === '1' ? 'checked' : '' ?>><span>No expiry date</span></label>
                                        </div>
                                        <div class="field">
                                            <label for="inventory-batch-number">Batch No. / Lot Number</label>
                                            <input id="inventory-batch-number" name="batch_number" type="text" maxlength="100" value="<?= esc(old('batch_number') ?? '') ?>" required>
                                        </div>
                                        <div class="field field-full">
                                            <label for="inventory-supplier">Supplier</label>
                                            <input id="inventory-supplier" name="supplier" type="text" maxlength="120" value="<?= esc(old('supplier') ?? '') ?>" required>
                                        </div>
                                        <div class="field">
                                            <label for="inventory-quantity">Quantity</label>
                                            <input id="inventory-quantity" name="quantity" type="number" min="0" max="4294967295" step="1" value="<?= esc(old('quantity') ?? '') ?>" required>
                                        </div>
                                        <div class="field">
                                            <label for="inventory-cost-price">Cost Price</label>
                                            <input id="inventory-cost-price" name="cost_price" type="number" min="0" step="0.01" value="<?= esc(old('cost_price') ?? '') ?>" required>
                                        </div>
                                        <div class="field field-full">
                                            <label for="inventory-srp">SRP</label>
                                            <input id="inventory-srp" name="srp" type="number" min="0" step="0.01" value="<?= esc(old('srp') ?? '') ?>" required>
                                        </div>
                                        <div class="field field-full">
                                            <label for="inventory-image">Product image (optional; JPG, PNG, or WebP up to 2 MB)</label>
                                            <label class="inventory-image-picker">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4m-4 4 4-4 4 4M5 14v5h14v-5"/></svg>
                                                <span>Choose an image</span>
                                                <span class="inventory-image-filename" id="inventory-image-filename">No image selected</span>
                                                <input id="inventory-image" name="product_image" type="file" accept="image/jpeg,image/png,image/webp" aria-label="Choose a product image">
                                            </label>
                                            <div class="inventory-upload-preview-wrap" id="inventory-image-preview-wrap" hidden>
                                                <img class="inventory-upload-preview" id="inventory-image-preview" alt="Selected product image preview">
                                                <button class="inventory-upload-preview-remove" id="remove-inventory-image-preview" type="button" aria-label="Remove selected image" title="Remove image">&times;</button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="dialog-actions">
                                        <button class="secondary-button" id="cancel-inventory-dialog" type="button">Cancel</button>
                                        <button class="primary-button" id="create-inventory-submit" type="submit">Add item</button>
                                    </div>
                                </form>
                            </div>
                        </dialog>
                    <?php endif; ?>
                </section>
                <?php foreach ($plannedViews as $viewId => [$viewTitle, $viewGroup]): ?>
                    <section class="view-panel" id="<?= esc($viewId) ?>" data-view-panel="<?= esc($viewId) ?>" aria-labelledby="<?= esc($viewId) ?>-title" hidden>
                        <?php if ($viewId === 'suppliers' && $canManageSuppliers): ?>
                            <div class="supplier-page">
                                <header class="supplier-page-header">
                                    <div>
                                        <p class="supplier-eyebrow"><?= esc($viewGroup) ?></p>
                                        <h1 id="suppliers-title">Suppliers</h1>
                                        <p class="supplier-page-description">Manage supplier details and keep price list versions together.</p>
                                    </div>
                                    <button class="supplier-primary-button" id="open-supplier-create" type="button" aria-haspopup="dialog" aria-controls="supplier-create-dialog">Add supplier</button>
                                </header>

                                <?php if ($suppliers === []): ?>
                                    <div class="supplier-empty-state">
                                        <strong>No suppliers yet</strong>
                                        <span>Add a supplier to start keeping its price lists and upload history in one place.</span>
                                    </div>
                                <?php else: ?>
                                    <div class="supplier-card-list">
                                        <?php foreach ($suppliers as $supplier): ?>
                                            <?php $latestSupplierFile = $supplier['files'][0] ?? null; ?>
                                            <?php $latestSupplierFileExtension = $latestSupplierFile === null ? '' : strtolower(pathinfo($latestSupplierFile['original_name'], PATHINFO_EXTENSION)); ?>
                                            <article class="supplier-card" aria-labelledby="supplier-name-<?= esc((string) $supplier['id']) ?>">
                                                <div class="supplier-card-header">
                                                    <div class="supplier-card-identity">
                                                        <h2 id="supplier-name-<?= esc((string) $supplier['id']) ?>"><?= esc($supplier['name']) ?></h2>
                                                        <p><?= esc($supplier['label']) ?></p>
                                                    </div>
                                                    <span class="supplier-status supplier-status--<?= strtolower(esc($supplier['status'], 'attr')) ?>"><?= esc($supplier['status']) ?></span>
                                                </div>

                                                <div class="supplier-latest-file">
                                                    <?php if ($latestSupplierFile !== null): ?>
                                                        <span class="supplier-file-icon <?= in_array($latestSupplierFileExtension, ['xls', 'xlsx'], true) ? 'supplier-file-icon--excel' : 'supplier-file-icon--pdf' ?>" aria-hidden="true">
                                                            <span><?= in_array($latestSupplierFileExtension, ['xls', 'xlsx'], true) ? 'X' : 'PDF' ?></span>
                                                        </span>
                                                        <div class="supplier-file-copy">
                                                            <strong><?= esc($latestSupplierFile['original_name']) ?></strong>
                                                            <span>Uploaded <?= esc(date('F j, Y', strtotime($latestSupplierFile['uploaded_at']))) ?></span>
                                                        </div>
                                                        <details class="supplier-file-menu">
                                                            <summary aria-label="File actions for <?= esc($latestSupplierFile['original_name'], 'attr') ?>">
                                                                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg>
                                                            </summary>
                                                            <div class="supplier-file-menu-popover">
                                                                <a href="<?= site_url('owner/suppliers/' . $supplier['id'] . '/files/' . $latestSupplierFile['id'] . '?download=1') ?>">Download</a>
                                                                <label for="supplier-file-<?= esc((string) $supplier['id']) ?>">Update file</label>
                                                                <button type="button" data-open-supplier-history="<?= esc((string) $supplier['id'], 'attr') ?>">Upload history</button>
                                                                <form action="<?= site_url('owner/suppliers/' . $supplier['id'] . '/files/' . $latestSupplierFile['id'] . '/delete') ?>" method="post" data-supplier-delete-confirm data-confirm-message="Delete this uploaded file version?">
                                                                    <?= csrf_field() ?>
                                                                    <button type="submit">Delete file</button>
                                                                </form>
                                                            </div>
                                                        </details>
                                                    <?php else: ?>
                                                        <span class="supplier-no-file">No price list uploaded yet</span>
                                                    <?php endif; ?>
                                                </div>

                                                <div class="supplier-card-footer">
                                                    <strong class="supplier-actions-label">Supplier Actions</strong>
                                                    <div class="supplier-action-buttons">
                                                    <?php if ($latestSupplierFile === null): ?>
                                                        <button class="supplier-action-button" type="button" data-open-supplier-history="<?= esc((string) $supplier['id'], 'attr') ?>">View</button>
                                                    <?php else: ?>
                                                        <a class="supplier-action-button" href="<?= site_url('owner/suppliers/' . $supplier['id'] . '/files/' . $latestSupplierFile['id'] . (in_array($latestSupplierFileExtension, ['xls', 'xlsx'], true) ? '?download=1' : '')) ?>" <?= $latestSupplierFileExtension === 'pdf' ? 'target="_blank" rel="noopener"' : '' ?>>View</a>
                                                    <?php endif; ?>
                                                        <form class="supplier-upload-form" action="<?= site_url('owner/suppliers/' . $supplier['id'] . '/upload') ?>" method="post" enctype="multipart/form-data">
                                                            <?= csrf_field() ?>
                                                            <label class="supplier-action-button" for="supplier-file-<?= esc((string) $supplier['id']) ?>">Upload</label>
                                                            <input class="sr-only" id="supplier-file-<?= esc((string) $supplier['id']) ?>" name="supplier_file" type="file" accept=".pdf,.xlsx,.xls,application/pdf,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel" required>
                                                            <button class="sr-only" type="submit">Upload selected price list</button>
                                                        </form>
                                                        <button class="supplier-action-button" type="button" data-edit-supplier="<?= esc((string) $supplier['id'], 'attr') ?>" data-edit-url="<?= site_url('owner/suppliers/' . $supplier['id']) ?>" data-supplier-name="<?= esc($supplier['name'], 'attr') ?>" data-supplier-status="<?= esc($supplier['status'], 'attr') ?>">Edit</button>
                                                        <form action="<?= site_url('owner/suppliers/' . $supplier['id'] . '/delete') ?>" method="post" data-supplier-delete-confirm data-confirm-message="Delete <?= esc($supplier['name'], 'attr') ?> and all of its uploaded price lists?">
                                                            <?= csrf_field() ?>
                                                            <button class="supplier-action-button supplier-action-button--delete" type="submit">Delete</button>
                                                        </form>
                                                    </div>
                                                </div>

                                                <dialog class="supplier-dialog supplier-history-dialog" id="supplier-history-<?= esc((string) $supplier['id']) ?>" aria-labelledby="supplier-history-title-<?= esc((string) $supplier['id']) ?>">
                                                    <div class="supplier-dialog-content">
                                                        <div class="supplier-dialog-header">
                                                            <div>
                                                                <h2 id="supplier-history-title-<?= esc((string) $supplier['id']) ?>"><?= esc($supplier['name']) ?> price list history</h2>
                                                                <p>Each upload is saved as a separate version for this supplier.</p>
                                                            </div>
                                                            <button class="supplier-dialog-close" type="button" data-close-supplier-history="<?= esc((string) $supplier['id'], 'attr') ?>" aria-label="Close">&times;</button>
                                                        </div>
                                                        <?php if ($supplier['files'] === []): ?>
                                                            <p class="supplier-history-empty">No price lists have been uploaded for this supplier.</p>
                                                        <?php else: ?>
                                                            <ol class="supplier-history-list">
                                                                <?php foreach ($supplier['files'] as $supplierFile): ?>
                                                                    <?php $fileExtension = strtolower(pathinfo($supplierFile['original_name'], PATHINFO_EXTENSION)); ?>
                                                                    <li>
                                                                        <span class="supplier-history-version">v<?= esc((string) $supplierFile['version']) ?></span>
                                                                        <div class="supplier-history-copy">
                                                                            <strong><?= esc($supplierFile['original_name']) ?></strong>
                                                                            <span>Uploaded <?= esc(date('F j, Y \a\t g:i A', strtotime($supplierFile['uploaded_at']))) ?> by <?= esc($supplierFile['uploaded_by_name']) ?></span>
                                                                        </div>
                                                                        <a class="supplier-history-download" href="<?= site_url('owner/suppliers/' . $supplier['id'] . '/files/' . $supplierFile['id'] . ($fileExtension === 'pdf' ? '' : '?download=1')) ?>" target="_blank" rel="noopener"><?= $fileExtension === 'pdf' ? 'View' : 'Download' ?></a>
                                                                        <form action="<?= site_url('owner/suppliers/' . $supplier['id'] . '/files/' . $supplierFile['id'] . '/delete') ?>" method="post" data-supplier-delete-confirm data-confirm-message="Delete version <?= esc((string) $supplierFile['version'], 'attr') ?> of this price list?">
                                                                            <?= csrf_field() ?>
                                                                            <button class="supplier-history-delete" type="submit">Delete</button>
                                                                        </form>
                                                                    </li>
                                                                <?php endforeach; ?>
                                                            </ol>
                                                        <?php endif; ?>
                                                    </div>
                                                </dialog>
                                            </article>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <dialog class="supplier-dialog" id="supplier-create-dialog" aria-labelledby="supplier-create-title">
                                    <div class="supplier-dialog-content">
                                        <div class="supplier-dialog-header">
                                            <div>
                                                <h2 id="supplier-create-title">Add supplier</h2>
                                                <p>Create a supplier record to manage its price lists.</p>
                                            </div>
                                            <button class="supplier-dialog-close" id="close-supplier-create" type="button" aria-label="Close">&times;</button>
                                        </div>
                                        <form action="<?= site_url('owner/suppliers') ?>" method="post">
                                            <?= csrf_field() ?>
                                            <label for="new-supplier-name">Supplier name</label>
                                            <input id="new-supplier-name" name="name" type="text" maxlength="120" required>
                                            <label for="new-supplier-status">Status</label>
                                            <select id="new-supplier-status" name="status" required>
                                                <option value="Active">Active</option>
                                                <option value="Inactive">Inactive</option>
                                            </select>
                                            <div class="supplier-dialog-actions">
                                                <button class="supplier-secondary-button" id="cancel-supplier-create" type="button">Cancel</button>
                                                <button class="supplier-primary-button" type="submit">Add supplier</button>
                                            </div>
                                        </form>
                                    </div>
                                </dialog>

                                <dialog class="supplier-dialog" id="supplier-edit-dialog" aria-labelledby="supplier-edit-title">
                                    <div class="supplier-dialog-content">
                                        <div class="supplier-dialog-header">
                                            <div>
                                                <h2 id="supplier-edit-title">Edit supplier</h2>
                                                <p>Update this supplier's display name and status.</p>
                                            </div>
                                            <button class="supplier-dialog-close" id="close-supplier-edit" type="button" aria-label="Close">&times;</button>
                                        </div>
                                        <form id="supplier-edit-form" method="post">
                                            <?= csrf_field() ?>
                                            <label for="edit-supplier-name">Supplier name</label>
                                            <input id="edit-supplier-name" name="name" type="text" maxlength="120" required>
                                            <label for="edit-supplier-status">Status</label>
                                            <select id="edit-supplier-status" name="status" required>
                                                <option value="Active">Active</option>
                                                <option value="Inactive">Inactive</option>
                                            </select>
                                            <div class="supplier-dialog-actions">
                                                <button class="supplier-secondary-button" id="cancel-supplier-edit" type="button">Cancel</button>
                                                <button class="supplier-primary-button" type="submit">Save changes</button>
                                            </div>
                                        </form>
                                    </div>
                                </dialog>

                                <dialog class="supplier-dialog supplier-confirm-dialog" id="supplier-delete-dialog" aria-labelledby="supplier-delete-title">
                                    <div class="supplier-dialog-content">
                                        <div class="supplier-dialog-header">
                                            <div>
                                                <h2 id="supplier-delete-title">Confirm deletion</h2>
                                                <p id="supplier-delete-message">This action cannot be undone.</p>
                                            </div>
                                        </div>
                                        <div class="supplier-dialog-actions">
                                            <button class="supplier-secondary-button" id="cancel-supplier-delete" type="button">Cancel</button>
                                            <button class="supplier-delete-confirm-button" id="confirm-supplier-delete" type="button">Delete</button>
                                        </div>
                                    </div>
                                </dialog>
                            </div>
                        <?php elseif ($viewId === 'sales' && $canRecordSales): ?>
                            <div class="sales-home">
                                <div class="page-heading sales-home-heading">
                                    <p class="kicker"><?= esc($viewGroup) ?></p>
                                    <h1 id="<?= esc($viewId) ?>-title"><?= esc($viewTitle) ?></h1>
                                </div>
                                <div class="sales-home-card">
                                    <div class="sales-balance-stage <?= $canViewGcashDetails ? 'sales-balance-stage--with-gcash' : '' ?>">
                                        <div class="sales-balance-card">
                                            <div class="beginning-balance-summary">
                                                <span class="beginning-balance-label">Beginning Balance</span>
                                                <strong class="beginning-balance-value <?= $beginningBalance === null ? 'beginning-balance-value--empty' : '' ?>"><?= $beginningBalance === null ? 'No beginning balance' : '₱' . esc(number_format((float) $beginningBalance['beginning_balance'], 2)) ?></strong>
                                            </div>
                                            <?php if ($beginningBalance === null): ?>
                                                <button class="add-account-button" id="open-beginning-balance-dialog" type="button" aria-haspopup="dialog" aria-controls="beginning-balance-dialog">Add Cash</button>
                                            <?php endif; ?>
                                        </div>
                                        <div class="sales-balance-card">
                                            <div class="beginning-balance-summary">
                                                <span class="beginning-balance-label">Running Total Sales</span>
                                                <strong class="beginning-balance-value">₱<?= esc(number_format((float) $runningSalesTotal, 2)) ?></strong>
                                            </div>
                                            <span class="sales-balance-caption">Beginning balance + today's sales · <?= esc($businessDate) ?></span>
                                        </div>
                                        <?php if ($canViewGcashDetails): ?>
                                            <button class="sales-balance-card sales-balance-card--button" id="open-gcash-received-dialog" type="button" aria-haspopup="dialog" aria-controls="gcash-received-dialog">
                                                <span class="beginning-balance-summary">
                                                    <span class="beginning-balance-label">GCash Amount Received</span>
                                                    <strong class="beginning-balance-value">₱<?= esc(number_format((float) $gcashReceived['total'], 2)) ?></strong>
                                                </span>
                                                <span class="sales-balance-caption">Click to view references and dates · <?= esc($businessDate) ?></span>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($beginningBalance === null): ?>
                                        <p class="module-note">Save today's beginning balance before recording sales.</p>
                                    <?php elseif ($saleItems === []): ?>
                                        <p class="module-note">There are no in-stock, unexpired items available for sale in this branch.</p>
                                    <?php endif; ?>
                                    <div class="sales-home-actions">
                                        <button class="sales-action-card sales-action-card--primary" id="open-record-sale-dialog" type="button" <?= $beginningBalance !== null && $saleItems !== [] ? 'aria-haspopup="dialog" aria-controls="record-sale-dialog"' : 'disabled' ?>>
                                            <span class="sales-action-card-content"><strong>Record a Sale</strong><span>Start a new customer transaction</span></span>
                                            <span class="sales-action-card-arrow" aria-hidden="true">&rarr;</span>
                                        </button>
                                        <button class="sales-action-card" id="open-sales-history-dialog" type="button" aria-haspopup="dialog" aria-controls="sales-history-dialog">
                                            <span class="sales-action-card-content"><strong>Transaction History</strong><span>View and print previous sales receipts</span></span>
                                            <span class="sales-action-card-arrow" aria-hidden="true">&rarr;</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php elseif ($viewId === 'stock-in' && $canRecordStockMovements): ?>
                            <div class="page-heading-row">
                                <div class="page-heading">
                                    <p class="kicker"><?= esc($viewGroup) ?></p>
                                    <h1 id="<?= esc($viewId) ?>-title"><?= esc($viewTitle) ?></h1>
                                </div>
                                <button class="add-account-button" id="open-stock-in-dialog" type="button" aria-haspopup="dialog" aria-controls="stock-in-dialog">Receive Stock</button>
                            </div>
                            <?php if ($stockInItems === []): ?>
                                <p class="module-note">There are no active inventory items to receive stock into. Open Receive Stock to see how to continue.</p>
                            <?php endif; ?>
                        <?php elseif ($viewId !== 'settings' && $viewId !== 'suppliers'): ?>
                        <div class="page-heading">
                            <p class="kicker"><?= esc($viewGroup) ?></p>
                            <h1 id="<?= esc($viewId) ?>-title"><?= esc($viewTitle) ?></h1>
                        </div>
                        <?php endif; ?>
                        <?php if ($viewId === 'sales' && $canRecordSales): ?>
                            <?php
                            $businessDateLabel = (new \DateTimeImmutable($businessDate, new \DateTimeZone('Asia/Manila')))->format('F j, Y');
                            $currentStaffName = trim((string) ($currentUser['first_name'] ?? '')) ?: (string) $currentUser['username'];
                            ?>
                            <?php if ($beginningBalance === null): ?>
                                <dialog class="account-dialog" id="beginning-balance-dialog" aria-labelledby="beginning-balance-dialog-title">
                                    <div class="dialog-content">
                                        <div class="dialog-header">
                                            <div>
                                                <h2 class="card-heading" id="beginning-balance-dialog-title">Beginning Balance (Starting Cash)</h2>
                                            </div>
                                            <button class="dialog-close" id="close-beginning-balance-dialog" type="button" aria-label="Close beginning cash form">&times;</button>
                                        </div>
                                        <p class="module-note">Business date: <strong><?= esc($businessDateLabel) ?></strong> · Current staff: <strong><?= esc($currentStaffName) ?></strong></p>
                                        <form id="beginning-balance-form" action="<?= site_url('owner/beginning-balance') ?>" method="post">
                                            <?= csrf_field() ?>
                                            <div class="form-grid">
                                                <div class="field field-full">
                                                    <label for="beginning-balance">Beginning Balance (₱)</label>
                                                    <input id="beginning-balance" name="beginning_balance" type="number" min="0" max="9999999999.99" step="0.01" value="<?= esc(old('beginning_balance') ?? '') ?>" placeholder="0.00" required>
                                                </div>
                                            </div>
                                            <div class="dialog-actions">
                                                <button class="secondary-button" id="cancel-beginning-balance-dialog" type="button">Cancel</button>
                                                <button class="primary-button" id="save-beginning-balance" type="submit">Save Beginning Cash</button>
                                            </div>
                                        </form>
                                    </div>
                                </dialog>
                            <?php endif; ?>
                            <?php if ($canViewGcashDetails): ?>
                                <dialog class="account-dialog sale-history-dialog" id="gcash-received-dialog" aria-labelledby="gcash-received-title">
                                    <div class="dialog-content">
                                        <div class="dialog-header">
                                            <div>
                                                <h2 class="card-heading" id="gcash-received-title">GCash Received — <?= esc($businessDateLabel) ?></h2>
                                                <p class="card-description">Total received: <strong>₱<?= esc(number_format((float) $gcashReceived['total'], 2)) ?></strong> · Amounts applied to paid transactions.</p>
                                            </div>
                                            <button class="dialog-close" id="close-gcash-received-dialog" type="button" aria-label="Close GCash transactions">&times;</button>
                                        </div>
                                        <div class="table-wrap">
                                            <table class="sale-history-table">
                                                <thead>
                                                    <tr><th>Transaction</th><th>Date and time (Manila)</th><th>GCash reference</th><th>Amount received</th></tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($gcashReceived['transactions'] as $gcashTransaction): ?>
                                                        <?php $gcashTimestamp = (new \DateTimeImmutable((string) $gcashTransaction['created_at'], new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Asia/Manila')); ?>
                                                        <tr>
                                                            <td><?= esc($gcashTransaction['transaction_number'] ?: 'Sale') ?></td>
                                                            <td><time datetime="<?= esc($gcashTimestamp->format(DATE_ATOM), 'attr') ?>"><?= esc($gcashTimestamp->format('M j, Y g:i A')) ?></time></td>
                                                            <td><?= esc($gcashTransaction['gcash_reference_number'] ?? '—') ?></td>
                                                            <td>₱<?= esc(number_format((float) $gcashTransaction['gcash_applied'], 2)) ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                    <?php if ($gcashReceived['transactions'] === []): ?>
                                                        <tr><td class="empty-row" colspan="4">No GCash payments have been received today.</td></tr>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="dialog-actions">
                                            <button class="secondary-button" id="close-gcash-received-footer" type="button">Close</button>
                                        </div>
                                    </div>
                                </dialog>
                            <?php endif; ?>
                            <?php if ($saleItems !== [] && $beginningBalance !== null): ?>
                                <?php
                                $saleSearchItems = array_map(
                                    static fn (array $saleItem): array => [
                                        'id' => (int) $saleItem['id'],
                                        'generics_name' => (string) $saleItem['generics_name'],
                                        'category' => trim((string) ($saleItem['category'] ?? '')) ?: 'Other',
                                        'brand_name' => (string) ($saleItem['brand_name'] ?? ''),
                                        'strength_dosage' => (string) $saleItem['strength_dosage'],
                                        'batch_number' => (string) $saleItem['batch_number'],
                                        'quantity' => (int) $saleItem['quantity'],
                                        'srp' => (string) $saleItem['srp'],
                                        'barcode' => (string) ($saleItem['barcode'] ?? ''),
                                        'sku' => (string) ($saleItem['sku'] ?? ''),
                                    ],
                                    $saleItems
                                );
                                $oldSaleItems = old('items', []);
                                $oldSaleItems = is_array($oldSaleItems) ? $oldSaleItems : [];
                                $saleSubmissionToken = bin2hex(random_bytes(32));
                                if ($oldSaleItems !== []) {
                                    $oldSaleSubmissionToken = old('submission_token');
                                    if (is_string($oldSaleSubmissionToken) && preg_match('/\A[a-f0-9]{64}\z/', $oldSaleSubmissionToken)) {
                                        $saleSubmissionToken = $oldSaleSubmissionToken;
                                    }
                                }
                                ?>
                                <dialog class="account-dialog sale-dialog" id="record-sale-dialog" aria-labelledby="record-sale-dialog-title">
                                    <div class="dialog-content">
                                        <div class="dialog-header">
                                            <button class="secondary-button sale-dialog-back" id="close-record-sale-dialog" type="button" aria-label="Back to Sales">Back</button>
                                            <div>
                                                <h2 class="card-heading" id="record-sale-dialog-title">Record a Sale</h2>
                                                <p class="card-description">Search inventory or browse categories, choose product tiles, and enter whole-number quantities. Optional PWD or Senior Citizen discounts are calculated from the full subtotal.</p>
                                            </div>
                                        </div>
                                        <form id="record-sale-form" action="<?= site_url('owner/sales') ?>" method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="submission_token" value="<?= esc((string) $saleSubmissionToken, 'attr') ?>">
                                            <script type="application/json" id="sale-inventory-data"><?= json_encode($saleSearchItems, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
                                            <script type="application/json" id="sale-old-items"><?= json_encode($oldSaleItems, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
                                            <div class="sale-pos-layout" id="sale-pos-layout">
                                                <section class="sale-catalog-panel" aria-label="Product selection">
                                                    <div class="field sale-product-search-wrap">
                                                        <label for="sale-product-search">Search products</label>
                                                        <input id="sale-product-search" type="search" autocomplete="off" autofocus placeholder="Search name, brand, strength or batch" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="sale-search-results">
                                                        <div class="sale-search-results" id="sale-search-results" role="listbox" aria-label="Matching products" hidden></div>
                                                    </div>
                                                    <div class="sale-category-tabs" id="sale-category-tabs" role="group" aria-label="Product categories"></div>
                                                    <div class="sale-product-grid" id="sale-product-grid" aria-label="Available products"></div>
                                                    <p class="module-note sale-products-empty" id="sale-search-empty" role="status" hidden>No matching in-stock products found.</p>
                                                    <p class="module-note sale-products-empty" id="sale-products-empty" role="status" hidden>No matching in-stock products found.</p>
                                                </section>
                                                <section class="sale-checkout-panel" aria-label="Current transaction and payment">
                                                    <h3 class="sale-checkout-heading">Current transaction</h3>
                                                    <div class="sale-cart-empty sale-empty-state" id="sale-cart-empty" role="status">
                                                        <span class="sale-empty-state-illustration" aria-hidden="true">
                                                            <svg viewBox="0 0 48 48"><path d="M8 16h32l-3.5 24h-25L8 16Z"/><path d="m17 16 7-9 7 9M18 24v9m12-9v9"/></svg>
                                                        </span>
                                                        <strong class="sale-empty-state-title">Choose a product first</strong>
                                                        <span class="sale-empty-state-caption">Select an in-stock product from the catalog to start this transaction.</span>
                                                    </div>
                                                    <div class="table-wrap sale-cart-wrap" id="sale-cart-wrap" hidden>
                                                        <table class="sale-cart-table">
                                                            <thead>
                                                                <tr><th>Product Name</th><th>Quantity</th><th>Unit Price</th><th>Subtotal</th><th>Remove Item</th></tr>
                                                            </thead>
                                                            <tbody id="sale-cart-lines"></tbody>
                                                            <tfoot>
                                                                <tr>
                                                                    <th colspan="2">Total Quantity</th>
                                                                    <td class="sale-cart-total" id="sale-total-quantity">0</td>
                                                                    <th>Subtotal</th>
                                                                    <td class="sale-cart-total-amount" id="sale-total-amount">₱0.00</td>
                                                                </tr>
                                                            </tfoot>
                                                        </table>
                                                    </div>
                                                    <section class="sale-payment-panel" id="sale-payment-panel" aria-labelledby="sale-payment-title" hidden>
                                                        <div class="sale-discount-options" role="group" aria-labelledby="sale-discount-title">
                                                            <h4 class="sale-discount-title" id="sale-discount-title">Discount ID</h4>
                                                            <?php
                                                            $oldDiscountType = old('discount_type');
                                                            $selectedDiscountType = is_string($oldDiscountType)
                                                                && in_array($oldDiscountType, ['none', 'pwd', 'senior_citizen', 'other'], true)
                                                                ? $oldDiscountType
                                                                : 'none';
                                                            $requiresDiscountHolder = in_array($selectedDiscountType, ['pwd', 'senior_citizen'], true);
                                                            $oldDiscountName = old('discount_name');
                                                            $oldDiscountName = is_string($oldDiscountName) ? $oldDiscountName : '';
                                                            $oldDiscountIdNumber = old('discount_id_number');
                                                            $oldDiscountIdNumber = is_string($oldDiscountIdNumber) ? $oldDiscountIdNumber : '';
                                                            $oldDiscountRows = old('discounts', []);
                                                            $oldDiscountRows = is_array($oldDiscountRows) ? $oldDiscountRows : [];
                                                            ?>
                                                            <p class="sale-discount-question" id="sale-discount-question">Select an ID type, if applicable. This does not apply a discount.</p>
                                                            <div class="sale-discount-choices" role="radiogroup" aria-labelledby="sale-discount-question">
                                                                <label class="sale-discount-choice <?= $selectedDiscountType === 'none' ? 'is-selected' : '' ?>" for="sale-discount-none">
                                                                    <input id="sale-discount-none" type="radio" name="discount_type" value="none" <?= $selectedDiscountType === 'none' ? 'checked' : '' ?> required>
                                                                    <span>No ID</span>
                                                                </label>
                                                                <label class="sale-discount-choice <?= $selectedDiscountType === 'pwd' ? 'is-selected' : '' ?>" for="sale-discount-pwd">
                                                                    <input id="sale-discount-pwd" type="radio" name="discount_type" value="pwd" <?= $selectedDiscountType === 'pwd' ? 'checked' : '' ?> required>
                                                                    <span>PWD ID</span>
                                                                </label>
                                                                <label class="sale-discount-choice <?= $selectedDiscountType === 'senior_citizen' ? 'is-selected' : '' ?>" for="sale-discount-senior">
                                                                    <input id="sale-discount-senior" type="radio" name="discount_type" value="senior_citizen" <?= $selectedDiscountType === 'senior_citizen' ? 'checked' : '' ?> required>
                                                                    <span>Senior Citizen ID</span>
                                                                </label>
                                                                <label class="sale-discount-choice <?= $selectedDiscountType === 'other' ? 'is-selected' : '' ?>" for="sale-discount-other">
                                                                    <input id="sale-discount-other" type="radio" name="discount_type" value="other" <?= $selectedDiscountType === 'other' ? 'checked' : '' ?> required>
                                                                    <span>Other</span>
                                                                </label>
                                                            </div>
                                                            <div class="sale-discount-fields" id="sale-discount-fields" <?= $requiresDiscountHolder ? '' : 'hidden' ?>>
                                                                <div class="field">
                                                                    <label for="sale-discount-name">ID holder name</label>
                                                                    <input id="sale-discount-name" name="discount_name" type="text" maxlength="120" autocomplete="off" value="<?= esc($oldDiscountName, 'attr') ?>" <?= $requiresDiscountHolder ? 'required' : 'disabled' ?>>
                                                                </div>
                                                                <div class="field">
                                                                    <label for="sale-discount-id-number">ID number</label>
                                                                    <input id="sale-discount-id-number" name="discount_id_number" type="text" maxlength="100" autocomplete="off" value="<?= esc($oldDiscountIdNumber, 'attr') ?>" <?= $requiresDiscountHolder ? 'required' : 'disabled' ?>>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <section class="sale-discount-application" id="sale-discount-application" aria-labelledby="sale-discount-application-title" <?= $selectedDiscountType === 'none' ? 'hidden' : '' ?>>
                                                                <h4 class="sale-discount-application-title" id="sale-discount-application-title">Applied discounts</h4>
                                                                <p class="sale-discount-application-note">Select an ID type to use one discount. Other does not require holder details. Selecting an ID does not apply a discount automatically. Remove the current discount to choose another.</p>
                                                                <div class="sale-discount-actions">
                                                                    <button class="secondary-button" id="sale-add-20-discount" type="button">20% discount</button>
                                                                    <button class="secondary-button" id="sale-add-discount" type="button">Custom percentage</button>
                                                                </div>
                                                                <div class="sale-discount-rows" id="sale-discount-rows" aria-live="polite"></div>
                                                        </section>
                                                        <script type="application/json" id="sale-old-discounts"><?= json_encode($oldDiscountRows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
                                                        <h3 id="sale-payment-title">Customer payment</h3>
                                                        <div class="sale-payment-inputs">
                                                            <div class="field">
                                                                <label for="sale-payment-method">Payment method</label>
                                                                <?php $selectedPaymentMethod = (string) (old('payment_method') ?? 'cash'); ?>
                                                                <select id="sale-payment-method" name="payment_method" required>
                                                                    <option value="cash" <?= $selectedPaymentMethod === 'cash' ? 'selected' : '' ?>>Cash</option>
                                                                    <option value="gcash" <?= $selectedPaymentMethod === 'gcash' ? 'selected' : '' ?>>GCash</option>
                                                                    <option value="split" <?= $selectedPaymentMethod === 'split' ? 'selected' : '' ?>>Cash + GCash (Split Payment)</option>
                                                                </select>
                                                            </div>
                                                            <div class="sale-payment-fields">
                                                                <div class="field" id="sale-cash-field">
                                                                    <label for="sale-cash-rendered">Cash Rendered (₱)</label>
                                                                    <input id="sale-cash-rendered" name="cash_rendered" type="number" min="0" step="0.01" inputmode="decimal" autocomplete="off" value="<?= esc((string) (old('cash_rendered') ?? ''), 'attr') ?>" required>
                                                                </div>
                                                                <div class="field" id="sale-gcash-field">
                                                                    <label for="sale-gcash-rendered">GCash Rendered (₱)</label>
                                                                    <input id="sale-gcash-rendered" name="gcash_rendered" type="number" min="0" step="0.01" inputmode="decimal" autocomplete="off" value="<?= esc((string) (old('gcash_rendered') ?? ''), 'attr') ?>" required>
                                                                </div>
                                                            </div>
                                                            <div class="field" id="sale-gcash-reference-field" <?= in_array($selectedPaymentMethod, ['gcash', 'split'], true) ? '' : 'hidden' ?>>
                                                                <label for="sale-gcash-reference-number">GCash Reference Number</label>
                                                                <input id="sale-gcash-reference-number" name="gcash_reference_number" type="text" maxlength="100" autocomplete="off" value="<?= esc((string) (old('gcash_reference_number') ?? ''), 'attr') ?>" <?= in_array($selectedPaymentMethod, ['gcash', 'split'], true) ? 'required' : 'disabled' ?> placeholder="Enter the GCash transaction reference">
                                                            </div>
                                                        </div>
                                                        <dl class="sale-payment-summary" aria-live="polite">
                                                            <div><dt>Subtotal</dt><dd id="sale-payment-subtotal">₱0.00</dd></div>
                                                            <div><dt>Discount</dt><dd id="sale-payment-discount">₱0.00</dd></div>
                                                            <div><dt>Total Payment</dt><dd id="sale-payment-total">—</dd></div>
                                                            <div class="sale-payment-cash"><dt>Cash Applied</dt><dd id="sale-cash-applied">—</dd></div>
                                                            <div><dt>GCash Applied</dt><dd id="sale-gcash-applied">—</dd></div>
                                                            <div class="sale-payment-change"><dt>Change</dt><dd id="sale-payment-change">—</dd></div>
                                                            <div><dt>Transaction Total</dt><dd id="sale-payment-transaction-total">₱0.00</dd></div>
                                                        </dl>
                                                        <p class="sale-payment-error" id="sale-payment-error" role="alert" hidden></p>
                                                    </section>
                                                    <p class="sale-cart-error" id="sale-cart-error" role="alert" hidden></p>
                                                    <div class="dialog-actions">
                                                        <button class="secondary-button" id="cancel-record-sale-dialog" type="button">Cancel</button>
                                                        <button class="primary-button" id="record-sale-submit" type="submit" disabled>Complete payment</button>
                                                    </div>
                                                </section>
                                            </div>
                                        </form>
                                    </div>
                                </dialog>
                            <?php endif; ?>
                            <dialog class="account-dialog sale-history-dialog" id="sales-history-dialog" aria-labelledby="sales-history-title">
                                <div class="dialog-content">
                                    <div class="dialog-header">
                                        <div>
                                            <h2 class="card-heading" id="sales-history-title">Transaction History — <?= esc($currentBranch['name']) ?></h2>
                                            <p class="card-description">Choose a date to view that day’s sales. Older transactions remain available. Select a transaction number to open its receipt.<?= $currentUser['role'] === 'staff' ? ' This history shows sales recorded by your account.' : '' ?></p>
                                        </div>
                                        <button class="dialog-close" id="close-sales-history-dialog" type="button" aria-label="Close transaction history">&times;</button>
                                    </div>
                                    <div class="sale-history-date-controls" aria-label="Choose transaction date">
                                        <div class="sale-history-date-field">
                                            <label for="sales-history-date">Sales date</label>
                                            <div class="sale-history-date-picker">
                                                <button id="sales-history-previous-day" type="button" aria-label="Previous day">&lsaquo;</button>
                                                <input class="sale-history-date-input" id="sales-history-date" type="date" value="<?= esc($businessDate, 'attr') ?>" max="<?= esc($businessDate, 'attr') ?>">
                                                <button id="sales-history-next-day" type="button" aria-label="Next day" disabled>&rsaquo;</button>
                                            </div>
                                        </div>
                                        <button class="secondary-button sale-history-today" id="sales-history-today" type="button" disabled>Today</button>
                                    </div>
                                    <p class="sale-history-date-summary" id="sales-history-date-summary" role="status" aria-live="polite"></p>
                                    <p class="notice sale-history-error" id="sales-history-error" role="alert" hidden></p>
                                    <div class="field sale-history-search">
                                        <label for="sales-history-search">Search transactions</label>
                                        <input id="sales-history-search" type="search" autocomplete="off" placeholder="Transaction number, payment, or staff" aria-controls="sales-history-table">
                                    </div>
                                    <p class="module-note sale-history-no-results" id="sales-history-no-results" role="status" hidden>No transactions match your search.</p>
                                    <div class="table-wrap sale-history-table-wrap">
                                        <table class="sale-history-table" id="sales-history-table">
                                            <thead>
                                                <tr><th>Transaction #</th><th>Date</th><th>Payment</th><th>GCash reference</th><th>Staff</th></tr>
                                            </thead>
                                            <tbody id="sales-history-lines">
                                                <?php foreach ($sales as $transaction): ?>
                                                    <?php $saleTimestamp = (new \DateTimeImmutable((string) $transaction['created_at'], new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Asia/Manila')); ?>
                                                    <tr data-sales-history-row>
                                                        <td><a href="<?= site_url('owner/sales/receipt/' . (int) $transaction['transaction_id']) ?>"><?= esc($transaction['transaction_number']) ?></a></td>
                                                        <td><time datetime="<?= esc($saleTimestamp->format(DATE_ATOM), 'attr') ?>"><?= esc($saleTimestamp->format('M j, Y g:i A')) ?></time></td>
                                                        <td><?= esc(match ((string) ($transaction['payment_method'] ?? 'legacy')) {
                                                            'cash' => 'Cash',
                                                            'gcash' => 'GCash',
                                                            'split' => 'Cash + GCash',
                                                            default => 'Legacy',
                                                        }) ?></td>
                                                        <td><?= esc($transaction['gcash_reference_number'] ?? '—') ?></td>
                                                        <td><?= esc(trim((string) ($transaction['staff_first_name'] ?? '')) ?: ($transaction['staff_username'] ?? 'Deleted account')) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                <tr id="sales-history-empty-row" <?= $sales !== [] ? 'hidden' : '' ?>><td class="empty-row" colspan="5">No sales were recorded on this date.</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="dialog-actions">
                                        <button class="secondary-button" id="cancel-sales-history-dialog" type="button">Close</button>
                                    </div>
                                </div>
                            </dialog>
                        <?php elseif ($viewId === 'settings'): ?>
                            <?php
                                $profileErrors = $profileErrors ?? [];
                                $passwordErrors = $passwordErrors ?? [];
                                $hasProfileErrors = ! empty($profileErrors['first_name']) || ! empty($profileErrors['username']);
                                $hasPasswordErrors = $passwordErrors !== [];
                            ?>
                            <div class="account-settings-layout">
                                <aside class="account-settings-sidebar">
                                    <p class="account-settings-eyebrow">ACCOUNT</p>
                                    <h1 class="account-settings-sidebar-title" id="settings-title">Settings</h1>
                                    <nav class="account-settings-nav" aria-label="Settings sections">
                                        <a class="account-settings-nav-link" href="#settings" data-view-link="settings" aria-current="page">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 4.5 6v5.5c0 4.4 3.2 7.7 7.5 9.5 4.3-1.8 7.5-5.1 7.5-9.5V6L12 3Z"/><path d="m9 12 2 2 4-4"/></svg>
                                            <span>Login and security</span>
                                        </a>
                                    </nav>
                                </aside>
                                <section class="account-settings-main" aria-labelledby="account-settings-title">
                                    <h2 id="account-settings-title">Login and security</h2>
                                    <div class="account-settings-section-heading">
                                        <h3>Login &amp; recovery</h3>
                                        <p>Manage your account details, password, and recovery options.</p>
                                    </div>
                                    <div class="account-security-list">
                                        <details class="account-security-item" <?= $hasProfileErrors ? 'open' : '' ?>>
                                            <summary>
                                                <span><strong>Account information</strong><small>Username, display name, and role</small></span>
                                                <svg class="account-security-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                            </summary>
                                            <div class="account-security-body">
                                                <dl class="account-details-grid">
                                                    <div class="account-detail"><dt>Username</dt><dd><?= esc($currentUser['username']) ?></dd></div>
                                                    <div class="account-detail"><dt>Role</dt><dd><?= esc(ucfirst($currentUser['role'])) ?></dd></div>
                                                    <div class="account-detail"><dt>Display name</dt><dd><?= esc(trim((string) ($currentUser['first_name'] ?? '')) ?: 'Not set') ?></dd></div>
                                                </dl>
                                                <div class="account-details-actions">
                                                    <button class="secondary-button" id="edit-profile-details" type="button" aria-controls="profile-details-form" aria-expanded="<?= $hasProfileErrors ? 'true' : 'false' ?>" <?= $hasProfileErrors ? 'hidden' : '' ?>>Edit details</button>
                                                </div>
                                                <form id="profile-details-form" action="<?= site_url('account/profile') ?>" method="post" <?= $hasProfileErrors ? '' : 'hidden' ?>>
                                                    <?= csrf_field() ?>
                                                    <div class="field">
                                                        <label for="profile-username">Username</label>
                                                        <input id="profile-username" name="username" type="text" minlength="3" maxlength="254" autocomplete="username" value="<?= esc(old('username', $currentUser['username'] ?? '')) ?>" required>
                                                        <?php if (! empty($profileErrors['username'])): ?><p class="notice" role="alert"><?= esc($profileErrors['username']) ?></p><?php endif; ?>
                                                    </div>
                                                    <div class="field">
                                                        <label for="profile-first-name">Display name</label>
                                                        <input id="profile-first-name" name="first_name" type="text" maxlength="50" autocomplete="given-name" value="<?= esc(old('first_name', $currentUser['first_name'] ?? '')) ?>" required>
                                                        <?php if (! empty($profileErrors['first_name'])): ?><p class="notice" role="alert"><?= esc($profileErrors['first_name']) ?></p><?php endif; ?>
                                                    </div>
                                                    <div class="dialog-actions">
                                                        <button class="secondary-button" id="cancel-profile-edit" type="button">Cancel</button>
                                                        <button class="primary-button" type="submit">Save account details</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </details>
                                        <details class="account-security-item" <?= $hasPasswordErrors ? 'open' : '' ?>>
                                            <summary>
                                                <span><strong>Change password</strong><small>Update the password you use to sign in</small></span>
                                                <svg class="account-security-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                            </summary>
                                            <div class="account-security-body">
                                                <p class="card-description">Enter your current password and choose a new password with at least 12 characters.</p>
                                                <form action="<?= site_url('account/password') ?>" method="post">
                                                    <?= csrf_field() ?>
                                                    <div class="field">
                                                        <label for="current-password">Current password</label>
                                                        <input id="current-password" name="current_password" type="password" autocomplete="current-password" maxlength="72" required>
                                                        <?php if (! empty($passwordErrors['current_password'])): ?><p class="notice" role="alert"><?= esc($passwordErrors['current_password']) ?></p><?php endif; ?>
                                                    </div>
                                                    <div class="field">
                                                        <label for="new-password">New password</label>
                                                        <input id="new-password" name="new_password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
                                                        <?php if (! empty($passwordErrors['new_password'])): ?><p class="notice" role="alert"><?= esc($passwordErrors['new_password']) ?></p><?php endif; ?>
                                                    </div>
                                                    <div class="field">
                                                        <label for="confirm-password">Confirm new password</label>
                                                        <input id="confirm-password" name="password_confirm" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
                                                        <?php if (! empty($passwordErrors['password_confirm'])): ?><p class="notice" role="alert"><?= esc($passwordErrors['password_confirm']) ?></p><?php endif; ?>
                                                    </div>
                                                    <?php if (! empty($passwordErrors['change'])): ?><p class="notice" role="alert"><?= esc($passwordErrors['change']) ?></p><?php endif; ?>
                                                    <div class="dialog-actions">
                                                        <button class="primary-button" type="submit">Change password</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </details>
                                    </div>
                                </section>
                            </div>
                        <?php elseif ($viewId === 'reports'): ?>
                            <?php
                                $salesCategories = $reportSummary['sales_by_category'];
                                $inventoryCategories = $reportSummary['inventory_by_category'];
                                $salesTotal = (float) $reportSummary['sales_total'];
                                $inventorySrpTotal = array_sum(array_map(
                                    static fn (array $category): float => (float) $category['srp_amount'],
                                    $inventoryCategories
                                ));
                                $inventoryCostTotal = array_sum(array_map(
                                    static fn (array $category): float => (float) $category['cost_amount'],
                                    $inventoryCategories
                                ));
                                $inventoryProfitTotal = array_sum(array_map(
                                    static fn (array $category): float => (float) $category['profit_amount'],
                                    $inventoryCategories
                                ));
                                $inventoryQuantityTotal = array_sum(array_column($inventoryCategories, 'quantity_in_stock'));
                                $salesPieColors = [
                                    'Generics' => '#2878bd',
                                    'Branded' => '#df202b',
                                    'Galenicals' => '#31a27c',
                                    'Grocery' => '#e6a23c',
                                ];
                                $positiveSalesCategories = array_values(array_filter(
                                    $salesCategories,
                                    static fn (array $category): bool => (float) $category['amount'] > 0
                                ));
                                $salesDescription = implode(', ', array_map(
                                    static fn (array $category): string => $category['category'] . ' ' . number_format((float) $category['percentage'], 1) . '%',
                                    $salesCategories
                                ));
                            ?>
                            <section class="content-card sales-report-card" aria-labelledby="sales-report-title">
                                <h2 class="card-heading" id="sales-report-title">Sales by category — <?= esc($currentBranch['name']) ?></h2>
                                <p class="card-description">Percentage share of recorded sales revenue across all dates.</p>
                                <div class="sales-pie-layout">
                                    <svg class="sales-pie-chart" viewBox="0 0 240 240" role="img" aria-label="<?= esc('Sales by category: ' . $salesDescription, 'attr') ?>">
                                        <title>Sales share by category</title>
                                        <?php if ($salesTotal <= 0): ?>
                                            <circle class="sales-pie-empty" cx="120" cy="120" r="100"></circle>
                                        <?php else: ?>
                                            <?php $sliceStartAngle = -90; ?>
                                            <?php foreach ($positiveSalesCategories as $salesCategory): ?>
                                                <?php
                                                    $sliceAngle = ((float) $salesCategory['amount'] / $salesTotal) * 360;
                                                    $sliceEndAngle = $sliceStartAngle + $sliceAngle;
                                                    $sliceColor = $salesPieColors[$salesCategory['category']];
                                                ?>
                                                <?php if ($sliceAngle >= 359.999): ?>
                                                    <circle cx="120" cy="120" r="100" fill="<?= esc($sliceColor, 'attr') ?>"></circle>
                                                <?php else: ?>
                                                    <?php
                                                        $startX = 120 + 100 * cos(deg2rad($sliceStartAngle));
                                                        $startY = 120 + 100 * sin(deg2rad($sliceStartAngle));
                                                        $endX = 120 + 100 * cos(deg2rad($sliceEndAngle));
                                                        $endY = 120 + 100 * sin(deg2rad($sliceEndAngle));
                                                        $largeArc = $sliceAngle > 180 ? 1 : 0;
                                                        $slicePath = sprintf(
                                                            'M 120 120 L %s %s A 100 100 0 %d 1 %s %s Z',
                                                            number_format($startX, 2, '.', ''),
                                                            number_format($startY, 2, '.', ''),
                                                            $largeArc,
                                                            number_format($endX, 2, '.', ''),
                                                            number_format($endY, 2, '.', '')
                                                        );
                                                    ?>
                                                    <path class="sales-pie-slice" d="<?= esc($slicePath, 'attr') ?>" fill="<?= esc($sliceColor, 'attr') ?>"></path>
                                                <?php endif; ?>
                                                <?php $sliceStartAngle = $sliceEndAngle; ?>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </svg>
                                    <ul class="sales-pie-legend" aria-label="Sales percentages by category">
                                        <?php foreach ($salesCategories as $salesCategory): ?>
                                            <?php $sliceColor = $salesPieColors[$salesCategory['category']]; ?>
                                            <li class="sales-pie-legend-item">
                                                <span class="sales-pie-swatch" style="--slice-color: <?= esc($sliceColor, 'attr') ?>" aria-hidden="true"></span>
                                                <span>
                                                    <span class="sales-pie-category"><?= esc($salesCategory['category']) ?></span>
                                                    <span class="sales-pie-amount">₱<?= esc(number_format((float) $salesCategory['amount'], 2)) ?></span>
                                                </span>
                                                <strong class="sales-pie-percentage"><?= esc(number_format((float) $salesCategory['percentage'], 1)) ?>%</strong>
                                            </li>
                                        <?php endforeach; ?>
                                        <?php if ($salesTotal <= 0): ?>
                                            <li class="sales-pie-amount">No sales recorded for this branch yet.</li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                                <div class="sales-category-breakdown">
                                    <h3 class="card-heading">Current inventory value by category</h3>
                                    <p class="card-description">Estimated values use the stock currently on hand: quantity × cost price, quantity × SRP, and SRP value minus estimated cost.</p>
                                    <div class="inventory-category-grid" aria-label="Inventory values for each category">
                                        <?php foreach ($inventoryCategories as $inventoryCategory): ?>
                                            <?php $categoryClass = strtolower($inventoryCategory['category']); ?>
                                            <article class="inventory-category-card inventory-category-card--<?= esc($categoryClass, 'attr') ?>">
                                                <h4 class="inventory-category-heading">
                                                    <span class="inventory-category-dot" aria-hidden="true"></span>
                                                    <?= esc($inventoryCategory['category']) ?>
                                                </h4>
                                                <div class="inventory-category-stock">
                                                    <strong><?= esc(number_format((int) $inventoryCategory['quantity_in_stock'])) ?></strong>
                                                    <span>units in stock</span>
                                                </div>
                                                <div class="inventory-category-values">
                                                    <div class="inventory-category-value">
                                                        <span>Estimated cost</span>
                                                        <strong>₱<?= esc(number_format((float) $inventoryCategory['cost_amount'], 2)) ?></strong>
                                                    </div>
                                                    <div class="inventory-category-value">
                                                        <span>SRP value</span>
                                                        <strong>₱<?= esc(number_format((float) $inventoryCategory['srp_amount'], 2)) ?></strong>
                                                    </div>
                                                </div>
                                                <div class="inventory-category-profit">
                                                    <span>Potential profit</span>
                                                    <strong>₱<?= esc(number_format((float) $inventoryCategory['profit_amount'], 2)) ?></strong>
                                                </div>
                                            </article>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="inventory-category-total" aria-label="Total inventory value">
                                        <div class="inventory-category-total-item">
                                            <span>Total units in stock</span>
                                            <strong><?= esc(number_format((int) $inventoryQuantityTotal)) ?></strong>
                                        </div>
                                        <div class="inventory-category-total-item">
                                            <span>Total estimated cost</span>
                                            <strong>₱<?= esc(number_format($inventoryCostTotal, 2)) ?></strong>
                                        </div>
                                        <div class="inventory-category-total-item">
                                            <span>Total SRP value</span>
                                            <strong>₱<?= esc(number_format($inventorySrpTotal, 2)) ?></strong>
                                        </div>
                                        <div class="inventory-category-total-item inventory-category-total-item--profit">
                                            <span>Total potential profit</span>
                                            <strong>₱<?= esc(number_format($inventoryProfitTotal, 2)) ?></strong>
                                        </div>
                                    </div>
                                </div>
                            </section>
                        <?php elseif ($viewId === 'stock-in'): ?>
                            <?php $movementType = 'in'; ?>
                            <section class="content-card">
                                <h2 class="card-heading"><?= esc($viewTitle) ?> history — <?= esc($currentBranch['name']) ?></h2>
                                <div class="table-wrap">
                                    <table>
                                        <?php if ($movementType === 'in'): ?>
                                            <thead><tr><th>Date Received</th><th>Product Name</th><th>Branch</th><th>Quantity Received</th><th>Cost Price</th><th>Batch No. / Lot Number</th><th>Expiry Date</th><th>Supplier / Source</th><th>Recorded by</th></tr></thead>
                                        <?php else: ?>
                                            <thead><tr><th>Date</th><th>Item</th><th>Quantity</th><th>Recorded by</th><th>Note</th></tr></thead>
                                        <?php endif; ?>
                                        <tbody>
                                            <?php foreach ($movementType === 'in' ? $stockInTransactions : $transactions as $transaction): ?>
                                                <?php if ($transaction['movement_type'] !== $movementType) { continue; } ?>
                                                <tr>
                                                    <?php if ($movementType === 'in'): ?>
                                                        <?php
                                                        $receivedProductName = trim((string) ($transaction['generics_name'] ?? ''));
                                                        if ($receivedProductName === '' || strcasecmp($receivedProductName, 'none') === 0) {
                                                            $receivedProductName = trim((string) ($transaction['brand_name'] ?? '')) ?: 'Unnamed product';
                                                        }
                                                        ?>
                                                        <td><?= esc(date('M j, Y', strtotime($transaction['received_at'] ?: $transaction['created_at']))) ?></td>
                                                        <td><?= esc($receivedProductName) ?></td>
                                                        <td><?= esc($currentBranch['name']) ?></td>
                                                        <td><?= esc((string) $transaction['quantity']) ?></td>
                                                        <td><?= $transaction['cost_price'] !== null ? '₱' . esc(number_format((float) $transaction['cost_price'], 2)) : '—' ?></td>
                                                        <td><?= esc($transaction['batch_number'] ?? '—') ?></td>
                                                        <td><?= esc($transaction['expiry'] ?? '—') ?></td>
                                                        <td><?= esc($transaction['supplier_source'] ?? '—') ?></td>
                                                        <td><?= esc($transaction['actor_display_name'] ?? 'Deleted account') ?></td>
                                                    <?php else: ?>
                                                        <td><?= esc(date('M j, Y H:i', strtotime($transaction['created_at']))) ?></td>
                                                        <td><?= esc($transaction['generics_name']) ?></td>
                                                        <td><?= esc((string) $transaction['quantity']) ?></td>
                                                        <td><?= esc($transaction['actor_display_name'] ?? 'Deleted account') ?></td>
                                                        <td><?= esc($transaction['notes'] ?? '') ?></td>
                                                    <?php endif; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </section>
                            <?php if ($viewId === 'stock-in' && $canRecordStockMovements): ?>
                                <dialog class="account-dialog" id="stock-in-dialog" aria-labelledby="stock-in-dialog-title">
                                    <div class="dialog-content">
                                        <div class="dialog-header">
                                            <div>
                                                <h2 class="card-heading" id="stock-in-dialog-title">Record stock received</h2>
                                            </div>
                                            <button class="dialog-close" id="close-stock-in-dialog" type="button" aria-label="Close dialog">&times;</button>
                                        </div>

                                        <?php if (! empty($stockInErrors)): ?>
                                            <ul class="error-list" role="alert">
                                                <?php foreach ($stockInErrors as $message): ?><li><?= esc($message) ?></li><?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>

                                        <?php
                                        $stockInMode = (string) old('product_mode', '');
                                        $stockInBranchSelection = (string) old('source_branch_id', '');
                                        if ($stockInBranchSelection === (string) $currentBranch['id']) {
                                            $stockInBranchSelection = '';
                                        }
                                        if ($stockInItems === [] && $stockInMode === 'existing') {
                                            $stockInMode = '';
                                        }
                                        $stockInProductLabels = [];
                                        $stockInProductGroupLabels = [];
                                        $stockInProductIdentityKeys = [];
                                        foreach ($stockInItems as $stockInItem) {
                                            $brandName = trim((string) ($stockInItem['brand_name'] ?? ''));
                                            $genericName = trim((string) ($stockInItem['generics_name'] ?? ''));
                                            if (in_array($brandName, ['', '/', '-'], true)) {
                                                $brandName = '';
                                            }
                                            if (in_array($genericName, ['', '/', '-'], true)) {
                                                $genericName = '';
                                            }

                                            $productName = $brandName !== ''
                                                ? $brandName
                                                : ($genericName !== '' ? $genericName : 'Unnamed product');
                                            $productGroupLabelParts = [$productName];
                                            if ($brandName !== '' && $genericName !== '' && $brandName !== $genericName) {
                                                $productGroupLabelParts[] = $genericName;
                                            }
                                            $strength = trim((string) ($stockInItem['strength_dosage'] ?? ''));
                                            $manufacturer = trim((string) ($stockInItem['manufactured_by'] ?? ''));
                                            if ($strength !== '') {
                                                $productGroupLabelParts[] = $strength;
                                            }
                                            if ($manufacturer !== '') {
                                                $productGroupLabelParts[] = $manufacturer;
                                            }
                                            $stockInProductGroupLabels[(string) $stockInItem['id']] = implode(' — ', $productGroupLabelParts);
                                            $stockInProductIdentityKeys[(string) $stockInItem['id']] = json_encode([
                                                strtolower(trim((string) $stockInItem['generics_name'])),
                                                strtolower(trim((string) ($stockInItem['brand_name'] ?? ''))),
                                                strtolower(trim((string) ($stockInItem['manufactured_by'] ?? ''))),
                                                strtolower(trim((string) $stockInItem['strength_dosage'])),
                                            ], JSON_THROW_ON_ERROR);
                                            $productLabelParts = $productGroupLabelParts;
                                            $batchNumber = trim((string) ($stockInItem['batch_number'] ?? ''));
                                            if ($batchNumber !== '') {
                                                $productLabelParts[] = 'Batch ' . $batchNumber;
                                            }
                                            $expiry = trim((string) ($stockInItem['expiry'] ?? ''));
                                            if ($expiry !== '') {
                                                $expiryTimestamp = strtotime($expiry);
                                                $productLabelParts[] = 'Expires ' . ($expiryTimestamp === false ? $expiry : date('M j, Y', $expiryTimestamp));
                                            }
                                            $productLabelParts[] = 'Available ' . (int) $stockInItem['quantity'];
                                            $stockInProductLabels[(string) $stockInItem['id']] = implode(' — ', $productLabelParts);
                                        }
                                        $stockInProductId = $stockInMode === 'existing'
                                            ? (int) old('inventory_item_id', 0)
                                            : 0;
                                        $stockInProductLabel = '';
                                        $stockInProductId = $stockInProductId > 0 ? $stockInProductId : null;
                                        foreach ($stockInItems as $stockInItem) {
                                            if ((int) $stockInItem['id'] === $stockInProductId) {
                                                $stockInProductLabel = $stockInProductLabels[(string) $stockInItem['id']];
                                                break;
                                            }
                                        }
                                        if ($stockInProductLabel === '') {
                                            $stockInProductId = null;
                                        }
                                        ?>
                                        <form id="stock-in-form" action="<?= site_url('owner/inventory/' . (int) ($stockInProductId ?? 0) . '/stock-in') ?>" method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="submission_token" value="<?= esc(old('submission_token', $stockInSubmissionToken), 'attr') ?>">
                                            <input id="stock-in-product-mode" type="hidden" name="product_mode" value="<?= esc($stockInMode, 'attr') ?>">
                                            <input id="stock-in-branch" type="hidden" name="source_branch_id" value="<?= esc($stockInBranchSelection, 'attr') ?>">
                                            <input id="stock-in-items-json" type="hidden" name="batch_items_json" value="<?= esc(old('batch_items_json', ''), 'attr') ?>">
                                            <div class="form-grid">
                                                <div class="field field-full">
                                                    <span class="stock-in-source-heading" id="stock-in-source-label">Where did the stock come from?</span>
                                                    <div class="stock-in-source-options" role="group" aria-labelledby="stock-in-source-label">
                                                        <?php foreach ($stockInSourceBranches as $branch): ?>
                                                            <?php if ((int) $branch['id'] !== (int) $currentBranch['id']): ?>
                                                                <button class="stock-in-source-button" type="button" data-stock-in-source="<?= esc((string) $branch['id'], 'attr') ?>" aria-pressed="<?= (string) $branch['id'] === $stockInBranchSelection ? 'true' : 'false' ?>"><?= esc($branch['name']) ?></button>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                        <?php if ($isOwner || $isAdmin): ?>
                                                            <button class="stock-in-source-button" type="button" data-stock-in-source="other" aria-pressed="<?= $stockInBranchSelection === 'other' ? 'true' : 'false' ?>">Other</button>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php if ($isOwner || $isAdmin): ?>
                                                <div class="field field-full" id="stock-in-other-branch-field" <?= $stockInBranchSelection === 'other' ? '' : 'hidden' ?>>
                                                    <label for="stock-in-other-branch-name">Supplier or outside source name</label>
                                                    <input id="stock-in-other-branch-name" name="other_source_name" type="text" maxlength="120" autocomplete="organization" value="<?= esc(old('other_source_name') ?? '') ?>" <?= $stockInBranchSelection === 'other' ? 'required' : 'disabled' ?> placeholder="Enter the source name">
                                                </div>
                                            <?php endif; ?>
                                            <div id="stock-in-compose-view">
                                            <fieldset class="form-grid stock-in-mode-panel" id="stock-in-product-exists-fields" <?= $stockInBranchSelection !== '' ? '' : 'hidden disabled' ?>>
                                                <legend class="sr-only">Choose whether the product already exists</legend>
                                                <div class="field field-full">
                                                    <span class="stock-in-source-heading">Does this product already exist in this branch's inventory?</span>
                                                    <div class="stock-in-source-options" role="group" aria-label="Product already exists">
                                                        <button class="stock-in-mode-button" type="button" data-stock-in-mode="existing" aria-pressed="<?= $stockInMode === 'existing' ? 'true' : 'false' ?>" <?= $stockInItems === [] ? 'disabled' : '' ?>>Yes</button>
                                                        <button class="stock-in-mode-button" type="button" data-stock-in-mode="new" aria-pressed="<?= $stockInMode === 'new' ? 'true' : 'false' ?>">No, add a new product</button>
                                                    </div>
                                                </div>
                                            </fieldset>
                                            <fieldset class="form-grid stock-in-mode-panel" id="stock-in-existing-fields" <?= $stockInMode === 'existing' && $stockInBranchSelection !== '' ? '' : 'hidden disabled' ?>>
                                                <legend class="sr-only">Select an existing product</legend>
                                                <fieldset class="form-grid stock-in-mode-panel field-full" id="stock-in-source-details" <?= $stockInMode === 'existing' && $stockInBranchSelection !== '' ? '' : 'hidden disabled' ?>>
                                                    <legend class="sr-only">Product and receipt details</legend>
                                                    <div class="field field-full stock-in-product-search-wrap" id="stock-in-product-combobox">
                                                        <label for="stock-in-product-search">Product Name / Brand Name</label>
                                                        <input id="stock-in-product-search" type="search" autocomplete="off" value="<?= esc($stockInProductLabel, 'attr') ?>" placeholder="Search product, strength, or manufacturer" role="combobox" aria-autocomplete="list" aria-haspopup="listbox" aria-expanded="false" aria-controls="stock-in-product-options" aria-describedby="stock-in-product-status" <?= $stockInItems === [] ? 'disabled' : 'required' ?>>
                                                        <div class="stock-in-product-dropdown" id="stock-in-product-dropdown" hidden>
                                                            <div class="stock-in-batch-search-wrap">
                                                                <label class="stock-in-batch-search-label" for="stock-in-batch-search">Filter batches</label>
                                                                <input id="stock-in-batch-search" class="stock-in-batch-search" type="search" autocomplete="off" placeholder="Batch number">
                                                            </div>
                                                            <div class="stock-in-product-options" id="stock-in-product-options" role="listbox" aria-label="Matching products"></div>
                                                            <p class="stock-in-product-empty" id="stock-in-product-empty" aria-hidden="true" hidden></p>
                                                        </div>
                                                        <span class="sr-only" id="stock-in-product-status" aria-live="polite"></span>
                                                    </div>
                                                    <select id="stock-in-product" name="inventory_item_id" hidden <?= $stockInItems === [] ? 'disabled' : '' ?>>
                                                        <option value="" <?= $stockInProductId === null ? 'selected' : '' ?>></option>
                                                        <?php foreach ($stockInItems as $item): ?>
                                                            <option
                                                                value="<?= esc((string) $item['id']) ?>"
                                                                data-product-key="<?= esc($stockInProductIdentityKeys[(string) $item['id']], 'attr') ?>"
                                                                data-product-label="<?= esc($stockInProductGroupLabels[(string) $item['id']], 'attr') ?>"
                                                                data-batch-number="<?= esc((string) ($item['batch_number'] ?? ''), 'attr') ?>"
                                                                data-expiry="<?= esc((string) ($item['expiry'] ?? ''), 'attr') ?>"
                                                                data-quantity="<?= esc((string) ($item['quantity'] ?? 0), 'attr') ?>"
                                                                data-cost-price="<?= esc((string) ($item['cost_price'] ?? ''), 'attr') ?>"
                                                                <?= (int) $item['id'] === $stockInProductId ? 'selected' : '' ?>
                                                            >
                                                                <?= esc($stockInProductLabels[(string) $item['id']] ?? 'Unnamed product') ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </fieldset>
                                            </fieldset>
                                            <fieldset class="form-grid stock-in-mode-panel" id="stock-in-new-fields" <?= $stockInMode === 'new' && $stockInBranchSelection !== '' ? '' : 'hidden disabled' ?>>
                                                <legend class="sr-only">Enter new product details</legend>
                                                <div class="field field-full">
                                                    <label for="stock-in-generics-name">Generics Name (optional)</label>
                                                    <input id="stock-in-generics-name" name="generics_name" type="text" maxlength="120" value="<?= esc(old('generics_name') ?? '') ?>" placeholder="Leave blank or enter None if unavailable">
                                                </div>
                                                <div class="field">
                                                    <label for="stock-in-brand-name">Brand Name</label>
                                                    <input id="stock-in-brand-name" name="brand_name" type="text" maxlength="120" value="<?= esc(old('brand_name') ?? '') ?>">
                                                </div>
                                                <div class="field">
                                                    <label for="stock-in-manufactured-by">Manufactured By</label>
                                                    <input id="stock-in-manufactured-by" name="manufactured_by" type="text" maxlength="120" value="<?= esc(old('manufactured_by') ?? '') ?>">
                                                </div>
                                                <div class="field field-full">
                                                    <label for="stock-in-category">Category</label>
                                                    <?php $stockInCategory = (string) old('category', ''); ?>
                                                    <select id="stock-in-category" name="category" required>
                                                        <option value="">Select category</option>
                                                        <?php foreach (['Branded', 'Generics', 'Galenicals', 'Grocery'] as $categoryOption): ?>
                                                            <option value="<?= esc($categoryOption, 'attr') ?>" <?= $stockInCategory === $categoryOption ? 'selected' : '' ?>><?= esc($categoryOption) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="field field-full">
                                                    <label for="stock-in-strength-dosage">Strength / dosage / details</label>
                                                    <input id="stock-in-strength-dosage" name="strength_dosage" type="text" maxlength="120" value="<?= esc(old('strength_dosage') ?? '') ?>" placeholder="e.g. 500 mg or N/A" required>
                                                </div>
                                                <div class="field">
                                                    <label for="stock-in-srp">Selling Price (SRP)</label>
                                                    <input id="stock-in-srp" name="srp" type="number" min="0" max="99999999.99" step="0.01" value="<?= esc(old('srp') ?? '') ?>" required>
                                                </div>
                                            </fieldset>
                                            <fieldset class="form-grid stock-in-mode-panel" id="stock-in-receipt-fields" <?= ($stockInMode === 'new' && $stockInBranchSelection !== '') || ($stockInMode === 'existing' && $stockInBranchSelection !== '' && $stockInProductId !== null) ? '' : 'hidden disabled' ?>>
                                                <legend class="sr-only">Stock received details</legend>
                                                <div class="field">
                                                    <label for="stock-in-quantity">Quantity Received</label>
                                                    <input id="stock-in-quantity" name="quantity" type="number" min="1" max="4294967295" step="1" value="<?= esc(old('quantity') ?? '') ?>" required>
                                                </div>
                                                <div class="field">
                                                    <label for="stock-in-cost-price">Cost Price</label>
                                                    <input id="stock-in-cost-price" name="cost_price" type="number" min="0" max="99999999.99" step="0.01" value="<?= esc(old('cost_price') ?? '') ?>" required>
                                                </div>
                                                <div class="field">
                                                    <label for="stock-in-batch-number">Batch No. / Lot Number</label>
                                                    <input id="stock-in-batch-number" name="batch_number" type="text" maxlength="100" value="<?= esc(old('batch_number') ?? '') ?>" required>
                                                </div>
                                                <div class="field">
                                                    <label for="stock-in-expiry">Expiry Date</label>
                                                    <input id="stock-in-expiry" name="expiry" type="date" value="<?= esc(old('expiry') ?? '') ?>" required>
                                                    <label class="no-expiry-option" for="stock-in-no-expiry"><input id="stock-in-no-expiry" name="no_expiry" type="checkbox" value="1" <?= old('no_expiry') === '1' ? 'checked' : '' ?>><span>No expiry date</span></label>
                                                </div>
                                                <div class="field">
                                                    <label for="stock-in-date-received">Date Received</label>
                                                    <input id="stock-in-date-received" name="date_received" type="date" value="<?= esc(old('date_received') ?? date('Y-m-d')) ?>" required>
                                                </div>
                                            </fieldset>
                                            </div>
                                            <section class="stock-in-review-view" id="stock-in-review-view" aria-labelledby="stock-in-review-title" hidden>
                                                <div class="stock-in-review-heading">
                                                    <div>
                                                        <h3 id="stock-in-review-title">Review received products</h3>
                                                    </div>
                                                    <span class="stock-in-review-count" id="stock-in-review-count">0 items</span>
                                                </div>
                                                <div class="stock-in-review-list" id="stock-in-review-list"></div>
                                            </section>
                                            <p class="module-note" id="stock-in-list-status" aria-live="polite" hidden></p>
                                            <div class="dialog-actions stock-in-compose-actions">
                                                <button class="secondary-button" id="cancel-stock-in-dialog" type="button">Cancel</button>
                                                <button class="secondary-button" id="stock-in-review-back" type="button" hidden>Back to products</button>
                                                <button class="primary-button" id="stock-in-add-item" type="button">Add</button>
                                                <button class="primary-button" id="stock-in-done" type="button" hidden>Done</button>
                                                <button class="primary-button" id="stock-in-submit" type="submit" hidden disabled>Record Stock Received</button>
                                            </div>
                                        </form>
                                    </div>
                                </dialog>
                            <?php endif; ?>
                        <?php elseif ($viewId === 'stock-out'): ?>
                            <div class="page-heading-row">
                                <div class="page-heading">
                                    <p class="card-description">Owners and Admins assigned to the source branch are notified when a transfer is recorded, approved, or marked ready for delivery.</p>
                                </div>
                                <?php if ($canRecordStockMovements): ?>
                                    <button class="add-account-button" id="open-transfer-dialog" type="button" aria-haspopup="dialog" aria-controls="transfer-dialog">Record Transfer</button>
                                <?php endif; ?>
                            </div>
                            <section class="content-card" aria-labelledby="branch-transfer-history-title">
                                <h2 class="card-heading" id="branch-transfer-history-title">Transfer history and approvals</h2>
                                <div class="table-wrap">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>From branch</th>
                                                <th>Destination</th>
                                                <th>Product / batch</th>
                                                <th>Expiry</th>
                                                <th>Quantity</th>
                                                <th>Recorded by</th>
                                                <th>Approval</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($branchTransfers as $transfer): ?>
                                                <?php
                                                $transferBrand = trim((string) ($transfer['brand_name'] ?? ''));
                                                $transferGeneric = trim((string) ($transfer['generics_name'] ?? ''));
                                                if (in_array($transferBrand, ['', '/', '-'], true)) {
                                                    $transferBrand = '';
                                                }
                                                if (in_array($transferGeneric, ['', '/', '-'], true)) {
                                                    $transferGeneric = '';
                                                }
                                                $transferProductName = $transferBrand !== '' ? $transferBrand : ($transferGeneric !== '' ? $transferGeneric : 'Product unavailable');
                                                if ($transferBrand !== '' && $transferGeneric !== '' && $transferBrand !== $transferGeneric) {
                                                    $transferProductName .= ' — ' . $transferGeneric;
                                                }
                                                if (trim((string) ($transfer['strength_dosage'] ?? '')) !== '') {
                                                    $transferProductName .= ' — ' . $transfer['strength_dosage'];
                                                }
                                                $transferStatus = match ($transfer['status']) {
                                                    'pending' => 'Pending',
                                                    'packing' => 'Packing',
                                                    'approved' => 'Ready for delivery',
                                                    'delivered' => 'Delivered',
                                                    'rejected' => 'Rejected',
                                                    default => ucfirst((string) $transfer['status']),
                                                };
                                                $transferStatusClass = match ($transfer['status']) {
                                                    'pending' => 'transfer-status--pending',
                                                    'packing' => 'transfer-status--packing',
                                                    'approved' => 'transfer-status--ready',
                                                    'delivered' => 'transfer-status--delivered',
                                                    'rejected' => 'transfer-status--rejected',
                                                    default => 'transfer-status--default',
                                                };
                                                ?>
                                                <tr>
                                                    <td><?= esc(date('M j, Y', strtotime((string) $transfer['created_at']))) ?></td>
                                                    <td><?= esc($transfer['source_branch_name']) ?></td>
                                                    <td><?= esc($transfer['destination_branch_name'] ?: ($transfer['released_to'] ?: 'External recipient')) ?></td>
                                                    <td>
                                                        <span><?= esc($transferProductName) ?></span>
                                                        <small>Batch <?= esc($transfer['batch_number'] ?? '—') ?></small>
                                                    </td>
                                                    <td><?= esc($transfer['expiry'] ?? '—') ?></td>
                                                    <td><?= esc((string) $transfer['quantity']) ?></td>
                                                    <td><?= esc($transfer['requester_name'] ?? 'Deleted account') ?></td>
                                                    <td>
                                                        <?php if ($transfer['owner_approved_by'] !== null): ?>
                                                            Approved by <?= esc($transfer['owner_approver_name'] ?? 'Deleted account') ?> (Owner)
                                                        <?php elseif ($transfer['admin_approved_by'] !== null): ?>
                                                            Approved by <?= esc($transfer['admin_approver_name'] ?? 'Deleted account') ?> (Admin)
                                                        <?php elseif ($transfer['status'] === 'pending'): ?>
                                                            Waiting for Owner or Admin
                                                        <?php elseif ($transfer['status'] === 'packing'): ?>
                                                            Packing in progress
                                                        <?php elseif ($transfer['status'] === 'approved'): ?>
                                                            Legacy record
                                                        <?php else: ?>
                                                            —
                                                        <?php endif; ?>
                                                        <?php if ($transfer['status'] === 'approved' && $transfer['ready_for_delivery_by'] !== null): ?>
                                                            <small>Ready by <?= esc($transfer['ready_for_delivery_name']) ?> · <?= esc(date('M j, Y g:i A', strtotime((string) $transfer['ready_for_delivery_at']))) ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="status-badge <?= esc($transferStatusClass, 'attr') ?>"><?= esc($transferStatus) ?></span>
                                                    </td>
                                                    <td>
                                                        <?php if ($transfer['status'] === 'pending'): ?>
                                                            <div class="dialog-actions">
                                                                <?php if ($transfer['owner_approved_by'] !== null || $transfer['admin_approved_by'] !== null): ?>
                                                                    <form action="<?= site_url('owner/transfers/' . (int) $transfer['id'] . '/approve') ?>" method="post">
                                                                        <?= csrf_field() ?>
                                                                        <button class="secondary-button" type="submit">Complete transfer</button>
                                                                    </form>
                                                                <?php elseif (in_array($currentUser['role'], ['owner', 'admin'], true)): ?>
                                                                    <form action="<?= site_url('owner/transfers/' . (int) $transfer['id'] . '/approve') ?>" method="post">
                                                                        <?= csrf_field() ?>
                                                                        <button class="secondary-button" type="submit">Approve</button>
                                                                    </form>
                                                                <?php endif; ?>
                                                                <form action="<?= site_url('owner/transfers/' . (int) $transfer['id'] . '/reject') ?>" method="post">
                                                                    <?= csrf_field() ?>
                                                                    <button class="secondary-button" type="submit">Reject</button>
                                                                </form>
                                                            </div>
                                                        <?php elseif ($transfer['status'] === 'packing'): ?>
                                                            <form action="<?= site_url('owner/transfers/' . (int) $transfer['id'] . '/ready') ?>" method="post">
                                                                <?= csrf_field() ?>
                                                                <button class="secondary-button" type="submit">Mark Ready for Delivery</button>
                                                            </form>
                                                        <?php elseif ($transfer['status'] === 'approved'): ?>
                                                            <form action="<?= site_url('owner/transfers/' . (int) $transfer['id'] . '/deliver') ?>" method="post">
                                                                <?= csrf_field() ?>
                                                                <button class="secondary-button" type="submit">Mark Delivered</button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                            <?php if ($branchTransfers === []): ?>
                                                <tr><td colspan="10">No transfers recorded yet.</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </section>

                            <?php if ($canRecordStockMovements): ?>
                                <?php
                                $transferDestinationSelection = (string) old('destination_branch_id', '');
                                $transferProductSelection = (string) old('inventory_item_id', '');
                                $transferProductLabels = [];
                                $transferProductNames = [];
                                $transferProductIdentityKeys = [];
                                $transferExpiryLabels = [];
                                foreach ($transferItems as $transferItem) {
                                    $brandName = trim((string) ($transferItem['brand_name'] ?? ''));
                                    $genericName = trim((string) ($transferItem['generics_name'] ?? ''));
                                    if (in_array($brandName, ['', '/', '-'], true)) {
                                        $brandName = '';
                                    }
                                    if (in_array($genericName, ['', '/', '-'], true)) {
                                        $genericName = '';
                                    }
                                    $productName = $brandName !== '' ? $brandName : ($genericName !== '' ? $genericName : 'Unnamed product');
                                    $productNameParts = [$productName];
                                    if ($brandName !== '' && $genericName !== '' && $brandName !== $genericName) {
                                        $productNameParts[] = $genericName;
                                    }
                                    $strength = trim((string) ($transferItem['strength_dosage'] ?? ''));
                                    if ($strength !== '') {
                                        $productNameParts[] = $strength;
                                    }
                                    $manufacturer = trim((string) ($transferItem['manufactured_by'] ?? ''));
                                    if ($manufacturer !== '') {
                                        $productNameParts[] = $manufacturer;
                                    }
                                    $transferProductNames[(string) $transferItem['id']] = implode(' | ', $productNameParts);
                                    $transferProductIdentityKeys[(string) $transferItem['id']] = json_encode([
                                        strtolower(trim((string) ($transferItem['generics_name'] ?? ''))),
                                        strtolower(trim((string) ($transferItem['brand_name'] ?? ''))),
                                        strtolower($manufacturer),
                                        strtolower($strength),
                                    ], JSON_THROW_ON_ERROR);
                                    $parts = $productNameParts;
                                    $batchNumber = trim((string) ($transferItem['batch_number'] ?? ''));
                                    if ($batchNumber !== '') {
                                        $parts[] = 'Batch ' . $batchNumber;
                                    }
                                    $expiry = trim((string) ($transferItem['expiry'] ?? ''));
                                    if ($expiry !== '') {
                                        $expiryTimestamp = strtotime($expiry);
                                        $transferExpiryLabels[(string) $transferItem['id']] = $expiryTimestamp === false
                                            ? $expiry
                                            : date('M j, Y', $expiryTimestamp);
                                        $parts[] = 'Expires ' . $transferExpiryLabels[(string) $transferItem['id']];
                                    } else {
                                        $transferExpiryLabels[(string) $transferItem['id']] = '';
                                    }
                                    $parts[] = 'Available ' . (int) $transferItem['quantity'];
                                    $transferProductLabels[(string) $transferItem['id']] = implode(' | ', $parts);
                                }
                                $transferProductLabel = $transferProductLabels[$transferProductSelection] ?? '';
                                if ($transferProductLabel === '') {
                                    $transferProductSelection = '';
                                }
                                ?>
                                <dialog class="account-dialog" id="transfer-dialog" aria-labelledby="transfer-dialog-title">
                                    <div class="dialog-content">
                                        <div class="dialog-header">
                                            <div>
                                                <h2 class="card-heading" id="transfer-dialog-title">Record Transfer</h2>
                                                <p class="card-description">Choose a listed branch, or select Other to record an external recipient without creating a branch.</p>
                                            </div>
                                            <button class="dialog-close" id="close-transfer-dialog" type="button" aria-label="Close dialog">&times;</button>
                                        </div>
                                        <?php if ($transferItems === []): ?>
                                            <p class="module-note">There are no active batches with available stock in your active branch.</p>
                                        <?php endif; ?>
                                        <form id="transfer-form" action="<?= site_url('owner/transfers') ?>" method="post" data-source-branch-id="<?= esc((string) $currentBranch['id'], 'attr') ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="submission_token" value="<?= esc(old('submission_token', $transferSubmissionToken), 'attr') ?>">
                                            <input id="transfer-batch-items-json" type="hidden" name="batch_items_json" value="<?= esc(old('batch_items_json', ''), 'attr') ?>">
                                            <div class="form-grid">
                                                <div class="field field-full">
                                                    <div class="transfer-destination-heading-row">
                                                        <span class="stock-in-source-heading" id="transfer-destination-label">To branch or recipient</span>
                                                        <button class="transfer-change-destination-button" id="change-transfer-destination" type="button" hidden>
                                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7h11m0 0-3-3m3 3-3 3M17 17H6m0 0 3 3m-3-3 3-3"/></svg>
                                                            <span>Change destination</span>
                                                        </button>
                                                    </div>
                                                    <div class="stock-in-source-options" role="group" aria-labelledby="transfer-destination-label">
                                                        <?php foreach ($branches as $branch): ?>
                                                            <?php if ((int) $branch['id'] !== (int) $currentBranch['id']): ?>
                                                                <button class="stock-in-source-button" type="button" data-transfer-destination="<?= esc((string) $branch['id'], 'attr') ?>" aria-pressed="<?= (string) $branch['id'] === $transferDestinationSelection ? 'true' : 'false' ?>"><?= esc($branch['name']) ?></button>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                        <?php if ($isOwner || $isAdmin): ?>
                                                            <button class="stock-in-source-button" type="button" data-transfer-destination="other" aria-pressed="<?= $transferDestinationSelection === 'other' ? 'true' : 'false' ?>">Other (external recipient)</button>
                                                        <?php endif; ?>
                                                    </div>
                                                    <select id="transfer-destination-branch" name="destination_branch_id" hidden>
                                                        <option value="">Select destination branch</option>
                                                        <?php foreach ($branches as $branch): ?>
                                                            <?php if ((int) $branch['id'] !== (int) $currentBranch['id']): ?>
                                                                <option value="<?= esc((string) $branch['id']) ?>" <?= (string) $branch['id'] === $transferDestinationSelection ? 'selected' : '' ?>><?= esc($branch['name']) ?></option>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                        <?php if ($isOwner || $isAdmin): ?>
                                                            <option value="other" <?= $transferDestinationSelection === 'other' ? 'selected' : '' ?>>Other (outside these branches)</option>
                                                        <?php endif; ?>
                                                    </select>
                                                </div>
                                                <?php if ($isOwner || $isAdmin): ?>
                                                    <div class="field field-full" id="transfer-other-destination-field" <?= $transferDestinationSelection === 'other' ? '' : 'hidden' ?>>
                                                        <label for="transfer-other-destination-name">External branch or recipient name</label>
                                                        <input
                                                            id="transfer-other-destination-name"
                                                            name="other_branch_name"
                                                            type="text"
                                                            maxlength="120"
                                                            autocomplete="off"
                                                            value="<?= esc(old('other_branch_name') ?? '') ?>"
                                                            placeholder="Enter a branch or person's name"
                                                            <?= $transferDestinationSelection === 'other' ? 'required' : 'disabled' ?>
                                                        >
                                                    </div>
                                                <?php endif; ?>
                                                <div class="field-full" id="transfer-compose-view">
                                                <div class="field field-full stock-in-product-search-wrap" id="transfer-product-combobox" <?= $transferDestinationSelection !== '' ? '' : 'hidden' ?>>
                                                    <label for="transfer-product-search">Product / batch</label>
                                                    <input id="transfer-product-search" type="search" autocomplete="off" value="<?= esc($transferProductLabel, 'attr') ?>" placeholder="Search product, brand, batch, or expiry" role="combobox" aria-autocomplete="list" aria-haspopup="listbox" aria-expanded="false" aria-controls="transfer-product-options" aria-describedby="transfer-product-status" <?= $transferItems === [] || $transferDestinationSelection === '' ? 'disabled' : 'required' ?>>
                                                    <div class="stock-in-product-dropdown" id="transfer-product-dropdown" hidden>
                                                        <div class="stock-in-product-options" id="transfer-product-options" role="listbox" aria-label="Matching source batches"></div>
                                                        <p class="stock-in-product-empty" id="transfer-product-empty" aria-hidden="true" hidden>No matching batches.</p>
                                                    </div>
                                                    <span class="sr-only" id="transfer-product-status" aria-live="polite"></span>
                                                </div>
                                                <select id="transfer-product" name="inventory_item_id" hidden>
                                                    <option value=""></option>
                                                    <?php foreach ($transferItems as $item): ?>
                                                        <option
                                                            value="<?= esc((string) $item['id']) ?>"
                                                            data-branch-id="<?= esc((string) $item['branch_id'], 'attr') ?>"
                                                            data-product-key="<?= esc($transferProductIdentityKeys[(string) $item['id']], 'attr') ?>"
                                                            data-product-name="<?= esc($transferProductNames[(string) $item['id']], 'attr') ?>"
                                                            data-expiry-label="<?= esc($transferExpiryLabels[(string) $item['id']], 'attr') ?>"
                                                            data-quantity="<?= esc((string) $item['quantity'], 'attr') ?>"
                                                            data-batch-number="<?= esc((string) $item['batch_number'], 'attr') ?>"
                                                            data-expiry="<?= esc((string) $item['expiry'], 'attr') ?>"
                                                            <?= (string) $item['id'] === $transferProductSelection ? 'selected' : '' ?>
                                                        ><?= esc($transferProductLabels[(string) $item['id']]) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <fieldset class="form-grid field-full transfer-detail-fields" id="transfer-detail-fields" <?= $transferDestinationSelection !== '' && $transferProductSelection !== '' ? '' : 'hidden disabled' ?>>
                                                    <legend class="sr-only">Transfer quantity and batch details</legend>
                                                    <div class="field">
                                                        <label for="transfer-quantity">Quantity to transfer</label>
                                                        <input id="transfer-quantity" name="quantity" type="number" min="1" max="4294967295" step="1" value="<?= esc(old('quantity') ?? '') ?>" required>
                                                    </div>
                                                    <div class="field">
                                                        <span class="transfer-available-label">Available to add</span>
                                                        <output id="transfer-available" class="transfer-readonly-field" aria-live="polite"></output>
                                                    </div>
                                                    <div class="field">
                                                        <label for="transfer-batch-number">Batch No. / Lot Number</label>
                                                        <input id="transfer-batch-number" type="text" readonly aria-readonly="true">
                                                    </div>
                                                    <div class="field">
                                                        <label for="transfer-expiry">Expiry date</label>
                                                        <input id="transfer-expiry" type="text" readonly aria-readonly="true">
                                                    </div>
                                                </fieldset>
                                                </div>
                                            </div>
                                            <section class="stock-in-review-view" id="transfer-review-view" aria-labelledby="transfer-review-title" hidden>
                                                <div class="stock-in-review-heading">
                                                    <h3 id="transfer-review-title">Review transfer products</h3>
                                                    <span class="stock-in-review-count" id="transfer-review-count">0 items</span>
                                                </div>
                                                <div class="stock-in-review-list" id="transfer-review-list"></div>
                                            </section>
                                            <p class="module-note" id="transfer-list-status" aria-live="polite" hidden></p>
                                            <div class="dialog-actions stock-in-compose-actions">
                                                <button class="secondary-button" id="cancel-transfer-dialog" type="button">Cancel</button>
                                                <button class="secondary-button" id="transfer-review-back" type="button" hidden>Back to products</button>
                                                <button class="primary-button" id="transfer-add-item" type="button" disabled>Add</button>
                                                <button class="primary-button" id="transfer-done" type="button" disabled>Done</button>
                                                <button class="primary-button" id="submit-transfer" type="submit" hidden disabled>Record Transfer</button>
                                            </div>
                                        </form>
                                    </div>
                                </dialog>
                            <?php endif; ?>
                        <?php elseif ($viewId === 'activity-logs'): ?>
                            <?php if ($isOwner): ?>
                                <section class="content-card" aria-labelledby="activity-log-heading">
                                    <h2 class="card-heading" id="activity-log-heading">Activity log</h2>
                                    <p class="card-description">Showing the 100 most recent sign-ins, inventory updates, and account changes. Expand an entry to review its details.</p>
                                    <div class="table-wrap activity-log-table-wrap" role="region" aria-label="Activity log entries" tabindex="0">
                                        <table class="activity-log-table">
                                            <thead><tr><th scope="col">Date</th><th scope="col">Actor</th><th scope="col">Action</th><th scope="col">Target</th><th scope="col">Details</th></tr></thead>
                                            <tbody>
                                                <?php foreach ($auditLogs as $auditLog): ?>
                                                    <?php
                                                    $createdAt = strtotime((string) $auditLog['created_at']);
                                                    $rawDetails = trim((string) ($auditLog['details'] ?? ''));
                                                    $details = $rawDetails === '' ? null : json_decode($rawDetails, true);
                                                    $detailCount = is_array($details) ? count($details) : 0;
                                                    $hasDetails = $detailCount > 0 || $rawDetails !== '';
                                                    $eventParts = explode('.', (string) $auditLog['event_type']);
                                                    $eventLabel = implode(' · ', array_map(
                                                        static fn (string $part): string => ucwords(str_replace('_', ' ', $part)),
                                                        $eventParts
                                                    ));
                                                    $eventType = (string) $auditLog['event_type'];
                                                    if ($eventType === 'inventory.stock_out') {
                                                        $eventLabel = 'Inventory · Record Transfer';
                                                    }
                                                    $relatedView = null;
                                                    $relatedViewLabel = null;
                                                    if ($eventType === 'inventory.stock_in') {
                                                        $relatedView = 'stock-in';
                                                        $relatedViewLabel = 'Open Stock Received history';
                                                    } elseif (str_starts_with($eventType, 'inventory.stock_out')) {
                                                        $relatedView = 'stock-out';
                                                        $relatedViewLabel = 'Open Record Transfer history';
                                                    } elseif (str_starts_with($eventType, 'inventory.')) {
                                                        $relatedView = 'inventory';
                                                        $relatedViewLabel = 'Open Inventory';
                                                    } elseif (str_starts_with($eventType, 'branch_transfer.')) {
                                                        $relatedView = 'stock-out';
                                                        $relatedViewLabel = 'Open Record Transfer';
                                                    } elseif ($eventType === 'sale.recorded') {
                                                        $relatedView = 'sales';
                                                        $relatedViewLabel = 'Open Sales';
                                                    } elseif (str_starts_with($eventType, 'user.') || str_starts_with($eventType, 'auth.')) {
                                                        $relatedView = 'user-management';
                                                        $relatedViewLabel = 'Open User Management';
                                                    }
                                                    $targetType = trim((string) ($auditLog['target_type'] ?? ''));
                                                    $targetLabel = $targetType === '' ? '' : ucwords(str_replace('_', ' ', $targetType));
                                                    ?>
                                                    <tr>
                                                        <td data-label="Date"><time class="activity-log-time" datetime="<?= esc(date(DATE_ATOM, $createdAt)) ?>"><span><?= esc(date('M j, Y', $createdAt)) ?></span><span><?= esc(date('g:i A', $createdAt)) ?></span></time></td>
                                                        <td class="activity-log-actor" data-label="Actor"><?= esc($auditLog['actor_display_name'] ?? 'System') ?></td>
                                                        <td data-label="Action"><span class="activity-log-event"><?= esc($eventLabel) ?></span></td>
                                                        <td data-label="Target">
                                                            <?php if ($targetLabel !== '' || ($auditLog['target_id'] ?? null) !== null): ?>
                                                                <span class="activity-log-target">
                                                                    <?php if ($targetLabel !== ''): ?><span><?= esc($targetLabel) ?></span><?php endif; ?>
                                                                    <?php if (($auditLog['target_id'] ?? null) !== null): ?><span class="activity-log-target-id">#<?= esc((string) $auditLog['target_id']) ?></span><?php endif; ?>
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="activity-log-empty">—</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td data-label="Details">
                                                            <?php if ($hasDetails): ?>
                                                                <details class="activity-log-details">
                                                                    <summary><?= $detailCount > 0 ? 'View ' . $detailCount . ' detail' . ($detailCount === 1 ? '' : 's') : 'View recorded details' ?></summary>
                                                                    <?php if (is_array($details) && $details !== []): ?>
                                                                        <dl class="audit-details">
                                                                            <?php foreach ($details as $detailKey => $detailValue): ?>
                                                                                <?php
                                                                                $detailLabel = ucwords(str_replace('_', ' ', (string) $detailKey));
                                                                                $detailLabel = str_replace(' Id', ' ID', $detailLabel);
                                                                                if (is_bool($detailValue)) {
                                                                                    $detailText = $detailValue ? 'Yes' : 'No';
                                                                                } elseif (is_array($detailValue)) {
                                                                                    $detailParts = array_map(static function ($item): string {
                                                                                        if (is_scalar($item)) {
                                                                                            return (string) $item;
                                                                                        }
                                                                                        $encoded = json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                                                                                        return $encoded === false ? '' : $encoded;
                                                                                    }, $detailValue);
                                                                                    $detailText = $detailParts === [] ? '—' : implode(', ', $detailParts);
                                                                                } elseif ($detailValue === null || $detailValue === '') {
                                                                                    $detailText = '—';
                                                                                } else {
                                                                                    $detailText = (string) $detailValue;
                                                                                }
                                                                                ?>
                                                                                <div><dt><?= esc($detailLabel) ?></dt><dd><?= esc($detailText) ?></dd></div>
                                                                            <?php endforeach; ?>
                                                                        </dl>
                                                                    <?php else: ?>
                                                                        <p class="activity-log-raw-details"><?= esc($rawDetails) ?></p>
                                                                    <?php endif; ?>
                                                                </details>
                                                            <?php else: ?>
                                                                <span class="activity-log-empty">No additional details</span>
                                                            <?php endif; ?>
                                                            <?php if ($relatedView !== null): ?>
                                                                <a class="activity-log-view-link" href="#<?= esc($relatedView, 'attr') ?>" data-view-link="<?= esc($relatedView, 'attr') ?>"><?= esc($relatedViewLabel) ?></a>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                <?php if ($auditLogs === []): ?>
                                                    <tr class="activity-log-empty-row"><td class="empty-row" colspan="5">No activity has been recorded yet.</td></tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </section>
                            <?php endif; ?>
                        <?php elseif ($viewId !== 'suppliers'): ?>
                            <div class="content-card">
                                <div class="module-placeholder">
                                    <div><?= esc($viewTitle) ?> module<span>This section is ready for its feature implementation.</span></div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php endforeach; ?>
            </main>
            <dialog class="account-dialog" id="discard-draft-dialog" aria-labelledby="discard-draft-title" aria-describedby="discard-draft-description">
                <div class="dialog-content">
                    <h2 class="card-heading" id="discard-draft-title">Discard added products?</h2>
                    <p class="card-description" id="discard-draft-description">If you cancel now, the products in your review list will be discarded. This cannot be undone.</p>
                    <div class="dialog-actions">
                        <button class="secondary-button" id="keep-draft-button" type="button" autofocus>Keep editing</button>
                        <button class="branch-delete-confirm" id="confirm-discard-draft" type="button">Discard products</button>
                    </div>
                </div>
            </dialog>
        </div>
    </div>

    <script>
        (() => {
            document.querySelectorAll('.notice-dismiss').forEach((button) => {
                button.addEventListener('click', () => {
                    const notice = button.closest('.notice--flash');
                    if (notice) {
                        notice.remove();
                    }
                });
            });

            const discardDraftDialog = document.getElementById('discard-draft-dialog');
            const keepDraftButton = document.getElementById('keep-draft-button');
            const confirmDiscardDraftButton = document.getElementById('confirm-discard-draft');
            let pendingCancelButton = null;

            document.addEventListener('click', (event) => {
                const target = event.target;
                if (!(target instanceof Element)) {
                    return;
                }
                const cancelButton = target.closest('button[id^="cancel-"]');
                const form = cancelButton ? cancelButton.closest('form') : null;
                if (!form) {
                    return;
                }

                const stagedItemsInput = form.id === 'stock-in-form'
                    ? document.getElementById('stock-in-items-json')
                    : form.id === 'transfer-form'
                        ? document.getElementById('transfer-batch-items-json')
                        : null;
                const hasStagedItems = stagedItemsInput
                    && stagedItemsInput.value.trim() !== ''
                    && stagedItemsInput.value.trim() !== '[]';
                const hasSaleItems = form.id === 'record-sale-form'
                    && document.querySelectorAll('#sale-cart-lines > tr').length > 0;
                if (hasStagedItems || hasSaleItems) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    pendingCancelButton = cancelButton;
                    discardDraftDialog.showModal();
                    return;
                }

                form.reset();
                form.querySelectorAll('input, select, textarea').forEach((control) => {
                    control.setCustomValidity('');
                });
            }, true);

            keepDraftButton.addEventListener('click', () => {
                pendingCancelButton = null;
                discardDraftDialog.close();
            });
            confirmDiscardDraftButton.addEventListener('click', () => {
                const cancelButton = pendingCancelButton;
                pendingCancelButton = null;
                discardDraftDialog.close();
                if (!cancelButton || !cancelButton.isConnected) {
                    return;
                }

                const form = cancelButton.closest('form');
                const parentDialog = form ? form.closest('dialog') : null;
                if (!form || !parentDialog) {
                    return;
                }

                form.reset();
                form.querySelectorAll('input, select, textarea').forEach((control) => {
                    control.setCustomValidity('');
                });
                parentDialog.close();
            });
            discardDraftDialog.addEventListener('cancel', (event) => {
                event.preventDefault();
                pendingCancelButton = null;
                discardDraftDialog.close();
            });
            discardDraftDialog.addEventListener('click', (event) => {
                if (event.target === discardDraftDialog) {
                    pendingCancelButton = null;
                    discardDraftDialog.close();
                }
            });

            const appShell = document.querySelector('.app-shell');
            const notificationCenter = document.getElementById('notification-center');
            const notificationToggle = document.getElementById('notification-toggle');
            const notificationPanel = document.getElementById('notification-panel');
            const notificationList = document.getElementById('notification-list');
            const notificationCount = document.getElementById('notification-count');
            const notificationFeedUrl = <?= json_encode(site_url('owner/notifications')) ?>;
            const notificationReadUrl = <?= json_encode(site_url('owner/notifications')) ?>;
            const notificationCsrfTokenName = <?= json_encode(csrf_token()) ?>;
            const displayNamePrompt = document.getElementById('display-name-prompt');
            const skipDisplayNamePromptButton = document.getElementById('skip-display-name-prompt');
            const displayNamePromptInput = document.getElementById('display-name-prompt-input');
            if (displayNamePrompt) {
                displayNamePrompt.showModal();
                if (displayNamePromptInput) {
                    displayNamePromptInput.focus();
                }
                if (skipDisplayNamePromptButton) {
                    skipDisplayNamePromptButton.addEventListener('click', () => displayNamePrompt.close());
                }
            }

            const sidebarLogoToggle = document.getElementById('sidebar-logo-toggle');
            const topbarLogoToggle = document.getElementById('topbar-logo-toggle');
            const sidebar = document.querySelector('.sidebar');
            const branchesDialog = document.getElementById('branches-dialog');
            const openBranchesDialogButton = document.getElementById('open-branches-dialog');
            const closeBranchesDialogButton = document.getElementById('close-branches-dialog');
            const showAddBranchButton = document.getElementById('show-add-branch');
            const branchCreateDialog = document.getElementById('branch-create-dialog');
            const closeBranchCreateDialogButton = document.getElementById('close-branch-create-dialog');
            const cancelAddBranchButton = document.getElementById('cancel-add-branch');
            const branchCreateForm = document.getElementById('branch-create-form');
            const branchNameInput = document.getElementById('new-branch-name');
            const branchAddressInput = document.getElementById('new-branch-address');
            const branchLogoInput = document.getElementById('new-branch-logo');
            const branchLogoName = document.getElementById('new-branch-logo-name');
            const branchLogoPreview = document.getElementById('new-branch-logo-preview');
            const branchLogoPreviewImage = document.getElementById('new-branch-logo-preview-image');
            const removeBranchLogoButton = document.getElementById('remove-new-branch-logo');
            const branchEditLogoInput = document.getElementById('edit-branch-logo');
            const branchEditLogoName = document.getElementById('edit-branch-logo-name');
            const branchEditLogoPreview = document.getElementById('edit-branch-logo-preview');
            const branchEditLogoPreviewImage = document.getElementById('edit-branch-logo-preview-image');
            const removeBranchEditLogoButton = document.getElementById('remove-edit-branch-logo');
            const reopenBranchesDialog = <?= session()->getFlashdata('reopen_branches_dialog') ? 'true' : 'false' ?>;
            const reopenBranchCreate = <?= ! empty($reopenBranchCreate) ? 'true' : 'false' ?>;
            const reopenBranchEditId = <?= (int) $reopenBranchEditId ?>;
            const reopenBranchEditName = <?= json_encode(old('branch_name'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
            const reopenBranchEditAddress = <?= json_encode(old('branch_address'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

            const setupBranchLogoPreview = (input, fileName, preview, image, removeButton) => {
                if (!input || !fileName || !preview || !image || !removeButton) {
                    return () => {};
                }

                let previewUrl = null;
                const clearSelection = () => {
                    if (previewUrl !== null) {
                        URL.revokeObjectURL(previewUrl);
                        previewUrl = null;
                    }
                    input.value = '';
                    image.removeAttribute('src');
                    preview.hidden = true;
                    fileName.textContent = 'No photo selected';
                };
                input.addEventListener('change', () => {
                    if (previewUrl !== null) {
                        URL.revokeObjectURL(previewUrl);
                        previewUrl = null;
                    }
                    image.removeAttribute('src');
                    preview.hidden = true;

                    const file = input.files && input.files[0];
                    if (!file) {
                        fileName.textContent = 'No photo selected';
                        return;
                    }

                    previewUrl = URL.createObjectURL(file);
                    image.src = previewUrl;
                    preview.hidden = false;
                    fileName.textContent = file.name;
                });
                removeButton.addEventListener('click', clearSelection);

                return clearSelection;
            };
            const clearNewBranchLogoSelection = setupBranchLogoPreview(
                branchLogoInput,
                branchLogoName,
                branchLogoPreview,
                branchLogoPreviewImage,
                removeBranchLogoButton
            );
            const clearBranchEditLogoSelection = setupBranchLogoPreview(
                branchEditLogoInput,
                branchEditLogoName,
                branchEditLogoPreview,
                branchEditLogoPreviewImage,
                removeBranchEditLogoButton
            );

            function setNavigationVisible(visible) {
                appShell.classList.toggle('sidebar-hidden', !visible);
                sidebar.inert = !visible;
                [sidebarLogoToggle, topbarLogoToggle].forEach((button) => {
                    button.setAttribute('aria-expanded', String(visible));
                    button.setAttribute('aria-label', visible ? 'Hide navigation' : 'Show navigation');
                });
            }

            sidebarLogoToggle.addEventListener('click', () => setNavigationVisible(false));
            topbarLogoToggle.addEventListener('click', () => setNavigationVisible(true));

            if (notificationCenter && notificationToggle && notificationPanel && notificationList && notificationCount) {
                let notificationRequestActive = false;

                const updateNotificationCsrf = (hash) => {
                    if (typeof hash !== 'string' || hash === '') {
                        return;
                    }
                    document.querySelectorAll(`input[name="${notificationCsrfTokenName}"]`).forEach((input) => {
                        input.value = hash;
                    });
                };

                const renderNotifications = (notifications) => {
                    notificationList.replaceChildren();
                    if (notifications.length === 0) {
                        const emptyState = document.createElement('p');
                        emptyState.className = 'notification-empty';
                        emptyState.textContent = 'No notifications yet.';
                        notificationList.appendChild(emptyState);
                        return;
                    }

                    notifications.forEach((notification) => {
                        const item = document.createElement('button');
                        item.type = 'button';
                        item.className = `notification-entry${notification.is_read ? '' : ' is-unread'}`;
                        item.dataset.notificationId = String(notification.id);
                        item.dataset.notificationUrl = notification.url;

                        const title = document.createElement('span');
                        title.className = 'notification-entry-title';
                        title.textContent = notification.title;
                        const message = document.createElement('span');
                        message.className = 'notification-entry-message';
                        message.textContent = notification.message;
                        const createdAt = document.createElement('span');
                        createdAt.className = 'notification-entry-time';
                        const timestamp = new Date(String(notification.created_at).replace(' ', 'T'));
                        createdAt.textContent = Number.isNaN(timestamp.getTime()) ? '' : timestamp.toLocaleString();
                        item.append(title, message, createdAt);
                        notificationList.appendChild(item);
                    });
                };

                const refreshNotifications = async () => {
                    if (notificationRequestActive) {
                        return;
                    }
                    notificationRequestActive = true;
                    try {
                        const response = await fetch(notificationFeedUrl, {
                            headers: { Accept: 'application/json' },
                            cache: 'no-store',
                            credentials: 'same-origin'
                        });
                        const payload = await response.json();
                        if (!response.ok) {
                            throw new Error(payload.error || 'Could not load notifications.');
                        }
                        const notifications = Array.isArray(payload.notifications) ? payload.notifications : [];
                        const unreadCount = Number(payload.unread_count) || 0;
                        notificationCount.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
                        notificationCount.hidden = unreadCount === 0;
                        renderNotifications(notifications);
                    } catch (error) {
                        console.error('Notification refresh failed:', error);
                    } finally {
                        notificationRequestActive = false;
                    }
                };

                notificationToggle.addEventListener('click', () => {
                    const isExpanded = notificationToggle.getAttribute('aria-expanded') === 'true';
                    notificationToggle.setAttribute('aria-expanded', String(!isExpanded));
                    notificationPanel.hidden = isExpanded;
                    if (!isExpanded) {
                        refreshNotifications();
                    }
                });
                notificationList.addEventListener('click', async (event) => {
                    const item = event.target.closest('[data-notification-id]');
                    if (!item) {
                        return;
                    }

                    try {
                        const tokenInput = document.querySelector(`input[name="${notificationCsrfTokenName}"]`);
                        const response = await fetch(`${notificationReadUrl}/${encodeURIComponent(item.dataset.notificationId)}/read`, {
                            method: 'POST',
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': tokenInput ? tokenInput.value : ''
                            },
                            credentials: 'same-origin'
                        });
                        const payload = await response.json();
                        updateNotificationCsrf(payload.csrfHash);
                        if (!response.ok) {
                            throw new Error(payload.error || 'Could not open this notification.');
                        }
                        window.location.assign(item.dataset.notificationUrl);
                    } catch (error) {
                        console.error('Notification could not be opened:', error);
                    }
                });
                document.addEventListener('click', (event) => {
                    if (!notificationCenter.contains(event.target)) {
                        notificationPanel.hidden = true;
                        notificationToggle.setAttribute('aria-expanded', 'false');
                    }
                });
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && !notificationPanel.hidden) {
                        notificationPanel.hidden = true;
                        notificationToggle.setAttribute('aria-expanded', 'false');
                        notificationToggle.focus();
                    }
                });
                refreshNotifications();
                window.setInterval(() => {
                    if (document.visibilityState === 'visible') {
                        refreshNotifications();
                    }
                }, 30000);
            }

            if (branchesDialog && openBranchesDialogButton && closeBranchesDialogButton && showAddBranchButton && branchCreateDialog && closeBranchCreateDialogButton && cancelAddBranchButton && branchCreateForm && branchNameInput && branchAddressInput && branchLogoInput && branchLogoName) {
                openBranchesDialogButton.addEventListener('click', () => branchesDialog.showModal());
                closeBranchesDialogButton.addEventListener('click', () => branchesDialog.close());
                branchesDialog.addEventListener('click', (event) => {
                    if (event.target === branchesDialog) {
                        branchesDialog.close();
                    }
                });
                showAddBranchButton.addEventListener('click', () => {
                    branchCreateDialog.showModal();
                    showAddBranchButton.setAttribute('aria-expanded', 'true');
                    branchNameInput.focus();
                });
                cancelAddBranchButton.addEventListener('click', () => {
                    branchCreateDialog.close();
                    branchNameInput.value = '';
                    branchAddressInput.value = '';
                    clearNewBranchLogoSelection();
                    showAddBranchButton.setAttribute('aria-expanded', 'false');
                    showAddBranchButton.focus();
                });
                closeBranchCreateDialogButton.addEventListener('click', () => {
                    branchCreateDialog.close();
                    showAddBranchButton.setAttribute('aria-expanded', 'false');
                    showAddBranchButton.focus();
                });
                branchCreateDialog.addEventListener('click', (event) => {
                    if (event.target === branchCreateDialog) {
                        branchCreateDialog.close();
                        showAddBranchButton.setAttribute('aria-expanded', 'false');
                        showAddBranchButton.focus();
                    }
                });
                branchCreateDialog.addEventListener('cancel', () => {
                    showAddBranchButton.setAttribute('aria-expanded', 'false');
                });
                if (reopenBranchesDialog) {
                    branchesDialog.showModal();
                }
            }

            const branchEditDialog = document.getElementById('branch-edit-dialog');
            const branchEditForm = document.getElementById('branch-edit-form');
            const branchEditNameInput = document.getElementById('edit-branch-name');
            const branchEditAddressInput = document.getElementById('edit-branch-address');
            const closeBranchEditDialogButton = document.getElementById('close-branch-edit-dialog');
            const cancelBranchEditButton = document.getElementById('cancel-branch-edit');
            if (branchEditDialog && branchEditForm && branchEditNameInput && branchEditAddressInput && branchEditLogoInput && closeBranchEditDialogButton && cancelBranchEditButton) {
                document.querySelectorAll('.branch-edit-button').forEach((button) => {
                    button.addEventListener('click', () => {
                        if (!button.dataset.editUrl) {
                            return;
                        }

                        branchEditForm.action = button.dataset.editUrl;
                        branchEditNameInput.value = button.dataset.branchName || '';
                        branchEditAddressInput.value = button.dataset.branchAddress || '';
                        clearBranchEditLogoSelection();
                        branchEditDialog.showModal();
                        branchEditNameInput.focus();
                    });
                });
                closeBranchEditDialogButton.addEventListener('click', () => branchEditDialog.close());
                cancelBranchEditButton.addEventListener('click', () => branchEditDialog.close());
                branchEditDialog.addEventListener('click', (event) => {
                    if (event.target === branchEditDialog) {
                        branchEditDialog.close();
                    }
                });
            }

            const branchDeleteDialog = document.getElementById('branch-delete-dialog');
            const branchDeleteName = document.getElementById('branch-delete-name');
            const closeBranchDeleteDialogButton = document.getElementById('close-branch-delete-dialog');
            const cancelBranchDeleteButton = document.getElementById('cancel-branch-delete');
            const confirmBranchDeleteButton = document.getElementById('confirm-branch-delete');
            let pendingBranchDeleteForm = null;
            let confirmedBranchDeleteForm = null;
            if (branchDeleteDialog && branchDeleteName && closeBranchDeleteDialogButton && cancelBranchDeleteButton && confirmBranchDeleteButton) {
                const cancelBranchDeletion = () => {
                    pendingBranchDeleteForm = null;
                    branchDeleteDialog.close();
                };
                document.querySelectorAll('.branch-delete-form').forEach((form) => {
                    form.addEventListener('submit', (event) => {
                        if (form === confirmedBranchDeleteForm) {
                            confirmedBranchDeleteForm = null;
                            return;
                        }

                        const button = form.querySelector('[data-confirm-branch-delete]');
                        if (!button) {
                            return;
                        }

                        event.preventDefault();
                        pendingBranchDeleteForm = form;
                        branchDeleteName.textContent = button.dataset.confirmBranchDelete;
                        branchDeleteDialog.showModal();
                        cancelBranchDeleteButton.focus();
                    });
                });
                closeBranchDeleteDialogButton.addEventListener('click', cancelBranchDeletion);
                cancelBranchDeleteButton.addEventListener('click', cancelBranchDeletion);
                confirmBranchDeleteButton.addEventListener('click', () => {
                    if (!pendingBranchDeleteForm) {
                        return;
                    }

                    confirmedBranchDeleteForm = pendingBranchDeleteForm;
                    pendingBranchDeleteForm = null;
                    branchDeleteDialog.close();
                    confirmedBranchDeleteForm.requestSubmit();
                });
                branchDeleteDialog.addEventListener('cancel', () => {
                    pendingBranchDeleteForm = null;
                });
                branchDeleteDialog.addEventListener('click', (event) => {
                    if (event.target === branchDeleteDialog) {
                        cancelBranchDeletion();
                    }
                });
            }

            const links = Array.from(document.querySelectorAll('[data-view-link]'));
            const panels = Array.from(document.querySelectorAll('[data-view-panel]'));
            const purchaserViews = <?= $currentUser['role'] === 'purchaser' ? '["inventory", "settings"]' : 'null' ?>;

            function showView(viewId) {
                const requestedView = purchaserViews && !purchaserViews.includes(viewId) ? 'inventory' : viewId;
                const panel = panels.find((item) => item.dataset.viewPanel === requestedView);
                const view = panel ? requestedView : (purchaserViews ? 'inventory' : 'dashboard');

                panels.forEach((item) => {
                    item.hidden = item.dataset.viewPanel !== view;
                });

                links.forEach((link) => {
                    if (link.dataset.viewLink === view) {
                        link.setAttribute('aria-current', 'page');
                    } else {
                        link.removeAttribute('aria-current');
                    }
                });
            }

            links.forEach((link) => {
                link.addEventListener('click', (event) => {
                    const view = link.dataset.viewLink;
                    if (!view) {
                        return;
                    }

                    event.preventDefault();
                    showView(view);
                    history.replaceState(null, '', `#${view}`);
                });
            });

            window.addEventListener('hashchange', () => showView(window.location.hash.slice(1)));
            showView(window.location.hash.slice(1) || (purchaserViews ? 'inventory' : 'dashboard'));

            const supplierCreateDialog = document.getElementById('supplier-create-dialog');
            const supplierEditDialog = document.getElementById('supplier-edit-dialog');
            const supplierDeleteDialog = document.getElementById('supplier-delete-dialog');
            const supplierEditForm = document.getElementById('supplier-edit-form');
            const supplierEditName = document.getElementById('edit-supplier-name');
            const supplierEditStatus = document.getElementById('edit-supplier-status');
            const supplierDeleteMessage = document.getElementById('supplier-delete-message');
            let pendingSupplierDeleteForm = null;
            let confirmedSupplierDeleteForm = null;

            const openSupplierCreateButton = document.getElementById('open-supplier-create');
            if (supplierCreateDialog && openSupplierCreateButton) {
                openSupplierCreateButton.addEventListener('click', () => supplierCreateDialog.showModal());
                document.getElementById('close-supplier-create').addEventListener('click', () => supplierCreateDialog.close());
                document.getElementById('cancel-supplier-create').addEventListener('click', () => supplierCreateDialog.close());
            }

            if (supplierEditDialog && supplierEditForm && supplierEditName && supplierEditStatus) {
                document.querySelectorAll('[data-edit-supplier]').forEach((button) => {
                    button.addEventListener('click', () => {
                        supplierEditForm.action = button.dataset.editUrl;
                        supplierEditName.value = button.dataset.supplierName || '';
                        supplierEditStatus.value = button.dataset.supplierStatus || 'Active';
                        supplierEditDialog.showModal();
                        supplierEditName.focus();
                    });
                });
                document.getElementById('close-supplier-edit').addEventListener('click', () => supplierEditDialog.close());
                document.getElementById('cancel-supplier-edit').addEventListener('click', () => supplierEditDialog.close());
            }

            document.querySelectorAll('[data-open-supplier-history]').forEach((button) => {
                button.addEventListener('click', () => {
                    const dialog = document.getElementById(`supplier-history-${button.dataset.openSupplierHistory}`);
                    if (dialog) {
                        dialog.showModal();
                    }
                });
            });
            document.querySelectorAll('[data-close-supplier-history]').forEach((button) => {
                button.addEventListener('click', () => {
                    const dialog = document.getElementById(`supplier-history-${button.dataset.closeSupplierHistory}`);
                    if (dialog) {
                        dialog.close();
                    }
                });
            });

            document.querySelectorAll('.supplier-upload-form input[type="file"]').forEach((input) => {
                input.addEventListener('change', () => {
                    if (input.files && input.files.length > 0) {
                        input.form.requestSubmit();
                    }
                });
            });

            if (supplierDeleteDialog && supplierDeleteMessage) {
                document.querySelectorAll('[data-supplier-delete-confirm]').forEach((form) => {
                    form.addEventListener('submit', (event) => {
                        if (confirmedSupplierDeleteForm === form) {
                            confirmedSupplierDeleteForm = null;
                            return;
                        }
                        event.preventDefault();
                        pendingSupplierDeleteForm = form;
                        supplierDeleteMessage.textContent = form.dataset.confirmMessage || 'This action cannot be undone.';
                        supplierDeleteDialog.showModal();
                        document.getElementById('cancel-supplier-delete').focus();
                    });
                });
                document.getElementById('cancel-supplier-delete').addEventListener('click', () => {
                    pendingSupplierDeleteForm = null;
                    supplierDeleteDialog.close();
                });
                document.getElementById('confirm-supplier-delete').addEventListener('click', () => {
                    if (!pendingSupplierDeleteForm) {
                        return;
                    }
                    confirmedSupplierDeleteForm = pendingSupplierDeleteForm;
                    pendingSupplierDeleteForm = null;
                    supplierDeleteDialog.close();
                    confirmedSupplierDeleteForm.requestSubmit();
                });
                supplierDeleteDialog.addEventListener('cancel', () => {
                    pendingSupplierDeleteForm = null;
                });
                supplierDeleteDialog.addEventListener('click', (event) => {
                    if (event.target === supplierDeleteDialog) {
                        pendingSupplierDeleteForm = null;
                        supplierDeleteDialog.close();
                    }
                });
            }

            if (reopenBranchCreate && reopenBranchEditId === 0 && branchCreateDialog && branchesDialog && branchNameInput && showAddBranchButton) {
                showView('user-management');
                history.replaceState(null, '', '#user-management');
                if (!branchesDialog.open) {
                    branchesDialog.showModal();
                }
                showAddBranchButton.setAttribute('aria-expanded', 'true');
                branchCreateDialog.showModal();
                branchNameInput.focus();
            }

            if (reopenBranchEditId > 0) {
                const branchEditButton = Array.from(document.querySelectorAll('.branch-edit-button'))
                    .find((button) => button.dataset.branchId === String(reopenBranchEditId));
                if (branchEditButton && branchEditDialog && branchEditForm && branchEditNameInput && branchEditAddressInput && branchEditLogoInput && branchesDialog) {
                    showView('user-management');
                    history.replaceState(null, '', '#user-management');
                    if (!branchesDialog.open) {
                        branchesDialog.showModal();
                    }
                    branchEditForm.action = branchEditButton.dataset.editUrl;
                    branchEditNameInput.value = typeof reopenBranchEditName === 'string'
                        ? reopenBranchEditName
                        : (branchEditButton.dataset.branchName || '');
                    branchEditAddressInput.value = typeof reopenBranchEditAddress === 'string'
                        ? reopenBranchEditAddress
                        : (branchEditButton.dataset.branchAddress || '');
                    clearBranchEditLogoSelection();
                    branchEditDialog.showModal();
                    branchEditNameInput.focus();
                }
            }

            const inventorySearch = document.getElementById('inventory-search');
            const inventoryCategoryFilter = document.getElementById('inventory-category-filter');
            const lowStockFilterButton = document.getElementById('low-stock-filter');
            const inventoryFilterStatus = document.getElementById('inventory-filter-status');
            const inventoryRows = Array.from(document.querySelectorAll('#inventory [data-inventory-row]'));
            const inventoryFilterEmptyRow = document.querySelector('#inventory [data-inventory-filter-empty]');
            let showLowStockOnly = false;

            const filterInventoryRows = () => {
                const query = inventorySearch ? inventorySearch.value.trim().toLowerCase() : '';
                const category = inventoryCategoryFilter ? inventoryCategoryFilter.value : '';
                const categoryLabel = inventoryCategoryFilter && category
                    ? inventoryCategoryFilter.selectedOptions[0].textContent.trim()
                    : '';
                const threshold = lowStockFilterButton ? Number(lowStockFilterButton.dataset.lowStockThreshold) : 0;
                let visibleRows = 0;

                inventoryRows.forEach((row) => {
                    const matchesSearch = row.dataset.search.includes(query);
                    const matchesCategory = !category || row.dataset.category === category;
                    const matchesStock = !showLowStockOnly || Number(row.dataset.quantity) <= threshold;
                    const matchesFilters = matchesSearch && matchesCategory && matchesStock;
                    row.classList.toggle('inventory-row--low-stock', showLowStockOnly && matchesFilters);
                    row.hidden = !matchesFilters;
                    if (!row.hidden) {
                        visibleRows += 1;
                    }
                });

                if (inventoryFilterEmptyRow) {
                    inventoryFilterEmptyRow.hidden = inventoryRows.length === 0 || visibleRows > 0;
                }
                if (inventoryFilterStatus) {
                    const activeFilters = [];
                    if (showLowStockOnly) {
                        activeFilters.push('low-stock');
                    }
                    if (categoryLabel) {
                        activeFilters.push(`${categoryLabel} category`);
                    }
                    if (query) {
                        activeFilters.push('matching the search');
                    }
                    inventoryFilterStatus.textContent = activeFilters.length
                        ? `Showing ${visibleRows} inventory items (${activeFilters.join(', ')}).`
                        : '';
                }
            };

            if (inventorySearch) {
                inventorySearch.addEventListener('input', filterInventoryRows);
            }
            if (inventoryCategoryFilter) {
                inventoryCategoryFilter.addEventListener('change', filterInventoryRows);
            }
            if (lowStockFilterButton) {
                lowStockFilterButton.addEventListener('click', () => {
                    showLowStockOnly = !showLowStockOnly;
                    lowStockFilterButton.setAttribute('aria-pressed', String(showLowStockOnly));
                    filterInventoryRows();
                });
            }

            const editInventoryDialog = document.getElementById('edit-inventory-dialog');
            const editInventoryForm = document.getElementById('edit-inventory-form');
            const closeEditInventoryDialogButton = document.getElementById('close-edit-inventory-dialog');
            const cancelEditInventoryDialogButton = document.getElementById('cancel-edit-inventory-dialog');
            const editInventoryImagePreview = document.getElementById('edit-inventory-image-preview');
            const editInventoryNoExpiry = document.getElementById('edit-inventory-no-expiry');
            if (editInventoryDialog && editInventoryForm && editInventoryImagePreview) {
                document.querySelectorAll('.edit-inventory-button').forEach((button) => {
                    button.addEventListener('click', () => {
                        const itemId = button.dataset.inventoryId;
                        if (!itemId) {
                            return;
                        }

                        editInventoryForm.action = `<?= site_url('owner/inventory') ?>/${encodeURIComponent(itemId)}`;
                        editInventoryForm.elements.generics_name.value = button.dataset.genericsName || '';
                        editInventoryForm.elements.brand_name.value = button.dataset.brandName || '';
                        editInventoryForm.elements.manufactured_by.value = button.dataset.manufacturedBy || '';
                        editInventoryForm.elements.category.value = button.dataset.category === 'Generic'
                            ? 'Generics'
                            : (button.dataset.category || 'Generics');
                        editInventoryForm.elements.strength_dosage.value = button.dataset.strengthDosage || '';
                        editInventoryForm.elements.expiry.value = button.dataset.expiry || '';
                        editInventoryNoExpiry.checked = !button.dataset.expiry;
                        editInventoryNoExpiry.dispatchEvent(new Event('change'));
                        editInventoryForm.elements.batch_number.value = button.dataset.batchNumber || '';
                        editInventoryForm.elements.supplier.value = button.dataset.supplier || '';
                        editInventoryForm.elements.quantity.value = button.dataset.quantity || '0';
                        editInventoryForm.elements.cost_price.value = button.dataset.costPrice || '';
                        editInventoryForm.elements.srp.value = button.dataset.srp || '';
                        editInventoryForm.elements.product_image.value = '';
                        editInventoryImagePreview.replaceChildren();
                        editInventoryImagePreview.hidden = !button.dataset.imageUrl;
                        if (button.dataset.imageUrl) {
                            const image = document.createElement('img');
                            image.className = 'inventory-edit-image-preview';
                            image.src = button.dataset.imageUrl;
                            image.alt = 'Current inventory item image';
                            editInventoryImagePreview.append(image);
                        }
                        editInventoryDialog.showModal();
                    });
                });

                if (closeEditInventoryDialogButton) {
                    closeEditInventoryDialogButton.addEventListener('click', () => editInventoryDialog.close());
                }
                if (cancelEditInventoryDialogButton) {
                    cancelEditInventoryDialogButton.addEventListener('click', () => editInventoryDialog.close());
                }
                editInventoryDialog.addEventListener('click', (event) => {
                    if (event.target === editInventoryDialog) {
                        editInventoryDialog.close();
                    }
                });
            }

            const inventoryImageInput = document.getElementById('inventory-image');
            const inventoryImagePreview = document.getElementById('inventory-image-preview');
            const inventoryImagePreviewWrap = document.getElementById('inventory-image-preview-wrap');
            const inventoryImageFilename = document.getElementById('inventory-image-filename');
            const removeInventoryImagePreviewButton = document.getElementById('remove-inventory-image-preview');
            if (inventoryImageInput && inventoryImagePreview && inventoryImagePreviewWrap && inventoryImageFilename && removeInventoryImagePreviewButton) {
                let previewUrl = null;
                const clearSelectedImage = () => {
                    if (previewUrl !== null) {
                        URL.revokeObjectURL(previewUrl);
                        previewUrl = null;
                    }
                    inventoryImageInput.value = '';
                    inventoryImagePreview.removeAttribute('src');
                    inventoryImagePreviewWrap.hidden = true;
                    inventoryImageFilename.textContent = 'No image selected';
                };
                inventoryImageInput.addEventListener('change', () => {
                    if (previewUrl !== null) {
                        URL.revokeObjectURL(previewUrl);
                        previewUrl = null;
                    }

                    const image = inventoryImageInput.files && inventoryImageInput.files[0];
                    if (!image) {
                        clearSelectedImage();
                        return;
                    }

                    previewUrl = URL.createObjectURL(image);
                    inventoryImagePreview.src = previewUrl;
                    inventoryImagePreviewWrap.hidden = false;
                    inventoryImageFilename.textContent = image.name;
                });
                removeInventoryImagePreviewButton.addEventListener('click', clearSelectedImage);
            }
            const accountDialog = document.getElementById('account-dialog');
            const openDialogButton = document.getElementById('open-account-dialog');
            const closeDialogButton = document.getElementById('close-account-dialog');
            const cancelDialogButton = document.getElementById('cancel-account-dialog');
            const profileDetailsForm = document.getElementById('profile-details-form');
            const editProfileDetailsButton = document.getElementById('edit-profile-details');
            const cancelProfileEditButton = document.getElementById('cancel-profile-edit');
            const newUserRoleSelect = document.getElementById('new-role');
            const newUserBranchesField = document.getElementById('new-user-branches-field');
            const newUserBranchesSelect = document.getElementById('new-user-branches');
            const ownerBranchNote = document.getElementById('owner-branch-note');
            const editUserDialog = document.getElementById('edit-user-dialog');
            const editUserForm = document.getElementById('edit-user-form');
            const editUserUsername = document.getElementById('edit-user-username');
            const editUserRole = document.getElementById('edit-user-role');
            const editUserBranches = document.getElementById('edit-user-branches');
            const closeEditUserDialogButton = document.getElementById('close-edit-user-dialog');
            const cancelEditUserDialogButton = document.getElementById('cancel-edit-user-dialog');
            const syncBranchAssignmentRequired = (branchList, allowEmpty) => {
                if (!branchList) {
                    return;
                }
                const checkboxes = Array.from(branchList.querySelectorAll('input[name="branch_ids[]"]'));
                const hasSelection = checkboxes.some((checkbox) => checkbox.checked);
                checkboxes.forEach((checkbox, index) => {
                    checkbox.required = !allowEmpty && !hasSelection && index === 0;
                });
            };
            if (profileDetailsForm && editProfileDetailsButton && cancelProfileEditButton) {
                editProfileDetailsButton.addEventListener('click', () => {
                    profileDetailsForm.hidden = false;
                    editProfileDetailsButton.hidden = true;
                    editProfileDetailsButton.setAttribute('aria-expanded', 'true');
                    const firstInput = profileDetailsForm.querySelector('input:not([type="hidden"])');
                    if (firstInput) {
                        firstInput.focus();
                    }
                });
                cancelProfileEditButton.addEventListener('click', () => {
                    profileDetailsForm.reset();
                    profileDetailsForm.hidden = true;
                    editProfileDetailsButton.hidden = false;
                    editProfileDetailsButton.setAttribute('aria-expanded', 'false');
                    editProfileDetailsButton.focus();
                });
            }
            const inventoryDialog = document.getElementById('inventory-dialog');
            const createInventoryForm = document.getElementById('create-inventory-form');
            document.querySelectorAll('[data-no-expiry-toggle]').forEach((checkbox) => {
                const expiryInput = document.getElementById(checkbox.dataset.expiryInput || '');
                if (!expiryInput) {
                    return;
                }
                const updateExpiryInput = () => {
                    expiryInput.required = !checkbox.checked;
                    if (checkbox.checked) {
                        expiryInput.value = '';
                    }
                };
                checkbox.addEventListener('change', updateExpiryInput);
                expiryInput.addEventListener('input', () => {
                    if (expiryInput.value && checkbox.checked) {
                        checkbox.checked = false;
                        updateExpiryInput();
                    }
                });
                expiryInput.addEventListener('change', () => {
                    if (expiryInput.value && checkbox.checked) {
                        checkbox.checked = false;
                        updateExpiryInput();
                    }
                });
                updateExpiryInput();
            });
            const createInventorySubmitButton = document.getElementById('create-inventory-submit');
            const openInventoryDialogButton = document.getElementById('open-inventory-dialog');
            const closeInventoryDialogButton = document.getElementById('close-inventory-dialog');
            const cancelInventoryDialogButton = document.getElementById('cancel-inventory-dialog');
            const stockInDialog = document.getElementById('stock-in-dialog');
            const openStockInDialogButton = document.getElementById('open-stock-in-dialog');
            const closeStockInDialogButton = document.getElementById('close-stock-in-dialog');
            const cancelStockInDialogButton = document.getElementById('cancel-stock-in-dialog');
            const stockInForm = document.getElementById('stock-in-form');
            const transferDialog = document.getElementById('transfer-dialog');
            const openTransferDialogButton = document.getElementById('open-transfer-dialog');
            const closeTransferDialogButton = document.getElementById('close-transfer-dialog');
            const cancelTransferDialogButton = document.getElementById('cancel-transfer-dialog');
            const transferForm = document.getElementById('transfer-form');
            const transferSourceBranchId = transferForm ? transferForm.dataset.sourceBranchId : '';
            const transferDestinationBranch = document.getElementById('transfer-destination-branch');
            const transferDestinationButtons = Array.from(document.querySelectorAll('[data-transfer-destination]'));
            const changeTransferDestinationButton = document.getElementById('change-transfer-destination');
            const transferOtherDestinationField = document.getElementById('transfer-other-destination-field');
            const transferOtherDestinationName = document.getElementById('transfer-other-destination-name');
            const transferProductCombobox = document.getElementById('transfer-product-combobox');
            const transferProductSearch = document.getElementById('transfer-product-search');
            const transferProductDropdown = document.getElementById('transfer-product-dropdown');
            const transferProductOptions = document.getElementById('transfer-product-options');
            const transferProductEmpty = document.getElementById('transfer-product-empty');
            const transferProductStatus = document.getElementById('transfer-product-status');
            const transferProduct = document.getElementById('transfer-product');
            const transferDetailFields = document.getElementById('transfer-detail-fields');
            const transferQuantity = document.getElementById('transfer-quantity');
            const transferAvailable = document.getElementById('transfer-available');
            const transferBatchNumber = document.getElementById('transfer-batch-number');
            const transferExpiry = document.getElementById('transfer-expiry');
            const transferBatchItemsJson = document.getElementById('transfer-batch-items-json');
            const transferComposeView = document.getElementById('transfer-compose-view');
            const transferReviewView = document.getElementById('transfer-review-view');
            const transferReviewList = document.getElementById('transfer-review-list');
            const transferReviewCount = document.getElementById('transfer-review-count');
            const transferListStatus = document.getElementById('transfer-list-status');
            const transferAddItemButton = document.getElementById('transfer-add-item');
            const transferDoneButton = document.getElementById('transfer-done');
            const transferReviewBackButton = document.getElementById('transfer-review-back');
            const submitTransferButton = document.getElementById('submit-transfer');
            const reopenTransferDialog = <?= ! empty($reopenTransferDialog) ? 'true' : 'false' ?>;
            const recordSaleDialog = document.getElementById('record-sale-dialog');
            const openRecordSaleDialogButton = document.getElementById('open-record-sale-dialog');
            const closeRecordSaleDialogButton = document.getElementById('close-record-sale-dialog');
            const cancelRecordSaleDialogButton = document.getElementById('cancel-record-sale-dialog');
            const recordSaleForm = document.getElementById('record-sale-form');
            const recordSaleSubmitButton = document.getElementById('record-sale-submit');
            const stockInBranch = document.getElementById('stock-in-branch');
            const stockInOtherBranchField = document.getElementById('stock-in-other-branch-field');
            const stockInOtherBranchName = document.getElementById('stock-in-other-branch-name');
            const stockInSourceDetails = document.getElementById('stock-in-source-details');
            const stockInProductCombobox = document.getElementById('stock-in-product-combobox');
            const stockInProduct = document.getElementById('stock-in-product');
            const stockInProductSearch = document.getElementById('stock-in-product-search');
            const stockInBatchSearch = document.getElementById('stock-in-batch-search');
            const stockInProductDropdown = document.getElementById('stock-in-product-dropdown');
            const stockInProductOptions = document.getElementById('stock-in-product-options');
            const stockInProductEmpty = document.getElementById('stock-in-product-empty');
            const stockInProductStatus = document.getElementById('stock-in-product-status');
            const stockInBatchNumber = document.getElementById('stock-in-batch-number');
            const stockInExpiry = document.getElementById('stock-in-expiry');
            const stockInNoExpiry = document.getElementById('stock-in-no-expiry');
            const stockInCostPrice = document.getElementById('stock-in-cost-price');
            const stockInQuantity = document.getElementById('stock-in-quantity');
            const stockInDateReceived = document.getElementById('stock-in-date-received');
            const stockInProductMode = document.getElementById('stock-in-product-mode');
            const stockInGenericsName = document.getElementById('stock-in-generics-name');
            const stockInBrandName = document.getElementById('stock-in-brand-name');
            const stockInManufacturedBy = document.getElementById('stock-in-manufactured-by');
            const stockInCategory = document.getElementById('stock-in-category');
            const stockInStrength = document.getElementById('stock-in-strength-dosage');
            const stockInSrp = document.getElementById('stock-in-srp');
            const stockInItemsJson = document.getElementById('stock-in-items-json');
            const stockInComposeView = document.getElementById('stock-in-compose-view');
            const stockInReviewView = document.getElementById('stock-in-review-view');
            const stockInReviewList = document.getElementById('stock-in-review-list');
            const stockInReviewCount = document.getElementById('stock-in-review-count');
            const stockInListStatus = document.getElementById('stock-in-list-status');
            const stockInAddItemButton = document.getElementById('stock-in-add-item');
            const stockInDoneButton = document.getElementById('stock-in-done');
            const stockInReviewBackButton = document.getElementById('stock-in-review-back');
            const stockInSourceButtons = Array.from(document.querySelectorAll('[data-stock-in-source]'));
            const stockInModeButtons = Array.from(document.querySelectorAll('[data-stock-in-mode]'));
            const stockInModeSelection = document.getElementById('stock-in-product-exists-fields');
            const stockInExistingFields = document.getElementById('stock-in-existing-fields');
            const stockInNewFields = document.getElementById('stock-in-new-fields');
            const stockInReceiptFields = document.getElementById('stock-in-receipt-fields');
            const stockInSubmitButton = document.getElementById('stock-in-submit');
            const reopenStockInDialog = <?= session()->getFlashdata('reopen_stock_in_dialog') ? 'true' : 'false' ?>;
            const reopenRecordSaleDialog = <?= session()->getFlashdata('reopen_record_sale_dialog') ? 'true' : 'false' ?>;
            const salesHistoryDialog = document.getElementById('sales-history-dialog');
            const openSalesHistoryDialogButton = document.getElementById('open-sales-history-dialog');
            const closeSalesHistoryDialogButton = document.getElementById('close-sales-history-dialog');
            const cancelSalesHistoryDialogButton = document.getElementById('cancel-sales-history-dialog');
            const gcashReceivedDialog = document.getElementById('gcash-received-dialog');
            const openGcashReceivedDialogButton = document.getElementById('open-gcash-received-dialog');
            const closeGcashReceivedDialogButton = document.getElementById('close-gcash-received-dialog');
            const closeGcashReceivedFooterButton = document.getElementById('close-gcash-received-footer');
            const beginningBalanceDialog = document.getElementById('beginning-balance-dialog');
            const openBeginningBalanceDialogButton = document.getElementById('open-beginning-balance-dialog');
            const closeBeginningBalanceDialogButton = document.getElementById('close-beginning-balance-dialog');
            const cancelBeginningBalanceDialogButton = document.getElementById('cancel-beginning-balance-dialog');
            const beginningBalanceForm = document.getElementById('beginning-balance-form');
            const saveBeginningBalanceButton = document.getElementById('save-beginning-balance');
            const reopenBeginningBalanceDialog = <?= session()->getFlashdata('reopen_beginning_balance_dialog') ? 'true' : 'false' ?>;
            if (gcashReceivedDialog && openGcashReceivedDialogButton) {
                openGcashReceivedDialogButton.addEventListener('click', () => gcashReceivedDialog.showModal());
                if (closeGcashReceivedDialogButton) {
                    closeGcashReceivedDialogButton.addEventListener('click', () => gcashReceivedDialog.close());
                }
                if (closeGcashReceivedFooterButton) {
                    closeGcashReceivedFooterButton.addEventListener('click', () => gcashReceivedDialog.close());
                }
                gcashReceivedDialog.addEventListener('click', (event) => {
                    if (event.target === gcashReceivedDialog) {
                        gcashReceivedDialog.close();
                    }
                });
            }
            if (beginningBalanceDialog && beginningBalanceForm && saveBeginningBalanceButton) {
                if (openBeginningBalanceDialogButton) {
                    openBeginningBalanceDialogButton.addEventListener('click', () => beginningBalanceDialog.showModal());
                }
                if (closeBeginningBalanceDialogButton) {
                    closeBeginningBalanceDialogButton.addEventListener('click', () => beginningBalanceDialog.close());
                }
                if (cancelBeginningBalanceDialogButton) {
                    cancelBeginningBalanceDialogButton.addEventListener('click', () => beginningBalanceDialog.close());
                }
                beginningBalanceDialog.addEventListener('click', (event) => {
                    if (event.target === beginningBalanceDialog) {
                        beginningBalanceDialog.close();
                    }
                });
                beginningBalanceForm.addEventListener('submit', () => {
                    saveBeginningBalanceButton.disabled = true;
                    saveBeginningBalanceButton.textContent = 'Saving...';
                });
                if (reopenBeginningBalanceDialog) {
                    showView('sales');
                    history.replaceState(null, '', '#sales');
                    beginningBalanceDialog.showModal();
                }
            }
            if (salesHistoryDialog && openSalesHistoryDialogButton) {
                const salesHistoryDateInput = document.getElementById('sales-history-date');
                const salesHistoryPreviousDayButton = document.getElementById('sales-history-previous-day');
                const salesHistoryNextDayButton = document.getElementById('sales-history-next-day');
                const salesHistoryTodayButton = document.getElementById('sales-history-today');
                const salesHistoryDateSummary = document.getElementById('sales-history-date-summary');
                const salesHistoryError = document.getElementById('sales-history-error');
                const salesHistorySearchInput = document.getElementById('sales-history-search');
                const salesHistoryNoResults = document.getElementById('sales-history-no-results');
                const salesHistoryTableBody = document.getElementById('sales-history-lines');
                const salesHistoryEmptyRow = document.getElementById('sales-history-empty-row');
                const salesHistoryApiUrl = <?= json_encode(site_url('owner/sales/history')) ?>;
                const saleReceiptBaseUrl = <?= json_encode(site_url('owner/sales/receipt')) ?>;
                let salesHistoryRows = Array.from(salesHistoryDialog.querySelectorAll('[data-sales-history-row]'));
                let salesHistoryTransactionCount = salesHistoryRows.length;
                let salesHistoryRequestId = 0;
                let currentBusinessDate = salesHistoryDateInput.max;
                let salesHistoryDateRefreshTimer = null;
                const getManilaBusinessDate = () => {
                    const parts = new Intl.DateTimeFormat('en-US', {
                        timeZone: 'Asia/Manila',
                        year: 'numeric',
                        month: '2-digit',
                        day: '2-digit'
                    }).formatToParts(new Date());
                    const part = (type) => parts.find((value) => value.type === type).value;
                    return `${part('year')}-${part('month')}-${part('day')}`;
                };
                const formatHistoryDate = (date) => new Intl.DateTimeFormat('en-PH', {
                    timeZone: 'Asia/Manila',
                    dateStyle: 'full'
                }).format(new Date(`${date}T12:00:00+08:00`));
                const updateSalesHistorySummary = (date, count) => {
                    const dayLabel = date === currentBusinessDate ? `Today · ${formatHistoryDate(date)}` : formatHistoryDate(date);
                    const transactionLabel = `${count} transaction${count === 1 ? '' : 's'}`;
                    salesHistoryDateSummary.textContent = count >= 100
                        ? `${dayLabel} · Showing the latest 100 transactions`
                        : `${dayLabel} · ${transactionLabel}`;
                };
                const updateSalesHistoryDateButtons = () => {
                    salesHistoryNextDayButton.disabled = salesHistoryDateInput.value >= currentBusinessDate;
                    salesHistoryTodayButton.disabled = salesHistoryDateInput.value === currentBusinessDate;
                };
                const filterSalesHistory = () => {
                    const searchTerm = salesHistorySearchInput.value.trim().toLocaleLowerCase();
                    let visibleRows = 0;
                    salesHistoryRows.forEach((row) => {
                        const matches = row.textContent.toLocaleLowerCase().includes(searchTerm);
                        row.hidden = !matches;
                        if (matches) {
                            visibleRows += 1;
                        }
                    });
                    salesHistoryNoResults.hidden = searchTerm === '' || visibleRows > 0 || salesHistoryTransactionCount === 0;
                };
                const appendCell = (row, value) => {
                    const cell = document.createElement('td');
                    cell.textContent = value;
                    row.append(cell);

                    return cell;
                };
                const renderSalesHistory = (transactions, date) => {
                    salesHistoryTableBody.replaceChildren();
                    salesHistoryTransactionCount = transactions.length;
                    transactions.forEach((transaction) => {
                        const row = document.createElement('tr');
                        row.dataset.salesHistoryRow = 'true';
                        const transactionCell = document.createElement('td');
                        const transactionLink = document.createElement('a');
                        transactionLink.href = `${saleReceiptBaseUrl}/${encodeURIComponent(String(transaction.transaction_id))}`;
                        transactionLink.textContent = transaction.transaction_number || `Transaction #${transaction.transaction_id}`;
                        transactionCell.append(transactionLink);
                        row.append(transactionCell);

                        const dateCell = document.createElement('td');
                        const createdAt = new Date(`${String(transaction.created_at).replace(' ', 'T')}Z`);
                        if (! Number.isNaN(createdAt.getTime())) {
                            const time = document.createElement('time');
                            time.dateTime = createdAt.toISOString();
                            time.textContent = new Intl.DateTimeFormat('en-PH', {
                                timeZone: 'Asia/Manila',
                                dateStyle: 'medium',
                                timeStyle: 'short'
                            }).format(createdAt);
                            dateCell.append(time);
                        } else {
                            dateCell.textContent = String(transaction.created_at || '—');
                        }
                        row.append(dateCell);

                        const paymentLabel = {
                            cash: 'Cash',
                            gcash: 'GCash',
                            split: 'Cash + GCash'
                        }[transaction.payment_method] || 'Legacy';
                        appendCell(row, paymentLabel);
                        appendCell(row, transaction.gcash_reference_number || '—');
                        appendCell(
                            row,
                            String(transaction.staff_first_name || '').trim()
                                || transaction.staff_username
                                || 'Deleted account'
                        );
                        salesHistoryTableBody.append(row);
                    });
                    salesHistoryEmptyRow.hidden = transactions.length > 0;
                    salesHistoryEmptyRow.firstElementChild.textContent = `No sales were recorded on ${formatHistoryDate(date)}.`;
                    salesHistoryTableBody.append(salesHistoryEmptyRow);
                    salesHistoryRows = Array.from(salesHistoryDialog.querySelectorAll('[data-sales-history-row]'));
                    updateSalesHistorySummary(date, salesHistoryTransactionCount);
                    filterSalesHistory();
                    updateSalesHistoryDateButtons();
                };
                const loadSalesHistory = async (date) => {
                    const requestId = ++salesHistoryRequestId;
                    salesHistoryError.hidden = true;
                    salesHistoryError.textContent = '';
                    salesHistoryNoResults.hidden = true;
                    salesHistoryDateSummary.textContent = `Loading transactions for ${formatHistoryDate(date)}…`;
                    salesHistoryTransactionCount = 0;
                    salesHistoryRows = [];
                    salesHistoryTableBody.replaceChildren(salesHistoryEmptyRow);
                    salesHistoryEmptyRow.hidden = false;
                    salesHistoryEmptyRow.firstElementChild.textContent = 'Loading transactions…';
                    updateSalesHistoryDateButtons();
                    try {
                        const response = await fetch(`${salesHistoryApiUrl}?date=${encodeURIComponent(date)}`, {
                            headers: { Accept: 'application/json' },
                            cache: 'no-store'
                        });
                        const payload = await response.json();
                        if (! response.ok) {
                            throw new Error(payload.error || 'Could not load transactions for this date.');
                        }
                        if (requestId !== salesHistoryRequestId) {
                            return;
                        }
                        renderSalesHistory(
                            Array.isArray(payload.transactions) ? payload.transactions : [],
                            payload.date || date
                        );
                    } catch (error) {
                        if (requestId !== salesHistoryRequestId) {
                            return;
                        }
                        salesHistoryError.textContent = error.message || 'Could not load transactions for this date.';
                        salesHistoryError.hidden = false;
                        salesHistoryDateSummary.textContent = `Transactions for ${formatHistoryDate(date)} could not be loaded.`;
                        salesHistoryEmptyRow.firstElementChild.textContent = 'Please try selecting this date again.';
                    }
                };
                const changeSalesHistoryDate = (offset) => {
                    if (! /^\d{4}-\d{2}-\d{2}$/.test(salesHistoryDateInput.value)) {
                        return;
                    }
                    const [year, month, day] = salesHistoryDateInput.value.split('-').map(Number);
                    const shiftedDate = new Date(Date.UTC(year, month - 1, day + offset));
                    const nextDate = shiftedDate.toISOString().slice(0, 10);
                    if (nextDate <= currentBusinessDate) {
                        salesHistoryDateInput.value = nextDate;
                        loadSalesHistory(nextDate);
                    }
                };
                const refreshBusinessDate = () => {
                    const latestDate = getManilaBusinessDate();
                    if (latestDate === currentBusinessDate) {
                        return;
                    }
                    const wasShowingCurrentDate = salesHistoryDateInput.value === currentBusinessDate;
                    currentBusinessDate = latestDate;
                    salesHistoryDateInput.max = latestDate;
                    if (wasShowingCurrentDate) {
                        salesHistoryDateInput.value = latestDate;
                        loadSalesHistory(latestDate);
                    } else {
                        updateSalesHistoryDateButtons();
                    }
                };
                updateSalesHistorySummary(salesHistoryDateInput.value, salesHistoryTransactionCount);
                updateSalesHistoryDateButtons();
                salesHistorySearchInput.addEventListener('input', filterSalesHistory);
                salesHistoryDateInput.addEventListener('change', () => {
                    if (salesHistoryDateInput.value !== '') {
                        loadSalesHistory(salesHistoryDateInput.value);
                    }
                });
                salesHistoryPreviousDayButton.addEventListener('click', () => changeSalesHistoryDate(-1));
                salesHistoryNextDayButton.addEventListener('click', () => changeSalesHistoryDate(1));
                salesHistoryTodayButton.addEventListener('click', () => {
                    salesHistoryDateInput.value = currentBusinessDate;
                    loadSalesHistory(currentBusinessDate);
                });
                openSalesHistoryDialogButton.addEventListener('click', () => {
                    refreshBusinessDate();
                    if (salesHistoryDateRefreshTimer === null) {
                        salesHistoryDateRefreshTimer = window.setInterval(refreshBusinessDate, 60000);
                    }
                    salesHistorySearchInput.value = '';
                    filterSalesHistory();
                    salesHistoryDialog.showModal();
                });
                if (closeSalesHistoryDialogButton) {
                    closeSalesHistoryDialogButton.addEventListener('click', () => salesHistoryDialog.close());
                }
                if (cancelSalesHistoryDialogButton) {
                    cancelSalesHistoryDialogButton.addEventListener('click', () => salesHistoryDialog.close());
                }
                salesHistoryDialog.addEventListener('click', (event) => {
                    if (event.target === salesHistoryDialog) {
                        salesHistoryDialog.close();
                    }
                });
                salesHistoryDialog.addEventListener('close', () => {
                    if (salesHistoryDateRefreshTimer !== null) {
                        window.clearInterval(salesHistoryDateRefreshTimer);
                        salesHistoryDateRefreshTimer = null;
                    }
                });
            }
            if (recordSaleDialog && recordSaleForm && recordSaleSubmitButton) {
                const saleSearchInput = document.getElementById('sale-product-search');
                const saleSearchResults = document.getElementById('sale-search-results');
                const saleSearchEmpty = document.getElementById('sale-search-empty');
                const saleCategoryTabs = document.getElementById('sale-category-tabs');
                const saleProductGrid = document.getElementById('sale-product-grid');
                const salePosLayout = document.getElementById('sale-pos-layout');
                const saleProductsEmpty = document.getElementById('sale-products-empty');
                const saleCartLines = document.getElementById('sale-cart-lines');
                const saleCartWrap = document.getElementById('sale-cart-wrap');
                const saleCartEmpty = document.getElementById('sale-cart-empty');
                const saleCartError = document.getElementById('sale-cart-error');
                const salePaymentPanel = document.getElementById('sale-payment-panel');
                const saleDiscountTypeInputs = Array.from(recordSaleForm.querySelectorAll('input[name="discount_type"]'));
                const saleDiscountChoiceLabels = Array.from(recordSaleForm.querySelectorAll('.sale-discount-choice'));
                const selectedSaleDiscountType = () => {
                    const selectedInput = saleDiscountTypeInputs.find((input) => input.checked);
                    return selectedInput ? selectedInput.value : 'none';
                };
                const saleDiscountFields = document.getElementById('sale-discount-fields');
                const saleDiscountName = document.getElementById('sale-discount-name');
                const saleDiscountIdNumber = document.getElementById('sale-discount-id-number');
                const saleDiscountRows = document.getElementById('sale-discount-rows');
                const saleDiscountApplication = document.getElementById('sale-discount-application');
                const saleAdd20DiscountButton = document.getElementById('sale-add-20-discount');
                const saleAddAnotherDiscountButton = document.getElementById('sale-add-discount');
                const salePaymentMethod = document.getElementById('sale-payment-method');
                const saleCashField = document.getElementById('sale-cash-field');
                const saleGcashField = document.getElementById('sale-gcash-field');
                const saleGcashReferenceField = document.getElementById('sale-gcash-reference-field');
                const saleGcashReferenceInput = document.getElementById('sale-gcash-reference-number');
                const saleCashRenderedInput = document.getElementById('sale-cash-rendered');
                const saleGcashRenderedInput = document.getElementById('sale-gcash-rendered');
                const salePaymentSubtotal = document.getElementById('sale-payment-subtotal');
                const salePaymentDiscount = document.getElementById('sale-payment-discount');
                const salePaymentTransactionTotal = document.getElementById('sale-payment-transaction-total');
                const salePaymentTotal = document.getElementById('sale-payment-total');
                const saleCashApplied = document.getElementById('sale-cash-applied');
                const saleGcashApplied = document.getElementById('sale-gcash-applied');
                const salePaymentChange = document.getElementById('sale-payment-change');
                const salePaymentError = document.getElementById('sale-payment-error');
                const saleTotalQuantity = document.getElementById('sale-total-quantity');
                const saleTotalAmount = document.getElementById('sale-total-amount');
                const inventoryDataElement = document.getElementById('sale-inventory-data');
                const oldItemsElement = document.getElementById('sale-old-items');
                const oldDiscountsElement = document.getElementById('sale-old-discounts');
                const saleInventoryItems = JSON.parse(inventoryDataElement.textContent);
                const oldSaleItems = JSON.parse(oldItemsElement.textContent);
                const oldDiscountRows = JSON.parse(oldDiscountsElement.textContent);
                const selectedSaleItems = new Map();
                const formatSaleAmount = (cents) => '₱' + (cents / 100).toLocaleString('en-PH', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
                const saleItemName = (item) => {
                    const genericName = String(item.generics_name || '').trim();
                    const brandName = String(item.brand_name || '').trim();
                    const hasGenericName = genericName !== '' && genericName.toLocaleLowerCase() !== 'none';
                    const productName = hasGenericName
                        ? genericName + (brandName ? ' (' + brandName + ')' : '')
                        : (brandName || 'Unnamed product');
                    const strength = String(item.strength_dosage || '').trim();
                    return productName + (strength ? ' ' + strength : '');
                };
                const saleItemCategory = (item) => String(item.category || '').trim() || 'Other';
                let activeSaleCategory = '*';
                const renderSaleProductTiles = () => {
                    const searchTerm = saleSearchInput.value.trim().toLocaleLowerCase();
                    const catalogVisible = searchTerm === '';
                    saleCategoryTabs.hidden = !catalogVisible;
                    saleProductGrid.hidden = !catalogVisible;
                    saleProductsEmpty.hidden = !catalogVisible;
                    if (!catalogVisible) {
                        saleProductGrid.replaceChildren();
                        return;
                    }
                    const visibleItems = saleInventoryItems.filter((item) => {
                        const categoryMatches = activeSaleCategory === '*' || saleItemCategory(item) === activeSaleCategory;
                        const searchableText = [
                            item.generics_name,
                            item.brand_name,
                            item.strength_dosage,
                            item.batch_number,
                            item.category,
                            item.barcode,
                            item.sku
                        ].join(' ').toLocaleLowerCase();
                        return categoryMatches && searchableText.includes(searchTerm);
                    });
                    saleProductGrid.replaceChildren();
                    visibleItems.forEach((item) => {
                        const tile = document.createElement('button');
                        tile.type = 'button';
                        tile.className = 'sale-product-tile';
                        const isSelected = selectedSaleItems.has(String(item.id));
                        tile.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
                        tile.setAttribute('aria-label', saleItemName(item) + ', batch ' + item.batch_number
                            + ', ' + item.quantity + ' available, ' + formatSaleAmount(Math.round(Number(item.srp) * 100)));

                        const name = document.createElement('strong');
                        name.textContent = saleItemName(item);
                        const category = document.createElement('span');
                        category.textContent = saleItemCategory(item);
                        const details = document.createElement('span');
                        details.textContent = 'Batch ' + item.batch_number + ' · ' + item.quantity + ' in stock';
                        const price = document.createElement('span');
                        price.className = 'sale-product-tile-price';
                        price.textContent = formatSaleAmount(Math.round(Number(item.srp) * 100));
                        tile.append(name, category, details);
                        if (isSelected) {
                            tile.classList.add('sale-product-tile--added');
                            const added = document.createElement('span');
                            added.className = 'sale-product-tile-added';
                            added.textContent = 'Added to cart';
                            tile.append(added);
                        }
                        tile.append(price);
                        tile.addEventListener('click', () => addSaleItem(item));
                        saleProductGrid.append(tile);
                    });
                    saleProductsEmpty.hidden = visibleItems.length > 0;
                };
                const renderSaleCategoryTabs = () => {
                    const categoryNames = Array.from(new Set(saleInventoryItems.map(saleItemCategory)))
                        .sort((first, second) => first.localeCompare(second));
                    const categories = [{ value: '*', label: 'All' }].concat(
                        categoryNames.map((category) => ({ value: category, label: category }))
                    );
                    saleCategoryTabs.replaceChildren();
                    categories.forEach((category) => {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'sale-category-button';
                        button.textContent = category.label;
                        button.setAttribute('aria-pressed', category.value === activeSaleCategory ? 'true' : 'false');
                        button.addEventListener('click', () => {
                            activeSaleCategory = category.value;
                            saleCategoryTabs.querySelectorAll('.sale-category-button').forEach((tab) => {
                                tab.setAttribute('aria-pressed', tab === button ? 'true' : 'false');
                            });
                            renderSaleProductTiles();
                        });
                        saleCategoryTabs.append(button);
                    });
                };
                let saleSubtotalCents = 0;
                let saleDiscountCents = 0;
                let saleTransactionTotalCents = 0;
                const parsePaymentCents = (input) => {
                    const rawAmount = input.value.trim();
                    if (!/^\d+(?:\.\d{1,2})?$/.test(rawAmount)) {
                        return null;
                    }
                    const [whole, fraction = ''] = rawAmount.split('.');
                    const cents = Number(whole) * 100 + Number((fraction + '00').slice(0, 2));
                    return Number.isSafeInteger(cents) ? cents : null;
                };
                const reindexSaleDiscountRows = () => {
                    Array.from(saleDiscountRows.children).forEach((row, index) => {
                        row.querySelector('[data-discount-field="label"]').name = `discounts[${index}][label]`;
                        row.querySelector('[data-discount-field="method"]').name = `discounts[${index}][method]`;
                        row.querySelector('[data-discount-field="value"]').name = `discounts[${index}][value]`;
                        row.querySelector('[data-discount-description-label]').htmlFor = `sale-discount-label-${index}`;
                        row.querySelector('[data-discount-field="label"]').id = `sale-discount-label-${index}`;
                        row.querySelector('[data-discount-value-label]').htmlFor = `sale-discount-value-${index}`;
                        row.querySelector('[data-discount-field="value"]').id = `sale-discount-value-${index}`;
                        row.querySelector('.sale-discount-remove').setAttribute('aria-label', `Remove discount ${index + 1}`);
                    });
                    const hasDiscountId = selectedSaleDiscountType() !== 'none';
                    const hasDiscountRow = saleDiscountRows.children.length > 0;
                    saleAdd20DiscountButton.disabled = !hasDiscountId || hasDiscountRow;
                    saleAddAnotherDiscountButton.disabled = !hasDiscountId || hasDiscountRow;
                    saleDiscountRows.querySelectorAll('input, select').forEach((control) => {
                        control.disabled = !hasDiscountId;
                    });
                };
                const createSaleDiscountRow = (discount = {}) => {
                    const row = document.createElement('div');
                    row.className = 'sale-discount-row';

                    const descriptionField = document.createElement('div');
                    descriptionField.className = 'field sale-discount-label';
                    const descriptionLabel = document.createElement('label');
                    descriptionLabel.dataset.discountDescriptionLabel = '';
                    descriptionLabel.textContent = 'Discount description';
                    const descriptionInput = document.createElement('input');
                    descriptionInput.type = 'text';
                    descriptionInput.maxLength = 120;
                    descriptionInput.placeholder = 'e.g. Member discount';
                    descriptionInput.required = true;
                    descriptionInput.value = typeof discount.label === 'string' ? discount.label : '';
                    descriptionInput.dataset.discountField = 'label';
                    descriptionField.append(descriptionLabel, descriptionInput);

                    const methodInput = document.createElement('input');
                    methodInput.type = 'hidden';
                    methodInput.value = 'percentage';
                    methodInput.dataset.discountField = 'method';

                    const valueField = document.createElement('div');
                    valueField.className = 'field';
                    const valueLabel = document.createElement('label');
                    valueLabel.dataset.discountValueLabel = '';
                    const valueInput = document.createElement('input');
                    valueInput.type = 'number';
                    valueInput.min = '0.01';
                    valueInput.step = '0.01';
                    valueInput.max = '100';
                    valueInput.placeholder = 'e.g. 10';
                    valueInput.required = true;
                    valueInput.inputMode = 'decimal';
                    valueInput.dataset.discountField = 'value';
                    valueInput.value = typeof discount.value === 'string' || typeof discount.value === 'number'
                        ? String(discount.value)
                        : '';
                    valueInput.addEventListener('input', updateSaleTotals);
                    descriptionInput.addEventListener('input', updateSaleTotals);
                    valueField.append(valueLabel, valueInput);

                    const appliedField = document.createElement('div');
                    appliedField.className = 'sale-discount-applied';
                    const appliedLabel = document.createElement('span');
                    appliedLabel.textContent = 'Applied';
                    const appliedAmount = document.createElement('strong');
                    appliedAmount.dataset.discountApplied = '';
                    appliedAmount.textContent = '—';
                    appliedField.append(appliedLabel, appliedAmount);

                    const removeButton = document.createElement('button');
                    removeButton.type = 'button';
                    removeButton.className = 'secondary-button sale-discount-remove';
                    removeButton.textContent = 'Remove';
                    removeButton.addEventListener('click', () => {
                        row.remove();
                        reindexSaleDiscountRows();
                        updateSaleTotals();
                    });

                    row.append(descriptionField, methodInput, valueField, appliedField, removeButton);
                    saleDiscountRows.append(row);
                    reindexSaleDiscountRows();
                    return row;
                };
                const updateSalePaymentFields = () => {
                    const method = salePaymentMethod.value;
                    const useCash = method === 'cash' || method === 'split';
                    const useGcash = method === 'gcash' || method === 'split';
                    saleCashField.hidden = !useCash;
                    saleGcashField.hidden = !useGcash;
                    saleGcashReferenceField.hidden = !useGcash;
                    saleGcashReferenceInput.disabled = !useGcash;
                    saleGcashReferenceInput.required = useGcash;
                    saleCashRenderedInput.disabled = !useCash;
                    saleCashRenderedInput.required = useCash;
                    saleGcashRenderedInput.disabled = !useGcash;
                    saleGcashRenderedInput.required = useGcash;
                };
                const updateSaleDiscountFields = () => {
                    const discountType = selectedSaleDiscountType();
                    const hasDiscountId = discountType !== 'none';
                    const requiresDiscountHolder = discountType === 'pwd' || discountType === 'senior_citizen';
                    saleDiscountChoiceLabels.forEach((label) => {
                        const input = label.querySelector('input[name="discount_type"]');
                        label.classList.toggle('is-selected', input.checked);
                    });
                    saleDiscountFields.hidden = !requiresDiscountHolder;
                    saleDiscountName.disabled = !requiresDiscountHolder;
                    saleDiscountName.required = requiresDiscountHolder;
                    saleDiscountIdNumber.disabled = !requiresDiscountHolder;
                    saleDiscountIdNumber.required = requiresDiscountHolder;
                    saleDiscountApplication.hidden = !hasDiscountId;
                    reindexSaleDiscountRows();
                };
                const calculateSaleDiscountRows = () => {
                    if (selectedSaleDiscountType() === 'none') {
                        return { totalCents: 0, isValid: true };
                    }
                    let remainingCents = saleSubtotalCents;
                    let totalDiscountCents = 0;
                    let isValid = true;
                    Array.from(saleDiscountRows.children).forEach((row) => {
                        const description = row.querySelector('[data-discount-field="label"]').value.trim();
                        const method = row.querySelector('[data-discount-field="method"]').value;
                        const valueCents = parsePaymentCents(row.querySelector('[data-discount-field="value"]'));
                        let appliedCents = null;
                        if (description === '' || description.length > 120 || valueCents === null || valueCents < 1) {
                            isValid = false;
                        } else if (method === 'percentage' && valueCents <= 10000) {
                            const wholeAmount = Math.floor(remainingCents / 10000);
                            const remainder = remainingCents % 10000;
                            const fractionalNumerator = remainder * valueCents;
                            appliedCents = Math.min(
                                remainingCents,
                                wholeAmount * valueCents
                                    + Math.floor(fractionalNumerator / 10000)
                                    + (fractionalNumerator % 10000 >= 5000 ? 1 : 0)
                            );
                        } else {
                            isValid = false;
                        }

                        const appliedLabel = row.querySelector('[data-discount-applied]');
                        appliedLabel.textContent = appliedCents === null ? '—' : formatSaleAmount(appliedCents);
                        if (appliedCents !== null) {
                            remainingCents -= appliedCents;
                            totalDiscountCents += appliedCents;
                        }
                    });
                    return { totalCents: totalDiscountCents, isValid };
                };
                const updateSalePaymentSummary = (discountRowsValid) => {
                    const method = salePaymentMethod.value;
                    const useCash = method === 'cash' || method === 'split';
                    const useGcash = method === 'gcash' || method === 'split';
                    const cashCents = useCash ? parsePaymentCents(saleCashRenderedInput) : 0;
                    const gcashCents = useGcash ? parsePaymentCents(saleGcashRenderedInput) : 0;
                    const methodValid = ['cash', 'gcash', 'split'].includes(method);
                    const amountsValid = methodValid && (useCash ? cashCents !== null : true)
                        && (useGcash ? gcashCents !== null : true);
                    const referenceValid = !useGcash
                        || (saleGcashReferenceInput.value.trim() !== '' && saleGcashReferenceInput.value.trim().length <= 100);
                    const discountIdValid = selectedSaleDiscountType() === 'none'
                        || (saleDiscountName.value.trim() !== '' && saleDiscountName.value.trim().length <= 120
                            && saleDiscountIdNumber.value.trim() !== '' && saleDiscountIdNumber.value.trim().length <= 100);
                    const renderedCashCents = cashCents === null ? 0 : cashCents;
                    const renderedGcashCents = gcashCents === null ? 0 : gcashCents;
                    const totalPaymentCents = renderedCashCents + renderedGcashCents;
                    const safeTotalPayment = Number.isSafeInteger(totalPaymentCents);
                    const gcashAppliedCents = Math.min(renderedGcashCents, saleTransactionTotalCents);
                    const cashAppliedCents = saleTransactionTotalCents - gcashAppliedCents;
                    const covered = amountsValid && safeTotalPayment
                        && totalPaymentCents >= saleTransactionTotalCents
                        && cashAppliedCents <= renderedCashCents;
                    const paymentIsValid = covered && referenceValid && discountIdValid && discountRowsValid;

                    salePaymentTransactionTotal.textContent = formatSaleAmount(saleTransactionTotalCents);
                    salePaymentTotal.textContent = amountsValid && safeTotalPayment
                        ? formatSaleAmount(totalPaymentCents)
                        : '—';
                    saleCashApplied.textContent = covered ? formatSaleAmount(cashAppliedCents) : '—';
                    saleGcashApplied.textContent = covered ? formatSaleAmount(gcashAppliedCents) : '—';
                    salePaymentChange.textContent = covered
                        ? formatSaleAmount(renderedCashCents - cashAppliedCents)
                        : '—';

                    if (selectedSaleItems.size === 0) {
                        salePaymentError.hidden = true;
                        salePaymentError.textContent = '';
                        return false;
                    }
                    salePaymentError.hidden = paymentIsValid;
                    salePaymentError.textContent = paymentIsValid
                        ? ''
                        : !referenceValid
                            ? 'Enter the GCash transaction reference number.'
                            : !discountIdValid
                                ? 'Enter the discount ID holder name and number.'
                                : !discountRowsValid
                                    ? 'Enter a description and a percentage from 0.01% to 100% for every discount.'
                            : amountsValid
                                ? 'The total payment must cover the transaction total. Change is returned from cash only.'
                                : 'Enter a valid nonnegative amount for each displayed payment field.';
                    return paymentIsValid;
                };
                const updateSaleTotals = () => {
                    let totalQuantity = 0;
                    let totalCents = 0;
                    let hasInvalidCart = false;
                    selectedSaleItems.forEach((cartItem) => {
                        const rawQuantity = String(cartItem.quantity);
                        const quantity = Number(rawQuantity);
                        const validWholeNumber = /^[0-9]+$/.test(rawQuantity) && Number.isSafeInteger(quantity) && quantity > 0;
                        const withinStock = validWholeNumber && quantity <= cartItem.item.quantity;
                        cartItem.quantityInput.setCustomValidity(
                            withinStock ? '' : 'Enter a positive whole number no greater than the available stock.'
                        );
                        if (!withinStock) {
                            hasInvalidCart = true;
                            cartItem.subtotalElement.textContent = '—';
                            return;
                        }
                        const unitPriceCents = Math.round(Number(cartItem.item.srp) * 100);
                        const lineCents = unitPriceCents * quantity;
                        if (!Number.isSafeInteger(lineCents) || !Number.isSafeInteger(totalCents + lineCents)) {
                            hasInvalidCart = true;
                            cartItem.subtotalElement.textContent = '—';
                            return;
                        }
                        totalQuantity += quantity;
                        totalCents += lineCents;
                        cartItem.subtotalElement.textContent = formatSaleAmount(lineCents);
                    });
                    saleTotalQuantity.textContent = String(totalQuantity);
                    saleTotalAmount.textContent = hasInvalidCart ? '—' : formatSaleAmount(totalCents);
                    saleSubtotalCents = hasInvalidCart ? 0 : totalCents;
                    const discountCalculation = calculateSaleDiscountRows();
                    saleDiscountCents = discountCalculation.totalCents;
                    saleTransactionTotalCents = saleSubtotalCents - saleDiscountCents;
                    salePaymentSubtotal.textContent = formatSaleAmount(saleSubtotalCents);
                    salePaymentDiscount.textContent = formatSaleAmount(saleDiscountCents);
                    saleCartError.hidden = !hasInvalidCart;
                    saleCartError.textContent = hasInvalidCart
                        ? 'Check each quantity and ensure the transaction total is within the allowed amount.'
                        : '';
                    const paymentIsValid = updateSalePaymentSummary(discountCalculation.isValid);
                    recordSaleSubmitButton.disabled = selectedSaleItems.size === 0 || hasInvalidCart || !paymentIsValid;
                };
                const renderSaleCart = () => {
                    saleCartLines.replaceChildren();
                    salePosLayout.classList.toggle('has-selected-items', selectedSaleItems.size > 0);
                    saleCartWrap.hidden = selectedSaleItems.size === 0;
                    saleCartEmpty.hidden = selectedSaleItems.size > 0;
                    salePaymentPanel.hidden = selectedSaleItems.size === 0;
                    updateSalePaymentFields();
                    let index = 0;
                    selectedSaleItems.forEach((cartItem, inventoryItemId) => {
                        const row = document.createElement('tr');
                        const productCell = document.createElement('td');
                        const productDetails = document.createElement('span');
                        productDetails.className = 'sale-cart-product';
                        const productName = document.createElement('strong');
                        productName.textContent = saleItemName(cartItem.item);
                        const availability = document.createElement('span');
                        availability.textContent = 'Available: ' + cartItem.item.quantity + ' · Batch: ' + cartItem.item.batch_number;
                        productDetails.append(productName, availability);
                        productCell.append(productDetails);

                        const quantityCell = document.createElement('td');
                        const quantityInput = document.createElement('input');
                        quantityInput.type = 'number';
                        quantityInput.min = '1';
                        quantityInput.max = String(cartItem.item.quantity);
                        quantityInput.step = '1';
                        quantityInput.required = true;
                        quantityInput.name = 'items[' + index + '][quantity]';
                        quantityInput.id = 'sale-quantity-' + inventoryItemId;
                        quantityInput.value = String(cartItem.quantity);
                        quantityInput.setAttribute('aria-label', 'Quantity for ' + saleItemName(cartItem.item));
                        const itemIdInput = document.createElement('input');
                        itemIdInput.type = 'hidden';
                        itemIdInput.name = 'items[' + index + '][inventory_item_id]';
                        itemIdInput.value = String(cartItem.item.id);
                        quantityInput.addEventListener('input', () => {
                            cartItem.quantity = quantityInput.value;
                            updateSaleTotals();
                        });
                        quantityCell.append(quantityInput, itemIdInput);

                        const unitPriceCell = document.createElement('td');
                        unitPriceCell.textContent = formatSaleAmount(Math.round(Number(cartItem.item.srp) * 100));
                        const subtotalCell = document.createElement('td');
                        cartItem.subtotalElement = subtotalCell;
                        const removeCell = document.createElement('td');
                        const removeButton = document.createElement('button');
                        removeButton.type = 'button';
                        removeButton.className = 'sale-remove-button';
                        removeButton.textContent = 'Remove';
                        removeButton.setAttribute('aria-label', 'Remove ' + saleItemName(cartItem.item));
                        removeButton.addEventListener('click', () => {
                            selectedSaleItems.delete(inventoryItemId);
                            renderSaleCart();
                        });
                        removeCell.append(removeButton);
                        row.append(productCell, quantityCell, unitPriceCell, subtotalCell, removeCell);
                        saleCartLines.append(row);
                        cartItem.quantityInput = quantityInput;
                        index += 1;
                    });
                    renderSaleProductTiles();
                    updateSaleTotals();
                };
                const addSaleItem = (item) => {
                    const inventoryItemId = String(item.id);
                    if (selectedSaleItems.has(inventoryItemId)) {
                        saleSearchResults.hidden = true;
                        saleSearchEmpty.hidden = true;
                        saleSearchInput.setAttribute('aria-expanded', 'false');
                        document.getElementById('sale-quantity-' + inventoryItemId).focus();
                        return;
                    }
                    selectedSaleItems.set(inventoryItemId, { item, quantity: '1' });
                    saleSearchInput.value = '';
                    saleSearchResults.hidden = true;
                    saleSearchEmpty.hidden = true;
                    saleSearchInput.setAttribute('aria-expanded', 'false');
                    renderSaleCart();
                    saleSearchInput.focus();
                };
                const renderSaleSearchResults = () => {
                    const searchTerm = saleSearchInput.value.trim().toLocaleLowerCase();
                    saleSearchResults.replaceChildren();
                    if (searchTerm === '') {
                        saleSearchResults.hidden = true;
                        saleSearchEmpty.hidden = true;
                        saleSearchInput.setAttribute('aria-expanded', 'false');
                        return;
                    }
                    const matches = saleInventoryItems.filter((item) => {
                        const searchText = [
                            item.generics_name,
                            item.brand_name,
                            item.strength_dosage,
                            item.batch_number,
                            item.category,
                            item.barcode,
                            item.sku
                        ].join(' ').toLocaleLowerCase();
                        return searchText.includes(searchTerm);
                    }).slice(0, 20);
                    matches.forEach((item) => {
                        const resultButton = document.createElement('button');
                        resultButton.type = 'button';
                        resultButton.className = 'sale-product-tile sale-search-result';
                        resultButton.setAttribute('role', 'option');
                        resultButton.setAttribute('aria-selected', 'false');
                        const resultName = document.createElement('strong');
                        resultName.textContent = saleItemName(item);
                        const resultDetails = document.createElement('span');
                        resultDetails.className = 'sale-search-result-meta';
                        resultDetails.textContent = saleItemCategory(item) + ' · Batch ' + item.batch_number + ' · '
                            + item.quantity + ' in stock';
                        const resultPrice = document.createElement('span');
                        resultPrice.className = 'sale-product-tile-price';
                        resultPrice.textContent = formatSaleAmount(Math.round(Number(item.srp) * 100));
                        resultButton.append(resultName, resultDetails, resultPrice);
                        resultButton.addEventListener('click', () => addSaleItem(item));
                        saleSearchResults.append(resultButton);
                    });
                    saleSearchResults.hidden = matches.length === 0;
                    saleSearchEmpty.hidden = matches.length > 0;
                    saleSearchInput.setAttribute('aria-expanded', matches.length > 0 ? 'true' : 'false');
                };
                renderSaleCategoryTabs();
                const resetRecordSaleDraft = () => {
                    recordSaleForm.reset();
                    selectedSaleItems.clear();
                    saleDiscountRows.replaceChildren();
                    saleSearchInput.value = '';
                    saleSearchResults.replaceChildren();
                    saleSearchResults.hidden = true;
                    saleSearchEmpty.hidden = true;
                    saleSearchInput.setAttribute('aria-expanded', 'false');
                    saleDiscountTypeInputs.forEach((input) => {
                        input.checked = input.value === 'none';
                    });
                    salePaymentMethod.value = 'cash';
                    saleCashRenderedInput.value = '';
                    saleGcashRenderedInput.value = '';
                    saleGcashReferenceInput.value = '';
                    saleDiscountName.value = '';
                    saleDiscountIdNumber.value = '';
                    activeSaleCategory = '*';
                    recordSaleForm.querySelectorAll('input, select, textarea').forEach((control) => {
                        control.setCustomValidity('');
                    });
                    recordSaleSubmitButton.textContent = 'Complete payment';
                    renderSaleCategoryTabs();
                    updateSaleDiscountFields();
                    renderSaleCart();
                };
                if (openRecordSaleDialogButton) {
                    openRecordSaleDialogButton.addEventListener('click', () => recordSaleDialog.showModal());
                }
                if (closeRecordSaleDialogButton) {
                    closeRecordSaleDialogButton.addEventListener('click', () => recordSaleDialog.close());
                }
                if (cancelRecordSaleDialogButton) {
                    cancelRecordSaleDialogButton.addEventListener('click', () => recordSaleDialog.close());
                }
                recordSaleDialog.addEventListener('close', resetRecordSaleDraft);
                recordSaleDialog.addEventListener('click', (event) => {
                    if (event.target === recordSaleDialog) {
                        recordSaleDialog.close();
                    }
                });
                saleSearchInput.addEventListener('input', () => {
                    renderSaleSearchResults();
                    renderSaleProductTiles();
                });
                saleSearchInput.addEventListener('focus', renderSaleSearchResults);
                salePaymentMethod.addEventListener('change', () => {
                    updateSalePaymentFields();
                    updateSaleTotals();
                });
                saleDiscountTypeInputs.forEach((input) => {
                    input.addEventListener('change', () => {
                        updateSaleDiscountFields();
                        updateSaleTotals();
                    });
                });
                saleAdd20DiscountButton.addEventListener('click', () => {
                    if (saleDiscountRows.children.length > 0 || selectedSaleDiscountType() === 'none') {
                        return;
                    }
                    const row = createSaleDiscountRow({ label: '20% discount', method: 'percentage', value: '20' });
                    updateSaleTotals();
                    row.scrollIntoView({ block: 'nearest' });
                    row.querySelector('[data-discount-field="label"]').focus();
                });
                saleAddAnotherDiscountButton.addEventListener('click', () => {
                    if (saleDiscountRows.children.length > 0 || selectedSaleDiscountType() === 'none') {
                        return;
                    }
                    const row = createSaleDiscountRow({ method: 'percentage' });
                    updateSaleTotals();
                    row.scrollIntoView({ block: 'nearest' });
                    row.querySelector('[data-discount-field="label"]').focus();
                });
                saleDiscountName.addEventListener('input', updateSaleTotals);
                saleDiscountIdNumber.addEventListener('input', updateSaleTotals);
                saleCashRenderedInput.addEventListener('input', updateSaleTotals);
                saleGcashRenderedInput.addEventListener('input', updateSaleTotals);
                saleGcashReferenceInput.addEventListener('input', updateSaleTotals);
                saleSearchInput.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' && !saleSearchResults.hidden) {
                        event.preventDefault();
                        const firstResult = saleSearchResults.querySelector('.sale-search-result');
                        if (firstResult) {
                            firstResult.click();
                        }
                    } else if (event.key === 'Enter' && saleSearchInput.value.trim() === '') {
                        event.preventDefault();
                        const firstTile = saleProductGrid.querySelector('.sale-product-tile');
                        if (firstTile) {
                            firstTile.click();
                        }
                    } else if (event.key === 'Escape') {
                        saleSearchResults.hidden = true;
                        saleSearchEmpty.hidden = true;
                        saleSearchInput.setAttribute('aria-expanded', 'false');
                    }
                });
                if (Array.isArray(oldSaleItems)) {
                    oldSaleItems.forEach((oldItem) => {
                        const inventoryItem = saleInventoryItems.find((item) => String(item.id) === String(oldItem.inventory_item_id));
                        if (inventoryItem) {
                            selectedSaleItems.set(String(inventoryItem.id), {
                                item: inventoryItem,
                                quantity: String(oldItem.quantity || '')
                            });
                        }
                    });
                }
                if (Array.isArray(oldDiscountRows)) {
                    oldDiscountRows.slice(0, 1).forEach((discount) => {
                        if (discount && typeof discount === 'object' && !Array.isArray(discount)) {
                            createSaleDiscountRow({
                                label: typeof discount.label === 'string' ? discount.label : '',
                                method: 'percentage',
                                value: typeof discount.value === 'string' || typeof discount.value === 'number'
                                    ? String(discount.value)
                                    : ''
                            });
                        }
                    });
                }
                updateSaleDiscountFields();
                renderSaleCart();
                recordSaleForm.addEventListener('submit', (event) => {
                    updateSaleTotals();
                    if (recordSaleSubmitButton.disabled) {
                        event.preventDefault();
                        return;
                    }
                    recordSaleSubmitButton.disabled = true;
                    recordSaleSubmitButton.textContent = 'Processing payment...';
                });
                if (reopenRecordSaleDialog) {
                    showView('sales');
                    history.replaceState(null, '', '#sales');
                    recordSaleDialog.showModal();
                }
            }
            if (createInventoryForm && createInventorySubmitButton) {
                createInventoryForm.addEventListener('submit', () => {
                    createInventorySubmitButton.disabled = true;
                    createInventorySubmitButton.textContent = 'Adding item...';
                });
            }
            if (stockInDialog && stockInForm && stockInBranch && stockInSourceDetails && stockInProduct && stockInProductSearch && stockInBatchSearch && stockInProductCombobox && stockInProductDropdown && stockInProductOptions && stockInProductEmpty && stockInProductStatus && stockInBatchNumber && stockInExpiry && stockInNoExpiry && stockInCostPrice && stockInQuantity && stockInDateReceived && stockInProductMode && stockInGenericsName && stockInBrandName && stockInManufacturedBy && stockInCategory && stockInStrength && stockInSrp && stockInItemsJson && stockInComposeView && stockInReviewView && stockInReviewList && stockInReviewCount && stockInListStatus && stockInAddItemButton && stockInDoneButton && stockInReviewBackButton && stockInModeSelection && stockInExistingFields && stockInNewFields && stockInReceiptFields && stockInSubmitButton) {
                let matchingStockInChoices = [];
                let availableStockInProducts = [];
                let activeStockInProductIndex = -1;
                let stagedStockInItems = [];
                let editingStockInIndex = null;
                let isReviewingStockInItems = false;

                const updateStockInExpiry = () => {
                    stockInExpiry.required = !stockInNoExpiry.checked;
                    if (stockInNoExpiry.checked) {
                        stockInExpiry.value = '';
                    }
                };
                stockInNoExpiry.addEventListener('change', updateStockInExpiry);
                stockInExpiry.addEventListener('input', () => {
                    if (stockInExpiry.value && stockInNoExpiry.checked) {
                        stockInNoExpiry.checked = false;
                        updateStockInExpiry();
                    }
                });
                stockInExpiry.addEventListener('change', () => {
                    if (stockInExpiry.value && stockInNoExpiry.checked) {
                        stockInNoExpiry.checked = false;
                        updateStockInExpiry();
                    }
                });
                updateStockInExpiry();

                const closeStockInProductDropdown = () => {
                    stockInProductDropdown.hidden = true;
                    stockInProductSearch.setAttribute('aria-expanded', 'false');
                    stockInProductSearch.removeAttribute('aria-activedescendant');
                    activeStockInProductIndex = -1;
                };

                const renderStockInProductDropdown = () => {
                    const searchTerm = stockInProductSearch.value.trim().toLocaleLowerCase();
                    if (searchTerm === '') {
                        matchingStockInChoices = [];
                        stockInProductOptions.replaceChildren();
                        stockInProductEmpty.hidden = true;
                        stockInProductDropdown.hidden = true;
                        stockInProductSearch.setAttribute('aria-expanded', 'false');
                        stockInProductSearch.removeAttribute('aria-activedescendant');
                        stockInProductStatus.textContent = '';
                        activeStockInProductIndex = -1;
                        return;
                    }

                    const batchSearchTerm = stockInBatchSearch.value.trim().toLocaleLowerCase();
                    const matchingStockInProducts = availableStockInProducts.filter((option) => {
                        const searchableText = `${option.dataset.productLabel || ''} ${option.textContent}`.trim().toLocaleLowerCase();
                        return searchableText.includes(searchTerm);
                    });
                    const productGroups = new Map();
                    matchingStockInProducts.forEach((option) => {
                        const productKey = option.dataset.productKey || option.value;
                        if (!productGroups.has(productKey)) {
                            productGroups.set(productKey, {
                                label: option.dataset.productLabel || option.textContent.trim(),
                                options: []
                            });
                        }
                        productGroups.get(productKey).options.push(option);
                    });
                    stockInProductOptions.replaceChildren();
                    matchingStockInChoices = [];
                    let renderedProductGroupCount = 0;
                    let renderedBatchCount = 0;
                    productGroups.forEach((group) => {
                        const productGroup = document.createElement('div');
                        productGroup.className = 'stock-in-product-group';
                        productGroup.setAttribute('role', 'group');
                        productGroup.setAttribute('aria-label', group.label);

                        const matchingBatches = group.options.filter((option) => {
                            return !batchSearchTerm || (option.dataset.batchNumber || '').toLocaleLowerCase().includes(batchSearchTerm);
                        });
                        renderedProductGroupCount += 1;

                        const productHeading = document.createElement('div');
                        productHeading.className = 'stock-in-product-group-title';
                        productHeading.textContent = group.label;
                        productGroup.appendChild(productHeading);

                        matchingBatches.forEach((option) => {
                            renderedBatchCount += 1;
                            const batchButton = document.createElement('button');
                            batchButton.type = 'button';
                            batchButton.id = `stock-in-product-option-${matchingStockInChoices.length}`;
                            batchButton.className = 'stock-in-product-option stock-in-batch-option';
                            batchButton.setAttribute('role', 'option');
                            batchButton.setAttribute('aria-selected', option.value === stockInProduct.value ? 'true' : 'false');
                            const expiryDate = option.dataset.expiry ? new Date(`${option.dataset.expiry}T00:00:00`) : null;
                            const expiryLabel = expiryDate && ! Number.isNaN(expiryDate.getTime())
                                ? new Intl.DateTimeFormat(undefined, { month: 'short', day: 'numeric', year: 'numeric' }).format(expiryDate)
                                : (option.dataset.expiry || 'No expiry');
                            const costPrice = option.dataset.costPrice === ''
                                ? 'Not set'
                                : `₱${Number(option.dataset.costPrice).toFixed(2)}`;
                            const batchNumber = document.createElement('span');
                            batchNumber.className = 'stock-in-batch-number';
                            batchNumber.textContent = `Batch ${option.dataset.batchNumber || 'Not set'}`;
                            const batchDetails = document.createElement('span');
                            batchDetails.className = 'stock-in-batch-details';
                            batchDetails.textContent = `Cost ${costPrice} · Expires ${expiryLabel} · Available ${option.dataset.quantity || '0'}`;
                            batchButton.append(batchNumber, batchDetails);
                            batchButton.addEventListener('mousedown', (event) => event.preventDefault());
                            batchButton.addEventListener('click', () => {
                                selectStockInBatch(option, group.label, false);
                            });
                            matchingStockInChoices.push(batchButton);
                            productGroup.appendChild(batchButton);
                        });

                        const addBatchButton = document.createElement('button');
                        addBatchButton.type = 'button';
                        addBatchButton.id = `stock-in-product-option-${matchingStockInChoices.length}`;
                        addBatchButton.className = 'stock-in-product-option stock-in-add-batch-option';
                        addBatchButton.setAttribute('role', 'option');
                        addBatchButton.setAttribute('aria-selected', 'false');
                        addBatchButton.textContent = '+ Add new batch';
                        addBatchButton.addEventListener('mousedown', (event) => event.preventDefault());
                        addBatchButton.addEventListener('click', () => {
                            selectStockInBatch(group.options[0], group.label, true);
                        });
                        matchingStockInChoices.push(addBatchButton);
                        productGroup.appendChild(addBatchButton);
                        stockInProductOptions.appendChild(productGroup);
                    });

                    stockInProductEmpty.hidden = batchSearchTerm
                        ? renderedBatchCount > 0
                        : renderedProductGroupCount > 0;
                    stockInProductEmpty.textContent = batchSearchTerm ? 'No matching batches.' : 'No matching products.';
                    stockInProductDropdown.hidden = false;
                    stockInProductSearch.setAttribute('aria-expanded', 'true');
                    stockInProductStatus.textContent = renderedBatchCount === 0
                        ? (batchSearchTerm ? 'No matching batches.' : 'No matching products.')
                        : `Showing ${renderedProductGroupCount} products and ${renderedBatchCount} existing batches.`;
                    activeStockInProductIndex = matchingStockInChoices.length > 0 ? 0 : -1;
                    if (activeStockInProductIndex >= 0) {
                        matchingStockInChoices[0].classList.add('is-active');
                        stockInProductSearch.setAttribute('aria-activedescendant', 'stock-in-product-option-0');
                    } else {
                        stockInProductSearch.removeAttribute('aria-activedescendant');
                    }
                };

                const selectStockInBatch = (option, productLabel, addNewBatch) => {
                    stockInListStatus.hidden = true;
                    stockInProduct.value = option.value;
                    stockInProductSearch.value = productLabel;
                    stockInBatchSearch.value = '';
                    stockInProductSearch.setCustomValidity('');
                    stockInBatchNumber.value = addNewBatch ? '' : (option.dataset.batchNumber || '');
                    stockInExpiry.value = addNewBatch ? '' : (option.dataset.expiry || '');
                    stockInNoExpiry.checked = !addNewBatch && !option.dataset.expiry;
                    updateStockInExpiry();
                    stockInCostPrice.value = addNewBatch ? '' : (option.dataset.costPrice || '');
                    stockInQuantity.value = '';
                    stockInQuantity.max = '4294967295';
                    updateStockInProductOptions();
                    closeStockInProductDropdown();
                };

                const updateStockInProductOptions = () => {
                    const allOptions = Array.from(stockInProduct.options)
                        .filter((option) => option.value !== '');
                    availableStockInProducts = allOptions;

                    if (stockInOtherBranchField && stockInOtherBranchName) {
                        const showOtherSource = stockInBranch.value === 'other';
                        stockInOtherBranchField.hidden = !showOtherSource;
                        stockInOtherBranchName.disabled = !showOtherSource;
                        stockInOtherBranchName.required = showOtherSource;
                        stockInOtherBranchName.readOnly = stagedStockInItems.length > 0;
                    }
                    stockInSourceButtons.forEach((button) => {
                        button.setAttribute('aria-pressed', button.dataset.stockInSource === stockInBranch.value ? 'true' : 'false');
                    });

                    const selectedOption = availableStockInProducts.find((option) => option.value === stockInProduct.value);
                    const hasSelectedProduct = selectedOption !== undefined;
                    const hasSelectedSource = stockInBranch.value !== '';
                    const isExistingProduct = stockInProductMode.value === 'existing';
                    const isNewProduct = stockInProductMode.value === 'new';
                    stockInModeSelection.hidden = !hasSelectedSource;
                    stockInModeSelection.disabled = !hasSelectedSource;
                    stockInModeButtons.forEach((button) => {
                        button.setAttribute('aria-pressed', button.dataset.stockInMode === stockInProductMode.value ? 'true' : 'false');
                    });
                    stockInExistingFields.hidden = !isExistingProduct || !hasSelectedSource;
                    stockInExistingFields.disabled = stockInExistingFields.hidden;
                    stockInNewFields.hidden = !isNewProduct || !hasSelectedSource;
                    stockInNewFields.disabled = stockInNewFields.hidden;
                    stockInSourceDetails.hidden = !isExistingProduct || !hasSelectedSource;
                    stockInSourceDetails.disabled = stockInSourceDetails.hidden;
                    stockInReceiptFields.hidden = !hasSelectedSource || (!isNewProduct && !(isExistingProduct && hasSelectedProduct));
                    stockInReceiptFields.disabled = stockInReceiptFields.hidden;
                    stockInQuantity.max = '4294967295';
                    stockInProduct.disabled = !isExistingProduct || availableStockInProducts.length === 0;
                    stockInProductSearch.disabled = !isExistingProduct || availableStockInProducts.length === 0;
                    stockInProductSearch.required = isExistingProduct && availableStockInProducts.length > 0;
                    stockInForm.action = stockInProductMode.value === 'new'
                        ? '<?= site_url('owner/inventory/0/stock-in') ?>'
                        : (isExistingProduct && hasSelectedProduct
                            ? `<?= site_url('owner/inventory') ?>/${encodeURIComponent(stockInProduct.value)}/stock-in`
                            : '<?= site_url('owner/inventory/0/stock-in') ?>');
                };

                const updateStockInMode = (clearFields = false) => {
                    const isExistingProduct = stockInProductMode.value === 'existing';
                    const isNewProduct = stockInProductMode.value === 'new';
                    stockInExistingFields.hidden = !isExistingProduct;
                    stockInExistingFields.disabled = !isExistingProduct;
                    stockInNewFields.hidden = !isNewProduct;
                    stockInNewFields.disabled = !isNewProduct;
                    if (clearFields) {
                        stockInProduct.value = '';
                        stockInProductSearch.value = '';
                        stockInBatchSearch.value = '';
                        stockInProductSearch.setCustomValidity('');
                        stockInBatchNumber.value = '';
                        stockInExpiry.value = '';
                        stockInNoExpiry.checked = false;
                        updateStockInExpiry();
                        stockInCostPrice.value = '';
                        stockInQuantity.value = '';
                    }

                    updateStockInProductOptions();
                };

                const updateStagedStockInItems = () => {
                    stockInItemsJson.value = JSON.stringify(stagedStockInItems);
                    stockInReviewCount.textContent = `${stagedStockInItems.length} ${stagedStockInItems.length === 1 ? 'item' : 'items'}`;
                    stockInDoneButton.hidden = isReviewingStockInItems || stagedStockInItems.length === 0 || editingStockInIndex !== null;
                    stockInAddItemButton.textContent = editingStockInIndex === null ? 'Add' : 'Save changes';
                    stockInSubmitButton.disabled = stagedStockInItems.length === 0;
                    stockInSourceButtons.forEach((button) => {
                        button.disabled = stagedStockInItems.length > 0;
                    });
                };

                const renderStockInReview = () => {
                    stockInReviewList.replaceChildren();
                    stagedStockInItems.forEach((item, index) => {
                        const reviewItem = document.createElement('article');
                        reviewItem.className = 'stock-in-review-item';
                        const itemContent = document.createElement('div');
                        const itemName = document.createElement('h4');
                        itemName.className = 'stock-in-review-item-name';
                        itemName.textContent = item.product_label || 'Unnamed product';
                        const itemDetails = document.createElement('div');
                        itemDetails.className = 'stock-in-review-item-details';
                        [
                            item.product_mode === 'new' ? 'New product' : 'Existing product',
                            `Batch ${item.batch_number}`,
                            `Quantity ${item.quantity}`,
                            `Cost ₱${Number(item.cost_price).toFixed(2)}`,
                            item.no_expiry ? 'No expiry' : `Expires ${item.expiry}`,
                            `Received ${item.date_received}`
                        ].forEach((detail) => {
                            const detailItem = document.createElement('span');
                            detailItem.textContent = detail;
                            itemDetails.appendChild(detailItem);
                        });
                        itemContent.append(itemName, itemDetails);

                        const actions = document.createElement('div');
                        actions.className = 'stock-in-review-item-actions';
                        const editButton = document.createElement('button');
                        editButton.type = 'button';
                        editButton.className = 'secondary-button';
                        editButton.textContent = 'Edit';
                        editButton.addEventListener('click', () => editStockInItem(index));
                        const removeButton = document.createElement('button');
                        removeButton.type = 'button';
                        removeButton.className = 'secondary-button';
                        removeButton.textContent = 'Remove';
                        removeButton.addEventListener('click', () => {
                            stagedStockInItems.splice(index, 1);
                            updateStagedStockInItems();
                            renderStockInReview();
                        });
                        actions.append(editButton, removeButton);
                        reviewItem.append(itemContent, actions);
                        stockInReviewList.appendChild(reviewItem);
                    });
                };

                const setStockInReviewMode = (showReview) => {
                    isReviewingStockInItems = showReview;
                    stockInComposeView.hidden = showReview;
                    stockInReviewView.hidden = !showReview;
                    stockInComposeView.querySelectorAll('input, select, textarea, button').forEach((control) => {
                        control.disabled = showReview;
                    });
                    stockInAddItemButton.hidden = showReview;
                    stockInDoneButton.hidden = showReview || stagedStockInItems.length === 0 || editingStockInIndex !== null;
                    stockInReviewBackButton.hidden = !showReview;
                    stockInSubmitButton.hidden = !showReview;
                    stockInSubmitButton.disabled = stagedStockInItems.length === 0;
                    stockInListStatus.hidden = true;
                    if (showReview) {
                        closeStockInProductDropdown();
                        renderStockInReview();
                        stockInForm.action = '<?= site_url('owner/inventory/0/stock-in') ?>';
                    } else {
                        updateStockInMode();
                    }
                    updateStagedStockInItems();
                };

                const resetStockInComposer = () => {
                    stockInProductMode.value = 'existing';
                    updateStockInMode(true);
                    stockInGenericsName.value = '';
                    stockInBrandName.value = '';
                    stockInManufacturedBy.value = '';
                    stockInNoExpiry.checked = false;
                    updateStockInExpiry();
                    stockInCategory.value = '';
                    stockInStrength.value = '';
                    stockInSrp.value = '';
                    const today = new Date();
                    stockInDateReceived.value = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
                    stockInListStatus.hidden = true;
                    closeStockInProductDropdown();
                };

                const resetStockInDraft = () => {
                    stockInForm.reset();
                    stagedStockInItems = [];
                    editingStockInIndex = null;
                    stockInBranch.value = '';
                    stockInProductMode.value = 'existing';
                    stockInItemsJson.value = '';
                    if (stockInOtherBranchName) {
                        stockInOtherBranchName.value = '';
                    }
                    matchingStockInChoices = [];
                    stockInProductOptions.replaceChildren();
                    stockInProductEmpty.hidden = true;
                    stockInProductStatus.textContent = '';
                    stockInReviewList.replaceChildren();
                    stockInReviewCount.textContent = '0 items';
                    stockInListStatus.textContent = '';
                    stockInListStatus.hidden = true;
                    stockInForm.querySelectorAll('input, select, textarea').forEach((control) => {
                        control.setCustomValidity('');
                    });
                    setStockInReviewMode(false);
                    resetStockInComposer();
                    stockInItemsJson.value = '';
                    stockInSubmitButton.textContent = 'Record Stock Received';
                };

                const currentStockInItem = () => {
                    const isNewProduct = stockInProductMode.value === 'new';
                    const selectedProduct = availableStockInProducts.find((option) => option.value === stockInProduct.value);
                    const productLabel = isNewProduct
                        ? [
                            stockInBrandName.value.trim() || stockInGenericsName.value.trim(),
                            stockInStrength.value.trim(),
                            stockInManufacturedBy.value.trim()
                        ].filter(Boolean).join(' — ')
                        : (selectedProduct ? (selectedProduct.dataset.productLabel || selectedProduct.textContent.trim()) : '');

                    return {
                        product_mode: stockInProductMode.value,
                        inventory_item_id: isNewProduct ? '' : stockInProduct.value,
                        product_label: productLabel,
                        quantity: stockInQuantity.value,
                        cost_price: stockInCostPrice.value,
                        batch_number: stockInBatchNumber.value.trim(),
                        expiry: stockInExpiry.value,
                        no_expiry: stockInNoExpiry.checked,
                        date_received: stockInDateReceived.value,
                        new_product: isNewProduct ? {
                            generics_name: stockInGenericsName.value.trim(),
                            brand_name: stockInBrandName.value.trim(),
                            manufactured_by: stockInManufacturedBy.value.trim(),
                            category: stockInCategory.value,
                            strength_dosage: stockInStrength.value.trim(),
                            srp: stockInSrp.value
                        } : null
                    };
                };

                const hasCurrentStockInEntry = () => [
                    stockInProduct.value,
                    stockInProductSearch.value,
                    stockInBatchSearch.value,
                    stockInBatchNumber.value,
                    stockInExpiry.value,
                    stockInCostPrice.value,
                    stockInQuantity.value,
                    stockInGenericsName.value,
                    stockInBrandName.value,
                    stockInManufacturedBy.value,
                    stockInCategory.value,
                    stockInStrength.value,
                    stockInSrp.value
                ].some((value) => value.trim() !== '');

                const editStockInItem = (index) => {
                    const item = stagedStockInItems[index];
                    if (!item) {
                        return;
                    }
                    editingStockInIndex = index;
                    stockInProductMode.value = item.product_mode;
                    setStockInReviewMode(false);
                    if (item.product_mode === 'existing') {
                        stockInProduct.value = item.inventory_item_id;
                        const selectedProduct = availableStockInProducts.find((option) => option.value === item.inventory_item_id);
                        stockInProductSearch.value = item.product_label || (selectedProduct ? selectedProduct.dataset.productLabel : '');
                    } else {
                        stockInGenericsName.value = item.new_product.generics_name;
                        stockInBrandName.value = item.new_product.brand_name;
                        stockInManufacturedBy.value = item.new_product.manufactured_by;
                        stockInCategory.value = item.new_product.category;
                        stockInStrength.value = item.new_product.strength_dosage;
                        stockInSrp.value = item.new_product.srp;
                    }
                    stockInQuantity.value = item.quantity;
                    stockInCostPrice.value = item.cost_price;
                    stockInBatchNumber.value = item.batch_number;
                    stockInExpiry.value = item.expiry;
                    stockInNoExpiry.checked = item.no_expiry;
                    updateStockInExpiry();
                    stockInDateReceived.value = item.date_received;
                    updateStockInMode();
                    updateStagedStockInItems();
                };

                const addCurrentStockInItem = () => {
                    stockInListStatus.hidden = true;
                    if (stockInBranch.value === '') {
                        if (stockInSourceButtons[0]) {
                            stockInSourceButtons[0].focus();
                        }
                        stockInListStatus.textContent = 'Choose where the stock came from before adding products.';
                        stockInListStatus.hidden = false;
                        return;
                    }
                    if (!['existing', 'new'].includes(stockInProductMode.value)) {
                        if (stockInModeButtons[0]) {
                            stockInModeButtons[0].focus();
                        }
                        stockInListStatus.textContent = 'Choose whether this is an existing or new product.';
                        stockInListStatus.hidden = false;
                        return;
                    }
                    if (stockInProductMode.value === 'existing' && !stockInProduct.value) {
                        stockInProductSearch.setCustomValidity('Choose a product and batch from the suggestions.');
                        stockInProductSearch.reportValidity();
                        stockInProductSearch.focus();
                        return;
                    }
                    if (!stockInForm.checkValidity()) {
                        stockInForm.reportValidity();
                        return;
                    }

                    const wasEditing = editingStockInIndex !== null;
                    const item = currentStockInItem();
                    if (editingStockInIndex === null) {
                        stagedStockInItems.push(item);
                    } else {
                        stagedStockInItems[editingStockInIndex] = item;
                    }
                    editingStockInIndex = null;
                    updateStagedStockInItems();
                    resetStockInComposer();
                    if (wasEditing) {
                        setStockInReviewMode(true);
                    } else {
                        const stagedCount = stagedStockInItems.length;
                        stockInListStatus.textContent = `Product added. ${stagedCount} ${stagedCount === 1 ? 'product is' : 'products are'} now in the Stock Received list.`;
                        stockInListStatus.hidden = false;
                    }
                };

                try {
                    const restoredItems = stockInItemsJson.value.trim() === '' ? [] : JSON.parse(stockInItemsJson.value);
                    const restoredItemsAreValid = Array.isArray(restoredItems) && restoredItems.every((item) => {
                        if (!item || typeof item !== 'object' || Array.isArray(item)) {
                            return false;
                        }
                        const commonFields = ['product_label', 'quantity', 'cost_price', 'batch_number', 'expiry', 'date_received'];
                        if (!['existing', 'new'].includes(item.product_mode) || !commonFields.every((field) => typeof item[field] === 'string') || typeof item.no_expiry !== 'boolean') {
                            return false;
                        }
                        return item.product_mode === 'existing'
                            ? typeof item.inventory_item_id === 'string'
                                && item.inventory_item_id !== ''
                            : item.new_product
                                && typeof item.new_product === 'object'
                                && ['generics_name', 'brand_name', 'manufactured_by', 'category', 'strength_dosage', 'srp']
                                    .every((field) => typeof item.new_product[field] === 'string');
                    });
                    if (restoredItemsAreValid) {
                        stagedStockInItems = restoredItems;
                        updateStagedStockInItems();
                        if (stagedStockInItems.length > 0) {
                            setStockInReviewMode(true);
                        }
                    } else if (stockInItemsJson.value.trim() !== '') {
                        stockInListStatus.textContent = 'The saved product list could not be restored. Please start a new Stock Received list.';
                        stockInListStatus.hidden = false;
                    }
                } catch {
                    if (!(error instanceof SyntaxError)) {
                        throw error;
                    }
                    console.error('The saved Stock Received list could not be restored.', error);
                    stockInListStatus.textContent = 'The saved product list could not be restored. Please start a new Stock Received list.';
                    stockInListStatus.hidden = false;
                }

                stockInSourceButtons.forEach((button) => {
                    button.addEventListener('click', () => {
                        stockInListStatus.hidden = true;
                        stockInBranch.value = button.dataset.stockInSource || '';
                        closeStockInProductDropdown();
                        updateStockInProductOptions();
                    });
                });
                stockInProductSearch.addEventListener('focus', () => {
                    stockInProductSearch.select();
                    renderStockInProductDropdown();
                });
                stockInProductSearch.addEventListener('input', () => {
                    stockInListStatus.hidden = true;
                    stockInProduct.value = '';
                    stockInBatchSearch.value = '';
                    stockInBatchNumber.value = '';
                    stockInExpiry.value = '';
                    stockInCostPrice.value = '';
                    stockInQuantity.value = '';
                    stockInProductSearch.setCustomValidity('');
                    updateStockInProductOptions();
                    renderStockInProductDropdown();
                });
                stockInBatchSearch.addEventListener('input', renderStockInProductDropdown);
                stockInBatchSearch.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                    } else if (event.key === 'Escape') {
                        event.preventDefault();
                        stockInBatchSearch.value = '';
                        renderStockInProductDropdown();
                    }
                });
                stockInProductSearch.addEventListener('change', () => updateStockInProductOptions());
                stockInProductSearch.addEventListener('keydown', (event) => {
                    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                        event.preventDefault();
                        if (stockInProductDropdown.hidden) {
                            renderStockInProductDropdown();
                        }
                        if (matchingStockInChoices.length > 0) {
                            activeStockInProductIndex = event.key === 'ArrowDown'
                                ? (activeStockInProductIndex + 1) % matchingStockInChoices.length
                                : (activeStockInProductIndex <= 0 ? matchingStockInChoices.length - 1 : activeStockInProductIndex - 1);
                            matchingStockInChoices.forEach((option, index) => {
                                option.classList.toggle('is-active', index === activeStockInProductIndex);
                            });
                            stockInProductSearch.setAttribute('aria-activedescendant', `stock-in-product-option-${activeStockInProductIndex}`);
                            matchingStockInChoices[activeStockInProductIndex].scrollIntoView({ block: 'nearest' });
                        }
                    } else if (event.key === 'Enter' && !stockInProductDropdown.hidden && activeStockInProductIndex >= 0) {
                        event.preventDefault();
                        matchingStockInChoices[activeStockInProductIndex].click();
                    } else if (event.key === 'Escape' && !stockInProductDropdown.hidden) {
                        event.preventDefault();
                        closeStockInProductDropdown();
                    }
                });
                stockInProductCombobox.addEventListener('focusout', () => {
                    window.setTimeout(() => {
                        if (!stockInProductCombobox.contains(document.activeElement)) {
                            closeStockInProductDropdown();
                        }
                    }, 0);
                });
                document.addEventListener('pointerdown', (event) => {
                    if (!stockInProductCombobox.contains(event.target)) {
                        closeStockInProductDropdown();
                    }
                });
                stockInForm.addEventListener('submit', (event) => {
                    if (!isReviewingStockInItems && stockInBranch.value === '') {
                        event.preventDefault();
                        if (stockInSourceButtons[0]) {
                            stockInSourceButtons[0].focus();
                        }
                    } else if (!isReviewingStockInItems && stockInProductMode.value !== 'new' && stockInProductMode.value !== 'existing') {
                        event.preventDefault();
                        if (stockInModeButtons[0]) {
                            stockInModeButtons[0].focus();
                        }
                    } else if (!isReviewingStockInItems && stockInProductMode.value === 'existing' && !stockInProduct.value) {
                        event.preventDefault();
                        stockInProductSearch.setCustomValidity('Choose a product from the suggestions.');
                        stockInProductSearch.reportValidity();
                    } else if (stockInBranch.value === 'other' && stockInOtherBranchName && !stockInOtherBranchName.value.trim()) {
                        event.preventDefault();
                        stockInOtherBranchName.reportValidity();
                    } else if (isReviewingStockInItems && stagedStockInItems.length === 0) {
                        event.preventDefault();
                        stockInSubmitButton.disabled = true;
                    } else if (isReviewingStockInItems) {
                        stockInItemsJson.value = JSON.stringify(stagedStockInItems);
                        stockInForm.action = '<?= site_url('owner/inventory/0/stock-in') ?>';
                        stockInSubmitButton.disabled = true;
                        stockInSubmitButton.textContent = 'Recording stock...';
                    }
                });
                stockInModeButtons.forEach((button) => {
                    button.addEventListener('click', () => {
                        stockInListStatus.hidden = true;
                        stockInProductMode.value = button.dataset.stockInMode || '';
                        updateStockInMode(true);
                    });
                });
                stockInAddItemButton.addEventListener('click', addCurrentStockInItem);
                stockInDoneButton.addEventListener('click', () => {
                    if (editingStockInIndex !== null) {
                        stockInListStatus.textContent = 'Save your product changes before reviewing the list.';
                        stockInListStatus.hidden = false;
                        return;
                    }
                    if (hasCurrentStockInEntry()) {
                        stockInListStatus.textContent = 'Add the current product first, or clear it before reviewing the list.';
                        stockInListStatus.hidden = false;
                        return;
                    }
                    if (stagedStockInItems.length > 0) {
                        setStockInReviewMode(true);
                    }
                });
                stockInReviewBackButton.addEventListener('click', () => {
                    editingStockInIndex = null;
                    resetStockInComposer();
                    setStockInReviewMode(false);
                });
                if (isReviewingStockInItems) {
                    stockInComposeView.querySelectorAll('input, select, textarea, button').forEach((control) => {
                        control.disabled = true;
                    });
                } else {
                    updateStockInMode();
                }

                if (openStockInDialogButton) {
                    openStockInDialogButton.addEventListener('click', () => stockInDialog.showModal());
                }
                if (closeStockInDialogButton) {
                    closeStockInDialogButton.addEventListener('click', () => stockInDialog.close());
                }
                if (cancelStockInDialogButton) {
                    cancelStockInDialogButton.addEventListener('click', () => stockInDialog.close());
                }
                stockInDialog.addEventListener('close', resetStockInDraft);
                stockInDialog.addEventListener('click', (event) => {
                    if (event.target === stockInDialog) {
                        stockInDialog.close();
                    }
                });
                if (reopenStockInDialog || stagedStockInItems.length > 0) {
                    showView('stock-in');
                    history.replaceState(null, '', '#stock-in');
                    if (!stockInDialog.open) {
                        stockInDialog.showModal();
                    }
                }
            }

            if (
                transferDialog && transferForm && transferSourceBranchId && transferDestinationBranch
                && transferProductCombobox && transferProductSearch && transferProductDropdown && transferProductOptions
                && transferProductEmpty && transferProductStatus && transferProduct && transferQuantity
                && transferAvailable && transferBatchNumber && transferExpiry && transferDetailFields
                && transferBatchItemsJson && transferComposeView && transferReviewView && transferReviewList
                && transferReviewCount && transferListStatus && transferAddItemButton && transferDoneButton
                && transferReviewBackButton && submitTransferButton && changeTransferDestinationButton
            ) {
                let matchingTransferProducts = [];
                let matchingTransferChoices = [];
                let stagedTransferItems = [];
                let editingTransferIndex = null;
                let isReviewingTransferItems = false;

                const closeTransferProductDropdown = () => {
                    transferProductDropdown.hidden = true;
                    transferProductSearch.setAttribute('aria-expanded', 'false');
                    transferProductSearch.removeAttribute('aria-activedescendant');
                };

                const getAlreadyStagedTransferQuantity = (inventoryItemId) => stagedTransferItems.reduce((total, item, index) => {
                    return item.inventory_item_id === Number(inventoryItemId) && index !== editingTransferIndex
                        ? total + item.quantity
                        : total;
                }, 0);

                const getRemainingTransferQuantity = (option) => {
                    return Math.max(
                        0,
                        Number(option.dataset.quantity) - getAlreadyStagedTransferQuantity(option.value)
                    );
                };

                const getTransferProductOptionLabel = (option) => {
                    const productName = option.dataset.productName || 'Unnamed product';
                    const batchNumber = option.dataset.batchNumber || '—';
                    const expiry = option.dataset.expiryLabel || '—';
                    const remainingQuantity = getRemainingTransferQuantity(option);

                    return `${productName} | Batch ${batchNumber} | Expires ${expiry} | Available to add ${remainingQuantity}`;
                };

                const refreshTransferProductOptionLabels = () => {
                    Array.from(transferProduct.options).forEach((option) => {
                        if (option.value !== '') {
                            option.textContent = getTransferProductOptionLabel(option);
                        }
                    });
                };

                const updateTransferFormVisibility = () => {
                    const hasDestination = transferDestinationBranch.value !== '';
                    const selectedProduct = Array.from(transferProduct.options).find((option) => {
                        return option.value !== ''
                            && option.value === transferProduct.value
                            && option.dataset.branchId === transferSourceBranchId;
                    });
                    const hasSelectedProduct = selectedProduct !== undefined;
                    const hasAvailableProducts = transferProduct.options.length > 1;
                    transferProductCombobox.hidden = !hasDestination;
                    transferProductSearch.disabled = isReviewingTransferItems || !hasDestination || !hasAvailableProducts;
                    transferProductSearch.required = !isReviewingTransferItems && hasDestination && hasAvailableProducts;
                    transferDetailFields.hidden = isReviewingTransferItems || !hasDestination || !hasSelectedProduct;
                    transferDetailFields.disabled = transferDetailFields.hidden;
                    const quantity = Number(transferQuantity.value);
                    const remainingQuantity = hasSelectedProduct
                        ? getRemainingTransferQuantity(selectedProduct)
                        : 0;
                    if (hasSelectedProduct) {
                        transferQuantity.max = String(remainingQuantity);
                    }
                    if (hasSelectedProduct) {
                        const quantityToTransfer = Number.isSafeInteger(quantity) && quantity > 0
                            ? quantity
                            : 0;
                        transferAvailable.textContent = String(Math.max(0, remainingQuantity - quantityToTransfer));
                    } else {
                        transferAvailable.textContent = '';
                    }
                    const validQuantity = Number.isSafeInteger(quantity)
                        && quantity > 0
                        && quantity <= remainingQuantity;
                    const quantityText = transferQuantity.value.trim();
                    let quantityError = '';
                    if (quantityText !== '') {
                        if (!Number.isSafeInteger(quantity) || quantity < 1) {
                            quantityError = 'Enter a whole quantity of at least 1.';
                        } else if (hasSelectedProduct && quantity > remainingQuantity) {
                            const alreadyStagedQuantity = getAlreadyStagedTransferQuantity(selectedProduct.value);
                            const availableQuantity = Number(selectedProduct.dataset.quantity);
                            quantityError = remainingQuantity === 0 && alreadyStagedQuantity >= availableQuantity
                                ? `All ${availableQuantity} units available in this batch are already in the transfer list.`
                                : remainingQuantity === 0
                                    ? 'No units are available in this batch.'
                                    : `Only ${remainingQuantity} additional unit${remainingQuantity === 1 ? '' : 's'} can be transferred from this batch.`;
                        }
                    }
                    transferQuantity.setCustomValidity(quantityError);
                    if (quantityError !== '') {
                        transferListStatus.textContent = quantityError;
                        transferListStatus.hidden = false;
                    } else if (
                        transferListStatus.textContent.startsWith('Enter a whole quantity')
                        || transferListStatus.textContent.startsWith('Only ')
                        || transferListStatus.textContent.startsWith('The combined quantity')
                    ) {
                        transferListStatus.hidden = true;
                    }
                    transferAddItemButton.disabled = isReviewingTransferItems || !hasDestination || !hasSelectedProduct || !validQuantity;
                    transferDoneButton.disabled = isReviewingTransferItems || stagedTransferItems.length === 0;
                    submitTransferButton.disabled = !isReviewingTransferItems || stagedTransferItems.length === 0;
                };

                const clearTransferProduct = (clearSearch = true) => {
                    transferProduct.value = '';
                    if (clearSearch) {
                        transferProductSearch.value = '';
                    }
                    transferBatchNumber.value = '';
                    transferExpiry.value = '';
                    transferAvailable.textContent = '';
                    transferQuantity.value = '';
                    transferQuantity.max = '4294967295';
                    closeTransferProductDropdown();
                    updateTransferFormVisibility();
                };

                const updateTransferDestinationOptions = () => {
                    Array.from(transferDestinationBranch.options).forEach((option) => {
                        option.disabled = option.value !== '' && option.value === transferSourceBranchId;
                    });
                    if (transferDestinationBranch.value === transferSourceBranchId) {
                        transferDestinationBranch.value = '';
                    }
                    transferDestinationBranch.setCustomValidity('');
                    transferDestinationButtons.forEach((button) => {
                        button.disabled = isReviewingTransferItems
                            || stagedTransferItems.length > 0
                            || button.dataset.transferDestination === transferSourceBranchId
                            || transferDestinationBranch.value !== '';
                        button.setAttribute('aria-pressed', button.dataset.transferDestination === transferDestinationBranch.value ? 'true' : 'false');
                    });
                    changeTransferDestinationButton.hidden = transferDestinationBranch.value === ''
                        || isReviewingTransferItems
                        || stagedTransferItems.length > 0;
                    const isOtherRecipient = transferDestinationBranch.value === 'other';
                    if (transferOtherDestinationField && transferOtherDestinationName) {
                        transferOtherDestinationField.hidden = !isOtherRecipient;
                        transferOtherDestinationName.disabled = !isOtherRecipient;
                        transferOtherDestinationName.required = isOtherRecipient;
                        transferOtherDestinationName.readOnly = isReviewingTransferItems || stagedTransferItems.length > 0;
                    }
                    updateTransferFormVisibility();
                };

                const selectTransferProduct = (option) => {
                    transferListStatus.hidden = true;
                    transferProduct.value = option.value;
                    transferProductSearch.value = getTransferProductOptionLabel(option);
                    transferProductSearch.setCustomValidity('');
                    transferBatchNumber.value = option.dataset.batchNumber || '';
                    transferExpiry.value = option.dataset.expiry || '';
                    const remainingQuantity = getRemainingTransferQuantity(option);
                    transferAvailable.textContent = String(remainingQuantity);
                    transferQuantity.max = String(remainingQuantity);
                    if (Number(transferQuantity.value) > Number(transferQuantity.max)) {
                        transferQuantity.value = '';
                    }
                    closeTransferProductDropdown();
                    updateTransferFormVisibility();
                };

                const syncTransferItemsJson = () => {
                    transferBatchItemsJson.value = JSON.stringify(stagedTransferItems);
                    refreshTransferProductOptionLabels();
                };

                const renderTransferReview = () => {
                    transferReviewList.replaceChildren();
                    transferReviewCount.textContent = `${stagedTransferItems.length} ${stagedTransferItems.length === 1 ? 'item' : 'items'}`;

                    stagedTransferItems.forEach((item, index) => {
                        const option = Array.from(transferProduct.options).find((candidate) => {
                            return candidate.value === String(item.inventory_item_id);
                        });
                        const reviewItem = document.createElement('article');
                        reviewItem.className = 'stock-in-review-item';
                        const content = document.createElement('div');
                        const name = document.createElement('h4');
                        name.className = 'stock-in-review-item-name';
                        name.textContent = option ? option.dataset.productName || option.textContent.trim() : 'Unavailable product';
                        const details = document.createElement('div');
                        details.className = 'stock-in-review-item-details';
                        [
                            `Batch ${option ? option.dataset.batchNumber || '—' : '—'}`,
                            `Expiry ${option ? option.dataset.expiryLabel || '—' : '—'}`,
                            `Available to add ${option ? getRemainingTransferQuantity(option) : '0'}`,
                            `Transfer quantity ${item.quantity}`
                        ].forEach((detail) => {
                            const detailText = document.createElement('span');
                            detailText.textContent = detail;
                            details.appendChild(detailText);
                        });
                        content.append(name, details);

                        const actions = document.createElement('div');
                        actions.className = 'stock-in-review-item-actions';
                        const editButton = document.createElement('button');
                        editButton.type = 'button';
                        editButton.className = 'secondary-button';
                        editButton.textContent = 'Edit';
                        editButton.addEventListener('click', () => {
                            const selectedOption = Array.from(transferProduct.options).find((candidate) => {
                                return candidate.value === String(item.inventory_item_id);
                            });
                            if (!selectedOption) {
                                transferListStatus.textContent = 'This batch is no longer available. Remove it and select another batch.';
                                transferListStatus.hidden = false;
                                return;
                            }
                            editingTransferIndex = index;
                            setTransferReviewMode(false);
                            selectTransferProduct(selectedOption);
                            transferQuantity.value = String(item.quantity);
                            updateTransferFormVisibility();
                            transferQuantity.focus();
                            transferListStatus.hidden = true;
                        });
                        const removeButton = document.createElement('button');
                        removeButton.type = 'button';
                        removeButton.className = 'secondary-button';
                        removeButton.textContent = 'Remove';
                        removeButton.addEventListener('click', () => {
                            stagedTransferItems.splice(index, 1);
                            if (editingTransferIndex === index) {
                                editingTransferIndex = null;
                            } else if (editingTransferIndex !== null && editingTransferIndex > index) {
                                editingTransferIndex -= 1;
                            }
                            syncTransferItemsJson();
                            renderTransferReview();
                            updateTransferDestinationOptions();
                            if (stagedTransferItems.length === 0) {
                                setTransferReviewMode(false);
                                transferListStatus.textContent = 'Add a product batch to continue.';
                                transferListStatus.hidden = false;
                            }
                        });
                        actions.append(editButton, removeButton);
                        reviewItem.append(content, actions);
                        transferReviewList.appendChild(reviewItem);
                    });
                };

                const setTransferReviewMode = (isReviewing) => {
                    isReviewingTransferItems = isReviewing;
                    transferComposeView.hidden = isReviewing;
                    transferComposeView.querySelectorAll('input, select, textarea, button').forEach((control) => {
                        control.disabled = isReviewing;
                    });
                    transferReviewView.hidden = !isReviewing;
                    transferAddItemButton.hidden = isReviewing;
                    transferAddItemButton.textContent = editingTransferIndex === null ? 'Add' : 'Save changes';
                    transferDoneButton.hidden = isReviewing || editingTransferIndex !== null;
                    transferReviewBackButton.hidden = !isReviewing;
                    submitTransferButton.hidden = !isReviewing;
                    updateTransferDestinationOptions();
                };

                const restoreTransferItems = () => {
                    const savedItems = transferBatchItemsJson.value.trim();
                    if (savedItems === '') {
                        return;
                    }

                    let parsedItems;
                    try {
                        parsedItems = JSON.parse(savedItems);
                    } catch (error) {
                        transferListStatus.textContent = 'The saved transfer list could not be restored. Please add the products again.';
                        transferListStatus.hidden = false;
                        return;
                    }

                    if (!Array.isArray(parsedItems)) {
                        transferListStatus.textContent = 'The saved transfer list could not be restored. Please add the products again.';
                        transferListStatus.hidden = false;
                        return;
                    }

                    for (const item of parsedItems) {
                        const option = Array.from(transferProduct.options).find((candidate) => {
                            return candidate.value === String(item.inventory_item_id);
                        });
                        const quantity = Number(item.quantity);
                        const available = option ? Number(option.dataset.quantity) : 0;
                        if (!option || !Number.isSafeInteger(quantity) || quantity < 1 || quantity > available) {
                            transferListStatus.textContent = 'A saved batch or quantity is no longer valid. Review the list and update it.';
                            transferListStatus.hidden = false;
                            continue;
                        }
                        stagedTransferItems.push({
                            inventory_item_id: Number(option.value),
                            quantity
                        });
                    }

                    syncTransferItemsJson();
                    renderTransferReview();
                    if (stagedTransferItems.length > 0) {
                        setTransferReviewMode(true);
                    }
                };

                const resetTransferDraft = () => {
                    stagedTransferItems = [];
                    editingTransferIndex = null;
                    transferDestinationBranch.value = '';
                    transferBatchItemsJson.value = '';
                    transferProductSearch.setCustomValidity('');
                    transferQuantity.setCustomValidity('');
                    transferDestinationBranch.setCustomValidity('');
                    if (transferOtherDestinationName) {
                        transferOtherDestinationName.value = '';
                    }
                    matchingTransferProducts = [];
                    matchingTransferChoices = [];
                    transferProductOptions.replaceChildren();
                    transferProductEmpty.hidden = true;
                    transferProductStatus.textContent = '';
                    transferListStatus.textContent = '';
                    transferListStatus.hidden = true;
                    transferReviewList.replaceChildren();
                    transferReviewCount.textContent = '0 items';
                    setTransferReviewMode(false);
                    clearTransferProduct();
                    syncTransferItemsJson();
                    updateTransferDestinationOptions();
                };

                const renderTransferProductDropdown = () => {
                    const searchTerm = transferProductSearch.value.trim().toLocaleLowerCase();
                    if (searchTerm === '') {
                        matchingTransferProducts = [];
                        transferProductOptions.replaceChildren();
                        transferProductEmpty.hidden = true;
                        transferProductDropdown.hidden = true;
                        transferProductSearch.setAttribute('aria-expanded', 'false');
                        transferProductSearch.removeAttribute('aria-activedescendant');
                        transferProductStatus.textContent = '';
                        return;
                    }

                    matchingTransferProducts = Array.from(transferProduct.options).filter((option) => {
                        return option.value !== ''
                            && option.dataset.branchId === transferSourceBranchId
                            && option.textContent.trim().toLocaleLowerCase().includes(searchTerm);
                    });
                    transferProductOptions.replaceChildren();
                    matchingTransferChoices = [];
                    const productGroups = new Map();
                    let renderedTransferOptionIndex = 0;
                    matchingTransferProducts.forEach((option) => {
                        const productKey = option.dataset.productKey || option.dataset.productName || option.value;
                        if (!productGroups.has(productKey)) {
                            productGroups.set(productKey, {
                                label: option.dataset.productName || 'Unnamed product',
                                options: []
                            });
                        }
                        productGroups.get(productKey).options.push(option);
                    });
                    productGroups.forEach((group) => {
                        const productGroup = document.createElement('div');
                        productGroup.className = 'transfer-product-group';
                        productGroup.setAttribute('role', 'group');
                        productGroup.setAttribute('aria-label', group.label);

                        const productHeading = document.createElement('div');
                        productHeading.className = 'stock-in-product-group-title';
                        productHeading.textContent = group.label;
                        productGroup.appendChild(productHeading);

                        group.options.forEach((option) => {
                            const remainingQuantity = getRemainingTransferQuantity(option);
                            const resultButton = document.createElement('button');
                            resultButton.type = 'button';
                            resultButton.id = `transfer-product-option-${renderedTransferOptionIndex}`;
                            renderedTransferOptionIndex += 1;
                            resultButton.className = 'stock-in-product-option transfer-batch-option';
                            resultButton.disabled = remainingQuantity === 0;
                            resultButton.setAttribute('role', 'option');
                            resultButton.setAttribute('aria-selected', option.value === transferProduct.value ? 'true' : 'false');
                            if (resultButton.disabled) {
                                resultButton.title = 'All available units from this batch are already in the transfer list.';
                            }
                            resultButton.setAttribute(
                                'aria-label',
                                `Batch ${option.dataset.batchNumber || 'not set'}, expires ${option.dataset.expiryLabel || 'not set'}, available to add ${remainingQuantity}`
                            );

                            const batch = document.createElement('span');
                            batch.className = 'transfer-product-option-cell';
                            const batchLabel = document.createElement('small');
                            batchLabel.textContent = 'Batch';
                            const batchValue = document.createElement('strong');
                            batchValue.textContent = option.dataset.batchNumber || '—';
                            batch.append(batchLabel, batchValue);

                            const expiry = document.createElement('span');
                            expiry.className = 'transfer-product-option-cell';
                            const expiryLabel = document.createElement('small');
                            expiryLabel.textContent = 'Expiry';
                            const expiryValue = document.createElement('strong');
                            expiryValue.textContent = option.dataset.expiryLabel || '—';
                            expiry.append(expiryLabel, expiryValue);

                            const available = document.createElement('span');
                            available.className = 'transfer-product-option-cell transfer-batch-available';
                            const availableLabel = document.createElement('small');
                            availableLabel.textContent = 'Available to add';
                            const availableValue = document.createElement('strong');
                            availableValue.textContent = String(remainingQuantity);
                            available.append(availableLabel, availableValue);

                            resultButton.append(batch, expiry, available);
                            resultButton.addEventListener('mousedown', (event) => event.preventDefault());
                            resultButton.addEventListener('click', () => selectTransferProduct(option));
                            if (!resultButton.disabled) {
                                matchingTransferChoices.push(resultButton);
                            }
                            productGroup.appendChild(resultButton);
                        });
                        transferProductOptions.appendChild(productGroup);
                    });

                    transferProductEmpty.textContent = matchingTransferProducts.length === 0
                        ? 'No matching batches.'
                        : 'All matching batches are already fully added to this transfer list.';
                    transferProductEmpty.hidden = matchingTransferChoices.length > 0;
                    transferProductDropdown.hidden = false;
                    transferProductSearch.setAttribute('aria-expanded', 'true');
                    transferProductStatus.textContent = matchingTransferProducts.length === 0
                        ? 'No matching batches.'
                        : matchingTransferChoices.length === 0
                            ? 'All matching batches are fully staged.'
                            : `${matchingTransferProducts.length} matching batches; ${matchingTransferChoices.length} have stock available to add.`;
                    transferProductSearch.removeAttribute('aria-activedescendant');
                };

                transferDestinationButtons.forEach((button) => {
                    button.addEventListener('click', () => {
                        if (button.disabled) {
                            return;
                        }
                        transferDestinationBranch.value = button.dataset.transferDestination || '';
                        updateTransferDestinationOptions();
                    });
                });
                changeTransferDestinationButton.addEventListener('click', () => {
                    if (isReviewingTransferItems || stagedTransferItems.length > 0) {
                        return;
                    }
                    transferDestinationBranch.value = '';
                    if (transferOtherDestinationName) {
                        transferOtherDestinationName.value = '';
                    }
                    clearTransferProduct();
                    transferListStatus.hidden = true;
                    updateTransferDestinationOptions();
                });
                transferDestinationBranch.addEventListener('change', () => {
                    updateTransferDestinationOptions();
                    transferDestinationBranch.setCustomValidity(
                        transferDestinationBranch.value !== '' && transferDestinationBranch.value === transferSourceBranchId
                            ? 'Choose a destination branch different from the source branch.'
                            : ''
                    );
                });
                transferProductSearch.addEventListener('focus', renderTransferProductDropdown);
                transferProductSearch.addEventListener('input', () => {
                    transferListStatus.hidden = true;
                    transferProductSearch.setCustomValidity('');
                    const selectedOption = Array.from(transferProduct.options).find((option) => {
                        return option.value === transferProduct.value
                            && option.textContent.trim() === transferProductSearch.value.trim();
                    });
                    if (!selectedOption) {
                        clearTransferProduct(false);
                    }
                    renderTransferProductDropdown();
                });
                transferProductSearch.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' && !transferProductDropdown.hidden) {
                        event.preventDefault();
                        const firstResult = matchingTransferChoices[0];
                        if (firstResult) {
                            firstResult.click();
                        }
                    } else if (event.key === 'Escape') {
                        closeTransferProductDropdown();
                    }
                });
                transferQuantity.addEventListener('input', updateTransferFormVisibility);
                transferAddItemButton.addEventListener('click', () => {
                    transferListStatus.hidden = true;
                    if (transferDestinationBranch.value === '') {
                        const firstAvailableDestination = transferDestinationButtons.find((button) => !button.disabled);
                        if (firstAvailableDestination) {
                            firstAvailableDestination.focus();
                        }
                        transferListStatus.textContent = 'Choose a destination before adding products.';
                        transferListStatus.hidden = false;
                        return;
                    }
                    if (!transferProduct.value) {
                        transferProductSearch.setCustomValidity('Choose a product batch from the suggestions.');
                    }
                    const quantity = Number(transferQuantity.value);
                    const selectedOption = Array.from(transferProduct.options).find((option) => {
                        return option.value === transferProduct.value;
                    });
                    const alreadyStagedQuantity = stagedTransferItems.reduce((total, item, index) => {
                        return item.inventory_item_id === Number(transferProduct.value) && index !== editingTransferIndex
                            ? total + item.quantity
                            : total;
                    }, 0);
                    const combinedQuantity = alreadyStagedQuantity + quantity;
                    transferQuantity.setCustomValidity(
                        !Number.isSafeInteger(quantity) || quantity < 1 || quantity > Number(transferQuantity.max)
                            ? 'Enter a whole quantity within the available stock.'
                            : selectedOption && combinedQuantity > Number(selectedOption.dataset.quantity)
                                ? 'The combined quantity for this batch exceeds the available stock.'
                            : ''
                    );
                    if (!transferForm.reportValidity()) {
                        const invalidControl = transferForm.querySelector(':invalid');
                        transferListStatus.textContent = invalidControl && invalidControl.validationMessage
                            ? invalidControl.validationMessage
                            : 'Check the destination, product, and quantity before adding.';
                        transferListStatus.hidden = false;
                        return;
                    }

                    const wasEditingTransferItem = editingTransferIndex !== null;
                    const stagedItem = {
                        inventory_item_id: Number(transferProduct.value),
                        quantity
                    };
                    if (editingTransferIndex === null) {
                        stagedTransferItems.push(stagedItem);
                    } else {
                        stagedTransferItems[editingTransferIndex] = stagedItem;
                        editingTransferIndex = null;
                    }
                    syncTransferItemsJson();
                    renderTransferReview();
                    clearTransferProduct();
                    updateTransferDestinationOptions();
                    if (wasEditingTransferItem) {
                        setTransferReviewMode(true);
                        transferListStatus.hidden = true;
                    } else {
                        transferAddItemButton.textContent = 'Add';
                        transferDoneButton.hidden = false;
                        const stagedCount = stagedTransferItems.length;
                        transferListStatus.textContent = `Product added. ${stagedCount} ${stagedCount === 1 ? 'product is' : 'products are'} now in the transfer list.`;
                        transferListStatus.hidden = false;
                    }
                });
                transferDoneButton.addEventListener('click', () => {
                    if (transferProduct.value || transferQuantity.value !== '') {
                        transferListStatus.textContent = transferQuantity.validationMessage
                            || 'Click Add to include the current product before reviewing the list.';
                        transferListStatus.hidden = false;
                        return;
                    }
                    if (stagedTransferItems.length === 0) {
                        transferListStatus.textContent = 'Add at least one product before reviewing the list.';
                        transferListStatus.hidden = false;
                        return;
                    }
                    clearTransferProduct();
                    renderTransferReview();
                    setTransferReviewMode(true);
                    transferListStatus.hidden = true;
                });
                transferReviewBackButton.addEventListener('click', () => {
                    editingTransferIndex = null;
                    clearTransferProduct();
                    setTransferReviewMode(false);
                    transferListStatus.hidden = true;
                });
                document.addEventListener('click', (event) => {
                    const combobox = document.getElementById('transfer-product-combobox');
                    if (combobox && !combobox.contains(event.target)) {
                        closeTransferProductDropdown();
                    }
                });

                refreshTransferProductOptionLabels();
                const initialTransferOption = Array.from(transferProduct.options).find((option) => {
                    return option.value !== ''
                        && option.value === transferProduct.value
                        && option.dataset.branchId === transferSourceBranchId;
                });
                if (initialTransferOption) {
                    selectTransferProduct(initialTransferOption);
                } else {
                    clearTransferProduct();
                    transferProductSearch.value = '';
                }
                updateTransferDestinationOptions();
                restoreTransferItems();

                if (openTransferDialogButton) {
                    openTransferDialogButton.addEventListener('click', () => transferDialog.showModal());
                }
                if (closeTransferDialogButton) {
                    closeTransferDialogButton.addEventListener('click', () => transferDialog.close());
                }
                if (cancelTransferDialogButton) {
                    cancelTransferDialogButton.addEventListener('click', () => transferDialog.close());
                }
                transferDialog.addEventListener('close', resetTransferDraft);
                transferDialog.addEventListener('click', (event) => {
                    if (event.target === transferDialog) {
                        transferDialog.close();
                    }
                });
                transferForm.addEventListener('submit', (event) => {
                    if (!isReviewingTransferItems || stagedTransferItems.length === 0) {
                        event.preventDefault();
                        transferListStatus.textContent = 'Add products and review the transfer list before recording it.';
                        transferListStatus.hidden = false;
                        return;
                    }
                    if (transferDestinationBranch.value === '') {
                        event.preventDefault();
                        const firstAvailableDestination = transferDestinationButtons.find((button) => !button.disabled);
                        if (firstAvailableDestination) {
                            firstAvailableDestination.focus();
                        }
                        return;
                    }
                    if (transferDestinationBranch.value === transferSourceBranchId) {
                        transferDestinationBranch.setCustomValidity('Choose a destination branch different from the source branch.');
                    } else {
                        transferDestinationBranch.setCustomValidity('');
                    }
                    syncTransferItemsJson();
                    if (!transferForm.reportValidity()) {
                        event.preventDefault();
                        return;
                    }
                    if (submitTransferButton) {
                        submitTransferButton.disabled = true;
                        submitTransferButton.textContent = 'Recording transfer...';
                    }
                });
                if (reopenTransferDialog) {
                    showView('stock-out');
                    history.replaceState(null, '', '#stock-out');
                    transferDialog.showModal();
                }
            }

            if (accountDialog && openDialogButton && closeDialogButton && cancelDialogButton) {
                if (newUserRoleSelect && newUserBranchesField && newUserBranchesSelect && ownerBranchNote) {
                    const updateNewUserBranchVisibility = () => {
                        const ownerSelected = newUserRoleSelect.value === 'owner';
                        newUserBranchesField.hidden = ownerSelected;
                        syncBranchAssignmentRequired(newUserBranchesSelect, ownerSelected);
                        ownerBranchNote.hidden = !ownerSelected;
                    };
                    newUserRoleSelect.addEventListener('change', updateNewUserBranchVisibility);
                    updateNewUserBranchVisibility();
                }

                [newUserBranchesSelect, editUserBranches].forEach((branchList) => {
                    if (!branchList) {
                        return;
                    }
                    branchList.querySelectorAll('input[name="branch_ids[]"]').forEach((checkbox) => {
                        checkbox.addEventListener('change', () => {
                            syncBranchAssignmentRequired(
                                branchList,
                                branchList === newUserBranchesSelect && newUserRoleSelect.value === 'owner'
                            );
                        });
                    });
                    syncBranchAssignmentRequired(
                        branchList,
                        branchList === newUserBranchesSelect && newUserRoleSelect.value === 'owner'
                    );
                });
                if (newUserRoleSelect && newUserBranchesSelect) {
                    newUserRoleSelect.addEventListener('change', () => {
                        syncBranchAssignmentRequired(newUserBranchesSelect, newUserRoleSelect.value === 'owner');
                    });
                }
                document.querySelectorAll('[data-select-all-branches]').forEach((button) => {
                    button.addEventListener('click', () => {
                        const branchList = document.getElementById(button.dataset.selectAllBranches);
                        if (!branchList) {
                            return;
                        }

                        branchList.querySelectorAll('input[name="branch_ids[]"]').forEach((checkbox) => {
                            checkbox.checked = true;
                        });
                        syncBranchAssignmentRequired(branchList, false);
                    });
                });

                openDialogButton.addEventListener('click', () => accountDialog.showModal());
                closeDialogButton.addEventListener('click', () => accountDialog.close());
                cancelDialogButton.addEventListener('click', () => accountDialog.close());

                accountDialog.addEventListener('click', (event) => {
                    if (event.target === accountDialog) {
                        accountDialog.close();
                    }
                });

                if (document.querySelector('.error-list')) {
                    showView('user-management');
                    history.replaceState(null, '', '#user-management');
                    accountDialog.showModal();
                }
            }

            if (editUserDialog && editUserForm && editUserUsername && editUserRole && editUserBranches && closeEditUserDialogButton && cancelEditUserDialogButton) {
                document.querySelectorAll('.edit-user-button').forEach((button) => {
                    button.addEventListener('click', () => {
                        const isCurrentUser = button.dataset.isCurrent === 'true';
                        editUserForm.action = `<?= site_url('owner/users') ?>/${button.dataset.userId}/role-branch`;
                        editUserUsername.value = button.dataset.username;
                        editUserRole.value = Array.from(editUserRole.options).some((option) => option.value === button.dataset.role)
                            ? button.dataset.role
                            : '';
                        const assignedBranchIds = JSON.parse(button.dataset.branchIds || '[]').map(String);
                        editUserBranches.querySelectorAll('input[name="branch_ids[]"]').forEach((checkbox) => {
                            checkbox.checked = assignedBranchIds.includes(checkbox.value);
                        });
                        syncBranchAssignmentRequired(editUserBranches, false);
                        editUserRole.disabled = isCurrentUser;
                        document.getElementById('edit-user-description').textContent = isCurrentUser
                            ? 'Your role is protected, but you can update your username and assigned branches.'
                            : `Update the username, role, and assigned branches for ${button.dataset.username}.`;
                        editUserDialog.showModal();
                    });
                });
                closeEditUserDialogButton.addEventListener('click', () => editUserDialog.close());
                cancelEditUserDialogButton.addEventListener('click', () => editUserDialog.close());
                editUserDialog.addEventListener('click', (event) => {
                    if (event.target === editUserDialog) {
                        editUserDialog.close();
                    }
                });
            }

            if (inventoryDialog && openInventoryDialogButton && closeInventoryDialogButton && cancelInventoryDialogButton) {
                const inventoryDialogTitle = document.getElementById('inventory-dialog-title');
                const inventoryDialogDescription = document.getElementById('inventory-dialog-description');
                const inventoryImageInput = document.getElementById('inventory-image');
                const inventoryImagePreview = document.getElementById('inventory-image-preview');
                const inventoryImagePreviewWrap = document.getElementById('inventory-image-preview-wrap');
                const inventoryImageFilename = document.getElementById('inventory-image-filename');
                const inventoryNoExpiry = document.getElementById('inventory-no-expiry');
                const defaultInventoryDialogTitle = inventoryDialogTitle.textContent;
                const defaultInventoryDialogDescription = inventoryDialogDescription.textContent;
                let isDuplicatingInventoryItem = false;
                const clearInventoryImage = () => {
                    if (inventoryImageInput) {
                        inventoryImageInput.value = '';
                        inventoryImageInput.dispatchEvent(new Event('change'));
                    }
                    if (inventoryImagePreview) {
                        inventoryImagePreview.removeAttribute('src');
                    }
                    if (inventoryImagePreviewWrap) {
                        inventoryImagePreviewWrap.hidden = true;
                    }
                    if (inventoryImageFilename) {
                        inventoryImageFilename.textContent = 'No image selected';
                    }
                };
                const restoreInventoryDialog = () => {
                    createInventoryForm.reset();
                    clearInventoryImage();
                    if (inventoryNoExpiry) {
                        inventoryNoExpiry.dispatchEvent(new Event('change'));
                    }
                    inventoryDialogTitle.textContent = defaultInventoryDialogTitle;
                    inventoryDialogDescription.textContent = defaultInventoryDialogDescription;
                    isDuplicatingInventoryItem = false;
                };
                document.querySelectorAll('.duplicate-inventory-button').forEach((button) => {
                    button.addEventListener('click', () => {
                        createInventoryForm.elements.generics_name.value = button.dataset.genericsName || '';
                        createInventoryForm.elements.brand_name.value = button.dataset.brandName || '';
                        createInventoryForm.elements.manufactured_by.value = button.dataset.manufacturedBy || '';
                        createInventoryForm.elements.category.value = button.dataset.category || '';
                        createInventoryForm.elements.strength_dosage.value = button.dataset.strengthDosage || '';
                        createInventoryForm.elements.expiry.value = button.dataset.expiry || '';
                        createInventoryForm.elements.batch_number.value = button.dataset.batchNumber || '';
                        createInventoryForm.elements.supplier.value = button.dataset.supplier || '';
                        createInventoryForm.elements.quantity.value = '0';
                        createInventoryForm.elements.cost_price.value = button.dataset.costPrice || '';
                        createInventoryForm.elements.srp.value = button.dataset.srp || '';
                        if (inventoryNoExpiry) {
                            inventoryNoExpiry.checked = !button.dataset.expiry;
                            inventoryNoExpiry.dispatchEvent(new Event('change'));
                        }
                        clearInventoryImage();
                        inventoryDialogTitle.textContent = 'Duplicate inventory item';
                        inventoryDialogDescription.textContent = 'Product details are prefilled. Quantity starts at 0 and the image is not copied. Review and update the batch and other details before adding.';
                        isDuplicatingInventoryItem = true;
                        inventoryDialog.showModal();
                    });
                });
                openInventoryDialogButton.addEventListener('click', () => {
                    if (isDuplicatingInventoryItem) {
                        restoreInventoryDialog();
                    }
                    inventoryDialog.showModal();
                });
                closeInventoryDialogButton.addEventListener('click', () => inventoryDialog.close());
                cancelInventoryDialogButton.addEventListener('click', () => inventoryDialog.close());

                if (document.querySelector('.inventory-error-list')) {
                    showView('inventory');
                    history.replaceState(null, '', '#inventory');
                    inventoryDialog.showModal();
                }
            }

        })();
    </script>
</body>
</html>
