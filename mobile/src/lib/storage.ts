import * as SecureStore from 'expo-secure-store';

import type { Credentials } from './api';
import { sharedGroup } from './config';

/** Everything lives in the Keychain of this iPhone and is not part of backups for other devices. */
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
