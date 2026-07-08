<script setup>
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import { ref, computed, watch } from 'vue';
import {
    XMarkIcon,
    ArrowPathIcon,
    PlusIcon,
    PencilIcon,
    TrashIcon,
    EyeIcon,
    ChevronLeftIcon,
    ChevronRightIcon,
    MagnifyingGlassIcon,
    BuildingOffice2Icon,
    ExclamationTriangleIcon,
    PhotoIcon
} from '@heroicons/vue/24/outline';
import { router } from '@inertiajs/vue3';
import Modal from '../../Components/Modal.vue';
import TextInput from '../../Components/TextInput.vue';
import { useToast } from 'vue-toastification';
import axios from 'axios';

const props = defineProps({
    markers: {
        type: Array,
        default: () => []
    },
    facilities: {
        type: Array,
        default: () => []
    },
    pagination: {
        type: Object,
        default: () => ({ current_page: 1, last_page: 1, total: 0, per_page: 10, from: 1, to: 1 })
    }
});

const toast = useToast();

const searchQuery = ref('');
const statusFilter = ref('all');
const isOpen = ref(false);
const isConfirmationModalOpen = ref(false);

const data = ref({
    name: '',
    category: '',
    department: '',
    floor_number: '',
    description: '',
    hours: '',
    status: 'active',
    marker_id: null
});

const isEditMode = ref(false);
const selectedFacility = ref(null);
const viewModalOpen = ref(false);
const viewedFacility = ref(null);
const isSaving = ref(false);
const isDeleting = ref(false);

// Photo upload states
const selectedPhotos = ref([]);
const photoPreviews = ref([]);
const existingPhotos = ref([]);
const photosToDelete = ref([]);
const isUploadingPhotos = ref(false);
const showAllPhotos = ref(false);
const isDraggingPhotos = ref(false);
// Optimized filtered facilities
const filteredFacilities = computed(() => {
    let filtered = props.facilities;

    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase();
        filtered = filtered.filter(facility => {
            const name = facility.name?.toLowerCase() || '';
            const category = facility.category?.toLowerCase() || '';
            const department = facility.department?.toLowerCase() || '';
            return name.includes(query) || category.includes(query) || department.includes(query);
        });
    }

    if (statusFilter.value && statusFilter.value !== 'all') {
        const filterStatus = statusFilter.value.toLowerCase();
        filtered = filtered.filter(facility =>
            facility.status?.toLowerCase() === filterStatus
        );
    }

    return filtered;
});

// Check if any filters are active
const hasActiveFilters = computed(() => {
    return searchQuery.value || statusFilter.value !== 'all';
});

const loading = ref(false);

const refreshData = () => {
    loading.value = true;
    router.reload({
        preserveState: true,
        onFinish: () => { loading.value = false; }
    });
};

const openAddModal = () => {
    selectedFacility.value = null;
    isEditMode.value = false;
    data.value = {
        name: '',
        category: '',
        department: '',
        description: '',
        hours: '',
        status: 'active',
        marker_id: null
    };
    selectedPhotos.value = [];
    photoPreviews.value = [];
    existingPhotos.value = [];
    photosToDelete.value = [];
    showAllPhotos.value = false;
    isOpen.value = true;
};

const handleEdit = (facility) => {
    selectedFacility.value = facility;
    isEditMode.value = true;
    data.value = {
        name: facility.name,
        category: facility.category,
        department: facility.department,
        description: facility.description,
        floor_number: facility.floor_number,
        hours: facility.hours,
        status: facility.status,
        marker_id: facility.marker_id || null
    };
    selectedPhotos.value = [];
    photoPreviews.value = [];
    existingPhotos.value = facility.photos || [];
    photosToDelete.value = [];
    showAllPhotos.value = false;
    isOpen.value = true;
};

const handleDelete = (facility) => {
    selectedFacility.value = facility;
    isConfirmationModalOpen.value = true;
};

const confirmDelete = async () => {
    if (!selectedFacility.value || isDeleting.value) return;

    isDeleting.value = true;

    try {
        const response = await axios.delete(`/facilities/${selectedFacility.value.id}/destroy`);
        isConfirmationModalOpen.value = false;
        selectedFacility.value = null;
        toast.success(response.data.message || 'Facility deleted successfully!');
        refreshData();
    } catch (error) {
        console.error('Delete error:', error.response?.data);
        toast.error(error.response?.data?.message || 'Failed to delete facility.');
    } finally {
        isDeleting.value = false;
    }
};

const cancelDelete = () => {
    if (isDeleting.value) return;
    isConfirmationModalOpen.value = false;
    selectedFacility.value = null;
};

const handleView = (facility) => {
    viewedFacility.value = facility;
    viewModalOpen.value = true;
};

const closeViewModal = () => {
    viewModalOpen.value = false;
    viewedFacility.value = null;
};

const handlePageChange = (page) => {
    router.get('/facilities', { page }, {
        preserveState: true,
        preserveScroll: true
    });
};

// Photo handling functions - single photo at a time
const handlePhotoSelect = (event) => {
    const file = event.target.files[0];
    if (file && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (e) => {
            photoPreviews.value.push({
                url: e.target.result,
                file: file,
                isNew: true
            });
            selectedPhotos.value.push(file);
        };
        reader.readAsDataURL(file);
    }
    event.target.value = '';
};

const handlePhotoDrop = (event) => {
    event.preventDefault();
    event.stopPropagation();
    isDraggingPhotos.value = false;

    const file = event.dataTransfer.files[0];
    if (file && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (e) => {
            photoPreviews.value.push({
                url: e.target.result,
                file: file,
                isNew: true
            });
            selectedPhotos.value.push(file);
        };
        reader.readAsDataURL(file);
    }
};

const handlePhotoDragOver = (event) => {
    event.preventDefault();
    event.stopPropagation();
    isDraggingPhotos.value = true;
};

const handlePhotoDragLeave = (event) => {
    event.preventDefault();
    event.stopPropagation();
    isDraggingPhotos.value = false;
};

const removeNewPhoto = (index) => {
    photoPreviews.value.splice(index, 1);
    selectedPhotos.value.splice(index, 1);
};

const markExistingPhotoForDeletion = (photoId) => {
    const index = existingPhotos.value.findIndex(p => p.id === photoId);
    if (index !== -1) {
        photosToDelete.value.push(photoId);
        existingPhotos.value.splice(index, 1);
    }
};

const saveFacility = async () => {
    if (isSaving.value) return;

    isSaving.value = true;

    try {
        let facilityId;

        if (isEditMode.value && selectedFacility.value) {
            await axios.put(`/facilities/${selectedFacility.value.id}`, data.value);
            facilityId = selectedFacility.value.id;
            toast.success('Facility updated successfully!');
        } else {
            const response = await axios.post('/facilities', data.value);
            facilityId = response.data.facility.id;
            toast.success('Facility created successfully!');
        }

        // Upload photos if any
        if (selectedPhotos.value.length > 0 && facilityId) {
            isUploadingPhotos.value = true;
            const formData = new FormData();
            selectedPhotos.value.forEach((photo, index) => {
                formData.append(`photos[${index}]`, photo);
            });

            try {
                await axios.post(`/facilities/${facilityId}/photos/bulk`, formData, {
                    headers: { 'Content-Type': 'multipart/form-data' }
                });
                toast.success('Photos uploaded successfully!');
            } catch (photoError) {
                console.error('Photo upload error:', photoError);
                toast.error('Facility saved but some photos failed to upload');
            } finally {
                isUploadingPhotos.value = false;
            }
        }

        // Delete marked photos
        if (photosToDelete.value.length > 0 && facilityId) {
            try {
                await axios.post(`/facilities/${facilityId}/photos/delete`, {
                    photo_ids: photosToDelete.value
                });
            } catch (deleteError) {
                console.error('Photo deletion error:', deleteError);
            }
        }

        isOpen.value = false;
        refreshData();
    } catch (error) {
        console.error('Save errors:', error.response?.data);

        if (error.response?.data?.errors) {
            const errors = error.response.data.errors;
            const firstError = Object.values(errors)[0][0];
            toast.error(firstError);
        } else {
            toast.error(error.response?.data?.message || `Failed to ${isEditMode.value ? 'update' : 'create'} facility.`);
        }
    } finally {
        isSaving.value = false;
    }
};

const closeModal = () => {
    if (isSaving.value) return;
    isOpen.value = false;
    selectedFacility.value = null;
    isEditMode.value = false;
};

const clearFilters = () => {
    searchQuery.value = '';
    statusFilter.value = 'all';
};

const pageNumbers = computed(() => {
    const current = props.pagination.current_page;
    const last = props.pagination.last_page;
    const delta = 2;
    const range = [];
    const rangeWithDots = [];

    for (let i = 1; i <= last; i++) {
        if (i === 1 || i === last || (i >= current - delta && i <= current + delta)) {
            range.push(i);
        }
    }

    let prev = 0;
    for (let i of range) {
        if (prev) {
            if (i - prev === 2) {
                rangeWithDots.push(prev + 1);
            } else if (i - prev !== 1) {
                rangeWithDots.push('...');
            }
        }
        rangeWithDots.push(i);
        prev = i;
    }

    return rangeWithDots;
});
</script>

<template>
<AuthenticatedLayout>
    <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Facilities</h1>
                <p class="text-sm text-gray-500 mt-0.5">Manage campus facilities and locations</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs font-medium text-gray-400 bg-gray-100 px-2.5 py-1 rounded-full">
                    {{ filteredFacilities.length }} {{ filteredFacilities.length === 1 ? 'facility' : 'facilities' }}
                </span>
                <button @click="refreshData" :disabled="loading" type="button" class="p-2 text-gray-400 hover:text-gray-600 hover:bg-gray-100 rounded-xl transition-all">
                    <ArrowPathIcon :class="['h-4 w-4', loading ? 'animate-spin' : '']" />
                </button>
                <button @click="openAddModal" type="button" class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-green-700 hover:bg-green-800 rounded-xl shadow-md shadow-green-900/20 transition-all active:scale-95">
                    <PlusIcon class="h-4 w-4" />
                    <span>Add Facility</span>
                </button>
            </div>
        </div>

        <!-- Filters Bar -->
        <div class="flex flex-col sm:flex-row gap-3 mb-6">
            <div class="relative flex-1 max-w-sm">
                <MagnifyingGlassIcon class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" />
                <input
                    v-model="searchQuery" type="text"
                    placeholder="Search name, category, department..."
                    class="w-full pl-9 pr-8 py-2.5 bg-white border border-gray-200 rounded-xl text-sm focus:border-green-500 focus:ring-2 focus:ring-green-100 outline-none shadow-sm transition-all"
                />
                <button v-if="searchQuery" @click="searchQuery = ''" type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-300 hover:text-gray-600 transition-colors">
                    <XMarkIcon class="w-4 h-4" />
                </button>
            </div>
            <select v-model="statusFilter" class="px-3 py-2.5 bg-white border border-gray-200 rounded-xl text-sm text-gray-600 focus:border-green-500 focus:ring-2 focus:ring-green-100 outline-none shadow-sm transition-all">
                <option value="all">All Status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
            <button v-if="hasActiveFilters" @click="clearFilters" class="px-4 py-2.5 bg-gray-100 text-gray-600 text-sm font-medium hover:bg-gray-200 rounded-xl transition-all">
                Clear Filters
            </button>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="flex flex-col items-center justify-center py-24">
            <ArrowPathIcon class="h-7 w-7 animate-spin text-green-600 mb-3" />
            <p class="text-sm text-gray-400">Loading facilities...</p>
        </div>

        <!-- Empty State -->
        <div v-else-if="filteredFacilities.length === 0" class="flex flex-col items-center justify-center py-24 text-center">
            <div class="h-16 w-16 rounded-2xl bg-gray-50 flex items-center justify-center mb-4 border border-gray-100">
                <BuildingOffice2Icon class="h-8 w-8 text-gray-300" />
            </div>
            <h3 class="text-base font-semibold text-gray-700 mb-1">No facilities found</h3>
            <p class="text-sm text-gray-400 mb-6">Try adjusting your filters or add a new facility.</p>
            <button @click="openAddModal" class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-green-700 hover:bg-green-800 rounded-xl shadow-md transition-all">
                <PlusIcon class="h-4 w-4" /> Add Facility
            </button>
        </div>

        <!-- Card Grid -->
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            <div
                v-for="facility in filteredFacilities" :key="facility.id"
                class="group bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 overflow-hidden flex flex-col cursor-pointer"
                @click="handleView(facility)"
            >
                <!-- Photo Hero -->
                <div class="relative h-36 bg-gradient-to-br from-green-50 to-emerald-100 overflow-hidden flex-shrink-0">
                    <img v-if="facility.photos?.length" :src="facility.photos[0].url" :alt="facility.name"
                        class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105" />
                    <div v-else class="w-full h-full flex flex-col items-center justify-center text-green-300/80">
                        <PhotoIcon class="h-10 w-10 mb-1" />
                        <span class="text-xs font-medium text-green-400">No photos</span>
                    </div>
                    <!-- Photo count badge -->
                    <div v-if="facility.photos?.length > 1" class="absolute top-2 right-2 bg-black/40 backdrop-blur-sm text-white text-[10px] font-bold px-2 py-0.5 rounded-full">
                        +{{ facility.photos.length - 1 }}
                    </div>
                    <!-- Status badge -->
                    <span :class="['absolute bottom-2 left-2 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold tracking-wide',
                        facility.status === 'active' ? 'bg-emerald-500 text-white' : 'bg-gray-500 text-white']">
                        {{ facility.status }}
                    </span>
                </div>

                <!-- Card Body -->
                <div class="p-4 flex-1 flex flex-col">
                    <h3 class="text-sm font-semibold text-gray-900 line-clamp-1 mb-0.5 group-hover:text-green-700 transition-colors">{{ facility.name }}</h3>
                    <p class="text-xs text-green-700 font-medium mb-2">{{ facility.category }}</p>
                    <div class="space-y-1 mb-3 flex-1">
                        <p class="text-xs text-gray-500 flex items-center gap-1.5">
                            <span class="text-gray-300">🏢</span> {{ facility.department || 'N/A' }}
                        </p>
                        <p class="text-xs text-gray-500 flex items-center gap-1.5">
                            <span class="text-gray-300">📍</span> {{ facility.marker?.label || 'No marker set' }}
                        </p>
                        <p v-if="facility.hours" class="text-xs text-gray-400 flex items-center gap-1.5">
                            <span class="text-gray-300">⏰</span> {{ facility.hours }}
                        </p>
                    </div>

                    <!-- Actions -->
                    <div class="flex gap-2 pt-3 border-t border-gray-100">
                        <button @click.stop="handleEdit(facility)" class="flex-1 py-1.5 text-xs font-semibold text-green-700 bg-green-50 hover:bg-green-100 rounded-lg transition-all" type="button">
                            Edit
                        </button>
                        <button @click.stop="handleDelete(facility)" class="flex-1 py-1.5 text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition-all" type="button">
                            Delete
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== QUICK VIEW SIDE DRAWER ===== -->
    <Transition name="drawer-overlay">
        <div v-if="viewModalOpen" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50" @click="closeViewModal"></div>
    </Transition>
    <Transition name="drawer-slide">
        <div v-if="viewModalOpen" class="fixed top-0 right-0 h-full w-full max-w-md bg-white shadow-2xl z-50 flex flex-col overflow-hidden" @click.stop>
            <!-- Drawer Header -->
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 flex-shrink-0">
                <div>
                    <h3 class="text-base font-bold text-gray-900">{{ viewedFacility?.name }}</h3>
                    <p class="text-xs text-green-600 font-medium mt-0.5">{{ viewedFacility?.category }}</p>
                </div>
                <button @click="closeViewModal" type="button" class="p-1.5 rounded-xl hover:bg-gray-100 text-gray-400 hover:text-gray-600 transition-all">
                    <XMarkIcon class="w-5 h-5" />
                </button>
            </div>

            <!-- Drawer Body -->
            <div class="flex-1 overflow-y-auto">
                <!-- Photo gallery -->
                <div v-if="viewedFacility?.photos?.length" class="h-52 overflow-hidden relative bg-gray-100">
                    <img :src="viewedFacility.photos[0].url" :alt="viewedFacility.name" class="w-full h-full object-cover" />
                    <div v-if="viewedFacility.photos.length > 1" class="absolute bottom-3 right-3 flex gap-1.5">
                        <div v-for="(photo, i) in viewedFacility.photos.slice(1, 4)" :key="photo.id" class="h-12 w-12 rounded-lg overflow-hidden border-2 border-white shadow-md">
                            <img :src="photo.url" :alt="'Photo ' + (i+2)" class="w-full h-full object-cover" />
                        </div>
                        <div v-if="viewedFacility.photos.length > 4" class="h-12 w-12 rounded-lg bg-black/50 border-2 border-white flex items-center justify-center">
                            <span class="text-white text-xs font-bold">+{{ viewedFacility.photos.length - 4 }}</span>
                        </div>
                    </div>
                </div>
                <div v-else class="h-36 bg-gradient-to-br from-green-50 to-emerald-100 flex items-center justify-center">
                    <PhotoIcon class="h-10 w-10 text-green-300" />
                </div>

                <div class="p-6 space-y-5">
                    <!-- Status & Hours -->
                    <div class="flex items-center gap-3">
                        <span :class="['inline-flex items-center px-3 py-1 rounded-full text-xs font-bold', viewedFacility?.status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600']">
                            {{ viewedFacility?.status }}
                        </span>
                        <span v-if="viewedFacility?.hours" class="text-xs text-gray-500 bg-gray-50 px-3 py-1 rounded-full">
                            ⏰ {{ viewedFacility.hours }}
                        </span>
                    </div>

                    <!-- Info Grid -->
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Department</p>
                            <p class="text-sm text-gray-800 font-medium">{{ viewedFacility?.department || 'N/A' }}</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-1">Floor</p>
                            <p class="text-sm text-gray-800 font-medium">{{ viewedFacility?.floor_number || 'N/A' }}</p>
                        </div>
                    </div>

                    <!-- Location -->
                    <div v-if="viewedFacility?.marker">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Location</p>
                        <div class="bg-green-50 rounded-xl p-3 border border-green-100">
                            <p class="text-sm font-semibold text-green-800">{{ viewedFacility.marker.label }}</p>
                            <p class="text-xs text-green-600 mt-0.5">{{ viewedFacility.marker.type }}</p>
                            <p class="text-[11px] text-gray-400 mt-1">{{ viewedFacility.marker.latitude }}, {{ viewedFacility.marker.longitude }}</p>
                        </div>
                    </div>

                    <!-- Description -->
                    <div v-if="viewedFacility?.description">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2">Description</p>
                        <p class="text-sm text-gray-600 leading-relaxed">{{ viewedFacility.description }}</p>
                    </div>
                </div>
            </div>

            <!-- Drawer Footer -->
            <div class="flex gap-3 px-6 py-4 border-t border-gray-100 flex-shrink-0">
                <button @click="handleEdit(viewedFacility); closeViewModal()" class="flex-1 py-2.5 text-sm font-semibold text-white bg-green-700 hover:bg-green-800 rounded-xl transition-all">
                    Edit Facility
                </button>
                <button @click="handleDelete(viewedFacility); closeViewModal()" class="py-2.5 px-4 text-sm font-semibold text-red-600 bg-red-50 hover:bg-red-100 rounded-xl transition-all">
                    <TrashIcon class="h-4 w-4" />
                </button>
            </div>
        </div>
    </Transition>

    <!-- ===== DELETE CONFIRMATION MODAL ===== -->
    <Transition name="modal-fade">
        <div v-if="isConfirmationModalOpen" class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50 p-4" @click.self="cancelDelete">
            <Transition name="slide-up">
                <div v-if="isConfirmationModalOpen" class="bg-white rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden">
                    <div class="p-6 text-center">
                        <div class="h-12 w-12 rounded-2xl bg-red-50 flex items-center justify-center mx-auto mb-4">
                            <ExclamationTriangleIcon class="w-6 h-6 text-red-500" />
                        </div>
                        <h3 class="text-base font-bold text-gray-900 mb-1">Delete Facility?</h3>
                        <p class="text-sm text-gray-500 mb-4">
                            Are you sure you want to delete <span class="font-semibold text-gray-800">{{ selectedFacility?.name }}</span>? This cannot be undone.
                        </p>
                        <div class="bg-gray-50 rounded-xl p-3 mb-4 text-left space-y-1.5 text-sm">
                            <div class="flex justify-between"><span class="text-gray-400">Category</span><span class="font-medium text-gray-700">{{ selectedFacility?.category }}</span></div>
                            <div class="flex justify-between"><span class="text-gray-400">Status</span>
                                <span :class="['font-medium text-xs px-2 py-0.5 rounded-full', selectedFacility?.status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600']">{{ selectedFacility?.status }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex gap-2 px-6 pb-6">
                        <button @click="cancelDelete" :disabled="isDeleting" class="flex-1 py-2.5 text-sm font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-xl transition-all disabled:opacity-50">Cancel</button>
                        <button @click="confirmDelete" :disabled="isDeleting" class="flex-1 py-2.5 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 rounded-xl transition-all disabled:opacity-50 flex items-center justify-center gap-2">
                            <ArrowPathIcon v-if="isDeleting" class="w-4 h-4 animate-spin" />
                            {{ isDeleting ? 'Deleting...' : 'Delete' }}
                        </button>
                    </div>
                </div>
            </Transition>
        </div>
    </Transition>

    <!-- ===== ADD / EDIT MODAL ===== -->
    <Transition name="modal-fade">
        <div v-if="isOpen" class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-end sm:items-center justify-center z-50 p-4" @click.self="closeModal">
            <Transition name="slide-up">
                <div v-if="isOpen" class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[92vh] overflow-hidden flex flex-col">
                    <!-- Modal Header -->
                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 flex-shrink-0">
                        <div>
                            <h3 class="text-base font-bold text-gray-900">{{ isEditMode ? 'Edit Facility' : 'Add New Facility' }}</h3>
                            <p class="text-xs text-gray-400 mt-0.5">{{ isEditMode ? 'Update facility information' : 'Fill in the facility details' }}</p>
                        </div>
                        <button @click="closeModal" :disabled="isSaving" type="button" class="p-1.5 rounded-xl hover:bg-gray-100 text-gray-400 hover:text-gray-600 transition-all disabled:opacity-50">
                            <XMarkIcon class="w-5 h-5" />
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <form @submit.prevent="saveFacility" class="overflow-y-auto flex-1">
                        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Name *</label>
                                <TextInput v-model="data.name" type="text" placeholder="Facility name" required
                                    class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:border-green-500 focus:ring-2 focus:ring-green-100 outline-none transition-all" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Category *</label>
                                <TextInput v-model="data.category" type="text" placeholder="e.g. Laboratory, Office" required
                                    class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:border-green-500 focus:ring-2 focus:ring-green-100 outline-none transition-all" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Department *</label>
                                <TextInput v-model="data.department" type="text" placeholder="Department" required
                                    class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:border-green-500 focus:ring-2 focus:ring-green-100 outline-none transition-all" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Floor Number</label>
                                <TextInput v-model="data.floor_number" type="text" placeholder="e.g. 2nd Floor"
                                    class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:border-green-500 focus:ring-2 focus:ring-green-100 outline-none transition-all" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Hours</label>
                                <TextInput v-model="data.hours" type="text" placeholder="9:00 AM – 5:00 PM"
                                    class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:border-green-500 focus:ring-2 focus:ring-green-100 outline-none transition-all" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Status</label>
                                <select v-model="data.status" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:border-green-500 focus:ring-2 focus:ring-green-100 outline-none transition-all">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Map Marker</label>
                                <select v-model="data.marker_id" class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:border-green-500 focus:ring-2 focus:ring-green-100 outline-none transition-all">
                                    <option :value="null">Select a marker</option>
                                    <option v-for="marker in markers" :key="marker.id" :value="marker.id">{{ marker.label }} – {{ marker.type }}</option>
                                </select>
                            </div>

                            <!-- Photo Upload -->
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Photos</label>
                                <div
                                    @drop="handlePhotoDrop" @dragover="handlePhotoDragOver" @dragleave="handlePhotoDragLeave"
                                    :class="['border-2 border-dashed rounded-xl p-6 text-center cursor-pointer transition-all', isDraggingPhotos ? 'border-green-400 bg-green-50' : 'border-gray-200 hover:border-green-300 hover:bg-gray-50']"
                                >
                                    <label class="flex flex-col items-center gap-2 cursor-pointer">
                                        <div class="h-10 w-10 rounded-xl bg-gray-100 flex items-center justify-center">
                                            <PhotoIcon class="w-5 h-5 text-gray-400" />
                                        </div>
                                        <div>
                                            <span class="text-sm font-medium text-gray-600">Drop photos here or </span>
                                            <span class="text-sm font-semibold text-green-600 hover:text-green-800">browse</span>
                                        </div>
                                        <span class="text-xs text-gray-400">PNG, JPG, GIF supported</span>
                                        <input type="file" @change="handlePhotoSelect" accept="image/*" class="hidden" />
                                    </label>
                                </div>

                                <!-- Photo Previews -->
                                <div v-if="photoPreviews.length > 0 || existingPhotos.length > 0" class="mt-3 grid grid-cols-4 gap-2">
                                    <div v-for="(photo, index) in existingPhotos.filter(p => !photosToDelete.includes(p.id))" :key="'e-' + photo.id" class="relative group rounded-xl overflow-hidden aspect-square">
                                        <img :src="photo.url" class="w-full h-full object-cover" />
                                        <button @click="markExistingPhotoForDeletion(photo.id)" type="button"
                                            class="absolute inset-0 bg-black/50 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                            <XMarkIcon class="h-5 w-5 text-white" />
                                        </button>
                                    </div>
                                    <div v-for="(preview, index) in photoPreviews" :key="'p-' + index" class="relative group rounded-xl overflow-hidden aspect-square">
                                        <img :src="preview.url" class="w-full h-full object-cover" />
                                        <div class="absolute top-1 left-1 bg-green-500 text-white text-[9px] font-bold px-1.5 py-0.5 rounded-full">NEW</div>
                                        <button @click="removeNewPhoto(index)" type="button"
                                            class="absolute inset-0 bg-black/50 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                            <XMarkIcon class="h-5 w-5 text-white" />
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Description -->
                            <div class="md:col-span-2">
                                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Description</label>
                                <textarea v-model="data.description" rows="3" placeholder="Format: [Floor Name] • Office 1 • Office 2 ..."
                                    class="w-full px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:border-green-500 focus:ring-2 focus:ring-green-100 outline-none transition-all resize-none"></textarea>
                            </div>
                        </div>
                    </form>

                    <!-- Modal Footer -->
                    <div class="flex gap-3 px-6 py-4 border-t border-gray-100 flex-shrink-0">
                        <button @click="closeModal" :disabled="isSaving" type="button" class="flex-1 py-2.5 text-sm font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-xl transition-all disabled:opacity-50">
                            Cancel
                        </button>
                        <button @click="saveFacility" :disabled="isSaving" type="button" class="flex-1 py-2.5 text-sm font-semibold text-white bg-green-700 hover:bg-green-800 rounded-xl transition-all disabled:opacity-50 flex items-center justify-center gap-2">
                            <ArrowPathIcon v-if="isSaving" class="h-4 w-4 animate-spin" />
                            {{ isSaving ? (isEditMode ? 'Updating...' : 'Creating...') : (isEditMode ? 'Update Facility' : 'Create Facility') }}
                        </button>
                    </div>
                </div>
            </Transition>
        </div>
    </Transition>
</AuthenticatedLayout>
</template>

<style scoped>
.line-clamp-1 { display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden; }

.modal-fade-enter-active, .modal-fade-leave-active { transition: opacity 0.3s ease; }
.modal-fade-enter-from, .modal-fade-leave-to { opacity: 0; }

.slide-up-enter-active, .slide-up-leave-active { transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.25s ease; }
.slide-up-enter-from, .slide-up-leave-to { transform: translateY(30px) scale(0.97); opacity: 0; }

.drawer-overlay-enter-active, .drawer-overlay-leave-active { transition: opacity 0.3s ease; }
.drawer-overlay-enter-from, .drawer-overlay-leave-to { opacity: 0; }

.drawer-slide-enter-active, .drawer-slide-leave-active { transition: transform 0.35s cubic-bezier(0.4, 0, 0.2, 1); }
.drawer-slide-enter-from, .drawer-slide-leave-to { transform: translateX(100%); }
</style>
