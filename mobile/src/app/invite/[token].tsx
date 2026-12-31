import { router, useLocalSearchParams } from 'expo-router';
import * as Linking from 'expo-linking';
import { useState } from 'react';

import { t } from '@/i18n';
import { ApiError } from '@/lib/api';
import { defaultServerUrl } from '@/lib/config';
import { acceptInvitation } from '@/lib/sign-in';
import { Button, ErrorText, errorText, Message, Page } from '@/ui/kit';

/** Invitation links only open the app for the server it was built for. */
export default function Invite() {
  const { token } = useLocalSearchParams<{ token: string }>();
  const [step, setStep] = useState<'ask' | 'sent' | 'invalid'>('ask');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function accept() {
    setBusy(true);
    setError(null);
    try {
      await acceptInvitation(defaultServerUrl, token);
      setStep('sent');
    } catch (caught) {
      if (caught instanceof ApiError && caught.status === 410) {
        setStep('invalid');
      } else {
        setError(errorText(caught));
      }
    } finally {
      setBusy(false);
    }
  }

  return (
    <Page>
      {step === 'ask' && (
        <Message symbol="person.2" title={t('invite.title')} text={t('invite.text')}>
          {error !== null && <ErrorText>{error}</ErrorText>}
          <Button title={busy ? t('signIn.sending') : t('signIn.send')} busy={busy} onPress={accept} />
        </Message>
      )}
      {step === 'sent' && (
        <Message symbol="envelope" title={t('sent.title')} text={t('sent.minutes')}>
          <Button title={t('sent.openMail')} onPress={() => void Linking.openURL('message://').catch(() => undefined)} />
        </Message>
      )}
      {step === 'invalid' && (
        <Message symbol="link" title={t('invite.invalidTitle')} text={t('invite.invalidText')}>
          <Button title={t('link.title')} onPress={() => router.replace('/welcome')} />
        </Message>
      )}
    </Page>
  );
}
