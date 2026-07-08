<script setup>
import { Head } from '@inertiajs/vue3';
import GuestMapV2 from '../../Components/map/GuestMapV2.vue';


const props = defineProps({
  facilities: {
    type: Array,
    default: () => []
  },
  notes: {
    type: Array,
    default: () => []
  },
  polygons: {
    type: Array,
    default: () => []
  }
});

</script>

<template>
  <div>
    <div class="w-full h-screen overflow-hidden">
      <GuestMapV2 :facilities="facilities" :notes="notes" :polygons="polygons" />
    </div>
  </div>
</template>
