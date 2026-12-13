<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogOverlay,
    AlertDialogPortal,
    AlertDialogRoot,
    AlertDialogTitle,
    AvatarFallback,
    AvatarRoot,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
} from 'reka-ui';
import { ref } from 'vue';
import { destroy as logout } from '@/actions/App/Http/Controllers/AuthController';
import { destroy, store, update } from '@/actions/App/Http/Controllers/EmployeeController';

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
    created_at: string;
    updated_at: string;
}

defineProps<{
    employees: Employee[];
    types: Record<string, string>;
}>();

const dialogOpen = ref(false);
const editing = ref<Employee | null>(null);
const employeeToDelete = ref<Employee | null>(null);
const deleteTarget = ref<Employee | null>(null);

const form = useForm({
    full_name: '',
    phone: '',
    job_title: '',
    email: '',
    type: 'field_worker' as Employee['type'],
    password: '',
    password_confirmation: '',
});

function openAdd() {
    editing.value = null;
    form.reset();
    form.type = 'field_worker';
    dialogOpen.value = true;
}

function openEdit(employee: Employee) {
    editing.value = employee;
    form.full_name = employee.full_name;
    form.phone = employee.phone;
    form.job_title = employee.job_title;
    form.email = employee.user.email;
    form.type = employee.type;
    form.password = '';
    form.password_confirmation = '';
    form.clearErrors();
    dialogOpen.value = true;
}

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            editing.value = null;
            dialogOpen.value = false;
        },
    };

    if (editing.value) {
        form.put(update.url(editing.value.id), options);
    } else {
        form.post(store.url(), options);
    }
}

function askDelete(employee: Employee) {
    employeeToDelete.value = employee;
    deleteTarget.value = employee;
}

function confirmDelete() {
    const employee = deleteTarget.value;

    if (!employee) {
        return;
    }

    router.delete(destroy.url(employee.id), {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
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
    <Head title="Employees" />

    <div class="min-h-screen bg-white">
        <div class="mx-auto max-w-2xl px-6 py-12">
            <!-- Header -->
            <div class="flex items-center justify-between">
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
                <nav
                    class="flex items-center gap-1 rounded-full bg-slate-100 p-1 text-sm"
                >
                    <span
                        class="rounded-full bg-white px-3 py-1 font-medium text-slate-900 shadow-sm"
                        >Team</span
                    >
                    <span
                        class="flex items-center gap-1.5 rounded-full px-3 py-1 text-slate-500"
                    >
                        Tasks
                        <span
                            class="rounded-full bg-indigo-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-indigo-600"
                            >Soon</span
                        >
                    </span>
                </nav>
                <button
                    type="button"
                    class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                    title="Log out"
                    @click="router.post(logout.url())"
                >
                    <FontAwesomeIcon icon="right-from-bracket" />
                </button>
            </div>

            <!-- Page heading -->
            <div class="mt-10 flex items-end justify-between">
                <div>
                    <h1 class="text-2xl font-semibold text-slate-900">
                        Employees
                    </h1>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ employees.length }}
                        {{ employees.length === 1 ? 'person' : 'people' }}
                        who can be assigned tasks.
                    </p>
                </div>

                <button
                    type="button"
                    class="flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500"
                    @click="openAdd"
                >
                    <FontAwesomeIcon icon="user-plus" />
                    Add employee
                </button>

                <DialogRoot v-model:open="dialogOpen">
                    <DialogPortal>
                        <DialogOverlay
                            class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm"
                        />
                        <DialogContent
                            class="fixed left-1/2 top-1/2 z-50 max-h-[90vh] w-full max-w-lg -translate-x-1/2 -translate-y-1/2 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl"
                        >
                            <DialogTitle class="text-lg font-semibold">
                                {{ editing ? 'Edit employee' : 'Add employee' }}
                            </DialogTitle>
                            <DialogDescription class="mt-1 text-sm text-slate-500">
                                {{
                                    editing
                                        ? 'Update the employee profile and login account.'
                                        : 'Creates a login account. The employee can change their password later.'
                                }}
                            </DialogDescription>

                            <form class="mt-6 space-y-4" @submit.prevent="submit">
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
                                    <select
                                        id="type"
                                        v-model="form.type"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                                    >
                                        <option
                                            v-for="(
                                                label, value
                                            ) in types"
                                            :key="value"
                                            :value="value"
                                        >
                                            {{ label }}
                                        </option>
                                    </select>
                                    <p
                                        v-if="form.errors.type"
                                        class="mt-1 text-xs text-red-600"
                                    >
                                        {{ form.errors.type }}
                                    </p>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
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
                                            :placeholder="
                                                editing
                                                    ? 'Leave blank to keep current'
                                                    : 'Min. 8 characters'
                                            "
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
                                            v-model="
                                                form.password_confirmation
                                            "
                                            type="password"
                                            autocomplete="new-password"
                                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                                        />
                                    </div>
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
                                        :disabled="form.processing"
                                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500 disabled:opacity-60"
                                    >
                                        {{
                                            form.processing
                                                ? editing
                                                    ? 'Saving…'
                                                    : 'Adding…'
                                                : editing
                                                  ? 'Save changes'
                                                  : 'Add employee'
                                        }}
                                    </button>
                                </div>
                            </form>
                        </DialogContent>
                    </DialogPortal>
                </DialogRoot>
            </div>

            <!-- List -->
            <ul
                class="mt-8 divide-y divide-slate-200 border-y border-slate-200"
            >
                <li
                    v-for="employee in employees"
                    :key="employee.id"
                    class="flex items-center justify-between py-3"
                >
                    <div class="flex items-center gap-3">
                        <AvatarRoot
                            class="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-700"
                        >
                            <AvatarFallback>
                                {{ initials(employee.full_name) }}
                            </AvatarFallback>
                        </AvatarRoot>
                        <div>
                            <p class="text-sm font-medium text-slate-900">
                                {{ employee.full_name }}
                                <span
                                    class="ml-1.5 rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase"
                                    :class="
                                        employee.type === 'supervisor'
                                            ? 'bg-violet-100 text-violet-700'
                                            : 'bg-sky-100 text-sky-700'
                                    "
                                >
                                    {{
                                        types[employee.type] ?? employee.type
                                    }}
                                </span>
                            </p>
                            <p class="text-xs text-slate-500">
                                {{ employee.job_title }} ·
                                {{ employee.phone }} ·
                                {{ employee.user.email }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1">
                        <button
                            type="button"
                            class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            title="Edit employee"
                            @click="openEdit(employee)"
                        >
                            <FontAwesomeIcon icon="pen" />
                        </button>
                        <button
                            type="button"
                            class="rounded-lg p-2 text-slate-400 transition hover:bg-red-50 hover:text-red-600"
                            title="Remove employee"
                            @click="askDelete(employee)"
                        >
                            <FontAwesomeIcon icon="trash" />
                        </button>
                    </div>
                </li>
                <li v-if="employees.length === 0" class="py-12 text-center">
                    <FontAwesomeIcon
                        icon="users"
                        class="mx-auto h-8 w-8 text-slate-300"
                    />
                    <p class="mt-3 text-sm text-slate-400">
                        No employees yet. Add your first team member.
                    </p>
                </li>
            </ul>

            <!-- Delete confirmation -->
            <AlertDialogRoot
                :open="employeeToDelete !== null"
                @update:open="(open) => { if (!open) employeeToDelete = null; }"
            >
                <AlertDialogPortal>
                    <AlertDialogOverlay
                        class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm"
                    />
                    <AlertDialogContent
                        class="fixed left-1/2 top-1/2 z-50 w-full max-w-sm -translate-x-1/2 -translate-y-1/2 rounded-2xl bg-white p-6 shadow-2xl"
                    >
                        <AlertDialogTitle class="text-lg font-semibold"
                            >Remove employee?</AlertDialogTitle
                        >
                        <AlertDialogDescription class="mt-1 text-sm text-slate-500">
                            {{ employeeToDelete?.full_name }} will be permanently
                            removed.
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
                                Remove
                            </AlertDialogAction>
                        </div>
                    </AlertDialogContent>
                </AlertDialogPortal>
            </AlertDialogRoot>
        </div>
    </div>
</template>
