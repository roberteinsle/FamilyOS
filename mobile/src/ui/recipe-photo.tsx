import { Image, type ImageSource } from 'expo-image';
import { StyleSheet, View } from 'react-native';

import { t } from '@/i18n';

import { Txt } from './kit';

export function RecipePhoto({ source, generated = false }: { source: ImageSource | null; generated?: boolean }) {
  if (source === null) {
    return null;
  }

  return (
    <View style={styles.box}>
      <Image source={source} style={styles.photo} contentFit="cover" transition={150} accessibilityElementsHidden />
      {generated && (
        <Txt variant="footnote" tone="secondary">
          {t('recipe.aiPhoto')}
        </Txt>
      )}
    </View>
  );
}

const styles = StyleSheet.create({
  box: { gap: 8 },
  photo: { width: '100%', aspectRatio: 4 / 3, borderRadius: 20 },
});
