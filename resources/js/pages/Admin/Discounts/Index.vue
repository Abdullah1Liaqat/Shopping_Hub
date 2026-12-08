<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { confirmDialog } from '@/lib/alerts';
import { create, destroy, edit, update } from '@/routes/admin/discounts';
import { Head, Link, router } from '@inertiajs/vue3';

defineOptions({ layout: AdminLayout });

type Campaign = {
    id: number;
    code: string;
    campaign_name: string | null;
    description: string | null;
    type: 'percentage' | 'fixed';
    value: string;
    minimum_subtotal: string;
    audience: 'everyone' | 'new_customers';
    starts_at: string | null;
    expires_at: string | null;
    is_active: boolean;
};

const props = defineProps<{ campaigns: Campaign[] }>();

const activate = (campaign: Campaign) => {
    router.patch(update.url(campaign.id), { is_active: !campaign.is_active }, { preserveScroll: true });
};

const remove = async (campaign: Campaign) => {
    const confirmed = await confirmDialog({
        title: 'Delete campaign?',
        text: `The code ${campaign.code} will no longer be valid.`,
        confirmText: 'Delete campaign',
        danger: true,
    });

    if (confirmed) {
        router.delete(destroy.url(campaign.id), { preserveScroll: true });
    }
};

const expiry = (value: string | null) => value
    ? new Date(value).toLocaleString(undefined, { timeZone: 'Asia/Karachi' })
    : 'No expiry';
const discountValue = (campaign: Campaign) => campaign.type === 'percentage'
    ? `${Number(campaign.value)}%`
    : `Rs ${Number(campaign.value).toLocaleString()}`;
const campaignStatus = (campaign: Campaign) => {
    if (!campaign.is_active) return 'Draft / inactive';
    if (campaign.expires_at && new Date(campaign.expires_at).getTime() <= Date.now()) return 'Expired';
    if (campaign.starts_at && new Date(campaign.starts_at).getTime() > Date.now()) return 'Scheduled';

    return 'Active';
};
</script>

<template>
    <Head title="Discount campaigns" />

    <div class="mx-auto max-w-5xl space-y-5 p-4 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="font-display text-3xl font-semibold text-sage-900">Discount campaigns</h1>
                <p class="mt-1 text-sm text-sage-700">Drafts stay hidden. Activate a campaign to publish it; dates automatically determine when customers can see and use it.</p>
            </div>
            <Link :href="create.url()" class="rounded-full bg-sage-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-sage-700">New campaign</Link>
        </div>

        <p v-if="campaigns.length === 0" class="rounded-xl border border-dashed border-sage-300 bg-white p-8 text-center text-sage-700">No campaigns yet.</p>

        <article v-for="campaign in campaigns" :key="campaign.id" class="space-y-3 rounded-xl border border-sage-200 bg-white p-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display text-xl font-semibold text-sage-900">{{ campaign.campaign_name || campaign.code }}</h2>
                    <p class="mt-1 text-sm text-sage-700">{{ campaign.code }} · {{ discountValue(campaign) }} off · minimum Rs {{ Number(campaign.minimum_subtotal).toLocaleString() }}</p>
                    <p class="text-sm text-sage-700">
                        {{ campaign.audience === 'everyone' ? 'Everyone' : 'First order only' }}
                        · starts {{ campaign.starts_at ? expiry(campaign.starts_at) : 'immediately' }}
                        · expires {{ expiry(campaign.expires_at) }}
                    </p>
                    <p v-if="campaign.description" class="mt-2 text-sm text-sage-800">{{ campaign.description }}</p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold" :class="{
                    'bg-green-100 text-green-800': campaignStatus(campaign) === 'Active',
                    'bg-brass/20 text-sage-900': campaignStatus(campaign) === 'Scheduled',
                    'bg-red-100 text-red-700': campaignStatus(campaign) === 'Expired',
                    'bg-sage-100 text-sage-700': campaignStatus(campaign) === 'Draft / inactive',
                }">
                    {{ campaignStatus(campaign) }}
                </span>
            </div>
            <div class="flex flex-wrap gap-3 border-t border-sage-100 pt-3 text-sm">
                <Link :href="edit.url(campaign.id)" class="text-sage-800 underline">Edit</Link>
                <button type="button" class="text-sage-800 underline" @click="activate(campaign)">
                    {{ campaign.is_active ? 'Deactivate' : 'Activate / publish' }}
                </button>
                <button type="button" class="text-red-700 underline" @click="remove(campaign)">Delete</button>
            </div>
        </article>
    </div>
</template>
