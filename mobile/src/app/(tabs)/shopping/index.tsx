import { randomUUID } from 'expo-crypto';
import { Stack, useFocusEffect, useRouter } from 'expo-router';
import { SymbolView } from 'expo-symbols';
import { type ReactNode, useCallback, useRef, useState } from 'react';
import { ActivityIndicator, Pressable, RefreshControl, StyleSheet, View } from 'react-native';
import type { SearchBarCommands } from 'react-native-screens';

import { t } from '@/i18n';
import { ApiError, fetchMe } from '@/lib/api';
import { useCredentials, useLoad, useLoadOnReturn } from '@/lib/session';
import { isOpen, listGroups, oneMore, type Overview, parseWanted, pickGroups, type Product, search, wantedChange } from '@/lib/shopping';
import { useShopping } from '@/lib/shopping-context';
import { openCount, type ShoppingState } from '@/lib/shopping-store';
import { Segments } from '@/ui/segments';
import { Button, LoadError, Message, NoFamily, Page, Section, styles as kit, Txt } from '@/ui/kit';
import { ListRow, shelfName, ShopTag, Tiles } from '@/ui/shopping-parts';
import { colors } from '@/ui/theme';

/** While the list is on the screen, so two people in the shop see each other's ticks. */
const POLL = 30_000;

export default function Shopping() {
  const { store, state, view, setView } = useShopping();
  const [query, setQuery] = useState('');
  const [refreshing, setRefreshing] = useState(false);
  const searchBar = useRef<SearchBarCommands>(null);
  const { overview } = state;

  useLoadOnReturn(store.refresh);
  useFocusEffect(
    useCallback(() => {
      const timer = setInterval(() => void store.refresh(), POLL);

      return () => clearInterval(timer);
    }, [store]),
  );

  const refresh = async () => {
    setRefreshing(true);
    await store.refresh();
    setRefreshing(false);
  };

  const addTyped = () => {
    if (overview === null) {
      return;
    }
    const wanted = parseWanted(query, overview.shops);
    if (wanted.name === '') {
      return;
    }
    const change = wantedChange(overview, wanted);
    store.commit([change], change.name, { typed: true });
    searchBar.current?.clearText();
    setQuery('');
  };

  return (
    <>
      <Stack.SearchBar
        ref={searchBar}
        placeholder={t('shopping.search')}
        autoCapitalize="sentences"
        hideWhenScrolling={false}
        onChangeText={(event) => setQuery(event.nativeEvent.text)}
        onSearchButtonPress={addTyped}
        onCancelButtonPress={() => setQuery('')}
      />
      {state.undo !== null && (
        <Stack.Toolbar placement="right">
          <Stack.Toolbar.Button icon="arrow.uturn.backward" accessibilityLabel={t('shopping.undoWhat', { what: state.undo })} onPress={() => store.undo()} />
        </Stack.Toolbar>
      )}
      <Page refreshControl={<RefreshControl refreshing={refreshing} onRefresh={() => void refresh()} />}>
        {overview === null ? (
          <NotLoaded state={state} onRetry={() => void store.refresh()} />
        ) : (
          <>
            <Segments
              values={[t('shopping.choose'), t('shopping.list', { count: openCount(overview) })]}
              selected={view === 'pick' ? 0 : 1}
              onSelect={(index) => {
                setView(index === 0 ? 'pick' : 'list');
                setQuery('');
                searchBar.current?.cancelSearch();
              }}
            />
            <Connection state={state} />
            {query.trim() !== '' ? <Found overview={overview} query={query} onAddTyped={addTyped} /> : view === 'pick' ? <Pick overview={overview} recent={state.recent} /> : <List overview={overview} finished={state.finished} />}
          </>
        )}
      </Page>
    </>
  );
}

/** What a tap on a tile or a line does. */
function useActions() {
  const { store } = useShopping();
  const router = useRouter();

  return {
    onAdd: (product: Product) => store.commit([oneMore(product)], product.name),
    onLess: (product: Product) => store.commit([{ name: product.name, quantity: (product.quantity ?? 1) - 1 }], product.name),
    onTick: (product: Product) => store.commit([{ name: product.name, got: !product.got }], product.name),
    onEdit: (product: Product) => router.push({ pathname: '/shopping/edit', params: { name: product.name } }),
  };
}

function Found({ overview, query, onAddTyped }: { overview: Overview; query: string; onAddTyped: () => void }) {
  const { onAdd, onLess, onEdit } = useActions();
  const { wanted, found } = search(overview, query);

  return (
    <>
      {wanted !== null && (
        <Pressable
          accessibilityRole="button"
          accessibilityLabel={t('shopping.addNew', { name: [wanted.name, wanted.shop].filter(Boolean).join(', '), count: wanted.quantity })}
          onPress={onAddTyped}
          style={({ pressed }) => [styles.add, { backgroundColor: colors.tint }, pressed && kit.dimmed]}>
          <SymbolView name="plus" size={20} weight="semibold" tintColor={colors.onTint} />
          <Txt variant="headline" style={[styles.shrink, { color: colors.onTint }]}>
            {wanted.quantity > 1 ? `${wanted.quantity}× ${wanted.name}` : wanted.name}
          </Txt>
          {wanted.shop !== null && <ShopTag shop={wanted.shop} outlined />}
        </Pressable>
      )}
      {found.length > 0 && (
        <View>
          <Heading title={t('shopping.found')} />
          <Tiles products={found} onAdd={onAdd} onLess={onLess} onEdit={onEdit} />
        </View>
      )}
    </>
  );
}

function Pick({ overview, recent }: { overview: Overview; recent: string[] }) {
  const { store } = useShopping();
  const { onAdd, onLess, onEdit } = useActions();

  return pickGroups(overview.products, recent).map(({ key, products }) => {
    const open = key === 'due' ? products.filter((product) => !isOpen(product)) : [];
    const takeAll = t('shopping.takeAll', { count: open.length });

    return (
      <View key={key}>
        <Heading title={t(`shopping.${key}`)}>
          {open.length > 1 && (
            <Pressable accessibilityRole="button" onPress={() => store.commit(open.map(oneMore), takeAll)} style={styles.headingAction}>
              <Txt tone="tint">{takeAll}</Txt>
            </Pressable>
          )}
        </Heading>
        <Tiles products={products} showDays={key === 'due'} onAdd={onAdd} onLess={onLess} onEdit={onEdit} />
      </View>
    );
  });
}

function List({ overview, finished }: { overview: Overview; finished: boolean }) {
  const { store, setView } = useShopping();
  const { onTick, onEdit } = useActions();
  const { groups, trolley } = listGroups(overview);

  if (groups.length === 0 && trolley.length === 0) {
    return (
      <>
        {finished && <Finished />}
        <Message symbol="cart" title={t('shopping.emptyTitle')} text={t('shopping.emptyText')}>
          <Button title={t('shopping.chooseProducts')} onPress={() => setView('pick')} />
        </Message>
      </>
    );
  }

  return (
    <>
      {groups.map(({ shop, count, shelves }) => (
        <View key={shop ?? ''}>
          {(shop !== null || groups.length > 1) && (
            <View style={styles.heading} accessible accessibilityRole="header" accessibilityLabel={`${shop ?? t('shopping.anyShop')}, ${count}`}>
              {shop === null ? <Txt variant="headline">{t('shopping.anyShop')}</Txt> : <ShopTag shop={shop} />}
              <Txt tone="secondary">{count}</Txt>
            </View>
          )}
          <View style={[kit.section, { backgroundColor: colors.cell }]}>
            {shelves.map(({ category, products }) => (
              <View key={category}>
                <View style={[styles.shelf, { backgroundColor: colors.fill }]}>
                  <Txt variant="subheadline" tone="secondary" accessibilityRole="header" style={styles.bold}>
                    {shelfName(category)}
                  </Txt>
                </View>
                {products.map((product) => (
                  <ListRow key={product.name} product={product} onTick={onTick} onEdit={onEdit} />
                ))}
              </View>
            ))}
          </View>
        </View>
      ))}
      {finished && <Finished />}
      {groups.length > 0 && (
        <Txt variant="subheadline" tone="secondary" style={styles.hint}>
          {t('shopping.hint')}
        </Txt>
      )}
      {trolley.length > 0 && (
        <>
          <Section header={t('shopping.trolley', { count: trolley.length })}>
            {trolley.map((product) => (
              <ListRow key={product.name} product={product} onTick={onTick} onEdit={onEdit} />
            ))}
          </Section>
          <Button title={t('shopping.finish')} onPress={() => store.finish(randomUUID(), t('shopping.finish'))} />
        </>
      )}
    </>
  );
}

/** Takes the place of the button that ended the trip. */
function Finished() {
  const { store } = useShopping();

  return (
    <Section>
      <View style={kit.row} accessible accessibilityRole="alert" accessibilityLabel={t('shopping.finished')}>
        <SymbolView name="checkmark.circle.fill" size={24} tintColor={colors.tint} />
        <Txt style={kit.grow}>{t('shopping.finished')}</Txt>
      </View>
      <Pressable accessibilityRole="button" onPress={() => store.undo()} style={kit.row}>
        <Txt tone="tint">{t('shopping.undo')}</Txt>
      </Pressable>
    </Section>
  );
}

function Heading({ title, children }: { title: string; children?: ReactNode }) {
  return (
    <View style={styles.heading}>
      <Txt variant="headline" accessibilityRole="header" style={kit.grow}>
        {title}
      </Txt>
      {children}
    </View>
  );
}

/** Says when the list may be out of date, and that nothing gets lost. */
function Connection({ state: { connection, pending } }: { state: ShoppingState }) {
  if (connection === 'ok') {
    return null;
  }
  const text = connection === 'waiting' ? t('shopping.serverWaiting') : t(pending > 0 ? 'shopping.offlineWaiting' : 'shopping.offline');

  return (
    <View style={styles.connection} accessible accessibilityRole="alert" accessibilityLabel={text}>
      <SymbolView name="wifi.exclamationmark" size={20} tintColor={colors.secondary} />
      <Txt variant="subheadline" tone="secondary" style={kit.grow}>
        {text}
      </Txt>
    </View>
  );
}

function NotLoaded({ state: { error }, onRetry }: { state: ShoppingState; onRetry: () => void }) {
  if (error === null) {
    return <ActivityIndicator size="large" style={kit.message} />;
  }

  return error instanceof ApiError && error.status === 404 ? <NoList /> : <LoadError error={error} onRetry={onRetry} />;
}

/** The server answers the same for people without a family and when it has no shopping list. */
function NoList() {
  const credentials = useCredentials();
  const { data: me, run } = useLoad(fetchMe);

  useLoadOnReturn(run);

  return me !== null && me.family === null ? <NoFamily credentials={credentials} /> : <Message symbol="cart" title={t('shopping.missingTitle')} text={t('shopping.missingText')} />;
}

const styles = StyleSheet.create({
  bold: { fontWeight: '600' },
  shrink: { flexShrink: 1 },
  heading: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 12, minHeight: 44, paddingHorizontal: 16 },
  headingAction: { minHeight: 44, justifyContent: 'center' },
  shelf: { paddingHorizontal: 16, paddingVertical: 6 },
  hint: { paddingHorizontal: 16 },
  add: { minHeight: 56, borderRadius: 20, borderCurve: 'continuous', flexDirection: 'row', alignItems: 'center', gap: 12, paddingHorizontal: 16, paddingVertical: 10 },
  connection: { flexDirection: 'row', alignItems: 'center', gap: 10, paddingHorizontal: 16 },
});
