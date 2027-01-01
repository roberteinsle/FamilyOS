import { Link, Stack, useRouter } from 'expo-router';
import { SymbolView } from 'expo-symbols';
import { useRef, useState } from 'react';
import { ActivityIndicator, Alert, Pressable, RefreshControl, SectionList, StyleSheet, View } from 'react-native';
import { GestureDetector } from 'react-native-gesture-handler';

import { t } from '@/i18n';
import { ApiError, type Credentials, fetchMe, fetchMembers, fetchTasks, type Member, setTaskDone, type Task } from '@/lib/api';
import { usePush } from '@/lib/push';
import { useCredentials, useLoad, useLoadOnReturn } from '@/lib/session';
import { mineFirst, taskLists } from '@/lib/tasks';
import { LoadError, Message, NoFamily, refusalText, Row, Section, Txt } from '@/ui/kit';
import { Choices, Swiped, useSwipe } from '@/ui/swipe';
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

  const list = useRef<SectionList<Task>>(null);
  const top = useRef<number | null>(null);
  const place = useRef(0);

  useLoadOnReturn(run);

  // The whole family first, then me and the others by name, as on the website: the order for swiping.
  const members = [...(data?.members ?? [])].sort((a, b) => Number(b.is_me) - Number(a.is_me) || a.name.localeCompare(b.name));
  const me = members.find((member) => member.is_me);
  const chosen = members.find((member) => member.id === memberId);
  const { open, done } = taskLists(data?.tasks ?? [], { query, memberId: chosen?.id ?? null });
  const narrowed = query !== '' || chosen !== undefined;
  const parts = chosen === undefined && me !== undefined && members.length > 1 ? mineFirst(open, me.id) : null;
  const openSections =
    parts === null
      ? [{ title: chosen === undefined ? t('tasks.todo') : chosen.is_me ? t('tasks.todoMe') : t('tasks.todoFor', { name: chosen.name }), data: open }]
      : [
          { title: t('tasks.mine'), data: parts.mine },
          { title: t('tasks.others'), data: parts.others },
        ];
  const sections = [
    ...openSections,
    { title: t('tasks.done'), data: done },
  ].filter((section) => section.data.length > 0);

  const choices = [{ key: 'all', label: t('tasks.everybody') }, ...members.map((member) => ({ key: member.id, label: member.is_me ? t('task.me') : member.name }))];
  const selected = chosen === undefined ? 0 : members.indexOf(chosen) + 1;
  const select = (index: number) => {
    setMemberId(index === 0 ? null : (members[index - 1]?.id ?? null));
    if (top.current !== null && place.current > top.current) {
      list.current?.getScrollResponder()?.scrollTo({ y: top.current, animated: false });
    }
  };
  const { gesture, x } = useSwipe(selected, choices.length, select);

  const replace = (task: Task) => setData((current) => current && { ...current, tasks: current.tasks?.map((entry) => (entry.id === task.id ? task : entry)) ?? null });

  // The tick shows at once and is taken back if the server does not get it.
  const toggle = async (task: Task) => {
    const finish = task.completed_at === null;
    replace({ ...task, completed_at: finish ? new Date().toISOString() : null, completed_by_id: finish ? (members.find((member) => member.is_me)?.id ?? null) : null });
    try {
      replace(await setTaskDone(credentials, task.id, finish));
      // The server adds the next task of a repeating one, or takes it back.
      if (task.repeat_days) {
        void run();
      }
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
          <Stack.Toolbar.Button icon="plus" accessibilityLabel={t('task.new')} onPress={() => router.push('/tasks/edit')} />
        </Stack.Toolbar>
      )}
      <GestureDetector gesture={gesture}>
        {/* The list alone as the child got no swipes on iOS. As its first child it still collapses the large title. */}
        <View collapsable={false} style={styles.fill}>
          <SectionList
            ref={list}
            // The first report is the place where the list rests below the large title.
            onScroll={({ nativeEvent }) => {
              place.current = nativeEvent.contentOffset.y;
              top.current ??= place.current;
            }}
            scrollEventThrottle={16}
            // That place is negative; without this a jump there ends at 0, below the title bar.
            scrollToOverflowEnabled
            contentInsetAdjustmentBehavior="automatic"
            keyboardDismissMode="on-drag"
            stickySectionHeadersEnabled={false}
            contentContainerStyle={styles.list}
            sections={sections}
            keyExtractor={(task) => task.id}
            ListHeaderComponent={members.length > 1 ? <Choices choices={choices} selected={selected} onSelect={select} label={t('tasks.show')} /> : undefined}
            renderItem={({ item }) => (
              <Swiped x={x}>
                <TaskRow task={item} members={members} onToggle={() => void toggle(item)} />
              </Swiped>
            )}
            renderSectionHeader={({ section }) => (
              <Swiped x={x}>
                <Txt variant="headline" accessibilityRole="header" style={styles.header}>
                  {section.title}
                </Txt>
              </Swiped>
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
              ) : query !== '' ? (
                <Message symbol="magnifyingglass" title={t('tasks.noMatchTitle')} text={t('tasks.noMatchText')} />
              ) : (
                <Message symbol="checkmark.circle" title={t('tasks.emptyTitle')} text={t('tasks.emptyText')} />
              )
            }
          />
        </View>
      </GestureDetector>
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
  fill: { flex: 1 },
  list: { padding: 16, flexGrow: 1 },
  loading: { paddingVertical: 64 },
  header: { paddingHorizontal: 16, paddingTop: 8, paddingBottom: 10 },
  footer: { marginTop: 14 },
  row: { flexDirection: 'row', alignItems: 'center', marginBottom: 10, borderRadius: 20, borderCurve: 'continuous', paddingLeft: 4 },
  open: { flex: 1, flexDirection: 'row', alignItems: 'center', gap: 10, paddingVertical: 12, paddingRight: 16, minHeight: 64 },
  text: { flex: 1, gap: 2 },
  struck: { textDecorationLine: 'line-through' },
});
