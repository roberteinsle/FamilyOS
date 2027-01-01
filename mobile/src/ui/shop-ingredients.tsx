import { useRouter } from 'expo-router';
import { SymbolView } from 'expo-symbols';
import { useState } from 'react';
import { Pressable, View } from 'react-native';

import { formatNumber, t } from '@/i18n';
import { type Recipe, shopIngredients } from '@/lib/api';
import { ingredientText } from '@/lib/recipes';
import { useCredentials } from '@/lib/session';
import { useShopping } from '@/lib/shopping-context';

import { Button, ErrorText, refusalText, Section, styles as kit, Txt } from './kit';
import { colors } from './theme';

/** Ingredients with a box each: what is ticked goes on the shopping list with one tap. */
export function ShopIngredients({ recipe, preselected }: { recipe: Recipe; preselected: string[] }) {
  const credentials = useCredentials();
  const router = useRouter();
  const { store, setView } = useShopping();
  const [chosen, setChosen] = useState(preselected);
  const [busy, setBusy] = useState(false);
  const [added, setAdded] = useState<number | null>(null);
  const [problem, setProblem] = useState<string | null>(null);

  const toggle = (id: string) => {
    setAdded(null);
    setChosen(chosen.includes(id) ? chosen.filter((other) => other !== id) : [...chosen, id]);
  };

  const add = async () => {
    setBusy(true);
    setProblem(null);
    try {
      setAdded(await shopIngredients(credentials, recipe.id, chosen));
      void store.refresh();
    } catch (error) {
      setProblem(refusalText(error));
    }
    setBusy(false);
  };

  const result = added === 1 ? t('recipe.shoppedOne') : t('recipe.shopped', { count: added ?? 0 });

  return (
    <View style={{ gap: 12 }}>
      <Section header={t('recipe.ingredients')} footer={<Txt tone="secondary">{t('recipe.shopHint')}</Txt>}>
        {recipe.ingredients.map(({ id = '', ...ingredient }) => {
          const ticked = chosen.includes(id);
          const text = ingredientText(ingredient, formatNumber);

          return (
            <Pressable key={id} accessibilityRole="checkbox" accessibilityState={{ checked: ticked }} accessibilityLabel={text} onPress={() => toggle(id)} style={kit.row}>
              <SymbolView name={ticked ? 'checkmark.circle.fill' : 'circle'} size={26} tintColor={ticked ? colors.tint : colors.secondary} />
              <Txt style={kit.grow}>{text}</Txt>
            </Pressable>
          );
        })}
      </Section>
      {problem !== null && <ErrorText>{problem}</ErrorText>}
      {added === null ? (
        <Button title={t('recipe.shop')} busy={busy} disabled={chosen.length === 0} onPress={() => void add()} />
      ) : (
        <Section>
          <View style={kit.row} accessible accessibilityRole="alert" accessibilityLabel={result}>
            <SymbolView name="checkmark.circle.fill" size={24} tintColor={colors.tint} />
            <Txt style={kit.grow}>{result}</Txt>
          </View>
          <Pressable
            accessibilityRole="button"
            onPress={() => {
              setView('list');
              router.navigate('/shopping');
            }}
            style={kit.row}>
            <Txt tone="tint">{t('recipe.openList')}</Txt>
          </Pressable>
        </Section>
      )}
    </View>
  );
}
