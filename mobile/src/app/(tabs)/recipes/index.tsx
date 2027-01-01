import { Image } from 'expo-image';
import { Link, Stack } from 'expo-router';
import { SymbolView } from 'expo-symbols';
import { openBrowserAsync } from 'expo-web-browser';
import { useState } from 'react';
import { ActivityIndicator, FlatList, Pressable, RefreshControl, StyleSheet, View } from 'react-native';

import { formatNumber, t } from '@/i18n';
import { ApiError, type Credentials, fetchImports, fetchMe, fetchRecipes, imageSource, type Recipe, type RecipeImport } from '@/lib/api';
import { usePush } from '@/lib/push';
import { importName, searchRecipes } from '@/lib/recipes';
import { useCredentials, useLoad, useLoadOnReturn, useRepeatWhile } from '@/lib/session';
import { Button, LoadError, Message, Row, Section, styles as kit, Txt } from '@/ui/kit';
import { colors } from '@/ui/theme';

/** recipes is null for someone who is signed in, but not in a family yet. */
async function loadRecipes(credentials: Credentials): Promise<{ recipes: Recipe[] | null; imports: RecipeImport[] }> {
  const me = await fetchMe(credentials);
  try {
    if (me.family === null) {
      return { recipes: null, imports: [] };
    }
    // The recipes stay usable when only the drafts fail to load.
    const [recipes, imports] = await Promise.all([fetchRecipes(credentials), fetchImports(credentials).catch(() => [])]);

    return { recipes, imports };
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) {
      return { recipes: null, imports: [] };
    }
    throw error;
  }
}

export default function Recipes() {
  const credentials = useCredentials();
  const { data, error, run, refresh, refreshing } = useLoad(loadRecipes);
  const [query, setQuery] = useState('');
  const push = usePush();

  const recipes = data?.recipes ?? [];
  const imports = data?.imports ?? [];

  useLoadOnReturn(run);
  useRepeatWhile(
    imports.some((entry) => entry.status === 'reading'),
    run,
  );

  return (
    <>
      <Stack.SearchBar placeholder={t('recipes.search')} onChangeText={(event) => setQuery(event.nativeEvent.text)} onCancelButtonPress={() => setQuery('')} />
      <FlatList
        contentInsetAdjustmentBehavior="automatic"
        keyboardDismissMode="on-drag"
        contentContainerStyle={styles.list}
        data={searchRecipes(recipes, query)}
        keyExtractor={(recipe) => recipe.id}
        renderItem={({ item }) => <RecipeRow recipe={item} credentials={credentials} />}
        refreshControl={<RefreshControl refreshing={refreshing} onRefresh={refresh} />}
        ListHeaderComponent={
          query === '' && imports.length > 0 ? (
            <Section header={t('import.section')}>
              {imports.map((entry) => (
                <ImportRow key={entry.id} entry={entry} />
              ))}
              {push.state === 'ask' && <Row label={t('push.askRecipes')} tone="tint" onPress={() => void push.turnOn()} />}
            </Section>
          ) : undefined
        }
        ListEmptyComponent={
          data === null ? (
            error === null ? (
              <ActivityIndicator size="large" style={styles.loading} />
            ) : (
              <LoadError error={error} onRetry={() => void run()} />
            )
          ) : data.recipes === null ? (
            <Message symbol="person.2" title={t('recipes.noFamilyTitle')} text={t('recipes.noFamilyText')}>
              <Button title={t('recipes.openBrowser')} onPress={() => void openBrowserAsync(`${credentials.serverUrl}/family/new`)} />
            </Message>
          ) : recipes.length === 0 ? (
            <Message symbol="book" title={t('recipes.emptyTitle')} text={t('recipes.emptyText')} />
          ) : (
            <Message symbol="magnifyingglass" title={t('recipes.noMatchTitle')} text={t('recipes.noMatchText')} />
          )
        }
      />
    </>
  );
}

const importStates = {
  reading: { symbol: 'hourglass', color: colors.secondary, text: 'import.reading' },
  ready: { symbol: 'checkmark.circle.fill', color: colors.tint, text: 'import.ready' },
  failed: { symbol: 'exclamationmark.circle.fill', color: colors.destructive, text: 'import.failed' },
} as const;

function ImportRow({ entry }: { entry: RecipeImport }) {
  const state = importStates[entry.status];
  const name = importName(entry) ?? t(`import.${entry.kind}`);

  return (
    <Link href={{ pathname: '/recipes/import/[id]', params: { id: entry.id } }} asChild>
      <Pressable accessibilityRole="button" accessibilityLabel={`${name}, ${t(state.text)}`} style={kit.row}>
        <SymbolView name={state.symbol} size={24} tintColor={state.color} />
        <View style={styles.text}>
          <Txt variant="headline" numberOfLines={2}>
            {name}
          </Txt>
          <Txt variant="subheadline" tone="secondary">
            {t(state.text)}
          </Txt>
        </View>
        <SymbolView name="chevron.right" size={14} weight="semibold" tintColor={colors.secondary} />
      </Pressable>
    </Link>
  );
}

function RecipeRow({ recipe, credentials }: { recipe: Recipe; credentials: Credentials }) {
  const facts = [
    recipe.prep_minutes === null ? null : t('recipe.minutes', { count: recipe.prep_minutes }),
    recipe.stars === null ? null : `★ ${formatNumber(recipe.stars)}`,
  ].filter(Boolean);
  const spoken = [
    recipe.title,
    recipe.prep_minutes === null ? null : t('recipe.minutes', { count: recipe.prep_minutes }),
    recipe.stars === null ? null : t('recipe.stars', { stars: formatNumber(recipe.stars) }),
  ].filter(Boolean);
  const photo = recipe.thumb_url === null ? null : imageSource(credentials, recipe.thumb_url);

  return (
    <Link href={{ pathname: '/recipes/[id]', params: { id: recipe.id } }} asChild>
      <Pressable accessibilityRole="button" accessibilityLabel={spoken.join(', ')} style={styles.row}>
        {photo === null ? (
          <View style={[styles.photo, styles.noPhoto, { backgroundColor: colors.fill }]}>
            <SymbolView name="fork.knife" size={26} tintColor={colors.secondary} />
          </View>
        ) : (
          <Image source={photo} style={styles.photo} contentFit="cover" transition={150} recyclingKey={recipe.id} />
        )}
        <View style={styles.text}>
          <Txt variant="headline" numberOfLines={2}>
            {recipe.title}
          </Txt>
          {facts.length > 0 && (
            <Txt variant="subheadline" tone="secondary">
              {facts.join(' · ')}
            </Txt>
          )}
        </View>
        <SymbolView name="chevron.right" size={14} weight="semibold" tintColor={colors.secondary} />
      </Pressable>
    </Link>
  );
}

const styles = StyleSheet.create({
  list: { padding: 16, gap: 10, flexGrow: 1 },
  loading: { paddingVertical: 64 },
  row: { flexDirection: 'row', alignItems: 'center', gap: 14, padding: 10, paddingRight: 16, borderRadius: 20, borderCurve: 'continuous', backgroundColor: colors.cell },
  photo: { width: 72, height: 72, borderRadius: 12 },
  noPhoto: { alignItems: 'center', justifyContent: 'center' },
  text: { flex: 1, gap: 4 },
});
