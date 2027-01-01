import { openBrowserAsync } from 'expo-web-browser';
import type { ReactNode } from 'react';
import { StyleSheet, View } from 'react-native';

import { formatNumber, t } from '@/i18n';
import type { RecipeDraft } from '@/lib/api';
import { ingredientText } from '@/lib/recipes';

import { Button, Section, styles as kit, Txt } from './kit';

/** Everything below the photo, for a saved recipe and for a draft. `ingredients` replaces the plain list. */
export function RecipeBody({ recipe, stars = null, ingredients }: { recipe: Omit<RecipeDraft, 'category'>; stars?: number | null; ingredients?: ReactNode }) {
  const facts = [
    recipe.portions === 1 ? t('recipe.portion') : t('recipe.portions', { count: recipe.portions }),
    recipe.prep_minutes === null ? null : t('recipe.minutes', { count: recipe.prep_minutes }),
    stars === null ? null : t('recipe.stars', { stars: formatNumber(stars) }),
  ].filter(Boolean);
  const sourceUrl = recipe.source_url;

  return (
    <>
      <View style={styles.head}>
        <Txt variant="title" accessibilityRole="header">
          {recipe.title}
        </Txt>
        <Txt tone="secondary">{facts.join(' · ')}</Txt>
        {recipe.description !== null && <Txt selectable>{recipe.description}</Txt>}
      </View>

      {ingredients}
      {ingredients === undefined && recipe.ingredients.length > 0 && (
        <Section header={t('recipe.ingredients')}>
          {recipe.ingredients.map((ingredient, index) => (
            <View key={index} style={kit.row}>
              <Txt selectable style={kit.grow}>
                {ingredientText(ingredient, formatNumber)}
              </Txt>
            </View>
          ))}
        </Section>
      )}

      {recipe.steps.length > 0 && (
        <Section header={t('recipe.steps')}>
          {recipe.steps.map((step, index) => (
            <View key={index} style={[kit.row, styles.step]}>
              <Txt variant="headline" tone="tint" style={styles.number}>
                {index + 1}
              </Txt>
              <Txt selectable style={kit.grow}>
                {step}
              </Txt>
            </View>
          ))}
        </Section>
      )}

      {sourceUrl !== null && <Button kind="plain" title={t('recipe.original')} onPress={() => void openBrowserAsync(sourceUrl)} />}
    </>
  );
}

const styles = StyleSheet.create({
  head: { gap: 8 },
  step: { alignItems: 'flex-start' },
  number: { minWidth: 22 },
});
