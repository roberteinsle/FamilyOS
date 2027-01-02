import Constants from 'expo-constants';
import { Image } from 'expo-image';
import * as Linking from 'expo-linking';
import { router } from 'expo-router';
import { type ComponentRef, useEffect, useRef, useState } from 'react';
import { StyleSheet, TextInput, type TextInputProps, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { t } from '@/i18n';
import { API_VERSION, ApiError, fetchInstance, signInWithCode } from '@/lib/api';
import { defaultServerUrl } from '@/lib/config';
import { normalizeEmail, normalizeServerUrl } from '@/lib/links';
import { useSession } from '@/lib/session';
import { requestLink } from '@/lib/sign-in';
import { Button, ErrorText, errorText, Message, Page, refusalText, Txt } from '@/ui/kit';
import { colors, type } from '@/ui/theme';

export default function Welcome() {
  const [sentTo, setSentTo] = useState<string | null>(null);
  const [withCode, setWithCode] = useState(false);

  return (
    <SafeAreaView style={styles.fill}>
      <Page key={String(withCode)}>
        {withCode ? (
          <CodeForm onBack={() => setWithCode(false)} />
        ) : sentTo === null ? (
          <EmailForm onSent={setSentTo} onCode={() => setWithCode(true)} />
        ) : (
          <LinkSent email={sentTo} onOther={() => setSentTo(null)} />
        )}
      </Page>
    </SafeAreaView>
  );
}

function Head({ title, intro }: { title: string; intro: string }) {
  return (
    <View style={styles.head}>
      <Image source={require('../../assets/splash.png')} style={styles.logo} accessibilityElementsHidden />
      <Txt variant="title" accessibilityRole="header" style={styles.centered}>
        {title}
      </Txt>
      <Txt tone="secondary" style={styles.centered}>
        {intro}
      </Txt>
    </View>
  );
}

/** VoiceOver reads the label with the field, so the visible one is left out. */
function Field({ label, error, ...input }: TextInputProps & { label: string; error?: string }) {
  const field = useRef<ComponentRef<typeof TextInput>>(null);

  return (
    <View style={styles.field}>
      <Txt variant="subheadline" accessible={false} onPress={() => field.current?.focus()}>
        {label}
      </Txt>
      <TextInput
        ref={field}
        accessibilityLabel={label}
        style={[styles.input, type.body, { color: colors.label, backgroundColor: colors.cell }]}
        placeholderTextColor={colors.secondary}
        autoCapitalize="none"
        autoCorrect={false}
        {...input}
      />
      {error !== undefined && <ErrorText>{error}</ErrorText>}
    </View>
  );
}

const EMAIL: TextInputProps = { keyboardType: 'email-address', textContentType: 'emailAddress', autoComplete: 'email', maxLength: 255 };

/** For the people who review the app for the App Store: they cannot open a link that is mailed to someone else. */
function CodeForm({ onBack }: { onBack: () => void }) {
  const { signIn } = useSession();
  const [email, setEmail] = useState('');
  const [code, setCode] = useState('');
  const [error, setError] = useState<{ field: 'email' | 'code'; text: string } | null>(null);
  const [busy, setBusy] = useState(false);

  async function send() {
    const address = normalizeEmail(email);
    if (address === null) {
      return setError({ field: 'email', text: t('signIn.emailInvalid') });
    }
    if (code.trim() === '') {
      return setError({ field: 'code', text: t('signIn.codeMissing') });
    }

    setError(null);
    setBusy(true);
    try {
      await signIn(await signInWithCode(defaultServerUrl, address, code.trim(), Constants.deviceName ?? 'iPhone'));
      router.replace('/tasks');
    } catch (caught) {
      setError({ field: 'code', text: refusalText(caught) });
      setBusy(false);
    }
  }

  return (
    <>
      <Head title={t('signIn.codeTitle')} intro={t('signIn.codeIntro')} />
      <Field {...EMAIL} label={t('signIn.email')} placeholder={t('signIn.emailHint')} value={email} onChangeText={setEmail} error={error?.field === 'email' ? error.text : undefined} />
      <Field label={t('signIn.code')} value={code} onChangeText={setCode} onSubmitEditing={send} returnKeyType="go" maxLength={100} error={error?.field === 'code' ? error.text : undefined} />
      <View style={styles.actions}>
        <Button title={busy ? t('signIn.codeSending') : t('signIn.codeSend')} busy={busy} onPress={send} />
        <Button kind="plain" title={t('signIn.withLink')} onPress={onBack} />
      </View>
    </>
  );
}

function EmailForm({ onSent, onCode }: { onSent: (email: string) => void; onCode: () => void }) {
  const [email, setEmail] = useState('');
  const [server, setServer] = useState<string | null>(null);
  const [error, setError] = useState<{ field: 'email' | 'server' | 'form'; text: string } | null>(null);
  const [busy, setBusy] = useState(false);
  const [codeLogin, setCodeLogin] = useState(false);

  useEffect(() => {
    // Only servers whose app is being reviewed offer it; without an answer the link is the way in.
    fetchInstance(defaultServerUrl).then(
      (instance) => setCodeLogin(instance.code_login === true),
      () => undefined,
    );
  }, []);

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
      <Head title={t('signIn.title')} intro={t('signIn.intro')} />
      <Field
        {...EMAIL}
        label={t('signIn.email')}
        placeholder={t('signIn.emailHint')}
        value={email}
        onChangeText={setEmail}
        onSubmitEditing={send}
        returnKeyType="send"
        error={error?.field === 'email' ? error.text : undefined}
      />
      {server !== null && (
        <Field
          label={t('signIn.server')}
          placeholder="familyos.example.com"
          value={server}
          onChangeText={setServer}
          keyboardType="url"
          autoFocus
          error={error?.field === 'server' ? error.text : undefined}
        />
      )}

      {error?.field === 'form' && <ErrorText>{error.text}</ErrorText>}
      <View style={styles.actions}>
        <Button title={busy ? t('signIn.sending') : t('signIn.send')} busy={busy} onPress={send} />
        {server === null && <Button kind="plain" title={t('signIn.changeServer')} onPress={() => setServer('')} />}
        {codeLogin && server === null && <Button kind="plain" title={t('signIn.withCode')} onPress={onCode} />}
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
