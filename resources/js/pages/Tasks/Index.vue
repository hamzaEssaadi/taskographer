<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogOverlay,
    AlertDialogPortal,
    AlertDialogRoot,
    AlertDialogTitle,
} from 'reka-ui';
import { ref } from 'vue';
import AppHeader from '@/components/AppHeader.vue';
import FlashToast from '@/components/FlashToast.vue';
import {
    create as createTask,
    destroy,
    edit as editTask,
} from '@/actions/App/Http/Controllers/TaskController';

interface Assignee {
    id: number;
    full_name: string;
    job_title: string;
    type: 'supervisor' | 'field_worker';
    pivot: {
        status: 'pending' | 'validated' | 'blocked';
    };
}

interface Task {
    id: number;
    title: string;
    description: string | null;
    due_date: string | null;
    priority: 'normal' | 'high' | 'urgent';
    status: 'pending' | 'validated' | 'blocked';
    recurrence: string;
    recurrence_interval: number | null;
    recurrence_weekday: number | null;
    recurrence_day_of_month: number | null;
    recurrence_ends_on: string | null;
    reports_count: number;
    assignees: Assignee[];
    created_at: string;
    updated_at: string;
}

defineProps<{
    tasks: Task[];
}>();

const taskToDelete = ref<Task | null>(null);
const deleteTarget = ref<Task | null>(null);
const weekdays = [
    { value: 1, label: 'Monday' },
    { value: 2, label: 'Tuesday' },
    { value: 3, label: 'Wednesday' },
    { value: 4, label: 'Thursday' },
    { value: 5, label: 'Friday' },
    { value: 6, label: 'Saturday' },
    { value: 0, label: 'Sunday' },
];

function askDelete(task: Task) {
    taskToDelete.value = task;
    deleteTarget.value = task;
}

function confirmDelete() {
    const task = deleteTarget.value;

    if (!task) {
        return;
    }

    router.delete(destroy.url(task.id), {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
}

function recurrenceBadge(task: Task): string {
    if (task.recurrence === 'every_x_days') {
        return `every ${task.recurrence_interval}d`;
    }

    if (task.recurrence === 'weekly' && task.recurrence_weekday !== null) {
        return (
            weekdays.find((d) => d.value === task.recurrence_weekday)?.label.slice(0, 3) ?? 'weekly'
        );
    }

    if (task.recurrence === 'monthly' && task.recurrence_day_of_month !== null) {
        return `day ${task.recurrence_day_of_month}`;
    }

    return task.recurrence;
}

function recurrenceTitle(task: Task): string {
    if (task.recurrence === 'every_x_days') {
        return `Repeats every ${task.recurrence_interval} days`;
    }

    if (task.recurrence === 'weekly' && task.recurrence_weekday !== null) {
        const day = weekdays.find((d) => d.value === task.recurrence_weekday);

        return `Repeats every ${day?.label ?? 'week'}`;
    }

    if (task.recurrence === 'monthly' && task.recurrence_day_of_month !== null) {
        return `Repeats monthly on day ${task.recurrence_day_of_month}`;
    }

    return `Repeats ${task.recurrence}`;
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

function formatDate(date: string | null): string {
    if (!date) {
        return 'No due date';
    }

    return new Date(date.includes('T') ? date : `${date}T00:00:00`).toLocaleDateString(undefined, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
}

const priorityClasses: Record<Task['priority'], string> = {
    normal: 'bg-blue-100 text-blue-700',
    high: 'bg-amber-100 text-amber-700',
    urgent: 'bg-red-100 text-red-700',
};

const statusClasses: Record<Task['status'], string> = {
    pending: 'bg-amber-100 text-amber-700',
    validated: 'bg-emerald-100 text-emerald-700',
    blocked: 'bg-red-100 text-red-700',
};

const assigneeChipClasses: Record<Assignee['pivot']['status'], string> = {
    pending: 'bg-amber-50 text-amber-700 ring-amber-200',
    validated: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    blocked: 'bg-red-50 text-red-700 ring-red-200',
};

const assigneeDotClasses: Record<Assignee['pivot']['status'], string> = {
    pending: 'bg-amber-400',
    validated: 'bg-emerald-500',
    blocked: 'bg-red-500',
};
</script>

<template>
    <Head title="Tasks" />

    <div class="min-h-screen bg-slate-100">
        <AppHeader active="tasks" />

        <main class="mx-auto max-w-5xl px-6 py-12">
            <div class="flex items-end justify-between">
                <div>
                    <h1 class="text-2xl font-semibold text-slate-900">Tasks</h1>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ tasks.length }}
                        {{ tasks.length === 1 ? 'task' : 'tasks' }} assigned to your team.
                    </p>
                </div>

                <Link
                    :href="createTask.url()"
                    class="flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500"
                >
                    <FontAwesomeIcon icon="plus" />
                    New task
                </Link>
            </div>

            <!-- Task list -->
            <ul class="mt-8 space-y-4">
                <li
                    v-for="task in tasks"
                    :key="task.id"
                    class="rounded-2xl border border-slate-200 bg-white p-5"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-semibold text-slate-900">
                                    {{ task.title }}
                                </h2>
                                <span
                                    class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase"
                                    :class="priorityClasses[task.priority]"
                                >
                                    {{ task.priority }}
                                </span>
                                <span
                                    class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase"
                                    :class="statusClasses[task.status]"
                                    :title="`Status: ${task.status}`"
                                >
                                    {{ task.status }}
                                </span>
                                <span
                                    v-if="task.recurrence !== 'none'"
                                    class="inline-flex items-center gap-1 rounded-full bg-violet-100 px-2 py-0.5 text-[10px] font-semibold text-violet-700"
                                    :title="recurrenceTitle(task)"
                                >
                                    <FontAwesomeIcon icon="rotate" class="text-[9px]" />
                                    {{ recurrenceBadge(task) }}
                                </span>
                            </div>
                            <p v-if="task.description" class="mt-1 text-sm text-slate-500">
                                {{ task.description }}
                            </p>
                            <p class="mt-1 text-xs text-slate-400">
                                Due {{ formatDate(task.due_date) }} ·
                                {{ task.reports_count }}
                                {{ task.reports_count === 1 ? 'report' : 'reports' }}
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-1">
                            <Link
                                :href="editTask.url(task.id)"
                                class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600"
                                title="Edit task"
                            >
                                <FontAwesomeIcon icon="pen" />
                            </Link>
                            <button
                                type="button"
                                class="rounded-lg p-2 text-slate-400 transition hover:bg-red-50 hover:text-red-600"
                                title="Delete task"
                                @click="askDelete(task)"
                            >
                                <FontAwesomeIcon icon="trash" />
                            </button>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <span
                            v-for="assignee in task.assignees"
                            :key="assignee.id"
                            class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium ring-1 ring-inset"
                            :class="assigneeChipClasses[assignee.pivot.status]"
                        >
                            <span
                                class="h-2 w-2 rounded-full"
                                :class="assigneeDotClasses[assignee.pivot.status]"
                            />
                            {{ assignee.full_name }}
                            <span class="opacity-60">·</span>
                            <span class="font-semibold capitalize">
                                {{ assignee.pivot.status }}
                            </span>
                            <span class="opacity-60">·</span>
                            {{ assignee.job_title }}
                        </span>
                    </div>
                </li>

                <li
                    v-if="tasks.length === 0"
                    class="rounded-2xl border-2 border-dashed border-slate-300 bg-white px-6 py-16 text-center"
                >
                    <FontAwesomeIcon icon="list-check" class="mx-auto h-10 w-10 text-slate-300" />
                    <h2 class="mt-4 font-semibold text-slate-700">No tasks yet</h2>
                    <p class="mt-1 text-sm text-slate-400">
                        Create your first task and assign it to your team.
                    </p>
                </li>
            </ul>

            <!-- Delete confirmation -->
            <AlertDialogRoot
                :open="taskToDelete !== null"
                @update:open="
                    (open) => {
                        if (!open) taskToDelete = null;
                    }
                "
            >
                <AlertDialogPortal>
                    <AlertDialogOverlay
                        class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm"
                    />
                    <AlertDialogContent
                        class="fixed left-1/2 top-1/2 z-50 w-full max-w-sm -translate-x-1/2 -translate-y-1/2 rounded-2xl bg-white p-6 shadow-2xl"
                    >
                        <AlertDialogTitle class="text-lg font-semibold"
                            >Delete task?</AlertDialogTitle
                        >
                        <AlertDialogDescription class="mt-1 text-sm text-slate-500">
                            "{{ taskToDelete?.title }}" and all its reports will be permanently
                            deleted.
                        </AlertDialogDescription>
                        <div class="mt-6 flex justify-end gap-2">
                            <AlertDialogCancel
                                class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100"
                            >
                                Cancel
                            </AlertDialogCancel>
                            <AlertDialogAction
                                class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-500"
                                @click="confirmDelete"
                            >
                                Delete
                            </AlertDialogAction>
                        </div>
                    </AlertDialogContent>
                </AlertDialogPortal>
            </AlertDialogRoot>

            <FlashToast />
        </main>
    </div>
</template>
