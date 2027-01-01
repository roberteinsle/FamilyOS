import { createContext, type ReactNode, use, useEffect, useMemo, useState, useSyncExternalStore } from 'react';
import { Alert } from 'react-native';

import { t } from '@/i18n';

import { useCredentials, useSession } from './session';
import { type ShoppingState, ShoppingStore } from './shopping-store';
import { shoppingDisk } from './storage';

export type ShoppingView = 'pick' | 'list';

type Shopping = { store: ShoppingStore; view: ShoppingView; setView: (view: ShoppingView) => void };

const ShoppingContext = createContext<Shopping | null>(null);

/** One list for all tabs, so changes made without signal are sent wherever the app is opened. */
export function ShoppingProvider({ children }: { children: ReactNode }) {
  const credentials = useCredentials();
  const { forget } = useSession();
  const [view, setView] = useState<ShoppingView>('pick');
  const [store] = useState(
    () =>
      new ShoppingStore(credentials, shoppingDisk, {
        signedOut: () => void forget(),
        refused: (error) => Alert.alert(t('shopping.refused'), error.message === '' ? undefined : error.message),
      }),
  );

  useEffect(() => {
    store.start();

    return () => store.stop();
  }, [store]);

  const shopping = useMemo(() => ({ store, view, setView }), [store, view]);

  return <ShoppingContext value={shopping}>{children}</ShoppingContext>;
}

export function useShopping(): Shopping & { state: ShoppingState } {
  const shopping = use(ShoppingContext);
  if (shopping === null) {
    throw new Error('ShoppingProvider is missing');
  }
  const state = useSyncExternalStore(shopping.store.subscribe, shopping.store.getState);

  return { ...shopping, state };
}
