<script setup lang="ts">
import 'leaflet/dist/leaflet.css';
import { onMounted, onUnmounted, ref, watch } from 'vue';

type MapMarker = {
    latitude: number;
    longitude: number;
    label?: string;
    color?: string;
    radiusKm?: number;
    magnitude?: number;
};

const props = withDefaults(
    defineProps<{
        latitude?: number | null;
        longitude?: number | null;
        zoom?: number;
        height?: string;
        draggable?: boolean;
        showRadius?: boolean;
        radiusKm?: number;
        markers?: MapMarker[];
        centerOnPhilippines?: boolean;
    }>(),
    {
        latitude: null,
        longitude: null,
        zoom: 6,
        height: '320px',
        draggable: false,
        showRadius: false,
        radiusKm: 100,
        markers: () => [],
        centerOnPhilippines: false,
    },
);

const emit = defineEmits<{
    'update:latitude': [value: number];
    'update:longitude': [value: number];
    moved: [payload: { latitude: number; longitude: number }];
}>();

const mapContainer = ref<HTMLElement | null>(null);
let map: import('leaflet').Map | null = null;
let markerLayer: import('leaflet').LayerGroup | null = null;
let mainMarker: import('leaflet').Marker | null = null;
let radiusCircle: import('leaflet').Circle | null = null;

const philippinesCenter: [number, number] = [12.8797, 121.774];

const getMagnitudeColor = (magnitude: number): string => {
    if (magnitude >= 6) {
        return '#dc2626';
    }

    if (magnitude >= 4.5) {
        return '#f97316';
    }

    return '#22c55e';
};

const getMagnitudeRadius = (magnitude: number): number => {
    return Math.max(8000, magnitude * 12000);
};

onMounted(async () => {
    const L = await import('leaflet');

    if (!mapContainer.value) {
        return;
    }

    const initialLat = props.latitude ?? philippinesCenter[0];
    const initialLng = props.longitude ?? philippinesCenter[1];

    map = L.map(mapContainer.value).setView(
        props.centerOnPhilippines ? philippinesCenter : [initialLat, initialLng],
        props.zoom,
    );

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);

    markerLayer = L.layerGroup().addTo(map);

    if (props.latitude !== null && props.longitude !== null) {
        setMainMarker(L, props.latitude, props.longitude);
    }

    renderExtraMarkers(L);
});

onUnmounted(() => {
    map?.remove();
    map = null;
});

const setMainMarker = (
    L: typeof import('leaflet'),
    latitude: number,
    longitude: number,
) => {
    if (!map) {
        return;
    }

    if (mainMarker) {
        mainMarker.remove();
    }

    if (radiusCircle) {
        radiusCircle.remove();
    }

    const icon = L.divIcon({
        className: '',
        html: '<div style="width:18px;height:18px;background:#2563eb;border:2px solid white;border-radius:50%;box-shadow:0 1px 4px rgba(0,0,0,.4);"></div>',
        iconSize: [18, 18],
        iconAnchor: [9, 9],
    });

    mainMarker = L.marker([latitude, longitude], {
        draggable: props.draggable,
        icon,
    }).addTo(map);

    if (props.draggable) {
        mainMarker.on('dragend', () => {
            const position = mainMarker?.getLatLng();

            if (!position) {
                return;
            }

            emit('update:latitude', position.lat);
            emit('update:longitude', position.lng);
            emit('moved', { latitude: position.lat, longitude: position.lng });
        });
    }

    if (props.showRadius && props.radiusKm) {
        radiusCircle = L.circle([latitude, longitude], {
            radius: props.radiusKm * 1000,
            color: '#2563eb',
            weight: 2,
            dashArray: '6 8',
            fillOpacity: 0.05,
        }).addTo(map);
    }
};

const renderExtraMarkers = async (leafletModule?: typeof import('leaflet')) => {
    const L = leafletModule ?? (await import('leaflet'));

    if (!map || !markerLayer) {
        return;
    }

    markerLayer.clearLayers();

    props.markers.forEach((item) => {
        const color =
            item.color ??
            (item.magnitude !== undefined
                ? getMagnitudeColor(item.magnitude)
                : '#64748b');

        const layer =
            item.magnitude !== undefined
                ? L.circle([item.latitude, item.longitude], {
                      radius: getMagnitudeRadius(item.magnitude),
                      color,
                      fillColor: color,
                      fillOpacity: 0.35,
                      weight: 2,
                  })
                : L.circleMarker([item.latitude, item.longitude], {
                      radius: item.radiusKm
                          ? Math.max(6, item.radiusKm / 10000)
                          : 8,
                      color,
                      fillColor: color,
                      fillOpacity: 0.75,
                      weight: 2,
                  });

        if (item.label) {
            layer.bindPopup(item.label);
        }

        markerLayer?.addLayer(layer);
    });
};

watch(
    () => [props.latitude, props.longitude, props.radiusKm, props.showRadius],
    async ([latitude, longitude]) => {
        if (latitude === null || longitude === null || !map) {
            return;
        }

        const L = await import('leaflet');
        setMainMarker(L, latitude as number, longitude as number);
    },
);

watch(
    () => props.markers,
    () => {
        renderExtraMarkers();
    },
    { deep: true },
);
</script>

<template>
    <div
        ref="mapContainer"
        class="w-full overflow-hidden rounded-xl border"
        :style="{ height }"
    />
</template>
