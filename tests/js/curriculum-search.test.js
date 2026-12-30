import assert from 'node:assert/strict';
import test from 'node:test';

import {
    matchesCurriculum,
    normalizeCurriculumSearchValue,
} from '../../resources/js/curricula/curriculum-search.js';

function createCurriculumRecord(name, faculty, degreeLevel) {
    return {
        faculty: normalizeCurriculumSearchValue(faculty),
        degreeLevel: normalizeCurriculumSearchValue(degreeLevel),
        searchableText: normalizeCurriculumSearchValue(
            `${name} ${faculty} ${degreeLevel}`
        ),
    };
}

test('ignores Thai tone marks when comparing search text', () => {
    const textWithToneMark = normalizeCurriculumSearchValue('แก้ไข');
    const textWithoutToneMark = normalizeCurriculumSearchValue('แกไข');

    assert.equal(textWithToneMark, textWithoutToneMark);
});

test('preserves Thai vowel marks during normalization', () => {
    const saraI = normalizeCurriculumSearchValue('กิ');
    const saraII = normalizeCurriculumSearchValue('กี');

    assert.notEqual(saraI, saraII);
});

test('matches search, faculty, and degree filters together', () => {
    const curriculum = createCurriculumRecord(
        'หลักสูตรวิทยาศาสตรบัณฑิต',
        'คณะวิทยาศาสตร์',
        'ปริญญาตรี'
    );

    const filters = {
        search: normalizeCurriculumSearchValue('วิทยาศาสตร์'),
        faculty: normalizeCurriculumSearchValue('คณะวิทยาศาสตร์'),
        degreeLevel: normalizeCurriculumSearchValue('ปริญญาตรี'),
    };

    assert.equal(matchesCurriculum(curriculum, filters), true);
});

test('rejects a curriculum when one active filter does not match', () => {
    const curriculum = createCurriculumRecord(
        'หลักสูตรวิทยาศาสตรบัณฑิต',
        'คณะวิทยาศาสตร์',
        'ปริญญาตรี'
    );

    const filters = {
        search: normalizeCurriculumSearchValue('วิทยาศาสตร์'),
        faculty: normalizeCurriculumSearchValue('คณะศึกษาศาสตร์'),
        degreeLevel: normalizeCurriculumSearchValue('ปริญญาตรี'),
    };

    assert.equal(matchesCurriculum(curriculum, filters), false);
});