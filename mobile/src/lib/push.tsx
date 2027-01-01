import * as Notifications from 'expo-notifications';
import { useRouter } from 'expo-router';
import { createContext, type ReactNode, use, useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { AppState, Linking } from 'react-native';

import { type Credentials, fetchInstance, registerPushDevice } from './api';
import { importFromNotification, taskFromNotification, webPageFromNotification } from './links';
import { useSession } from './session';

/** hidden: signed out, or the server cannot push to this app. */
export type PushState = 'hidden' | 'ask' | 'on' | 'off';

type Push = { state: PushState; turnOn: () => Promise<void> };

const PushContext = createContext<Push>({ state: 'hidden', turnOn: async () => undefined });

Notifications.setNotificationHandler({
  handleNotification: async () => ({ shouldShowBanner: true, shouldShowList: true, shouldPlaySound: true, shouldSetBadge: false }),
});

async function stateFor({ serverUrl }: Credentials, registered: boolean): Promise<PushState> {
  if (!registered && (await fetchInstance(serverUrl)).push?.app_push !== true) {
    return 'hidden';
  }
  const { status } = await Notifications.getPermissionsAsync();

  return status === 'granted' ? 'on' : status === 'undetermined' ? 'ask' : 'off';
}

/** Gives the server the address Apple uses for this iPhone. Apple may change it, so every start sends it again. */
async function register(credentials: Credentials) {
  const { data } = await Notifications.getDevicePushTokenAsync();
  await registerPushDevice(credentials, String(data));
}

/** Notifications are allowed in iOS alone; the server learns about it as soon as they are. */
export function PushProvider({ children }: { children: ReactNode }) {
  const { credentials } = useSession();
  const [allowed, setAllowed] = useState<PushState>('hidden');
  const registered = useRef<string | null>(null);

  const check = useCallback(async () => {
    if (!credentials) {
      return;
    }
    try {
      const next = await stateFor(credentials, registered.current === credentials.token);
      setAllowed(next);
      if (next === 'on' && registered.current !== credentials.token) {
        await register(credentials);
        registered.current = credentials.token;
      }
    } catch (error) {
      // Offline or refused: the next time the app comes to the front tries again.
      console.warn('Push registration failed', error);
    }
  }, [credentials]);

  useEffect(() => {
    void check();
    const subscription = AppState.addEventListener('change', (state) => {
      if (state === 'active') {
        void check();
      }
    });

    return () => subscription.remove();
  }, [check]);

  const push = useMemo<Push>(
    () => ({
      state: credentials ? allowed : 'hidden',
      turnOn: async () => {
        // iOS asks only once. After that, and to turn them off, only its settings help.
        if (allowed === 'ask') {
          await Notifications.requestPermissionsAsync();
          await check();
        } else {
          await Linking.openSettings();
        }
      },
    }),
    [allowed, check, credentials],
  );

  return <PushContext value={push}>{children}</PushContext>;
}

export const usePush = () => use(PushContext);

/** A tapped notification opens its draft or task, everything else the website. Only for screens behind the sign-in. */
export function useNotificationTaps() {
  const { credentials } = useSession();
  const router = useRouter();
  const response = Notifications.useLastNotificationResponse();

  useEffect(() => {
    if (!response || !credentials) {
      return;
    }
    Notifications.clearLastNotificationResponse();
    const { url, app_path: appPath } = response.notification.request.content.data ?? {};
    const id = importFromNotification(url);
    const task = taskFromNotification(appPath);
    const page = webPageFromNotification(credentials.serverUrl, url);
    if (id !== null) {
      router.navigate({ pathname: '/recipes/import/[id]', params: { id } }, { withAnchor: true });
    } else if (task !== null) {
      router.navigate({ pathname: '/tasks/[id]', params: { id: task } }, { withAnchor: true });
    } else if (url === '/tasks') {
      router.navigate('/tasks');
    } else if (page !== null) {
      void Linking.openURL(page);
    }
  }, [credentials, response, router]);
}
