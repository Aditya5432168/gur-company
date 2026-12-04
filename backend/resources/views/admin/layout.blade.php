<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin dashboard') - The Gur Company</title>
    <style>
        :root { color-scheme: light; font-family: Inter, Arial, sans-serif; color: #382619; background: #f7f3ef; }
        * { box-sizing: border-box; }
        body { margin: 0; }
        a { color: #8a4c28; }
        .topbar { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 18px max(24px, calc((100% - 1120px) / 2)); background: #fff; border-bottom: 1px solid #eadfd7; }
        .brand { font-weight: 750; color: #66391f; text-decoration: none; }
        .top-actions, .actions { display: flex; align-items: center; gap: 12px; }
        .topbar form { margin: 0; }
        .shell { max-width: 1120px; margin: 36px auto; padding: 0 24px; }
        .page-heading { display: flex; justify-content: space-between; align-items: center; gap: 18px; margin-bottom: 24px; }
        h1 { margin: 0; font-size: clamp(26px, 4vw, 36px); }
        h2 { margin: 0 0 12px; font-size: 19px; }
        .muted, .hint { color: #76675d; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px; margin-bottom: 28px; }
        .card, .panel { background: #fff; border: 1px solid #eadfd7; border-radius: 14px; padding: 20px; }
        .metric { font-size: 30px; font-weight: 700; margin-top: 6px; }
        .button { display: inline-flex; align-items: center; justify-content: center; border: 0; border-radius: 8px; padding: 10px 15px; background: #8a4c28; color: #fff; font: inherit; text-decoration: none; cursor: pointer; }
        .button.secondary { background: #f2e8e0; color: #61391f; }
        .button.danger { background: #9c3030; }
        .button.small { padding: 7px 10px; font-size: 14px; }
        .notice { padding: 12px 15px; background: #e8f5e9; border-radius: 8px; margin-bottom: 18px; }
        .error { color: #a32121; font-size: 14px; margin-top: 5px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 13px 10px; text-align: left; vertical-align: middle; border-bottom: 1px solid #eee6df; }
        th { color: #6b594b; font-size: 13px; }
        .product-thumb { width: 55px; height: 55px; object-fit: cover; border-radius: 8px; background: #f5eee8; }
        .status { display: inline-block; padding: 4px 8px; border-radius: 999px; background: #e8f5e9; color: #27623a; font-size: 12px; }
        .status.inactive { background: #f3e8e8; color: #8d3939; }
        .field { margin-bottom: 18px; }
        label { display: block; font-weight: 650; margin-bottom: 7px; }
        input, textarea { display: block; width: 100%; padding: 11px 12px; border: 1px solid #d6c9bf; border-radius: 8px; font: inherit; background: #fff; }
        textarea { min-height: 100px; resize: vertical; }
        input[type="checkbox"], input[type="file"] { width: auto; }
        .check { display: flex; align-items: center; gap: 9px; }
        .check label { margin: 0; }
        .login-shell { max-width: 440px; margin: 70px auto; padding: 0 20px; }
        .login-shell .panel { padding: 28px; }
        .pagination { display: flex; gap: 7px; padding: 18px 0 0; }
        @media (max-width: 700px) { .topbar, .page-heading { align-items: flex-start; flex-direction: column; } .table-wrap { overflow-x: auto; } }
    </style>
</head>
<body>
    @yield('body')
</body>
</html>
