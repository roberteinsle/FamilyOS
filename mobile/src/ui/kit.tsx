import { SymbolView, type SymbolViewProps } from 'expo-symbols';
import { openBrowserAsync } from 'expo-web-browser';
import { Children, type ReactNode } from 'react';
import { ActivityIndicator, Pressable, ScrollView, type ScrollViewProps, StyleSheet, Text, type TextProps, View } from 'react-native';

import { ApiError, type Credentials } from '@/lib/api';
import { t } from '@/i18n';

import { colors, type } from './theme';

type Tone = 'label' | 'secondary' | 'tint' | 'destructive';

export function Txt({ variant = 'body', tone = 'label', style, ...props }: TextProps & { variant?: keyof typeof type; tone?: Tone }) {
  return <Text {...props} style={[type[variant], { color: colors[tone] }, style]} />;
}

/** Scrolling page below a native header; the system adds the insets. */
export function Page({ contentContainerStyle, ...props }: ScrollViewProps) {
  return (
    <ScrollView
      contentInsetAdjustmentBehavior="automatic"
      keyboardShouldPersistTaps="handled"
      keyboardDismissMode="interactive"
      automaticallyAdjustKeyboardInsets
      {...props}
      contentContainerStyle={[styles.page, contentContainerStyle]}
    />
  );
}

export function Button({ title, onPress, kind = 'filled', busy = false, disabled = false }: { title: string; onPress: () => void; kind?: 'filled' | 'plain' | 'destructive'; busy?: boolean; disabled?: boolean }) {
  const filled = kind === 'filled';
  const color = filled ? colors.onTint : kind === 'destructive' ? colors.destructive : colors.tint;

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ busy, disabled: busy || disabled }}
      disabled={busy || disabled}
      onPress={onPress}
      style={({ pressed }) => [styles.button, filled && { backgroundColor: colors.tint }, (pressed || busy || disabled) && styles.dimmed]}>
      {busy && <ActivityIndicator color={color} />}
      <Text style={[type.headline, styles.centered, { color }]}>{title}</Text>
    </Pressable>
  );
}

/** Inset grouped section as in the iOS settings. */
export function Section({ header, footer, children }: { header?: string; footer?: ReactNode; children: ReactNode }) {
  const rows = Children.toArray(children);

  return (
    <View>
      {header !== undefined && (
        <Txt variant="headline" accessibilityRole="header" style={styles.sectionText}>
          {header}
        </Txt>
      )}
      <View style={[styles.section, { backgroundColor: colors.cell }]}>
        {rows.map((row, index) => (
          <View key={index}>
            {index > 0 && <View style={[styles.separator, { backgroundColor: colors.separator }]} />}
            {row}
          </View>
        ))}
      </View>
      {footer !== undefined && <View style={styles.sectionText}>{footer}</View>}
    </View>
  );
}

export function Row({ label, value, tone = 'label', onPress }: { label: string; value?: string; tone?: Tone; onPress?: () => void }) {
  const content = (
    <>
      <Txt tone={tone} style={value === undefined && styles.grow}>
        {label}
      </Txt>
      {value !== undefined && (
        <Txt tone="secondary" selectable style={styles.value}>
          {value}
        </Txt>
      )}
    </>
  );

  return onPress === undefined ? (
    <View accessible style={styles.row}>
      {content}
    </View>
  ) : (
    <Pressable accessibilityRole="button" onPress={onPress} style={({ pressed }) => [styles.row, pressed && { backgroundColor: colors.fill }]}>
      {content}
    </Pressable>
  );
}

/** Centered message for empty lists, dead links and errors. */
export function Message({ symbol, title, text, children }: { symbol: SymbolViewProps['name']; title: string; text?: string; children?: ReactNode }) {
  return (
    <View style={styles.message}>
      <SymbolView name={symbol} size={48} tintColor={colors.secondary} accessibilityElementsHidden />
      <Txt variant="title" accessibilityRole="header" style={styles.centered}>
        {title}
      </Txt>
      {text !== undefined && (
        <Txt tone="secondary" style={styles.centered}>
          {text}
        </Txt>
      )}
      {children}
    </View>
  );
}

export function ErrorText({ children }: { children: string }) {
  return (
    // Without an own label VoiceOver would read the name of the symbol first.
    <View style={styles.error} accessible accessibilityRole="alert" accessibilityLabel={children}>
      <SymbolView name="exclamationmark.circle.fill" size={18} tintColor={colors.destructive} />
      <Txt variant="subheadline" tone="destructive" style={styles.grow}>
        {children}
      </Txt>
    </View>
  );
}

export function LoadError({ error, onRetry }: { error: unknown; onRetry: () => void }) {
  return (
    <Message symbol="wifi.exclamationmark" title={errorText(error)}>
      <Button title={t('common.retry')} onPress={onRetry} />
    </Message>
  );
}

/** For someone who is signed in, but not in a family yet. */
export function NoFamily({ credentials }: { credentials: Credentials }) {
  return (
    <Message symbol="person.2" title={t('family.noneTitle')} text={t('family.noneText')}>
      <Button title={t('family.openBrowser')} onPress={() => void openBrowserAsync(`${credentials.serverUrl}/family/new`)} />
    </Message>
  );
}

/** What the server says about a change it refused, else the general text. */
export function refusalText(error: unknown): string {
  return error instanceof ApiError && (error.status === 403 || error.status === 422) && error.message !== '' ? error.message : errorText(error);
}

export function errorText(error: unknown): string {
  const status = error instanceof ApiError ? error.status : -1;
  if (status === -1) {
    console.warn(error);
  }

  return status === 0 ? t('error.offline') : status === 429 ? t('error.tooMany') : t('error.server');
}

export const styles = StyleSheet.create({
  page: { padding: 16, gap: 24 },
  grow: { flex: 1 },
  shrink: { flexShrink: 1 },
  centered: { textAlign: 'center' },
  dimmed: { opacity: 0.6 },
  button: { minHeight: 50, borderRadius: 25, borderCurve: 'continuous', paddingHorizontal: 20, paddingVertical: 12, flexDirection: 'row', gap: 10, alignItems: 'center', justifyContent: 'center' },
  section: { borderRadius: 20, borderCurve: 'continuous', overflow: 'hidden' },
  sectionText: { paddingHorizontal: 16, paddingVertical: 8 },
  separator: { height: StyleSheet.hairlineWidth, marginLeft: 16 },
  row: { minHeight: 48, paddingHorizontal: 16, paddingVertical: 12, flexDirection: 'row', gap: 12, alignItems: 'center' },
  value: { flex: 1, textAlign: 'right' },
  message: { paddingHorizontal: 16, paddingVertical: 48, gap: 12, alignItems: 'center' },
  error: { flexDirection: 'row', gap: 8, alignItems: 'center' },
});
