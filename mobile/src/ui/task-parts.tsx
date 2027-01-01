import { SymbolView } from 'expo-symbols';
import { Pressable, StyleSheet } from 'react-native';

import { language, t } from '@/i18n';
import type { Member, Task } from '@/lib/api';
import { daysUntil, fromDay, repeatUnit } from '@/lib/tasks';

import { colors } from './theme';

/** Round checkbox as in Apple's Reminders. */
export function Check({ done, label, onPress }: { done: boolean; label: string; onPress: () => void }) {
  return (
    <Pressable accessibilityRole="checkbox" accessibilityState={{ checked: done }} accessibilityLabel={label} onPress={onPress} style={styles.check}>
      <SymbolView name={done ? 'checkmark.circle.fill' : 'circle'} size={26} tintColor={done ? colors.tint : colors.secondary} />
    </Pressable>
  );
}

const memberName = (member: Member) => (member.is_me ? t('task.me') : member.name);

export function nameOf(members: Member[], id: string | null): string | null {
  const member = members.find((entry) => entry.id === id);

  return member === undefined ? null : memberName(member);
}

export const assigneeNames = (task: Task, members: Member[]) =>
  task.assignee_ids.length === 0 ? t('task.everyone') : members.filter((member) => task.assignee_ids.includes(member.id)).map(memberName).join(', ');

export const isOverdue = (task: Task) => task.due_on !== null && task.completed_at === null && daysUntil(task.due_on) < 0;

/** "Fri, Jan 1, 2027": always with the weekday, as on the website. */
export const dayText = (day: string) =>
  new Intl.DateTimeFormat(language, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' })
    .format(fromDay(day))
    // iOS writes "Fr. 1. Jan." in German, the website "Fr., 1. Jan.".
    .replace(/^([^\s\d]+\.) (?=\d+\.)/, '$1, ');

/** "every week", "every 2 days" */
export function repeatText(days: number): string {
  const { unit, count } = repeatUnit(days);

  return count === 1 ? t(unit === 'week' ? 'task.everyWeek' : 'task.everyDay') : t(unit === 'week' ? 'task.everyWeeks' : 'task.everyDays', { count });
}

/** "due Fri, Jan 1, 2027, every 2 weeks" */
export function dueText(task: Task): string | null {
  const parts = [
    task.due_on === null ? null : t(isOverdue(task) ? 'task.overdue' : 'task.dueOn', { date: dayText(task.due_on) }),
    task.repeat_days ? repeatText(task.repeat_days) : null,
  ].filter((part) => part !== null);

  return parts.length === 0 ? null : parts.join(', ');
}

const styles = StyleSheet.create({
  check: { minWidth: 48, minHeight: 48, alignItems: 'center', justifyContent: 'center' },
});
