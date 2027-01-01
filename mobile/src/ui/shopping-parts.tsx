import { SymbolView } from 'expo-symbols';
import { Pressable, StyleSheet, Text, View } from 'react-native';

import { type TextKey, t } from '@/i18n';
import { isOpen, type Product } from '@/lib/shopping';

import { Txt } from './kit';
import { colors, type } from './theme';

/** Shops with a color people know, as on the website; white or dark text on every tone has at least 5:1. */
const KNOWN_SHOPS: Record<string, [string, string]> = {
  aldi: ['#0b57a4', '#ffffff'],
  lidl: ['#0b57a4', '#ffe14d'],
  edeka: ['#ffd93b', '#2a1427'],
  rewe: ['#b3123a', '#ffffff'],
  dm: ['#6b3fa0', '#ffffff'],
};
const TONES = ['#0f6b6b', '#7a4a12', '#35507a', '#8a2f5c'];

/** Sign with the name of the shop. */
export function ShopTag({ shop, outlined = false }: { shop: string; outlined?: boolean }) {
  const key = shop.toLowerCase();
  const [background, color] = KNOWN_SHOPS[key] ?? [TONES[[...key].reduce((sum, char) => sum + (char.codePointAt(0) ?? 0), 0) % TONES.length], '#ffffff'];

  return (
    <View style={[styles.tag, { backgroundColor: background }, outlined && { borderWidth: 1, borderColor: colors.onTint }]}>
      <Text numberOfLines={1} style={[type.subheadline, styles.bold, { color }]}>
        {shop}
      </Text>
    </View>
  );
}

function boughtText({ days_since: days }: Product): string | null {
  return days === null ? null : days === 0 ? t('shopping.boughtToday') : days === 1 ? t('shopping.boughtYesterday') : t('shopping.boughtDays', { count: days });
}

type TileActions = { onAdd: (product: Product) => void; onLess: (product: Product) => void; onEdit: (product: Product) => void };

/** Two per row: one tap puts a product on the list, every further one adds another. */
export function Tiles({ products, showDays = false, ...actions }: { products: Product[]; showDays?: boolean } & TileActions) {
  const rows = Array.from({ length: Math.ceil(products.length / 2) }, (_, index) => products.slice(index * 2, index * 2 + 2));

  return (
    <View style={styles.tiles}>
      {rows.map((row) => (
        <View key={row[0].name} style={styles.tileRow}>
          {row.map((product) => (
            <Tile key={product.name} product={product} showDays={showDays} {...actions} />
          ))}
          {row.length === 1 && <View style={styles.tileSpace} />}
        </View>
      ))}
    </View>
  );
}

function Tile({ product, showDays, onAdd, onLess, onEdit }: { product: Product; showDays: boolean } & TileActions) {
  const on = isOpen(product);
  const color = on ? colors.onTint : colors.label;
  const small = [product.brand, on ? product.note : null, showDays ? boughtText(product) : null].filter(Boolean).join(' · ');

  return (
    <View style={[styles.tile, { backgroundColor: on ? colors.tint : colors.cell }]}>
      <Pressable
        accessibilityRole="button"
        accessibilityLabel={on ? t('shopping.more', { name: product.name, count: product.quantity ?? 0 }) : t('shopping.add', { name: product.name })}
        onPress={() => onAdd(product)}
        style={({ pressed }) => [styles.tileAdd, pressed && styles.pressed]}>
        <View style={styles.tileText}>
          <Text numberOfLines={2} style={[type.headline, { color }]}>
            {product.name}
          </Text>
          {small !== '' && (
            <Text numberOfLines={1} style={[type.subheadline, { color: on ? colors.onTint : colors.secondary }]}>
              {small}
            </Text>
          )}
        </View>
        {on ? <Text style={[styles.tileCount, { color }]}>{product.quantity}×</Text> : <SymbolView name="plus" size={20} weight="semibold" tintColor={colors.tint} />}
      </Pressable>
      <View style={styles.tileFoot}>
        {on ? (
          <>
            <Pressable accessibilityRole="button" accessibilityLabel={t('shopping.editShop', { name: product.name })} onPress={() => onEdit(product)} style={styles.tileShop}>
              {product.shop === null ? (
                <View style={[styles.tag, styles.noShop, { borderColor: colors.onTint }]}>
                  <Text style={[type.subheadline, styles.bold, { color: colors.onTint }]}>{t('shopping.shopMissing')}</Text>
                </View>
              ) : (
                <ShopTag shop={product.shop} outlined />
              )}
            </Pressable>
            <Pressable accessibilityRole="button" accessibilityLabel={t('shopping.less', { name: product.name })} onPress={() => onLess(product)} style={styles.tileLess}>
              <SymbolView name="minus.circle.fill" size={30} tintColor={colors.onTint} />
            </Pressable>
          </>
        ) : (
          product.shop !== null && (
            <View style={styles.tileShop} pointerEvents="none">
              <ShopTag shop={product.shop} />
            </View>
          )
        )}
      </View>
    </View>
  );
}

/** A line of the list: a tap puts it in the trolley, the number opens the sheet. */
export function ListRow({ product, onTick, onEdit }: { product: Product; onTick: (product: Product) => void; onEdit: (product: Product) => void }) {
  const quantity = product.quantity ?? 0;
  const many = quantity > 1 && !product.got;
  const small = [product.brand, product.note].filter(Boolean).join(' · ');

  return (
    <View style={styles.row}>
      <Pressable
        accessibilityRole="checkbox"
        accessibilityState={{ checked: product.got }}
        accessibilityLabel={[product.name, product.got ? product.shop : null, small].filter(Boolean).join(', ')}
        onPress={() => onTick(product)}
        style={styles.tick}>
        <SymbolView name={product.got ? 'checkmark.circle.fill' : 'circle'} size={28} tintColor={product.got ? colors.tint : colors.secondary} />
        <View style={styles.rowText}>
          <Txt variant="headline" tone={product.got ? 'secondary' : 'label'} style={product.got && styles.struck}>
            {product.name}
          </Txt>
          {small !== '' && (
            <Txt variant="subheadline" tone="secondary">
              {small}
            </Txt>
          )}
          {product.got && product.shop !== null && <ShopTag shop={product.shop} />}
        </View>
      </Pressable>
      <Pressable
        accessibilityRole="button"
        accessibilityLabel={t('shopping.edit', { name: product.name, count: quantity })}
        onPress={() => onEdit(product)}
        style={[styles.count, { backgroundColor: many ? colors.tint : colors.fill }]}>
        <Text style={[many ? styles.countMany : type.headline, { color: many ? colors.onTint : colors.label }]}>{quantity}×</Text>
      </Pressable>
    </View>
  );
}

export const shelfName = (category: Product['category']) => t(`shelf.${category}` as TextKey);

const styles = StyleSheet.create({
  bold: { fontWeight: '700' },
  pressed: { opacity: 0.6 },
  tag: { alignSelf: 'flex-start', maxWidth: '100%', borderRadius: 7, borderCurve: 'continuous', paddingHorizontal: 8, paddingVertical: 2 },
  noShop: { borderWidth: 1, borderStyle: 'dashed' },
  tiles: { gap: 10 },
  tileRow: { flexDirection: 'row', gap: 10 },
  tileSpace: { flex: 1 },
  tile: { flex: 1, minHeight: 116, borderRadius: 20, borderCurve: 'continuous', overflow: 'hidden' },
  tileAdd: { flexGrow: 1, flexDirection: 'row', alignItems: 'flex-start', gap: 8, paddingHorizontal: 14, paddingTop: 12 },
  tileText: { flex: 1, gap: 2 },
  tileCount: { fontSize: 22, lineHeight: 26, fontWeight: '800', fontVariant: ['tabular-nums'] },
  tileFoot: { flexDirection: 'row', alignItems: 'center', minHeight: 48, paddingLeft: 12, paddingRight: 4 },
  tileShop: { flex: 1, minHeight: 48, justifyContent: 'center' },
  tileLess: { width: 48, minHeight: 48, alignItems: 'center', justifyContent: 'center' },
  row: { flexDirection: 'row', alignItems: 'center', paddingRight: 12 },
  tick: { flex: 1, flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 60, paddingLeft: 16, paddingRight: 8, paddingVertical: 10 },
  rowText: { flex: 1, gap: 2 },
  struck: { textDecorationLine: 'line-through' },
  count: { minWidth: 56, minHeight: 44, borderRadius: 14, borderCurve: 'continuous', alignItems: 'center', justifyContent: 'center', paddingHorizontal: 8 },
  countMany: { fontSize: 22, lineHeight: 28, fontWeight: '800', fontVariant: ['tabular-nums'] },
});
