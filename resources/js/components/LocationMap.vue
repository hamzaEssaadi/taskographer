<script setup lang="ts">
import 'maplibre-gl/dist/maplibre-gl.css';
import * as maplibregl from 'maplibre-gl';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { loadMapStyle } from '@/lib/map';

export interface MapPoint {
    lat: number;
    lng: number;
    label: string;
    color?: string;
}

const props = withDefaults(
    defineProps<{
        points?: MapPoint[];
        areaLat?: number | null;
        areaLng?: number | null;
        areaRadius?: number | null;
    }>(),
    {
        points: () => [],
        areaLat: null,
        areaLng: null,
        areaRadius: null,
    },
);

const mapEl = ref<HTMLElement | null>(null);
const loadError = ref<string | null>(null);

let map: maplibregl.Map | null = null;

function circlePolygon(
    centerLat: number,
    centerLng: number,
    radiusMeters: number,
): GeoJSON.Feature {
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

function extendBounds(
    bounds: maplibregl.LngLatBounds,
    lat: number,
    lng: number,
    radiusMeters = 0,
): void {
    const dLat = radiusMeters / 111320;
    const dLng =
        radiusMeters / (111320 * Math.cos((lat * Math.PI) / 180));

    bounds.extend([
        [lng - dLng, lat - dLat],
        [lng + dLng, lat + dLat],
    ]);
}

onMounted(async () => {
    if (!mapEl.value) {
        return;
    }

    try {
        const style = await loadMapStyle();
        const hasArea =
            props.areaLat !== null &&
            props.areaLng !== null &&
            props.points.length === 0;

        map = new maplibregl.Map({
            container: mapEl.value,
            style,
            center: hasArea
                ? [props.areaLng as number, props.areaLat as number]
                : props.points.length > 0
                  ? [props.points[0].lng, props.points[0].lat]
                  : [-7.1, 31.8],
            zoom: hasArea || props.points.length > 0 ? 12 : 5,
        });

        map.on('load', () => {
            if (!map) {
                return;
            }

            const bounds = new maplibregl.LngLatBounds();
            let hasPoints = false;

            // Task area circle.
            if (props.areaLat !== null && props.areaLng !== null) {
                const radius = props.areaRadius ?? 1000;

                map.addSource('task-area', {
                    type: 'geojson',
                    data: circlePolygon(
                        props.areaLat,
                        props.areaLng,
                        radius,
                    ),
                });
                map.addLayer({
                    id: 'task-area-fill',
                    type: 'fill',
                    source: 'task-area',
                    paint: {
                        'fill-color': '#4f46e5',
                        'fill-opacity': 0.1,
                    },
                });
                map.addLayer({
                    id: 'task-area-line',
                    type: 'line',
                    source: 'task-area',
                    paint: {
                        'line-color': '#4f46e5',
                        'line-width': 2,
                        'line-opacity': 0.8,
                    },
                });

                extendBounds(
                    bounds,
                    props.areaLat,
                    props.areaLng,
                    radius,
                );
                hasPoints = true;
            }

            // Report submission markers.
            for (const point of props.points) {
                const color = point.color ?? '#059669';
                const element = document.createElement('div');
                element.style.cssText = `width:14px;height:14px;border-radius:9999px;background:${color};border:3px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.4)`;

                new maplibregl.Marker({ element, anchor: 'center' })
                    .setLngLat([point.lng, point.lat])
                    .setPopup(
                        new maplibregl.Popup({ offset: 12 }).setText(
                            point.label,
                        ),
                    )
                    .addTo(map as maplibregl.Map);

                const labelElement = document.createElement('div');
                labelElement.textContent = point.label;
                labelElement.style.cssText =
                    'font-size:11px;font-weight:600;color:#1e293b;background:rgba(255,255,255,.9);padding:2px 7px;border-radius:9999px;white-space:nowrap;box-shadow:0 1px 3px rgba(0,0,0,.25);pointer-events:none';

                new maplibregl.Marker({
                    element: labelElement,
                    anchor: 'left',
                })
                    .setLngLat([point.lng, point.lat])
                    .setOffset([12, 0])
                    .addTo(map as maplibregl.Map);

                extendBounds(bounds, point.lat, point.lng);
                hasPoints = true;
            }

            if (hasPoints) {
                map.fitBounds(bounds, {
                    padding: 48,
                    maxZoom: 14,
                    duration: 0,
                });
            }

            // Morocco boundary overlay.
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
                            'fill-opacity': 0.03,
                        },
                    });
                    map.addLayer({
                        id: 'morocco-boundary-line',
                        type: 'line',
                        source: 'morocco-boundary',
                        paint: {
                            'line-color': '#4f46e5',
                            'line-width': 1.5,
                            'line-opacity': 0.7,
                        },
                    });
                })
                .catch(() => {});
        });
    } catch {
        loadError.value = 'Map unavailable.';
    }
});

onBeforeUnmount(() => {
    map?.remove();
    map = null;
});
</script>

<template>
    <div class="overflow-hidden rounded-xl border border-slate-200">
        <div
            v-if="loadError"
            class="flex h-72 items-center justify-center bg-slate-50 text-xs text-slate-400"
        >
            {{ loadError }}
        </div>
        <div v-else ref="mapEl" class="h-72 w-full bg-slate-100 sm:h-96" />
    </div>
</template>
