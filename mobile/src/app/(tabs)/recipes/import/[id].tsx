import { Image } from 'expo-image';
import { useLocalSearchParams, useRouter } from 'expo-router';
import { openBrowserAsync } from 'expo-web-browser';
import { useCallback, useState } from 'react';
import { ActivityIndicator, Alert } from 'react-native';

import { t } from '@/i18n';
import { ApiError, type Credentials, discardImport, fetchImport, imageSource, type RecipeDraft, saveImport } from '@/lib/api';
import { useCredentials, useLoad, useLoadOnReturn, useRepeatWhile } from '@/lib/session';
import { Button, ErrorText, errorText, LoadError, Message, Page, styles as kit, Txt } from '@/ui/kit';
import { RecipeBody } from '@/ui/recipe-body';

/** A recipe read from a shared link: nothing is saved before a person has looked at it. */
export default function ImportScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const credentials = useCredentials();
  const router = useRouter();
  const { data, error, run } = useLoad(useCallback((c: Credentials) => fetchImport(c, id), [id]));
  const [saving, setSaving] = useState(false);
  const [problem, setProblem] = useState<string | null>(null);

  useLoadOnReturn(run);
  useRepeatWhile(data?.status === 'reading', run);

  const save = async (draft: RecipeDraft) => {
    setSaving(true);
    setProblem(null);
    try {
      const recipe = await saveImport(credentials, id, draft);
      router.replace({ pathname: '/recipes/[id]', params: { id: recipe.id } });
    } catch (caught) {
      setProblem(caught instanceof ApiError && caught.status === 422 && caught.message !== '' ? caught.message : errorText(caught));
      setSaving(false);
    }
  };

  const discard = async () => {
    try {
      await discardImport(credentials, id);
      router.back();
    } catch (caught) {
      setProblem(errorText(caught));
    }
  };

  const askToDiscard = () =>
    Alert.alert(t('import.discardTitle'), t('import.discardText'), [
      { text: t('common.cancel'), style: 'cancel' },
      { text: t('import.discard'), style: 'destructive', onPress: () => void discard() },
    ]);

  if (data === null) {
    return (
      <Page>
        {error === null ? (
          <ActivityIndicator size="large" style={kit.message} />
        ) : error instanceof ApiError && error.status === 404 ? (
          <Message symbol="tray" title={t('import.goneTitle')} text={t('import.goneText')} />
        ) : (
          <LoadError error={error} onRetry={() => void run()} />
        )}
      </Page>
    );
  }

  const { draft, source_url: sourceUrl } = data;
  const photo = data.image_url ? imageSource(credentials, data.image_url) : null;

  if (data.status === 'ready' && draft !== null) {
    return (
      <Page>
        <Txt tone="secondary">{t('import.check')}</Txt>
        {photo !== null && <Image source={photo} style={kit.photo} contentFit="cover" transition={150} accessibilityElementsHidden />}
        <RecipeBody recipe={draft} />
        {problem !== null && <ErrorText>{problem}</ErrorText>}
        <Button title={saving ? t('import.saving') : t('import.save')} busy={saving} onPress={() => void save(draft)} />
        <Button kind="destructive" title={t('import.discard')} onPress={askToDiscard} />
      </Page>
    );
  }

  return (
    <Page>
      {data.status === 'reading' ? (
        <Message symbol="text.viewfinder" title={t('import.readingTitle')} text={t('import.readingText')}>
          <ActivityIndicator size="large" />
        </Message>
      ) : (
        <Message symbol="exclamationmark.triangle" title={t('import.failed')} text={data.error_message ?? undefined} />
      )}
      {problem !== null && <ErrorText>{problem}</ErrorText>}
      {sourceUrl !== null && <Button kind="plain" title={t('recipe.original')} onPress={() => void openBrowserAsync(sourceUrl)} />}
      {/* Nothing is lost here, so no question first. */}
      <Button kind="destructive" title={t('import.discard')} onPress={() => void discard()} />
    </Page>
  );
}
