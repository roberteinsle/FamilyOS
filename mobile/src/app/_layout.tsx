import { Stack } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import { useEffect } from 'react';
import { StyleSheet } from 'react-native';
import { GestureHandlerRootView } from 'react-native-gesture-handler';

import { t } from '@/i18n';
import { applyAppearance } from '@/lib/appearance';
import { PushProvider } from '@/lib/push';
import { SessionProvider, useSession } from '@/lib/session';
import { colors } from '@/ui/theme';

void SplashScreen.preventAutoHideAsync();
applyAppearance();

export default function RootLayout() {
  return (
    <GestureHandlerRootView style={StyleSheet.absoluteFill}>
      <SessionProvider>
        <PushProvider>
          <StatusBar style="auto" />
          <Screens />
        </PushProvider>
      </SessionProvider>
    </GestureHandlerRootView>
  );
}

function Screens() {
  const { credentials } = useSession();

  useEffect(() => {
    if (credentials !== undefined) {
      SplashScreen.hide();
    }
  }, [credentials]);

  if (credentials === undefined) {
    return null;
  }

  return (
    <Stack screenOptions={{ headerTintColor: colors.tint as string, headerBackTitle: t('common.back'), contentStyle: { backgroundColor: colors.grouped } }}>
      <Stack.Protected guard={credentials !== null}>
        <Stack.Screen name="(tabs)" options={{ headerShown: false }} />
      </Stack.Protected>
      <Stack.Protected guard={credentials === null}>
        <Stack.Screen name="welcome" options={{ headerShown: false }} />
        <Stack.Screen name="login/[token]" options={{ title: t('link.title') }} />
        <Stack.Screen name="invite/[token]" options={{ title: t('invite.title') }} />
      </Stack.Protected>
    </Stack>
  );
}
