<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, onMounted } from 'vue';
import Heading from '@/components/Heading.vue';
import LocationMap from '@/components/LocationMap.vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { edit as editProfile } from '@/routes/profile';

type Earthquake = {
    id: number;
    magnitude: number;
    place: string;
    depth_km: number;
    latitude: number;
    longitude: number;
    occurred_at: string;
    distance_km?: number;
};

type UserLocation = {
    latitude: number;
    longitude: number;
    address: string | null;
    alert_radius_km: number;
};

const props = defineProps<{
    needsLocation: boolean;
    userLocation: UserLocation | null;
    recentEarthquakes: Earthquake[];
    earthquakesInRadius: Earthquake[];
    stats: {
        total_alerts_sent: number;
        family_members_count: number;
        alert_radius_km: number;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const earthquakeMarkers = computed(() =>
    props.recentEarthquakes.map((event) => ({
        latitude: event.latitude,
        longitude: event.longitude,
        magnitude: event.magnitude,
        label: `M${event.magnitude.toFixed(1)} — ${event.place}`,
    })),
);

const formatTime = (iso: string) =>
    new Date(iso).toLocaleString('en-PH', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

onMounted(() => {
    if (props.needsLocation) {
        // Location prompt is handled on the profile page; surface a clear CTA here.
    }
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-col gap-6">
        <Heading
            title="SeismoAlert PH"
            description="Real-time earthquake monitoring near your location"
        />

        <div
            v-if="needsLocation"
            class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100"
        >
            <p class="font-medium">Set your location to receive alerts</p>
            <p class="mt-1 text-sm">
                We need your location to show nearby earthquakes and send SMS
                alerts.
            </p>
            <Button class="mt-3" as-child>
                <Link :href="editProfile()">Go to Profile</Link>
            </Button>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <Card>
                <CardHeader>
                    <CardDescription>Alerts sent</CardDescription>
                    <CardTitle class="text-3xl">{{
                        stats.total_alerts_sent
                    }}</CardTitle>
                </CardHeader>
            </Card>
            <Card>
                <CardHeader>
                    <CardDescription>Family members</CardDescription>
                    <CardTitle class="text-3xl">{{
                        stats.family_members_count
                    }}</CardTitle>
                </CardHeader>
            </Card>
            <Card>
                <CardHeader>
                    <CardDescription>Alert radius</CardDescription>
                    <CardTitle class="text-3xl"
                        >{{ stats.alert_radius_km }} km</CardTitle
                    >
                </CardHeader>
            </Card>
        </div>

        <Card>
            <CardHeader>
                <CardTitle>Philippines seismic map (last 24h)</CardTitle>
                <CardDescription>
                    Green &lt; 4.5 · Orange 4.5–5.9 · Red ≥ 6.0
                </CardDescription>
            </CardHeader>
            <CardContent>
                <LocationMap
                    v-if="userLocation"
                    :latitude="userLocation.latitude"
                    :longitude="userLocation.longitude"
                    :zoom="6"
                    show-radius
                    :radius-km="userLocation.alert_radius_km"
                    :markers="earthquakeMarkers"
                    height="420px"
                />
                <LocationMap
                    v-else
                    center-on-philippines
                    :zoom="6"
                    :markers="earthquakeMarkers"
                    height="420px"
                />
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Recent earthquakes in your radius</CardTitle>
                <CardDescription>
                    10 most recent events within {{ stats.alert_radius_km }} km
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div
                    v-if="!userLocation"
                    class="text-sm text-muted-foreground"
                >
                    Set your location to see nearby earthquakes.
                </div>
                <div
                    v-else-if="earthquakesInRadius.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    No earthquakes detected in your radius in the last 24 hours.
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b text-left">
                                <th class="py-2 pr-4 font-medium">
                                    Magnitude
                                </th>
                                <th class="py-2 pr-4 font-medium">Place</th>
                                <th class="py-2 pr-4 font-medium">
                                    Distance
                                </th>
                                <th class="py-2 font-medium">Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="event in earthquakesInRadius"
                                :key="event.id"
                                class="border-b last:border-0"
                            >
                                <td class="py-3 pr-4 font-semibold">
                                    M{{ event.magnitude.toFixed(1) }}
                                </td>
                                <td class="py-3 pr-4">{{ event.place }}</td>
                                <td class="py-3 pr-4">
                                    {{ event.distance_km }} km
                                </td>
                                <td class="py-3">
                                    {{ formatTime(event.occurred_at) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
