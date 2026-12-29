@extends('layouts.workspace')

@section('title', 'จัดการผู้ใช้งาน')

@section('content')

    {{-- main layout --}}
    <div class="container-fluid px-4 py-4 flex-grow-1 d-flex flex-column overflow-hidden" style="min-height: 0;">

        <div class="d-flex flex-column gap-3 flex-grow-1 overflow-hidden" style="min-height: 0;">
            <header
                class="page-heading d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 flex-shrink-0">

                {{-- Heading section --}}
                <div class="d-flex flex-column gap-2">
                    <h1 class="h3 fw-bold mb-0">จัดการผู้ใช้งาน</h1>
                    <p class="mb-0" style="color: var(--msu-muted);">
                        ผู้ใช้งานและสิทธิ์ของระบบ
                    </p>
                </div>
            </header>

            {{-- button insert data user --}}
            <section>
                <div class="text-end">
                    <button class="btn btn-msu-primary fw-semibold rounded-3 px-4 py-2 shadow-sm">
                        <i class="bi bi-plus-lg me-1"></i> เพิ่มปุ่มผู้ใช้ใหม่
                    </button>
                </div>
            </section>

            {{-- table user data --}}
            <section class="card border shadow-sm rounded-4 overflow-hidden flex-grow-1" style="min-height: 0;">
                <div class="flex-grow-1 rounded-4 curriculum-table-scroll shadow" style="background-color: #eeeded">
                    <table class="table table-hover align-middle text-nowrap mb-0 curriculum-table">
                        {{-- รหัส ID --}}
                        {{-- ชื่อผู้ใช้ --}}
                        {{-- บทบาท --}}
                        {{-- สถานะ --}}
                        {{-- จัดการ --}}

                        <colgroup>
                            <col style="width: 10%;">
                            <col style="width: 30%;">
                            <col style="width: 20%;">
                            <col style="width: 20%;">
                            <col style="width: 20%;">

                        </colgroup>


                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="text-center position-sticky top-0 bg-body-tertiary z-1">รหัส</th>
                                <th scope="col" class="text-center position-sticky top-0 bg-body-tertiary z-1">ชื่อผู้ใช้
                                </th>
                                <th scope="col" class="text-center position-sticky top-0 bg-body-tertiary z-1">บทบาท</th>
                                <th scope="col" class="text-center position-sticky top-0 bg-body-tertiary z-1">สถานะ</th>
                                <th scope="col" class="text-center position-sticky top-0 bg-body-tertiary z-1">จัดการ
                                </th>
                            </tr>
                        </thead>

                        <tbody class="table-light">
                            @forelse ($users ?? [] as $user)
                                <tr>
                                    {{-- 1. รหัส --}}
                                    <td scope="row" class="text-center fw-semibold text-secondary">
                                        {{ $user->id }}
                                    </td>

                                    {{-- 2. ชื่อผู้ใช้ --}}
                                    <td>
                                        <div class="fw-semibold text-truncate" style="color: var(--msu-ink-2);">
                                            {{ $user->name }}
                                        </div>

                                        <div class="small text-secondary text-truncate">
                                            {{ $user->email }}
                                        </div>
                                    </td>

                                    {{-- 3. บทบาท --}}
                                    <td>
                                        @php
                                            $role = $user->role ?? 'user';
                                        @endphp
                                        @if ($role === 'admin')
                                            <span class="badge rounded-pill text-bg-primary px-3 py-2">ผู้ดูแลระบบ</span>
                                        @else
                                            <span
                                                class="badge rounded-pill text-bg-secondary px-3 py-2">ผู้ใช้งานทั่วไป</span>
                                        @endif
                                    </td>

                                    {{-- 4. สถานะ --}}
                                    <td>
                                        @php
                                            $isActive = $user->is_active ?? true;
                                        @endphp
                                        @if ($isActive)
                                            <span class="badge rounded-pill text-bg-success px-3 py-2">ใช้งานอยู่</span>
                                        @else
                                            <span class="badge rounded-pill text-bg-danger px-3 py-2">ระงับการใช้งาน</span>
                                        @endif
                                    </td>

                                    {{-- 5. จัดการ --}}
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">
                                            <button type="button" class="btn btn-sm btn-msu-secondary rounded-2 px-3 py-2"
                                                title="แก้ไขข้อมูล" aria-label="แก้ไขข้อมูล">
                                                <i class="bi bi-pencil"></i>
                                            </button>

                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-2 px-3 py-2"
                                                title="ลบผู้ใช้งาน" aria-label="ลบผู้ใช้งาน">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <div
                                            class="d-flex flex-column align-items-center justify-content-center gap-2 py-3">
                                            <div class="fw-bold" style="color: var(--msu-text-bold);">
                                                ไม่พบข้อมูลผู้ใช้งาน
                                            </div>
                                            <div class="small" style="color: var(--msu-muted);">
                                                ยังไม่มีผู้ใช้งานในระบบ หรือยังไม่ได้ส่งข้อมูลเข้ามาแสดงผล
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        </div>
    </div>

@endsection
