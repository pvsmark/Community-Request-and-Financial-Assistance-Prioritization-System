@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
@php
    $moduleIcons = [
        'analytics' => '<svg viewBox="0 0 24 24" fill="none"><path d="M4 19V5M4 19h16M8 16l3-4 3 2 5-8" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'applications' => '<svg viewBox="0 0 24 24" fill="none"><path d="M7 3h7l4 4v14H7V3z" stroke="currentColor" stroke-width="2"/><path d="M14 3v5h5M9 13h6M9 17h4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
        'master' => '<svg viewBox="0 0 24 24" fill="none"><path d="M5 8h14M5 12h14M5 16h14M8 5v14" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>',
        'allotments' => '<svg viewBox="0 0 24 24" fill="none"><path d="M4 6h16v12H4V6z" stroke="currentColor" stroke-width="2"/><path d="M8 10h8M8 14h5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
        'beneficiaries' => '<svg viewBox="0 0 24 24" fill="none"><path d="M16 19a4 4 0 0 0-8 0M12 13a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM20 19a3 3 0 0 0-3-3M4 19a3 3 0 0 1 3-3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
        'distribution' => '<svg viewBox="0 0 24 24" fill="none"><path d="M4 7l8-4 8 4-8 4-8-4zM4 12l8 4 8-4M4 17l8 4 8-4" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>',
        'users' => '<svg viewBox="0 0 24 24" fill="none"><path d="M16 21v-2a4 4 0 0 0-8 0v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.9" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
        'settings' => '<svg viewBox="0 0 24 24" fill="none"><path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z" stroke="currentColor" stroke-width="2"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-2 3.4-.2-.1a1.8 1.8 0 0 0-2 .1 1.8 1.8 0 0 0-.9 1.6V22H9.3v-.1a1.8 1.8 0 0 0-.9-1.6 1.8 1.8 0 0 0-2-.1l-.2.1-2-3.4.1-.1a1.7 1.7 0 0 0 .3-1.9 1.8 1.8 0 0 0-1.5-1H3V10h.1a1.8 1.8 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1 2-3.4.2.1a1.8 1.8 0 0 0 2-.1A1.8 1.8 0 0 0 9.3 2V2h5.4v.1a1.8 1.8 0 0 0 .9 1.6 1.8 1.8 0 0 0 2 .1l.2-.1 2 3.4-.1.1a1.7 1.7 0 0 0-.3 1.9 1.8 1.8 0 0 0 1.5 1h.1V14h-.1a1.8 1.8 0 0 0-1.5 1z" stroke="currentColor" stroke-width="1.7"/></svg>',
        'audit' => '<svg viewBox="0 0 24 24" fill="none"><path d="M9 11l2 2 4-5M5 4h14v16H5V4z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'backup' => '<svg viewBox="0 0 24 24" fill="none"><path d="M5 5h14v14H5V5zM8 5v5h8V5M8 15h8" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>',
        'logout' => '<svg viewBox="0 0 24 24" fill="none"><path d="M10 17l5-5-5-5M15 12H3M21 5v14" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    ];
    $tiles = [
        ['Analytics', 'KPIs, charts, budget trends', route('analytics.index'), 'analytics', 'tile-wide tile-blue'],
        ['Applications', 'Review submitted requests', route('applications.index'), 'applications', 'tile-mid tile-indigo'],
        ['Allotments', 'Create and manage projects', route('allotments.index'), 'allotments', 'tile-small tile-indigo'],
        ['Beneficiaries', 'Assign and review people', route('beneficiaries.index'), 'beneficiaries', 'tile-mid tile-green'],
        ['Distribution', 'Release assistance', route('distributions.index'), 'distribution', 'tile-small tile-orange'],
        ['Master List', 'Approved residents and beneficiaries', route('master-list.index'), 'master', 'tile-wide tile-purple'],
    ];
    if (auth()->user()?->role?->name === 'Admin') {
        $tiles = array_merge($tiles, [
            ['AI Models', 'Training readiness and deployment reviews', route('ai.models.index'), 'analytics', 'tile-mid tile-blue'],
            ['Users', 'Accounts and roles', route('users.index'), 'users', 'tile-small tile-pink'],
            ['Settings', 'System options', route('settings.index'), 'settings', 'tile-small tile-slate'],
            ['Audit Logs', 'User activity history', route('audit.logs.index'), 'audit', 'tile-mid tile-teal'],
            ['Backup', 'Database safety copy', route('backups.index'), 'backup', 'tile-small tile-slate'],
        ]);
    }
@endphp
<style>
    .module-logout-form{display:contents}
    .module-logout-form .module-tile{border:0;width:100%;height:100%;font-family:inherit;text-align:left;cursor:pointer}
</style>
<x-page-header title="Dashboard" subtitle="Choose a tile to open a module. Analytics now has its own insights workspace." />
<div class="welcome-grid">
    <div class="welcome-card">
        <div>
            <h2>Good day, {{ auth()->user()->first_name ?? auth()->user()->name }}!</h2>
            <p>Monitor requests, projects, and beneficiary releases from one workspace.</p>
        </div>
        <span class="wave-icon">
            <svg viewBox="0 0 24 24" fill="none"><path d="M8 11V4a2 2 0 0 1 4 0v6M12 10V3a2 2 0 0 1 4 0v8M16 11V6a2 2 0 0 1 4 0v7c0 5-3 8-8 8h-1a7 7 0 0 1-7-7v-3a2 2 0 0 1 4 0v1" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        </span>
    </div>
    <div class="time-card" style="min-height:100%;margin:0">
        <svg viewBox="0 0 24 24" fill="none"><path d="M12 8v5l3 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        <div><span>Current Date and Time</span><strong>{{ now()->format('l, F d, Y - h:i A') }}</strong></div>
    </div>
</div>
<div class="module-grid">
    @foreach ($tiles as [$title, $caption, $href, $icon, $class])
        <a class="module-tile {{ $class }}" href="{{ $href }}">
            {!! $moduleIcons[$icon] !!}
            <strong>{{ $title }}</strong>
            <span>{{ $caption }}</span>
        </a>
    @endforeach
    <form class="module-logout-form" method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="module-tile tile-small tile-dark" type="submit">
            {!! $moduleIcons['logout'] !!}
            <strong>Logout</strong>
            <span>End current session</span>
        </button>
    </form>
</div>
@endsection
