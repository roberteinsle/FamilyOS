import { getLocales } from 'expo-localization';

import de from './de.json';
import en from './en.json';
import es from './es.json';
import fr from './fr.json';

export type TextKey = keyof typeof en;

const languages: Record<string, Record<TextKey, string>> = { en, de, fr, es };

/** iOS restarts the app when its language changes, so reading it once is enough. */
export const language = getLocales().map((locale) => locale.languageCode ?? '').find((code) => code in languages) ?? 'en';

export function t(key: TextKey, values: Record<string, string | number> = {}): string {
  return languages[language][key].replace(/\{(\w+)\}/g, (match, name: string) => String(values[name] ?? match));
}

export function formatNumber(value: number): string {
  return new Intl.NumberFormat(language, { maximumFractionDigits: 2 }).format(value);
}
