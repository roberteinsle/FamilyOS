import { Stack } from 'expo-router';

import { t } from '@/i18n';
import { colors } from '@/ui/theme';

export default function AccountLayout() {
  return (
    <Stack screenOptions={{ headerTintColor: colors.tint as string, contentStyle: { backgroundColor: colors.grouped } }}>
      <Stack.Screen name="index" options={{ title: t('tabs.account'), headerLargeTitleEnabled: true }} />
    </Stack>
  );
}
