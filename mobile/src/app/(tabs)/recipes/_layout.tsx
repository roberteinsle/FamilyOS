import { Stack } from 'expo-router';

import { t } from '@/i18n';
import { colors } from '@/ui/theme';

/** A draft opened from a notification still leads back to the list. */
export const unstable_settings = { anchor: 'index' };

export default function RecipesLayout() {
  return (
    <Stack screenOptions={{ headerTintColor: colors.tint as string, contentStyle: { backgroundColor: colors.grouped } }}>
      <Stack.Screen name="index" options={{ title: t('tabs.recipes'), headerLargeTitleEnabled: true }} />
      <Stack.Screen name="[id]" options={{ title: '' }} />
      <Stack.Screen name="import/[id]" options={{ title: t('import.title') }} />
    </Stack>
  );
}
