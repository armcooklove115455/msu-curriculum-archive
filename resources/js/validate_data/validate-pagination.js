import {
    getPaginationState,
    getVisiblePageNumbers,
} from '../curricula/curriculum-pagination.js';

const issuesList = document.querySelector('#validateIssuesList');

if (issuesList) {
    const items = Array.from(issuesList.querySelectorAll('[data-issue-item]'));
    const rangeElement = document.querySelector('#validateRange');
    const paginationList = document.querySelector('#validatePagination');
    const pageJumpForm = document.querySelector('#validatePageJumpForm');
    const pageJumpInput = pageJumpForm?.querySelector('[name="page"]');
    const pageCountElement = document.querySelector('#validatePageCount');

    if (rangeElement && paginationList && pageJumpForm && pageJumpInput && pageCountElement) {
        let currentPage = 1;
        const pageSize = 10;

        const renderPagination = (pagination) => {
            const { currentPage: page, pageCount } = pagination;
            const pageNumbers = getVisiblePageNumbers(page, pageCount);

            const createPageButton = (pageNumber, label, ariaLabel, disabled = false) => `
                <li class="page-item${disabled ? ' disabled' : ''}">
                    <button
                        type="button"
                        class="page-link rounded-3"
                        data-validate-page="${pageNumber}"
                        aria-label="${ariaLabel}"
                        ${disabled ? 'disabled' : ''}
                    >${label}</button>
                </li>
            `;

            const pageItems = [
                createPageButton(1, '&laquo;', 'ไปหน้าแรก', page === 1),
                createPageButton(Math.max(1, page - 1), '&lsaquo;', 'ไปหน้าก่อนหน้า', page === 1),
            ];

            if (pageNumbers[0] > 1) {
                pageItems.push(`
                    <li class="page-item disabled" aria-hidden="true">
                        <span class="page-link rounded-3">&hellip;</span>
                    </li>
                `);
            }

            pageNumbers.forEach((pageNumber) => {
                if (pageNumber === page) {
                    pageItems.push(`
                        <li class="page-item active" aria-current="page">
                            <span class="page-link rounded-3">${pageNumber}</span>
                        </li>
                    `);
                } else {
                    pageItems.push(createPageButton(pageNumber, String(pageNumber), `ไปหน้า ${pageNumber}`));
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
                createPageButton(Math.min(pageCount, page + 1), '&rsaquo;', 'ไปหน้าถัดไป', page === pageCount),
                createPageButton(pageCount, '&raquo;', 'ไปหน้าสุดท้าย', page === pageCount)
            );

            paginationList.innerHTML = pageItems.join('');
        };

        const render = () => {
            const pagination = getPaginationState(items.length, currentPage, pageSize);
            currentPage = pagination.currentPage;

            items.forEach((item, index) => {
                const isVisible = index >= pagination.startIndex && index < pagination.endIndex;
                item.hidden = !isVisible;
                item.classList.toggle('d-none', !isVisible);
                item.classList.toggle('d-flex', isVisible);
            });

            if (items.length === 0) {
                rangeElement.textContent = 'ไม่พบรายการ';
            } else {
                rangeElement.textContent = `แสดง ${pagination.startItem.toLocaleString('en-US')}–${pagination.endItem.toLocaleString('en-US')} จาก ${items.length.toLocaleString('en-US')} รายการ`;
            }

            pageJumpInput.max = String(pagination.pageCount);
            pageJumpInput.value = '';
            pageCountElement.textContent = pagination.pageCount.toLocaleString('en-US');

            renderPagination(pagination);
        };

        paginationList.addEventListener('click', (event) => {
            const button = event.target.closest('[data-validate-page]');
            if (!button || button.disabled) {
                return;
            }

            currentPage = Number(button.dataset.validatePage);
            render();
        });

        pageJumpForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const targetPage = Number(pageJumpInput.value);
            if (!Number.isInteger(targetPage) || targetPage < 1) {
                return;
            }

            currentPage = targetPage;
            render();
        });

        render();
    }
}