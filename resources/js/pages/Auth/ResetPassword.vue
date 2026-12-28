<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { update } from '@/actions/App/Http/Controllers/PasswordResetController';

const props = defineProps<{
    token: string;
    email: string;
}>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post(update.url(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Reset password" />

    <div class="flex min-h-screen items-center justify-center bg-slate-100 px-6">
        <div class="w-full max-w-sm">
            <div class="mb-8 flex flex-col items-center">
                <div
                    class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-lg shadow-indigo-600/30"
                >
                    <FontAwesomeIcon icon="key" class="h-6 w-6" />
                </div>
                <h1 class="mt-4 text-xl font-semibold text-slate-900">
                    Reset password
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Choose a new password for your account
                </p>
            </div>

            <form
                class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-900/5"
                @submit.prevent="submit"
            >
                <div class="space-y-4">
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
                            autocomplete="email"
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
                            for="password"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                            >New password</label
                        >
                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            autocomplete="new-password"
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

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="mt-6 w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-500 disabled:opacity-60"
                >
                    {{ form.processing ? 'Resetting…' : 'Reset password' }}
                </button>
            </form>
        </div>
    </div>
</template>
