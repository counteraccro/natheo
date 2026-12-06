/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Option d'un UiSegmentedControl
 */
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';

export interface SegmentedOption<T extends string | number = string> {
  value: T;
  label: string;
  icon?: IconName;
  disabled?: boolean;
}
