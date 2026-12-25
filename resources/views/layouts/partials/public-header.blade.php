<nav class="navbar navbar-expand-lg bg-body-tertiary shadow">
    <div class="container-fluid">
        <div class="navbar-brand d-flex align-items-center gap-2 ps-5">
            <a class="navbar-brand flex-shrink-0" href="{{ route('public.curricula.index') }}"><img class="brand-logo"
                    src="{{ Vite::asset('resources/images/Logo MSU CI-02.png') }}"></a>
            <span class="container-brand-name">
                <span class="brand-name d-block">ระบบสืบค้นเอกสารรับรองหลักสูตร</span>
                <span class="brand-sub">มหาวิทยาลัยมหาสารคาม (Mahasarakham University)</span>
            </span>
        </div>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNavAltMarkup"
            aria-controls="navbarNavAltMarkup" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNavAltMarkup">
            <ul class="navbar-nav ms-auto alight-item-end pe-5 gap-3">
                <a class="nav-link btn btn-white" href="#">
                    <span><i class="bi bi-journal-bookmark" aria-hidden="true"></i></span>
                    <span>คลังหลักสูตร</span>
                </a>
                <a class="nav-link btn btn-white" href="#">
                    <span><i class="bi bi-folder2-open" aria-hidden="true"></i></span>
                    <span>คลังเอกสาร</span>
                </a>
            </ul>
        </div>
    </div>
    <div class="header-accent" aria-hidden="true"></div>
</nav>
