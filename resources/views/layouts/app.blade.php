@extends('layouts.parqueo')

@section('body')
    @include('partials.menu')
    <div class="workspace">
        @include('partials.header')
        <main id="app" @hasSection('demo') data-demo @endif data-module="{{ $module ?? '' }}" data-history-url="{{ route('parking.index', 'historial') }}">
            @yield('content')
        </main>
        @include('partials.footer')
    </div>
    @include('partials.feedback')
    @yield('modals')
@endsection

@push('scripts')
    <script src="{{ asset('assets/parqueo/js/demo.js') }}"></script>
@endpush



