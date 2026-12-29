@extends('layouts.app')

@section('body')

    <div class="d-flex flex-column vh-100 overflow-hidden">

        {{-- Temporary Workspace Sidebar Toggle --}}
        <div class="d-lg-none flex-shrink-0 p-2 border-bottom bg-white">
            @include('layouts.partials.workspace-sidebar-toggle')
        </div>

        <div class="d-flex flex-grow-1 overflow-hidden" style="min-height: 0;">

            {{-- Workspace Sidebar --}}
            @include('layouts.partials.workspace-sidebar')

            <main class="flex-grow-1 d-flex flex-column overflow-hidden" style="min-height: 0; min-width: 0;">
                @include('layouts.partials.workspace-header')
                @yield('content')
            </main>

        </div>

    </div>

@endsection