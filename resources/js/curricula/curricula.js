import {
    matchesCurriculum,
    normalizeCurriculumSearchValue,
} from './curriculum-search.js';

import {
    getPaginationState,
    getVisiblePageNumbers,
} from './curriculum-pagination.js';

const filterForm = document.querySelector('#curriculumFilters');

if (filterForm) {
    const searchInput = filterForm.querySelector('[name="search"]');
    const facultySelect = filterForm.querySelector('[name="faculty"]');
    const degreeSelect = filterForm.querySelector('[name="degree"]');

    const tableBody = document.querySelector('#curriculumTableBody');
    const rowsTemplate = document.querySelector('#curriculumRowsTemplate');
    const emptyStateRow = document.querySelector('#curriculumEmptyState');

    const resultCountElements = document.querySelectorAll(
        '[data-curriculum-result-count]'
    );

    const curriculumRange = document.querySelector('#curriculumRange');
    const paginationList = document.querySelector('#curriculumPagination');

    const pageJumpForm = document.querySelector('#curriculumPageJumpForm');
    const pageJumpInput = pageJumpForm?.querySelector('[name="page"]');
    const pageCountElement = document.querySelector('#curriculumPageCount');

    if (
        searchInput &&
        facultySelect &&
        degreeSelect &&
        tableBody &&
        rowsTemplate &&
        emptyStateRow &&
        curriculumRange &&
        paginationList &&
        pageJumpForm &&
        pageJumpInput &&
        pageCountElement
    ) {
        let currentPage = 1;

        const pageSize = 10;

        const curriculumRows = Array.from(
            rowsTemplate.content.querySelectorAll('[data-curriculum-row]')
        );

        const curricula = curriculumRows.map((row) => {
            const faculty = row.dataset.faculty ?? '';
            const name = row.dataset.name ?? '';
            const degreeLevel = row.dataset.degreeLevel ?? '';

            return {
                element: row,
                numberElement: row.querySelector('[data-curriculum-number]'),
                faculty: normalizeCurriculumSearchValue(faculty),
                degreeLevel: normalizeCurriculumSearchValue(degreeLevel),
                searchableText: normalizeCurriculumSearchValue(
                    `${name} ${faculty} ${degreeLevel}`
                ),
            };
        });

        const renderPagination = (pagination) => {
            const { currentPage, pageCount } = pagination;
            const pageNumbers = getVisiblePageNumbers(
                currentPage,
                pageCount
            );

            const createPageButton = (
                pageNumber,
                label,
                ariaLabel,
                disabled = false
            ) => `
                <li class="page-item${disabled ? ' disabled' : ''}">
                    <button
                        type="button"
                        class="page-link rounded-3"
                        data-curriculum-page="${pageNumber}"
                        aria-label="${ariaLabel}"
                        ${disabled ? 'disabled' : ''}
                    >${label}</button>
                </li>
            `;

            const pageItems = [
                createPageButton(1, '&laquo;', 'ไปหน้าแรก', currentPage === 1),
                createPageButton(
                    Math.max(1, currentPage - 1),
                    '&lsaquo;',
                    'ไปหน้าก่อนหน้า',
                    currentPage === 1
                ),
            ];

            if (pageNumbers[0] > 1) {
                pageItems.push(`
                    <li class="page-item disabled" aria-hidden="true">
                        <span class="page-link rounded-3">&hellip;</span>
                    </li>
                `);
            }

            pageNumbers.forEach((pageNumber) => {
                if (pageNumber === currentPage) {
                    pageItems.push(`
                        <li class="page-item active" aria-current="page">
                            <span class="page-link rounded-3">${pageNumber}</span>
                        </li>
                    `);
                } else {
                    pageItems.push(
                        createPageButton(
                            pageNumber,
                            String(pageNumber),
                            `ไปหน้า ${pageNumber}`
                        )
                    );
                }
            });

            if (pageNumbers[pageNumbers.length - 1] < pageCount) {
                pageItems.push(`
                    <li class="page-item disabled" aria-hidden="true">
                        <span class="page-link rounded-3">&hellip;</span>
                    </li>
                `);
            }

            pageItems.push(
                createPageButton(
                    Math.min(pageCount, currentPage + 1),
                    '&rsaquo;',
                    'ไปหน้าถัดไป',
                    currentPage === pageCount
                ),
                createPageButton(
                    pageCount,
                    '&raquo;',
                    'ไปหน้าสุดท้าย',
                    currentPage === pageCount
                )
            );

            paginationList.innerHTML = pageItems.join('');

            pageJumpInput.max = String(pageCount);
            pageCountElement.textContent = pageCount.toLocaleString('en-US');
        };

        const updateCurriculumList = () => {
            const filters = {
                search: normalizeCurriculumSearchValue(searchInput.value),
                faculty: normalizeCurriculumSearchValue(facultySelect.value),
                degreeLevel: normalizeCurriculumSearchValue(degreeSelect.value),
            };

            const filteredCurricula = curricula.filter((curriculum) =>
                matchesCurriculum(curriculum, filters)
            );

            const pagination = getPaginationState(
                filteredCurricula.length,
                currentPage,
                pageSize
            );

            currentPage = pagination.currentPage;

            const visibleCurricula = filteredCurricula.slice(
                pagination.startIndex,
                pagination.endIndex
            );

            if (visibleCurricula.length > 0) {
                visibleCurricula.forEach((curriculum, index) => {
                    if (curriculum.numberElement) {
                        curriculum.numberElement.textContent = (
                            pagination.startItem + index
                        ).toLocaleString('en-US');
                    }
                });

                tableBody.replaceChildren(
                    ...visibleCurricula.map((curriculum) => curriculum.element)
                );
            } else {
                emptyStateRow.hidden = false;
                tableBody.replaceChildren(emptyStateRow);
            }

            emptyStateRow.hidden = visibleCurricula.length > 0;

            resultCountElements.forEach((element) => {
                element.textContent = filteredCurricula.length.toLocaleString('en-US');
            });

            curriculumRange.textContent = filteredCurricula.length > 0
                ? `แสดง ${pagination.startItem.toLocaleString('en-US')}–${pagination.endItem.toLocaleString('en-US')} จาก ${filteredCurricula.length.toLocaleString('en-US')} รายการ`
                : 'ไม่พบรายการ';

            renderPagination(pagination);
        };

        const resetPageAndUpdateList = () => {
            currentPage = 1;
            pageJumpInput.value = '';

            updateCurriculumList();
        };

        filterForm.addEventListener('submit', (event) => {
            event.preventDefault();
        });

        searchInput.addEventListener('input', resetPageAndUpdateList);
        facultySelect.addEventListener('change', resetPageAndUpdateList);
        degreeSelect.addEventListener('change', resetPageAndUpdateList);

        paginationList.addEventListener('click', (event) => {
            const pageButton = event.target.closest('[data-curriculum-page]');

            if (!pageButton || pageButton.disabled) {
                return;
            }

            currentPage = Number(pageButton.dataset.curriculumPage);

            updateCurriculumList();
        });

        pageJumpForm.addEventListener('submit', (event) => {
            event.preventDefault();

            const requestedPage = Number(pageJumpInput.value);
            const maximumPage = Number(pageJumpInput.max);

            if (
                !Number.isInteger(requestedPage) ||
                requestedPage < 1 ||
                requestedPage > maximumPage
            ) {
                return;
            }

            currentPage = requestedPage;
            pageJumpInput.value = '';

            updateCurriculumList();
        });

        updateCurriculumList();
    }
}