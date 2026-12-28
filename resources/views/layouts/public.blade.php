@extends('layouts.app')

@section('body')

    <div class="d-flex flex-column vh-100 overflow-hidden">

        {{-- Public Header --}}
        <header class="bg-white border-bottom flex-shrink-0">

            <nav class="navbar navbar-expand-lg container-fluid px-4">

                {{-- Brand --}}
                <a class="navbar-brand fw-semibold" href="{{ route('public.curricula.index') }}">
                    ระบบสืบค้นเอกสารรับรองหลักสูตร
                </a>

                {{-- Mobile Toggle --}}
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavbar"
                    aria-controls="publicNavbar" aria-expanded="false" aria-label="เปิดเมนูนำทาง">

                    <span class="navbar-toggler-icon"></span>

                </button>

                {{-- Navigation --}}
                <div class="collapse navbar-collapse" id="publicNavbar">

                    <ul class="navbar-nav ms-auto">

                        {{-- คลังหลักสูตร --}}
                        <li class="nav-item">
                            <a @class([
                                'nav-link',
                                'active' => request()->routeIs('public.curricula.*'),
                            ])
                                href="{{ route('public.curricula.index') }}" @if (request()->routeIs('public.curricula.*'))
                                aria-current="page" @endif>

                                คลังหลักสูตร

                            </a>
                        </li>

                        {{-- คลังเอกสาร --}}
                        <li class="nav-item">
                            <a @class([
                                'nav-link',
                                'active' => request()->routeIs('public.documents.*'),
                            ])
                                href="{{ route('public.documents.index') }}" @if (request()->routeIs('public.documents.*'))
                                aria-current="page" @endif>

                                คลังเอกสาร

                            </a>
                        </li>

                    </ul>

                </div>

            </nav>

        </header>

        {{-- Page Content --}}
        <main class="flex-grow-1 d-flex flex-column overflow-hidden" style="min-height: 0;">

            @yield('content')

        </main>

    </div>

@endsection