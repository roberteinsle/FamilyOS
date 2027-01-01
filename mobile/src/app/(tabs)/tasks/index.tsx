import { Link, Stack, useRouter } from 'expo-router';
import { SymbolView } from 'expo-symbols';
import { useState } from 'react';
import { ActivityIndicator, Alert, Pressable, RefreshControl, SectionList, StyleSheet, View } from 'react-native';

import { t } from '@/i18n';
import { ApiError, type Credentials, fetchMe, fetchMembers, fetchTasks, type Member, setTaskDone, type Task } from '@/lib/api';
import { usePush } from '@/lib/push';
import { useCredentials, useLoad, useLoadOnReturn } from '@/lib/session';
import { taskLists } from '@/lib/tasks';
import { LoadError, Message, NoFamily, refusalText, Row, Section, Txt } from '@/ui/kit';
import { assigneeNames, Check, dueText, isOverdue } from '@/ui/task-parts';
import { colors } from '@/ui/theme';

/** tasks is null for someone who is signed in, but not in a family yet. */
async function loadTasks(credentials: Credentials): Promise<{ tasks: Task[] | null; members: Member[] }> {
  const me = await fetchMe(credentials);
  if (me.family === null) {
    return { tasks: null, members: [] };
  }
  const [tasks, members] = await Promise.all([fetchTasks(credentials), fetchMembers(credentials)]);

  return { tasks, members };
}

export default function Tasks() {
  const credentials = useCredentials();
  const router = useRouter();
  const push = usePush();
  const { data, setData, error, run, refresh, refreshing } = useLoad(loadTasks);
  const [query, setQuery] = useState('');
  const [memberId, setMemberId] = useState<string | null>(null);

  useLoadOnReturn(run);

  const members = data?.members ?? [];
  const chosen = members.find((member) => member.id === memberId);
  const { open, done } = taskLists(data?.tasks ?? [], { query, memberId: chosen?.id ?? null });
  const narrowed = query !== '' || chosen !== undefined;
  const openTitle = chosen === undefined ? t('tasks.todo') : chosen.is_me ? t('tasks.todoMe') : t('tasks.todoFor', { name: chosen.name });
  const sections = [
    { title: openTitle, data: open },
    { title: t('tasks.done'), data: done },
  ].filter((section) => section.data.length > 0);

  const replace = (task: Task) => setData((current) => current && { ...current, tasks: current.tasks?.map((entry) => (entry.id === task.id ? task : entry)) ?? null });

  // The tick shows at once and is taken back if the server does not get it.
  const toggle = async (task: Task) => {
    const finish = task.completed_at === null;
    replace({ ...task, completed_at: finish ? new Date().toISOString() : null, completed_by_id: finish ? (members.find((member) => member.is_me)?.id ?? null) : null });
    try {
      replace(await setTaskDone(credentials, task.id, finish));
    } catch (caught) {
      replace(task);
      Alert.alert(task.title, caught instanceof ApiError && caught.status === 404 ? t('task.goneTitle') : refusalText(caught));
      void run();
    }
  };

  return (
    <>
      <Stack.SearchBar placeholder={t('tasks.search')} onChangeText={(event) => setQuery(event.nativeEvent.text)} onCancelButtonPress={() => setQuery('')} />
      {data !== null && data.tasks !== null && (
        <Stack.Toolbar placement="right">
          <Stack.Toolbar.Menu
            icon={chosen === undefined ? 'line.3.horizontal.decrease' : 'line.3.horizontal.decrease.circle.fill'}
            accessibilityLabel={t('tasks.show')}
            title={t('tasks.show')}>
            <Stack.Toolbar.MenuAction isOn={chosen === undefined} onPress={() => setMemberId(null)}>
              {t('tasks.all')}
            </Stack.Toolbar.MenuAction>
            {members.map((member) => (
              <Stack.Toolbar.MenuAction key={member.id} isOn={member.id === chosen?.id} onPress={() => setMemberId(member.id)}>
                {member.is_me ? t('task.me') : member.name}
              </Stack.Toolbar.MenuAction>
            ))}
          </Stack.Toolbar.Menu>
          <Stack.Toolbar.Button icon="plus" accessibilityLabel={t('task.new')} onPress={() => router.push('/tasks/edit')} />
        </Stack.Toolbar>
      )}
      <SectionList
        contentInsetAdjustmentBehavior="automatic"
        keyboardDismissMode="on-drag"
        stickySectionHeadersEnabled={false}
        contentContainerStyle={styles.list}
        sections={sections}
        keyExtractor={(task) => task.id}
        renderItem={({ item }) => <TaskRow task={item} members={members} onToggle={() => void toggle(item)} />}
        renderSectionHeader={({ section }) => (
          <Txt variant="headline" accessibilityRole="header" style={styles.header}>
            {section.title}
          </Txt>
        )}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} />}
        ListFooterComponent={
          push.state === 'ask' && data !== null && data.tasks !== null && !narrowed ? (
            <View style={styles.footer}>
              <Section>
                <Row label={t('push.askTasks')} tone="tint" onPress={() => void push.turnOn()} />
              </Section>
            </View>
          ) : undefined
        }
        ListEmptyComponent={
          data === null ? (
            error === null ? (
              <ActivityIndicator size="large" style={styles.loading} />
            ) : (
              <LoadError error={error} onRetry={() => void run()} />
            )
          ) : data.tasks === null ? (
            <NoFamily credentials={credentials} />
          ) : narrowed ? (
            <Message symbol="magnifyingglass" title={t('tasks.noMatchTitle')} text={t('tasks.noMatchText')} />
          ) : (
            <Message symbol="checkmark.circle" title={t('tasks.emptyTitle')} text={t('tasks.emptyText')} />
          )
        }
      />
    </>
  );
}

function TaskRow({ task, members, onToggle }: { task: Task; members: Member[]; onToggle: () => void }) {
  const done = task.completed_at !== null;
  const pinned = task.pinned_at !== null && !done;
  const finisher = done ? members.find((member) => member.id === task.completed_by_id) : undefined;
  const due = done ? null : dueText(task);
  const facts = [
    finisher === undefined ? assigneeNames(task, members) : finisher.is_me ? t('tasks.doneByMe') : t('tasks.doneByName', { name: finisher.name }),
    task.subtasks.length === 0 ? null : t('task.stepsDone', { done: task.subtasks.filter((subtask) => subtask.completed_at !== null).length, total: task.subtasks.length }),
  ].filter(Boolean);

  return (
    <View style={[styles.row, { backgroundColor: colors.cell }]}>
      <Check done={done} label={task.title} onPress={onToggle} />
      <Link href={{ pathname: '/tasks/[id]', params: { id: task.id } }} asChild>
        <Pressable accessibilityRole="button" accessibilityLabel={[pinned ? t('task.pinned') : null, task.title, due, ...facts].filter(Boolean).join(', ')} style={styles.open}>
          <View style={styles.text}>
            <Txt variant="headline" tone={done ? 'secondary' : 'label'} numberOfLines={3} style={done && styles.struck}>
              {task.title}
            </Txt>
            {due !== null && (
              <Txt variant="subheadline" tone={isOverdue(task) ? 'destructive' : 'secondary'}>
                {due}
              </Txt>
            )}
            <Txt variant="subheadline" tone="secondary">
              {facts.join(' · ')}
            </Txt>
          </View>
          {pinned && <SymbolView name="pin.fill" size={16} tintColor={colors.tint} />}
          <SymbolView name="chevron.right" size={14} weight="semibold" tintColor={colors.secondary} />
        </Pressable>
      </Link>
    </View>
  );
}

const styles = StyleSheet.create({
  list: { padding: 16, flexGrow: 1 },
  loading: { paddingVertical: 64 },
  header: { paddingHorizontal: 16, paddingTop: 8, paddingBottom: 10 },
  footer: { marginTop: 14 },
  row: { flexDirection: 'row', alignItems: 'center', marginBottom: 10, borderRadius: 20, borderCurve: 'continuous', paddingLeft: 4 },
  open: { flex: 1, flexDirection: 'row', alignItems: 'center', gap: 10, paddingVertical: 12, paddingRight: 16, minHeight: 64 },
  text: { flex: 1, gap: 2 },
  struck: { textDecorationLine: 'line-through' },
});
