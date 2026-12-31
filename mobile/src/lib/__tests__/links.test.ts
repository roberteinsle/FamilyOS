import { normalizeEmail, normalizeServerUrl, routeForLink } from '../links';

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
