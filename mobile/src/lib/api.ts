/** Client for the JSON API of a FamilyOS server (handbuch/API.md). */

import { language } from '@/i18n';

import type { Entry, Overview } from './shopping';

/** Must match InstanceService::API_VERSION on the server. */
export const API_VERSION = 1;

const TIMEOUT_MS = 15_000;

export type Credentials = { serverUrl: string; token: string };

export type LegalType = 'imprint' | 'privacy' | 'terms';

export type Instance = { name: string; api_version?: number; legal: Partial<Record<LegalType, string>>; push?: { app_push?: boolean }; code_login?: boolean };

export type Member = { id: string; name: string; role: 'parent' | 'child'; is_me: boolean };

export type Subtask = { id: string; title: string; completed_at: string | null };

export type Task = {
  id: string;
  title: string;
  notes: string | null;
  /** A day such as "2027-01-05". */
  due_on: string | null;
  /** Days between two dates of a repeating task; older servers leave it out. */
  repeat_days?: number | null;
  /** Empty: for everyone. */
  assignee_ids: string[];
  pinned_at: string | null;
  subtasks: Subtask[];
  images: { id: string; url: string; width: number; height: number }[];
  created_by_id: string | null;
  completed_at: string | null;
  completed_by_id: string | null;
};

/** The fields a person fills in; steps are only sent with a new task. */
export type TaskInput = Pick<Task, 'title' | 'notes' | 'due_on' | 'repeat_days' | 'assignee_ids'> & { pinned: boolean };

/** consent: null while the person has not been asked about this provider. */
export type AiUse = { provider: string; provider_name: string; consent: boolean | null };

/** `ai` is null when the family has no AI key and missing on older servers. */
export type Me = { email: string; member: Member | null; family: { id: string; name: string } | null; ai?: AiUse | null };

/** `amount_max` is the upper end of a range such as "1–2 slices"; older servers leave it out. */
export type Ingredient = { id?: string; amount: number | null; amount_max?: number | null; unit: string | null; name: string; note: string | null };

export type Recipe = {
  id: string;
  title: string;
  description: string | null;
  source_url: string | null;
  portions: number;
  prep_minutes: number | null;
  ingredients: Ingredient[];
  /** IDs of the ingredients ticked at first for the shopping list; null without one. Only for a single recipe, missing on older servers. */
  shopping_preselected?: string[] | null;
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

/** Only for the test account of app reviews. */
export const signInWithCode = async (serverUrl: string, email: string, code: string, deviceName: string): Promise<Credentials> => ({
  serverUrl,
  token: (await request<{ token: string }>(serverUrl, 'POST', '/auth/code', { body: { email, code, device_name: deviceName } })).token,
});

export const answerAiConsent = ({ serverUrl, token }: Credentials, provider: string, allowed: boolean) =>
  request<Me>(serverUrl, 'PUT', '/me/ai-consent', { token, body: { provider, allowed } });

export const signOut = ({ serverUrl, token }: Credentials) => request<void>(serverUrl, 'DELETE', '/auth/token', { token });

export const registerPushDevice = ({ serverUrl, token }: Credentials, deviceToken: string) =>
  request<void>(serverUrl, 'PUT', '/push-device', { token, body: { device_token: deviceToken } });

export const deleteAccount = ({ serverUrl, token }: Credentials, confirmation: string) =>
  request<void>(serverUrl, 'DELETE', '/me', { token, body: { confirmation } });

export const fetchMe = ({ serverUrl, token }: Credentials) => request<Me>(serverUrl, 'GET', '/me', { token });

export const fetchMembers = ({ serverUrl, token }: Credentials) => request<Member[]>(serverUrl, 'GET', '/members', { token });

export const fetchTasks = ({ serverUrl, token }: Credentials) => request<Task[]>(serverUrl, 'GET', '/tasks?sort=smart', { token });

/** The API has no address for a single task. */
export async function fetchTask(credentials: Credentials, id: string): Promise<Task> {
  const task = (await fetchTasks(credentials)).find((entry) => entry.id === id);
  if (task === undefined) {
    throw new ApiError(404, '');
  }

  return task;
}

const taskPath = (id: string) => `/tasks/${encodeURIComponent(id)}`;

const subtaskPath = (taskId: string, id: string) => `${taskPath(taskId)}/subtasks/${encodeURIComponent(id)}`;

/** The app picks the ID, so sending again after a lost answer does not create a second task. */
export const createTask = ({ serverUrl, token }: Credentials, task: TaskInput & { id: string; subtasks: { id: string; title: string }[] }) =>
  request<Task>(serverUrl, 'POST', '/tasks', { token, body: task });

export const updateTask = ({ serverUrl, token }: Credentials, id: string, task: TaskInput) => request<Task>(serverUrl, 'PATCH', taskPath(id), { token, body: task });

export const deleteTask = ({ serverUrl, token }: Credentials, id: string) => request<void>(serverUrl, 'DELETE', taskPath(id), { token });

export const setTaskDone = ({ serverUrl, token }: Credentials, id: string, done: boolean) =>
  request<Task>(serverUrl, done ? 'PUT' : 'DELETE', `${taskPath(id)}/done`, { token });

export const addSubtask = ({ serverUrl, token }: Credentials, taskId: string, subtask: { id: string; title: string }) =>
  request<Subtask>(serverUrl, 'POST', `${taskPath(taskId)}/subtasks`, { token, body: subtask });

export const renameSubtask = ({ serverUrl, token }: Credentials, taskId: string, { id, title }: { id: string; title: string }) =>
  request<Subtask>(serverUrl, 'PATCH', subtaskPath(taskId, id), { token, body: { title } });

export const deleteSubtask = ({ serverUrl, token }: Credentials, taskId: string, id: string) =>
  request<void>(serverUrl, 'DELETE', subtaskPath(taskId, id), { token });

export const setSubtaskDone = ({ serverUrl, token }: Credentials, taskId: string, id: string, done: boolean) =>
  request<Subtask>(serverUrl, done ? 'PUT' : 'DELETE', `${subtaskPath(taskId, id)}/done`, { token });

export const fetchRecipes = ({ serverUrl, token }: Credentials) => request<Recipe[]>(serverUrl, 'GET', '/recipes?sort=title', { token });

export const fetchRecipe = ({ serverUrl, token }: Credentials, id: string) =>
  request<Recipe>(serverUrl, 'GET', `/recipes/${encodeURIComponent(id)}`, { token });

/** Returns how many ingredients are on the shopping list now. */
export const shopIngredients = async ({ serverUrl, token }: Credentials, id: string, ingredientIds: string[]) =>
  (await request<{ added: number }>(serverUrl, 'POST', `/recipes/${encodeURIComponent(id)}/shopping`, { token, body: { ingredient_ids: ingredientIds } })).added;

export const fetchShopping = ({ serverUrl, token }: Credentials) => request<Overview>(serverUrl, 'GET', '/shopping', { token });

/** Sends one waiting change; all of them may be repeated. */
export const sendShopping = ({ serverUrl, token }: Credentials, entry: Entry): Promise<unknown> =>
  entry.kind === 'change'
    ? request(serverUrl, 'PUT', '/shopping/items', { token, body: entry.change })
    : entry.kind === 'finish'
      ? request(serverUrl, 'POST', '/shopping/trips', { token, body: { id: entry.id } })
      : request(serverUrl, 'DELETE', `/shopping/trips/${encodeURIComponent(entry.id)}`, { token });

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
