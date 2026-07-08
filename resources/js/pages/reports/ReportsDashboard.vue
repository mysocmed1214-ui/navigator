<script setup>
import { ref, computed } from 'vue';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import {
    DocumentChartBarIcon,
    PlusIcon,
    TrashIcon,
    EyeIcon,
    XMarkIcon,
    ArrowPathIcon,
    CalendarIcon,
    ChartBarIcon,
    ChartPieIcon,
    HomeModernIcon,
    ChatBubbleLeftEllipsisIcon,
    MagnifyingGlassIcon,
    ExclamationTriangleIcon,
    ClockIcon,
    CheckBadgeIcon
} from '@heroicons/vue/24/outline';
import { router } from '@inertiajs/vue3';
import { useToast } from 'vue-toastification';
import axios from 'axios';
import { 
    Chart as ChartJS, 
    Title, 
    Tooltip, 
    Legend, 
    BarElement, 
    CategoryScale, 
    LinearScale, 
    ArcElement, 
    PointElement, 
    LineElement,
    Filler
} from 'chart.js';
import { Bar, Doughnut } from 'vue-chartjs';

ChartJS.register(
    Title, Tooltip, Legend, BarElement, CategoryScale, 
    LinearScale, ArcElement, PointElement, LineElement, Filler
);

const props = defineProps({
    reports: {
        type: Object,
        default: () => ({})
    },
    analytics: {
        type: Object,
        default: () => ({
            searchTrend: [],
            facilityStats: [],
            reportStats: [],
            totalGuests: 0,
            totalSearches: 0
        })
    }
});

const toast = useToast();
const showModal = ref(false);
const showDeleteModal = ref(false);
const reportToDelete = ref(null);
const reportType = ref('usage');
const periodFrom = ref('');
const periodTo = ref('');
const customTitle = ref('');
const isGenerating = ref(false);
const isDeleting = ref(false);

const reportTypes = [
    { value: 'usage', label: 'Usage Report', description: 'System usage statistics and trends', icon: ChartPieIcon, color: 'emerald' },
    { value: 'feedback', label: 'Feedback Report', description: 'Guest feedback analysis', icon: ChatBubbleLeftEllipsisIcon, color: 'blue' },
    { value: 'facility', label: 'Facility Report', description: 'Campus facilities inventory', icon: HomeModernIcon, color: 'violet' },
    { value: 'search', label: 'Search Trends', description: 'Search behavior analysis', icon: MagnifyingGlassIcon, color: 'amber' }
];

const currentReportType = computed(() => reportTypes.find(rt => rt.value === reportType.value));

const typeConfig = {
    usage:    { bg: 'bg-emerald-50', border: 'border-emerald-200', text: 'text-emerald-700', badge: 'bg-emerald-100 text-emerald-800', icon: 'text-emerald-600' },
    feedback: { bg: 'bg-blue-50',    border: 'border-blue-200',    text: 'text-blue-700',    badge: 'bg-blue-100 text-blue-800',    icon: 'text-blue-600' },
    facility: { bg: 'bg-violet-50',  border: 'border-violet-200',  text: 'text-violet-700',  badge: 'bg-violet-100 text-violet-800',  icon: 'text-violet-600' },
    search:   { bg: 'bg-amber-50',   border: 'border-amber-200',   text: 'text-amber-700',   badge: 'bg-amber-100 text-amber-800',   icon: 'text-amber-600' },
};

const getConfig = (type) => typeConfig[type] || typeConfig.usage;
const getTypeIcon = (type) => ({ usage: ChartPieIcon, feedback: ChatBubbleLeftEllipsisIcon, facility: HomeModernIcon, search: MagnifyingGlassIcon }[type] || DocumentChartBarIcon);

const totalReports = computed(() => props.reports?.total || 0);
const latestReport = computed(() => props.reports?.data?.[0] || null);

const formatDate = (d) => {
    if (!d) return 'N/A';
    return new Date(d).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
};
const formatTime = (d) => {
    if (!d) return '';
    return new Date(d).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
};

const generateReport = async () => {
    if (!periodFrom.value || !periodTo.value) {
        if (reportType.value !== 'facility') {
            toast.error('Please select both start and end dates');
            return;
        }
    }
    isGenerating.value = true;
    try {
        const endpointMap = { usage: '/reports/usage', feedback: '/reports/feedback', facility: '/reports/facility', search: '/reports/search-trends' };
        const payload = { title: customTitle.value || undefined };
        if (reportType.value !== 'facility') { payload.period_from = periodFrom.value; payload.period_to = periodTo.value; }
        const response = await axios.post(endpointMap[reportType.value], payload);
        toast.success(response.data.message);
        showModal.value = false;
        periodFrom.value = ''; periodTo.value = ''; customTitle.value = ''; reportType.value = 'usage';
        router.reload();
    } catch (error) {
        toast.error(error.response?.data?.message || 'Failed to generate report');
    } finally { isGenerating.value = false; }
};

const confirmDelete = (report) => { reportToDelete.value = report; showDeleteModal.value = true; };
const deleteReport = async () => {
    if (!reportToDelete.value) return;
    isDeleting.value = true;
    try {
        await axios.delete(`/reports/${reportToDelete.value.id}`);
        toast.success('Report deleted successfully');
        showDeleteModal.value = false; reportToDelete.value = null;
        router.reload();
    } catch (error) { toast.error('Failed to delete report'); }
    finally { isDeleting.value = false; }
};
const cancelDelete = () => { showDeleteModal.value = false; reportToDelete.value = null; };
const openReport = (reportId) => router.visit(`/reports/${reportId}`);

// Chart Data Preparation
const searchChartData = computed(() => ({
    labels: props.analytics.searchTrend.map(d => d.date),
    datasets: [{
        label: 'Daily Searches',
        backgroundColor: 'rgba(21, 128, 61, 0.2)',
        borderColor: '#15803d',
        borderWidth: 2,
        fill: true,
        tension: 0.4,
        data: props.analytics.searchTrend.map(d => d.count),
    }]
}));

const distributionChartData = computed(() => ({
    labels: props.analytics.reportStats.map(s => s.type.toUpperCase()),
    datasets: [{
        backgroundColor: ['#15803d', '#3b82f6', '#8b5cf6', '#f59e0b'],
        data: props.analytics.reportStats.map(s => s.count),
    }]
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
        tooltip: {
            backgroundColor: '#111827',
            padding: 12,
            titleFont: { size: 13, weight: 'bold' },
            bodyFont: { size: 12 },
            cornerRadius: 8,
        }
    },
    scales: {
        y: { beginAtZero: true, grid: { color: '#f3f4f6' }, ticks: { font: { size: 10 } } },
        x: { grid: { display: false }, ticks: { font: { size: 10 } } }
    }
};

const donutOptions = {
    responsive: true,
    maintainAspectRatio: false,
    cutout: '70%',
    plugins: {
        legend: {
            position: 'bottom',
            labels: {
                usePointStyle: true,
                padding: 15,
                font: { size: 11 }
            }
        }
    }
};
</script>

<template>
<AuthenticatedLayout>
    <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Reports</h1>
                <p class="text-sm text-gray-500 mt-0.5">Generate and manage system reports</p>
            </div>
            <button
                @click="showModal = true"
                class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-green-700 hover:bg-green-800 rounded-xl shadow-md shadow-green-900/20 hover:shadow-lg transition-all duration-200 active:scale-95"
            >
                <PlusIcon class="h-4 w-4" />
                Generate Report
            </button>
        </div>

        <!-- Summary Stats -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-8">
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 flex items-center gap-3">
                <div class="h-10 w-10 rounded-xl bg-green-50 flex items-center justify-center flex-shrink-0">
                    <DocumentChartBarIcon class="h-5 w-5 text-green-600" />
                </div>
                <div>
                    <p class="text-xs text-gray-500 font-medium">Total Reports</p>
                    <p class="text-xl font-bold text-gray-900">{{ totalReports }}</p>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 flex items-center gap-3">
                <div class="h-10 w-10 rounded-xl bg-blue-50 flex items-center justify-center flex-shrink-0">
                    <MagnifyingGlassIcon class="h-5 w-5 text-blue-600" />
                </div>
                <div>
                    <p class="text-xs text-gray-500 font-medium">Total Searches</p>
                    <p class="text-xl font-bold text-gray-900">{{ analytics.totalSearches }}</p>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 flex items-center gap-3">
                <div class="h-10 w-10 rounded-xl bg-amber-50 flex items-center justify-center flex-shrink-0">
                    <ChartBarIcon class="h-5 w-5 text-amber-600" />
                </div>
                <div>
                    <p class="text-xs text-gray-500 font-medium">Active Guests</p>
                    <p class="text-xl font-bold text-gray-900">{{ analytics.totalGuests }}</p>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 flex items-center gap-3">
                <div class="h-10 w-10 rounded-xl bg-violet-50 flex items-center justify-center flex-shrink-0">
                    <ClockIcon class="h-5 w-5 text-violet-600" />
                </div>
                <div>
                    <p class="text-xs text-gray-500 font-medium">Facilities</p>
                    <p class="text-xl font-bold text-gray-900">{{ analytics.facilityStats.reduce((a, b) => a + b.count, 0) }}</p>
                </div>
            </div>
        </div>

        <!-- Modern Analytics Section -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Search Trends Chart -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Search Activity</h3>
                        <p class="text-xs text-gray-400">Guest trend for the last 14 days</p>
                    </div>
                </div>
                <div class="h-64">
                    <Bar :data="searchChartData" :options="chartOptions" />
                </div>
            </div>

            <!-- Report Distribution Donut -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                <div class="mb-6">
                    <h3 class="text-sm font-bold text-gray-900">Report Types</h3>
                    <p class="text-xs text-gray-400">Distribution of generated files</p>
                </div>
                <div class="h-64">
                    <Doughnut :data="distributionChartData" :options="donutOptions" />
                </div>
            </div>
        </div>

        <!-- Reports Grid -->
        <div v-if="reports.data?.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            <div
                v-for="report in reports.data"
                :key="report.id"
                class="group bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 overflow-hidden flex flex-col cursor-pointer"
                @click="openReport(report.id)"
            >
                <!-- Card Top Accent -->
                <div :class="['h-1 w-full', getConfig(report.type).bg.replace('bg-', 'bg-').replace('-50', '-400')]"></div>

                <!-- Card Body -->
                <div class="p-5 flex-1">
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <div :class="['h-9 w-9 rounded-xl flex items-center justify-center flex-shrink-0', getConfig(report.type).bg]">
                            <component :is="getTypeIcon(report.type)" :class="['h-5 w-5', getConfig(report.type).icon]" />
                        </div>
                        <span :class="['inline-flex items-center px-2 py-0.5 text-[11px] font-semibold rounded-lg capitalize', getConfig(report.type).badge]">
                            {{ report.type }}
                        </span>
                    </div>

                    <h3 class="text-sm font-semibold text-gray-900 line-clamp-2 mb-2 group-hover:text-green-700 transition-colors">
                        {{ report.title }}
                    </h3>
                    <p class="text-xs text-gray-400 line-clamp-1 mb-4">{{ report.description }}</p>

                    <div class="space-y-1.5">
                        <div v-if="report.period_from" class="flex items-center gap-1.5 text-[11px] text-gray-500">
                            <CalendarIcon class="h-3 w-3 flex-shrink-0 text-gray-400" />
                            <span>{{ formatDate(report.period_from) }} – {{ formatDate(report.period_to) }}</span>
                        </div>
                        <div class="flex items-center gap-1.5 text-[11px] text-gray-400">
                            <ClockIcon class="h-3 w-3 flex-shrink-0" />
                            <span>{{ formatDate(report.created_at) }} {{ formatTime(report.created_at) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Card Footer -->
                <div class="px-4 py-3 bg-gray-50 border-t border-gray-100 flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1 text-[11px] font-medium text-green-700">
                        <CheckBadgeIcon class="h-3.5 w-3.5" />
                        {{ report.status }}
                    </span>
                    <button
                        @click.stop="confirmDelete(report)"
                        class="p-1.5 rounded-lg text-gray-300 hover:text-red-500 hover:bg-red-50 transition-all"
                        title="Delete report"
                    >
                        <TrashIcon class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Empty State -->
        <div v-else class="flex flex-col items-center justify-center py-24 text-center">
            <div class="h-16 w-16 rounded-2xl bg-gray-100 flex items-center justify-center mb-4">
                <DocumentChartBarIcon class="h-8 w-8 text-gray-400" />
            </div>
            <h3 class="text-lg font-semibold text-gray-800 mb-1">No reports yet</h3>
            <p class="text-sm text-gray-400 mb-6 max-w-xs">Generate your first report to start tracking campus & usage insights.</p>
            <button
                @click="showModal = true"
                class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-green-700 hover:bg-green-800 rounded-xl shadow-md transition-all"
            >
                <PlusIcon class="h-4 w-4" />
                Generate Report
            </button>
        </div>
    </div>

    <!-- Generate Modal -->
    <Transition name="modal-fade">
        <div v-if="showModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-end sm:items-center justify-center z-50 p-4" @click.self="showModal = false">
            <Transition name="slide-up">
                <div v-if="showModal" class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden" @click.stop>
                    <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-gray-900">Generate Report</h3>
                            <p class="text-xs text-gray-400 mt-0.5">Select type and date range</p>
                        </div>
                        <button @click="showModal = false" class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-gray-600 transition-all">
                            <XMarkIcon class="w-5 h-5" />
                        </button>
                    </div>

                    <form @submit.prevent="generateReport" class="p-5 space-y-4">
                        <!-- Report Type Cards -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Report Type</label>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    v-for="type in reportTypes" :key="type.value"
                                    type="button"
                                    @click="reportType = type.value"
                                    :class="[
                                        'flex flex-col items-start gap-1.5 p-3 rounded-xl border-2 text-left transition-all duration-200',
                                        reportType === type.value
                                            ? `${getConfig(type.value).border} ${getConfig(type.value).bg}`
                                            : 'border-gray-200 hover:border-gray-300 bg-white'
                                    ]"
                                >
                                    <component :is="type.icon" :class="['h-5 w-5', reportType === type.value ? getConfig(type.value).icon : 'text-gray-400']" />
                                    <span :class="['text-xs font-semibold', reportType === type.value ? getConfig(type.value).text : 'text-gray-600']">{{ type.label }}</span>
                                </button>
                            </div>
                        </div>

                        <!-- Date Range -->
                        <div v-if="reportType !== 'facility'" class="space-y-2">
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider">Date Range</label>
                            <div class="flex gap-2">
                                <input v-model="periodFrom" type="date" class="flex-1 px-3 py-2 border border-gray-200 rounded-xl text-sm focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none transition-all" />
                                <input v-model="periodTo" type="date" class="flex-1 px-3 py-2 border border-gray-200 rounded-xl text-sm focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none transition-all" />
                            </div>
                        </div>

                        <!-- Custom Title -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Title (Optional)</label>
                            <input v-model="customTitle" type="text" placeholder="Custom report title..." class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none transition-all" />
                        </div>

                        <div class="flex gap-2 pt-2">
                            <button type="button" @click="showModal = false" class="flex-1 px-4 py-2.5 text-sm font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-xl transition-all">Cancel</button>
                            <button type="submit" :disabled="isGenerating" class="flex-1 px-4 py-2.5 text-sm font-semibold text-white bg-green-700 hover:bg-green-800 rounded-xl transition-all disabled:opacity-60 flex items-center justify-center gap-2">
                                <ArrowPathIcon v-if="isGenerating" class="h-4 w-4 animate-spin" />
                                {{ isGenerating ? 'Generating...' : 'Generate' }}
                            </button>
                        </div>
                    </form>
                </div>
            </Transition>
        </div>
    </Transition>

    <!-- Delete Modal -->
    <Transition name="modal-fade">
        <div v-if="showDeleteModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50 p-4" @click.self="cancelDelete">
            <Transition name="slide-up">
                <div v-if="showDeleteModal" class="bg-white rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden" @click.stop>
                    <div class="p-6">
                        <div class="h-12 w-12 rounded-2xl bg-red-50 flex items-center justify-center mx-auto mb-4">
                            <ExclamationTriangleIcon class="h-6 w-6 text-red-500" />
                        </div>
                        <h3 class="text-base font-bold text-gray-900 text-center mb-1">Delete Report?</h3>
                        <p class="text-sm text-gray-500 text-center mb-4">This action cannot be undone.</p>
                        <div v-if="reportToDelete" class="bg-gray-50 rounded-xl p-3 mb-4">
                            <p class="text-sm font-medium text-gray-800">{{ reportToDelete.title }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ reportToDelete.description }}</p>
                        </div>
                    </div>
                    <div class="px-6 pb-6 flex gap-2">
                        <button @click="cancelDelete" :disabled="isDeleting" class="flex-1 px-4 py-2.5 text-sm font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-xl transition-all disabled:opacity-50">Cancel</button>
                        <button @click="deleteReport" :disabled="isDeleting" class="flex-1 px-4 py-2.5 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 rounded-xl transition-all disabled:opacity-50 flex items-center justify-center gap-2">
                            <ArrowPathIcon v-if="isDeleting" class="h-4 w-4 animate-spin" />
                            {{ isDeleting ? 'Deleting...' : 'Delete' }}
                        </button>
                    </div>
                </div>
            </Transition>
        </div>
    </Transition>
</AuthenticatedLayout>
</template>

<style scoped>
.modal-fade-enter-active, .modal-fade-leave-active { transition: opacity 0.3s ease; }
.modal-fade-enter-from, .modal-fade-leave-to { opacity: 0; }

.slide-up-enter-active, .slide-up-leave-active { transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.25s ease; }
.slide-up-enter-from, .slide-up-leave-to { transform: translateY(30px) scale(0.97); opacity: 0; }

.line-clamp-1 { display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden; }
.line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
</style>
