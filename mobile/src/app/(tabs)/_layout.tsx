import { NativeTabs } from 'expo-router/native-tabs';

import { t } from '@/i18n';
import { useNotificationTaps } from '@/lib/push';
import { ShoppingProvider } from '@/lib/shopping-context';
import { colors } from '@/ui/theme';

export default function TabsLayout() {
  useNotificationTaps();

  return (
    <ShoppingProvider>
      <NativeTabs tintColor={colors.tint}>
        <NativeTabs.Trigger name="tasks">
          <NativeTabs.Trigger.Icon sf={{ default: 'checkmark.circle', selected: 'checkmark.circle.fill' }} />
          <NativeTabs.Trigger.Label>{t('tabs.tasks')}</NativeTabs.Trigger.Label>
        </NativeTabs.Trigger>
        <NativeTabs.Trigger name="recipes">
          <NativeTabs.Trigger.Icon sf="fork.knife" />
          <NativeTabs.Trigger.Label>{t('tabs.recipes')}</NativeTabs.Trigger.Label>
        </NativeTabs.Trigger>
        <NativeTabs.Trigger name="shopping">
          <NativeTabs.Trigger.Icon sf={{ default: 'cart', selected: 'cart.fill' }} />
          <NativeTabs.Trigger.Label>{t('tabs.shopping')}</NativeTabs.Trigger.Label>
        </NativeTabs.Trigger>
        <NativeTabs.Trigger name="account">
          <NativeTabs.Trigger.Icon sf={{ default: 'person.crop.circle', selected: 'person.crop.circle.fill' }} />
          <NativeTabs.Trigger.Label>{t('tabs.account')}</NativeTabs.Trigger.Label>
        </NativeTabs.Trigger>
      </NativeTabs>
    </ShoppingProvider>
  );
}
