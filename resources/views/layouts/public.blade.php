@extends('layouts.app')

@section('body')

    <div class="d-flex flex-column vh-100 overflow-hidden">

        {{-- Public Header --}}
        @include('layouts.partials.public-header')

        {{-- Page Content --}}
        <main class="flex-grow-1 d-flex flex-column overflow-hidden" style="min-height: 0;">

            @yield('content')

        </main>

    </div>

@endsection