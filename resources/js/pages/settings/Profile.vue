<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import LocationMap from '@/components/LocationMap.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

type LocationData = {
    phone_number: string | null;
    latitude: number | null;
    longitude: number | null;
    address: string | null;
    alert_radius_km: number;
};

type AlertRadiusLimits = {
    min: number;
    max: number;
    default: number;
};

const props = defineProps<{
    mustVerifyEmail: boolean;
    status?: string;
    location: LocationData;
    alertRadiusLimits: AlertRadiusLimits;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Profile settings',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const latitude = ref<number | null>(props.location.latitude);
const longitude = ref<number | null>(props.location.longitude);
const address = ref(props.location.address ?? '');
const phoneNumber = ref(props.location.phone_number ?? '');
const alertRadiusKm = ref(props.location.alert_radius_km);

const requestBrowserLocation = () => {
    if (!navigator.geolocation) {
        return;
    }

    navigator.geolocation.getCurrentPosition((position) => {
        latitude.value = position.coords.latitude;
        longitude.value = position.coords.longitude;
    });
};

onMounted(() => {
    if (latitude.value === null || longitude.value === null) {
        requestBrowserLocation();
    }
});

const onMapMoved = (payload: { latitude: number; longitude: number }) => {
    latitude.value = payload.latitude;
    longitude.value = payload.longitude;
};
</script>

<template>
    <Head title="Profile settings" />

    <h1 class="sr-only">Profile settings</h1>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Profile"
            description="Update your name, email, and alert contact details"
        />

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Name</Label>
                <Input
                    id="name"
                    class="mt-1 block w-full"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                    placeholder="Full name"
                />
                <InputError class="mt-2" :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="username"
                    placeholder="Email address"
                />
                <InputError class="mt-2" :message="errors.email" />
            </div>

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-4 text-sm text-muted-foreground">
                    Your email address is unverified.
                    <Link
                        :href="send()"
                        as="button"
                        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>

                <div
                    v-if="page.props.status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button :disabled="processing" data-test="update-profile-button">
                    Save
                </Button>
            </div>
        </Form>
    </div>

    <div class="mt-12 flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Location & Alerts"
            description="Set your location and SMS alert radius for earthquake notifications"
        />

        <Form
            v-bind="ProfileController.updateLocation.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <input type="hidden" name="latitude" :value="latitude ?? ''" />
            <input type="hidden" name="longitude" :value="longitude ?? ''" />

            <div class="grid gap-2">
                <Label for="phone_number">Phone number (E.164)</Label>
                <Input
                    id="phone_number"
                    v-model="phoneNumber"
                    name="phone_number"
                    placeholder="+639XXXXXXXXX"
                />
                <InputError :message="errors.phone_number" />
            </div>

            <div class="grid gap-2">
                <Label for="alert_radius_km">Alert radius (km)</Label>
                <Input
                    id="alert_radius_km"
                    v-model.number="alertRadiusKm"
                    name="alert_radius_km"
                    type="number"
                    :min="alertRadiusLimits.min"
                    :max="alertRadiusLimits.max"
                />
                <p class="text-sm text-muted-foreground">
                    Receive SMS alerts for earthquakes within this distance ({{
                        alertRadiusLimits.min
                    }}–{{ alertRadiusLimits.max }} km).
                </p>
                <InputError :message="errors.alert_radius_km" />
            </div>

            <div class="grid gap-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <Label>Your location</Label>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="requestBrowserLocation"
                    >
                        Use my current location
                    </Button>
                </div>

                <LocationMap
                    v-if="latitude !== null && longitude !== null"
                    :latitude="latitude"
                    :longitude="longitude"
                    :zoom="12"
                    draggable
                    show-radius
                    :radius-km="alertRadiusKm"
                    height="360px"
                    @moved="onMapMoved"
                />

                <p v-else class="text-sm text-muted-foreground">
                    Allow location access or drag the pin after your coordinates
                    load.
                </p>

                <Input
                    id="address"
                    v-model="address"
                    name="address"
                    placeholder="Address (auto-filled from map)"
                />
                <InputError :message="errors.address" />
                <InputError :message="errors.latitude" />
                <InputError :message="errors.longitude" />
            </div>

            <Button :disabled="processing || latitude === null">
                Save location & alerts
            </Button>
        </Form>
    </div>

    <DeleteUser />
</template>
