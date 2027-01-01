import { File, Paths } from 'expo-file-system';
import { Appearance } from 'react-native';

/** auto: as the iPhone decides, e.g. dark in the evening. */
export const APPEARANCES = ['auto', 'light', 'dark'] as const;

export type AppearanceChoice = (typeof APPEARANCES)[number];

const choiceFile = () => new File(Paths.document, 'appearance.txt');

/** Belongs to this iPhone, not to the account, so it stays after signing out. */
export function loadAppearance(): AppearanceChoice {
  try {
    const file = choiceFile();
    const saved = file.exists ? file.textSync() : '';

    return APPEARANCES.find((choice) => choice === saved) ?? 'auto';
  } catch {
    return 'auto';
  }
}

export function saveAppearance(choice: AppearanceChoice) {
  Appearance.setColorScheme(choice);
  try {
    choiceFile().write(choice);
  } catch (error) {
    // It still counts until the app is closed.
    console.warn('The appearance could not be stored', error);
  }
}

/** Before the first screen, so the app does not flash in the other colors. */
export function applyAppearance() {
  const choice = loadAppearance();
  if (choice !== 'auto') {
    Appearance.setColorScheme(choice);
  }
}
