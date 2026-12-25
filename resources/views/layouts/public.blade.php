@extends('layouts.app')

@section('body')
    <div class="d-flex flex-column vh-100 overflow-hidden">

        {{-- Public Header: รอใช้ดีไซน์ Header ที่เตรียมไว้ --}}
        {{-- <header class="bg-white border-bottom flex-shrink-0">

            <nav class="navbar navbar-expand-lg container-fluid px-4">

                <a class="navbar-brand fw-semibold"
                    href="{{ route('public.curricula.index') }}">
                    ระบบสืบค้นเอกสารรับรองหลักสูตร
                </a>

                <button class="navbar-toggler" type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#publicNavbar"
                    aria-controls="publicNavbar"
                    aria-expanded="false"
                    aria-label="เปิดเมนูนำทาง">

                    <span class="navbar-toggler-icon"></span>

                </button>

                <div class="collapse navbar-collapse" id="publicNavbar">

                    <ul class="navbar-nav ms-auto">

                        <li class="nav-item">
                            <a class="nav-link active"
                                href="{{ route('public.curricula.index') }}"
                                aria-current="page">
                                คลังหลักสูตร
                            </a>
                        </li>

                    </ul>

                </div>

            </nav>

        </header> --}}

        @include('layouts.partials.public-header')

        <main class="flex-grow-1 d-flex flex-column overflow-hidden" style="min-height: 0;">
            @yield('content')
        </main>

    </div>
@endsection
