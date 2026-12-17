<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppHeader from '@/components/AppHeader.vue';
import Select from '@/components/Select.vue';
import {
    index as employeesIndex,
    update,
} from '@/actions/App/Http/Controllers/EmployeeController';

interface Employee {
    id: number;
    user_id: number;
    full_name: string;
    phone: string;
    job_title: string;
    type: 'supervisor' | 'field_worker';
    user: {
        id: number;
        email: string;
    };
}

const props = defineProps<{
    employee: Employee;
    types: Record<string, string>;
}>();

const form = useForm({
    full_name: props.employee.full_name,
    phone: props.employee.phone,
    job_title: props.employee.job_title,
    email: props.employee.user.email,
    type: props.employee.type,
    password: '',
    password_confirmation: '',
});

function submit() {
    form.put(update.url(props.employee.id));
}
</script>

<template>
    <Head :title="`Edit ${employee.full_name}`" />

    <div class="min-h-screen bg-slate-100">
        <AppHeader active="employees" :back-url="employeesIndex.url()" />

        <main class="mx-auto max-w-5xl px-6 py-12">
            <h1 class="text-2xl font-semibold text-slate-900">
                Edit {{ employee.full_name }}
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Update the employee profile and login account.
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
                                placeholder="e.g. Jane Doe"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                            />
                            <p
                                v-if="form.errors.full_name"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ form.errors.full_name }}
                            </p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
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
                                    placeholder="+1 555 0100"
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
                                    placeholder="e.g. Electrician"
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
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6">
                    <h2 class="text-sm font-semibold text-slate-900">
                        Account
                    </h2>

                    <div class="mt-4 space-y-4">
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
                                placeholder="jane@example.com"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                            />
                            <p
                                v-if="form.errors.email"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="type"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                                >Type</label
                            >
                            <Select
                                :model-value="form.type"
                                :options="types"
                                @update:model-value="
                                    (value) =>
                                        (form.type =
                                            value as 'supervisor' | 'field_worker')
                                "
                            />
                            <p
                                v-if="form.errors.type"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ form.errors.type }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6">
                    <h2 class="text-sm font-semibold text-slate-900">
                        Password
                    </h2>
                    <p class="mt-1 text-xs text-slate-400">
                        Leave blank to keep the current password.
                    </p>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                for="password"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                                >Password</label
                            >
                            <input
                                id="password"
                                v-model="form.password"
                                type="password"
                                autocomplete="new-password"
                                placeholder="Leave blank to keep current"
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

                <div class="flex justify-end gap-2">
                    <Link
                        :href="employeesIndex.url()"
                        class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100"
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
