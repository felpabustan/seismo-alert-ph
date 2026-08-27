<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import DistressSignalController from '@/actions/App/Http/Controllers/DistressSignalController';
import LocationMap from '@/components/LocationMap.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import InputError from '@/components/InputError.vue';
import { index as familyMembersIndex } from '@/routes/family-members';
import { edit as editProfile } from '@/routes/profile';
import { login, register } from '@/routes';
import { AlertTriangle, MapPin, Radio, Users } from '@lucide/vue';

type Earthquake = {
    id: number;
    usgs_id: string;
    magnitude: number;
    place: string;
    depth_km: number;
    latitude: number;
    longitude: number;
    occurred_at: string;
    distance_km: number | null;
};

type UserLocation = {
    latitude: number;
    longitude: number;
    address: string | null;
    alert_radius_km: number;
};

const props = defineProps<{
    authenticated: boolean;
    needsLocation?: boolean;
    userLocation?: UserLocation | null;
    familyMembersCount?: number;
    earthquakes?: Earthquake[];
    distressRateLimitPerHour?: number;
}>();

const page = usePage();
const sendingDistress = ref(false);
const distressError = ref<string | null>(null);

const earthquakeMarkers = computed(() =>
    (props.earthquakes ?? []).map((event) => ({
        latitude: event.latitude,
        longitude: event.longitude,
        magnitude: event.magnitude,
        label: `M${event.magnitude.toFixed(1)} — ${event.place}`,
    })),
);

const magnitudeBadgeClass = (magnitude: number) => {
    if (magnitude >= 6) {
        return 'bg-red-600 hover:bg-red-600';
    }

    if (magnitude >= 4.5) {
        return 'bg-orange-500 hover:bg-orange-500';
    }

    return 'bg-green-600 hover:bg-green-600';
};

const formatTime = (iso: string) =>
    new Date(iso).toLocaleString('en-PH', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

const captureLocationAndSend = () => {
    distressError.value = null;

    if (!navigator.geolocation) {
        distressError.value =
            'Geolocation is not supported by your browser. Update your location in Profile settings.';

        return;
    }

    sendingDistress.value = true;

    navigator.geolocation.getCurrentPosition(
        (position) => {
            router.post(
                DistressSignalController.store.url(),
                {
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude,
                },
                {
                    preserveScroll: true,
                    onFinish: () => {
                        sendingDistress.value = false;
                    },
                    onError: (errors) => {
                        distressError.value =
                            (errors as Record<string, string>).distress ??
                            'Failed to send distress signal.';
                    },
                },
            );
        },
        () => {
            sendingDistress.value = false;
            distressError.value =
                'Unable to get your current location. Allow location access or update your profile.';
        },
        { enableHighAccuracy: true, timeout: 15000 },
    );
};
</script>

<template>
    <Head title="SeismoAlert PH" />

    <!-- Guest landing -->
    <div v-if="!authenticated" class="mx-auto max-w-6xl px-4 py-12">
        <section class="grid items-center gap-10 lg:grid-cols-2 lg:py-8">
            <div class="space-y-6">
                <Badge
                    variant="outline"
                    class="border-red-200 text-red-700 dark:border-red-900 dark:text-red-400"
                >
                    Philippines earthquake monitoring
                </Badge>
                <h1
                    class="text-4xl font-bold tracking-tight sm:text-5xl"
                >
                    Stay informed.
                    <span class="text-red-600">Stay connected.</span>
                </h1>
                <p class="text-lg text-muted-foreground">
                    SeismoAlert PH monitors USGS seismic activity in real time,
                    sends SMS alerts when significant earthquakes occur near you,
                    and lets you share your live location with family in an
                    emergency.
                </p>
                <div class="flex flex-wrap gap-3">
                    <Button size="lg" as-child>
                        <Link :href="register()">Get started free</Link>
                    </Button>
                    <Button size="lg" variant="outline" as-child>
                        <Link :href="login()">Sign in</Link>
                    </Button>
                </div>
            </div>

            <Card class="border-red-100 dark:border-red-950">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Radio class="h-5 w-5 text-red-600" />
                        How it works
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-4 text-sm text-muted-foreground">
                    <div class="flex gap-3">
                        <MapPin class="mt-0.5 h-5 w-5 shrink-0 text-red-600" />
                        <p>
                            Set your location and alert radius to receive SMS
                            when magnitude ≥ 4.5 earthquakes occur nearby.
                        </p>
                    </div>
                    <div class="flex gap-3">
                        <Users class="mt-0.5 h-5 w-5 shrink-0 text-red-600" />
                        <p>
                            Register family members who also receive earthquake
                            alerts for your area.
                        </p>
                    </div>
                    <div class="flex gap-3">
                        <AlertTriangle
                            class="mt-0.5 h-5 w-5 shrink-0 text-red-600"
                        />
                        <p>
                            Trapped or in danger? Send a one-tap distress signal
                            with your live GPS location to all registered family
                            members via SMS.
                        </p>
                    </div>
                </CardContent>
            </Card>
        </section>
    </div>

    <!-- Logged-in homepage -->
    <div v-else class="mx-auto max-w-6xl space-y-6 px-4 py-8">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">
                    SeismoAlert PH
                </h1>
                <p class="text-muted-foreground">
                    Recorded seismic activity and emergency location sharing
                </p>
            </div>
        </div>

        <div
            v-if="needsLocation"
            class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100"
        >
            <p class="font-medium">Set your home location for distance estimates</p>
            <p class="mt-1 text-sm">
                Distress signals use your live GPS, but a saved profile location
                helps show how far each earthquake is from you.
            </p>
            <Button class="mt-3" variant="outline" as-child>
                <Link :href="editProfile()">Update profile location</Link>
            </Button>
        </div>

        <!-- Distress signal -->
        <Card class="border-red-200 dark:border-red-900">
            <CardHeader>
                <CardTitle class="flex items-center gap-2 text-red-700 dark:text-red-400">
                    <AlertTriangle class="h-5 w-5" />
                    Emergency — Send my location
                </CardTitle>
                <CardDescription>
                    Sends an SMS with your current GPS location and Google Maps
                    link to all
                    {{ familyMembersCount ?? 0 }} registered family member(s).
                    Limit: {{ distressRateLimitPerHour ?? 3 }}/hour.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <div
                    v-if="(familyMembersCount ?? 0) === 0"
                    class="rounded-lg border border-dashed p-4 text-sm text-muted-foreground"
                >
                    Add family members first so they can receive your distress
                    signal.
                    <Button class="mt-3" variant="outline" size="sm" as-child>
                        <Link :href="familyMembersIndex()">
                            Manage family members
                        </Link>
                    </Button>
                </div>

                <template v-else>
                    <p class="text-sm text-muted-foreground">
                        Use this if you are trapped or need help after an
                        earthquake. Your phone's current location will be sent
                        — not your saved profile address.
                    </p>

                    <InputError
                        :message="
                            distressError ??
                            (page.props.errors as Record<string, string>)
                                ?.distress
                        "
                    />

                    <Button
                        type="button"
                        variant="destructive"
                        size="lg"
                        class="w-full sm:w-auto"
                        :disabled="sendingDistress"
                        @click="captureLocationAndSend"
                    >
                        <AlertTriangle class="mr-2 h-5 w-5" />
                        {{
                            sendingDistress
                                ? 'Getting location & sending…'
                                : 'Send distress signal to family'
                        }}
                    </Button>
                </template>
            </CardContent>
        </Card>

        <!-- Map -->
        <Card>
            <CardHeader>
                <CardTitle>Seismic activity map</CardTitle>
                <CardDescription>
                    Recorded earthquakes — green &lt; 4.5 · orange 4.5–5.9 · red
                    ≥ 6.0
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

        <!-- Earthquake table -->
        <Card>
            <CardHeader>
                <CardTitle>Recorded seismic events</CardTitle>
                <CardDescription>
                    Latest {{ earthquakes?.length ?? 0 }} earthquakes stored in
                    the system
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div
                    v-if="!earthquakes?.length"
                    class="text-sm text-muted-foreground"
                >
                    No earthquakes recorded yet. Events appear here as the USGS
                    feed is polled.
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b text-left">
                                <th class="py-2 pr-4 font-medium">Magnitude</th>
                                <th class="py-2 pr-4 font-medium">Place</th>
                                <th class="py-2 pr-4 font-medium">Depth</th>
                                <th class="py-2 pr-4 font-medium">
                                    Coordinates
                                </th>
                                <th class="py-2 pr-4 font-medium">
                                    Distance
                                </th>
                                <th class="py-2 pr-4 font-medium">USGS ID</th>
                                <th class="py-2 font-medium">Occurred</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="event in earthquakes"
                                :key="event.id"
                                class="border-b last:border-0"
                            >
                                <td class="py-3 pr-4">
                                    <Badge
                                        :class="magnitudeBadgeClass(event.magnitude)"
                                    >
                                        M{{ event.magnitude.toFixed(1) }}
                                    </Badge>
                                </td>
                                <td class="py-3 pr-4 max-w-xs">
                                    {{ event.place }}
                                </td>
                                <td class="py-3 pr-4">
                                    {{ event.depth_km.toFixed(1) }} km
                                </td>
                                <td class="py-3 pr-4 whitespace-nowrap">
                                    {{ event.latitude.toFixed(4) }},
                                    {{ event.longitude.toFixed(4) }}
                                </td>
                                <td class="py-3 pr-4">
                                    {{
                                        event.distance_km !== null
                                            ? `${event.distance_km} km`
                                            : '—'
                                    }}
                                </td>
                                <td
                                    class="py-3 pr-4 font-mono text-xs text-muted-foreground"
                                >
                                    {{ event.usgs_id }}
                                </td>
                                <td class="py-3 whitespace-nowrap">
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
