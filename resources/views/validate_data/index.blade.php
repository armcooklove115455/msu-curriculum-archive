@extends('layouts.workspace')

@section('title', 'ตรวจสอบข้อมูล')

@section('content')
    <div class="container-fluid px-4 py-4 flex-grow-1 d-flex flex-column overflow-y-auto" style="min-height: 0;">

        <div class="d-flex flex-column gap-3 flex-grow-1" style="min-height: 0;">

            <header
                class="page-heading d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 flex-shrink-0">

                {{-- Heading section --}}
                <div class="d-flex flex-column gap-2">
                    <h1 class="h3 fw-bold mb-0">ตรวจสอบและแก้ไขข้อมูล</h1>
                    <p class="mb-0" style="color: var(--msu-muted);">
                        ตรวจหารายการที่น่าสงสัย โดยไม่แก้ไขข้อมูลต้นฉบับอัตโนมัติ
                    </p>
                </div>
            </header>

            {{-- Sync Status Messages --}}
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show mb-0" role="alert">
                    {{ session('success') }}

                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="ปิด"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show mb-0" role="alert">
                    {{ session('error') }}

                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="ปิด"></button>
                </div>
            @endif

            {{-- Summary Card --}}
            <section>
                <div class="row row-cols-1  row-cols-xl-5 g-3 ">
                    <div class="col">
                        <div class="h-100 rounded-3 border bg-light p-3 shadow-sm">
                            <div class="h4 fw-bold mb-2">{{ number_format($summary['typo'] ?? 0) }}</div>
                            <p class="mb-0">คำสะกดผิด / ใช้คำผิด</p>
                        </div>
                    </div>


                    {{-- button section top --}}
                    <div class="col pt-5">
                        <form method="POST" action="{{ route('workspace.validate-data.resync') }}"
                            onsubmit="return confirm('ต้องการอ่านข้อมูลล่าสุดจาก Google Sheet ใหม่ใช่หรือไม่?')">
                            @csrf
                            <button type="submit" class="btn btn-msu-secondary fw-semibold rounded-3 px-4 py-2 shadow-sm">
                                <i class="bi bi-arrow-clockwise"></i> อ่านข้อมูลใหม่
                            </button>
                        </form>
                    </div>

                </div>
            </section>

            {{-- Various items --}}
            <section class="card border shadow rounded-4 flex-grow-1 overflow-hidden" style="min-height: 0;">

                <div class="card-body bg-white rounded-4">

                    <div class="d-flex align-items-center d-flix">
                        <div>
                            <strong>รายการที่ควรตรวจสอบ</strong>
                            <small>เลือกแก้ไขทีละรายการหลังตรวจสอบกับเอกสารหลักฐาน</small>
                        </div>
                        <div class="ms-auto">
                            <form method="GET" action="{{ route('workspace.validate-data.index') }}">
                                <select name="type" id="issueTypeFilter" class="form-select"
                                    onchange="this.form.submit()">
                                    <option value="" @selected(($selectedType ?? '') === '' || ($selectedType ?? '') === 'all')>
                                        ปัญหาทั้งหมด
                                    </option>
                                    <option value="1" @selected(($selectedType ?? '') === '1')>
                                        คำสะกดผิด / ใช้คำผิด
                                    </option>
                                    {{-- <option value="2" @selected(($selectedType ?? '') === '2')>
                                        มีข้อความ Dowlond แต่ไม่มีลิงก์
                                    </option> --}}
                                </select>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="card-body list-group list-group-flush overflow-auto" id="validateIssuesList"
                    style="height : 460px;">
                    @forelse ($issues as $issue)
                        <div data-issue-item
                            class="list-group-item px-0 py-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                            {{-- ฝั่งซ้าย: ลำดับ + ชื่อคอลัมน์ --}}
                            <div class="d-flex align-items-start gap-3 ms-3">
                                <div class="d-inline-flex align-items-center justify-content-center rounded-3 bg-warning bg-opacity-10 text-warning flex-shrink-0 mt-1"
                                    style="width: 36px; height: 36px;">
                                    {{ $loop->iteration }}
                                </div>
                            </div>

                            {{-- Course Name and Required Revisions --}}
                            <div>
                                <div class="fw-semibold text-truncate">
                                    {{ $issue['curriculum_name'] }}
                                </div>

                                <span class="small">
                                    ส่วนที่ต้องแก้ไข คือ <strong>{{ $issue['field_label'] }}</strong>
                                </span>
                            </div>


                            {{-- ฝั่งขวา: ป้ายหมวดหมู่ + ปุ่มตรวจสอบ --}}
                            <div class="d-flex align-items-center gap-2 ms-md-auto flex-shrink-0">
                                <span class="badge rounded-pill bg-light text-secondary border fw-normal px-3 py-2">
                                    {{ $issue['message'] }}
                                </span>

                                <button type="button" class="btn btn-outline-success btn-sm rounded-3 px-3 py-2 fw-medium">
                                    ตรวจสอบ
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 text-muted">
                            ไม่พบรายการที่น่าสงสัยในหมวดหมู่นี้
                        </div>
                    @endforelse
                </div>

                {{-- Footer / Pagination --}}
                @php
                    $issueCount = $issues->count();
                    $totalPages = max(1, (int) ceil($issueCount / 10));
                @endphp

                <div class="card-footer bg-white border-top px-3 py-3 flex-shrink-0">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">

                        {{-- Results Range --}}
                        <p class="mb-0 small text-secondary" id="validateRange">
                            @if ($issueCount > 0)
                                แสดง 1–{{ number_format(min($issueCount, 10)) }}
                                จาก {{ number_format($issueCount) }} รายการ
                            @else
                                ไม่พบรายการ
                            @endif
                        </p>

                        {{-- Pagination --}}
                        <nav aria-label="Validate Data Pagination"
                            class="d-flex flex-wrap justify-content-center align-items-center gap-2">

                            <ul class="pagination pagination-sm mb-0 gap-1 msu-pagination" id="validatePagination">
                            </ul>

                            {{-- Jump to Page --}}
                            <form id="validatePageJumpForm" class="d-flex align-items-center gap-2">
                                <input type="number" name="page" min="1" step="1"
                                    max="{{ $totalPages }}" class="form-control form-control-sm rounded-3 text-center"
                                    style="width: 68px; height: 34px;" placeholder="หน้า" aria-label="กระโดดไปหน้าที่ระบุ"
                                    required>

                                <span class="small text-nowrap text-secondary">
                                    / <span id="validatePageCount">{{ number_format($totalPages) }}</span>
                                </span>
                            </form>

                        </nav>

                    </div>
                </div>

            </section>

        </div>
    </div>

@endsection
