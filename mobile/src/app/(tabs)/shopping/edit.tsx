import { Stack, useLocalSearchParams, useRouter } from 'expo-router';
import { SymbolView, type SymbolViewProps } from 'expo-symbols';
import { useCallback, useEffect, useRef, useState } from 'react';
import { Pressable, StyleSheet, Text, TextInput, type TextInputProps, View } from 'react-native';

import { t } from '@/i18n';
import { CATEGORIES, type Change, findProduct, MAX_QUANTITY, type Product, same, tidy } from '@/lib/shopping';
import { useShopping } from '@/lib/shopping-context';
import { Message, Page, Row, Section, styles as kit, Txt } from '@/ui/kit';
import { shelfName } from '@/ui/shopping-parts';
import { colors, type } from '@/ui/theme';

const MAX_CHIPS = 8;

/** Sheet for one product: amount, shop, brand and shelf. Everything counts at once, typed text when the sheet closes. */
export default function EditProduct() {
  const { name } = useLocalSearchParams<{ name: string }>();
  const router = useRouter();
  const { state } = useShopping();
  const product = findProduct(state.overview?.products ?? [], name);

  return (
    <>
      <Stack.Screen options={{ title: product?.name ?? '' }} />
      <Stack.Toolbar placement="right">
        <Stack.Toolbar.Button variant="done" onPress={() => router.back()}>
          {t('common.done')}
        </Stack.Toolbar.Button>
      </Stack.Toolbar>
      <Page>{product === undefined ? <Message symbol="cart" title={t('shopping.gone')} /> : <Form product={product} shops={state.overview?.shops ?? []} />}</Page>
    </>
  );
}

function Form({ product, shops }: { product: Product; shops: string[] }) {
  const { store } = useShopping();
  const router = useRouter();
  const [choosingShelf, setChoosingShelf] = useState(false);
  // A new key empties the field for another shop.
  const [fieldKey, setFieldKey] = useState(0);
  const typed = useRef<{ shop?: string; brand?: string }>({});
  const quantity = product.quantity ?? 0;
  const { name } = product;
  // In a fixed order, so the one somebody just tapped stays where it is.
  const offered = shops.filter((shop, index) => index < MAX_CHIPS || (product.shop !== null && same(shop, product.shop)));

  const change = (fields: Omit<Change, 'name'>) => store.commit([{ name, ...fields }], name);

  const saveTyped = useCallback(() => {
    const { shop: shopText, brand: brandText } = typed.current;
    typed.current = {};
    const now = store.getState().overview;
    const current = findProduct(now?.products ?? [], name);
    if (current === undefined) {
      return;
    }
    const shop = tidy(shopText ?? '');
    const brand = brandText === undefined ? current.brand : tidy(brandText) || null;
    const fields = {
      ...(shop === '' ? {} : { shop: now?.shops.find((other) => same(other, shop)) ?? shop }),
      ...(brand === current.brand ? {} : { brand }),
    };
    if (Object.keys(fields).length > 0) {
      store.commit([{ name, ...fields }], name);
    }
  }, [name, store]);

  // Also when the sheet is swiped away.
  useEffect(() => saveTyped, [saveTyped]);

  const chooseShop = (shop: string | null) => {
    typed.current.shop = undefined;
    setFieldKey(fieldKey + 1);
    change({ shop });
  };

  return (
    <>
      <View style={styles.stepper}>
        <Step symbol="minus" label={t('shopping.fewer')} disabled={quantity <= 1} onPress={() => change({ quantity: quantity - 1 })} />
        <Text accessibilityLabel={`${t('shopping.amount')}: ${quantity}`} accessibilityLiveRegion="polite" style={[styles.amount, { color: colors.label }]}>
          {quantity}×
        </Text>
        <Step symbol="plus" label={t('shopping.oneMore')} disabled={quantity >= MAX_QUANTITY} onPress={() => change({ quantity: quantity + 1 })} />
      </View>

      <View>
        <Txt variant="headline" accessibilityRole="header" style={kit.sectionText}>
          {t('shopping.shop')}
        </Txt>
        <View style={styles.chips}>
          <Chip label={t('shopping.anyShop')} chosen={product.shop === null} onPress={() => chooseShop(null)} />
          {offered.map((shop) => (
            <Chip key={shop} label={shop} chosen={product.shop !== null && same(shop, product.shop)} onPress={() => chooseShop(shop)} />
          ))}
        </View>
      </View>

      <Section header={t('shopping.otherShop')}>
        <Field key={fieldKey} label={t('shopping.otherShop')} onChangeText={(text) => void (typed.current.shop = text)} onSubmitEditing={saveTyped} />
      </Section>

      <Section header={t('shopping.brand')}>
        <Field label={t('shopping.brand')} defaultValue={product.brand ?? ''} onChangeText={(text) => void (typed.current.brand = text)} onSubmitEditing={saveTyped} />
      </Section>

      <Section>
        <Row label={t('shopping.shelf')} value={shelfName(product.category)} onPress={() => setChoosingShelf(!choosingShelf)} />
        {choosingShelf &&
          CATEGORIES.map((category) => (
            <Pressable
              key={category}
              accessibilityRole="radio"
              accessibilityState={{ checked: category === product.category }}
              accessibilityLabel={shelfName(category)}
              onPress={() => {
                change({ category });
                setChoosingShelf(false);
              }}
              style={kit.row}>
              <Txt style={kit.grow}>{shelfName(category)}</Txt>
              {category === product.category && <SymbolView name="checkmark" size={18} weight="semibold" tintColor={colors.tint} />}
            </Pressable>
          ))}
      </Section>

      <Section>
        {product.quantity !== null && (
          <Row
            label={t('shopping.takeOff')}
            tone="destructive"
            onPress={() => {
              change({ quantity: 0 });
              router.back();
            }}
          />
        )}
        <Row
          label={t('shopping.hide')}
          tone="destructive"
          onPress={() => {
            typed.current = {};
            change({ hidden: true });
            router.back();
          }}
        />
      </Section>
    </>
  );
}

function Step({ symbol, label, disabled, onPress }: { symbol: SymbolViewProps['name']; label: string; disabled: boolean; onPress: () => void }) {
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={label}
      accessibilityState={{ disabled }}
      disabled={disabled}
      onPress={onPress}
      style={({ pressed }) => [styles.step, { backgroundColor: colors.fill }, (pressed || disabled) && styles.dimmed]}>
      <SymbolView name={symbol} size={26} weight="semibold" tintColor={colors.tint} />
    </Pressable>
  );
}

function Chip({ label, chosen, onPress }: { label: string; chosen: boolean; onPress: () => void }) {
  const color = chosen ? colors.onTint : colors.label;

  return (
    <Pressable accessibilityRole="radio" accessibilityState={{ checked: chosen }} accessibilityLabel={label} onPress={onPress} style={[styles.chip, { backgroundColor: chosen ? colors.tint : colors.cell }]}>
      {chosen && <SymbolView name="checkmark" size={16} weight="semibold" tintColor={colors.onTint} />}
      <Text style={[type.headline, kit.shrink, { color }]}>{label}</Text>
    </Pressable>
  );
}

function Field({ label, ...props }: TextInputProps & { label: string }) {
  return <TextInput accessibilityLabel={label} maxLength={40} autoCorrect={false} returnKeyType="done" {...props} style={[styles.field, { color: colors.label }]} />;
}

const styles = StyleSheet.create({
  stepper: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 20, paddingVertical: 8 },
  step: { width: 64, height: 64, borderRadius: 32, alignItems: 'center', justifyContent: 'center' },
  dimmed: { opacity: 0.4 },
  amount: { minWidth: 120, textAlign: 'center', fontSize: 52, lineHeight: 62, fontWeight: '800', fontVariant: ['tabular-nums'] },
  chips: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
  chip: { minHeight: 48, maxWidth: '100%', borderRadius: 14, borderCurve: 'continuous', paddingHorizontal: 16, paddingVertical: 10, flexDirection: 'row', alignItems: 'center', gap: 6 },
  field: { ...type.body, lineHeight: undefined, minHeight: 48, paddingHorizontal: 16, paddingVertical: 12 },
});
