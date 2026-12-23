@extends('layouts.app')

@section('title', 'คลังหลักสูตร')

@section('content')

    <div class="container-fluid px-4 py-4 vh-100 d-flex flex-column">

        <div class="d-flex flex-column gap-3 flex-grow-1 overflow-hidden">

            {{-- Header Bar --}}
            <header class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">

                {{-- Heading section --}}
                <div class="d-flex flex-column gap-2">
                    <h1 class="h3 fw-bold mb-0">คลังหลักสูตร</h1>
                    <p class="mb-0" style="color: var(--msu-muted);">
                        ค้นหาและจัดการข้อมูลหลักสูตร พร้อมตรวจสอบเอกสารรับรองที่เกี่ยวข้อง
                    </p>
                </div>

                {{-- Add Curriculum Button --}}
                <button type="button" class="btn btn-msu-primary fw-semibold rounded-3 px-4 py-2 shadow-sm">
                    <i class="bi bi-plus-lg me-1"></i> เพิ่มหลักสูตรใหม่
                </button>

            </header>

            {{-- Search & Filter Bar --}}
            <section class="card border rounded-3">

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
            <section class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-1 px-1">
                <h6 class="mb-0 fw-bold" style="color: var(--msu-text-bold);" aria-live="polite" aria-atomic="true">
                    พบ <span data-curriculum-result-count>{{ number_format($curriculumCount) }}</span> หลักสูตร
                </h6>

                <p class="mb-0 small" style="color: var(--msu-muted);">
                    เลือกหลักสูตรเพื่อดูข้อมูลและเอกสารรับรอง ก.พ. / ก.ค.ศ.
                </p>
            </section>

            {{-- Curriculum Table --}}
            <section class="card border shadow-sm rounded-4 overflow-hidden flex-grow-1">

                <div class="overflow-auto flex-grow-1 curriculum-table-scroll" style="background-color: #eeeded">
                    <table class="table table-hover align-middle text-nowrap mb-0 curriculum-table">

                        <colgroup>
                            <col style="width: 6%;"> {{-- ลำดับ --}}
                            <col style="width: 18%;"> {{-- คณะ/หน่วยงาน --}}
                            <col style="width: 40%;"> {{-- หลักสูตร-สาขาวิชา --}}
                            <col style="width: 8%;"> {{-- ระดับ --}}
                            <col style="width: 10%;"> {{-- เอกสาร ก.พ. --}}
                            <col style="width: 10%;"> {{-- เอกสาร ก.ค.ศ. --}}
                            <col style="width: 8%;"> {{-- จัดการ --}}
                        </colgroup>

                        <thead class="table-light">
                            <tr>
                                <th scope="col" class="text-center position-sticky top-0 bg-body-tertiary z-1">ลำดับ</th>
                                <th scope="col" class="position-sticky top-0 bg-body-tertiary z-1">คณะ/หน่วยงาน</th>
                                <th scope="col" class="position-sticky top-0 bg-body-tertiary z-1">หลักสูตร-สาขาวิชา</th>
                                <th scope="col" class="position-sticky top-0 bg-body-tertiary z-1">ระดับ</th>
                                <th scope="col" class="text-center position-sticky top-0 bg-body-tertiary z-1">เอกสาร ก.พ.
                                </th>
                                <th scope="col" class="text-center position-sticky top-0 bg-body-tertiary z-1">เอกสาร ก.ค.ศ.
                                </th>
                                <th scope="col" class="text-center position-sticky top-0 bg-body-tertiary z-1">จัดการ</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach ($curricula as $curriculum)
                                <tr data-curriculum-row data-faculty="{{ $curriculum->faculty }}"
                                    data-name="{{ $curriculum->name }}" data-degree-level="{{ $curriculum->degree_level }}">
                                    <th scope="row" class="text-center fw-semibold text-secondary">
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
                                            <a href="{{ $curriculum->getOcscFileUrl() }}" target="_blank" rel="noopener noreferrer"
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
                                            <a href="{{ $curriculum->getOtepcFileUrl() }}" target="_blank" rel="noopener noreferrer"
                                                class="btn btn-sm btn-msu-secondary rounded-2 px-3 py-2">
                                                <i class="bi bi-file-earmark-pdf"></i>
                                                เปิดเอกสาร
                                            </a>
                                        @else
                                            <span class="text-secondary">ยังไม่มีเอกสาร</span>
                                        @endif
                                    </td>

                                    {{-- Actions --}}
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">

                                            <button type="button" class="btn btn-sm btn-msu-secondary rounded-2 px-3 py-2"
                                                title="ดูรายละเอียด" aria-label="ดูรายละเอียด">
                                                <i class="bi bi-eye"></i>
                                            </button>

                                            <button type="button" class="btn btn-sm btn-msu-secondary rounded-2 px-3 py-2"
                                                title="แก้ไขข้อมูล" aria-label="แก้ไขข้อมูล">
                                                <i class="bi bi-pencil"></i>
                                            </button>

                                        </div>
                                    </td>
                                </tr>
                            @endforeach

                            {{-- Empty State --}}
                            <tr id="curriculumEmptyState" hidden>
                                <td colspan="7" class="text-center text-secondary py-5">
                                    <i class="bi bi-search fs-3 d-block mb-2"></i>
                                    ไม่พบหลักสูตรที่ตรงกับเงื่อนไข
                                </td>
                            </tr>

                        </tbody>
                    </table>
                </div>

                {{-- Table Footer / Curriculum Pagination --}}
                <div class="card-footer bg-white border-top px-3 py-3">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">

                        {{-- Results Count --}}
                        <p class="mb-0 small text-secondary">
                            พบ <span data-curriculum-result-count>{{ number_format($curriculumCount) }}</span>
                            รายการที่ตรงกับเงื่อนไข
                        </p>

                        {{-- Pagination (Phase 4) --}}
                        <nav aria-label="Curriculum Pagination"
                            class="d-flex flex-wrap justify-content-center align-items-center gap-2">

                            <ul class="pagination pagination-sm mb-0 gap-1 msu-pagination">
                                <li class="page-item disabled">
                                    <a class="page-link rounded-3" href="#" aria-label="ไปหน้าแรก" tabindex="-1">&laquo;</a>
                                </li>
                                <li class="page-item disabled">
                                    <a class="page-link rounded-3" href="#" aria-label="หน้าก่อนหน้า"
                                        tabindex="-1">&lsaquo;</a>
                                </li>
                                <li class="page-item active" aria-current="page">
                                    <span class="page-link rounded-3">1</span>
                                </li>
                                <li class="page-item"><a class="page-link rounded-3" href="#">2</a></li>
                                <li class="page-item"><a class="page-link rounded-3" href="#">3</a></li>
                                <li class="page-item"><a class="page-link rounded-3" href="#">4</a></li>
                                <li class="page-item"><a class="page-link rounded-3" href="#">5</a></li>
                            </ul>

                            <span class="small px-1 text-secondary">&hellip;</span>

                            <form action="" method="GET" class="d-flex align-items-center gap-2">
                                <input type="number" name="page" min="1" max="103"
                                    class="form-control form-control-sm rounded-3 text-center"
                                    style="width: 68px; height: 34px;" placeholder="หน้า" aria-label="กระโดดไปหน้าที่ระบุ">
                                <span class="small text-nowrap text-secondary">/ 103</span>
                            </form>

                            <ul class="pagination pagination-sm mb-0 gap-1 msu-pagination">
                                <li class="page-item">
                                    <a class="page-link rounded-3" href="#" aria-label="หน้าถัดไป">&rsaquo;</a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link rounded-3" href="#" aria-label="ไปหน้าสุดท้าย">&raquo;</a>
                                </li>
                            </ul>

                        </nav>

                    </div>
                </div>

            </section>

        </div>
    </div>

@endsection