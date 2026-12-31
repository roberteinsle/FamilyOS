import { Stack } from 'expo-router';

import { t } from '@/i18n';
import { colors } from '@/ui/theme';

export default function RecipesLayout() {
  return (
    <Stack screenOptions={{ headerTintColor: colors.tint as string, contentStyle: { backgroundColor: colors.grouped } }}>
      <Stack.Screen name="index" options={{ title: t('tabs.recipes'), headerLargeTitleEnabled: true }} />
      <Stack.Screen name="[id]" options={{ title: '' }} />
      <Stack.Screen name="import/[id]" options={{ title: t('import.title') }} />
    </Stack>
  );
}
