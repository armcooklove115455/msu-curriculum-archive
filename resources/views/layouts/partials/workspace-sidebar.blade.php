<aside id="workspaceSidebar"
    class="workspace-sidebar d-none d-lg-flex flex-column flex-shrink-0 text-white"
    aria-label="เมนู Workspace">

    <div class="p-3 border-bottom border-secondary">

        <a href="{{ route('curricula.index') }}"
            class="workspace-sidebar-brand d-flex align-items-center gap-2 text-decoration-none text-white">

            <span class="d-inline-flex align-items-center justify-content-center bg-warning text-dark rounded-circle fw-bold flex-shrink-0"
                style="width: 40px; height: 40px;">
                MSU
            </span>

            <span class="d-flex flex-column overflow-hidden"
                data-sidebar-label>
                <strong class="small text-truncate">
                    ระบบสืบค้นเอกสารรับรองหลักสูตร
                </strong>
                <small class="text-secondary" style="font-size: 9px;">
                    MAHASARAKHAM UNIVERSITY
                </small>
            </span>

        </a>

        <button type="button"
            class="btn btn-sm btn-outline-light w-100 d-flex align-items-center justify-content-center gap-2 mt-3"
            data-sidebar-toggle
            aria-controls="workspaceSidebar"
            aria-expanded="true"
            aria-label="ย่อแถบเมนู"
            title="ย่อแถบเมนู">

            <i class="bi bi-chevron-left" aria-hidden="true"></i>
            <span data-sidebar-label>ย่อเมนู</span>

        </button>

    </div>

    <nav class="d-flex flex-column gap-2 p-3" aria-label="เมนูหลัก">

        <div class="small text-uppercase text-secondary px-2 mb-1"
            data-sidebar-label>
            WORKSPACE
        </div>

        <a href="{{ route('curricula.index') }}"
            class="workspace-sidebar-link nav-link d-flex align-items-center gap-3 rounded-3 px-3 py-2 fw-semibold text-dark"
            style="background-color: var(--msu-yellow);"
            aria-current="page"
            title="คลังหลักสูตร">

            <i class="bi bi-journal-bookmark fs-5" aria-hidden="true"></i>
            <span data-sidebar-label>คลังหลักสูตร</span>

        </a>

    </nav>

    <div class="mt-auto border-top border-secondary p-3">

        <div class="small text-secondary" data-sidebar-label>
            กองทะเบียนและประมวลผล
            <br>
            มหาวิทยาลัยมหาสารคาม
        </div>

    </div>

</aside>