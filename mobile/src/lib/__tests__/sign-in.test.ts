import { createHash } from 'node:crypto';

import { imageSource } from '../api';
import { openLink, requestLink } from '../sign-in';
import { pendingSlot } from '../storage';

const mockStore = new Map<string, string>();

jest.mock('expo-secure-store', () => ({
  AFTER_FIRST_UNLOCK_THIS_DEVICE_ONLY: 1,
  getItemAsync: async (key: string) => mockStore.get(key) ?? null,
  setItemAsync: async (key: string, value: string) => void mockStore.set(key, value),
  deleteItemAsync: async (key: string) => void mockStore.delete(key),
}));
jest.mock('expo-crypto', () => ({
  CryptoDigestAlgorithm: { SHA256: 'SHA-256' },
  getRandomBytesAsync: async (count: number) => new Uint8Array(jest.requireActual('node:crypto').randomBytes(count)),
  digestStringAsync: async (_: string, text: string) => jest.requireActual('node:crypto').createHash('sha256').update(text).digest('hex'),
}));

const server = 'https://familyos.example.com';
const fetchMock = jest.fn();

function answer(status: number, body: unknown) {
  fetchMock.mockResolvedValueOnce({ ok: status < 300, status, json: async () => body });
}
const sentBody = (call: number) => JSON.parse(fetchMock.mock.calls[call][1].body);

beforeEach(() => {
  mockStore.clear();
  fetchMock.mockReset();
  global.fetch = fetchMock;
});

test('sends only the hash of the secret and proves it when the link is opened', async () => {
  answer(202, { data: {} });
  await requestLink(server, 'erika@example.com');
  const verifier = (await pendingSlot.load())?.verifier ?? '';

  expect(verifier).toMatch(/^[a-f0-9]{64}$/);
  expect(sentBody(0)).toEqual({ email: 'erika@example.com', code_challenge: createHash('sha256').update(verifier).digest('hex') });

  answer(201, { data: { token: '1|secret' } });
  await expect(openLink('a'.repeat(64), 'iPhone', false)).resolves.toEqual({ status: 'signedIn', credentials: { serverUrl: server, token: '1|secret' } });
  expect(sentBody(1)).toEqual({ token: 'a'.repeat(64), code_verifier: verifier, device_name: 'iPhone' });
  expect(await pendingSlot.load()).toBeNull();
});

test('does not send a link this app never asked for', async () => {
  await expect(openLink('a'.repeat(64), 'iPhone', false)).resolves.toEqual({ status: 'invalid' });
  expect(fetchMock).not.toHaveBeenCalled();
});

test('asks for the age and keeps the secret for the second try', async () => {
  await pendingSlot.save({ serverUrl: server, verifier: 'v' });
  answer(422, { message: 'x', errors: { age_confirmed: ['x'] } });
  await expect(openLink('a'.repeat(64), 'iPhone', false)).resolves.toEqual({ status: 'needsAge', serverUrl: server });

  answer(201, { data: { token: 't' } });
  await openLink('a'.repeat(64), 'iPhone', true);
  expect(sentBody(1)).toMatchObject({ code_verifier: 'v', age_confirmed: true });
});

test('tells a dead link from a missing connection', async () => {
  await pendingSlot.save({ serverUrl: server, verifier: 'v' });
  answer(410, { message: 'x' });
  await expect(openLink('a'.repeat(64), 'iPhone', false)).resolves.toEqual({ status: 'invalid' });

  fetchMock.mockRejectedValueOnce(new TypeError('offline'));
  await expect(openLink('a'.repeat(64), 'iPhone', false)).rejects.toMatchObject({ status: 0 });
});

test('never sends the token to another server for photos', () => {
  const credentials = { serverUrl: server, token: 't' };

  expect(imageSource(credentials, `${server}/api/recipes/1/image/thumb`)).toMatchObject({ headers: { Authorization: 'Bearer t' } });
  expect(imageSource(credentials, 'https://familyos.example.com.evil.example/x')).toBeNull();
});
