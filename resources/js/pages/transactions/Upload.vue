<template>
    <Head title="Upload Transactions" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">

            <div v-if="page.props.flash?.success" class="rounded-md bg-green-50 p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <CheckCircleIcon class="h-5 w-5 text-green-400" />
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-green-800">
                            {{ page.props.flash.success }}
                        </p>
                    </div>
                </div>
            </div>

            <div v-if="Object.keys(form.errors).length > 0" class="rounded-md bg-red-50 p-4 mb-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <XCircleIcon class="h-5 w-5 text-red-400" />
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-red-800">Validation Errors</h3>
                        <div class="mt-2 text-sm text-red-700">
                            <ul class="list-disc space-y-1 pl-5">
                                <li v-for="(error, field) in form.errors" :key="field">
                                    <strong>{{ field.replace('_', ' ') }}:</strong>
                                    <span v-if="Array.isArray(error)">{{ error.join(', ') }}</span>
                                    <span v-else>{{ error }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-sidebar-border/70 bg-white p-6 dark:border-sidebar-border dark:bg-sidebar">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">Upload CSV File</h3>
                </div>

                <form @submit.prevent="submit" class="space-y-6">
                    <div>
                        <label for="csv_file" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            CSV File *
                        </label>
                        <div class="mt-1">
                            <input
                                id="csv_file"
                                ref="fileInput"
                                type="file"
                                accept=".csv"
                                required
                                @change="handleFileChange"
                                class="block w-full text-sm text-gray-500 file:mr-4 file:rounded-md file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-blue-700 hover:file:bg-blue-100"
                            />
                        </div>
                        <p class="mt-2 text-sm text-gray-500">
                            Upload a CSV file with transaction data. Maximum file size: 5MB.
                        </p>

                        <div v-if="selectedFile" class="mt-2 text-sm text-green-600">
                            Selected: {{ selectedFile.name }}
                        </div>
                    </div>

                    <div class="flex items-center justify-between">
                        <button
                            type="submit"
                            :disabled="form.processing || !selectedFile"
                            class="inline-flex justify-center rounded-md border border-transparent bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span v-if="form.processing" class="mr-2">
                                <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none" />
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                                </svg>
                            </span>
                            {{ form.processing ? 'Uploading...' : 'Upload CSV' }}
                        </button>

                        <Link
                            :href="route('transactions.index')"
                            class="text-sm text-blue-600 hover:text-blue-800"
                        >
                            View Transactions
                        </Link>
                    </div>
                </form>
            </div>

            <div class="rounded-xl border border-sidebar-border/70 bg-white p-6 dark:border-sidebar-border dark:bg-sidebar">
                <h3 class="mb-3 text-lg font-medium text-blue-900 dark:text-blue-100">CSV Format Requirements</h3>
                <div class="text-sm text-blue-800 dark:text-blue-200">
                    <p class="mb-2">Your CSV file must have the following columns in this exact order:</p>
                    <div class="bg-gray-100 dark:bg-gray-800 rounded p-3 mb-3">
                        <code class="text-sm">customer_name,email,last4,currency,amount,type,status,transaction_date</code>
                    </div>
                    <ol class="list-decimal space-y-1 pl-5 mb-4">
                        <li><strong>customer_name</strong> - Customer's full name (required)</li>
                        <li><strong>email</strong> - Valid email address (required)</li>
                        <li><strong>last4</strong> - Last 4 digits of card (exactly 4 digits)</li>
                        <li><strong>currency</strong> - Currency code ({{ supportedCurrencies.join(', ') }})</li>
                        <li><strong>amount</strong> - Transaction amount (decimal, e.g., 99.99)</li>
                        <li><strong>type</strong> - Transaction type ({{ transactionTypes.join(', ') }})</li>
                        <li><strong>status</strong> - Transaction status ({{ transactionStatuses.join(', ') }})</li>
                        <li><strong>transaction_date</strong> - Date in YYYY-MM-DD HH:MM:SS format</li>
                    </ol>

                    <div class="bg-yellow-50 border border-yellow-200 rounded p-3 mb-3">
                        <h4 class="font-medium text-yellow-800 mb-1">⚠️ Important Notes:</h4>
                        <ul class="text-xs text-yellow-700 space-y-1">
                            <li>• Each customer email must be unique (no duplicates allowed)</li>
                            <li>• If a customer email already exists in the system, the upload will fail</li>
                            <li>• Each row represents one transaction for one customer</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useForm, Link, Head, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { CheckCircleIcon, XCircleIcon } from 'lucide-vue-next'
import { type BreadcrumbItem } from '@/types'

interface Props {
    supportedCurrencies: string[]
    transactionTypes: string[]
    transactionStatuses: string[]
}

const props = defineProps<Props>()
const page = usePage()

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Transactions', href: '/transactions' },
    { title: 'Upload', href: '/transactions/upload' },
]

const fileInput = ref<HTMLInputElement | null>(null)
const selectedFile = ref<File | null>(null)

const form = useForm({
    csv_file: null as File | null,
})

const handleFileChange = (event: Event) => {
    const target = event.target as HTMLInputElement
    const file = target.files?.[0] || null
    selectedFile.value = file
    form.csv_file = file

    form.clearErrors()
}

const submit = () => {
    if (!selectedFile.value) {
        alert('Please select a CSV file first.')
        return
    }

    form.post(route('transactions.import'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: (page) => {
            form.reset()
            selectedFile.value = null
            if (fileInput.value) {
                fileInput.value.value = ''
            }
        }
    })
}
</script>
