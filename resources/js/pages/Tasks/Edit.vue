<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { AvatarFallback, AvatarRoot } from 'reka-ui';
import { computed, ref } from 'vue';
import AppHeader from '@/components/AppHeader.vue';
import DatePicker from '@/components/DatePicker.vue';
import LocationPicker from '@/components/LocationPicker.vue';
import Select from '@/components/Select.vue';
import {
    index as tasksIndex,
    update,
} from '@/actions/App/Http/Controllers/TaskController';

interface TaskAssignee {
    id: number;
    full_name: string;
    job_title: string;
    type: 'supervisor' | 'field_worker';
}

interface Task {
    id: number;
    title: string;
    description: string | null;
    due_date: string | null;
    priority: 'normal' | 'high' | 'urgent';
    recurrence: string;
    recurrence_interval: number | null;
    recurrence_weekday: number | null;
    recurrence_day_of_month: number | null;
    recurrence_ends_on: string | null;
    location_lat: number | null;
    location_lng: number | null;
    location_radius: number | null;
    assignees: TaskAssignee[];
}

interface EmployeeOption {
    id: number;
    full_name: string;
    job_title: string;
    type: 'supervisor' | 'field_worker';
}

const props = defineProps<{
    task: Task;
    employees: EmployeeOption[];
    priorities: Record<string, string>;
    recurrences: Record<string, string>;
}>();

const employeeSearch = ref('');

const filteredEmployees = computed(() => {
    const query = employeeSearch.value.trim().toLowerCase();

    if (!query) {
        return props.employees;
    }

    return props.employees.filter(
        (employee) =>
            employee.full_name.toLowerCase().includes(query) ||
            employee.job_title.toLowerCase().includes(query),
    );
});

const toDateInput = (value: string | null): string => (value ? value.slice(0, 10) : '');

const form = useForm({
    title: props.task.title,
    description: props.task.description ?? '',
    due_date: toDateInput(props.task.due_date),
    priority: props.task.priority,
    recurrence: props.task.recurrence || 'none',
    recurrence_interval: props.task.recurrence_interval?.toString() ?? '',
    recurrence_weekday: props.task.recurrence_weekday?.toString() ?? '',
    recurrence_day_of_month: props.task.recurrence_day_of_month?.toString() ?? '',
    recurrence_ends_on: toDateInput(props.task.recurrence_ends_on),
    employee_ids: props.task.assignees.map((assignee) => assignee.id),
    location_lat: props.task.location_lat,
    location_lng: props.task.location_lng,
    location_radius: props.task.location_radius,
});

const isRecurring = computed(() => form.recurrence !== 'none');
const isEveryXDays = computed(() => form.recurrence === 'every_x_days');
const isWeekly = computed(() => form.recurrence === 'weekly');
const isMonthly = computed(() => form.recurrence === 'monthly');

const weekdays = [
    { value: 1, label: 'Monday' },
    { value: 2, label: 'Tuesday' },
    { value: 3, label: 'Wednesday' },
    { value: 4, label: 'Thursday' },
    { value: 5, label: 'Friday' },
    { value: 6, label: 'Saturday' },
    { value: 0, label: 'Sunday' },
];

const monthDays = Array.from({ length: 31 }, (_, i) => i + 1);

const weekdayOptions = Object.fromEntries(weekdays.map((day) => [day.value, day.label]));

const monthDayOptions = Object.fromEntries(monthDays.map((day) => [day, String(day)]));

function toggleEmployee(id: number) {
    const index = form.employee_ids.indexOf(id);

    if (index === -1) {
        form.employee_ids.push(id);
    } else {
        form.employee_ids.splice(index, 1);
    }
}

function submit() {
    form.put(update.url(props.task.id));
}

function initials(name: string): string {
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0))
        .join('')
        .toUpperCase();
}
</script>

<template>
    <Head :title="`Edit ${task.title}`" />

    <div class="min-h-screen bg-slate-100">
        <AppHeader active="tasks" :back-url="tasksIndex.url()" />

        <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6 sm:py-12">
            <h1 class="text-2xl font-semibold text-slate-900">Edit task</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update the task details, schedule, and assignees.
            </p>

            <form class="mt-8 grid gap-6 lg:grid-cols-3" @submit.prevent="submit">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6 lg:col-span-2">
                    <h2 class="text-sm font-semibold text-slate-900">
                        Task details
                    </h2>

                    <div class="mt-4 space-y-4">
                        <div>
                            <label
                                for="title"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                                >Title</label
                            >
                            <input
                                id="title"
                                v-model="form.title"
                                type="text"
                                placeholder="e.g. Inspect north site wiring"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                            />
                            <p
                                v-if="form.errors.title"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ form.errors.title }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="description"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                                >Description</label
                            >
                            <textarea
                                id="description"
                                v-model="form.description"
                                rows="3"
                                placeholder="Optional details…"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                            />
                            <p
                                v-if="form.errors.description"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ form.errors.description }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
                    <h2 class="text-sm font-semibold text-slate-900">
                        Schedule &amp; priority
                    </h2>

                    <div class="mt-4 space-y-4">
                        <div class="grid gap-4">
                            <div>
                                <label
                                    class="mb-1.5 block text-sm font-medium text-slate-700"
                                    >Due date
                                    <span class="text-red-500">*</span></label
                                >
                                <DatePicker v-model="form.due_date" />
                                <p
                                    v-if="form.errors.due_date"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ form.errors.due_date }}
                                </p>
                            </div>

                            <div>
                                <label
                                    for="priority"
                                    class="mb-1.5 block text-sm font-medium text-slate-700"
                                    >Priority</label
                                >
                                <Select
                                    :model-value="form.priority"
                                    :options="priorities"
                                    @update:model-value="
                                        (value) =>
                                            (form.priority =
                                                value as 'normal' | 'high' | 'urgent')
                                    "
                                />
                                <p
                                    v-if="form.errors.priority"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ form.errors.priority }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <label
                                for="recurrence"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                                >Repeat</label
                            >
                            <Select v-model="form.recurrence" :options="recurrences" />
                            <p
                                v-if="form.errors.recurrence"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ form.errors.recurrence }}
                            </p>
                        </div>

                        <div v-if="isRecurring" class="grid gap-4">
                            <div v-if="isEveryXDays">
                                <label
                                    for="recurrence_interval"
                                    class="mb-1.5 block text-sm font-medium text-slate-700"
                                    >Every</label
                                >
                                <div class="flex items-center gap-2">
                                    <input
                                        id="recurrence_interval"
                                        v-model="form.recurrence_interval"
                                        type="number"
                                        min="1"
                                        max="365"
                                        placeholder="7"
                                        class="w-24 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                                    />
                                    <span class="text-sm text-slate-500">days</span>
                                </div>
                                <p
                                    v-if="form.errors.recurrence_interval"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ form.errors.recurrence_interval }}
                                </p>
                            </div>

                            <div v-if="isWeekly">
                                <label
                                    for="recurrence_weekday"
                                    class="mb-1.5 block text-sm font-medium text-slate-700"
                                    >On</label
                                >
                                <Select
                                    v-model="form.recurrence_weekday"
                                    :options="weekdayOptions"
                                    placeholder="Select a day"
                                />
                                <p
                                    v-if="form.errors.recurrence_weekday"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ form.errors.recurrence_weekday }}
                                </p>
                            </div>

                            <div v-if="isMonthly">
                                <label
                                    for="recurrence_day_of_month"
                                    class="mb-1.5 block text-sm font-medium text-slate-700"
                                    >On day</label
                                >
                                <Select
                                    v-model="form.recurrence_day_of_month"
                                    :options="monthDayOptions"
                                    placeholder="Select a day"
                                />
                                <p
                                    v-if="form.errors.recurrence_day_of_month"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ form.errors.recurrence_day_of_month }}
                                </p>
                            </div>

                            <div>
                                <label
                                    for="recurrence_ends_on"
                                    class="mb-1.5 block text-sm font-medium text-slate-700"
                                    >Ends on
                                    <span class="font-normal text-slate-400"
                                        >(optional)</span
                                    ></label
                                >
                                <DatePicker v-model="form.recurrence_ends_on" />
                                <p
                                    v-if="form.errors.recurrence_ends_on"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ form.errors.recurrence_ends_on }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6 lg:col-span-3">
                    <h2 class="text-sm font-semibold text-slate-900">
                        Assignment
                    </h2>

                    <div class="mt-4">
                        <div class="mb-1.5 flex items-center justify-between">
                            <span class="text-sm font-medium text-slate-700"
                                >Assign to</span
                            >
                            <span
                                v-if="form.employee_ids.length > 0"
                                class="text-xs font-medium text-indigo-600"
                            >
                                {{ form.employee_ids.length }}
                                selected
                            </span>
                        </div>
                        <div class="overflow-hidden rounded-lg border border-slate-200">
                            <div class="border-b border-slate-100 p-2">
                                <div
                                    class="flex items-center gap-2 rounded-md bg-slate-50 px-2.5 py-1.5"
                                >
                                    <FontAwesomeIcon
                                        icon="magnifying-glass"
                                        class="text-xs text-slate-400"
                                    />
                                    <input
                                        v-model="employeeSearch"
                                        type="text"
                                        placeholder="Search by name or job title…"
                                        class="w-full bg-transparent text-sm outline-none placeholder:text-slate-400"
                                    />
                                </div>
                            </div>
                            <div class="max-h-52 overflow-y-auto p-1.5">
                                <button
                                    v-for="employee in filteredEmployees"
                                    :key="employee.id"
                                    type="button"
                                    class="flex w-full items-center gap-3 rounded-lg px-2 py-1.5 text-left transition"
                                    :class="
                                        form.employee_ids.includes(employee.id)
                                            ? 'bg-indigo-50'
                                            : 'hover:bg-slate-50'
                                    "
                                    @click="toggleEmployee(employee.id)"
                                >
                                    <AvatarRoot
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold"
                                        :class="
                                            form.employee_ids.includes(employee.id)
                                                ? 'bg-indigo-600 text-white'
                                                : 'bg-indigo-100 text-indigo-700'
                                        "
                                    >
                                        <AvatarFallback>
                                            {{ initials(employee.full_name) }}
                                        </AvatarFallback>
                                    </AvatarRoot>
                                    <span class="min-w-0 flex-1">
                                        <span
                                            class="block truncate text-sm font-medium"
                                            :class="
                                                form.employee_ids.includes(employee.id)
                                                    ? 'text-indigo-900'
                                                    : 'text-slate-800'
                                            "
                                            >{{ employee.full_name }}</span
                                        >
                                        <span
                                            class="block truncate text-xs text-slate-500"
                                            >{{ employee.job_title }}</span
                                        >
                                    </span>
                                    <FontAwesomeIcon
                                        :icon="
                                            form.employee_ids.includes(employee.id)
                                                ? 'circle-check'
                                                : 'circle'
                                        "
                                        :class="
                                            form.employee_ids.includes(employee.id)
                                                ? 'text-indigo-600'
                                                : 'text-slate-300'
                                        "
                                    />
                                </button>
                                <p
                                    v-if="filteredEmployees.length === 0"
                                    class="px-2 py-4 text-center text-xs text-slate-400"
                                >
                                    No employees found.
                                </p>
                            </div>
                        </div>
                        <p
                            v-if="form.errors.employee_ids"
                            class="mt-1 text-xs text-red-600"
                        >
                            {{ form.errors.employee_ids }}
                        </p>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6 lg:col-span-3">
                    <h2 class="text-sm font-semibold text-slate-900">
                        Location
                        <span class="font-normal text-slate-400"
                            >(optional)</span
                        >
                    </h2>

                    <div
                        class="mt-3 rounded-lg border border-indigo-100 bg-indigo-50/60 px-4 py-3"
                    >
                        <p class="text-xs font-semibold text-indigo-900">
                            How to set the task area
                        </p>
                        <ol
                            class="mt-1.5 list-decimal space-y-0.5 pl-4 text-xs text-indigo-800/80"
                        >
                            <li>Click anywhere on the map to place the area center.</li>
                            <li>Drag the marker to move the center.</li>
                            <li>
                                Drag the circle edge or use the slider to set the
                                radius (shown in km).
                            </li>
                            <li>
                                Click <span class="font-medium">Clear</span> to
                                remove the area — the field is optional.
                            </li>
                        </ol>
                    </div>

                    <div class="mt-4">
                        <LocationPicker
                            v-model:lat="form.location_lat"
                            v-model:lng="form.location_lng"
                            v-model:radius="form.location_radius"
                        />
                        <p
                            v-if="form.errors.location_lat || form.errors.location_lng || form.errors.location_radius"
                            class="mt-1 text-xs text-red-600"
                        >
                            {{ form.errors.location_lat || form.errors.location_lng || form.errors.location_radius }}
                        </p>
                    </div>
                </div>

                <div
                    class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end lg:col-span-3"
                >
                    <Link
                        :href="tasksIndex.url()"
                        class="rounded-lg px-4 py-2 text-center text-sm font-medium text-slate-600 hover:bg-slate-100"
                    >
                        Cancel
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500 disabled:opacity-60"
                    >
                        {{ form.processing ? 'Saving…' : 'Save changes' }}
                    </button>
                </div>
            </form>
        </main>
    </div>
</template>
