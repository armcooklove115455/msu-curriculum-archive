@extends('layouts.app')

@section('body')

    <div class="d-flex flex-column vh-100 overflow-hidden">

        <div class="d-flex flex-grow-1 overflow-hidden" style="min-height: 0;">

            {{-- Workspace Sidebar --}}
            @include('layouts.partials.workspace-sidebar')

            <main class="flex-grow-1 d-flex flex-column overflow-hidden" style="min-height: 0; min-width: 0;">

                {{-- Workspace Header --}}
                @include('layouts.partials.workspace-header')

                {{-- Page Content --}}
                @yield('content')

            </main>

        </div>

    </div>

@endsection