<script setup lang="ts">
import { parseDate } from '@internationalized/date';
import {
    DatePickerCalendar,
    DatePickerCell,
    DatePickerCellTrigger,
    DatePickerContent,
    DatePickerField,
    DatePickerGrid,
    DatePickerGridBody,
    DatePickerGridHead,
    DatePickerGridRow,
    DatePickerHeadCell,
    DatePickerHeader,
    DatePickerHeading,
    DatePickerInput,
    DatePickerNext,
    DatePickerPrev,
    DatePickerRoot,
    DatePickerTrigger,
} from 'reka-ui';
import { ref, watch } from 'vue';

const props = defineProps<{
    modelValue?: string;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const dateValue = ref<any>(null);

watch(
    () => props.modelValue,
    (value) => {
        if (!value) {
            dateValue.value = null;

            return;
        }

        try {
            dateValue.value = parseDate(value);
        } catch {
            dateValue.value = null;
        }
    },
    { immediate: true },
);

watch(dateValue, (value) => {
    const date = value ? value.toString() : '';

    if (date !== props.modelValue) {
        emit('update:modelValue', date);
    }
});
</script>

<template>
    <DatePickerRoot v-model="dateValue" locale="en-GB">
        <DatePickerField
            v-slot="{ segments }"
            class="flex w-full items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus-within:border-indigo-500 focus-within:ring-1 focus-within:ring-indigo-500"
        >
            <DatePickerInput
                v-for="(segment, index) in segments"
                :key="index"
                :part="segment.part"
                :class="
                    segment.part === 'literal'
                        ? 'w-auto text-slate-300'
                        : segment.part === 'year'
                          ? 'w-14 bg-transparent text-center outline-none'
                          : 'w-7 bg-transparent text-center outline-none'
                "
            >
                {{ segment.value }}
            </DatePickerInput>
            <DatePickerTrigger
                class="ml-auto flex h-5 w-5 items-center justify-center rounded text-slate-400 transition hover:text-slate-600"
            >
                <FontAwesomeIcon icon="calendar-days" class="text-xs" />
            </DatePickerTrigger>
        </DatePickerField>
        <DatePickerContent
            class="z-50 rounded-xl border border-slate-200 bg-white p-3 shadow-xl"
        >
            <DatePickerCalendar v-slot="{ grid, weekDays }">
                <DatePickerHeader class="mb-2 flex items-center justify-between">
                    <DatePickerPrev
                        class="rounded-md p-1.5 text-slate-500 transition hover:bg-slate-100"
                    >
                        <FontAwesomeIcon icon="chevron-left" class="text-xs" />
                    </DatePickerPrev>
                    <DatePickerHeading
                        class="text-sm font-medium text-slate-700"
                    />
                    <DatePickerNext
                        class="rounded-md p-1.5 text-slate-500 transition hover:bg-slate-100"
                    >
                        <FontAwesomeIcon icon="chevron-right" class="text-xs" />
                    </DatePickerNext>
                </DatePickerHeader>
                <DatePickerGrid
                    v-for="month in grid"
                    :key="month.value.toString()"
                    class="w-full border-collapse"
                >
                    <DatePickerGridHead>
                        <DatePickerGridRow>
                            <DatePickerHeadCell
                                v-for="day in weekDays"
                                :key="day"
                                class="px-1 pb-1 text-center text-xs font-medium text-slate-400"
                            >
                                {{ day }}
                            </DatePickerHeadCell>
                        </DatePickerGridRow>
                    </DatePickerGridHead>
                    <DatePickerGridBody>
                        <DatePickerGridRow
                            v-for="(row, rowIndex) in month.rows"
                            :key="rowIndex"
                        >
                            <DatePickerCell
                                v-for="date in row"
                                :key="date.toString()"
                                :date="date"
                                class="p-0"
                            >
                                <DatePickerCellTrigger
                                    :day="date"
                                    :month="month.value"
                                    class="flex h-8 w-8 items-center justify-center rounded-full text-sm text-slate-700 transition hover:bg-indigo-50 data-[selected]:bg-indigo-600 data-[selected]:text-white data-[outside-view]:text-slate-300 data-[disabled]:opacity-40 data-[unavailable]:opacity-40"
                                />
                            </DatePickerCell>
                        </DatePickerGridRow>
                    </DatePickerGridBody>
                </DatePickerGrid>
            </DatePickerCalendar>
        </DatePickerContent>
    </DatePickerRoot>
</template>
