import type { Member, Task } from '../api';
import { daysUntil, mayChange, mineFirst, noteParts, repeatDays, repeatUnit, stepChanges, taskLists, toDay } from '../tasks';

const task = (id: string, more: Partial<Task> = {}): Task => ({
  id, title: id, notes: null, due_on: null, assignee_ids: [], pinned_at: null, subtasks: [], images: [], created_by_id: 'erika', completed_at: null, completed_by_id: null, ...more,
});
const member = (id: string, role: Member['role']): Member => ({ id, name: id, role, is_me: false });
const now = new Date('2027-01-05T12:00:00Z');

test('shows what a member has to do, including tasks for everyone', () => {
  const tasks = [task('all'), task('max', { assignee_ids: ['max'] }), task('both', { assignee_ids: ['erika', 'max'] }), task('erika', { assignee_ids: ['erika'] })];
  expect(taskLists(tasks, { memberId: 'max', now }).open.map(({ id }) => id)).toEqual(['all', 'max', 'both']);
  expect(taskLists(tasks, { now }).open).toHaveLength(4);
});

test('shows my tasks before those of the others', () => {
  const tasks = [task('max', { assignee_ids: ['max'] }), task('all'), task('both', { assignee_ids: ['erika', 'max'] })];
  const { mine, others } = mineFirst(tasks, 'erika');
  expect([mine.map(({ id }) => id), others.map(({ id }) => id)]).toEqual([['all', 'both'], ['max']]);
});

test('searches title, note and steps', () => {
  const tasks = [task('1', { title: 'Müll rausbringen' }), task('2', { notes: 'Den Müll auch' }), task('3', { subtasks: [{ id: 's', title: 'Mull', completed_at: null }] }), task('4')];
  expect(taskLists(tasks, { query: 'mull', now }).open.map(({ id }) => id)).toEqual(['1', '2', '3']);
});

test('keeps finished tasks for a week, latest first', () => {
  const tasks = [task('old', { completed_at: '2026-12-20T10:00:00Z' }), task('first', { completed_at: '2027-01-02T10:00:00Z' }), task('last', { completed_at: '2027-01-05T10:00:00Z' })];
  expect(taskLists(tasks, { now })).toMatchObject({ open: [], done: [{ id: 'last' }, { id: 'first' }] });
});

test('lets parents and the creator change a task', () => {
  expect(mayChange(task('1'), member('erika', 'child'))).toBe(true);
  expect(mayChange(task('1'), member('max', 'child'))).toBe(false);
  expect(mayChange(task('1'), member('jo', 'parent'))).toBe(true);
});

test('counts days on the calendar of the phone', () => {
  const evening = new Date(2027, 2, 27, 23, 59);
  expect(toDay(evening)).toBe('2027-03-27');
  // The night when the clocks change has 23 hours.
  expect([daysUntil('2027-03-26', evening), daysUntil('2027-03-27', evening), daysUntil('2027-03-29', evening)]).toEqual([-1, 0, 2]);
});

test('names full weeks as weeks and takes 1 to 365 days', () => {
  expect([1, 2, 7, 14, 30].map(repeatUnit)).toEqual([
    { unit: 'day', count: 1 }, { unit: 'day', count: 2 }, { unit: 'week', count: 1 }, { unit: 'week', count: 2 }, { unit: 'day', count: 30 },
  ]);
  expect(['10', ' 365 ', '0', '366', '-3', '1.5', ''].map(repeatDays)).toEqual([10, 365, null, null, null, null, null]);
});

test('finds only web links in notes', () => {
  expect(noteParts('Siehe https://example.com/a?b=1. Danke')).toEqual([
    { text: 'Siehe ', url: false },
    { text: 'https://example.com/a?b=1', url: true },
    { text: '. Danke', url: false },
  ]);
  expect(noteParts('javascript:alert(1) familyos://x').some((part) => part.url)).toBe(false);
});

test('sends only the steps that changed', () => {
  const before = [{ id: 'a', title: 'A' }, { id: 'b', title: 'B' }, { id: 'c', title: 'C' }];
  expect(stepChanges(before, [{ id: 'a', title: ' A ' }, { id: 'b', title: 'B2' }, { id: 'c', title: ' ' }, { id: 'd', title: 'D' }, { id: 'e', title: '' }])).toEqual({
    added: [{ id: 'd', title: 'D' }],
    renamed: [{ id: 'b', title: 'B2' }],
    removed: [{ id: 'c', title: 'C' }],
  });
});
