<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
const props = defineProps<{ cell: any; wrapped: any; claimUrl: string | null; available: boolean }>();
const form = useForm({ action: 'enable', frequency: props.wrapped?.frequency ?? 'monthly', consent: false });
function submit(action: string) {
    form.action = action;
    form.post(`/cells/${props.cell.id}/wrapped`, { preserveScroll: true });
}
</script>
<template>
    <Head title="Minecraft Wrapped" />
    <AppLayout context="server" :active-cell="cell">
        <div class="space-y-4 p-4">
            <h1 class="text-2xl font-bold">Minecraft Wrapped</h1>
            <p class="text-muted-foreground">Give your players a personalised recap of their Minecraft adventures.</p>
            <div v-if="!available" class="rounded-button border border-border p-4">Wrapped is not configured on this installation.</div>
            <div v-else class="space-y-4 rounded-button border border-border bg-surface p-4">
                <p v-if="wrapped">{{ wrapped.enabled ? 'Enabled' : 'Disabled' }} · Last upload: {{ wrapped.last_upload_at ?? 'Not yet uploaded' }}</p>
                <p v-if="wrapped?.error" class="text-status-danger">{{ wrapped.error }}</p>
                <div v-if="wrapped" class="flex flex-wrap gap-4">
                    <a :href="wrapped.url" target="_blank" rel="noopener noreferrer">View Wrapped</a>
                    <a v-if="claimUrl" :href="claimUrl" target="_blank" rel="noopener noreferrer">Manage my Wrapped</a>
                    <button type="button" :disabled="form.processing" @click="submit('claim')">Refresh claim link</button>
                    <button v-if="wrapped.enabled" type="button" :disabled="form.processing" @click="submit('sync')">Upload now</button>
                    <button v-if="wrapped.enabled" type="button" :disabled="form.processing" @click="submit('disable')">Disable uploads</button>
                </div>
                <label class="block">Upload frequency
                    <select v-model="form.frequency" class="ml-2 rounded-button border border-border bg-surface p-2">
                        <option value="monthly">Monthly (recommended)</option><option value="twice">Every six months</option><option value="manual">Manual only</option>
                    </select>
                </label>
                <label class="flex gap-2"><input v-model="form.consent" type="checkbox" /> I agree to share player statistics, UUIDs and names with Wrapped.gg.</label>
                <button class="rounded-button border border-border px-4 py-2" :disabled="form.processing || !form.consent" @click="submit('enable')">{{ wrapped?.enabled ? 'Save settings' : 'Enable Wrapped' }}</button>
                <p v-for="(error, key) in form.errors" :key="key" class="text-status-danger">{{ error }}</p>
            </div>
        </div>
    </AppLayout>
</template>
