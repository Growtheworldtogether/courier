@extends('layouts.admin')
@section('title', 'System')
@section('content')
@php $name = fn ($tag) => \App\Http\Controllers\Admin\SystemController::versionName((string) $tag); @endphp
<div class="top">
    <div>
        <h1>System</h1>
        <p class="muted">Which version of the site is running here, and updates from GitHub.</p>
    </div>
</div>
<div class="grid-2">
    <div class="stack">
        <div class="card">
            <div class="card-h"><h2>Version</h2></div>
            <div class="card-b">
                <p><strong>Installed:</strong> @if ($current){{ $name($current['tag']) }}@if ($current['commit']) <span class="muted">({{ $current['commit'] }})</span>@endif @else <span class="muted">Not recorded. This copy was not installed from a release package.</span>@endif</p>
                <p><strong>Newest on GitHub:</strong> @if ($latest){{ $name($latest['tag']) }}@else <span class="muted">Not checked yet.</span>@endif</p>
                <p><strong>Folder layout:</strong> {{ $layout === 'public_html' ? 'public_html (app folder beside it)' : 'Standard (domain points at app/public)' }}</p>
                @if ($last)
                    <p class="muted">Last {{ $last['action'] === 'restore' ? 'restore' : 'update' }}: {{ $name($last['to']) }}, {{ \Illuminate\Support\Carbon::parse($last['at'])->format('M j, Y g:i a') }} UTC.@if ($last['problem']) Problem: {{ $last['problem'] }}@endif</p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-h"><h2>Updates</h2></div>
            <div class="card-b">
                @if ($job)
                    <p>An update is in progress or was interrupted.</p>
                    <div class="btn-row">
                        <a class="btn btn-primary" href="{{ route('admin.system.progress') }}">Continue the update</a>
                        <form method="post" action="{{ route('admin.system.cancel') }}" data-confirm="Stop the update and put the site back as it was?">@csrf<button class="btn" type="submit">Stop and undo</button></form>
                    </div>
                @else
                    @if ($newer)
                        <p><strong>A new version is ready:</strong> {{ $name($latest['tag']) }}.</p>
                        @if (! empty($latest['notes']))<p class="muted" style="white-space:pre-line">{{ \Illuminate\Support\Str::limit($latest['notes'], 400) }}</p>@endif
                        <p class="muted">Installing replaces the program files. Your settings, uploaded files and database are kept, and a backup of every changed file is made first. Visitors see "back in a minute" for a few seconds while the files are swapped.</p>
                        <form method="post" action="{{ route('admin.system.update') }}" data-confirm="Install this update now?">@csrf
                            <div class="field"><label for="pw1">Your password</label><input class="input" id="pw1" type="password" name="password" required autocomplete="current-password" style="max-width:280px"></div>
                            <button class="btn btn-primary" type="submit">Install update</button>
                        </form>
                    @elseif ($latest)
                        <p>You have the latest version.</p>
                    @endif
                    <form method="post" action="{{ route('admin.system.check') }}" style="margin-top:14px">@csrf<button class="btn @unless ($newer) btn-primary @endunless" type="submit">Check for updates</button></form>
                @endif
                <p class="muted" style="margin-top:14px">Updates come from the Releases page of github.com/{{ $repo }}@if ($private) (using the saved access token)@endif. To make a new one, open Actions there, choose Build release zip, then Run workflow.</p>
            </div>
        </div>
    </div>
    <div class="stack">
        @if ($backup)
        <div class="card">
            <div class="card-h"><h2>Previous version</h2></div>
            <div class="card-b">
                <p>The last update changed files from {{ $name($backup['from']) }} to {{ $name($backup['to']) }}.@if ($backup['restored_at']) It has been undone.@endif</p>
                @unless ($backup['restored_at'])
                    <p class="muted">Restore puts the old program files back. Shipments and settings are not touched, and database changes the update made stay in place.</p>
                    <form method="post" action="{{ route('admin.system.restore') }}" data-confirm="Put the previous version back?">@csrf
                        <div class="field"><label for="pw2">Your password</label><input class="input" id="pw2" type="password" name="password" required autocomplete="current-password" style="max-width:280px"></div>
                        <button class="btn" type="submit">Restore previous version</button>
                    </form>
                @endunless
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
