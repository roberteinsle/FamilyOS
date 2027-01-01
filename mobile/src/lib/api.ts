/** Client for the JSON API of a FamilyOS server (handbuch/API.md). */

import { language } from '@/i18n';

/** Must match InstanceService::API_VERSION on the server. */
export const API_VERSION = 1;

const TIMEOUT_MS = 15_000;

export type Credentials = { serverUrl: string; token: string };

export type LegalType = 'imprint' | 'privacy' | 'terms';

export type Instance = { name: string; api_version?: number; legal: Partial<Record<LegalType, string>>; push?: { app_push?: boolean } };

export type Me = { email: string; member: { id: string; name: string } | null; family: { id: string; name: string } | null };

/** `amount_max` is the upper end of a range such as "1–2 slices"; older servers leave it out. */
export type Ingredient = { amount: number | null; amount_max?: number | null; unit: string | null; name: string; note: string | null };

export type Recipe = {
  id: string;
  title: string;
  description: string | null;
  source_url: string | null;
  portions: number;
  prep_minutes: number | null;
  ingredients: Ingredient[];
  steps: string[];
  tags: string[];
  stars: number | null;
  image_url: string | null;
  thumb_url: string | null;
  /** The photo was made by an AI, which people are told. */
  image_generated?: boolean;
};

/** What was read from a shared link; the fields are the ones POST /recipes takes. */
export type RecipeDraft = Pick<Recipe, 'title' | 'description' | 'source_url' | 'portions' | 'prep_minutes' | 'ingredients' | 'steps' | 'tags'> & { category: string };

export type RecipeImport = {
  id: string;
  kind: 'link' | 'text' | 'photo';
  status: 'reading' | 'ready' | 'failed';
  source_url: string | null;
  error_message: string | null;
  /** Preview of the video or page; becomes the photo of the recipe. Missing on older servers. */
  image_url?: string | null;
  image_generated?: boolean;
  draft: RecipeDraft | null;
};

/** status 0: the server was not reachable. */
export class ApiError extends Error {
  constructor(
    readonly status: number,
    message: string,
    readonly fields: Record<string, string[]> = {},
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

async function request<T>(serverUrl: string, method: string, path: string, options: { token?: string; body?: unknown } = {}): Promise<T> {
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), TIMEOUT_MS);

  try {
    const response = await fetch(`${serverUrl}/api${path}`, {
      method,
      headers: {
        Accept: 'application/json',
        'Accept-Language': language,
        ...(options.body === undefined ? {} : { 'Content-Type': 'application/json' }),
        ...(options.token ? { Authorization: `Bearer ${options.token}` } : {}),
      },
      body: options.body === undefined ? undefined : JSON.stringify(options.body),
      // The token alone signs the app in; a stray cookie must not.
      credentials: 'omit',
      signal: controller.signal,
    });
    const json = (await response.json().catch(() => null)) as { data?: T; message?: string; errors?: Record<string, string[]> } | null;

    if (!response.ok) {
      throw new ApiError(response.status, json?.message ?? '', json?.errors);
    }

    return json?.data as T;
  } catch (error) {
    throw error instanceof ApiError ? error : new ApiError(0, String(error));
  } finally {
    clearTimeout(timer);
  }
}

export const fetchInstance = (serverUrl: string) => request<Instance>(serverUrl, 'GET', '/instance');

export const requestLink = (serverUrl: string, email: string, challenge: string) =>
  request<unknown>(serverUrl, 'POST', '/auth/magic-link', { body: { email, code_challenge: challenge } });

export const acceptInvitation = (serverUrl: string, token: string, challenge: string) =>
  request<unknown>(serverUrl, 'POST', `/invitations/${encodeURIComponent(token)}`, { body: { code_challenge: challenge } });

export const exchangeLink = async (serverUrl: string, token: string, verifier: string, deviceName: string, ageConfirmed: boolean) =>
  (
    await request<{ token: string }>(serverUrl, 'POST', '/auth/token', {
      body: { token, code_verifier: verifier, device_name: deviceName, ...(ageConfirmed ? { age_confirmed: true } : {}) },
    })
  ).token;

export const signOut = ({ serverUrl, token }: Credentials) => request<void>(serverUrl, 'DELETE', '/auth/token', { token });

export const registerPushDevice = ({ serverUrl, token }: Credentials, deviceToken: string) =>
  request<void>(serverUrl, 'PUT', '/push-device', { token, body: { device_token: deviceToken } });

export const deleteAccount = ({ serverUrl, token }: Credentials, confirmation: string) =>
  request<void>(serverUrl, 'DELETE', '/me', { token, body: { confirmation } });

export const fetchMe = ({ serverUrl, token }: Credentials) => request<Me>(serverUrl, 'GET', '/me', { token });

export const fetchRecipes = ({ serverUrl, token }: Credentials) => request<Recipe[]>(serverUrl, 'GET', '/recipes?sort=title', { token });

export const fetchRecipe = ({ serverUrl, token }: Credentials, id: string) =>
  request<Recipe>(serverUrl, 'GET', `/recipes/${encodeURIComponent(id)}`, { token });

export const fetchImports = ({ serverUrl, token }: Credentials) => request<RecipeImport[]>(serverUrl, 'GET', '/recipe-imports', { token });

export const fetchImport = ({ serverUrl, token }: Credentials, id: string) =>
  request<RecipeImport>(serverUrl, 'GET', `/recipe-imports/${encodeURIComponent(id)}`, { token });

export const discardImport = ({ serverUrl, token }: Credentials, id: string) =>
  request<void>(serverUrl, 'DELETE', `/recipe-imports/${encodeURIComponent(id)}`, { token });

/** The recipe takes the ID of the import, so saving again after a lost answer does not create a second one. */
export async function saveImport(credentials: Credentials, id: string, draft: RecipeDraft): Promise<Recipe> {
  const recipe = await request<Recipe>(credentials.serverUrl, 'POST', '/recipes', { token: credentials.token, body: { ...draft, id, import: id } });
  // The server removes the import with this, older ones do not. Saved is saved: a draft that stays behind disappears on its own later.
  await discardImport(credentials, id).catch(() => undefined);

  return recipe;
}

/** Photos need the token too. It is only ever sent to the own server. */
export function imageSource({ serverUrl, token }: Credentials, url: string) {
  return url.startsWith(`${serverUrl}/`) ? { uri: url, headers: { Authorization: `Bearer ${token}` } } : null;
}
