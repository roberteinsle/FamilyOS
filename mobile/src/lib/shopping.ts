/** The shopping list as plain data, with the same rules as the website (resources/js/shopping.js). */

import { fold } from './text';

/** In the order of a walk through the shop, as ShoppingProduct::CATEGORIES on the server. */
export const CATEGORIES = ['produce', 'bakery', 'meat_fish', 'dairy', 'frozen', 'pantry', 'snacks', 'drinks', 'household', 'drugstore', 'baby_pet', 'other'] as const;

export type Category = (typeof CATEGORIES)[number];

export type Product = {
  name: string;
  category: Category;
  shop: string | null;
  brand: string | null;
  /** null: not on the list. */
  quantity: number | null;
  note: string | null;
  /** In the trolley. */
  got: boolean;
  times_bought: number;
  days_since: number | null;
  /** Probably needed again. */
  due: boolean;
  /** Suggestion for families that have not bought much yet. */
  starter: boolean;
};

export type Overview = { products: Product[]; shops: string[] };

/** Names the wanted result for one product, so sending it twice does no harm. */
export type Change = { name: string; hidden?: boolean } & Partial<Pick<Product, 'got' | 'note' | 'shop' | 'brand' | 'category'>> & { quantity?: number };

/** What waits until the server has it. */
export type Entry = { kind: 'change'; change: Change } | { kind: 'finish'; id: string } | { kind: 'undo'; id: string; changes: Change[] };

export const MAX_QUANTITY = 99;
const MAX_OFTEN = 24;
/** With fewer suggestions than this, those for new families help out. */
const FEW = 8;
const MAX_FOUND = 10;

export const same = (a: string, b: string) => a.toLowerCase() === b.toLowerCase();

export const findProduct = (products: Product[], name: string) => products.find((product) => same(product.name, name));

/** Still to be found in the shop. */
export const isOpen = (product: Product) => product.quantity !== null && !product.got;

export const tidy = (text: string) => text.trim().replace(/\s+/g, ' ');

const newProduct = (name: string): Product => ({
  name, category: 'other', shop: null, brand: null, quantity: null, note: null, got: false, times_bought: 0, days_since: null, due: false, starter: false,
});

function applyChange({ products, shops }: Overview, change: Change): Overview {
  const known = findProduct(products, change.name);
  if (change.hidden) {
    return { shops, products: products.filter((product) => product !== known) };
  }
  if (known === undefined && !change.quantity && change.hidden !== false) {
    return { products, shops };
  }
  const product = { ...(known ?? newProduct(change.name)) };
  if (change.shop !== undefined) product.shop = change.shop;
  if (change.brand !== undefined) product.brand = change.brand;
  if (change.category !== undefined) product.category = change.category;
  if (change.quantity === 0) {
    Object.assign(product, { quantity: null, note: null, got: false });
  } else if (change.quantity !== undefined || product.quantity !== null) {
    product.quantity = change.quantity ?? product.quantity;
    product.got = change.got ?? product.got;
    product.note = change.note !== undefined ? change.note : product.note;
  }
  const { shop } = change;

  return {
    products: known === undefined ? [...products, product] : products.map((other) => (other === known ? product : other)),
    shops: shop && !shops.some((other) => same(other, shop)) ? [shop, ...shops] : shops,
  };
}

/** What the server will do with an entry, for showing it before the answer is there. */
export function apply(overview: Overview, entry: Entry): Overview {
  switch (entry.kind) {
    case 'change':
      return applyChange(overview, entry.change);
    case 'undo':
      return entry.changes.reduce(applyChange, overview);
    case 'finish':
      return {
        ...overview,
        products: overview.products.map((product) =>
          product.got ? { ...product, quantity: null, note: null, got: false, times_bought: product.times_bought + 1, days_since: 0, due: false } : product,
        ),
      };
  }
}

/**
 * Changes that take these back. Shop, brand and shelf only where they were touched:
 * the server may know a better shelf by now than this iPhone.
 */
export function inverse(products: Product[], changes: Change[]): Change[] {
  return changes.map((change) => {
    const product = findProduct(products, change.name);
    if (product === undefined) {
      return { name: change.name, quantity: 0 };
    }

    return {
      name: product.name,
      quantity: product.quantity ?? 0,
      got: product.got,
      note: product.note,
      ...(change.shop !== undefined || change.hidden ? { shop: product.shop } : {}),
      ...(change.brand !== undefined || change.hidden ? { brand: product.brand } : {}),
      ...(change.category !== undefined ? { category: product.category } : {}),
      ...(change.hidden ? { hidden: false } : {}),
    };
  });
}

/** One more of a product; one that was in the trolley starts again at one. */
export const oneMore = (product: Product): Change => ({
  name: product.name, quantity: isOpen(product) ? Math.min(MAX_QUANTITY, (product.quantity ?? 0) + 1) : 1, got: false,
});

export type Wanted = { name: string; quantity: number; shop: string | null };

/** "2 oat milk Aldi" becomes amount, name and shop. */
export function parseWanted(input: string, shops: string[]): Wanted {
  let quantity = 1;
  let shop: string | null = null;
  let name = tidy(input).replace(/^(\d{1,2})\s*[x×]?\s+(?=\S)|\s+(\d{1,2})\s*[x×]?$/i, (_, before?: string, after?: string) => {
    quantity = Math.max(1, Number(before ?? after));

    return '';
  });
  for (const known of [...shops].sort((a, b) => b.length - a.length)) {
    const lower = name.toLowerCase();
    const key = known.toLowerCase();
    if (lower.endsWith(` ${key}`)) {
      name = name.slice(0, -key.length - 1);
    } else if (lower.startsWith(`${key} `)) {
      name = name.slice(key.length + 1);
    } else {
      continue;
    }
    shop = known;
    break;
  }
  name = name.trim();

  return { quantity, shop, name: name.charAt(0).toUpperCase() + name.slice(1) };
}

/** Puts something typed on the list, on top of what is there already. */
export function wantedChange({ products }: Overview, { name, quantity, shop }: Wanted): Change {
  const known = findProduct(products, name);
  const there = known !== undefined && isOpen(known) ? (known.quantity ?? 0) : 0;

  return { name: known?.name ?? name, quantity: Math.min(MAX_QUANTITY, there + quantity), got: false, ...(shop === null ? {} : { shop }) };
}

const byName = (a: Product, b: Product) => a.name.localeCompare(b.name);
const mostBought = (a: Product, b: Product) => b.times_bought - a.times_bought || byName(a, b);

export function search({ products, shops }: Overview, input: string): { wanted: Wanted | null; found: Product[] } {
  const wanted = parseWanted(input, shops);
  const key = fold(wanted.name);
  if (key === '') {
    return { wanted: null, found: [] };
  }
  const starts = (product: Product) => Number(fold(product.name).startsWith(key));
  const found = products
    .filter((product) => fold(product.name).includes(key))
    .sort((a, b) => Number(same(b.name, wanted.name)) - Number(same(a.name, wanted.name)) || starts(b) - starts(a) || mostBought(a, b))
    .slice(0, MAX_FOUND);
  const exact = found.some((product) => same(product.name, wanted.name));

  return { wanted: exact && wanted.quantity === 1 && wanted.shop === null ? null : wanted, found };
}

export type PickGroup = { key: 'recent' | 'due' | 'often' | 'starter'; products: Product[] };

/** What to choose from without typing. */
export function pickGroups(products: Product[], recent: string[]): PickGroup[] {
  const due = products.filter((product) => product.due).sort(mostBought);
  const often = products.filter((product) => product.times_bought > 0 && !product.due).sort(mostBought).slice(0, MAX_OFTEN);
  const starter = due.length + often.length < FEW ? products.filter((product) => product.starter && !product.due && product.times_bought === 0) : [];
  const shown = new Set([...due, ...often, ...starter]);
  const added = recent.map((name) => findProduct(products, name)).filter((product) => product !== undefined && !shown.has(product)) as Product[];
  const groups: PickGroup[] = [
    { key: 'recent', products: added },
    { key: 'due', products: due },
    { key: 'often', products: often },
    { key: 'starter', products: starter },
  ];

  return groups.filter((group) => group.products.length > 0);
}

/** shop null: it does not matter where. */
export type ShopGroup = { shop: string | null; count: number; shelves: { category: Category; products: Product[] }[] };

/** One group per shop, inside it the shelves in the order of a walk through the shop. */
export function listGroups({ products, shops }: Overview): { groups: ShopGroup[]; trolley: Product[] } {
  const open = products.filter(isOpen).sort(byName);
  const groups = [...shops, null]
    .map((shop) => ({ shop, items: open.filter((product) => (shop === null ? !product.shop : product.shop !== null && same(product.shop, shop))) }))
    .filter(({ items }) => items.length > 0)
    .map(({ shop, items }) => ({
      shop,
      count: items.length,
      shelves: CATEGORIES.map((category) => ({ category, products: items.filter((product) => product.category === category) })).filter((shelf) => shelf.products.length > 0),
    }));

  return { groups, trolley: products.filter((product) => product.got).sort(byName) };
}
