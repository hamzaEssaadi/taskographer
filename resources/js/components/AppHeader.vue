<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { destroy as logout } from '@/actions/App/Http/Controllers/AuthController';
import { edit as editProfile } from '@/actions/App/Http/Controllers/ProfileController';
import { index as achievementsIndex } from '@/actions/App/Http/Controllers/AchievementController';
import { index as employeesIndex } from '@/actions/App/Http/Controllers/EmployeeController';
import { index as tasksIndex } from '@/actions/App/Http/Controllers/TaskController';
import { dashboard } from '@/routes';
import type { Auth, EmployeeProfile } from '@/types/auth';

type NavKey = 'employees' | 'tasks' | 'dashboard' | 'achievements';

const props = defineProps<{
    active?: NavKey;
    backUrl?: string;
}>();

const page = usePage();
const auth = page.props.auth as Auth;
const user = auth.user;
const employee = auth.employee as EmployeeProfile | null;

const canManageTasks = user?.is_admin || employee?.type === 'supervisor';

const navItems = computed(() => {
    const items: { key: NavKey; label: string; url: string }[] = [];

    if (user?.is_admin) {
        items.push({ key: 'employees', label: 'Employees', url: employeesIndex.url() });
    } else {
        items.push({ key: 'dashboard', label: 'Dashboard', url: dashboard.url() });
    }

    if (canManageTasks) {
        items.push({ key: 'tasks', label: 'Tasks', url: tasksIndex.url() });
        items.push({
            key: 'achievements',
            label: 'Achievements',
            url: achievementsIndex.url(),
        });
    }

    return items;
});

function linkClass(key: NavKey): string {
    const base =
        'border-b-2 px-2 py-2 text-sm font-medium transition sm:px-3';

    return props.active === key
        ? `${base} border-indigo-600 text-indigo-600`
        : `${base} border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800`;
}
</script>

<template>
    <header class="border-b border-slate-200 bg-white">
        <div
            class="mx-auto flex h-16 max-w-5xl items-center justify-between px-4 sm:px-6"
        >
            <div class="flex items-center gap-3 sm:gap-6">
                <div class="flex items-center gap-2.5">
                    <div
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-white"
                    >
                        <FontAwesomeIcon icon="list-check" class="h-4 w-4" />
                    </div>
                    <span class="hidden font-semibold text-slate-900 sm:inline"
                        >Taskographer</span
                    >
                    <Link
                        v-if="backUrl"
                        :href="backUrl"
                        class="ml-1 rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                        title="Back"
                    >
                        <FontAwesomeIcon icon="arrow-left" />
                    </Link>
                </div>

                <nav class="flex items-center gap-1">
                    <Link
                        v-for="item in navItems"
                        :key="item.key"
                        :href="item.url"
                        :class="linkClass(item.key)"
                    >
                        {{ item.label }}
                    </Link>
                </nav>
            </div>

            <div class="flex items-center gap-1">
                <Link
                    :href="editProfile.url()"
                    class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                    title="Profile"
                >
                    <FontAwesomeIcon icon="user" />
                </Link>
                <button
                    type="button"
                    class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                    title="Log out"
                    @click="router.post(logout.url())"
                >
                    <FontAwesomeIcon icon="right-from-bracket" />
                </button>
            </div>
        </div>
    </header>
</template>
