<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppHeader from '@/components/AppHeader.vue';
import LocationMap from '@/components/LocationMap.vue';
import {
    index as achievementsIndex,
} from '@/actions/App/Http/Controllers/AchievementController';

interface Assignee {
    id: number;
    full_name: string;
    job_title: string;
    type: 'supervisor' | 'field_worker';
    pivot: { status: 'pending' | 'validated' | 'blocked' };
}

interface Report {
    id: number;
    description: string;
    latitude: number | null;
    longitude: number | null;
    accuracy: number | null;
    distance_m: number | null;
    is_mock_location: boolean;
    location_flagged: boolean;
    photo_urls: string[];
    photo_thumbnails: string[];
    audio_urls: string[];
    created_at: string;
    employee: {
        id: number;
        full_name: string;
        job_title: string;
    } | null;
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
    location_lat: number | null;
    location_lng: number | null;
    location_radius: number | null;
    assignees: Assignee[];
    reports: Report[];
    created_at: string;
    updated_at: string;
}

const props = defineProps<{
    task: Task;
}>();

const task = props.task;

const weekdays = [
    { value: 1, label: 'Monday' },
    { value: 2, label: 'Tuesday' },
    { value: 3, label: 'Wednesday' },
    { value: 4, label: 'Thursday' },
    { value: 5, label: 'Friday' },
    { value: 6, label: 'Saturday' },
    { value: 0, label: 'Sunday' },
];

const mapPoints = task.reports
    .filter((r) => r.latitude !== null && r.longitude !== null)
    .map((r) => ({
        lat: r.latitude as number,
        lng: r.longitude as number,
        label: `${r.employee?.full_name ?? 'Employee'} — ${formatDateTime(r.created_at)}`,
        color: r.location_flagged ? '#dc2626' : '#059669',
    }));

const hasMapData =
    mapPoints.length > 0 ||
    (task.location_lat !== null && task.location_lng !== null);

function formatDate(date: string | null): string {
    if (!date) {
        return '—';
    }

    return new Date(date.includes('T') ? date : `${date}T00:00:00`).toLocaleDateString(
        undefined,
        { month: 'long', day: 'numeric', year: 'numeric' },
    );
}

function formatDateTime(date: string): string {
    return new Date(date).toLocaleString(undefined, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function formatDistance(meters: number | null): string {
    if (meters === null) {
        return '—';
    }

    return meters < 1000
        ? `${meters} m`
        : `${(meters / 1000).toFixed(1)} km`;
}

function recurrenceLabel(): string {
    if (task.recurrence === 'none') {
        return 'Does not repeat';
    }

    if (task.recurrence === 'every_x_days') {
        return `Every ${task.recurrence_interval} days`;
    }

    if (task.recurrence === 'weekly') {
        const day = weekdays.find((d) => d.value === task.recurrence_weekday);

        return `Weekly on ${day?.label ?? 'selected day'}`;
    }

    if (task.recurrence === 'monthly') {
        return `Monthly on day ${task.recurrence_day_of_month ?? '—'}`;
    }

    return task.recurrence;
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

const pivotStatusClasses: Record<Assignee['pivot']['status'], string> = {
    pending: 'bg-amber-100 text-amber-700',
    validated: 'bg-emerald-100 text-emerald-700',
    blocked: 'bg-red-100 text-red-700',
};
</script>

<template>
    <Head :title="task.title" />

    <div class="min-h-screen bg-slate-100">
        <AppHeader active="achievements" :back-url="achievementsIndex.url()" />

        <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6 sm:py-12">
            <!-- Task overview -->
            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-xl font-semibold text-slate-900">
                                {{ task.title }}
                            </h1>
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
                        </div>
                        <p
                            v-if="task.description"
                            class="mt-2 text-sm text-slate-600"
                        >
                            {{ task.description }}
                        </p>
                    </div>

                    <Link
                        :href="achievementsIndex.url()"
                        class="rounded-lg px-3 py-1.5 text-sm font-medium text-slate-500 hover:bg-slate-100"
                    >
                        ← Back to achievements
                    </Link>
                </div>

                <dl
                    class="mt-5 grid grid-cols-2 gap-4 border-t border-slate-100 pt-5 sm:grid-cols-4"
                >
                    <div>
                        <dt class="text-xs font-medium text-slate-400">
                            Due date
                        </dt>
                        <dd class="mt-0.5 text-sm text-slate-800">
                            {{ formatDate(task.due_date) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">
                            Repeat
                        </dt>
                        <dd class="mt-0.5 text-sm text-slate-800">
                            {{ recurrenceLabel() }}
                            <template v-if="task.recurrence_ends_on">
                                · until {{ formatDate(task.recurrence_ends_on) }}
                            </template>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">
                            Created
                        </dt>
                        <dd class="mt-0.5 text-sm text-slate-800">
                            {{ formatDateTime(task.created_at) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">
                            Reports
                        </dt>
                        <dd class="mt-0.5 text-sm text-slate-800">
                            {{ task.reports.length }}
                        </dd>
                    </div>
                </dl>

                <div class="mt-5 border-t border-slate-100 pt-4">
                    <p class="text-xs font-medium text-slate-400">
                        Assigned employees
                    </p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <span
                            v-for="assignee in task.assignees"
                            :key="assignee.id"
                            class="inline-flex items-center gap-2 rounded-full bg-slate-100 py-1 pl-1 pr-2.5 text-xs text-slate-600"
                        >
                            <span
                                class="flex h-6 w-6 items-center justify-center rounded-full bg-indigo-100 text-[10px] font-semibold text-indigo-700"
                            >
                                {{
                                    assignee.full_name
                                        .split(/\s+/)
                                        .filter(Boolean)
                                        .slice(0, 2)
                                        .map((p) => p.charAt(0))
                                        .join('')
                                        .toUpperCase()
                                }}
                            </span>
                            {{ assignee.full_name }}
                            <span
                                class="rounded-full px-1.5 py-0.5 text-[9px] font-semibold uppercase"
                                :class="
                                    pivotStatusClasses[assignee.pivot.status]
                                "
                            >
                                {{ assignee.pivot.status }}
                            </span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Map -->
            <div v-if="hasMapData" class="mt-6">
                <h2 class="text-sm font-semibold text-slate-900">
                    Submission locations
                </h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Indigo circle is the task area. Green markers are report
                    submissions inside the geofence, red ones are flagged.
                </p>
                <div class="mt-3">
                    <LocationMap
                        :points="mapPoints"
                        :area-lat="task.location_lat"
                        :area-lng="task.location_lng"
                        :area-radius="task.location_radius"
                    />
                </div>
            </div>

            <!-- Reports -->
            <div class="mt-6">
                <h2 class="text-sm font-semibold text-slate-900">
                    Submitted reports
                </h2>

                <ul class="mt-3 space-y-4">
                    <li
                        v-for="report in task.reports"
                        :key="report.id"
                        class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold text-slate-900">
                                    {{
                                        report.employee?.full_name ??
                                        'Unknown employee'
                                    }}
                                    <span
                                        v-if="report.employee?.job_title"
                                        class="font-normal text-slate-400"
                                    >
                                        · {{ report.employee.job_title }}
                                    </span>
                                </p>
                                <p class="mt-0.5 text-xs text-slate-400">
                                    {{ formatDateTime(report.created_at) }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <span
                                    v-if="report.distance_m !== null"
                                    class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600"
                                >
                                    {{ formatDistance(report.distance_m) }}
                                    from area
                                </span>
                                <span
                                    v-if="report.location_flagged"
                                    class="rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-semibold text-red-700"
                                >
                                    Flagged
                                </span>
                                <span
                                    v-if="report.is_mock_location"
                                    class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700"
                                >
                                    Mock GPS
                                </span>
                            </div>
                        </div>

                        <p class="mt-3 text-sm text-slate-600">
                            {{ report.description }}
                        </p>

                        <div
                            v-if="
                                report.photo_urls.length > 0 ||
                                report.audio_urls.length > 0
                            "
                            class="mt-4 space-y-3"
                        >
                            <div
                                v-if="report.photo_urls.length > 0"
                                class="flex flex-wrap gap-2"
                            >
                                <a
                                    v-for="(url, index) in report.photo_urls"
                                    :key="index"
                                    :href="url"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <img
                                        :src="
                                            report.photo_thumbnails[index] ??
                                            url
                                        "
                                        :alt="`Report photo ${index + 1}`"
                                        class="h-20 w-20 rounded-lg border border-slate-200 object-cover"
                                    />
                                </a>
                            </div>

                            <div
                                v-for="(url, index) in report.audio_urls"
                                :key="`audio-${index}`"
                            >
                                <audio
                                    :src="url"
                                    controls
                                    class="h-9 w-full max-w-sm"
                                />
                            </div>
                        </div>
                    </li>
                </ul>
            </div>
        </main>
    </div>
</template>
