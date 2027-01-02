import { answerAiConsent, signInWithCode } from '../api';

const fetchMock = jest.fn();
const server = 'https://familyos.example.com';

beforeEach(() => {
  fetchMock.mockReset();
  global.fetch = fetchMock;
});

test('the code becomes the sign-in of the app', async () => {
  fetchMock.mockResolvedValueOnce({ ok: true, status: 201, json: async () => ({ data: { token: '1|sample' } }) });

  expect(await signInWithCode(server, 'review@example.com', 'sample-code', 'iPhone')).toEqual({ serverUrl: server, token: '1|sample' });
  expect(fetchMock.mock.calls[0][0]).toBe(`${server}/api/auth/code`);
  expect(JSON.parse(fetchMock.mock.calls[0][1].body)).toEqual({ email: 'review@example.com', code: 'sample-code', device_name: 'iPhone' });
});

test('the answer names the provider the person was asked about', async () => {
  fetchMock.mockResolvedValueOnce({ ok: true, status: 200, json: async () => ({ data: {} }) });
  await answerAiConsent({ serverUrl: server, token: '1|sample' }, 'openai', false);

  expect(fetchMock.mock.calls[0][1].method).toBe('PUT');
  expect(JSON.parse(fetchMock.mock.calls[0][1].body)).toEqual({ provider: 'openai', allowed: false });
});
