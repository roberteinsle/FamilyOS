import { useFocusEffect } from 'expo-router';
import { createContext, type ReactNode, use, useCallback, useEffect, useMemo, useState } from 'react';
import { AppState } from 'react-native';

import { ApiError, type Credentials, signOut as revoke } from './api';
import { credentialsSlot, shoppingDisk } from './storage';

type Session = {
  /** undefined while the Keychain is read, null when signed out. */
  credentials: Credentials | null | undefined;
  signIn: (credentials: Credentials) => Promise<void>;
  signOut: () => Promise<void>;
  /** Forgets the token without telling the server: it is gone there already. */
  forget: () => Promise<void>;
};

const SessionContext = createContext<Session | null>(null);

export function SessionProvider({ children }: { children: ReactNode }) {
  const [credentials, setCredentials] = useState<Credentials | null | undefined>(undefined);

  useEffect(() => {
    credentialsSlot.load().then(setCredentials, () => setCredentials(null));
  }, []);

  const forget = useCallback(async () => {
    await credentialsSlot.clear();
    shoppingDisk.clear();
    setCredentials(null);
  }, []);

  const session = useMemo<Session>(
    () => ({
      credentials,
      signIn: async (next) => {
        await credentialsSlot.save(next);
        setCredentials(next);
      },
      // Offline the phone still signs out; the token then ends in the browser or after 90 days.
      signOut: async () => {
        if (credentials) {
          await revoke(credentials).catch(() => undefined);
        }
        await forget();
      },
      forget,
    }),
    [credentials, forget],
  );

  return <SessionContext value={session}>{children}</SessionContext>;
}

export function useSession(): Session {
  const session = use(SessionContext);
  if (session === null) {
    throw new Error('SessionProvider is missing');
  }

  return session;
}

/** For screens behind the sign-in, where credentials always exist. */
export function useCredentials(): Credentials {
  const { credentials } = useSession();
  if (!credentials) {
    throw new Error('Not signed in');
  }

  return credentials;
}

/** Loads data with the token. A rejected token (signed out in the browser) leads back to the sign-in. */
export function useLoad<T>(load: (credentials: Credentials) => Promise<T>) {
  const credentials = useCredentials();
  const { forget } = useSession();
  const [data, setData] = useState<T | null>(null);
  const [error, setError] = useState<unknown>(null);
  const [refreshing, setRefreshing] = useState(false);

  const run = useCallback(async () => {
    try {
      setData(await load(credentials));
      setError(null);
    } catch (caught) {
      if (caught instanceof ApiError && caught.status === 401) {
        await forget();
        return;
      }
      setError(caught);
    }
  }, [credentials, forget, load]);

  const refresh = useCallback(async () => {
    setRefreshing(true);
    await run();
    setRefreshing(false);
  }, [run]);

  return { data, setData, error, run, refresh, refreshing };
}

/** Loads when the screen appears and when the app comes back, e.g. after sharing a link in another app. */
export function useLoadOnReturn(run: () => Promise<void>) {
  useFocusEffect(
    useCallback(() => {
      void run();
      const subscription = AppState.addEventListener('change', (state) => {
        if (state === 'active') {
          void run();
        }
      });

      return () => subscription.remove();
    }, [run]),
  );
}

/** Repeats while something is still being read on the server and the screen is visible. */
export function useRepeatWhile(active: boolean, run: () => Promise<void>) {
  useFocusEffect(
    useCallback(() => {
      if (!active) {
        return;
      }
      const timer = setInterval(() => void run(), 3000);

      return () => clearInterval(timer);
    }, [active, run]),
  );
}
