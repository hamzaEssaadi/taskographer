<script setup lang="ts">
import {
    SelectContent,
    SelectIcon,
    SelectItem,
    SelectItemIndicator,
    SelectItemText,
    SelectPortal,
    SelectRoot,
    SelectTrigger,
    SelectValue,
    SelectViewport,
} from 'reka-ui';

const props = defineProps<{
    modelValue?: string;
    options: Record<string, string>;
    placeholder?: string;
    disabled?: boolean;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();
</script>

<template>
    <SelectRoot
        :model-value="props.modelValue || undefined"
        :disabled="props.disabled"
        @update:model-value="(value) => emit('update:modelValue', String(value))"
    >
        <SelectTrigger
            class="flex w-full items-center justify-between gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 outline-none transition focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60"
        >
            <SelectValue
                :placeholder="props.placeholder ?? 'Select…'"
                class="truncate"
            />
            <SelectIcon class="shrink-0 text-slate-400">
                <FontAwesomeIcon icon="chevron-down" class="text-xs" />
            </SelectIcon>
        </SelectTrigger>
        <SelectPortal>
            <SelectContent
                class="z-50 max-h-60 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xl"
                position="popper"
                :side-offset="4"
            >
                <SelectViewport class="max-h-60 overflow-y-auto p-1">
                    <SelectItem
                        v-for="(label, value) in props.options"
                        :key="value"
                        :value="value"
                        class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-md px-3 py-2 text-sm text-slate-700 outline-none transition data-[highlighted]:bg-indigo-50 data-[state=checked]:font-medium data-[state=checked]:text-indigo-700"
                    >
                        <SelectItemText>{{ label }}</SelectItemText>
                        <SelectItemIndicator class="text-indigo-600">
                            <FontAwesomeIcon
                                icon="check"
                                class="text-xs"
                            />
                        </SelectItemIndicator>
                    </SelectItem>
                </SelectViewport>
            </SelectContent>
        </SelectPortal>
    </SelectRoot>
</template>
