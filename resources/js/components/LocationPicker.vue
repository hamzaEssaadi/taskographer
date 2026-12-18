<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const lat = defineModel<number | null>('lat', { default: null });
const lng = defineModel<number | null>('lng', { default: null });
const radius = defineModel<number | null>('radius', { default: null });

const mapEl = ref<HTMLElement | null>(null);
const loadError = ref<string | null>(null);

const apiKey = import.meta.env.VITE_GOOGLE_MAPS_API_KEY as string | undefined;

let map: any = null;
let marker: any = null;
let circle: any = null;
let clickListener: { remove: () => void } | null = null;
let dragListener: { remove: () => void } | null = null;
let radiusListener: { remove: () => void } | null = null;

const effectiveRadius = () => radius.value ?? 1000;

function googleMaps(): Promise<any> {
    return new Promise((resolve, reject) => {
        const existing = (window as any).google?.maps;

        if (existing) {
            resolve(existing);
            return;
        }

        const script = document.createElement('script');
        script.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}`;
        script.async = true;
        script.onload = () => resolve((window as any).google.maps);
        script.onerror = () => reject(new Error('load failed'));
        document.head.appendChild(script);
    });
}

function syncOverlays(maps: any) {
    if (!map) {
        return;
    }

    const hasLocation = lat.value !== null && lng.value !== null;

    if (!hasLocation) {
        marker?.setMap(null);
        circle?.setMap(null);
        return;
    }

    const position = { lat: lat.value as number, lng: lng.value as number };

    if (!marker) {
        marker = new maps.Marker({
            position,
            map,
            draggable: true,
        });

        dragListener = marker.addListener('dragend', () => {
            const pos = marker.getPosition();
            lat.value = pos.lat();
            lng.value = pos.lng();
        });
    } else {
        marker.setPosition(position);
        marker.setMap(map);
    }

    if (!circle) {
        circle = new maps.Circle({
            strokeColor: '#4f46e5',
            strokeOpacity: 0.8,
            strokeWeight: 2,
            fillColor: '#4f46e5',
            fillOpacity: 0.12,
            map,
            editable: true,
        });

        radiusListener = circle.addListener('radius_changed', () => {
            radius.value = Math.round(circle.getRadius());
        });
    }

    circle.setCenter(position);
    circle.setRadius(effectiveRadius());
    circle.setMap(map);
}

function setCenter(newLat: number, newLng: number) {
    lat.value = newLat;
    lng.value = newLng;

    if (radius.value === null) {
        radius.value = 1000;
    }

    map?.panTo({ lat: newLat, lng: newLng });
}

function clearArea() {
    lat.value = null;
    lng.value = null;
    radius.value = null;
}

async function init() {
    if (!apiKey) {
        loadError.value =
            'Google Maps is not configured. Set VITE_GOOGLE_MAPS_API_KEY in your .env file.';
        return;
    }

    try {
        const maps = await googleMaps();

        const hasLocation = lat.value !== null && lng.value !== null;
        const fallback = { lat: 20, lng: 0 };

        map = new maps.Map(mapEl.value, {
            center: hasLocation
                ? { lat: lat.value as number, lng: lng.value as number }
                : fallback,
            zoom: hasLocation ? 13 : 2,
            mapTypeControl: false,
            streetViewControl: false,
            fullscreenControl: false,
        });

        clickListener = map.addListener('click', (event: any) => {
            setCenter(event.latLng.lat(), event.latLng.lng());
        });

        if (!hasLocation && navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    map.setCenter({
                        lat: position.coords.latitude,
                        lng: position.coords.longitude,
                    });
                    map.setZoom(12);
                },
                () => {},
            );
        }

        syncOverlays(maps);
    } catch {
        loadError.value = 'Could not load Google Maps.';
    }
}

watch([lat, lng, radius], () => {
    if (map && (window as any).google?.maps) {
        syncOverlays((window as any).google.maps);
    }
});

onMounted(init);

onBeforeUnmount(() => {
    clickListener?.remove();
    dragListener?.remove();
    radiusListener?.remove();
});
</script>

<template>
    <div class="overflow-hidden rounded-lg border border-slate-200">
        <div
            v-if="loadError"
            class="flex h-80 items-center justify-center bg-slate-50 p-6 text-center text-sm text-slate-500 sm:h-96"
        >
            {{ loadError }}
        </div>
        <div v-else ref="mapEl" class="h-80 w-full bg-slate-100 sm:h-96" />

        <div class="flex items-center gap-3 border-t border-slate-100 px-3 py-2.5">
            <FontAwesomeIcon
                icon="location-dot"
                class="shrink-0 text-sm text-indigo-500"
            />
            <input
                type="range"
                min="100"
                max="20000"
                step="100"
                :value="effectiveRadius()"
                :disabled="lat === null"
                class="h-1.5 min-w-0 flex-1 cursor-pointer appearance-none rounded-full bg-slate-200 accent-indigo-600 disabled:opacity-40"
                @input="
                    radius = Number(($event.target as HTMLInputElement).value)
                "
            />
            <span class="w-14 text-right text-xs text-slate-500">
                {{ (effectiveRadius() / 1000).toFixed(1) }} km
            </span>
            <button
                v-if="lat !== null"
                type="button"
                class="text-xs font-medium text-red-600 transition hover:text-red-500"
                @click="clearArea"
            >
                Clear
            </button>
        </div>

        <p class="px-3 pb-2.5 text-xs text-slate-400">
            Click the map to place the area center, drag the marker to move it,
            or drag the circle edge to resize.
        </p>
    </div>
</template>
