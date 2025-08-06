<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { BarChart3Icon, CreditCardIcon, PlusIcon, TrendingUpIcon, UsersIcon } from 'lucide-vue-next';

interface Customer {
    id: number;
    customer_name: string;
    email: string;
}

interface Transaction {
    id: number;
    customer: Customer;
    last4: string;
    currency: string;
    amount: number;
    type: string;
    status: string;
    transaction_date: string;
}

interface Analytics {
    total_transactions: number;
    total_customers: number;
    total_amount_by_currency: Record<string, number>;
    transactions_by_type: Record<string, number>;
    transactions_by_status: Record<string, number>;
    recent_transactions: Transaction[];
    average_amount: number;
}

interface Props {
    analytics: Analytics;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];

const formatNumber = (num: number): string => {
    return new Intl.NumberFormat('en-US').format(num);
};

const formatCurrency = (amount: number, currency: string): string => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: currency,
    }).format(amount);
};

const formatDate = (dateString: string): string => {
    return new Date(dateString).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const capitalizeFirst = (str: string): string => {
    return str.charAt(0).toUpperCase() + str.slice(1);
};

const getPercentage = (count: number, total: number): number => {
    return total > 0 ? Math.round((count / total) * 100) : 0;
};

const getTypeColor = (type: string): string => {
    const colors = {
        payment: 'bg-green-500',
        refund: 'bg-yellow-500',
        chargeback: 'bg-red-500',
    };
    return colors[type as keyof typeof colors] || 'bg-gray-500';
};

const getStatusColor = (status: string): string => {
    const colors = {
        completed: 'bg-green-500',
        pending: 'bg-yellow-500',
        failed: 'bg-red-500',
    };
    return colors[status as keyof typeof colors] || 'bg-gray-500';
};

const getStatusBadgeClass = (status: string): string => {
    const classes = {
        completed: 'bg-green-100 text-green-800',
        pending: 'bg-yellow-100 text-yellow-800',
        failed: 'bg-red-100 text-red-800',
    };
    return classes[status as keyof typeof classes] || 'bg-gray-100 text-gray-800';
};

const getCurrencySymbol = (currency: string): string => {
    const symbols = {
        USD: '$',
        EUR: '€',
        GBP: '£',
        CAD: 'C$',
        AUD: 'A$',
        JPY: '¥',
        CHF: 'CHF ',
        CNY: '¥',
        SEK: 'kr ',
        NZD: 'NZ$',
    };
    return symbols[currency as keyof typeof symbols] || currency + ' ';
};
</script>
<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
            <div class="flex items-center justify-between">
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Dashboard</h2>
                <Link
                    :href="route('transactions.index')"
                    class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-700"
                >
                    <BarChart3Icon class="mr-2 h-4 w-4" />
                    View All Transactions
                </Link>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div
                    class="relative overflow-hidden rounded-lg border border-sidebar-border/70 bg-white p-6 shadow-sm dark:border-sidebar-border dark:bg-sidebar"
                >
                    <dt>
                        <div class="absolute rounded-md bg-blue-500 p-3">
                            <CreditCardIcon class="h-6 w-6 text-white" />
                        </div>
                        <p class="ml-16 truncate text-sm font-medium text-gray-500 dark:text-gray-400">Total Transactions</p>
                    </dt>
                    <dd class="ml-16 flex items-baseline pb-6 sm:pb-7">
                        <p class="text-2xl font-semibold text-gray-900 dark:text-white">{{ formatNumber(analytics.total_transactions) }}</p>
                    </dd>
                </div>

                <div
                    class="relative overflow-hidden rounded-lg border border-sidebar-border/70 bg-white p-6 shadow-sm dark:border-sidebar-border dark:bg-sidebar"
                >
                    <dt>
                        <div class="absolute rounded-md bg-green-500 p-3">
                            <UsersIcon class="h-6 w-6 text-white" />
                        </div>
                        <p class="ml-16 truncate text-sm font-medium text-gray-500 dark:text-gray-400">Total Customers</p>
                    </dt>
                    <dd class="ml-16 flex items-baseline pb-6 sm:pb-7">
                        <p class="text-2xl font-semibold text-gray-900 dark:text-white">{{ formatNumber(analytics.total_customers) }}</p>
                    </dd>
                </div>

                <div
                    class="relative overflow-hidden rounded-lg border border-sidebar-border/70 bg-white p-6 shadow-sm dark:border-sidebar-border dark:bg-sidebar"
                >
                    <dt>
                        <div class="absolute rounded-md bg-yellow-500 p-3">
                            <TrendingUpIcon class="h-6 w-6 text-white" />
                        </div>
                        <p class="ml-16 truncate text-sm font-medium text-gray-500 dark:text-gray-400">Avg Transaction</p>
                    </dt>
                    <dd class="ml-16 flex items-baseline pb-6 sm:pb-7">
                        <p class="text-2xl font-semibold text-gray-900 dark:text-white">${{ analytics.average_amount }}</p>
                    </dd>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div class="rounded-lg border border-sidebar-border/70 bg-white p-6 shadow-sm dark:border-sidebar-border dark:bg-sidebar">
                    <h3 class="mb-4 text-lg font-medium text-gray-900 dark:text-white">Transaction Types</h3>
                    <div class="space-y-3">
                        <div v-for="(count, type) in analytics.transactions_by_type" :key="type" class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div :class="getTypeColor(type)" class="mr-3 h-3 w-3 rounded-full"></div>
                                <span class="text-sm font-medium text-gray-900 capitalize dark:text-white">{{ type }}</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="text-sm text-gray-600 dark:text-gray-400">{{ count }}</span>
                                <span class="text-xs text-gray-500 dark:text-gray-500"
                                    >({{ getPercentage(count, analytics.total_transactions) }}%)</span
                                >
                            </div>
                        </div>
                        <div class="mt-4 border-t border-gray-200 pt-2 dark:border-gray-700">
                            <div class="flex space-x-1">
                                <div
                                    v-for="(count, type) in analytics.transactions_by_type"
                                    :key="type"
                                    :class="getTypeColor(type)"
                                    :style="{ width: getPercentage(count, analytics.total_transactions) + '%' }"
                                    class="h-2 rounded-full"
                                ></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border border-sidebar-border/70 bg-white p-6 shadow-sm dark:border-sidebar-border dark:bg-sidebar">
                    <h3 class="mb-4 text-lg font-medium text-gray-900 dark:text-white">Transaction Status</h3>
                    <div class="space-y-3">
                        <div v-for="(count, status) in analytics.transactions_by_status" :key="status" class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div :class="getStatusColor(status)" class="mr-3 h-3 w-3 rounded-full"></div>
                                <span class="text-sm font-medium text-gray-900 capitalize dark:text-white">{{ status }}</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="text-sm text-gray-600 dark:text-gray-400">{{ count }}</span>
                                <span class="text-xs text-gray-500 dark:text-gray-500"
                                    >({{ getPercentage(count, analytics.total_transactions) }}%)</span
                                >
                            </div>
                        </div>
                        <div class="mt-4 border-t border-gray-200 pt-2 dark:border-gray-700">
                            <div class="flex space-x-1">
                                <div
                                    v-for="(count, status) in analytics.transactions_by_status"
                                    :key="status"
                                    :class="getStatusColor(status)"
                                    :style="{ width: getPercentage(count, analytics.total_transactions) + '%' }"
                                    class="h-2 rounded-full"
                                ></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border border-sidebar-border/70 bg-white p-6 shadow-sm dark:border-sidebar-border dark:bg-sidebar">
                <h3 class="mb-4 text-lg font-medium text-gray-900 dark:text-white">Revenue by Currency</h3>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <div
                        v-for="(amount, currency) in analytics.total_amount_by_currency"
                        :key="currency"
                        class="rounded-lg bg-gray-50 p-4 text-center dark:bg-gray-800"
                    >
                        <div class="text-2xl font-bold text-gray-900 dark:text-white">
                            {{ getCurrencySymbol(currency) }}{{ formatNumber(amount) }}
                        </div>
                        <div class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ currency }}</div>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border border-sidebar-border/70 bg-white shadow-sm dark:border-sidebar-border dark:bg-sidebar">
                <div class="border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white">Recent Transactions</h3>
                        <Link
                            :href="route('transactions.index')"
                            class="text-sm text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300"
                        >
                            View all →
                        </Link>
                    </div>
                </div>

                <div v-if="analytics.recent_transactions.length === 0" class="p-6 text-center">
                    <CreditCardIcon class="mx-auto h-12 w-12 text-gray-400" />
                    <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">No transactions yet</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Get started by uploading a CSV file.</p>
                    <div class="mt-6">
                        <Link
                            :href="route('transactions.upload')"
                            class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-700"
                        >
                            <PlusIcon class="mr-2 h-4 w-4" />
                            Upload CSV
                        </Link>
                    </div>
                </div>

                <div v-else class="overflow-hidden">
                    <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                        <li v-for="transaction in analytics.recent_transactions.slice(0, 5)" :key="transaction.id" class="px-6 py-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-200 dark:bg-gray-700">
                                            <CreditCardIcon class="h-4 w-4 text-gray-600 dark:text-gray-400" />
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <p class="text-sm font-medium text-gray-900 dark:text-white">{{ transaction.customer.customer_name }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ transaction.customer.email }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-4">
                                    <div class="text-right">
                                        <p class="text-sm font-medium text-gray-900 dark:text-white">
                                            {{ formatCurrency(transaction.amount, transaction.currency) }}
                                        </p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ formatDate(transaction.transaction_date) }}</p>
                                    </div>
                                    <span
                                        :class="getStatusBadgeClass(transaction.status)"
                                        class="inline-flex rounded-full px-2 text-xs leading-5 font-semibold"
                                    >
                                        {{ capitalizeFirst(transaction.status) }}
                                    </span>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
