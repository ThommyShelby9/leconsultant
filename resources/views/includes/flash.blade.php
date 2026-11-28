{{-- Message flash : Alert::success/error/warning/info, ou session error / success / status (messages longs ; les codes
     de statut courts de Fortify, ex. « verification-link-sent », sont traités par leurs pages). Sans bibliothèque externe. --}}
@php($a = session('alert') ?: (session('error') ? ['type' => 'error', 'title' => '', 'text' => session('error')]
    : (session('success') ? ['type' => 'success', 'title' => '', 'text' => session('success')]
    : (session('status') && is_string(session('status')) && strlen(session('status')) > 25 ? ['type' => 'info', 'title' => '', 'text' => session('status')] : null))))
@if ($a)
    @php($c = ['success' => ['#e8f6ee', '#1d7a46'], 'error' => ['#fdecec', '#b42318'], 'warning' => ['#fff4e5', '#a15c07'], 'info' => ['#e8effd', '#0136ba']][$a['type']] ?? ['#e8effd', '#0136ba'])
    <div role="alert" style="position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:9999;max-width:min(560px,calc(100% - 32px));width:100%;background:{{ $c[0] }};color:{{ $c[1] }};border:1px solid {{ $c[1] }}33;border-radius:12px;padding:14px 44px 14px 16px;box-shadow:0 8px 24px rgba(0,0,0,.12);font-family:inherit">
        @if ($a['title'] !== '')<strong style="display:block;margin-bottom:2px">{{ $a['title'] }}</strong>@endif
        {{ $a['text'] }}
        <button type="button" onclick="this.parentElement.remove()" aria-label="Fermer" style="position:absolute;top:8px;right:10px;background:none;border:0;font-size:20px;line-height:1;color:inherit;cursor:pointer">&times;</button>
    </div>
@endif
