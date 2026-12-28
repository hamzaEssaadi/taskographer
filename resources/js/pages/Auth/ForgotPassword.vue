<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { create as loginPage } from '@/actions/App/Http/Controllers/AuthController';
import { store as sendResetLink } from '@/actions/App/Http/Controllers/PasswordResetController';

const page = usePage();
const status = (page.props.flash as { success?: string } | undefined)?.success;

const form = useForm({
    email: '',
});

function submit() {
    form.post(sendResetLink.url(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Forgot password" />

    <div class="flex min-h-screen items-center justify-center bg-slate-100 px-6">
        <div class="w-full max-w-sm">
            <div class="mb-8 flex flex-col items-center">
                <div
                    class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-lg shadow-indigo-600/30"
                >
                    <FontAwesomeIcon icon="key" class="h-6 w-6" />
                </div>
                <h1 class="mt-4 text-xl font-semibold text-slate-900">
                    Forgot password
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Enter your email and we'll send you a reset link
                </p>
            </div>

            <form
                class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-900/5"
                @submit.prevent="submit"
            >
                <div
                    v-if="status"
                    class="mb-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700"
                >
                    {{ status }}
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
                        placeholder="you@example.com"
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

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="mt-6 w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-500 disabled:opacity-60"
                >
                    {{ form.processing ? 'Sending…' : 'Send reset link' }}
                </button>

                <p class="mt-4 text-center text-sm text-slate-500">
                    <Link
                        :href="loginPage.url()"
                        class="font-medium text-indigo-600 hover:text-indigo-500"
                        >Back to sign in</Link
                    >
                </p>
            </form>
        </div>
    </div>
</template>
