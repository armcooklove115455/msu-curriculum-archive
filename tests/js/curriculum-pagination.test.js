import assert from 'node:assert/strict';
import test from 'node:test';

import {
    getPaginationState,
    getVisiblePageNumbers,
} from '../../resources/js/curricula/curriculum-pagination.js';

test('calculates the first page range', () => {
    assert.deepEqual(getPaginationState(1022, 1), {
        currentPage: 1,
        pageCount: 103,
        startIndex: 0,
        endIndex: 10,
        startItem: 1,
        endItem: 10,
    });
});

test('calculates a partial last page', () => {
    assert.deepEqual(getPaginationState(1022, 103), {
        currentPage: 103,
        pageCount: 103,
        startIndex: 1020,
        endIndex: 1022,
        startItem: 1021,
        endItem: 1022,
    });
});

test('keeps one page when there are no results', () => {
    assert.deepEqual(getPaginationState(0, 8), {
        currentPage: 1,
        pageCount: 1,
        startIndex: 0,
        endIndex: 0,
        startItem: 0,
        endItem: 0,
    });
});

test('clamps a requested page to the available page count', () => {
    assert.equal(getPaginationState(22, 8).currentPage, 3);
});

test('keeps the current page at the fourth position after shifting starts', () => {
    assert.deepEqual(getVisiblePageNumbers(6, 12), [3, 4, 5, 6, 7]);
});

test('moves the page window to the end near the last page', () => {
    assert.deepEqual(getVisiblePageNumbers(12, 12), [8, 9, 10, 11, 12]);
});

test('shows all pages when there are fewer than five', () => {
    assert.deepEqual(getVisiblePageNumbers(2, 3), [1, 2, 3]);
});