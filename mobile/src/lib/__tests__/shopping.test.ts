import { apply, type Change, type Entry, inverse, listGroups, type Overview, parseWanted, pickGroups, type Product, search, wantedChange } from '../shopping';

const product = (name: string, more: Partial<Product> = {}): Product => ({
  name, category: 'other', shop: null, brand: null, quantity: null, note: null, got: false, times_bought: 0, days_since: null, due: false, starter: false, ...more,
});
const shops = ['Aldi', 'Edeka', 'Aldi Nord'];
const change = (values: Change): Entry => ({ kind: 'change', change: values });
const names = (products: Product[]) => products.map(({ name }) => name);

test.each([
  ['2 oat milk Aldi', { quantity: 2, name: 'Oat milk', shop: 'Aldi' }],
  ['edeka  Brot 3x', { quantity: 3, name: 'Brot', shop: 'Edeka' }],
  ['Milch Aldi Nord', { quantity: 1, name: 'Milch', shop: 'Aldi Nord' }],
  ['Aldi', { quantity: 1, name: 'Aldi', shop: null }],
  ['0 Eier', { quantity: 1, name: 'Eier', shop: null }],
  ['  ', { quantity: 1, name: '', shop: null }],
])('understands "%s"', (input, expected) => {
  expect(parseWanted(input, shops)).toEqual(expected);
});

test('adds what was typed to the amount on the list and keeps the known spelling', () => {
  const overview: Overview = { shops, products: [product('Milch', { quantity: 2 }), product('Brot', { quantity: 4, got: true })] };
  expect(wantedChange(overview, { name: 'MILCH', quantity: 3, shop: 'Aldi' })).toEqual({ name: 'Milch', quantity: 5, got: false, shop: 'Aldi' });
  expect(wantedChange(overview, { name: 'Brot', quantity: 1, shop: null })).toEqual({ name: 'Brot', quantity: 1, got: false });
});

test('changes only what an entry names', () => {
  const before: Overview = { shops, products: [product('Milch', { quantity: 1, shop: 'Aldi', note: '1 l' })] };
  const after = apply(before, change({ name: 'milch', quantity: 2, shop: 'Hofladen' }));
  expect(after).toEqual({ shops: ['Hofladen', ...shops], products: [product('Milch', { quantity: 2, shop: 'Hofladen', note: '1 l' })] });
  expect(before.products[0].quantity).toBe(1);
  expect(apply(after, change({ name: 'Milch', quantity: 0 })).products[0]).toMatchObject({ quantity: null, note: null, shop: 'Hofladen' });
  expect(apply(after, change({ name: 'Milch', hidden: true })).products).toEqual([]);
  expect(apply(before, change({ name: 'Neu', shop: 'Aldi' }))).toEqual(before);
});

test('finishing buys only what is in the trolley, and can be taken back', () => {
  const before: Overview = { shops, products: [product('Milch', { quantity: 2, got: true, note: 'fettarm' }), product('Brot', { quantity: 1 })] };
  const bought = apply(before, { kind: 'finish', id: 'a' });
  expect(bought.products).toEqual([product('Milch', { times_bought: 1, days_since: 0 }), product('Brot', { quantity: 1 })]);
  const back = apply(bought, { kind: 'undo', id: 'a', changes: inverse(before.products, [{ name: 'Milch' }]) });
  expect(back.products[0]).toMatchObject({ quantity: 2, got: true, note: 'fettarm' });
});

test.each<Change>([{ name: 'Milch', quantity: 0 }, { name: 'Milch', got: true }, { name: 'Milch', shop: null, brand: 'B' }, { name: 'Milch', category: 'dairy' }, { name: 'Milch', hidden: true }])(
  'takes back %j',
  (values) => {
    const before: Overview = { shops, products: [product('Milch', { quantity: 3, note: 'n', shop: 'Aldi', brand: 'A' })] };
    const back = inverse(before.products, [values]).reduce((overview, undo) => apply(overview, change(undo)), apply(before, change(values)));
    expect(back).toEqual(before);
  },
);

test('does not send a shelf back that nobody touched', () => {
  expect(inverse([product('Milch')], [{ name: 'Milch', quantity: 1 }])[0]).not.toHaveProperty('category');
});

test('sorts the list by shop and shelf, without a shop last', () => {
  const overview: Overview = {
    shops,
    products: [
      product('Seife', { quantity: 1, category: 'drugstore' }),
      product('Nudeln', { quantity: 1, category: 'pantry', shop: 'Edeka' }),
      product('Birnen', { quantity: 1, category: 'produce', shop: 'edeka' }),
      product('Äpfel', { quantity: 1, category: 'produce', shop: 'Edeka' }),
      product('Milch', { quantity: 1, category: 'dairy', shop: 'Aldi' }),
      product('Brot', { quantity: 1, got: true, shop: 'Aldi' }),
      product('Eier'),
    ],
  };
  const { groups, trolley } = listGroups(overview);
  expect(groups.map(({ shop, count, shelves }) => [shop, count, ...shelves.map((shelf) => [shelf.category, ...names(shelf.products)])])).toEqual([
    ['Aldi', 1, ['dairy', 'Milch']],
    ['Edeka', 3, ['produce', 'Äpfel', 'Birnen'], ['pantry', 'Nudeln']],
    [null, 1, ['drugstore', 'Seife']],
  ]);
  expect(names(trolley)).toEqual(['Brot']);
});

test('suggests what is due first, then the usual, and help for new families', () => {
  const products = [product('Milch', { due: true, times_bought: 3 }), product('Brot', { times_bought: 2 }), product('Eier', { times_bought: 5 }), product('Salz', { starter: true }), product('Kerzen'), product('Zimt')];
  expect(pickGroups(products, ['Kerzen', 'Milch']).map((group) => [group.key, ...names(group.products)])).toEqual([
    ['recent', 'Kerzen'], ['due', 'Milch'], ['often', 'Eier', 'Brot'], ['starter', 'Salz'],
  ]);
  const regular = Array.from({ length: 8 }, (_, index) => product(`P${index}`, { times_bought: 1 }));
  expect(pickGroups([...regular, product('Salz', { starter: true })], []).map(({ key }) => key)).toEqual(['often']);
});

test('finds products and offers to add what is new', () => {
  const overview: Overview = { shops, products: [product('Käse'), product('Reibekäse', { times_bought: 9 }), product('Milch')] };
  expect(search(overview, 'kase')).toEqual({ wanted: { name: 'Kase', quantity: 1, shop: null }, found: [overview.products[0], overview.products[1]] });
  expect(search(overview, 'käse').wanted).toBeNull();
  expect(search(overview, '2 Käse').wanted).toMatchObject({ quantity: 2 });
  expect(search(overview, ' ')).toEqual({ wanted: null, found: [] });
});
