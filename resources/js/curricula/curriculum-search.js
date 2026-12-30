/**
 * ปรับข้อความสำหรับใช้ค้นหาหลักสูตร (normalize)
 * ตัดวรรณยุกต์ไทยออก แต่คงสระไว้
 */
export function normalizeCurriculumSearchValue(value) {
    return String(value ?? '')
        .normalize('NFD')
        .replace(/[\u0E48-\u0E4B]/gu, '')
        .toLocaleLowerCase('th')
        .trim()
        .replace(/\s+/gu, ' ');
}

/**
 * ตรวจว่า curriculum ตรงกับคำค้นหาและ filter ที่เลือกอยู่ไหม
 */
export function matchesCurriculum(record, filters) {
    const matchesSearch =
        filters.search === '' ||
        record.searchableText.includes(filters.search);

    const matchesFaculty =
        filters.faculty === '' ||
        record.faculty === filters.faculty;

    const matchesDegreeLevel =
        filters.degreeLevel === '' ||
        record.degreeLevel === filters.degreeLevel;

    return matchesSearch && matchesFaculty && matchesDegreeLevel;
}