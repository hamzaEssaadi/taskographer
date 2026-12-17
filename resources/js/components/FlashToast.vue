<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const page = usePage();
const toastMessage = ref('');
let toastTimer: ReturnType<typeof setTimeout>;

watch(
    () => (page.props.flash as { success?: string } | undefined)?.success,
    (message) => {
        if (!message) {
            return;
        }

        toastMessage.value = message;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => (toastMessage.value = ''), 4000);
    },
    { immediate: true },
);
</script>

<template>
    <Transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="translate-y-2 opacity-0"
        leave-active-class="transition duration-200 ease-in"
        leave-to-class="translate-y-2 opacity-0"
    >
        <div
            v-if="toastMessage"
            class="fixed bottom-6 right-6 z-50 flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-medium text-white shadow-lg"
        >
            <FontAwesomeIcon icon="circle-check" class="text-emerald-400" />
            {{ toastMessage }}
        </div>
    </Transition>
</template>
