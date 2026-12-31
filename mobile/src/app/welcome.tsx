import { Image } from 'expo-image';
import * as Linking from 'expo-linking';
import { useState } from 'react';
import { StyleSheet, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { t } from '@/i18n';
import { API_VERSION, ApiError, fetchInstance } from '@/lib/api';
import { defaultServerUrl } from '@/lib/config';
import { normalizeEmail, normalizeServerUrl } from '@/lib/links';
import { requestLink } from '@/lib/sign-in';
import { Button, ErrorText, errorText, Message, Page, Txt } from '@/ui/kit';
import { colors, type } from '@/ui/theme';

export default function Welcome() {
  const [sentTo, setSentTo] = useState<string | null>(null);

  return (
    <SafeAreaView style={styles.fill}>
      <Page>{sentTo === null ? <EmailForm onSent={setSentTo} /> : <LinkSent email={sentTo} onOther={() => setSentTo(null)} />}</Page>
    </SafeAreaView>
  );
}

function EmailForm({ onSent }: { onSent: (email: string) => void }) {
  const [email, setEmail] = useState('');
  const [server, setServer] = useState<string | null>(null);
  const [error, setError] = useState<{ field: 'email' | 'server' | 'form'; text: string } | null>(null);
  const [busy, setBusy] = useState(false);

  async function send() {
    const address = normalizeEmail(email);
    if (address === null) {
      return setError({ field: 'email', text: t('signIn.emailInvalid') });
    }
    const serverUrl = server === null ? defaultServerUrl : normalizeServerUrl(server);
    if (serverUrl === null) {
      return setError({ field: 'server', text: t('signIn.serverInvalid') });
    }

    setError(null);
    setBusy(true);
    try {
      if (server !== null) {
        const problem = await checkServer(serverUrl);
        if (problem !== null) {
          return setError({ field: 'server', text: problem });
        }
      }
      await requestLink(serverUrl, address);
      onSent(address);
    } catch (caught) {
      setError({ field: 'form', text: errorText(caught) });
    } finally {
      setBusy(false);
    }
  }

  return (
    <>
      <View style={styles.head}>
        <Image source={require('../../assets/splash.png')} style={styles.logo} accessibilityElementsHidden />
        <Txt variant="title" accessibilityRole="header" style={styles.centered}>
          {t('signIn.title')}
        </Txt>
        <Txt tone="secondary" style={styles.centered}>
          {t('signIn.intro')}
        </Txt>
      </View>

      {/* VoiceOver reads the label with the field, so the visible one is left out. */}
      <View style={styles.field}>
        <Txt variant="subheadline" accessible={false}>{t('signIn.email')}</Txt>
        <TextInput
          accessibilityLabel={t('signIn.email')}
          style={[styles.input, type.body, { color: colors.label, backgroundColor: colors.cell }]}
          placeholder={t('signIn.emailHint')}
          placeholderTextColor={colors.secondary}
          value={email}
          onChangeText={setEmail}
          onSubmitEditing={send}
          keyboardType="email-address"
          textContentType="emailAddress"
          autoComplete="email"
          autoCapitalize="none"
          autoCorrect={false}
          returnKeyType="send"
          maxLength={255}
        />
        {error?.field === 'email' && <ErrorText>{error.text}</ErrorText>}
      </View>

      {server !== null && (
        <View style={styles.field}>
          <Txt variant="subheadline" accessible={false}>{t('signIn.server')}</Txt>
          <TextInput
            accessibilityLabel={t('signIn.server')}
            style={[styles.input, type.body, { color: colors.label, backgroundColor: colors.cell }]}
            placeholder="familyos.example.com"
            placeholderTextColor={colors.secondary}
            value={server}
            onChangeText={setServer}
            keyboardType="url"
            autoCapitalize="none"
            autoCorrect={false}
            autoFocus
          />
          {error?.field === 'server' && <ErrorText>{error.text}</ErrorText>}
        </View>
      )}

      {error?.field === 'form' && <ErrorText>{error.text}</ErrorText>}
      <View style={styles.actions}>
        <Button title={busy ? t('signIn.sending') : t('signIn.send')} busy={busy} onPress={send} />
        {server === null && <Button kind="plain" title={t('signIn.changeServer')} onPress={() => setServer('')} />}
      </View>
    </>
  );
}

async function checkServer(serverUrl: string): Promise<string | null> {
  try {
    const instance = await fetchInstance(serverUrl);

    return instance.api_version === API_VERSION ? null : t('signIn.serverOld');
  } catch (error) {
    if (error instanceof ApiError && error.status === 429) {
      throw error;
    }

    return t('signIn.serverInvalid');
  }
}

function LinkSent({ email, onOther }: { email: string; onOther: () => void }) {
  return (
    <Message symbol="envelope" title={t('sent.title')} text={t('sent.text', { email })}>
      <Txt tone="secondary" style={styles.centered}>
        {t('sent.minutes')}
      </Txt>
      <Button title={t('sent.openMail')} onPress={() => void Linking.openURL('message://').catch(() => undefined)} />
      <Button kind="plain" title={t('sent.other')} onPress={onOther} />
    </Message>
  );
}

const styles = StyleSheet.create({
  fill: { flex: 1 },
  head: { alignItems: 'center', gap: 12, paddingTop: 32 },
  logo: { width: 88, height: 88 },
  centered: { textAlign: 'center' },
  field: { gap: 8 },
  input: { minHeight: 50, borderRadius: 14, borderCurve: 'continuous', paddingHorizontal: 16, lineHeight: undefined },
  actions: { gap: 4 },
});
