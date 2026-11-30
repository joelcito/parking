    <div class="page-heading">
        <div>
            <div class="eyebrow">{{ $eyebrow ?? 'CENTRO DE OPERACIONES' }}</div>
            <h1>{{ $heading }}</h1>
            <p class="subtitle">{{ $description }}</p>
        </div>
        <div class="heading-actions">@yield('page-actions')</div>
    </div>
