<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import AppHeader from '@/components/AppHeader.vue';
import FlashToast from '@/components/FlashToast.vue';
import { index as employeesIndex } from '@/actions/App/Http/Controllers/EmployeeController';
import { update as updateProfile } from '@/actions/App/Http/Controllers/ProfileController';
import { dashboard } from '@/routes';
import type { AuthUser, EmployeeProfile } from '@/types/auth';

const props = defineProps<{
    employee: EmployeeProfile | null;
}>();

const page = usePage();
const user = page.props.auth.user as AuthUser;
const backUrl = user.is_admin ? employeesIndex.url() : dashboard.url();

const typeLabels: Record<EmployeeProfile['type'], string> = {
    supervisor: 'Supervisor',
    field_worker: 'Field worker',
};

const form = useForm({
    full_name: props.employee?.full_name ?? user.name,
    email: user.email,
    phone: props.employee?.phone ?? '',
    job_title: props.employee?.job_title ?? '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.put(updateProfile.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.password = '';
            form.password_confirmation = '';
        },
    });
}
</script>

<template>
    <Head title="Profile" />

    <div class="min-h-screen bg-slate-100">
        <AppHeader :back-url="backUrl" />

        <main class="mx-auto max-w-5xl px-6 py-12">
            <h1 class="text-2xl font-semibold text-slate-900">Profile</h1>
            <p class="mt-1 text-sm text-slate-500">
                Update your account information.
            </p>

            <form class="mt-8 space-y-6" @submit.prevent="submit">
                <div class="rounded-2xl border border-slate-200 bg-white p-6">
                    <h2 class="text-sm font-semibold text-slate-900">
                        Personal information
                    </h2>

                    <div class="mt-4 space-y-4">
                        <div>
                            <label
                                for="full_name"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                                >Full name</label
                            >
                            <input
                                id="full_name"
                                v-model="form.full_name"
                                type="text"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                            />
                            <p
                                v-if="form.errors.full_name"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ form.errors.full_name }}
                            </p>
                        </div>

                        <div
                            v-if="employee"
                            class="grid gap-4 sm:grid-cols-2"
                        >
                            <div>
                                <label
                                    for="phone"
                                    class="mb-1.5 block text-sm font-medium text-slate-700"
                                    >Phone</label
                                >
                                <input
                                    id="phone"
                                    v-model="form.phone"
                                    type="tel"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                                />
                                <p
                                    v-if="form.errors.phone"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ form.errors.phone }}
                                </p>
                            </div>

                            <div>
                                <label
                                    for="job_title"
                                    class="mb-1.5 block text-sm font-medium text-slate-700"
                                    >Job title</label
                                >
                                <input
                                    id="job_title"
                                    v-model="form.job_title"
                                    type="text"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                                />
                                <p
                                    v-if="form.errors.job_title"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ form.errors.job_title }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <label
                                for="email"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                                >Email</label
                            >
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                            />
                            <p
                                v-if="form.errors.email"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <div
                            v-if="employee"
                            class="flex items-center gap-2 text-sm text-slate-500"
                        >
                            <span>Role:</span>
                            <span
                                class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase"
                                :class="
                                    employee.type === 'supervisor'
                                        ? 'bg-violet-100 text-violet-700'
                                        : 'bg-sky-100 text-sky-700'
                                "
                            >
                                {{
                                    typeLabels[employee.type] ??
                                    employee.type
                                }}
                            </span>
                            <span class="text-xs"
                                >(managed by admin)</span
                            >
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6">
                    <h2 class="text-sm font-semibold text-slate-900">
                        Change password
                    </h2>
                    <p class="mt-1 text-xs text-slate-400">
                        Leave blank to keep your current password.
                    </p>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                for="password"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                                >New password</label
                            >
                            <input
                                id="password"
                                v-model="form.password"
                                type="password"
                                autocomplete="new-password"
                                placeholder="Min. 8 characters"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                            />
                            <p
                                v-if="form.errors.password"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ form.errors.password }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="password_confirmation"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                                >Confirm password</label
                            >
                            <input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                type="password"
                                autocomplete="new-password"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                            />
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-indigo-500 disabled:opacity-60"
                    >
                        {{
                            form.processing ? 'Saving…' : 'Save changes'
                        }}
                    </button>
                </div>
            </form>
        </main>

        <FlashToast />
    </div>
</template>
