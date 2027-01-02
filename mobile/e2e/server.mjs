// Stand-in for a FamilyOS server with sample data, for the screenshots and the UI test (e2e/flow.yaml).
import { createServer } from 'node:http';

const port = 8088;
let ingredients = 0;
const ingredient = (amount, unit, name, note = null) => ({ id: `00000000-0000-4000-8000-${String(900 + ingredients++).padStart(12, '0')}`, amount, unit, name, note });
const recipe = (id, title, more) => ({
  id: `00000000-0000-4000-8000-00000000000${id}`, title, description: null, source_url: null, category: 'main', portions: 4, prep_minutes: null,
  ingredients: [], steps: [], tags: [], stars: null, ratings: [], image_url: null, thumb_url: null, ...more,
});
const recipes = [
  recipe(1, 'Apfelkuchen vom Blech', { prep_minutes: 60, stars: 5 }),
  recipe(2, 'Käsespätzle', {
    description: 'Schmeckt allen, auch den Kindern.', prep_minutes: 35, stars: 4.5, source_url: 'https://example.com/video',
    ingredients: [ingredient(500, 'g', 'Mehl'), ingredient(5, null, 'Eier'), ingredient(250, 'g', 'Bergkäse', 'gerieben'), ingredient(2, null, 'Zwiebeln'), ingredient(null, null, 'Salz')],
    steps: ['Mehl, Eier und Salz mit etwas Wasser zu einem zähen Teig schlagen.', 'Teig in kochendes Salzwasser schaben und abschöpfen, sobald die Spätzle oben schwimmen.', 'Mit dem Käse schichten und mit gerösteten Zwiebeln servieren.'],
  }),
  recipe(3, 'Linsensuppe', {
    prep_minutes: 45, stars: 4,
    ingredients: [ingredient(300, 'g', 'Tellerlinsen'), ingredient(3, null, 'Karotten'), ingredient(1, 'l', 'Gemüsebrühe')],
    steps: ['Karotten würfeln und kurz anbraten.', 'Linsen und Brühe dazugeben und 40 Minuten köcheln lassen.'],
  }),
  recipe(4, 'Pfannkuchen', { prep_minutes: 20 }),
];

const day = (offset) => new Date(Date.now() + offset * 86_400_000).toLocaleDateString('sv');
const members = [
  { id: '00000000-0000-4000-8000-000000000201', name: 'Erika', role: 'parent', is_me: true },
  { id: '00000000-0000-4000-8000-000000000202', name: 'Max', role: 'child', is_me: false },
];
const task = (id, title, more) => ({
  id: `00000000-0000-4000-8000-00000000030${id}`, title, notes: null, due_on: null, repeat_days: null, assignee_ids: [], pinned_at: null, subtasks: [], images: [],
  created_by_id: members[0].id, completed_at: null, completed_by_id: null, ...more,
});
const tasks = [
  task(1, 'Schwimmtasche packen', {
    pinned_at: new Date().toISOString(), due_on: day(1), assignee_ids: [members[1].id], notes: 'Öffnungszeiten: https://example.com/hallenbad',
    subtasks: [{ id: '00000000-0000-4000-8000-000000000401', title: 'Handtuch', completed_at: new Date().toISOString() }, { id: '00000000-0000-4000-8000-000000000402', title: 'Badehose', completed_at: null }],
  }),
  task(2, 'Bücher zurückbringen', { due_on: day(-2), assignee_ids: [members[0].id] }),
  task(3, 'Blumen gießen', { created_by_id: members[1].id }),
  task(4, 'Müll rausbringen', { completed_at: new Date().toISOString(), completed_by_id: members[1].id }),
];

// PUT and DELETE /api/tasks/{id}/done, POST /api/tasks
const changeTask = (method, path, body) => {
  if (method === 'POST' && path === '/api/tasks') {
    const { pinned, ...input } = JSON.parse(body);
    tasks.splice(1, 0, { ...task(0, ''), ...input, pinned_at: pinned ? new Date().toISOString() : null, subtasks: input.subtasks.map((step) => ({ ...step, completed_at: null })) });
    return tasks[1];
  }
  const entry = tasks.find(({ id }) => path === `/api/tasks/${id}/done`);
  return entry && Object.assign(entry, method === 'PUT' ? { completed_at: new Date().toISOString(), completed_by_id: members[0].id } : { completed_at: null, completed_by_id: null });
};

// The shopping list, GET /api/shopping and its changes.
const product = (name, category, more) => ({
  name, category, shop: null, brand: null, quantity: null, note: null, got: false, times_bought: 0, days_since: null, due: false, starter: false, ...more,
});
const shopping = {
  shops: ['Aldi', 'Edeka', 'dm'],
  products: [
    product('Milch', 'dairy', { shop: 'Aldi', brand: 'Bio', times_bought: 9, days_since: 8, due: true }),
    product('Bananen', 'produce', { shop: 'Aldi', times_bought: 7, days_since: 6, due: true }),
    product('Brot', 'bakery', { shop: 'Edeka', times_bought: 6, days_since: 1 }),
    product('Zahnpasta', 'drugstore', { shop: 'dm', times_bought: 2, days_since: 20, quantity: 2 }),
    product('Nudeln', 'pantry', { shop: 'Aldi', times_bought: 4, days_since: 3, quantity: 3 }),
    product('Äpfel', 'produce', { shop: 'Edeka', times_bought: 3, days_since: 4, quantity: 1 }),
    product('Butter', 'dairy', { starter: true }),
    product('Joghurt', 'dairy', { starter: true }),
  ],
};
let bought = [];
const changeShopping = ({ name, ...change }) => {
  let entry = shopping.products.find((other) => other.name.toLowerCase() === name.toLowerCase());
  if (!entry) {
    shopping.products.push((entry = product(name, 'other')));
  }
  return Object.assign(entry, change, change.quantity === 0 ? { quantity: null, got: false, note: null } : {});
};
const finishShopping = () => {
  bought = shopping.products.filter(({ got }) => got).map((entry) => [entry, { ...entry }]);
  bought.forEach(([entry]) => Object.assign(entry, { quantity: null, got: false, note: null, times_bought: entry.times_bought + 1, days_since: 0, due: false }));
  return { bought: bought.length };
};
const shopRecipe = (path, body) => {
  const entry = recipes.find(({ id }) => path === `/api/recipes/${id}/shopping`);
  const chosen = entry?.ingredients.filter(({ id }) => JSON.parse(body).ingredient_ids.includes(id));
  chosen?.forEach(({ name, amount, unit }) => changeShopping({ name, quantity: unit === null ? (amount ?? 1) : 1, note: unit === null ? null : `${amount} ${unit}` }));
  return chosen && { added: chosen.length };
};

// Asked before the first import, like a server of a family with an AI key.
const ai = { provider: 'anthropic', provider_name: 'Anthropic', consent: null };
const me = () => ({ email: 'erika@example.com', locale: 'de', member: members[0], family: { id: '1', name: 'Familie Mustermann' }, ai });
const aiQuestion = { message: '', ai_consent: { ...ai, privacy_url: 'https://example.com/privacy' } };

// Whatever is shared turns into this draft at once.
const imports = [];
const startImport = (body) => {
  const { title, description, category, portions, prep_minutes, ingredients, steps, tags } = recipes[2];
  const link = JSON.parse(body).url ?? null;
  imports.unshift({
    id: '00000000-0000-4000-8000-000000000101', kind: 'link', status: 'ready', source_url: link, error: null, error_message: null,
    draft: { title, description, category, portions, prep_minutes, ingredients, steps, tags, source_url: link },
  });
  return imports[0];
};

// Stands for the app with the video: its button opens the share sheet.
const video = `<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Linsensuppe</title>
<body style="font:20px system-ui;padding:24px"><h1>Linsensuppe in 45 Minuten</h1>
<button style="font:inherit;padding:16px" onclick="navigator.share({ title: document.title, url: 'https://example.com/linsensuppe' })">Video teilen</button>`;

const routes = {
  'GET /api/recipe-imports': () => imports,
  'POST /api/recipe-imports': startImport,
  'GET /api/instance': () => ({ name: 'FamilyOS', api_version: 1, legal: { imprint: 'https://example.com/imprint', privacy: 'https://example.com/privacy' }, push: { app_push: true }, code_login: true }),
  'POST /api/auth/code': () => ({ token: '2|sample' }),
  'PUT /api/me/ai-consent': (body) => {
    ai.consent = JSON.parse(body).allowed;
    return me();
  },
  'PUT /api/push-device': () => null,
  'POST /api/auth/magic-link': () => ({ expires_in_minutes: 15 }),
  'POST /api/auth/token': () => ({ token: '1|sample' }),
  'GET /api/me': me,
  'GET /api/recipes': () => recipes,
  'GET /api/members': () => members,
  'GET /api/tasks': () => tasks,
  'GET /api/shopping': () => shopping,
  'PUT /api/shopping/items': (body) => changeShopping(JSON.parse(body)),
  'POST /api/shopping/trips': finishShopping,
};

recipes.forEach((entry) => (entry.shopping_preselected = entry.ingredients.filter(({ name }) => name !== 'Salz').map(({ id }) => id)));

createServer(async (request, response) => {
  const path = new URL(request.url, `http://localhost:${port}`).pathname;
  let body = '';
  for await (const chunk of request) {
    body += chunk;
  }
  if (path === '/video') {
    response.writeHead(200, { 'Content-Type': 'text/html' }).end(video);
    return;
  }

  if (request.method === 'POST' && path === '/api/recipe-imports' && ai.consent === null) {
    console.log(request.method, path, 409);
    response.writeHead(409, { 'Content-Type': 'application/json' }).end(JSON.stringify(aiQuestion));
    return;
  }

  const single = recipes.find((entry) => path === `/api/recipes/${entry.id}`) ?? imports.find((entry) => path === `/api/recipe-imports/${entry.id}`);
  const route = routes[`${request.method} ${path}`] ?? ((sent) => (path.startsWith('/api/shopping/trips/') ? (bought.forEach(([entry, before]) => Object.assign(entry, before)), null) : request.method === 'POST' && path.endsWith('/shopping') ? shopRecipe(path, sent) : changeTask(request.method, path, sent)));
  const data = single ?? route(body);
  console.log(request.method, path, data === undefined ? 404 : 200);
  response.writeHead(data === undefined ? 404 : 200, { 'Content-Type': 'application/json' });
  response.end(JSON.stringify({ data }));
}).listen(port, '127.0.0.1');
