<aside
    id="workspaceSidebar"
    class="offcanvas-lg offcanvas-start p-2 workspace-sidebar bg-dark d-flex flex-column flex-shrink-0 text-white"
    tabindex="-1"
    aria-labelledby="workspaceSidebarLabel"
    aria-label="เมนู Workspace"
>

    {{-- Mobile Sidebar Header --}}
    <div class="offcanvas-header px-3 py-2">

        <h2 class="offcanvas-title fs-6 fw-semibold" id="workspaceSidebarLabel">
            เมนู Workspace
        </h2>

        <button
            type="button"
            class="btn-close btn-close-white"
            data-bs-dismiss="offcanvas"
            data-bs-target="#workspaceSidebar"
            aria-label="ปิดเมนู"
        ></button>

    </div>

    <div class="offcanvas-body d-flex flex-column p-0">

        {{-- Sidebar Brand --}}
        <div class="p-3" style="border-bottom: 1px solid rgba(255, 255, 255, .12);">

            <a
                href="{{ route('workspace.curricula.index') }}"
                class="workspace-sidebar-brand d-flex align-items-center gap-2 text-decoration-none text-white"
            >

                <span
                    class="d-inline-flex align-items-center justify-content-center bg-warning text-dark rounded-circle fw-bold flex-shrink-0"
                    style="width: 40px; height: 40px;"
                >
                    MSU
                </span>

                <span class="d-flex flex-column overflow-hidden" data-sidebar-label>

                    <strong class="small text-break lh-sm">
                        ระบบสืบค้นเอกสาร<br>
                        รับรองหลักสูตร
                    </strong>

                    <small class="text-secondary" style="font-size: 9px;">
                        MAHASARAKHAM UNIVERSITY
                    </small>

                </span>

            </a>

        </div>

        {{-- Main Navigation --}}
        <nav class="d-flex flex-column gap-2 mt-3" aria-label="เมนูหลัก">

            {{-- คลังหลักสูตร --}}
            <a
                href="{{ route('workspace.curricula.index') }}"
                @class([
                    'workspace-sidebar-link nav-link d-flex align-items-center gap-3 rounded-3 px-3 py-2',
                    'bg-warning text-dark fw-bold' => request()->routeIs('workspace.curricula.*'),
                    'text-white' => !request()->routeIs('workspace.curricula.*'),
                ])
                @if (request()->routeIs('workspace.curricula.*'))
                    aria-current="page"
                @endif
                title="คลังหลักสูตร"
            >

                <i class="bi bi-journal-bookmark fs-5" aria-hidden="true"></i>

                <span data-sidebar-label>
                    คลังหลักสูตร
                </span>

            </a>

            {{-- คลังเอกสาร --}}
            <a
                href="{{ route('workspace.documents.index') }}"
                @class([
                    'workspace-sidebar-link nav-link d-flex align-items-center gap-3 rounded-3 px-3 py-2',
                    'bg-warning text-dark fw-bold' => request()->routeIs('workspace.documents.*'),
                    'text-white' => !request()->routeIs('workspace.documents.*'),
                ])
                @if (request()->routeIs('workspace.documents.*'))
                    aria-current="page"
                @endif
                title="คลังเอกสาร"
            >

                <i class="bi bi-folder2-open fs-5" aria-hidden="true"></i>

                <span data-sidebar-label>
                    คลังเอกสาร
                </span>

            </a>

            {{-- จัดการผู้ใช้งาน: IT Admin only --}}
            @can('manage-users')
                <a
                    href="{{ route('workspace.users.index') }}"
                    @class([
                        'workspace-sidebar-link nav-link d-flex align-items-center gap-3 rounded-3 px-3 py-2',
                        'bg-warning text-dark fw-bold' => request()->routeIs('workspace.users.*'),
                        'text-white' => !request()->routeIs('workspace.users.*'),
                    ])
                    @if (request()->routeIs('workspace.users.*'))
                        aria-current="page"
                    @endif
                    title="จัดการผู้ใช้งาน"
                >
                    <i class="bi bi-people fs-5" aria-hidden="true"></i>

                    <span data-sidebar-label>
                        จัดการผู้ใช้งาน
                    </span>
                </a>
            @endcan

            {{-- ตรวจสอบข้อมูล --}}
            <a
                href="{{ route('workspace.validate-data.index') }}"
                @class([
                    'workspace-sidebar-link nav-link d-flex align-items-center gap-3 rounded-3 px-3 py-2',
                    'bg-warning text-dark fw-bold' => request()->routeIs('workspace.validate-data.*'),
                    'text-white' => !request()->routeIs('workspace.validate-data.*'),
                ])
                @if (request()->routeIs('workspace.validate-data.*'))
                    aria-current="page"
                @endif
                title="ตรวจสอบข้อมูล">
                <i class="bi bi-clipboard-check fs-5" aria-hidden="true"></i>

                <span data-sidebar-label>
                    ตรวจสอบข้อมูล
                </span>
            </a>

            {{-- Google Drive Settings: IT Admin only --}}
            @can('manage-google-drive')

                <a
                    href="{{ route('workspace.settings.google-drive.index') }}"
                    @class([
                        'workspace-sidebar-link nav-link d-flex align-items-center gap-3 rounded-3 px-3 py-2',
                        'bg-warning text-dark fw-bold' => request()->routeIs('workspace.settings.google-drive.*'),
                        'text-white' => !request()->routeIs('workspace.settings.google-drive.*'),
                    ])
                    @if (request()->routeIs('workspace.settings.google-drive.*'))
                        aria-current="page"
                    @endif
                    title="ตั้งค่า Google Drive"
                >

                    <i class="bi bi-google fs-5" aria-hidden="true"></i>

                    <span data-sidebar-label>
                        ตั้งค่า Google Drive
                    </span>

                </a>

            @endcan

        </nav>

        {{-- Sidebar Footer --}}
        <div class="mt-auto border-top border-secondary p-3">

            <div class="small text-secondary" data-sidebar-label>
                กองทะเบียนและประมวลผล
                <br>
                มหาวิทยาลัยมหาสารคาม
            </div>

        </div>

    </div>

</aside>