import { File, Paths } from 'expo-file-system';
import * as SecureStore from 'expo-secure-store';

import type { Credentials } from './api';
import { sharedGroup } from './config';
import type { Disk, Saved } from './shopping-store';

/** The sign-in lives in the Keychain of this iPhone and is not part of backups for other devices. */
const OPTIONS: SecureStore.SecureStoreOptions = {
  keychainAccessible: SecureStore.AFTER_FIRST_UNLOCK_THIS_DEVICE_ONLY,
  accessGroup: sharedGroup,
};

/** A link was requested: the secret that proves it was this app, and for which server. */
export type PendingSignIn = { serverUrl: string; verifier: string };

function slot<T>(key: string) {
  return {
    async load(): Promise<T | null> {
      const raw = await SecureStore.getItemAsync(key, OPTIONS);
      try {
        return raw ? (JSON.parse(raw) as T) : null;
      } catch {
        return null;
      }
    },
    save: (value: T) => SecureStore.setItemAsync(key, JSON.stringify(value), OPTIONS),
    clear: () => SecureStore.deleteItemAsync(key, OPTIONS),
  };
}

export const credentialsSlot = slot<Credentials>('familyos.credentials');
export const pendingSlot = slot<PendingSignIn>('familyos.pending');

const shoppingFile = () => new File(Paths.document, 'shopping.json');

/** The shopping list with what still has to be sent, for shops without signal. Removed when signing out. */
export const shoppingDisk: Disk & { clear: () => void } = {
  load() {
    try {
      const file = shoppingFile();

      return file.exists ? (JSON.parse(file.textSync()) as Saved) : null;
    } catch {
      return null;
    }
  },
  save(saved) {
    try {
      shoppingFile().write(JSON.stringify(saved));
    } catch (error) {
      // No space left: the list still works until the app is closed.
      console.warn('The shopping list could not be stored', error);
    }
  },
  clear() {
    try {
      const file = shoppingFile();
      if (file.exists) {
        file.delete();
      }
    } catch (error) {
      console.warn('The shopping list could not be removed', error);
    }
  },
};
