import { type ComponentRef, type PropsWithChildren, useEffect, useLayoutEffect, useRef } from 'react';
import { Pressable, ScrollView, StyleSheet, useWindowDimensions } from 'react-native';
import { Gesture } from 'react-native-gesture-handler';
import Animated, { type SharedValue, useAnimatedStyle, useSharedValue, withTiming } from 'react-native-reanimated';
import { scheduleOnRN } from 'react-native-worklets';

import { Txt } from './kit';
import { colors } from './theme';

export type Choice = { key: string; label: string };

/** Swiping left shows the next entry, swiping right the one before; the content follows the finger. */
export function useSwipe(selected: number, count: number, onSelect: (index: number) => void) {
  const { width } = useWindowDimensions();
  const x = useSharedValue(0);
  const shown = useRef(selected);

  // The new content comes in from the side it was swiped or chosen from.
  useLayoutEffect(() => {
    if (shown.current !== selected) {
      x.set(selected > shown.current ? width : -width);
      x.set(withTiming(0, { duration: 220 }));
      shown.current = selected;
    }
  }, [selected, width, x]);

  // The older builder attaches to the list itself. The newer hooks put a view around it, and the
  // large title would no longer find the list it collapses with.
  const gesture = Gesture.Pan()
    .activeOffsetX([-20, 20])
    .failOffsetY([-12, 12])
    .onUpdate(({ translationX }) => {
      const atEnd = translationX < 0 ? selected === count - 1 : selected === 0;
      x.set(atEnd ? translationX / 5 : translationX);
    })
    .onEnd(({ translationX, velocityX }) => {
      const far = Math.abs(translationX) > width / 4 || Math.abs(velocityX) > 600;
      const next = selected + (translationX < 0 ? 1 : -1);
      if (!far || next < 0 || next >= count || velocityX * translationX < 0) {
        x.set(withTiming(0, { duration: 220 }));
        return;
      }
      x.set(
        withTiming(translationX < 0 ? -width : width, { duration: 140 }, () => {
          scheduleOnRN(onSelect, next);
        }),
      );
    })
    .onFinalize((_event, success) => {
      if (!success) {
        x.set(withTiming(0, { duration: 220 }));
      }
    });

  return { gesture, x };
}

/** Everything that moves with the finger. */
export function Swiped({ x, children }: PropsWithChildren<{ x: SharedValue<number> }>) {
  const style = useAnimatedStyle(() => ({ transform: [{ translateX: x.get() }] }));

  return <Animated.View style={style}>{children}</Animated.View>;
}

/** Row of choices that scrolls sideways; the chosen one is always in view. */
export function Choices({ choices, selected, onSelect, label }: { choices: Choice[]; selected: number; onSelect: (index: number) => void; label: string }) {
  const { width } = useWindowDimensions();
  const scroll = useRef<ComponentRef<typeof ScrollView>>(null);
  const places = useRef<{ x: number; width: number }[]>([]);

  useEffect(() => {
    const place = places.current[selected];
    if (place !== undefined) {
      scroll.current?.scrollTo({ x: Math.max(0, place.x + place.width / 2 - width / 2), animated: true });
    }
  }, [selected, width]);

  return (
    <ScrollView
      ref={scroll}
      horizontal
      showsHorizontalScrollIndicator={false}
      alwaysBounceHorizontal={false}
      accessibilityLabel={label}
      style={styles.choices}
      contentContainerStyle={styles.choicesContent}>
      {choices.map((choice, index) => {
        const on = index === selected;

        return (
          <Pressable
            key={choice.key}
            accessibilityRole="button"
            accessibilityState={{ selected: on }}
            onLayout={({ nativeEvent }) => {
              places.current[index] = nativeEvent.layout;
            }}
            onPress={() => onSelect(index)}
            style={[styles.choice, { backgroundColor: on ? colors.tint : colors.cell }]}>
            <Txt variant={on ? 'headline' : 'body'} style={on && { color: colors.onTint }}>
              {choice.label}
            </Txt>
          </Pressable>
        );
      })}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  choices: { marginHorizontal: -16, marginBottom: 10, flexGrow: 0 },
  choicesContent: { paddingHorizontal: 16, gap: 8 },
  choice: { minHeight: 44, minWidth: 64, paddingHorizontal: 18, borderRadius: 22, alignItems: 'center', justifyContent: 'center' },
});
