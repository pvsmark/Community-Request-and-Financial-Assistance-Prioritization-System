<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin Dashboard')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap');
        :root{--primary:#1746A2;--primary-deep:#0B1F5C;--primary-light:#2F73FF;--accent:#18A957;--accent-soft:#DDFCE8;--bg:#F4F7FC;--card:#FFFFFF;--border:#E2EAF6;--text:#14213D;--muted:#7B8799;--warning:#F59E0B;--danger:#EF476F;--success:#18A957;--navy:#14213D;--shadow:0 20px 50px rgba(15,31,92,.10)}
        *{box-sizing:border-box}body{margin:0;font-family:'Poppins','Segoe UI',Arial,sans-serif;background:var(--bg);color:var(--text);font-size:14px}a{color:inherit;text-decoration:none}button,input,select,textarea{font-family:inherit}.app{display:grid;grid-template-columns:250px minmax(0,1fr);min-height:100vh}.sidebar-shell{padding:24px 16px}.sidebar{position:sticky;top:24px;height:calc(100vh - 48px);background:#fff;border:1px solid rgba(226,234,246,.92);border-radius:8px;box-shadow:0 18px 42px rgba(15,31,92,.10);display:flex;flex-direction:column;align-items:stretch;padding:18px 12px}.brand-row{display:flex;align-items:center;gap:10px;margin-bottom:18px}.brand-row strong{font-size:13px;line-height:1.25;color:var(--primary-deep)}.brand-row span{display:block;font-size:11px;color:var(--muted);font-weight:600}.brand-mark{width:44px;height:44px;border-radius:8px;display:grid;place-items:center;background:linear-gradient(135deg,var(--primary-light),var(--accent));color:#fff;box-shadow:0 14px 28px rgba(47,115,255,.28);flex:0 0 auto}.brand-mark svg{width:23px;height:23px}.navstack{display:flex;flex-direction:column;gap:8px;width:100%}.sidebar form{margin:0}.navlink{position:relative;width:100%;min-height:46px;border:0;background:transparent;cursor:pointer;border-radius:8px;display:grid;grid-template-columns:34px 1fr;align-items:center;gap:8px;color:#465873;padding:7px 10px;text-align:left;transition:background .18s ease,color .18s ease,transform .18s ease,box-shadow .18s ease}.navlink svg{width:21px;height:21px;justify-self:center}.navlink:hover,.navlink.active{background:var(--primary-deep);color:#fff;box-shadow:0 14px 26px rgba(20,33,61,.18);transform:translateY(-1px)}.navlink .nav-text{position:static;transform:none;background:transparent;color:inherit;border-radius:0;padding:0;white-space:normal;font-size:13px;font-weight:800;opacity:1;pointer-events:auto;box-shadow:none;z-index:auto}.sidebar-spacer{flex:1}.main{min-width:0;padding:26px 30px 34px 0}.topbar{min-height:76px;display:flex;align-items:center;justify-content:space-between;gap:18px;margin-bottom:22px}.portal-title{display:flex;flex-direction:column;gap:3px}.portal-title strong{font-size:15px;color:var(--primary-deep)}.portal-title span{font-size:12px;color:var(--muted)}.top-actions{display:flex;align-items:center;gap:14px}.time-card{display:flex;align-items:center;gap:12px;background:var(--primary-deep);color:#fff;border-radius:8px;padding:13px 18px;box-shadow:0 18px 36px rgba(20,33,61,.18);min-width:360px}.time-card svg{width:28px;height:28px}.time-card span{display:block;font-size:12px;color:rgba(255,255,255,.72);font-weight:600}.time-card strong{display:block;font-size:15px}.notification-wrap{position:relative}.icon-button{position:relative;width:48px;height:48px;border-radius:8px;border:1px solid var(--border);background:#fff;color:var(--primary-deep);display:grid;place-items:center;box-shadow:0 12px 28px rgba(15,31,92,.08);cursor:pointer}.icon-button svg{width:21px;height:21px}.notification-dot{position:absolute;top:8px;right:8px;width:18px;height:18px;border-radius:999px;background:#EF4444;color:#fff;font-size:11px;font-weight:800;display:grid;place-items:center}.notification-panel{position:absolute;right:0;top:58px;width:360px;background:#fff;border:1px solid var(--border);border-radius:8px;box-shadow:0 24px 56px rgba(15,31,92,.18);padding:14px;z-index:80;display:none}.notification-wrap.open .notification-panel{display:block}.notification-panel h3{margin:0 0 10px;color:var(--primary-deep);font-size:16px}.notification-item{display:grid;grid-template-columns:36px 1fr;gap:10px;padding:11px;border-radius:8px;background:#F8FBFF;border:1px solid #EEF4FC;margin-bottom:9px}.notification-item:last-child{margin-bottom:0}.notification-item-icon{width:36px;height:36px;border-radius:8px;display:grid;place-items:center;background:#DDFCE8;color:var(--accent)}.notification-item strong{display:block;font-size:13px;color:var(--primary-deep)}.notification-item span{display:block;font-size:12px;color:var(--muted);margin-top:2px}.profile-chip{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--border);border-radius:8px;padding:8px 12px;box-shadow:0 12px 28px rgba(15,31,92,.08)}.avatar{width:38px;height:38px;border-radius:8px;background:linear-gradient(135deg,#DBEAFE,#DDFCE8);display:grid;place-items:center;color:var(--primary);font-weight:800}.logout{background:transparent;border:0;color:var(--primary);font-weight:800;cursor:pointer;padding:0}.content{min-width:0}.page-title{display:flex;align-items:flex-end;justify-content:space-between;gap:18px;margin-bottom:20px}.page-title h1{font-size:36px;line-height:1.1;margin:0;color:var(--primary-deep);letter-spacing:0}.breadcrumb{color:var(--muted);font-size:14px;margin-top:10px}.card{background:var(--card);border:1px solid var(--border);border-radius:8px;padding:20px;margin-bottom:20px;box-shadow:var(--shadow)}.welcome-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(330px,.55fr);gap:18px;margin-bottom:12px}.welcome-card{background:#fff;border:1px solid var(--border);border-radius:8px;padding:26px 28px;box-shadow:var(--shadow);display:flex;align-items:center;justify-content:space-between;gap:18px}.welcome-card h2{font-size:26px;margin:0 0 6px;color:var(--primary-deep)}.welcome-card p{margin:0;color:var(--muted)}.wave-icon{width:58px;height:58px;border-radius:8px;display:grid;place-items:center;background:#F2F7FF;color:var(--primary)}.module-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));grid-auto-rows:150px;gap:8px;margin:8px 0 24px}.module-tile{position:relative;overflow:hidden;border-radius:4px;color:#fff;padding:24px;display:flex;flex-direction:column;justify-content:flex-end;box-shadow:0 16px 34px rgba(15,31,92,.12);isolation:isolate;transition:transform .18s ease,box-shadow .18s ease}.module-tile:hover{transform:translateY(-2px);box-shadow:0 22px 44px rgba(15,31,92,.18)}.module-tile::before{content:"";position:absolute;inset:0;background:linear-gradient(135deg,rgba(255,255,255,.16),transparent 55%);z-index:-1}.module-tile svg{position:absolute;right:26px;top:24px;width:48px;height:48px;opacity:.9}.module-tile strong{font-size:23px;line-height:1.15;margin-bottom:8px}.module-tile span{font-size:13px;color:rgba(255,255,255,.84)}.tile-wide{grid-column:span 3}.tile-mid{grid-column:span 2}.tile-small{grid-column:span 1}.tile-blue{background:linear-gradient(135deg,#0EA5E9,#1746A2)}.tile-indigo{background:linear-gradient(135deg,#3B82F6,#1D4ED8)}.tile-green{background:linear-gradient(135deg,#18A957,#0E8F49)}.tile-orange{background:linear-gradient(135deg,#FB923C,#EA580C)}.tile-purple{background:linear-gradient(135deg,#8B5CF6,#6D28D9)}.tile-pink{background:linear-gradient(135deg,#EC4899,#BE185D)}.tile-slate{background:linear-gradient(135deg,#64748B,#334155)}.tile-teal{background:linear-gradient(135deg,#14B8A6,#0F766E)}.tile-dark{background:linear-gradient(135deg,#14213D,#07111F)}.tile-amber{background:linear-gradient(135deg,#FBBF24,#F59E0B)}.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.stat{background:#fff;border:1px solid var(--border);border-radius:8px;padding:18px;box-shadow:0 12px 28px rgba(15,31,92,.06)}.stat span{display:block;color:var(--muted);font-size:13px}.stat strong{display:block;font-size:25px;margin-top:8px;color:var(--primary-deep)}.grid{display:grid;gap:18px}.grid-2{grid-template-columns:repeat(2,minmax(0,1fr))}.grid-3{grid-template-columns:repeat(3,minmax(0,1fr))}.table-wrap{overflow:auto}.table{width:100%;border-collapse:collapse}.table th,.table td{padding:14px 12px;border-bottom:1px solid #EDF2F9;text-align:left;vertical-align:top}.table th{font-size:12px;text-transform:uppercase;color:#8A97AA;background:#FAFCFF;font-weight:800}.table tr:hover td{background:#FBFDFF}.actions{display:flex;gap:8px;flex-wrap:wrap}.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:8px;padding:10px 14px;font-weight:800;cursor:pointer;font-size:14px;transition:transform .18s ease,box-shadow .18s ease}.btn:hover{transform:translateY(-1px)}.btn-primary{background:var(--primary-deep);color:#fff;box-shadow:0 14px 28px rgba(20,33,61,.20)}.btn-accent{background:linear-gradient(135deg,var(--accent),#45C87B);color:#fff}.btn-danger{background:var(--danger);color:#fff}.btn-outline{border:1px solid var(--border);background:#fff;color:var(--primary-deep)}.field{display:grid;gap:7px;margin-bottom:14px}.field label{font-weight:800;color:#27364F;font-size:13px}.field input,.field select,.field textarea{width:100%;border:1px solid var(--border);border-radius:8px;padding:11px 12px;background:#fff;color:var(--text);outline:0}.field input:focus,.field select:focus,.field textarea:focus{border-color:var(--primary-light);box-shadow:0 0 0 4px rgba(47,115,255,.10)}.filters{display:grid;grid-template-columns:repeat(5,minmax(120px,1fr));gap:12px;align-items:end}.muted{color:var(--muted)}.alert{padding:13px 15px;border-radius:8px;margin-bottom:16px;border:1px solid var(--border);background:#fff}.alert-success{border-color:#BBF7D0;background:#F0FDF4}.alert-danger{border-color:#FECACA;background:#FEF2F2}.alert-info{border-color:#BFDBFE;background:#EFF6FF}.badge{display:inline-flex;border-radius:999px;padding:5px 10px;font-size:12px;font-weight:800}.badge-pending,.badge-for-verification{background:#FEF3C7;color:#92400E}.badge-approved,.badge-active,.badge-released,.badge-endorsed{background:#DCFCE7;color:#166534}.badge-rejected,.badge-cancelled,.badge-removed{background:#FEE2E2;color:#991B1B}.badge-inactive{background:#E5E7EB;color:#374151}.badge-recommended{background:#DBEAFE;color:#1E40AF}.pagination{margin-top:14px}.note{border-left:4px solid var(--primary-light);background:#EFF6FF;padding:13px 15px;border-radius:8px;color:var(--primary-deep)}.chart{width:100%;height:240px;border:1px solid var(--border);border-radius:8px;background:#fff}@media(max-width:1240px){.app{grid-template-columns:210px minmax(0,1fr)}.sidebar-shell{padding-right:12px}.brand-row strong{display:none}.navlink .nav-text{font-size:12px}.module-grid{grid-template-columns:repeat(2,minmax(0,1fr));grid-auto-rows:142px}.tile-wide,.tile-mid,.tile-small{grid-column:span 1}.welcome-grid,.stats,.grid-2,.grid-3,.filters{grid-template-columns:1fr}.time-card{min-width:0}}@media(max-width:760px){.app{grid-template-columns:1fr}.sidebar-shell{padding:14px 14px 0}.sidebar{position:relative;top:0;height:auto;overflow:auto;padding:10px}.brand-row{margin-bottom:8px}.brand-row strong{display:block}.navstack{flex-direction:row;align-items:center;width:max-content}.navlink{width:auto;min-width:46px;grid-template-columns:26px auto}.sidebar-spacer{display:none}.main{padding:16px}.topbar{align-items:flex-start;flex-direction:column}.top-actions{width:100%;flex-wrap:wrap}.profile-chip{flex:1}.notification-panel{left:0;right:auto;width:min(360px,calc(100vw - 32px))}.page-title h1{font-size:30px}.module-grid{grid-template-columns:1fr}.module-tile{min-height:132px}}

        /* Sidebar layout: contained column, independently scrollable navigation and fixed logout. */
        .app{grid-template-columns:272px minmax(0,1fr)}
        .sidebar-shell{min-width:0;padding:16px 8px 16px 16px}
        .sidebar{position:sticky;top:16px;width:100%;min-width:0;height:calc(100dvh - 32px);min-height:0;overflow:hidden;padding:16px 10px}
        .brand-row{min-width:0;flex:0 0 auto;margin-bottom:12px;padding:2px 4px}
        .brand-row>span:last-child{min-width:0}
        .navstack{flex:1 1 auto;min-height:0;overflow-y:auto;overflow-x:hidden;overscroll-behavior:contain;scrollbar-width:thin;scrollbar-color:#CFD9E8 transparent;gap:4px;padding:2px 4px 4px 2px}
        .navlink{min-width:0;min-height:42px;grid-template-columns:28px minmax(0,1fr);gap:8px;padding:8px 9px}
        .navlink .nav-text{font-size:12.5px;font-weight:650;overflow-wrap:anywhere}
        .sidebar-spacer{display:none}
        .sidebar>form{flex:0 0 auto;border-top:1px solid var(--border);margin-top:10px;padding-top:10px}
        .sidebar>form .navlink{width:100%}
        .main{min-width:0;padding:26px 28px 34px 20px}
        .portal-title{min-width:0}
        .portal-title strong{line-height:1.4;overflow-wrap:anywhere}
        @media(max-width:1240px){
            .app{grid-template-columns:228px minmax(0,1fr)}
            .sidebar-shell{padding:14px 6px 14px 12px}
            .sidebar{top:14px;height:calc(100dvh - 28px)}
            .brand-row strong{display:block;font-size:12px}
            .main{padding-left:18px}
        }
        @media(max-width:760px){
            .app{grid-template-columns:minmax(0,1fr)}
            .sidebar-shell{padding:12px 14px 0}
            .sidebar{position:relative;top:auto;height:auto;overflow:visible;padding:12px}
            .brand-row{margin-bottom:8px}
            .navstack{flex:0 0 auto;flex-direction:row;min-height:0;overflow-x:auto;overflow-y:hidden;width:100%;padding:2px 2px 8px;gap:4px}
            .navlink{width:auto;min-width:max-content;grid-template-columns:22px auto;padding:8px 10px}
            .sidebar>form{border-top:0;margin-top:6px;padding-top:0}
            .sidebar>form .navlink{min-width:0;width:100%}
            .main{padding:18px 14px 28px}
        }
    </style>
</head>
<body>
    @php
        $icons = [
            'dashboard' => '<svg viewBox="0 0 24 24" fill="none"><path d="M4 13h6V4H4v9zM14 20h6V4h-6v16zM4 20h6v-3H4v3z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>',
            'applications' => '<svg viewBox="0 0 24 24" fill="none"><path d="M7 3h7l4 4v14H7V3z" stroke="currentColor" stroke-width="2"/><path d="M14 3v5h5M9 13h6M9 17h4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
            'master' => '<svg viewBox="0 0 24 24" fill="none"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M8 5v14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
            'allotments' => '<svg viewBox="0 0 24 24" fill="none"><path d="M4 6h16v12H4V6z" stroke="currentColor" stroke-width="2"/><path d="M8 10h8M8 14h5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
            'beneficiaries' => '<svg viewBox="0 0 24 24" fill="none"><path d="M16 19a4 4 0 0 0-8 0M12 13a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM20 19a3 3 0 0 0-3-3M18 7a3 3 0 0 1 0 6M4 19a3 3 0 0 1 3-3M6 7a3 3 0 0 0 0 6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
            'distribution' => '<svg viewBox="0 0 24 24" fill="none"><path d="M4 7l8-4 8 4-8 4-8-4zM4 12l8 4 8-4M4 17l8 4 8-4" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>',
            'users' => '<svg viewBox="0 0 24 24" fill="none"><path d="M16 21v-2a4 4 0 0 0-8 0v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
            'settings' => '<svg viewBox="0 0 24 24" fill="none"><path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z" stroke="currentColor" stroke-width="2"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-2 3.4-.2-.1a1.8 1.8 0 0 0-2 .1 1.8 1.8 0 0 0-.9 1.6V22H9.3v-.1a1.8 1.8 0 0 0-.9-1.6 1.8 1.8 0 0 0-2-.1l-.2.1-2-3.4.1-.1a1.7 1.7 0 0 0 .3-1.9 1.8 1.8 0 0 0-1.5-1H3V10h.1a1.8 1.8 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1 2-3.4.2.1a1.8 1.8 0 0 0 2-.1A1.8 1.8 0 0 0 9.3 2V2h5.4v.1a1.8 1.8 0 0 0 .9 1.6 1.8 1.8 0 0 0 2 .1l.2-.1 2 3.4-.1.1a1.7 1.7 0 0 0-.3 1.9 1.8 1.8 0 0 0 1.5 1h.1V14h-.1a1.8 1.8 0 0 0-1.5 1z" stroke="currentColor" stroke-width="1.7"/></svg>',
            'audit' => '<svg viewBox="0 0 24 24" fill="none"><path d="M9 11l2 2 4-5M5 4h14v16H5V4z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'backup' => '<svg viewBox="0 0 24 24" fill="none"><path d="M5 5h14v14H5V5zM8 5v5h8V5M8 15h8" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>',
            'analytics' => '<svg viewBox="0 0 24 24" fill="none"><path d="M4 19V5M4 19h16M8 16l3-4 3 2 5-8" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        ];
        $links = [
            ['Dashboard', 'dashboard', 'dashboard', 'dashboard'],
            ['Analytics', 'analytics.index', 'analytics.*', 'analytics'],
            ['Applications', 'applications.index', 'applications.*', 'applications'],
            ['Master List', 'master-list.index', 'master-list.*', 'master'],
            ['Allotments', 'allotments.index', 'allotments.*', 'allotments'],
            ['Beneficiaries', 'beneficiaries.index', 'beneficiaries.*', 'beneficiaries'],
            ['Distribution', 'distributions.index', 'distributions.*', 'distribution'],
        ];
        if (auth()->user()?->role?->name === 'Admin') {
            $links = array_merge($links, [
                ['AI Models', 'ai.models.index', 'ai.models.*', 'analytics'],
                ['Users', 'users.index', 'users.*', 'users'],
                ['Settings', 'settings.index', 'settings.*', 'settings'],
                ['Audit Logs', 'audit.logs.index', 'audit.logs.*', 'audit'],
                ['Backup', 'backups.index', 'backups.*', 'backup'],
            ]);
        }
        $portalNotifications = [
            ['title' => 'New application received', 'message' => 'Ana Garcia submitted a beneficiary application for review.', 'time' => 'Just now'],
            ['title' => 'Release status updated', 'message' => 'Emergency Cash Assistance Batch 1 has one release marked for verification.', 'time' => '12 min ago'],
            ['title' => 'Backup reminder', 'message' => 'Generate a fresh local backup after today\'s review cycle.', 'time' => 'Today'],
        ];
    @endphp
    <div class="app">
        <aside class="sidebar-shell">
            <nav class="sidebar" aria-label="Portal navigation">
                <a href="{{ route('dashboard') }}" class="brand-row" aria-label="Dashboard">
                    <span class="brand-mark">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M12 3l7 3v5c0 4.2-2.7 7.9-7 10-4.3-2.1-7-5.8-7-10V6l7-3z" stroke="currentColor" stroke-width="2"/><path d="M8.8 12.1l2 2 4.4-4.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <span><strong>LGU Portal</strong><span>Admin workspace</span></span>
                </a>
                <div class="navstack">
                    @foreach ($links as [$label, $route, $pattern, $icon])
                        <a class="navlink {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}" aria-label="{{ $label }}">
                            {!! $icons[$icon] !!}
                            <span class="nav-text">{{ $label }}</span>
                        </a>
                    @endforeach
                </div>
                <div class="sidebar-spacer"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="navlink" aria-label="Logout">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M10 17l5-5-5-5M15 12H3M21 5v14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span class="nav-text">Logout</span>
                    </button>
                </form>
            </nav>
        </aside>
        <section class="main">
            <header class="topbar">
                <div class="portal-title">
                    <strong>Community Request and Financial Assistance Prioritization System</strong>
                    <span>{{ auth()->user()->role?->name }} workspace</span>
                </div>
                <div class="top-actions">
                    <div class="notification-wrap" id="notification-wrap">
                        <button type="button" class="icon-button" id="notification-toggle" aria-label="Notifications" aria-expanded="false" aria-controls="notification-panel">
                            <svg viewBox="0 0 24 24" fill="none"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                            <span class="notification-dot">{{ count($portalNotifications) }}</span>
                        </button>
                        <div class="notification-panel" id="notification-panel" role="dialog" aria-label="Notifications">
                            <h3>Notifications</h3>
                            @foreach ($portalNotifications as $notification)
                                <div class="notification-item">
                                    <span class="notification-item-icon">
                                        <svg viewBox="0 0 24 24" fill="none" width="18" height="18"><path d="M9 11l2 2 4-5M5 4h14v16H5V4z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    </span>
                                    <div>
                                        <strong>{{ $notification['title'] }}</strong>
                                        <span>{{ $notification['message'] }}</span>
                                        <span>{{ $notification['time'] }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="profile-chip">
                        <span class="avatar">{{ strtoupper(substr(auth()->user()->first_name ?? auth()->user()->name, 0, 1)) }}</span>
                        <div><strong>{{ auth()->user()->full_name }}</strong><br><span class="muted">{{ auth()->user()->role?->name }}</span></div>
                    </div>
                </div>
            </header>
            <main class="content">
                <x-alert />
                @yield('content')
            </main>
        </section>
    </div>
    <script>
        const notificationWrap = document.getElementById('notification-wrap');
        const notificationToggle = document.getElementById('notification-toggle');
        if (notificationWrap && notificationToggle) {
            notificationToggle.addEventListener('click', (event) => {
                event.stopPropagation();
                const isOpen = notificationWrap.classList.toggle('open');
                notificationToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });

            document.addEventListener('click', (event) => {
                if (!notificationWrap.contains(event.target)) {
                    notificationWrap.classList.remove('open');
                    notificationToggle.setAttribute('aria-expanded', 'false');
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    notificationWrap.classList.remove('open');
                    notificationToggle.setAttribute('aria-expanded', 'false');
                }
            });
        }
    </script>
    @yield('scripts')
</body>
</html>
