import { Stack } from 'expo-router';

import { t } from '@/i18n';
import { colors } from '@/ui/theme';

export const unstable_settings = { anchor: 'index' };

export default function ShoppingLayout() {
  return (
    <Stack screenOptions={{ headerTintColor: colors.tint as string, contentStyle: { backgroundColor: colors.grouped } }}>
      <Stack.Screen name="index" options={{ title: t('tabs.shopping'), headerLargeTitleEnabled: true }} />
      <Stack.Screen name="edit" options={{ presentation: 'modal', title: '' }} />
    </Stack>
  );
}
