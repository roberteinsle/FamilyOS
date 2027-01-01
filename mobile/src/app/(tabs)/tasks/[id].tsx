import { Image } from 'expo-image';
import { Stack, useLocalSearchParams, useRouter } from 'expo-router';
import { openBrowserAsync } from 'expo-web-browser';
import { useCallback, useState } from 'react';
import { ActivityIndicator, Alert, StyleSheet, View } from 'react-native';

import { t } from '@/i18n';
import { ApiError, type Credentials, deleteTask, fetchMembers, fetchTask, imageSource, setSubtaskDone, setTaskDone, type Subtask } from '@/lib/api';
import { useCredentials, useLoad, useLoadOnReturn } from '@/lib/session';
import { mayChange, noteParts } from '@/lib/tasks';
import { Button, LoadError, Message, Page, refusalText, Row, Section, styles as kit, Txt } from '@/ui/kit';
import { assigneeNames, Check, dayText, dueText, isOverdue, nameOf, repeatText } from '@/ui/task-parts';

export default function TaskScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const credentials = useCredentials();
  const router = useRouter();
  const load = useCallback(
    async (c: Credentials) => {
      const [task, members] = await Promise.all([fetchTask(c, id), fetchMembers(c)]);

      return { task, members };
    },
    [id],
  );
  const { data, setData, error, run } = useLoad(load);
  const [busy, setBusy] = useState(false);

  useLoadOnReturn(run);

  const gone = error instanceof ApiError && error.status === 404;
  if (data === null || gone) {
    return (
      <Page>
        {error === null ? (
          <ActivityIndicator size="large" style={kit.message} />
        ) : gone ? (
          <Message symbol="trash" title={t('task.goneTitle')} text={t('task.goneText')} />
        ) : (
          <LoadError error={error} onRetry={() => void run()} />
        )}
      </Page>
    );
  }

  const { task, members } = data;
  const done = task.completed_at !== null;
  const me = members.find((member) => member.is_me);
  const changeable = me !== undefined && mayChange(task, me);
  const creator = nameOf(members, task.created_by_id);
  const finisher = done ? nameOf(members, task.completed_by_id) : null;
  const photos = task.images.flatMap((image) => {
    const source = imageSource(credentials, image.url);

    return source === null ? [] : [{ ...image, source }];
  });

  const attempt = async (change: () => Promise<void>) => {
    setBusy(true);
    try {
      await change();
    } catch (caught) {
      Alert.alert(task.title, refusalText(caught));
      void run();
    } finally {
      setBusy(false);
    }
  };

  const toggle = () =>
    attempt(async () => {
      const changed = await setTaskDone(credentials, task.id, !done);
      setData((current) => current && { ...current, task: changed });
    });

  const showStep = (step: Subtask) =>
    setData((current) => current && { ...current, task: { ...current.task, subtasks: current.task.subtasks.map((entry) => (entry.id === step.id ? step : entry)) } });

  const toggleStep = async (step: Subtask) => {
    const finish = step.completed_at === null;
    showStep({ ...step, completed_at: finish ? new Date().toISOString() : null });
    try {
      showStep(await setSubtaskDone(credentials, task.id, step.id, finish));
    } catch (caught) {
      showStep(step);
      Alert.alert(step.title, refusalText(caught));
      void run();
    }
  };

  const askToDelete = () =>
    Alert.alert(t('task.deleteTitle'), t('task.deleteText'), [
      { text: t('common.cancel'), style: 'cancel' },
      {
        text: t('task.delete'),
        style: 'destructive',
        onPress: () =>
          void attempt(async () => {
            await deleteTask(credentials, task.id);
            router.back();
          }),
      },
    ]);

  return (
    <>
      {changeable && (
        <Stack.Toolbar placement="right">
          <Stack.Toolbar.Button onPress={() => router.push({ pathname: '/tasks/edit', params: { id: task.id } })}>{t('common.edit')}</Stack.Toolbar.Button>
        </Stack.Toolbar>
      )}
      <Page>
        <View style={styles.head}>
          <Txt variant="title" accessibilityRole="header">
            {task.title}
          </Txt>
          {isOverdue(task) && <Txt tone="destructive">{dueText(task)}</Txt>}
        </View>

        <Button kind={done ? 'plain' : 'filled'} title={t(done ? 'task.reopen' : 'task.markDone')} busy={busy} onPress={() => void toggle()} />

        {task.notes !== null && (
          <Section header={t('task.note')}>
            <View style={kit.row}>
              <Txt selectable style={kit.grow}>
                {noteParts(task.notes).map((part, index) =>
                  part.url ? (
                    <Txt key={index} tone="tint" accessibilityRole="link" style={styles.link} onPress={() => void openBrowserAsync(part.text)}>
                      {part.text}
                    </Txt>
                  ) : (
                    part.text
                  ),
                )}
              </Txt>
            </View>
          </Section>
        )}

        {task.subtasks.length > 0 && (
          <Section header={t('task.steps')}>
            {task.subtasks.map((step) => (
              <View key={step.id} style={styles.step}>
                <Check done={step.completed_at !== null} label={step.title} onPress={() => void toggleStep(step)} />
                <Txt tone={step.completed_at === null ? 'label' : 'secondary'} style={[kit.grow, step.completed_at !== null && styles.struck]} accessibilityElementsHidden>
                  {step.title}
                </Txt>
              </View>
            ))}
          </Section>
        )}

        <Section>
          <Row label={t('task.for')} value={assigneeNames(task, members)} />
          {task.due_on !== null && <Row label={t('task.due')} value={dayText(task.due_on)} />}
          {!!task.repeat_days && <Row label={t('task.repeat')} value={repeatText(task.repeat_days)} />}
          {creator !== null && <Row label={t('task.from')} value={creator} />}
          {finisher !== null && <Row label={t('task.doneBy')} value={finisher} />}
        </Section>

        {photos.length > 0 && (
          <View style={styles.photos}>
            {photos.map(({ id: photoId, source, width, height }, index) => (
              <Image
                key={photoId}
                source={source}
                style={[styles.photo, { aspectRatio: width > 0 && height > 0 ? width / height : 4 / 3 }]}
                contentFit="contain"
                transition={150}
                accessible
                accessibilityLabel={t('task.photo', { number: index + 1, total: photos.length })}
              />
            ))}
          </View>
        )}

        {changeable && <Button kind="destructive" title={t('task.delete')} busy={busy} onPress={askToDelete} />}
      </Page>
    </>
  );
}

const styles = StyleSheet.create({
  head: { gap: 8 },
  link: { textDecorationLine: 'underline' },
  step: { flexDirection: 'row', alignItems: 'center', paddingLeft: 4, paddingRight: 16, paddingVertical: 2 },
  struck: { textDecorationLine: 'line-through' },
  photos: { gap: 12 },
  photo: { width: '100%', borderRadius: 20 },
});
