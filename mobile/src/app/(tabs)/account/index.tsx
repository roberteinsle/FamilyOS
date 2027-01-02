import Constants from 'expo-constants';
import { openBrowserAsync } from 'expo-web-browser';
import { useEffect, useState } from 'react';
import { ActivityIndicator, Alert, Switch, View } from 'react-native';

import { t } from '@/i18n';
import { type AiUse, answerAiConsent, ApiError, type Credentials, deleteAccount, fetchInstance, fetchMe } from '@/lib/api';
import { APPEARANCES, loadAppearance, saveAppearance } from '@/lib/appearance';
import { usePush } from '@/lib/push';
import { useCredentials, useLoad, useSession } from '@/lib/session';
import { errorText, LoadError, Page, refusalText, Row, Section, styles as kit, Txt } from '@/ui/kit';
import { Segments } from '@/ui/segments';
import { colors } from '@/ui/theme';

const LEGAL = ['imprint', 'privacy', 'terms'] as const;

async function loadAccount(credentials: Credentials) {
  const [me, instance] = await Promise.all([fetchMe(credentials), fetchInstance(credentials.serverUrl)]);

  return { me, instance };
}

export default function Account() {
  const credentials = useCredentials();
  const { signOut, forget } = useSession();
  const { data, error, run } = useLoad(loadAccount);
  const push = usePush();
  const [appearance, setAppearance] = useState(loadAppearance);

  useEffect(() => {
     
    void run();
  }, [run]);

  const askSignOut = () =>
    Alert.alert(t('account.signOutTitle'), t('account.signOutText'), [
      { text: t('common.cancel'), style: 'cancel' },
      { text: t('account.signOut'), style: 'destructive', onPress: () => void signOut() },
    ]);

  const askDelete = () =>
    Alert.prompt(
      t('account.delete'),
      t('account.deleteText'),
      [
        { text: t('common.cancel'), style: 'cancel' },
        {
          text: t('account.delete'),
          style: 'destructive',
          onPress: (typed?: string) =>
            void deleteAccount(credentials, typed ?? '').then(forget, (caught: unknown) =>
              // The server explains what is wrong, e.g. the last parent of a family.
              Alert.alert(t('account.delete'), caught instanceof ApiError && caught.status === 422 ? caught.message : errorText(caught)),
            ),
        },
      ],
      'plain-text',
      '',
      'email-address',
    );

  const legal = LEGAL.flatMap((key) => {
    const url = data?.instance.legal[key];

    return url ? [{ key, url }] : [];
  });

  return (
    <Page>
      {data === null && error === null && <ActivityIndicator size="large" />}
      {error !== null && <LoadError error={error} onRetry={() => void run()} />}
      {data !== null && (
        <Section>
          {data.me.member !== null && <Row label={t('account.name')} value={data.me.member.name} />}
          {data.me.family !== null && <Row label={t('account.family')} value={data.me.family.name} />}
          <Row label={t('account.email')} value={data.me.email} />
        </Section>
      )}
      {push.state !== 'hidden' && (
        <Section
          footer={
            <Txt variant="footnote" tone="secondary">
              {t(push.state === 'ask' ? 'push.why' : 'push.settings')}
            </Txt>
          }>
          {push.state === 'ask' ? (
            <Row label={t('push.turnOn')} tone="tint" onPress={() => void push.turnOn()} />
          ) : (
            <Row label={t('push.title')} value={t(push.state === 'on' ? 'push.on' : 'push.off')} onPress={() => void push.turnOn()} />
          )}
        </Section>
      )}
      {data?.me.ai !== undefined && <AiSection ai={data.me.ai} onChange={run} />}
      <View>
        <Txt variant="headline" accessibilityRole="header" style={kit.sectionText}>
          {t('appearance.title')}
        </Txt>
        <Segments
          values={APPEARANCES.map((choice) => t(`appearance.${choice}`))}
          selected={APPEARANCES.indexOf(appearance)}
          onSelect={(index) => {
            setAppearance(APPEARANCES[index]);
            saveAppearance(APPEARANCES[index]);
          }}
        />
        <Txt variant="footnote" tone="secondary" style={kit.sectionText}>
          {t('appearance.hint')}
        </Txt>
      </View>
      <Section header={t('account.about')}>
        <Row label={t('account.server')} value={credentials.serverUrl.replace('https://', '')} />
        <Row label="FamilyOS" value={Constants.expoConfig?.version} />
        {legal.map(({ key, url }) => (
          <Row key={key} label={t(`legal.${key}`)} tone="tint" onPress={() => void openBrowserAsync(url)} />
        ))}
      </Section>
      <Section>
        <Row label={t('account.signOut')} tone="tint" onPress={askSignOut} />
      </Section>
      <Section>
        <Row label={t('account.delete')} tone="destructive" onPress={askDelete} />
      </Section>
    </Page>
  );
}

/** What goes to whom, and the permission for it; the share sheet asks the same question before the first time. */
function AiSection({ ai, onChange }: { ai: AiUse | null; onChange: () => Promise<void> }) {
  const credentials = useCredentials();
  // The switch moves at once; the server's answer follows with the reload.
  const [wanted, setWanted] = useState<boolean | null>(null);

  if (ai === null) {
    return (
      <Section header={t('ai.title')} footer={<Hint text={t('ai.noneHint')} />}>
        <Row label={t('ai.provider')} value={t('ai.none')} />
      </Section>
    );
  }

  const label = t('ai.allow', { provider: ai.provider_name });
  const change = async (allowed: boolean) => {
    setWanted(allowed);
    try {
      await answerAiConsent(credentials, ai.provider, allowed);
    } catch (caught) {
      Alert.alert(t('ai.title'), refusalText(caught));
    }
    await onChange();
    setWanted(null);
  };

  return (
    <Section header={t('ai.title')} footer={<Hint text={t('ai.hint', { provider: ai.provider_name })} />}>
      <View style={kit.row}>
        <Txt style={kit.grow}>{label}</Txt>
        <Switch
          accessibilityLabel={label}
          value={wanted ?? ai.consent === true}
          disabled={wanted !== null}
          onValueChange={(allowed) => void change(allowed)}
          trackColor={{ true: colors.tint }}
        />
      </View>
    </Section>
  );
}

const Hint = ({ text }: { text: string }) => (
  <Txt variant="footnote" tone="secondary">
    {text}
  </Txt>
);
