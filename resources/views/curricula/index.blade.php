@extends($isWorkspace ? 'layouts.workspace' : 'layouts.public')

@section('title', 'คลังหลักสูตร')

@section('content')

    <div class="container-fluid px-4 py-4 flex-grow-1 d-flex flex-column overflow-hidden" style="min-height: 0;">

        <div class="d-flex flex-column gap-3 flex-grow-1 overflow-hidden" style="min-height: 0;">

            {{-- Header Bar --}}
            <header
                class="page-heading d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 flex-shrink-0">

                {{-- Heading section --}}
                <div class="d-flex flex-column gap-2">
                    <h1 class="h3 fw-bold mb-0">คลังหลักสูตร</h1>
                    <p class="mb-0" style="color: var(--msu-muted);">
                        @if ($isWorkspace)
                            ค้นหาและจัดการข้อมูลหลักสูตร พร้อมตรวจสอบเอกสารรับรองที่เกี่ยวข้อง
                        @else
                            ค้นหาและดูข้อมูลหลักสูตร พร้อมตรวจสอบเอกสารรับรองที่เกี่ยวข้อง
                        @endif
                    </p>
                </div>

                {{-- Add Curriculum Button --}}
                @if ($isWorkspace)
                    <button type="button" class="btn btn-msu-primary fw-semibold rounded-3 px-4 py-2 shadow-sm">
                        <i class="bi bi-plus-lg me-1"></i> เพิ่มหลักสูตรใหม่
                    </button>
                @endif

            </header>

            {{-- Search & Filter Bar --}}
            <section class="card border rounded-3 flex-shrink-0">

                <div class="card-body p-2">
                    <form id="curriculumFilters" class="d-flex flex-column flex-md-row gap-2">

                        {{-- Search Input --}}
                        <div class="input-group flex-grow-1">
                            <span class="input-group-text bg-white border-end-0 rounded-start-3">
                                <i class="bi bi-search" style="color: #9E9D94"></i>
                            </span>
                            <input type="search" id="curriculumSearch" name="search"
                                class="form-control border-start-0 rounded-end-3 ps-0 fs-sm"
                                placeholder="ค้นหาชื่อหลักสูตร คณะ หรือระดับปริญญา..." autocomplete="off">
                        </div>

                        {{-- Faculty Dropdown --}}
                        <select id="facultyFilter" name="faculty" class="form-select rounded-3 w-auto py-2"
                            style="min-width: 260px; color: var(--msu-ink-2);">
                            <option value="">ทุกคณะ/หน่วยงาน</option>

                            @foreach ($faculties as $faculty)
                                <option value="{{ $faculty }}">{{ $faculty }}</option>
                            @endforeach
                        </select>

                        {{-- Degree Dropdown --}}
                        <select id="degreeFilter" name="degree" class="form-select rounded-3 w-auto py-2"
                            style="min-width: 150px; color: var(--msu-ink-2);">
                            <option value="">ทุกระดับ</option>

                            @foreach ($degreeLevels as $degreeLevel)
                                <option value="{{ $degreeLevel }}">{{ $degreeLevel }}</option>
                            @endforeach
                        </select>

                    </form>
                </div>

            </section>

            {{-- Results Summary Bar --}}
            <section
                class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-1 px-1 flex-shrink-0">
                <h6 class="mb-0 fw-bold" style="color: var(--msu-text-bold);" aria-live="polite" aria-atomic="true">
                    พบ <span data-curriculum-result-count>{{ number_format($curriculumCount) }}</span> หลักสูตร
                </h6>

                <p class="mb-0 small" style="color: var(--msu-muted);">
                    เลือกหลักสูตรเพื่อดูข้อมูลและเอกสารรับรอง ก.พ. / ก.ค.ศ.
                </p>
            </section>

            {{-- Curriculum Table --}}
            <section class="card border shadow-sm rounded-4 overflow-hidden flex-grow-1" style="min-height: 0;">

                <div class="overflow-auto flex-grow-1 curriculum-table-scroll" style="background-color: #eeeded">
                    <table class="table table-hover align-middle text-nowrap mb-0 curriculum-table">

                        <colgroup>
                            <col style="width: 6%;"> {{-- ลำดับ --}}
                            <col style="width: 18%;"> {{-- คณะ/หน่วยงาน --}}
                            <col style="width: {{ $isWorkspace ? '40%' : '48%' }};"> {{-- หลักสูตร-สาขาวิชา --}}
                            <col style="width: 8%;"> {{-- ระดับ --}}
                            <col style="width: 10%;"> {{-- เอกสาร ก.พ. --}}
                            <col style="width: 10%;"> {{-- เอกสาร ก.ค.ศ. --}}

                            @if ($isWorkspace)
                                <col style="width: 8%;"> {{-- จัดการ --}}
                            @endif
                        </colgroup>

                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="text-center position-sticky top-0 bg-body-tertiary z-1">ลำดับ</th>
                                <th scope="col" class="position-sticky top-0 bg-body-tertiary z-1">คณะ/หน่วยงาน</th>
                                <th scope="col" class="position-sticky top-0 bg-body-tertiary z-1">หลักสูตร-สาขาวิชา</th>
                                <th scope="col" class="position-sticky top-0 bg-body-tertiary z-1">ระดับ</th>
                                <th scope="col" class="text-center position-sticky top-0 bg-body-tertiary z-1">เอกสาร
                                    ก.พ.
                                </th>
                                <th scope="col" class="text-center position-sticky top-0 bg-body-tertiary z-1">เอกสาร
                                    ก.ค.ศ.
                                </th>

                                @if ($isWorkspace)
                                    <th scope="col" class="text-center position-sticky top-0 bg-body-tertiary z-1">จัดการ
                                    </th>
                                @endif
                            </tr>
                        </thead>

                        <tbody id="curriculumTableBody">

                            {{-- Empty State --}}
                            <tr id="curriculumEmptyState" hidden>
                                <td colspan="{{ $isWorkspace ? 7 : 6 }}" class="text-center py-5">
                                    <div class="d-flex flex-column align-items-center justify-content-center gap-2 py-3">
                                        <div class="fw-bold" style="color: var(--msu-text-bold);">
                                            ไม่พบหลักสูตร
                                        </div>
                                        <div class="small" style="color: var(--msu-muted);">
                                            @if ($isWorkspace)
                                                ลองเปลี่ยนคำค้นหาหรือตัวกรอง หรือเพิ่มหลักสูตรใหม่
                                            @else
                                                ลองเปลี่ยนคำค้นหาหรือตัวกรอง
                                            @endif
                                        </div>

                                        @if ($isWorkspace)
                                            <button type="button" class="btn btn-msu-secondary rounded-3 px-4 py-2 mt-2"
                                                data-curriculum-add-button>
                                                <i class="bi bi-plus-lg me-1"></i>
                                                เพิ่มหลักสูตรใหม่
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>

                        </tbody>
                    </table>

                    {{-- เก็บ HTML แถวหลักสูตรไว้สำหรับ JavaScript --}}
                    <template id="curriculumRowsTemplate">
                        <table>
                            <tbody>

                                @foreach ($curricula as $curriculum)
                                    <tr data-curriculum-row data-faculty="{{ $curriculum->faculty }}"
                                        data-name="{{ $curriculum->name }}"
                                        data-degree-level="{{ $curriculum->degree_level }}">

                                        <th scope="row" class="text-center fw-semibold text-secondary"
                                            data-curriculum-number>
                                            {{ $loop->iteration }}
                                        </th>

                                        <td class="text-truncate">{{ $curriculum->faculty }}</td>

                                        <td>
                                            <div class="fw-semibold text-truncate" style="color: var(--msu-ink-2);">
                                                {{ $curriculum->name }}
                                            </div>
                                            <div class="small text-secondary">
                                                แถว Excel {{ $curriculum->id }}
                                            </div>
                                        </td>

                                        <td class="text-truncate">{{ $curriculum->degree_level }}</td>

                                        {{-- เอกสาร ก.พ. --}}
                                        <td class="text-center">
                                            @if ($curriculum->getOcscFileUrl())
                                                <a href="{{ $curriculum->getOcscFileUrl() }}" target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="btn btn-sm btn-msu-secondary rounded-2 px-3 py-2">
                                                    <i class="bi bi-file-earmark-pdf"></i>
                                                    เปิดเอกสาร
                                                </a>
                                            @else
                                                <span class="text-secondary">ยังไม่มีเอกสาร</span>
                                            @endif
                                        </td>

                                        {{-- เอกสาร ก.ค.ศ. --}}
                                        <td class="text-center">
                                            @if ($curriculum->getOtepcFileUrl())
                                                <a href="{{ $curriculum->getOtepcFileUrl() }}" target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="btn btn-sm btn-msu-secondary rounded-2 px-3 py-2">
                                                    <i class="bi bi-file-earmark-pdf"></i>
                                                    เปิดเอกสาร
                                                </a>
                                            @else
                                                <span class="text-secondary">ยังไม่มีเอกสาร</span>
                                            @endif
                                        </td>

                                        {{-- Actions --}}
                                        @if ($isWorkspace)
                                            <td class="text-center">
                                                <div class="d-inline-flex gap-1">

                                                    <button type="button"
                                                        class="btn btn-sm btn-msu-secondary rounded-2 px-3 py-2"
                                                        title="ดูรายละเอียด" aria-label="ดูรายละเอียด">
                                                        <i class="bi bi-eye"></i>
                                                    </button>

                                                    <button type="button"
                                                        class="btn btn-sm btn-msu-secondary rounded-2 px-3 py-2"
                                                        title="แก้ไขข้อมูล" aria-label="แก้ไขข้อมูล">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>

                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach

                            </tbody>
                        </table>
                    </template>

                </div>

                {{-- Table Footer / Curriculum Pagination --}}
                <div class="card-footer bg-white border-top px-3 py-3 flex-shrink-0">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">

                        {{-- Results Range --}}
                        <p class="mb-0 small text-secondary" id="curriculumRange">
                            @if ($curriculumCount > 0)
                                แสดง 1–{{ number_format(min($curriculumCount, 10)) }}
                                จาก {{ number_format($curriculumCount) }} รายการ
                            @else
                                ไม่พบรายการ
                            @endif
                        </p>

                        {{-- Pagination --}}
                        <nav aria-label="Curriculum Pagination"
                            class="d-flex flex-wrap justify-content-center align-items-center gap-2">

                            <ul class="pagination pagination-sm mb-0 gap-1 msu-pagination" id="curriculumPagination">
                            </ul>

                            {{-- Jump to Page --}}
                            <form id="curriculumPageJumpForm" class="d-flex align-items-center gap-2">
                                <input type="number" name="page" min="1" step="1"
                                    max="{{ max(1, (int) ceil($curriculumCount / 10)) }}"
                                    class="form-control form-control-sm rounded-3 text-center"
                                    style="width: 68px; height: 34px;" placeholder="หน้า"
                                    aria-label="กระโดดไปหน้าที่ระบุ" required>

                                <span class="small text-nowrap text-secondary">
                                    / <span
                                        id="curriculumPageCount">{{ number_format(max(1, (int) ceil($curriculumCount / 10))) }}</span>
                                </span>
                            </form>

                        </nav>

                    </div>
                </div>

            </section>

        </div>
    </div>

@endsection
