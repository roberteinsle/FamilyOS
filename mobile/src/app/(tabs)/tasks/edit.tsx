import DateTimePicker from '@react-native-community/datetimepicker';
import { randomUUID } from 'expo-crypto';
import { Stack, useLocalSearchParams, useRouter } from 'expo-router';
import { SymbolView } from 'expo-symbols';
import { useCallback, useEffect, useState } from 'react';
import { ActionSheetIOS, ActivityIndicator, Alert, Pressable, StyleSheet, Switch, TextInput, type TextInputProps, View } from 'react-native';

import { language, t } from '@/i18n';
import { addSubtask, ApiError, createTask, type Credentials, deleteSubtask, fetchMembers, fetchTask, type Member, renameSubtask, type Task, updateTask } from '@/lib/api';
import { useCredentials, useLoad } from '@/lib/session';
import { fromDay, REPEAT_PRESETS, repeatDays, type Step, stepChanges, toDay } from '@/lib/tasks';
import { ErrorText, LoadError, Message, Page, refusalText, Section, styles as kit, Txt } from '@/ui/kit';
import { repeatText } from '@/ui/task-parts';
import { colors, type } from '@/ui/theme';

/** Sheet for a new task, or with ?id= for an existing one. */
export default function EditTask() {
  const { id } = useLocalSearchParams<{ id?: string }>();
  const router = useRouter();
  const load = useCallback(
    async (c: Credentials) => {
      const [task, members] = await Promise.all([id === undefined ? null : fetchTask(c, id), fetchMembers(c)]);

      return { task, members };
    },
    [id],
  );
  const { data, error, run } = useLoad(load);

  useEffect(() => {
    void run();
  }, [run]);

  return (
    <>
      <Stack.Screen options={{ title: t(id === undefined ? 'task.new' : 'task.edit') }} />
      {data !== null ? (
        <Form task={data.task} members={data.members} />
      ) : (
        <>
          <Stack.Toolbar placement="left">
            <Stack.Toolbar.Button onPress={() => router.back()}>{t('common.cancel')}</Stack.Toolbar.Button>
          </Stack.Toolbar>
          <Page>
            {error === null ? (
              <ActivityIndicator size="large" style={kit.message} />
            ) : error instanceof ApiError && error.status === 404 ? (
              <Message symbol="trash" title={t('task.goneTitle')} text={t('task.goneText')} />
            ) : (
              <LoadError error={error} onRetry={() => void run()} />
            )}
          </Page>
        </>
      )}
    </>
  );
}

function Form({ task, members }: { task: Task | null; members: Member[] }) {
  const credentials = useCredentials();
  const router = useRouter();
  const [newId] = useState(() => randomUUID());
  const [title, setTitle] = useState(task?.title ?? '');
  const [notes, setNotes] = useState(task?.notes ?? '');
  const [dueOn, setDueOn] = useState(task?.due_on ?? null);
  const [repeat, setRepeat] = useState(task?.repeat_days ?? null);
  const [assignees, setAssignees] = useState(task?.assignee_ids ?? []);
  const [pinned, setPinned] = useState(task !== null && task.pinned_at !== null);
  const [steps, setSteps] = useState<Step[]>(() => task?.subtasks.map((subtask) => ({ id: subtask.id, title: subtask.title })) ?? []);
  const [dirty, setDirty] = useState(false);
  const [saving, setSaving] = useState(false);
  const [problem, setProblem] = useState<string | null>(null);
  const titleMissing = problem !== null && title.trim() === '';

  const edit =
    <T,>(set: (value: T) => void) =>
    (value: T) => {
      setDirty(true);
      set(value);
    };

  const save = async () => {
    if (title.trim() === '') {
      setProblem(t('task.titleMissing'));
      return;
    }
    setSaving(true);
    setProblem(null);
    const input = { title: title.trim(), notes: notes.trim() === '' ? null : notes.trim(), due_on: dueOn, repeat_days: repeat, assignee_ids: assignees, pinned };
    try {
      if (task === null) {
        await createTask(credentials, { ...input, id: newId, subtasks: stepChanges([], steps).added });
      } else {
        await updateTask(credentials, task.id, input);
        const { added, renamed, removed } = stepChanges(task.subtasks, steps);
        // One after the other: the server numbers new steps in the order they arrive.
        for (const step of removed) {
          await deleteSubtask(credentials, task.id, step.id).catch(ignoreGone);
        }
        for (const step of renamed) {
          await renameSubtask(credentials, task.id, step).catch(ignoreGone);
        }
        for (const step of added) {
          await addSubtask(credentials, task.id, step);
        }
      }
      router.back();
    } catch (caught) {
      setProblem(refusalText(caught));
      setSaving(false);
    }
  };

  const cancel = () =>
    dirty
      ? Alert.alert(t('task.discardTitle'), t('task.discardText'), [
          { text: t('common.cancel'), style: 'cancel' },
          { text: t('task.discard'), style: 'destructive', onPress: () => router.back() },
        ])
      : router.back();

  const askDays = () =>
    Alert.prompt(
      t('task.repeatDays'),
      t('task.repeatDaysHint'),
      [
        { text: t('common.cancel'), style: 'cancel' },
        {
          text: t('common.done'),
          onPress: (text?: string) => {
            const days = repeatDays(text ?? '');
            if (days === null) {
              Alert.alert(t('task.repeatDays'), t('task.repeatDaysHint'));
            } else {
              edit(setRepeat)(days);
            }
          },
        },
      ],
      'plain-text',
      repeat === null ? '' : String(repeat),
      'number-pad',
    );

  const chooseRepeat = () => {
    const options = [t('task.repeatNever'), ...REPEAT_PRESETS.map(repeatText), t('task.repeatOwn'), t('common.cancel')];
    ActionSheetIOS.showActionSheetWithOptions({ title: t('task.repeat'), options, cancelButtonIndex: options.length - 1 }, (index) => {
      if (index === 0) {
        edit(setRepeat)(null);
      } else if (index <= REPEAT_PRESETS.length) {
        edit(setRepeat)(REPEAT_PRESETS[index - 1]);
      } else if (index === REPEAT_PRESETS.length + 1) {
        askDays();
      }
    });
  };

  const toggleAssignee = (id: string) => edit(setAssignees)(assignees.includes(id) ? assignees.filter((entry) => entry !== id) : [...assignees, id]);

  return (
    <>
      {/* A swipe must not throw away what was typed. */}
      <Stack.Screen options={{ gestureEnabled: !dirty && !saving }} />
      <Stack.Toolbar placement="left">
        <Stack.Toolbar.Button disabled={saving} onPress={cancel}>
          {t('common.cancel')}
        </Stack.Toolbar.Button>
      </Stack.Toolbar>
      <Stack.Toolbar placement="right">
        <Stack.Toolbar.Button variant="done" disabled={saving} onPress={() => void save()}>
          {t('common.save')}
        </Stack.Toolbar.Button>
      </Stack.Toolbar>
      <Page>
        {problem !== null && !titleMissing && <ErrorText>{problem}</ErrorText>}
        <Section header={t('task.title')} footer={titleMissing ? <ErrorText>{t('task.titleMissing')}</ErrorText> : undefined}>
          <Field label={t('task.title')} placeholder={t('task.titleHint')} value={title} onChangeText={edit(setTitle)} maxLength={200} autoFocus={task === null} returnKeyType="done" />
        </Section>

        <Section header={t('task.for')}>
          <Choice label={t('task.everyone')} chosen={assignees.length === 0} onPress={() => edit(setAssignees)([])} />
          {members.map((member) => (
            <Choice key={member.id} label={member.is_me ? t('task.me') : member.name} chosen={assignees.includes(member.id)} onPress={() => toggleAssignee(member.id)} />
          ))}
        </Section>

        <Section>
          <Toggle label={t('task.hasDue')} value={dueOn !== null} onChange={(on) => edit(setDueOn)(on ? toDay(new Date()) : null)} />
          {dueOn !== null && (
            <View style={kit.row}>
              <Txt style={kit.grow}>{t('task.due')}</Txt>
              <DateTimePicker
                mode="date"
                display="compact"
                locale={language}
                value={fromDay(dueOn)}
                accessibilityLabel={t('task.due')}
                onValueChange={(_, date) => edit(setDueOn)(toDay(date))}
              />
            </View>
          )}
          <Pressable
            accessibilityRole="button"
            accessibilityLabel={`${t('task.repeat')}, ${repeat === null ? t('task.repeatNever') : repeatText(repeat)}`}
            onPress={chooseRepeat}
            style={kit.row}>
            <Txt style={kit.grow}>{t('task.repeat')}</Txt>
            <Txt tone="secondary">{repeat === null ? t('task.repeatNever') : repeatText(repeat)}</Txt>
            <SymbolView name="chevron.up.chevron.down" size={14} tintColor={colors.secondary} />
          </Pressable>
          <Toggle label={t('task.pin')} value={pinned} onChange={edit(setPinned)} />
        </Section>

        <Section header={t('task.note')}>
          <Field label={t('task.note')} placeholder={t('task.noteHint')} value={notes} onChangeText={edit(setNotes)} maxLength={2000} multiline style={styles.note} />
        </Section>

        <Section header={t('task.steps')}>
          {steps.map((step, index) => (
            <View key={step.id} style={styles.step}>
              <Field
                label={`${t('task.stepHint')} ${index + 1}`}
                placeholder={t('task.stepHint')}
                value={step.title}
                onChangeText={(text) => edit(setSteps)(steps.map((entry) => (entry.id === step.id ? { ...entry, title: text } : entry)))}
                maxLength={200}
                autoFocus={step.title === ''}
                returnKeyType="done"
                style={kit.grow}
              />
              <Pressable
                accessibilityRole="button"
                accessibilityLabel={t('task.removeStep', { title: step.title })}
                onPress={() => edit(setSteps)(steps.filter((entry) => entry.id !== step.id))}
                style={styles.remove}>
                <SymbolView name="minus.circle.fill" size={22} tintColor={colors.destructive} />
              </Pressable>
            </View>
          ))}
          <Pressable accessibilityRole="button" onPress={() => edit(setSteps)([...steps, { id: randomUUID(), title: '' }])} style={kit.row}>
            <SymbolView name="plus.circle.fill" size={22} tintColor={colors.tint} />
            <Txt tone="tint">{t('task.addStep')}</Txt>
          </Pressable>
        </Section>
      </Page>
    </>
  );
}

/** Someone else removed the step in the meantime. */
function ignoreGone(error: unknown) {
  if (!(error instanceof ApiError && error.status === 404)) {
    throw error;
  }
}

function Field({ label, style, ...props }: TextInputProps & { label: string }) {
  return <TextInput accessibilityLabel={label} placeholderTextColor={colors.secondary} {...props} style={[styles.field, { color: colors.label }, style]} />;
}

function Choice({ label, chosen, onPress }: { label: string; chosen: boolean; onPress: () => void }) {
  return (
    <Pressable accessibilityRole="checkbox" accessibilityState={{ checked: chosen }} accessibilityLabel={label} onPress={onPress} style={kit.row}>
      <Txt style={kit.grow}>{label}</Txt>
      {chosen && <SymbolView name="checkmark" size={18} weight="semibold" tintColor={colors.tint} />}
    </Pressable>
  );
}

function Toggle({ label, value, onChange }: { label: string; value: boolean; onChange: (value: boolean) => void }) {
  return (
    <View style={kit.row}>
      <Txt style={kit.grow}>{label}</Txt>
      <Switch accessibilityLabel={label} value={value} onValueChange={onChange} />
    </View>
  );
}

const styles = StyleSheet.create({
  field: { ...type.body, lineHeight: undefined, minHeight: 48, paddingHorizontal: 16, paddingVertical: 12 },
  note: { minHeight: 96, textAlignVertical: 'top' },
  step: { flexDirection: 'row', alignItems: 'center' },
  remove: { width: 48, minHeight: 48, alignItems: 'center', justifyContent: 'center' },
});
