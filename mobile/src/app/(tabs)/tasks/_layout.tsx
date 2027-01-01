import { Stack } from 'expo-router';

import { t } from '@/i18n';
import { colors } from '@/ui/theme';

/** A task opened from a notification still leads back to the list. */
export const unstable_settings = { anchor: 'index' };

export default function TasksLayout() {
  return (
    <Stack screenOptions={{ headerTintColor: colors.tint as string, contentStyle: { backgroundColor: colors.grouped } }}>
      <Stack.Screen name="index" options={{ title: t('tabs.tasks'), headerLargeTitleEnabled: true }} />
      <Stack.Screen name="[id]" options={{ title: '' }} />
      <Stack.Screen name="edit" options={{ presentation: 'modal' }} />
    </Stack>
  );
}
