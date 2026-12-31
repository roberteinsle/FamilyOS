import { readFileSync } from 'node:fs';
import path from 'node:path';

import en from '@/i18n/en.json';

const root = path.join(__dirname, '../../..');
const swift = readFileSync(path.join(root, 'share-extension/ShareViewController.swift'), 'utf8');

test('every text of the share extension exists, and none is left over', () => {
  const used = [...swift.matchAll(/Texts\["(\w+)"\]/g)].map((match) => `share.${match[1]}`);
  const written = Object.keys(en).filter((key) => key.startsWith('share.'));

  expect([...new Set(used)].sort()).toEqual(written.sort());
});

test('app and extension use the same Keychain entry', () => {
  expect(swift).toContain('Data("familyos.credentials".utf8)');
  expect(readFileSync(path.join(root, 'src/lib/storage.ts'), 'utf8')).toContain("slot<Credentials>('familyos.credentials')");
});
