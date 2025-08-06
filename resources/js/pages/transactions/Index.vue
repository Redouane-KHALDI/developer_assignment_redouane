<template>
    <Head title="Transactions" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">

            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Transactions</h2>
                <Link
                    :href="route('transactions.upload')"
                    class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-700"
                >
                    <PlusIcon class="mr-2 h-4 w-4" />
                    Upload CSV
                </Link>
            </div>

            <div class="rounded-xl border border-sidebar-border/70 bg-white p-6 dark:border-sidebar-border dark:bg-sidebar">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div>
                        <label for="search" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Search
                        </label>
                        <input
                            id="search"
                            v-model="filterForm.search"
                            type="text"
                            placeholder="Customer name or email..."
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                            @input="handleSearchInput"
                        />
                    </div>

                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Type
                        </label>
                        <select
                            id="type"
                            v-model="filterForm.type"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                            @change="applyFilters"
                        >
                            <option value="">All Types</option>
                            <option v-for="type in transaction_types" :key="type" :value="type">
                                {{ capitalizeFirst(type) }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Status
                        </label>
                        <select
                            id="status"
                            v-model="filterForm.status"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm"
                            @change="applyFilters"
                        >
                            <option value="">All Statuses</option>
                            <option v-for="status in transaction_statuses" :key="status" :value="status">
                                {{ capitalizeFirst(status) }}
                            </option>
                        </select>
                    </div>

                    <div class="flex items-end">
                        <button
                            @click="clearFilters"
                            class="w-full rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50"
                        >
                            Clear Filters
                        </button>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-sidebar-border/70 bg-white dark:border-sidebar-border dark:bg-sidebar">
                <div class="overflow-hidden shadow ring-1 ring-black ring-opacity-5 md:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-300">
                        <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-300">
                                Customer
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-300">
                                Card
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-300">
                                Amount
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-300">
                                Type
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-300">
                                Status
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-300">
                                Date
                            </th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-900">
                        <tr v-for="transaction in transactions.data" :key="transaction.id" class="hover:bg-gray-50 dark:hover:bg-gray-800">
                            <td class="whitespace-nowrap px-6 py-4 text-sm">
                                <div>
                                    <div class="font-medium text-gray-900 dark:text-white">
                                        {{ transaction.customer.customer_name }}
                                    </div>
                                    <div class="text-gray-500 dark:text-gray-400">
                                        {{ transaction.customer.email }}
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900 dark:text-white">
                                **** **** **** {{ transaction.last4 }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900 dark:text-white">
                  <span class="font-medium">
                    {{ formatCurrency(transaction.amount, transaction.currency) }}
                  </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm">
                  <span :class="getTypeClass(transaction.type)" class="inline-flex rounded-full px-2 text-xs font-semibold leading-5">
                    {{ capitalizeFirst(transaction.type) }}
                  </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm">
                  <span :class="getStatusClass(transaction.status)" class="inline-flex rounded-full px-2 text-xs font-semibold leading-5">
                    {{ capitalizeFirst(transaction.status) }}
                  </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                {{ formatDate(transaction.transaction_date) }}
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Empty State -->
                <div v-if="transactions.data.length === 0" class="py-12 text-center">
                    <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">No transactions found</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Get started by uploading a CSV file with transaction data.</p>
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

                <!-- Pagination -->
                <div v-if="transactions.data.length > 0" class="border-t border-gray-200 bg-white px-4 py-3 dark:border-gray-700 dark:bg-gray-900 sm:px-6">
                    <div class="flex flex-1 justify-between sm:hidden">
                        <Link
                            v-if="transactions.prev_page_url"
                            :href="transactions.prev_page_url"
                            class="relative inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Previous
                        </Link>
                        <Link
                            v-if="transactions.next_page_url"
                            :href="transactions.next_page_url"
                            class="relative ml-3 inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Next
                        </Link>
                    </div>
                    <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm text-gray-700 dark:text-gray-300">
                                Showing {{ transactions.from ?? 0 }} to {{ transactions.to ?? 0 }} of {{ transactions.total }} results
                            </p>
                        </div>
                        <div class="flex space-x-2">
                            <Link
                                v-if="transactions.prev_page_url"
                                :href="transactions.prev_page_url"
                                class="relative inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                            >
                                Previous
                            </Link>
                            <Link
                                v-if="transactions.next_page_url"
                                :href="transactions.next_page_url"
                                class="relative inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                            >
                                Next
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import { reactive } from 'vue'
import { router, Link, Head } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { PlusIcon } from 'lucide-vue-next'
import { type BreadcrumbItem } from '@/types'

interface Customer {
    id: number
    customer_name: string
    email: string
}

interface Transaction {
    id: number
    customer: Customer
    last4: string
    currency: string
    amount: number
    type: string
    status: string
    transaction_date: string
}

interface PaginatedTransactions {
    data: Transaction[]
    current_page: number
    from: number | null
    to: number | null
    total: number
    prev_page_url: string | null
    next_page_url: string | null
}

interface Props {
    transactions: PaginatedTransactions
    filters: {
        search?: string
        type?: string
        status?: string
    }
    transaction_types: string[]
    transaction_statuses: string[]
}

const props = defineProps<Props>()

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Transactions', href: '/transactions' },
]

const filterForm = reactive({
    search: props.filters.search || '',
    type: props.filters.type || '',
    status: props.filters.status || '',
})

let searchTimeout: number | null = null

const applyFilters = () => {
    router.get(route('transactions.index'), filterForm, {
        preserveState: true,
        replace: true,
    })
}

const handleSearchInput = () => {
    if (searchTimeout) {
        clearTimeout(searchTimeout)
    }
    searchTimeout = setTimeout(() => {
        applyFilters()
    }, 300)
}

const clearFilters = () => {
    filterForm.search = ''
    filterForm.type = ''
    filterForm.status = ''
    applyFilters()
}

const capitalizeFirst = (str: string): string => {
    return str.charAt(0).toUpperCase() + str.slice(1)
}

const formatCurrency = (amount: number, currency: string): string => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: currency,
    }).format(amount)
}

const formatDate = (dateString: string): string => {
    return new Date(dateString).toLocaleString()
}

const getTypeClass = (type: string): string => {
    const classes = {
        payment: 'bg-green-100 text-green-800',
        refund: 'bg-yellow-100 text-yellow-800',
        chargeback: 'bg-red-100 text-red-800',
    }
    return classes[type as keyof typeof classes] || 'bg-gray-100 text-gray-800'
}

const getStatusClass = (status: string): string => {
    const classes = {
        completed: 'bg-green-100 text-green-800',
        pending: 'bg-yellow-100 text-yellow-800',
        failed: 'bg-red-100 text-red-800',
    }
    return classes[status as keyof typeof classes] || 'bg-gray-100 text-gray-800'
}
</script>
