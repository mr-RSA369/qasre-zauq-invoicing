<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Qasr E Zauq</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
    <style>
        :root{--wine:#7a2b17;--wine-dark:#4b1b11;--cream:#f7ead0;--ink:#29231f}
        body{margin:0;background:#f5f3ef;color:var(--ink);font-family:Inter,Segoe UI,Arial,sans-serif}
        .shell{display:grid;grid-template-columns:220px 1fr;min-height:100vh}.sidebar{background:linear-gradient(180deg,var(--wine-dark),#34140d);color:white;padding:22px 16px}.brand{display:flex;align-items:center;gap:10px;padding:8px 8px 24px;border-bottom:1px solid rgba(255,255,255,.12)}.brand img{width:48px;height:48px;object-fit:contain}.brand strong{font-family:Georgia,serif;font-size:17px}.nav a{display:block;color:#fff;text-decoration:none;padding:11px 12px;margin-top:6px;border-radius:8px}.nav a:hover,.nav a.active{background:rgba(255,255,255,.12)}.content{padding:28px}.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}.card{background:#fff;border:1px solid #e8e3de;border-radius:12px;padding:20px;box-shadow:0 8px 24px rgba(69,44,30,.05)}.card+.card{margin-top:16px}.grid{display:grid;gap:16px}.grid-2{grid-template-columns:repeat(2,minmax(0,1fr))}.grid-3{grid-template-columns:repeat(3,minmax(0,1fr))}.btn{border:0;border-radius7px;padding:9px 14px;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;font-weight:700;cursor:pointer}.btn-primary{background:var(--wine);color:#fff}.btn-secondary{background:#ede8e3;color:#4e443d}.btn-danger{background:#a73535;color:#fff}.input,select,textarea{width:100%;box-sizing:border-box;border:1px solid #d8d1ca;border-radius:7px;padding:10px;background:#fff}.field label{display:block;font-size:12px;font-weight:800;margin-bottom:6px;color:#675a51}.table{width:100%;border-collapse:collapse}.table th{background:var(--wine);color:white;padding:10px;text-align:left}.table td{border-bottom:1px solid #eee;padding:10px}.actions{display:flex;gap:8px}.flash{background:#e8f5e9;border:1px solid #bdd7bf;color:#285e2d;border-radius8px;padding10px;margin-bottom16px}.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}.stat{background:white;border-left4px solid var(--wine);border-radius10px;padding16px}.stat strong{display:block;font-size24px}.muted{color:#80766e}.right{text-align:right}@media(max-width:900px){.shell{grid-template-columns:1fr}.sidebar{position:static}.grid-2,.grid-3,.stats{grid-template-columns:1fr}}
    </style>
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        @php($layoutSetting = \App\Models\AppSetting::first())
        <div class="brand">
            <img src="{{ $layoutSetting?->logo ? route('settings.logo') : asset('icon.png') }}" alt="Logo">
            <strong>{{ $layoutSetting?->company_name ?: 'QASR E ZAUQ' }}</strong>
        </div>
        <nav class="nav">
            <a href="{{ route('invoices.index') }}">Invoices</a>
            <a href="{{ route('customers.index') }}">Customers</a>
            <a href="{{ route('service-descriptions.index') }}">Descriptions</a>
            <a href="{{ route('terms.index') }}">Terms &amp; Conditions</a>
            <a href="{{ route('sales.index') }}">Sales</a>
            <a href="{{ route('settings.index') }}">Settings</a>
        </nav>
    </aside>
    <main class="content">
        @if(session('success'))<div class="flash">{{ session('success') }}</div>@endif
        <?php echo $__env->yieldContent('content'); ?>
    </main>
</div>
</body>
</html>
