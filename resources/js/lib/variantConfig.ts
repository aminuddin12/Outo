import type { ClassValue } from 'clsx';
import { cn } from '@/lib/utils';

type SlotMap = Record<string, string>;

type CompoundVariantRule = {
    variants: Record<string, string>;
    slots: Partial<SlotMap>;
};

export type VariantSchema<
    TSlots extends string,
    TVariants extends Record<
        string,
        Record<string, Partial<Record<TSlots, string>>>
    >,
> = {
    base: Record<TSlots, string>;
    variants: TVariants;
    compoundVariants?: CompoundVariantRule[];
    defaultVariants: Record<string, string>;
};

export function resolveSlotClasses<
    TSlots extends string,
    TVariants extends Record<
        string,
        Record<string, Partial<Record<TSlots, string>>>
    >,
>(
    schema: VariantSchema<TSlots, TVariants>,
    selectedVariants: Partial<{
        [K in keyof TVariants]: keyof TVariants[K] & string;
    }> = {},
    overrides: Partial<Record<TSlots, ClassValue>> = {},
): Record<TSlots, string> {
    const resolvedSelection: Record<string, string> = {
        ...schema.defaultVariants,
    };

    for (const [key, value] of Object.entries(selectedVariants)) {
        if (typeof value === 'string') {
            resolvedSelection[key] = value;
        }
    }

    const result = {} as Record<TSlots, string>;
    const slotNames = Object.keys(schema.base) as TSlots[];

    for (const slotName of slotNames) {
        const classes: ClassValue[] = [schema.base[slotName]];

        for (const variantKey of Object.keys(schema.variants)) {
            const selectedOption = resolvedSelection[variantKey];
            const variantGroup = schema.variants[variantKey];
            const slotClass = selectedOption
                ? variantGroup?.[selectedOption]?.[slotName]
                : undefined;

            if (slotClass) {
                classes.push(slotClass);
            }
        }

        if (schema.compoundVariants) {
            for (const rule of schema.compoundVariants) {
                const matchesAll = Object.entries(rule.variants).every(
                    ([key, expectedValue]) =>
                        resolvedSelection[key] === expectedValue,
                );

                if (matchesAll && rule.slots[slotName]) {
                    classes.push(rule.slots[slotName]);
                }
            }
        }

        if (overrides[slotName]) {
            classes.push(overrides[slotName]);
        }

        result[slotName] = cn(...classes);
    }

    return result;
}
