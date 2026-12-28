<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import {
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
} from 'reka-ui';
import { ref } from 'vue';
import AppHeader from '@/components/AppHeader.vue';
import FlashToast from '@/components/FlashToast.vue';
import Pagination from '@/components/Pagination.vue';
import type { Paginator } from '@/types';
import {
    destroyAudio as destroyReportAudio,
    destroyPhoto as destroyReportPhoto,
    store as storeReport,
} from '@/actions/App/Http/Controllers/TaskReportController';
import type { EmployeeProfile } from '@/types/auth';

interface TaskReport {
    id: number;
    description: string;
    photo_urls: string[];
    photo_thumbnails: string[];
    photo_ids: number[];
    audio_urls: string[];
    audio_ids: number[];
    created_at: string;
    updated_at: string;
}

interface MyTask {
    id: number;
    title: string;
    description: string | null;
    due_date: string | null;
    priority: 'normal' | 'high' | 'urgent';
    status: 'pending' | 'validated' | 'blocked';
    reports: TaskReport[];
    created_at: string;
    updated_at: string;
}

defineProps<{
    tasks: Paginator<MyTask>;
    canManageTasks: boolean;
}>();

const page = usePage();
const employee = page.props.auth.employee as EmployeeProfile | null;

const reportOpen = ref(false);
const reportTask = ref<MyTask | null>(null);

const reportForm = useForm({
    description: '',
    photos: [] as File[],
});

function openReport(task: MyTask) {
    reportTask.value = task;
    reportForm.description = task.reports[0]?.description ?? '';
    reportForm.photos = [];
    reportForm.clearErrors();
    reportOpen.value = true;
}

function onPhotos(event: Event) {
    const input = event.target as HTMLInputElement;
    reportForm.photos = input.files ? Array.from(input.files) : [];
}

function submitReport() {
    if (!reportTask.value) {
        return;
    }

    reportForm.post(storeReport.url(reportTask.value.id), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            reportOpen.value = false;
            reportForm.reset();
        },
    });
}

function removePhoto(taskId: number, mediaId: number) {
    if (!window.confirm('Remove this photo from the report?')) {
        return;
    }

    router.delete(destroyReportPhoto.url({ task: taskId, media: mediaId }), {
        preserveScroll: true,
    });
}

function removeAudio(taskId: number, mediaId: number) {
    if (!window.confirm('Remove this audio from the report?')) {
        return;
    }

    router.delete(destroyReportAudio.url({ task: taskId, media: mediaId }), {
        preserveScroll: true,
    });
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

const priorityClasses: Record<MyTask['priority'], string> = {
    normal: 'bg-blue-100 text-blue-700',
    high: 'bg-amber-100 text-amber-700',
    urgent: 'bg-red-100 text-red-700',
};

const statusClasses: Record<MyTask['status'], string> = {
    pending: 'bg-amber-100 text-amber-700',
    validated: 'bg-emerald-100 text-emerald-700',
    blocked: 'bg-red-100 text-red-700',
};
</script>

<template>
    <Head title="Dashboard" />

    <div class="min-h-screen bg-slate-100">
        <AppHeader active="dashboard" />

        <main class="mx-auto max-w-5xl px-6 py-12">
            <h1 class="text-2xl font-semibold text-slate-900">
                Welcome, {{ employee?.full_name ?? 'there' }}
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Your assigned tasks and reports.
            </p>

            <ul class="mt-8 space-y-4">
                <li
                    v-for="task in tasks.data"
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
                                >
                                    {{ task.status }}
                                </span>
                                <span
                                    v-if="task.reports.length > 0"
                                    class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-emerald-700"
                                >
                                    Reported
                                </span>
                            </div>
                            <p
                                v-if="task.description"
                                class="mt-1 text-sm text-slate-500"
                            >
                                {{ task.description }}
                            </p>
                            <p class="mt-1 text-xs text-slate-400">
                                Due {{ formatDate(task.due_date) }}
                            </p>
                        </div>

                        <button
                            type="button"
                            class="shrink-0 rounded-lg px-3 py-1.5 text-sm font-medium"
                            :class="
                                task.reports.length > 0
                                    ? 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                                    : 'bg-indigo-600 text-white hover:bg-indigo-500'
                            "
                            @click="openReport(task)"
                        >
                            {{
                                task.reports.length > 0
                                    ? 'Update report'
                                    : 'Submit report'
                            }}
                        </button>
                    </div>

                    <div
                        v-if="task.reports[0]"
                        class="mt-4 rounded-xl bg-slate-50 p-4"
                    >
                        <p class="text-sm text-slate-600">
                            {{ task.reports[0].description }}
                        </p>
                        <div
                            v-if="task.reports[0].photo_thumbnails.length > 0"
                            class="mt-3 flex flex-wrap gap-2"
                        >
                            <div
                                v-for="(url, index) in task.reports[0]
                                    .photo_thumbnails"
                                :key="index"
                                class="relative"
                            >
                                <a
                                    :href="task.reports[0].photo_urls[index] ?? url"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <img
                                        :src="url"
                                        :alt="`Report photo ${index + 1}`"
                                        class="h-16 w-16 rounded-lg border border-slate-200 object-cover"
                                    />
                                </a>
                                <button
                                    v-if="task.reports[0].photo_ids[index]"
                                    type="button"
                                    class="absolute -right-1.5 -top-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-red-600 text-[10px] text-white shadow hover:bg-red-500"
                                    title="Remove photo"
                                    @click="
                                        removePhoto(
                                            task.id,
                                            task.reports[0].photo_ids[index],
                                        )
                                    "
                                >
                                    ×
                                </button>
                            </div>
                        </div>
                        <div
                            v-if="task.reports[0].audio_urls.length > 0"
                            class="mt-3 flex flex-col gap-2"
                        >
                            <div
                                v-for="(url, index) in task.reports[0].audio_urls"
                                :key="index"
                                class="relative flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2"
                            >
                                <audio controls preload="none" :src="url" class="h-8 flex-1"></audio>
                                <button
                                    v-if="task.reports[0].audio_ids[index]"
                                    type="button"
                                    class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-red-600 text-[10px] text-white shadow hover:bg-red-500"
                                    title="Remove audio"
                                    @click="
                                        removeAudio(
                                            task.id,
                                            task.reports[0].audio_ids[index],
                                        )
                                    "
                                >
                                    ×
                                </button>
                            </div>
                        </div>
                    </div>
                </li>

                <li
                    v-if="tasks.data.length === 0"
                    class="rounded-2xl border-2 border-dashed border-slate-300 bg-white px-6 py-16 text-center"
                >
                    <FontAwesomeIcon
                        icon="list-check"
                        class="mx-auto h-10 w-10 text-slate-300"
                    />
                    <h2 class="mt-4 font-semibold text-slate-700">
                        No tasks assigned
                    </h2>
                    <p class="mt-1 text-sm text-slate-400">
                        When a supervisor assigns you a task, it will appear
                        here.
                    </p>
                </li>
            </ul>

            <Pagination :links="tasks.links" />

            <!-- Report dialog -->
            <DialogRoot v-model:open="reportOpen">
                <DialogPortal>
                    <DialogOverlay
                        class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm"
                    />
                    <DialogContent
                        class="fixed left-1/2 top-1/2 z-50 max-h-[90vh] w-full max-w-lg -translate-x-1/2 -translate-y-1/2 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl"
                    >
                        <DialogTitle class="text-lg font-semibold">
                            Report — {{ reportTask?.title }}
                        </DialogTitle>
                        <DialogDescription class="mt-1 text-sm text-slate-500">
                            Describe the work done. Photos are optional.
                        </DialogDescription>

                        <form
                            class="mt-6 space-y-4"
                            @submit.prevent="submitReport"
                        >
                            <div>
                                <label
                                    for="report_description"
                                    class="mb-1.5 block text-sm font-medium text-slate-700"
                                    >Description</label
                                >
                                <textarea
                                    id="report_description"
                                    v-model="reportForm.description"
                                    rows="4"
                                    placeholder="What was done?"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                                />
                                <p
                                    v-if="reportForm.errors.description"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ reportForm.errors.description }}
                                </p>
                            </div>

                            <div>
                                <label
                                    for="report_photos"
                                    class="mb-1.5 block text-sm font-medium text-slate-700"
                                    >Photos</label
                                >
                                <input
                                    id="report_photos"
                                    type="file"
                                    accept="image/*"
                                    multiple
                                    class="w-full text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-600 hover:file:bg-slate-200"
                                    @change="onPhotos"
                                />
                                <p
                                    v-if="reportForm.errors.photos"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ reportForm.errors.photos }}
                                </p>
                            </div>

                            <div class="flex justify-end gap-2 pt-2">
                                <DialogClose as-child>
                                    <button
                                        type="button"
                                        class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100"
                                    >
                                        Cancel
                                    </button>
                                </DialogClose>
                                <button
                                    type="submit"
                                    :disabled="reportForm.processing"
                                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500 disabled:opacity-60"
                                >
                                    {{
                                        reportForm.processing
                                            ? 'Submitting…'
                                            : 'Submit report'
                                    }}
                                </button>
                            </div>
                        </form>
                    </DialogContent>
                </DialogPortal>
            </DialogRoot>

            <FlashToast />
        </main>
    </div>
</template>
