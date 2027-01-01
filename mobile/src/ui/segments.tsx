import SegmentedControl, { type SegmentedControlProps } from '@react-native-segmented-control/segmented-control';
import type { ComponentType } from 'react';
import { StyleSheet } from 'react-native';

// The types of the package do not fit this version of React Native yet.
const Control = SegmentedControl as unknown as ComponentType<SegmentedControlProps>;

/** Apple's segmented control. */
export function Segments({ values, selected, onSelect }: { values: string[]; selected: number; onSelect: (index: number) => void }) {
  return <Control values={values} selectedIndex={selected} onChange={(event) => onSelect(event.nativeEvent.selectedSegmentIndex)} style={styles.control} />;
}

const styles = StyleSheet.create({
  control: { height: 44 },
});
