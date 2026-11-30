    <header class="topbar">
        <div class="breadcrumb">Operaciones <span>/</span> <b>{{ $title ?? 'Parqueo' }}</b></div>
        <div class="topbar-right">
            <span id="clock"></span><span class="divider"></span>
            <span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
            <div class="profile">{{ auth()->user()->name }}<small>Sesión autenticada</small></div>
        </div>
    </header>
