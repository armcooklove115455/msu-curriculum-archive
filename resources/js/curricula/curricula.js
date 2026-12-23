import {
    matchesCurriculum,
    normalizeCurriculumSearchValue,
} from './curriculum-search.js';

const filterForm = document.querySelector('#curriculumFilters');

if (filterForm) {
    const searchInput = filterForm.querySelector('[name="search"]');
    const facultySelect = filterForm.querySelector('[name="faculty"]');
    const degreeSelect = filterForm.querySelector('[name="degree"]');

    const curriculumRows = Array.from(
        document.querySelectorAll('[data-curriculum-row]')
    );

    const emptyStateRow = document.querySelector('#curriculumEmptyState');

    const resultCountElements = document.querySelectorAll(
        '[data-curriculum-result-count]'
    );

    if (searchInput && facultySelect && degreeSelect) {
        const curricula = curriculumRows.map((row) => {
            const faculty = row.dataset.faculty ?? '';
            const name = row.dataset.name ?? '';
            const degreeLevel = row.dataset.degreeLevel ?? '';

            return {
                element: row,
                faculty: normalizeCurriculumSearchValue(faculty),
                degreeLevel: normalizeCurriculumSearchValue(degreeLevel),
                searchableText: normalizeCurriculumSearchValue(
                    `${name} ${faculty} ${degreeLevel}`
                ),
            };
        });

        const updateCurriculumList = () => {
            const filters = {
                search: normalizeCurriculumSearchValue(searchInput.value),
                faculty: normalizeCurriculumSearchValue(facultySelect.value),
                degreeLevel: normalizeCurriculumSearchValue(degreeSelect.value),
            };

            let visibleCount = 0;

            curricula.forEach((curriculum) => {
                const isMatch = matchesCurriculum(curriculum, filters);

                curriculum.element.hidden = !isMatch;

                if (isMatch) {
                    visibleCount++;
                }
            });

            if (emptyStateRow) {
                emptyStateRow.hidden = visibleCount > 0;
            }

            resultCountElements.forEach((element) => {
                element.textContent = visibleCount.toLocaleString('en-US');
            });
        };

        filterForm.addEventListener('submit', (event) => {
            event.preventDefault();
        });

        searchInput.addEventListener('input', updateCurriculumList);
        facultySelect.addEventListener('change', updateCurriculumList);
        degreeSelect.addEventListener('change', updateCurriculumList);

        updateCurriculumList();
    }
}