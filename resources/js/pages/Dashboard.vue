<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { destroy as logout } from '@/actions/App/Http/Controllers/AuthController';
import type { EmployeeProfile } from '@/types/auth';

const page = usePage();
const employee = page.props.auth.employee as EmployeeProfile | null;

const typeLabels: Record<EmployeeProfile['type'], string> = {
    supervisor: 'Supervisor',
    field_worker: 'Field worker',
};
</script>

<template>
    <Head title="Dashboard" />

    <div class="min-h-screen bg-slate-100">
        <header
            class="border-b border-slate-200 bg-white"
        >
            <div
                class="mx-auto flex h-16 max-w-4xl items-center justify-between px-6"
            >
                <div class="flex items-center gap-2.5">
                    <div
                        class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white"
                    >
                        <FontAwesomeIcon icon="list-check" class="h-4 w-4" />
                    </div>
                    <span class="font-semibold text-slate-900"
                        >Taskographer</span
                    >
                </div>
                <button
                    type="button"
                    class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                    title="Log out"
                    @click="router.post(logout.url())"
                >
                    <FontAwesomeIcon icon="right-from-bracket" />
                </button>
            </div>
        </header>

        <main class="mx-auto max-w-4xl px-6 py-12">
            <h1 class="text-2xl font-semibold text-slate-900">
                Welcome, {{ employee?.full_name ?? page.props.auth.user?.name }}
            </h1>
            <p
                v-if="employee"
                class="mt-1 text-sm text-slate-500"
            >
                {{ employee.job_title }} ·
                <span class="font-medium text-slate-600">{{
                    typeLabels[employee.type] ?? employee.type
                }}</span>
            </p>

            <div
                class="mt-10 rounded-2xl border-2 border-dashed border-slate-300 bg-white px-6 py-16 text-center"
            >
                <FontAwesomeIcon
                    icon="list-check"
                    class="mx-auto h-10 w-10 text-slate-300"
                />
                <h2 class="mt-4 font-semibold text-slate-700">My tasks</h2>
                <p class="mt-1 text-sm text-slate-400">
                    Your assigned tasks will appear here soon.
                </p>
            </div>
        </main>
    </div>
</template>
