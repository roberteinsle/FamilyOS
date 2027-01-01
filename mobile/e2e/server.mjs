// Stand-in for a FamilyOS server with sample data, for the screenshots and the UI test (e2e/flow.yaml).
import { createServer } from 'node:http';

const port = 8088;
const ingredient = (amount, unit, name, note = null) => ({ amount, unit, name, note });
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
  id: `00000000-0000-4000-8000-00000000030${id}`, title, notes: null, due_on: null, assignee_ids: [], pinned_at: null, subtasks: [], images: [],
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
  'GET /api/instance': () => ({ name: 'FamilyOS', api_version: 1, legal: { imprint: 'https://example.com/imprint', privacy: 'https://example.com/privacy' }, push: { app_push: true } }),
  'PUT /api/push-device': () => null,
  'POST /api/auth/magic-link': () => ({ expires_in_minutes: 15 }),
  'POST /api/auth/token': () => ({ token: '1|sample' }),
  'GET /api/me': () => ({ email: 'erika@example.com', locale: 'de', member: members[0], family: { id: '1', name: 'Familie Mustermann' } }),
  'GET /api/recipes': () => recipes,
  'GET /api/members': () => members,
  'GET /api/tasks': () => tasks,
};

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

  const single = recipes.find((entry) => path === `/api/recipes/${entry.id}`) ?? imports.find((entry) => path === `/api/recipe-imports/${entry.id}`);
  const route = routes[`${request.method} ${path}`] ?? ((sent) => changeTask(request.method, path, sent));
  const data = single ?? route(body);
  console.log(request.method, path, data === undefined ? 404 : 200);
  response.writeHead(data === undefined ? 404 : 200, { 'Content-Type': 'application/json' });
  response.end(JSON.stringify({ data }));
}).listen(port, '127.0.0.1');
