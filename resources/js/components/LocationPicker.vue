<script setup lang="ts">
import 'maplibre-gl/dist/maplibre-gl.css';
import * as maplibregl from 'maplibre-gl';
import type { Feature } from 'geojson';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

import { loadMapStyle } from '@/lib/map';

interface ReportMarker {
    latitude: number;
    longitude: number;
    label: string;
    flagged?: boolean;
}

const props = withDefaults(
    defineProps<{
        points?: ReportMarker[];
        readonly?: boolean;
    }>(),
    { readonly: false },
);

const lat = defineModel<number | null>('lat', { default: null });
const lng = defineModel<number | null>('lng', { default: null });
const radius = defineModel<number | null>('radius', { default: null });

const mapEl = ref<HTMLElement | null>(null);
const loadError = ref<string | null>(null);

let map: maplibregl.Map | null = null;
let marker: maplibregl.Marker | null = null;
let reportMarkers: maplibregl.Marker[] = [];
let areaSource: maplibregl.GeoJSONSource | null = null;
let boundaryBounds: maplibregl.LngLatBounds | null = null;

const effectiveRadius = () => radius.value ?? 1000;

function circlePolygon(
    centerLat: number,
    centerLng: number,
    radiusMeters: number,
): Feature {
    const points: [number, number][] = [];
    const dLat = radiusMeters / 111320;
    const dLng =
        radiusMeters / (111320 * Math.cos((centerLat * Math.PI) / 180));

    for (let i = 0; i <= 128; i++) {
        const angle = (i / 128) * Math.PI * 2;
        points.push([
            centerLng + dLng * Math.cos(angle),
            centerLat + dLat * Math.sin(angle),
        ]);
    }

    return {
        type: 'Feature',
        properties: {},
        geometry: { type: 'Polygon', coordinates: [points] },
    };
}

function areaData(): Feature | null {
    if (lat.value === null || lng.value === null) {
        return null;
    }

    return circlePolygon(lat.value, lng.value, effectiveRadius());
}

function syncReportMarkers() {
    reportMarkers.forEach((reportMarker) => reportMarker.remove());
    reportMarkers = [];

    for (const point of props.points ?? []) {
        const element = document.createElement('div');
        element.style.cssText =
            'display:flex;align-items:center;gap:4px;' +
            'background:#fff;border:1px solid #e2e8f0;border-radius:9999px;' +
            'padding:2px 8px 2px 4px;font-size:11px;font-weight:600;' +
            'color:#0f172a;white-space:nowrap;' +
            'box-shadow:0 2px 6px rgba(15,23,42,.25);cursor:pointer';

        const dot = document.createElement('span');
        dot.style.cssText =
            `width:10px;height:10px;border-radius:9999px;flex-shrink:0;` +
            `background:${point.flagged ? '#ef4444' : '#10b981'};` +
            'border:2px solid #fff;box-shadow:0 0 0 1px rgba(0,0,0,.15)';
        element.appendChild(dot);
        element.appendChild(document.createTextNode(point.label));

        const reportMarker = new maplibregl.Marker({ element, anchor: 'bottom' })
            .setLngLat([point.longitude, point.latitude])
            .addTo(map as maplibregl.Map);

        const popup = document.createElement('div');
        popup.className = 'px-1 py-0.5 text-xs';
        popup.innerHTML = `<div class="font-semibold text-slate-900">${point.label.replace(/</g, '&lt;')}</div>`;
        reportMarker.setPopup(new maplibregl.Popup({ offset: 14 }).setDOMContent(popup));

        reportMarkers.push(reportMarker);
    }
}

function syncOverlays() {
    const hasLocation = lat.value !== null && lng.value !== null;

    if (!hasLocation) {
        marker?.remove();
        marker = null;
        areaSource?.setData({ type: 'FeatureCollection', features: [] });
        return;
    }

    const position: [number, number] = [lng.value as number, lat.value as number];

    if (!marker) {
        const element = document.createElement('div');
        element.style.cssText =
            'width:14px;height:14px;border-radius:9999px;background:#4f46e5;border:3px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.4);cursor:grab';

        marker = new maplibregl.Marker({
            element,
            anchor: 'center',
            draggable: true,
        })
            .setLngLat(position)
            .addTo(map as maplibregl.Map);

        marker.on('dragend', () => {
            if (props.readonly) {
                if (lat.value !== null && lng.value !== null) {
                    marker?.setLngLat([lng.value, lat.value]);
                }

                return;
            }

            const point = marker?.getLngLat();

            if (point) {
                lat.value = point.lat;
                lng.value = point.lng;
            }
        });
    } else {
        marker.setLngLat(position);
    }

    const data = areaData();

    if (data) {
        if (!areaSource) {
            map?.addSource('task-area', {
                type: 'geojson',
                data,
            });
            map?.addLayer({
                id: 'task-area-fill',
                type: 'fill',
                source: 'task-area',
                paint: {
                    'fill-color': '#4f46e5',
                    'fill-opacity': 0.12,
                },
            });
            map?.addLayer({
                id: 'task-area-line',
                type: 'line',
                source: 'task-area',
                paint: {
                    'line-color': '#4f46e5',
                    'line-width': 2,
                    'line-opacity': 0.8,
                },
            });
            areaSource = map?.getSource('task-area') as maplibregl.GeoJSONSource;
        } else {
            areaSource.setData(data);
        }
    }
}

function setCenter(newLat: number, newLng: number) {
    lat.value = newLat;
    lng.value = newLng;

    if (radius.value === null) {
        radius.value = 1000;
    }

    map?.panTo([newLng, newLat]);
}

function clearArea() {
    lat.value = null;
    lng.value = null;
    radius.value = null;
}

function extendBounds(
    bounds: maplibregl.LngLatBounds,
    coords: unknown,
): void {
    if (!Array.isArray(coords)) {
        return;
    }

    if (
        coords.length >= 2 &&
        typeof coords[0] === 'number' &&
        typeof coords[1] === 'number'
    ) {
        bounds.extend([coords[0], coords[1]] as [number, number]);
        return;
    }

    coords.forEach((child) => extendBounds(bounds, child));
}

onMounted(async () => {
    if (!mapEl.value) {
        return;
    }

    try {
        const style = await loadMapStyle();
        const hasLocation = lat.value !== null && lng.value !== null;

        map = new maplibregl.Map({
            container: mapEl.value,
            style,
            center: hasLocation
                ? [lng.value as number, lat.value as number]
                : [-7.1, 31.8],
            zoom: hasLocation ? 13 : 5,
        });

        map.on('click', (event: maplibregl.MapMouseEvent) => {
            if (props.readonly) {
                return;
            }

            setCenter(event.lngLat.lat, event.lngLat.lng);
        });

        map.on('load', () => {
            fetch('/geo/morocco.geojson')
                .then((response) => response.json())
                .then((data) => {
                    if (!map) {
                        return;
                    }

                    map.addSource('morocco-boundary', {
                        type: 'geojson',
                        data,
                    });
                    map.addLayer({
                        id: 'morocco-boundary-fill',
                        type: 'fill',
                        source: 'morocco-boundary',
                        paint: {
                            'fill-color': '#4f46e5',
                            'fill-opacity': 0.04,
                        },
                    });
                    map.addLayer({
                        id: 'morocco-boundary-line',
                        type: 'line',
                        source: 'morocco-boundary',
                        paint: {
                            'line-color': '#4f46e5',
                            'line-width': 2,
                            'line-opacity': 0.9,
                        },
                    });

                    boundaryBounds = new maplibregl.LngLatBounds();
                    extendBounds(
                        boundaryBounds,
                        data.geometries?.[0]?.coordinates ?? data.coordinates,
                    );

                    if (!hasLocation) {
                        map.fitBounds(boundaryBounds, {
                            padding: 24,
                            maxZoom: 7,
                            duration: 0,
                        });
                    }
                })
                .catch(() => {});

            if (!hasLocation && navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        const inside =
                            boundaryBounds?.contains([
                                position.coords.longitude,
                                position.coords.latitude,
                            ]) ?? false;

                        if (inside) {
                            map?.flyTo({
                                center: [
                                    position.coords.longitude,
                                    position.coords.latitude,
                                ],
                                zoom: 12,
                            });
                        }
                    },
                    () => {},
                );
            }

            syncOverlays();
            syncReportMarkers();
        });
    } catch {
        loadError.value = 'Could not load the map.';
    }
});

watch([lat, lng, radius], () => {
    syncOverlays();
});

watch(
    () => props.points,
    () => {
        if (map?.isStyleLoaded()) {
            syncReportMarkers();
        }
    },
    { deep: true },
);

onBeforeUnmount(() => {
    map?.remove();
    map = null;
    marker = null;
    reportMarkers = [];
    areaSource = null;
    boundaryBounds = null;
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
                min="10"
                max="20000"
                step="10"
                :value="effectiveRadius()"
                :disabled="lat === null || readonly"
                class="h-1.5 min-w-0 flex-1 cursor-pointer appearance-none rounded-full bg-slate-200 accent-indigo-600 disabled:opacity-40"
                @input="
                    radius = Number(($event.target as HTMLInputElement).value)
                "
            />
            <span class="w-14 text-right text-xs text-slate-500">
                {{
                    effectiveRadius() < 1000
                        ? `${effectiveRadius()} m`
                        : `${(effectiveRadius() / 1000).toFixed(1)} km`
                }}
            </span>
            <button
                v-if="lat !== null && !readonly"
                type="button"
                class="text-xs font-medium text-red-600 transition hover:text-red-500"
                @click="clearArea"
            >
                Clear
            </button>
        </div>

        <p class="px-3 pb-2.5 text-xs text-slate-400">
            <template v-if="readonly">
                Read-only view — employee report locations are shown as markers.
            </template>
            <template v-else>
                Click the map to place the area center, drag the marker to move it,
                or use the slider to resize the area.
            </template>
        </p>
    </div>
</template>
