<nav class="navbar bg-white shadow-sm flex-shrink-0 py-2 workspace-header">
    <div class="container-fluid px-3 px-lg-4">

        <div class="row w-100 g-2 align-items-center">

            {{-- Sidebar Toggle --}}
            <div class="col-12 col-lg-auto">
                <button
                    type="button"
                    class="btn btn-light border rounded-2 d-inline-flex align-items-center justify-content-center p-2"
                    style="width: 36px; height: 34px;"
                    data-sidebar-toggle
                    aria-controls="workspaceSidebar"
                    aria-expanded="false"
                    aria-label="เปิดเมนู Workspace"
                    title="เปิดเมนู Workspace"
                >
                    <i class="bi bi-list fs-5" aria-hidden="true"></i>
                </button>
            </div>

            {{-- Brand --}}
            <div class="col-8 col-lg-auto">
                <a
                    class="navbar-brand m-0 d-inline-flex align-items-center gap-2"
                    href="{{ route('workspace.curricula.index') }}"
                >
                    <img
                        src="{{ Vite::asset('resources/images/001Logo MSU CI-07.png') }}"
                        alt="มหาวิทยาลัยมหาสารคาม"
                        style="width: auto; height: 40px;"
                    >

                    <span class="text-secondary">|</span>
                    <span>ภาพรวม</span>
                </a>
            </div>

            {{-- User Information --}}
            @auth
                @php
                    $user = auth()->user();

                    $roleLabel = match ($user->role ?? null) {
                        'it_admin' => 'IT Administrator',
                        'staff' => 'เจ้าหน้าที่',
                        default => 'ผู้ใช้งาน',
                    };

                    $badgeClass = ($user->role ?? null) === 'it_admin'
                        ? 'bg-danger'
                        : 'bg-secondary';
                @endphp

                <div class="col-4 col-lg-auto ms-lg-auto">
                    <div class="d-flex flex-column align-items-end gap-1">

                        <span class="fw-medium text-dark d-block text-truncate">
                            {{ $user->name }}
                        </span>

                        <span class="badge {{ $badgeClass }}">
                            {{ $roleLabel }}
                        </span>

                    </div>
                </div>
            @endauth

        </div>

    </div>
</nav>