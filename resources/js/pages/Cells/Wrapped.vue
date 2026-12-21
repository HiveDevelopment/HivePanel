<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { AlertCircle, CalendarClock, CheckCircle2, ExternalLink, Gift, RefreshCw, ShieldCheck, UploadCloud } from 'lucide-vue-next';
import { computed, ref } from 'vue';

type Action = 'enable' | 'disable' | 'sync' | 'claim';
type Frequency = 'monthly' | 'twice' | 'manual';
const props = defineProps<{ cell: any; wrapped: { enabled: boolean; frequency: Frequency; url: string; last_upload_at: string | null; next_upload_at: string | null; error: string | null } | null; claimUrl: string | null; available: boolean }>();
const form = useForm<{ action: Action; frequency: Frequency; consent: boolean }>({ action: 'enable', frequency: props.wrapped?.frequency ?? 'monthly', consent: false });
const notice = ref('');
const confirmDisable = ref(false);
const enabled = computed(() => !!props.wrapped?.enabled);
const primary = 'inline-flex items-center justify-center gap-2 rounded-button border border-hive bg-hive px-4 py-2 text-sm font-black text-primary-foreground transition hover:bg-hive-light disabled:cursor-not-allowed disabled:opacity-50';
const secondary = 'inline-flex items-center justify-center gap-2 rounded-button border border-border bg-surface-light px-4 py-2 text-sm font-bold transition hover:border-hive hover:text-hive disabled:cursor-not-allowed disabled:opacity-50';
const frequencies: { value: Frequency; label: string; description: string }[] = [
    { value: 'monthly', label: 'Monthly', description: 'Recommended for active communities.' },
    { value: 'twice', label: 'Every six months', description: 'Two scheduled uploads per year.' },
    { value: 'manual', label: 'Manual only', description: 'Upload whenever you choose.' },
];
function date(value?: string | null) {
    return value ? new Date(value).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' }) : 'Not yet uploaded';
}
function submit(action: Action) {
    if (form.processing) return;
    notice.value = '';
    form.clearErrors();
    form.action = action;
    form.post(`/cells/${props.cell.id}/wrapped`, {
        preserveScroll: true,
        onSuccess: () => {
            confirmDisable.value = false;
            notice.value = { enable: 'Settings saved. An upload has been requested.', disable: 'Automatic and manual uploads are disabled.', sync: 'Upload requested. Refresh status to check progress.', claim: 'Management link refreshed.' }[action];
        },
    });
}
function refresh() { router.reload({ only: ['wrapped', 'claimUrl', 'available'] }); }
</script>

<template>
    <Head title="Minecraft Wrapped" />
    <AppLayout context="server" :active-cell="cell" :active-cell-status="cell.status ?? 'offline'">
        <div class="min-h-screen bg-surface-dark text-foreground">
            <main class="mx-auto space-y-5 px-4 py-5 sm:px-6 sm:py-7 lg:px-8">
                <section class="rounded-panel border border-border bg-surface p-5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <div class="rounded-button bg-hive/10 p-3 text-hive"><Gift class="size-7" /></div>
                            <div><h1 class="text-2xl font-black sm:text-3xl">Minecraft Wrapped</h1><p class="mt-1 text-sm text-muted-foreground">Give your players a personalised recap of their Minecraft adventures.</p><a href="https://wrapped.gg" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex items-center gap-1 text-sm font-bold text-hive">Powered by Wrapped.gg <ExternalLink class="size-3.5" /></a></div>
                        </div>
                        <span class="rounded-button border border-border px-3 py-1.5 text-xs font-bold" :class="enabled ? 'text-hive' : 'text-muted-foreground'">{{ !available ? 'Unavailable' : enabled ? 'Enabled' : 'Not enabled' }}</span>
                    </div>
                </section>
                <div v-if="!available" class="flex gap-3 rounded-panel border border-border bg-surface p-5"><AlertCircle class="size-5 shrink-0 text-hive" /><div><h2 class="font-bold">Integration unavailable</h2><p class="text-sm text-muted-foreground">Wrapped is not configured on this installation. Contact your hosting provider.</p></div></div>
                <template v-else>
                    <div v-if="Object.keys(form.errors).length || wrapped?.error" role="alert" class="flex gap-3 rounded-panel border border-border bg-surface p-4"><AlertCircle class="size-5 shrink-0 text-status-danger" /><div><h2 class="font-bold">Wrapped needs attention</h2><p v-for="(error, key) in form.errors" :key="key" class="text-sm text-status-danger">{{ error }}</p><p v-if="wrapped?.error" class="text-sm text-status-danger">{{ wrapped.error }}</p><p class="mt-1 text-sm text-muted-foreground">Your Minecraft server is unaffected.</p></div></div>
                    <div v-if="notice" role="status" class="flex gap-2 rounded-panel border border-border bg-surface p-4 text-sm"><CheckCircle2 class="size-5 shrink-0 text-hive" />{{ notice }}</div>
                    <div class="grid gap-4 md:grid-cols-3">
                        <div class="rounded-panel border border-border bg-surface p-5"><ShieldCheck class="mb-3 size-5 text-hive" /><p class="text-sm text-muted-foreground">Integration status</p><p class="mt-1 text-lg font-black">{{ enabled ? 'Enabled' : 'Disabled' }}</p></div>
                        <div class="rounded-panel border border-border bg-surface p-5"><UploadCloud class="mb-3 size-5 text-hive" /><p class="text-sm text-muted-foreground">Last successful upload</p><p class="mt-1 text-lg font-black">{{ date(wrapped?.last_upload_at) }}</p></div>
                        <div class="rounded-panel border border-border bg-surface p-5"><CalendarClock class="mb-3 size-5 text-hive" /><p class="text-sm text-muted-foreground">Next scheduled attempt</p><p class="mt-1 text-lg font-black">{{ !enabled ? 'Not scheduled' : wrapped?.next_upload_at ? date(wrapped.next_upload_at) : 'Manual only' }}</p></div>
                    </div>
                    <section v-if="wrapped" class="space-y-4 rounded-panel border border-border bg-surface p-5 sm:p-6">
                        <div><h2 class="text-lg font-black">Manage Wrapped</h2><p class="text-sm text-muted-foreground">Access your recap and manage statistics uploads. Upload completion does not confirm recap processing.</p></div>
                        <div class="flex flex-wrap gap-2"><a :href="wrapped.url" target="_blank" rel="noopener noreferrer" :class="secondary">View Wrapped <ExternalLink class="size-4" /></a><a v-if="claimUrl" :href="claimUrl" target="_blank" rel="noopener noreferrer" :class="secondary">Manage on Wrapped.gg <ExternalLink class="size-4" /></a><button :class="secondary" :disabled="form.processing" @click="submit('claim')">Refresh management link</button><button v-if="enabled" :class="primary" :disabled="form.processing" @click="submit('sync')"><UploadCloud class="size-4" />{{ form.processing && form.action === 'sync' ? 'Requesting…' : 'Upload now' }}</button><button :class="secondary" :disabled="form.processing" @click="refresh"><RefreshCw class="size-4" />Refresh status</button></div>
                    </section>
                    <section class="space-y-5 rounded-panel border border-border bg-surface p-5 sm:p-6">
                        <div><h2 class="text-lg font-black">Upload settings</h2><p class="text-sm text-muted-foreground">Choose how often your server shares statistics with Wrapped.gg.</p></div>
                        <fieldset :disabled="form.processing" class="grid gap-3 md:grid-cols-3"><legend class="mb-3 text-sm font-bold">Upload frequency</legend><label v-for="option in frequencies" :key="option.value" class="flex cursor-pointer items-start gap-3 rounded-button border p-4" :class="form.frequency === option.value ? 'border-hive bg-hive/10' : 'border-border bg-surface-light'"><input v-model="form.frequency" type="radio" name="frequency" :value="option.value" class="mt-1 accent-current text-hive" /><span><span class="block text-sm font-bold">{{ option.label }}</span><span class="mt-1 block text-xs text-muted-foreground">{{ option.description }}</span></span></label></fieldset>
                        <div class="rounded-button border border-border bg-surface-light p-4"><div class="mb-2 flex items-center gap-2 font-bold"><ShieldCheck class="size-4 text-hive" />Data sharing and privacy</div><p class="mb-3 text-sm text-muted-foreground">Wrapped.gg receives player statistics, UUIDs and names. Only enable this integration if you are authorised to share this data. Disabling uploads does not delete previously shared data.</p><label class="flex items-start gap-3 text-sm"><input v-model="form.consent" type="checkbox" :disabled="form.processing" class="mt-1 accent-current text-hive" />I agree to share player statistics, UUIDs and names with Wrapped.gg.</label></div>
                        <div class="flex flex-wrap items-center gap-3"><button :class="primary" :disabled="form.processing || !form.consent" @click="submit('enable')">{{ form.processing && form.action === 'enable' ? 'Saving…' : enabled ? 'Save settings' : 'Enable Wrapped' }}</button><span class="text-xs text-muted-foreground">{{ enabled ? 'Saving requests a new upload.' : 'Enabling requests your first upload.' }}</span></div>
                    </section>
                    <section class="rounded-panel border border-border bg-surface p-5 sm:p-6"><h2 class="mb-4 text-lg font-black">How it works</h2><div class="grid gap-5 md:grid-cols-3"><div><p class="font-bold text-hive">01 · Connect</p><p class="mt-1 text-sm text-muted-foreground">Enable the integration to register your server.</p></div><div><p class="font-bold text-hive">02 · Synchronise</p><p class="mt-1 text-sm text-muted-foreground">HiveWorker uploads Minecraft statistics on your chosen schedule.</p></div><div><p class="font-bold text-hive">03 · Discover</p><p class="mt-1 text-sm text-muted-foreground">Players can explore their recap on Wrapped.gg once processed.</p></div></div></section>
                    <section v-if="enabled" class="space-y-3 rounded-panel border border-border bg-surface p-5"><h2 class="font-black">Disable integration</h2><p class="text-sm text-muted-foreground">Stop future uploads. Previously shared data remains with Wrapped.gg.</p><div v-if="confirmDisable" class="flex flex-wrap items-center gap-3"><span class="text-sm">Are you sure?</span><button :class="secondary" :disabled="form.processing" @click="submit('disable')">Confirm disable</button><button :class="secondary" :disabled="form.processing" @click="confirmDisable = false">Cancel</button></div><button v-else :class="secondary" :disabled="form.processing" @click="confirmDisable = true">Disable uploads</button></section>
                </template>
            </main>
        </div>
    </AppLayout>
</template>
