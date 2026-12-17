<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import AppHeader from '@/components/AppHeader.vue';
import FlashToast from '@/components/FlashToast.vue';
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
} from 'reka-ui';
import { ref } from 'vue';
import {
    create as createEmployee,
    destroy,
    edit as editEmployee,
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
    created_at: string;
    updated_at: string;
}

defineProps<{
    employees: Employee[];
    types: Record<string, string>;
}>();

const employeeToDelete = ref<Employee | null>(null);
const deleteTarget = ref<Employee | null>(null);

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

    <div class="min-h-screen bg-slate-100">
        <AppHeader active="employees" />

        <div class="mx-auto max-w-5xl px-6 py-12">
            <!-- Page heading -->
            <div class="flex items-end justify-between">
                <div>
                    <h1 class="text-2xl font-semibold text-slate-900">Employees</h1>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ employees.length }}
                        {{ employees.length === 1 ? 'person' : 'people' }}
                        who can be assigned tasks.
                    </p>
                </div>

                <Link
                    :href="createEmployee.url()"
                    class="flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500"
                >
                    <FontAwesomeIcon icon="user-plus" />
                    Add employee
                </Link>
            </div>

            <!-- Cards -->
            <div
                v-if="employees.length > 0"
                class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
            >
                <div
                    v-for="employee in employees"
                    :key="employee.id"
                    class="group rounded-2xl border border-slate-200 bg-white p-5 transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-lg hover:shadow-indigo-100/60"
                >
                    <div class="flex items-start justify-between gap-3">
                        <AvatarRoot
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-sm font-semibold text-white"
                        >
                            <AvatarFallback>
                                {{ initials(employee.full_name) }}
                            </AvatarFallback>
                        </AvatarRoot>

                        <div class="flex items-center gap-1">
                            <Link
                                :href="editEmployee.url(employee.id)"
                                class="rounded-lg p-2 text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600"
                                title="Edit employee"
                            >
                                <FontAwesomeIcon icon="pen" />
                            </Link>
                            <button
                                type="button"
                                class="rounded-lg p-2 text-slate-400 transition hover:bg-red-50 hover:text-red-600"
                                title="Remove employee"
                                @click="askDelete(employee)"
                            >
                                <FontAwesomeIcon icon="trash" />
                            </button>
                        </div>
                    </div>

                    <h2 class="mt-4 font-semibold text-slate-900">
                        {{ employee.full_name }}
                    </h2>
                    <p class="mt-0.5 text-sm text-slate-500">
                        {{ employee.job_title }}
                    </p>

                    <div class="mt-3">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide"
                            :class="
                                employee.type === 'supervisor'
                                    ? 'bg-violet-100 text-violet-700'
                                    : 'bg-sky-100 text-sky-700'
                            "
                        >
                            <FontAwesomeIcon
                                :icon="
                                    employee.type === 'supervisor'
                                        ? 'user-tie'
                                        : 'helmet-safety'
                                "
                                class="text-[10px]"
                            />
                            {{ types[employee.type] ?? employee.type }}
                        </span>
                    </div>

                    <div
                        class="mt-4 space-y-1.5 border-t border-slate-100 pt-3 text-xs text-slate-500"
                    >
                        <p class="flex items-center gap-2">
                            <FontAwesomeIcon
                                icon="phone"
                                class="w-3.5 text-slate-400"
                            />
                            <span class="truncate">{{ employee.phone }}</span>
                        </p>
                        <p class="flex items-center gap-2">
                            <FontAwesomeIcon
                                icon="envelope"
                                class="w-3.5 text-slate-400"
                            />
                            <span class="truncate">{{ employee.user.email }}</span>
                        </p>
                    </div>
                </div>
            </div>

            <div
                v-else
                class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white/60 py-16 text-center"
            >
                <FontAwesomeIcon
                    icon="users"
                    class="mx-auto h-8 w-8 text-slate-300"
                />
                <p class="mt-3 text-sm text-slate-400">
                    No employees yet. Add your first team member.
                </p>
            </div>

            <!-- Delete confirmation -->
            <AlertDialogRoot
                :open="employeeToDelete !== null"
                @update:open="
                    (open) => {
                        if (!open) employeeToDelete = null;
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
                            >Remove employee?</AlertDialogTitle
                        >
                        <AlertDialogDescription class="mt-1 text-sm text-slate-500">
                            {{ employeeToDelete?.full_name }} will be permanently removed.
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

            <FlashToast />
        </div>
    </div>
</template>
