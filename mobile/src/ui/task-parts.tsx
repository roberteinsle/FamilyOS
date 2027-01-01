import { SymbolView } from 'expo-symbols';
import { Pressable, StyleSheet } from 'react-native';

import { language, t } from '@/i18n';
import type { Member, Task } from '@/lib/api';
import { daysUntil, fromDay } from '@/lib/tasks';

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

/** "today", "tomorrow" or the date. */
export function dayText(day: string): string {
  const days = daysUntil(day);

  return days === 0
    ? t('task.today')
    : days === 1
      ? t('task.tomorrow')
      : new Intl.DateTimeFormat(language, { day: 'numeric', month: 'short', year: 'numeric' }).format(fromDay(day));
}

export function dueText(task: Task): string | null {
  return task.due_on === null ? null : t(isOverdue(task) ? 'task.overdue' : 'task.dueOn', { date: dayText(task.due_on) });
}

const styles = StyleSheet.create({
  check: { minWidth: 48, minHeight: 48, alignItems: 'center', justifyContent: 'center' },
});
