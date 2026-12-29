<nav class="navbar navbar-expand-lg public-header bg-white shadow" data-public-header>
    <div class="container-fluid px-3 px-lg-5">

        {{-- Brand --}}
        <div class="navbar-brand d-flex align-items-center gap-2 mb-0">
            <img
                class="brand-logo flex-shrink-0"
                src="{{ Vite::asset('resources/images/Logo MSU CI-02.png') }}"
                alt="มหาวิทยาลัยมหาสารคาม"
            >

            <span class="brand-copy">
                <span class="brand-name d-block">
                    ระบบสืบค้นเอกสารรับรองหลักสูตร
                </span>
                <span class="brand-sub">
                    มหาวิทยาลัยมหาสารคาม (Mahasarakham University)
                </span>
            </span>
        </div>

        {{-- Mobile Menu Toggle --}}
        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#publicNavbarCollapse"
            aria-controls="publicNavbarCollapse"
            aria-expanded="false"
            aria-label="เปิดหรือปิดเมนู"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        {{-- Navigation --}}
        <div class="collapse navbar-collapse" id="publicNavbarCollapse">
            <ul class="navbar-nav ms-auto align-items-lg-center">

                {{-- Curricula --}}
                <li class="nav-item">
                    <a
                        class="nav-link py-2 px-3 {{ request()->routeIs('public.curricula.index') ? 'active' : '' }}"
                        href="{{ route('public.curricula.index') }}"
                        @if(request()->routeIs('public.curricula.index'))
                            aria-current="page"
                        @endif
                    >
                        <i class="bi bi-journal-bookmark" aria-hidden="true"></i>
                        <span>คลังหลักสูตร</span>
                    </a>
                </li>

                {{-- Documents --}}
                <li class="nav-item">
                    <a
                        class="nav-link py-2 px-3 {{ request()->routeIs('public.documents.index') ? 'active' : '' }}"
                        href="{{ route('public.documents.index') }}"
                        @if(request()->routeIs('public.documents.index'))
                            aria-current="page"
                        @endif
                    >
                        <i class="bi bi-folder2-open" aria-hidden="true"></i>
                        <span>คลังเอกสาร</span>
                    </a>
                </li>

            </ul>
        </div>

        {{-- Yellow Accent --}}
        <div class="header-accent" aria-hidden="true"></div>

    </div>
</nav>