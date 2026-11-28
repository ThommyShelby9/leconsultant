{{-- Cadre des pages de connexion / inscription : $title, $subtitle, contenu dans $slot. --}}
<section class="section" style="padding-top:48px">
    <div class="container" style="max-width:{{ $width ?? '520px' }}">
        <div class="card" style="padding:32px">
            <h1 style="font-size:1.7rem;margin-bottom:6px">{{ $title }}</h1>
            @if (!empty($subtitle))<p class="muted" style="margin-bottom:22px">{{ $subtitle }}</p>@endif
            @if ($errors->any())
                <div class="notice notice-error" style="margin-bottom:18px">
                    @if ($errors->count() === 1){{ $errors->first() }}@else
                        Vérifiez les champs signalés :
                        <ul style="margin:6px 0 0;padding-left:18px">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    @endif
                </div>
            @endif
            @if (session('status') && strlen((string) session('status')) > 25)
                <div class="notice notice-success" style="margin-bottom:18px">{{ session('status') }}</div>
            @endif
            {{ $slot }}
        </div>
    </div>
</section>
