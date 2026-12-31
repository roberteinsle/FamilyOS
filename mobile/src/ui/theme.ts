import { type ColorValue, DynamicColorIOS, Platform, PlatformColor } from 'react-native';

const ios = Platform.OS === 'ios';
const system = (name: string, fallback: string): ColorValue => (ios ? PlatformColor(name) : fallback);

/** System colors, so light, dark and higher contrast follow the iPhone; only the tint is ours (resources/css/app.css). */
export const colors = {
  tint: (ios ? DynamicColorIOS({ light: '#4a2343', dark: '#dcb3d3' }) : '#4a2343') as ColorValue,
  onTint: (ios ? DynamicColorIOS({ light: '#ffffff', dark: '#2a1427' }) : '#ffffff') as ColorValue,
  label: system('label', '#000000'),
  secondary: system('secondaryLabel', '#6b6b70'),
  background: system('systemBackground', '#ffffff'),
  grouped: system('systemGroupedBackground', '#f2f2f7'),
  cell: system('secondarySystemGroupedBackground', '#ffffff'),
  fill: system('tertiarySystemFill', '#ececf0'),
  separator: system('separator', '#c6c6c8'),
  destructive: system('systemRed', '#d70015'),
};

/** Apple's text styles at the default size; React Native scales them with Dynamic Type. */
export const type = {
  title: { fontSize: 28, lineHeight: 34, fontWeight: '700' },
  headline: { fontSize: 17, lineHeight: 22, fontWeight: '600' },
  body: { fontSize: 17, lineHeight: 24 },
  subheadline: { fontSize: 15, lineHeight: 20 },
  footnote: { fontSize: 13, lineHeight: 18 },
} as const;
