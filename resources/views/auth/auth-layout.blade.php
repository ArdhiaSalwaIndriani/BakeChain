<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'BakeChain') — BakeChain</title>
    <style>
* {
    box-sizing: border-box;
}
body {
    margin: 0;
    font-family: 'Inter', sans-serif;
    background: #f6f7fb;
    color: #1f2937;
}
.page {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
}
.panel {
    width: 100%;
    max-width: 430px;
    background: white;
    padding: 32px;
    border-radius: 18px;
    box-shadow: 0 12px 35px #183b2412;
}
.brand {
    font-size: 25px;
    font-weight: 800;
    color: #b5121b;
    margin-bottom: 8px;
}
.subtitle {
    color: #6b7280;
    margin: 0 0 25px;
    line-height: 1.5;
}
label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    margin: 15px 0 7px;
}
input {
    width: 100%;
    border: 1px solid #d1d5db;
    border-radius: 10px;
    padding: 12px 13px;
    font-size: 15px;
    outline: none;
}
input:focus {
    border-color: #b5121b;
    box-shadow: 0 0 0 3px #b5121b18;
}
.check {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 14px;
    font-size: 14px;
}
.check input {
    width: auto;
}
.btn {
    width: 100%;
    border: 0;
    border-radius: 10px;
    background: #b5121b;
    color: white;
    padding: 13px;
    font-weight: 700;
    font-size: 15px;
    margin-top: 22px;
    cursor: pointer;
}
.btn:hover {
    background: #8f0d15;
}
.foot {
    text-align: center;
    font-size: 14px;
    margin: 22px 0 0;
    color: #6b7280;
}
a {
    color: #b5121b;
    text-decoration: none;
    font-weight: 600;
}
.error {
    color: #b42318;
    font-size: 13px;
    margin-top: 6px;
}
.alert {
    background: #ecfdf3;
    border: 1px solid #abefc6;
    color: #067647;
    border-radius: 10px;
    padding: 11px 13px;
    font-size: 14px;
    margin-bottom: 14px;
}
.top {
    position: absolute;
    top: 22px;
    left: 28px;
    color: #b5121b;
    font-weight: 800;
    font-size: 20px;
}
@media (max-width: 480px) {
    .panel {
        padding: 25px 21px;
    }
    .top {
        top: 14px;
        left: 18px;
    }
}
</style>
    <link rel="stylesheet" href="{{ asset('css/bakechain-ui.css') }}">

<style id="bakechain-professional-ui">
html,body,button,input,select,textarea,*{font-family:'Inter',sans-serif!important}body{font-size:15px!important;line-height:1.6!important;color:#202938!important;background:#f5f7fa!important}.sidebar{background:#fff!important;border-right:1px solid #e6e9ef!important;box-shadow:0 0 24px #17203308!important}.brand{color:#a91d2a!important}.section-title{background:transparent!important;border:0!important;color:#7b8493!important;border-radius:12px!important}.menu-link,.logout-btn{font-family:'Inter',sans-serif!important;font-size:14px!important;border-radius:12px!important}.menu-link.active{border:0!important;background:#fff1f2!important;color:#a91d2a!important}.main{background:#f5f7fa!important}.topbar-title{border:0!important;padding-left:0!important}.topbar h1{font-size:clamp(25px,2vw,32px)!important;color:#202938!important}.topbar p{font-size:14px!important;color:#667085!important}.dashboard-page,.admin-dashboard,.customer-dashboard{font-family:'Inter',sans-serif!important;color:#202938!important}.dashboard-banner,.admin-banner,.customer-banner{border-radius:22px!important;background:linear-gradient(115deg,#8f1824,#b82b37)!important;padding:28px 30px!important;box-shadow:0 12px 30px #941e2b1a!important}.dashboard-banner h2,.admin-banner h2,.customer-banner h2{font-size:24px!important}.stats,.admin-stats,.customer-stats{gap:18px!important}.stat,.admin-stat,.customer-stat,.panel,.admin-panel,.customer-panel,.dashboard-card,.card,.form-card,.summary-card,.chart-card{border:1px solid #e6e9ef!important;border-top:1px solid #e6e9ef!important;border-radius:20px!important;box-shadow:0 5px 20px #18223007!important;background:#fff!important}.stat,.admin-stat,.customer-stat{padding:22px!important;min-height:128px!important}.stat p,.admin-stat p,.customer-stat p{font-size:13px!important;color:#667085!important}.stat h3,.admin-stat h3,.customer-stat h3{font-size:32px!important;color:#202938!important}.panel,.admin-panel,.customer-panel{padding:24px!important}.panel-heading h3,.admin-panel-heading h3,.customer-panel-heading h3{font-size:17px!important;color:#202938!important}.btn-red,.btn,.button,button{border-radius:12px!important;font-family:'Inter',sans-serif!important;font-size:14px!important}.order-status,.badge{border:0!important;border-radius:999px!important;padding:6px 10px!important;font-size:12px!important}table{font-size:14px!important}th{font-size:12px!important;background:#f8f9fb!important;color:#667085!important}td,th{padding:14px 13px!important;border-color:#edf0f4!important}input,select,textarea{border-radius:12px!important;font-size:14px!important;min-height:44px}@media(max-width:900px){.stats,.admin-stats,.customer-stats{grid-template-columns:repeat(2,minmax(0,1fr))!important}}@media(max-width:560px){.stats,.admin-stats,.customer-stats{grid-template-columns:1fr!important}.dashboard-banner,.admin-banner,.customer-banner{padding:22px!important}}
</style>
</head>
<body>
    <div class="top">BakeChain</div>
    <main class="page">
        <section class="panel">
            <div class="brand">BakeChain</div>
            <p class="subtitle">@yield('subtitle', 'Kelola uangmu dengan lebih teratur.') </p>
            @if (session('status'))
                <div class="alert">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert" style="background:#fff1f0;border-color:#fecdca;color:#b42318;">
                    {{ $errors->first() }}
                </div>
            @endif
            @yield('content')
        </section>
    </main>
</body>
</html>
