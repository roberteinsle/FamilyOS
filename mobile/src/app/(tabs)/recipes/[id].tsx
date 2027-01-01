import { useLocalSearchParams } from 'expo-router';
import { useCallback, useEffect } from 'react';
import { ActivityIndicator } from 'react-native';

import { t } from '@/i18n';
import { ApiError, type Credentials, fetchRecipe, imageSource } from '@/lib/api';
import { useCredentials, useLoad } from '@/lib/session';
import { LoadError, Message, Page, styles as kit } from '@/ui/kit';
import { RecipeBody } from '@/ui/recipe-body';
import { RecipePhoto } from '@/ui/recipe-photo';
import { ShopIngredients } from '@/ui/shop-ingredients';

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

  const preselected = recipe.shopping_preselected ?? null;
  const photo = recipe.image_url === null ? null : imageSource(credentials, recipe.image_url);

  return (
    <Page>
      <RecipePhoto source={photo} generated={recipe.image_generated} />
      <RecipeBody
        recipe={recipe}
        stars={recipe.stars}
        ingredients={preselected !== null && recipe.ingredients.length > 0 ? <ShopIngredients recipe={recipe} preselected={preselected} /> : undefined}
      />
    </Page>
  );
}
