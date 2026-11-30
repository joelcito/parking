@php
    $icons = [
        'grid' => 'th-large',
        'car' => 'car',
        'bike' => 'motorcycle',
        'wallet' => 'wallet',
        'receipt' => 'receipt',
        'users' => 'users',
        'shield' => 'shield-alt',
        'layers' => 'layer-group',
        'clock' => 'clock',
        'barrier' => 'traffic-light',
        'chart' => 'chart-bar',
        'plus' => 'plus',
        'pin' => 'map-marker-alt',
        'exit' => 'sign-out-alt',
        'check' => 'check',
        'settings' => 'sliders-h',
    ];
@endphp
<i class="fas fa-{{ $icons[$name ?? 'grid'] ?? 'th-large' }} fa-fw" aria-hidden="true"></i>
