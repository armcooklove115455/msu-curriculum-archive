<nav class="navbar navbar-expand-sm bg-white navbar-white shadow">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{ route('workspace.curricula.index') }}">
            <img src="{{ Vite::asset('resources/images/001Logo MSU CI-07.png') }}" style="width:auto; height:40px;">
            | ภาพรวม
        </a>
        <div class="collapse navbar-collapse" id="collapsibleNavbar">
            @auth
                @php
                    $user = auth()->user();
                    $roleLabel = match ($user->role ?? null) {
                        'admin' => 'Admin',
                        'staff' => 'เจ้าหน้าที่',
                        default => 'เจ้าหน้าที่',
                    };
                    $badgeClass = ($user->role ?? null) === 'admin' ? 'bg-danger' : 'bg-secondary';
                @endphp

                <ul class="navbar-nav ms-auto d-flex align-items-center gap-2">
                    <li class="nav-item d-flex flex-column align-items-start gap-1">
                        <span class="fw-medium text-dark">{{ $user->name }}</span>
                        <span class="badge {{ $badgeClass }}">{{ $roleLabel }}</span>
                    </li>
                </ul>
            @endauth
        </div>
    </div>
</nav>
