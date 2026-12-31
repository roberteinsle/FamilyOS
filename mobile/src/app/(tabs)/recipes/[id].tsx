import { Image } from 'expo-image';
import { Stack, useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect } from 'react';
import { ActivityIndicator, StyleSheet } from 'react-native';

import { t } from '@/i18n';
import { ApiError, type Credentials, fetchRecipe, imageSource } from '@/lib/api';
import { useCredentials, useLoad } from '@/lib/session';
import { LoadError, Message, Page, styles as kit } from '@/ui/kit';
import { RecipeBody } from '@/ui/recipe-body';

export default function RecipeScreen() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const credentials = useCredentials();
  const { data: recipe, error, run } = useLoad(useCallback((c: Credentials) => fetchRecipe(c, id), [id]));

  useEffect(() => {
    void run();
  }, [run]);

  if (recipe === null) {
    const gone = error instanceof ApiError && error.status === 404;

    return (
      <Page>
        {error === null ? (
          <ActivityIndicator size="large" style={kit.message} />
        ) : gone ? (
          <Message symbol="trash" title={t('recipe.goneTitle')} text={t('recipe.goneText')} />
        ) : (
          <LoadError error={error} onRetry={() => void run()} />
        )}
      </Page>
    );
  }

  const photo = recipe.image_url === null ? null : imageSource(credentials, recipe.image_url);

  return (
    <Page>
      <Stack.Screen options={{ title: recipe.title }} />
      {photo !== null && <Image source={photo} style={styles.photo} contentFit="cover" transition={150} accessibilityElementsHidden />}
      <RecipeBody recipe={recipe} stars={recipe.stars} />
    </Page>
  );
}

const styles = StyleSheet.create({
  photo: { width: '100%', aspectRatio: 4 / 3, borderRadius: 20 },
});
