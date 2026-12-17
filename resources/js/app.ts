import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { createInertiaApp } from '@inertiajs/vue3';
import '@/lib/fontawesome';
import { createAgent, registerTools } from 'reka-ui/agent'

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

const agent = createAgent({
  // Decide each step an agent asks to run. Return false (or a promise of false) to refuse it.
  allow: step => (step.confirm ? window.confirm(step.confirm) : true),
})

registerTools(agent, {
  // A press's `args` hold the whole text of the button it resolved to, like "Cancel my subscription" for "Cancel".
  allow: step => step.action !== 'press' || window.confirm(`Let the assistant press "${step.args?.[0] ?? step.label}"?`),
})

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    withApp: (app) => {
        app.component('FontAwesomeIcon', FontAwesomeIcon);
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#4B5563',
    },
});
