<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import LocationMap from '@/components/LocationMap.vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard as adminDashboard } from '@/routes/admin';

type AdminUser = {
    id: number;
    name: string;
    email: string;
    phone_number: string | null;
    address: string | null;
    alert_radius_km: number;
    latitude: number | null;
    longitude: number | null;
    family_members_count: number;
    last_alert_at: string | null;
    created_at: string;
};

type AdminEarthquake = {
    id: number;
    magnitude: number;
    place: string;
    depth_km: number;
    latitude: number;
    longitude: number;
    occurred_at: string;
    alerts_count: number;
};

const props = defineProps<{
    stats: {
        total_users: number;
        total_earthquake_events: number;
        alerts_sent_today: number;
    };
    users: AdminUser[];
    earthquakeEvents: AdminEarthquake[];
    userLocations: AdminUser[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Admin Dashboard',
                href: adminDashboard(),
            },
        ],
    },
});

const userMarkers = computed(() =>
    props.userLocations.map((user) => ({
        latitude: user.latitude as number,
        longitude: user.longitude as number,
        color: '#2563eb',
        label: `${user.name}<br>${user.address ?? 'No address'}`,
    })),
);

const formatTime = (iso: string) =>
    new Date(iso).toLocaleString('en-PH', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
</script>

<template>
    <Head title="Admin Dashboard" />

    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">
                SeismoAlert PH Admin
            </h1>
            <p class="text-muted-foreground">
                System overview and user monitoring
            </p>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <Card>
                <CardHeader>
                    <CardDescription>Registered users</CardDescription>
                    <CardTitle class="text-3xl">{{
                        stats.total_users
                    }}</CardTitle>
                </CardHeader>
            </Card>
            <Card>
                <CardHeader>
                    <CardDescription>Earthquake events</CardDescription>
                    <CardTitle class="text-3xl">{{
                        stats.total_earthquake_events
                    }}</CardTitle>
                </CardHeader>
            </Card>
            <Card>
                <CardHeader>
                    <CardDescription>Alerts sent today</CardDescription>
                    <CardTitle class="text-3xl">{{
                        stats.alerts_sent_today
                    }}</CardTitle>
                </CardHeader>
            </Card>
        </div>

        <Card>
            <CardHeader>
                <CardTitle>User locations</CardTitle>
                <CardDescription>
                    All registered user pins across the Philippines
                </CardDescription>
            </CardHeader>
            <CardContent>
                <LocationMap
                    center-on-philippines
                    :zoom="6"
                    :markers="userMarkers"
                    height="420px"
                />
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Users</CardTitle>
            </CardHeader>
            <CardContent class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left">
                            <th class="py-2 pr-4 font-medium">Name</th>
                            <th class="py-2 pr-4 font-medium">Email</th>
                            <th class="py-2 pr-4 font-medium">Phone</th>
                            <th class="py-2 pr-4 font-medium">Address</th>
                            <th class="py-2 pr-4 font-medium">Radius</th>
                            <th class="py-2 pr-4 font-medium">Family</th>
                            <th class="py-2 pr-4 font-medium">
                                Last alert
                            </th>
                            <th class="py-2 font-medium">Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="user in users"
                            :key="user.id"
                            class="border-b last:border-0"
                        >
                            <td class="py-3 pr-4">{{ user.name }}</td>
                            <td class="py-3 pr-4">{{ user.email }}</td>
                            <td class="py-3 pr-4">
                                {{ user.phone_number ?? '—' }}
                            </td>
                            <td class="py-3 pr-4">
                                {{ user.address ?? '—' }}
                            </td>
                            <td class="py-3 pr-4">
                                {{ user.alert_radius_km }} km
                            </td>
                            <td class="py-3 pr-4">
                                {{ user.family_members_count }}
                            </td>
                            <td class="py-3 pr-4">
                                {{
                                    user.last_alert_at
                                        ? formatTime(user.last_alert_at)
                                        : '—'
                                }}
                            </td>
                            <td class="py-3">
                                {{ formatTime(user.created_at) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Earthquake events</CardTitle>
            </CardHeader>
            <CardContent class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left">
                            <th class="py-2 pr-4 font-medium">Magnitude</th>
                            <th class="py-2 pr-4 font-medium">Place</th>
                            <th class="py-2 pr-4 font-medium">Depth</th>
                            <th class="py-2 pr-4 font-medium">Time</th>
                            <th class="py-2 font-medium">Users alerted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="event in earthquakeEvents"
                            :key="event.id"
                            class="border-b last:border-0"
                        >
                            <td class="py-3 pr-4 font-semibold">
                                M{{ event.magnitude.toFixed(1) }}
                            </td>
                            <td class="py-3 pr-4">{{ event.place }}</td>
                            <td class="py-3 pr-4">
                                {{ event.depth_km.toFixed(1) }} km
                            </td>
                            <td class="py-3 pr-4">
                                {{ formatTime(event.occurred_at) }}
                            </td>
                            <td class="py-3">{{ event.alerts_count }}</td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>
    </div>
</template>
