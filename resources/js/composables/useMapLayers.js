import { ref } from 'vue'
import axios from 'axios'
import L from 'leaflet'

export function useMapLayers(map) {
    const layers = ref([])
    const layerInstances = ref({})
    const isLoading = ref(false)

    const fetchLayers = async () => {
        try {
            const response = await axios.get('/admin/map-layers')
            layers.value = response.data
            return response.data
        } catch (error) {
            // console.error('Error fetching layers:', error)
            return []
        }
    }

    const fetchActiveLayers = async () => {
        if (!map.value) return
        
        isLoading.value = true
        try {
            const response = await axios.get('/map-layers/active')
            const activeLayers = response.data

            // Remove existing instances that are no longer active or present
            Object.keys(layerInstances.value).forEach(id => {
                if (!activeLayers.find(l => l.id == id)) {
                    map.value.removeLayer(layerInstances.value[id])
                    delete layerInstances.value[id]
                }
            })

            // Add new active layers
            activeLayers.forEach(layer => {
                if (!layerInstances.value[layer.id]) {
                    try {
                        const geojsonData = JSON.parse(layer.geojson_data)
                        const geojsonLayer = L.geoJSON(geojsonData, {
                            style: function (feature) {
                                return {
                                    color: '#3B82F6',
                                    weight: 2,
                                    opacity: 0.8,
                                    fillOpacity: 0.2
                                }
                            },
                            onEachFeature: function (feature, l) {
                                if (feature.properties) {
                                    const popupContent = Object.entries(feature.properties)
                                        .map(([key, value]) => `<strong>${key}:</strong> ${value}`)
                                        .join('<br>')
                                    l.bindPopup(popupContent)
                                }
                            }
                        }).addTo(map.value)
                        
                        layerInstances.value[layer.id] = geojsonLayer
                    } catch (e) {
                        // console.error('Error parsing GeoJSON for layer', layer.name, e)
                    }
                }
            })
        } catch (error) {
            // console.error('Error fetching active layers:', error)
        } finally {
            isLoading.value = false
        }
    }

    const uploadLayer = async (name, file) => {
        const formData = new FormData()
        formData.append('name', name)
        formData.append('file', file)

        const response = await axios.post('/admin/map-layers/upload', formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })
        await fetchLayers()
        await fetchActiveLayers()
        return response.data
    }

    const deleteLayer = async (id) => {
        await axios.delete(`/admin/map-layers/${id}`)
        if (layerInstances.value[id]) {
            map.value.removeLayer(layerInstances.value[id])
            delete layerInstances.value[id]
        }
        await fetchLayers()
    }

    const toggleLayer = async (id) => {
        const response = await axios.patch(`/admin/map-layers/${id}/toggle`)
        await fetchLayers()
        await fetchActiveLayers()
        return response.data
    }

    return {
        layers,
        isLoading,
        fetchLayers,
        fetchActiveLayers,
        uploadLayer,
        deleteLayer,
        toggleLayer
    }
}
