<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import FamilyMemberController from '@/actions/App/Http/Controllers/FamilyMemberController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/family-members';

type FamilyMember = {
    id: number;
    name: string;
    phone_number: string;
    relationship: string;
};

const props = defineProps<{
    familyMembers: FamilyMember[];
    maxFamilyMembers: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Family Members',
                href: index(),
            },
        ],
    },
});

const editingId = ref<number | null>(null);
const form = ref({
    name: '',
    phone_number: '',
    relationship: '',
});

const resetForm = () => {
    editingId.value = null;
    form.value = { name: '', phone_number: '', relationship: '' };
};

const startEdit = (member: FamilyMember) => {
    editingId.value = member.id;
    form.value = {
        name: member.name,
        phone_number: member.phone_number,
        relationship: member.relationship,
    };
};

const deleteMember = (id: number) => {
    if (!confirm('Remove this family member?')) {
        return;
    }

    router.delete(FamilyMemberController.destroy.url(id));
};
</script>

<template>
    <Head title="Family Members" />

    <div class="flex flex-col gap-6">
        <Heading
            title="Family Members"
            :description="`Add up to ${maxFamilyMembers} family members to receive earthquake SMS alerts.`"
        />

        <Card>
            <CardHeader>
                <CardTitle>{{
                    editingId ? 'Edit family member' : 'Add family member'
                }}</CardTitle>
                <CardDescription>
                    Philippine mobile numbers only (+639XXXXXXXXX).
                </CardDescription>
            </CardHeader>
            <CardContent>
                <Form
                    v-if="!editingId"
                    v-bind="FamilyMemberController.store.form()"
                    class="grid gap-4 md:grid-cols-2"
                    v-slot="{ errors, processing }"
                    @success="resetForm"
                >
                    <div class="grid gap-2">
                        <Label for="name">Name</Label>
                        <Input id="name" name="name" required />
                        <InputError :message="errors.name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="phone_number">Phone number</Label>
                        <Input
                            id="phone_number"
                            name="phone_number"
                            placeholder="+639XXXXXXXXX"
                            required
                        />
                        <InputError :message="errors.phone_number" />
                    </div>
                    <div class="grid gap-2 md:col-span-2">
                        <Label for="relationship">Relationship</Label>
                        <Input
                            id="relationship"
                            name="relationship"
                            placeholder="e.g. Spouse, Parent, Sibling"
                            required
                        />
                        <InputError :message="errors.relationship" />
                    </div>
                    <div class="md:col-span-2">
                        <Button
                            :disabled="
                                processing ||
                                familyMembers.length >= maxFamilyMembers
                            "
                        >
                            Add family member
                        </Button>
                    </div>
                </Form>

                <Form
                    v-else
                    v-bind="FamilyMemberController.update.form(editingId)"
                    class="grid gap-4 md:grid-cols-2"
                    v-slot="{ errors, processing }"
                    @success="resetForm"
                >
                    <div class="grid gap-2">
                        <Label for="edit-name">Name</Label>
                        <Input
                            id="edit-name"
                            name="name"
                            v-model="form.name"
                            required
                        />
                        <InputError :message="errors.name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="edit-phone_number">Phone number</Label>
                        <Input
                            id="edit-phone_number"
                            name="phone_number"
                            v-model="form.phone_number"
                            required
                        />
                        <InputError :message="errors.phone_number" />
                    </div>
                    <div class="grid gap-2 md:col-span-2">
                        <Label for="edit-relationship">Relationship</Label>
                        <Input
                            id="edit-relationship"
                            name="relationship"
                            v-model="form.relationship"
                            required
                        />
                        <InputError :message="errors.relationship" />
                    </div>
                    <div class="flex gap-2 md:col-span-2">
                        <Button :disabled="processing">Save changes</Button>
                        <Button
                            type="button"
                            variant="outline"
                            @click="resetForm"
                        >
                            Cancel
                        </Button>
                    </div>
                </Form>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Registered family members</CardTitle>
                <CardDescription>
                    {{ familyMembers.length }} / {{ maxFamilyMembers }} slots
                    used
                </CardDescription>
            </CardHeader>
            <CardContent>
                <div
                    v-if="familyMembers.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    No family members added yet.
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b text-left">
                                <th class="py-2 pr-4 font-medium">Name</th>
                                <th class="py-2 pr-4 font-medium">Phone</th>
                                <th class="py-2 pr-4 font-medium">
                                    Relationship
                                </th>
                                <th class="py-2 font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="member in familyMembers"
                                :key="member.id"
                                class="border-b last:border-0"
                            >
                                <td class="py-3 pr-4">{{ member.name }}</td>
                                <td class="py-3 pr-4">
                                    {{ member.phone_number }}
                                </td>
                                <td class="py-3 pr-4">
                                    {{ member.relationship }}
                                </td>
                                <td class="py-3">
                                    <div class="flex gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            @click="startEdit(member)"
                                        >
                                            Edit
                                        </Button>
                                        <Button
                                            variant="destructive"
                                            size="sm"
                                            @click="deleteMember(member.id)"
                                        >
                                            Remove
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
