import { Appearance } from 'react-native';

import { applyAppearance, loadAppearance, saveAppearance } from '../appearance';

let mockText: string | null = null;
jest.mock('expo-file-system', () => ({
  Paths: { document: '' },
  File: class {
    get exists() {
      return mockText !== null;
    }
    textSync() {
      return mockText;
    }
    write(text: string) {
      mockText = text;
    }
  },
}));
const set = jest.spyOn(Appearance, 'setColorScheme').mockImplementation(() => undefined);

beforeEach(() => {
  mockText = null;
  set.mockClear();
});

test('follows the iPhone until someone chooses', () => {
  applyAppearance();
  expect(loadAppearance()).toBe('auto');
  expect(set).not.toHaveBeenCalled();
});

test('keeps the choice for the next start, and can go back to automatic', () => {
  saveAppearance('light');
  set.mockClear();
  applyAppearance();
  expect(set).toHaveBeenCalledWith('light');
  saveAppearance('auto');
  expect(set).toHaveBeenLastCalledWith('auto');
  expect(loadAppearance()).toBe('auto');
});

test('ignores a file it does not understand', () => {
  mockText = 'purple';
  expect(loadAppearance()).toBe('auto');
});
