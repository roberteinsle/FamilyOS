import { ApiError, fetchShopping, sendShopping } from '../api';
import type { Overview, Product } from '../shopping';
import { type Saved, ShoppingStore } from '../shopping-store';

jest.mock('../api', () => ({ ...jest.requireActual('../api'), fetchShopping: jest.fn(), sendShopping: jest.fn() }));

const load = jest.mocked(fetchShopping);
const send = jest.mocked(sendShopping);

const milk: Product = { name: 'Milch', category: 'dairy', shop: null, brand: null, quantity: 1, note: null, got: false, times_bought: 0, days_since: null, due: false, starter: false };
const server: Overview = { products: [milk], shops: ['Aldi'] };
const credentials = { serverUrl: 'https://familyos.example.com', token: '7|secret' };

function setUp(saved: Saved | null = null, token = credentials.token) {
  const disk = { saved, load: () => disk.saved, save: (next: Saved) => void (disk.saved = next) };
  const on = { signedOut: jest.fn(), refused: jest.fn() };
  const store = new ShoppingStore({ ...credentials, token }, disk, on);
  store.start();

  return { disk, on, store };
}
const quantity = (store: ShoppingStore) => store.getState().overview?.products[0].quantity;
const settle = () => jest.advanceTimersByTimeAsync(0);

beforeEach(() => {
  jest.useFakeTimers();
  jest.resetAllMocks();
  load.mockResolvedValue(server);
  send.mockResolvedValue(null);
});
afterEach(() => jest.useRealTimers());

test('shows a tap at once and sends it', async () => {
  const { store } = setUp();
  await store.refresh();
  store.commit([{ name: 'Milch', quantity: 2 }], 'Milch');
  expect(quantity(store)).toBe(2);
  await settle();
  expect(send).toHaveBeenCalledWith(expect.anything(), { kind: 'change', change: { name: 'Milch', quantity: 2 } });
  expect(store.getState()).toMatchObject({ pending: 0, connection: 'ok', undo: 'Milch' });
  store.stop();
});

test('keeps changes without signal, across a restart, and sends them in order', async () => {
  const first = setUp();
  await first.store.refresh();
  send.mockRejectedValue(new ApiError(0, 'offline'));
  first.store.commit([{ name: 'Milch', got: true }], 'Milch');
  await settle();
  first.store.finish('trip', 'Fertig');
  expect(first.store.getState()).toMatchObject({ pending: 2, connection: 'offline', finished: true });
  first.store.stop();
  // The token is never written down.
  expect(JSON.stringify(first.disk.saved)).not.toContain('secret');

  send.mockReset().mockResolvedValue(null);
  const second = setUp(first.disk.saved);
  expect(second.store.getState()).toMatchObject({ pending: 2, overview: { products: [{ quantity: null, times_bought: 1 }] } });
  await settle();
  expect(send.mock.calls.map(([, entry]) => entry.kind)).toEqual(['change', 'finish']);
  expect(second.store.getState().pending).toBe(0);
  second.store.stop();
});

test('tries again on its own after the server had trouble', async () => {
  const { store } = setUp();
  await store.refresh();
  send.mockRejectedValueOnce(new ApiError(503, ''));
  store.commit([{ name: 'Milch', quantity: 5 }], 'Milch');
  await settle();
  expect(store.getState()).toMatchObject({ pending: 1, connection: 'waiting' });
  await jest.advanceTimersByTimeAsync(5_000);
  expect(store.getState()).toMatchObject({ pending: 0, connection: 'ok' });
  store.stop();
});

test('drops a refused change, says so and shows what the server has', async () => {
  const { store, on } = setUp();
  await store.refresh();
  send.mockRejectedValueOnce(new ApiError(422, 'Too many products'));
  store.commit([{ name: 'Milch', quantity: 5 }], 'Milch');
  await settle();
  expect(on.refused).toHaveBeenCalledTimes(1);
  expect(quantity(store)).toBe(1);
  expect(store.getState().pending).toBe(0);
  store.stop();
});

test('an answer from before a tap does not undo it', async () => {
  const { store } = setUp();
  await store.refresh();
  let answer: (overview: Overview) => void = () => undefined;
  load.mockReturnValueOnce(new Promise((resolve) => (answer = resolve)));
  const refreshing = store.refresh();
  store.commit([{ name: 'Milch', quantity: 4 }], 'Milch');
  await settle();
  answer(server);
  await refreshing;
  expect(quantity(store)).toBe(4);
  store.stop();
});

test('takes back step by step, a finished trip included', async () => {
  const { store } = setUp();
  await store.refresh();
  store.commit([{ name: 'Milch', quantity: 2 }], 'a');
  store.commit([{ name: 'Milch', got: true }], 'b');
  store.finish('trip', 'c');
  expect(quantity(store)).toBeNull();
  store.undo();
  expect(store.getState()).toMatchObject({ undo: 'b', finished: false, overview: { products: [{ quantity: 2, got: true }] } });
  store.undo();
  store.undo();
  expect(store.getState()).toMatchObject({ undo: null, overview: { products: [{ quantity: 1, got: false }] } });
  await settle();
  expect(send.mock.calls.map(([, entry]) => entry.kind)).toEqual(['change', 'change', 'finish', 'undo', 'change', 'change']);
  store.stop();
});

test('never shows the list of another account and ends with the sign-in', async () => {
  load.mockRejectedValue(new ApiError(401, ''));
  const { store, on } = setUp({ owner: `${credentials.serverUrl}#7`, overview: server, queue: [] }, '8|other');
  expect(store.getState().overview).toBeNull();
  await store.refresh();
  expect(on.signedOut).toHaveBeenCalled();
  store.stop();
});
