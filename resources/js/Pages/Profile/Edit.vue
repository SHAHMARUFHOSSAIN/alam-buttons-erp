<script setup lang="ts">
import ErpLayout from '@/Layouts/ErpLayout.vue';
import PageHeader from '@/Components/Ui/PageHeader.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
}>();
</script>

<template>
    <Head title="Profile" />

    <ErpLayout title="Profile Settings">
        <PageHeader title="Profile Settings" subtitle="Manage your personal information, password and account security." />

        <div class="grid gap-4 lg:grid-cols-[1.4fr_1fr]">
            <div class="space-y-4">
                <div class="erp-card p-6 sm:p-8">
                    <UpdateProfileInformationForm :must-verify-email="mustVerifyEmail" :status="status" class="max-w-xl" />
                </div>

                <div class="erp-card p-6 sm:p-8">
                    <UpdatePasswordForm class="max-w-xl" />
                </div>
            </div>

            <div class="erp-card h-fit p-6 sm:p-8">
                <DeleteUserForm class="max-w-xl" />
            </div>
        </div>
    </ErpLayout>
</template>
