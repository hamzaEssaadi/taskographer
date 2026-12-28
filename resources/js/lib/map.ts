import workerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?url';
import * as maplibregl from 'maplibre-gl';

maplibregl.config.WORKER_URL = workerUrl;

/**
 * Fetch the OpenFreeMap style and remove the "Western Sahara" place label
 * by excluding it in every symbol layer's filter.
 */
export async function loadMapStyle(): Promise<any> {
    const response = await fetch('https://tiles.openfreemap.org/styles/liberty');
    const style = await response.json();

    // Drop all admin boundary layers — the Morocco GeoJSON overlay draws
    // the country outline, and this hides the Western Sahara boundary.
    style.layers = (style.layers ?? []).filter(
        (layer: any) => !layer.id.startsWith('boundary_'),
    );

    const exclusion = [
        'all',
        ['!=', ['get', 'name:en'], 'Western Sahara'],
        ['!=', ['get', 'name'], 'Western Sahara'],
    ];

    // Drop every feature named "Western Sahara" — place labels and the
    // admin boundary lines that outline the territory.
    for (const layer of style.layers ?? []) {
        if (
            layer.id === 'background' ||
            layer.type === 'raster' ||
            layer.type === 'raster-particle' ||
            layer.type === 'hillshade'
        ) {
            continue;
        }

        layer.filter = layer.filter
            ? ['all', layer.filter, ...exclusion.slice(1)]
            : exclusion;
    }

    return style;
}
