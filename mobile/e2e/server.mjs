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
  'GET /api/me': () => ({ email: 'erika@example.com', locale: 'de', member: { id: '1', name: 'Erika' }, family: { id: '1', name: 'Familie Mustermann' } }),
  'GET /api/recipes': () => recipes,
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
  const data = single ?? routes[`${request.method} ${path}`]?.(body);
  console.log(request.method, path, data === undefined ? 404 : 200);
  response.writeHead(data === undefined ? 404 : 200, { 'Content-Type': 'application/json' });
  response.end(JSON.stringify({ data }));
}).listen(port, '127.0.0.1');
