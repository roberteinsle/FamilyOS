import { importFromNotification, normalizeEmail, normalizeServerUrl, routeForLink, taskFromNotification, webPageFromNotification } from '../links';

const token = 'a1'.repeat(32);

test('opens sign-in and invitation links in the right screen', () => {
  expect(routeForLink(`https://familyos.example.com/app/login/${token}`)).toBe(`/login/${token}`);
  expect(routeForLink(`familyos://login/${token}`)).toBe(`/login/${token}`);
  expect(routeForLink(`https://familyos.example.com/invite/${token}?utm=x`)).toBe(`/invite/${token}`);
});

test('ignores everything else', () => {
  for (const link of ['familyos://', 'familyos://login/short', `familyos://login/${token.toUpperCase()}`, 'https://familyos.example.com/recipes', `/login/${token}/../../x`, '']) {
    expect(routeForLink(link)).toBe('/');
  }
});

test('opens only drafts and own pages from notifications', () => {
  const id = '0b5e6f0e-1111-4222-8333-444455556666';
  const server = 'https://familyos.example.com';
  expect(importFromNotification(`/recipes/import/${id}`)).toBe(id);
  expect(taskFromNotification(`/tasks/${id}`)).toBe(id);
  expect(webPageFromNotification(server, '/tasks')).toBe(`${server}/tasks`);
  for (const bad of [undefined, null, 5, '', `/recipes/import/${id}/..`, `https://evil.example.com/recipes/import/${id}`, '/tasks']) {
    expect(importFromNotification(bad)).toBeNull();
    expect(taskFromNotification(bad)).toBeNull();
  }
  for (const bad of [undefined, { url: '/tasks' }, 'tasks', '//evil.example.com', 'https://evil.example.com', '@evil.example.com', '.evil.example.com', 'javascript:alert(1)']) {
    expect(webPageFromNotification(server, bad)).toBeNull();
  }
});

test('accepts server addresses the way people type them', () => {
  expect(normalizeServerUrl(' Family.Example.com/ ')).toBe('https://family.example.com');
  expect(normalizeServerUrl('https://family.example.com:8443/login')).toBe('https://family.example.com:8443');
  for (const bad of ['', 'family', 'http://family.example.com', 'https://user:pw@example.com', 'javascript:alert(1)']) {
    expect(normalizeServerUrl(bad)).toBeNull();
  }
});

test('cleans up email addresses', () => {
  expect(normalizeEmail(' Erika@Example.com ')).toBe('erika@example.com');
  expect(normalizeEmail('erika.example.com')).toBeNull();
});
