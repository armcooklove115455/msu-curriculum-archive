export const CURRICULUM_PAGE_SIZE = 10; //จำนวนรายการหลักสูตรที่ต้องแสดงในแต่ละหน้า

export function getPaginationState(totalItems, requestedPage, pageSize = CURRICULUM_PAGE_SIZE) {
    const itemCount = Math.max(0, Math.trunc(Number(totalItems) || 0));
    const itemsPerPage = Math.max(1, Math.trunc(Number(pageSize) || CURRICULUM_PAGE_SIZE));
    const pageCount = Math.max(1, Math.ceil(itemCount / itemsPerPage));
    const pageNumber = Math.trunc(Number(requestedPage) || 1);
    const currentPage = Math.min(Math.max(pageNumber, 1), pageCount);
    const startIndex = (currentPage - 1) * itemsPerPage;
    const endIndex = Math.min(startIndex + itemsPerPage, itemCount);

    return {
        currentPage,
        pageCount,
        startIndex,
        endIndex,
        startItem: itemCount === 0 ? 0 : startIndex + 1,
        endItem: endIndex,
    };
}

export function getVisiblePageNumbers(currentPage, pageCount) {
    const totalPages = Math.max(1, Math.trunc(Number(pageCount) || 1));
    const pageNumber = Math.min(
        Math.max(Math.trunc(Number(currentPage) || 1), 1),
        totalPages
    );
    const visiblePageCount = Math.min(5, totalPages);

    const firstVisiblePage = Math.min(
        Math.max(1, pageNumber - 3),
        totalPages - visiblePageCount + 1
    );

    return Array.from(
        { length: visiblePageCount },
        (_, index) => firstVisiblePage + index
    );
}