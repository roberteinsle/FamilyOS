import Constants from 'expo-constants';
import { router, useLocalSearchParams } from 'expo-router';
import { openBrowserAsync } from 'expo-web-browser';
import { useCallback, useEffect, useRef, useState } from 'react';
import { ActivityIndicator, Switch, View } from 'react-native';

import { t } from '@/i18n';
import { fetchInstance, type LegalType } from '@/lib/api';
import { useSession } from '@/lib/session';
import { openLink } from '@/lib/sign-in';
import { Button, LoadError, Message, Page, Row, Section, styles, Txt } from '@/ui/kit';
import { colors } from '@/ui/theme';

type State = { step: 'working' } | { step: 'invalid' } | { step: 'age'; serverUrl: string } | { step: 'error'; error: unknown };

/** Opened from the mail: exchanges the link for a token. */
export default function Login() {
  const { token } = useLocalSearchParams<{ token: string }>();
  const { signIn } = useSession();
  const [state, setState] = useState<State>({ step: 'working' });
  const started = useRef(false);

  const open = useCallback(
    async (ageConfirmed: boolean) => {
      setState({ step: 'working' });
      try {
        const result = await openLink(token, Constants.deviceName ?? 'iPhone', ageConfirmed);
        if (result.status === 'signedIn') {
          await signIn(result.credentials);
          router.replace('/recipes');
        } else if (result.status === 'needsAge') {
          setState({ step: 'age', serverUrl: result.serverUrl });
        } else {
          setState({ step: 'invalid' });
        }
      } catch (error) {
        setState({ step: 'error', error });
      }
    },
    [signIn, token],
  );

  useEffect(() => {
    // The link works once: a second effect run must not use it again.
    if (!started.current) {
      started.current = true;
       
      void open(false);
    }
  }, [open]);

  return (
    <Page>
      {state.step === 'working' && (
        <View style={styles.message} accessible accessibilityLiveRegion="polite">
          <ActivityIndicator size="large" />
          <Txt tone="secondary">{t('link.working')}</Txt>
        </View>
      )}
      {state.step === 'invalid' && (
        <Message symbol="link" title={t('link.invalidTitle')} text={t('link.invalidText')}>
          <Button title={t('link.new')} onPress={() => router.replace('/welcome')} />
        </Message>
      )}
      {state.step === 'error' && <LoadError error={state.error} onRetry={() => void open(false)} />}
      {state.step === 'age' && <ConfirmAge serverUrl={state.serverUrl} onConfirm={() => void open(true)} />}
    </Page>
  );
}

function ConfirmAge({ serverUrl, onConfirm }: { serverUrl: string; onConfirm: () => void }) {
  const [confirmed, setConfirmed] = useState(false);
  const [legal, setLegal] = useState<Partial<Record<LegalType, string>>>({});

  useEffect(() => {
    fetchInstance(serverUrl).then(
      (instance) => setLegal(instance.legal),
      () => undefined,
    );
  }, [serverUrl]);

  const links = (['terms', 'privacy'] as const).filter((key) => legal[key]);

  return (
    <>
      <View style={{ gap: 8 }}>
        <Txt variant="title" accessibilityRole="header">
          {t('link.ageTitle')}
        </Txt>
        <Txt tone="secondary">{t('link.ageText')}</Txt>
      </View>
      <Section>
        <View style={styles.row}>
          <Txt style={styles.grow}>{t('link.age')}</Txt>
          <Switch accessibilityLabel={t('link.age')} value={confirmed} onValueChange={setConfirmed} trackColor={{ true: colors.tint }} />
        </View>
      </Section>
      {links.length > 0 && (
        <Section header={t('link.legal')}>
          {links.map((key) => (
            <Row key={key} label={t(`legal.${key}`)} tone="tint" onPress={() => void openBrowserAsync(legal[key] ?? serverUrl)} />
          ))}
        </Section>
      )}
      {confirmed && <Button title={t('link.create')} onPress={onConfirm} />}
    </>
  );
}
