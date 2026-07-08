<template>
  <div class="ar-navigation-container">

    <!-- ── Loading: Branded full-screen splash ── -->
    <div v-if="isLoading" class="ar-loading">
      <div class="ar-loading-inner">
        <div class="radar-ring radar-ring--1"></div>
        <div class="radar-ring radar-ring--2"></div>
        <div class="radar-ring radar-ring--3"></div>
        <div class="loading-icon-wrap">
          <svg width="36" height="36" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="18" cy="18" r="16" stroke="#3B82F6" stroke-width="1.5" stroke-opacity="0.35"/>
            <path d="M18 7v4M18 25v4M7 18h4M25 18h4" stroke="#3B82F6" stroke-width="2" stroke-linecap="round"/>
            <circle cx="18" cy="18" r="4" fill="#3B82F6"/>
            <circle cx="18" cy="18" r="7" stroke="#60A5FA" stroke-width="1" stroke-opacity="0.5"/>
          </svg>
        </div>
        <p class="loading-title">Initializing AR</p>
        <p class="loading-hint">Allow camera &amp; location access</p>
      </div>
    </div>

    <!-- ── AR Active View ── -->
    <div v-else-if="isARActive" class="ar-view">
      <a-scene
        ref="arScene"
        embedded
        arjs="sourceType: webcam; debugUIEnabled: false; videoTexture: true;"
        vr-mode-ui="enabled: false"
        renderer="logarithmicDepthBuffer: true; alpha: true; antialias: true;"
        style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;"
      >
        <a-camera
          ref="arCamera"
          gps-camera="minDistance: 5; maxDistance: 1000;"
          rotation-reader
        ></a-camera>
      </a-scene>

      <div class="ar-overlay">

        <!-- ── Top Nav Bar ── -->
        <div class="nav-bar">
          <div class="nav-stat">
            <span class="nav-stat-label">Distance</span>
            <div class="nav-stat-value">
              <svg class="nav-icon" viewBox="0 0 16 16" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                <path d="M8 0C5.24 0 3 2.24 3 5c0 3.75 5 11 5 11S13 8.75 13 5C13 2.24 10.76 0 8 0zm0 7.5a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5z"/>
              </svg>
              {{ formattedDistance }}
            </div>
          </div>
          <div class="nav-divider"></div>
          <div class="nav-stat">
            <span class="nav-stat-label">ETA</span>
            <div class="nav-stat-value">
              <svg class="nav-icon" viewBox="0 0 16 16" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                <path d="M8 1a7 7 0 1 0 0 14A7 7 0 0 0 8 1zm0 1.5a5.5 5.5 0 1 1 0 11 5.5 5.5 0 0 1 0-11zm.5 2.5H7v4.25l3.15 1.9.75-1.24-2.4-1.44V5z"/>
              </svg>
              {{ formattedETA }}
            </div>
          </div>
          <div class="nav-divider"></div>
          <div class="nav-stat">
            <span class="nav-stat-label">Heading</span>
            <div class="nav-stat-value">
              <svg class="nav-icon" viewBox="0 0 16 16" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                <path d="M8 1a7 7 0 1 0 0 14A7 7 0 0 0 8 1zm.868 2.275 2.5 6.25a.75.75 0 0 1-.994.994L8 9.344l-2.374.975a.75.75 0 0 1-.994-.994l2.5-6.25a.75.75 0 0 1 1.486.2 .75.75 0 0 1-.75-.75V3.5a.75.75 0 0 1 .75.75.75.75 0 0 1-.75-.75z"/>
              </svg>
              {{ compassDirection }}
            </div>
          </div>
        </div>

        <!-- ── Mini Map ── -->
        <div class="mini-map-container" @click="emit('minimize')">
          <div class="mini-map-glow-ring"></div>
          <div 
            ref="miniMap" 
            class="mini-map"
            :style="{ 
              transform: `rotate(${-userPosition.heading}deg)`,
              transition: 'transform 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94)'
            }"
          ></div>
          <div class="mini-map-expand-hint">
            <svg width="8" height="8" viewBox="0 0 8 8" fill="currentColor">
              <path d="M4 0L8 4H5.5v4h-3V4H0L4 0z"/>
            </svg>
            Expand
          </div>
        </div>

        <!-- ── Bottom Controls ── -->
        <div class="ar-controls">
          <button @click="toggleAR" class="btn-close-ar" id="ar-exit-btn">
            <svg class="btn-icon" viewBox="0 0 20 20" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
              <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
            </svg>
            Exit AR
          </button>
          <button @click="recenterAR" class="btn-recenter" id="ar-recenter-btn">
            <svg class="btn-icon" viewBox="0 0 20 20" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm0-14a6 6 0 100 12A6 6 0 0010 4zm0 2a4 4 0 110 8 4 4 0 010-8zm0 2a2 2 0 100 4 2 2 0 000-4z" clip-rule="evenodd"/>
            </svg>
            Recenter
          </button>
        </div>

      </div>
    </div>

    <!-- ── Error Toast ── -->
    <div v-if="loadError" class="ar-error">
      <div class="ar-error-inner">
        <div class="ar-error-header">
          <svg width="18" height="18" viewBox="0 0 20 20" fill="#FBBF24" xmlns="http://www.w3.org/2000/svg">
            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
          </svg>
          <span>AR Error</span>
        </div>
        <p class="ar-error-msg">{{ loadError }}</p>
        <button @click="handleErrorDismiss" class="btn-dismiss">Dismiss</button>
      </div>
    </div>

  </div>
</template>

<script setup>
import { computed, markRaw, onBeforeUnmount, onMounted, ref, watch, toRaw } from 'vue'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'

const props = defineProps({
  destination: {
    type: Object,
    required: true,
  },
  routePoints: {
    type: Array,
    default: () => [],
  },
  allRoads: {
    type: Object,
    default: () => ({ type: 'FeatureCollection', features: [] }),
  },
})

const emit = defineEmits(['ar-started', 'ar-stopped', 'destination-reached', 'minimize'])

const MIN_ROUTE_SIGN_DISTANCE_METERS = 0 // Show arrows all the way to the user
const GPS_ACCURACY_THRESHOLD_METERS = 45 // Slightly more lenient for poor conditions
const SIGN_SPACING_METERS = 3
const MAX_VISIBLE_AHEAD_DISTANCE_METERS = 800
const MAX_ROUTE_SIGNS = 150
const DESTINATION_PIN_SCALE = 15 // Increased for maximum visibility
const DESTINATION_PIN_POLE_HEIGHT = 0.5
const DESTINATION_PIN_HEAD_RADIUS = 0.55
const DESTINATION_PIN_MAX_VISIBLE_DISTANCE_METERS = 99999
const USER_ACCURACY_CIRCLE_METERS = 12

const isARActive = ref(false)
const arScene = ref(null)
const arCamera = ref(null)
const miniMap = ref(null)
const miniMapInstance = ref(null)
const userMarker = ref(null)
const accuracyCircle = ref(null)
const isLoading = ref(false)
const loadError = ref(null)
const miniMapPolyline = ref(null)

const userPosition = ref({
  lat: 0,
  lng: 0,
  heading: 0,
  accuracy: Infinity,
  speed: 0,
})
const compassDirection = ref('N')

const arrowEntities = ref([])
const breadcrumbEntities = ref([])
const destinationEntities = ref([])
const lastStableHeading = ref(0)

const formatDistanceValue = (distanceMeters) => {
  if (!Number.isFinite(distanceMeters) || distanceMeters <= 0) {
    return '0m'
  }

  if (distanceMeters < 1000) {
    return `${Math.round(distanceMeters)}m`
  }

  return `${(distanceMeters / 1000).toFixed(2)}km`
}

const currentDistance = computed(() => {
  if (!userPosition.value.lat || !userPosition.value.lng) {
    return 0
  }

  return calculateDistance(
    userPosition.value.lat,
    userPosition.value.lng,
    props.destination.lat,
    props.destination.lng,
  )
})

const currentEtaSeconds = computed(() => Math.round(currentDistance.value / 1.4))

const formattedDistance = computed(() => formatDistanceValue(currentDistance.value))

const formattedETA = computed(() => {
  const minutes = Math.floor(currentEtaSeconds.value / 60)
  const seconds = currentEtaSeconds.value % 60
  return `${minutes}:${seconds.toString().padStart(2, '0')}`
})

const buildDenseRoutePoints = (points) => {
  if (!points.length) {
    return []
  }

  // Ensure the destination is part of the path so we interpolate arrows all the way to it
  const targetPoints = [...points]
  const lastPoint = targetPoints[targetPoints.length - 1]
  if (lastPoint.lat !== props.destination.lat || lastPoint.lng !== props.destination.lng) {
    targetPoints.push({
      lat: props.destination.lat,
      lng: props.destination.lng
    })
  }

  const densePoints = [targetPoints[0]]

  for (let i = 1; i < targetPoints.length; i += 1) {
    const previousPoint = targetPoints[i - 1]
    const currentPoint = targetPoints[i]
    const segmentDistance = calculateDistance(
      previousPoint.lat,
      previousPoint.lng,
      currentPoint.lat,
      currentPoint.lng,
    )

    if (segmentDistance <= SIGN_SPACING_METERS) {
      densePoints.push(currentPoint)
      continue
    }

    const steps = Math.max(1, Math.floor(segmentDistance / SIGN_SPACING_METERS))

    for (let step = 1; step <= steps; step += 1) {
      const ratio = step / steps
      densePoints.push({
        lat: previousPoint.lat + (currentPoint.lat - previousPoint.lat) * ratio,
        lng: previousPoint.lng + (currentPoint.lng - previousPoint.lng) * ratio,
      })
    }
  }

  return densePoints
}

const displayedRoutePoints = computed(() => {
  const denseRoutePoints = buildDenseRoutePoints(props.routePoints)

  if (!denseRoutePoints.length) {
    return []
  }

  const sampled = [denseRoutePoints[0]]
  let lastPoint = denseRoutePoints[0]

  for (let i = 1; i < denseRoutePoints.length; i += 1) {
    const point = denseRoutePoints[i]
    const segmentDistance = calculateDistance(
      lastPoint.lat,
      lastPoint.lng,
      point.lat,
      point.lng,
    )

    if (segmentDistance >= SIGN_SPACING_METERS) {
      sampled.push(point)
      lastPoint = point
    }

    if (sampled.length >= MAX_ROUTE_SIGNS) {
      break
    }
  }

  const lastRoutePoint = denseRoutePoints[denseRoutePoints.length - 1]
  // Always ensure the final destination point is included to avoid "path stops short" issues
  if (sampled[sampled.length - 1] !== lastRoutePoint) {
    sampled.push(lastRoutePoint)
  }

  return sampled
})

const normalizeHeading = (heading) => {
  if (!Number.isFinite(heading)) {
    return 0
  }

  return (heading % 360 + 360) % 360
}

const smoothHeading = (heading) => {
  const normalizedHeading = normalizeHeading(heading)
  const previousHeading = lastStableHeading.value

  if (!Number.isFinite(previousHeading)) {
    lastStableHeading.value = normalizedHeading
    return normalizedHeading
  }

  const delta = ((normalizedHeading - previousHeading + 540) % 360) - 180
  const smoothedHeading = normalizeHeading(previousHeading + delta * 0.25)
  lastStableHeading.value = smoothedHeading
  return smoothedHeading
}

const getOrientationHeading = (event) => {
  if (typeof event.webkitCompassHeading === 'number' && Number.isFinite(event.webkitCompassHeading)) {
    return event.webkitCompassHeading
  }

  if (typeof event.alpha === 'number' && Number.isFinite(event.alpha)) {
    return 360 - event.alpha
  }

  return null
}

const getNormalizedHeading = (position) => {
  const gpsHeading = position.coords.heading
  const speed = position.coords.speed ?? 0

  if (Number.isFinite(gpsHeading) && speed > 0.8) {
    return smoothHeading(gpsHeading)
  }

  return lastStableHeading.value
}

const calculateDistance = (lat1, lon1, lat2, lon2) => {
  const earthRadius = 6371e3
  const phi1 = lat1 * Math.PI / 180
  const phi2 = lat2 * Math.PI / 180
  const deltaPhi = (lat2 - lat1) * Math.PI / 180
  const deltaLambda = (lon2 - lon1) * Math.PI / 180

  const a = Math.sin(deltaPhi / 2) * Math.sin(deltaPhi / 2) +
    Math.cos(phi1) * Math.cos(phi2) *
    Math.sin(deltaLambda / 2) * Math.sin(deltaLambda / 2)
  const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a))

  return earthRadius * c
}

const calculateBearing = (lat1, lon1, lat2, lon2) => {
  const phi1 = lat1 * Math.PI / 180
  const phi2 = lat2 * Math.PI / 180
  const deltaLambda = (lon2 - lon1) * Math.PI / 180

  const y = Math.sin(deltaLambda) * Math.cos(phi2)
  const x = Math.cos(phi1) * Math.sin(phi2) -
    Math.sin(phi1) * Math.cos(phi2) * Math.cos(deltaLambda)

  const theta = Math.atan2(y, x)
  return (theta * 180 / Math.PI + 360) % 360
}

const createRoadSign = () => {
  const container = document.createElement('a-entity')

  // signRoot: raised to eye level, gets Y-rotated each frame to aim toward destination
  const signRoot = document.createElement('a-entity')
  signRoot.setAttribute('position', '0 1.15 0')
  signRoot.setAttribute('rotation', '0 0 0')

  // ── Large flat arrowhead ──
  // a-cone defaults pointing +Y. rotation "-90 0 0" tilts it to point toward -Z (forward).
  const arrowHead = document.createElement('a-cone')
  arrowHead.setAttribute('radius-bottom', '0.52')
  arrowHead.setAttribute('radius-top', '0')
  arrowHead.setAttribute('height', '0.65')
  arrowHead.setAttribute('color', '#1E3A8A')
  arrowHead.setAttribute('material', 'shader: flat; opacity: 0.97; transparent: true;')
  arrowHead.setAttribute('rotation', '-90 0 0')   // tips toward -Z (forward in local space)
  arrowHead.setAttribute('position', '0 0 -0.33') // sit at the front

  // Outer glow (slightly larger, translucent) gives a neon halo effect
  const arrowGlow = document.createElement('a-cone')
  arrowGlow.setAttribute('radius-bottom', '0.68')
  arrowGlow.setAttribute('radius-top', '0')
  arrowGlow.setAttribute('height', '0.70')
  arrowGlow.setAttribute('color', '#1E40AF')
  arrowGlow.setAttribute('material', 'shader: flat; opacity: 0.30; transparent: true;')
  arrowGlow.setAttribute('rotation', '-90 0 0')
  arrowGlow.setAttribute('position', '0 0 -0.30')

  // ── Shaft: horizontal box extending backward (+Z) from the head ──
  const shaft = document.createElement('a-box')
  shaft.setAttribute('width', '0.22')
  shaft.setAttribute('height', '0.22')
  shaft.setAttribute('depth', '0.75')
  shaft.setAttribute('color', '#1E3A8A')
  shaft.setAttribute('material', 'shader: flat; opacity: 0.95; transparent: true;')
  shaft.setAttribute('position', '0 0 0.38')  // behind arrowhead

  signRoot.appendChild(arrowGlow)
  signRoot.appendChild(arrowHead)
  signRoot.appendChild(shaft)

  // Gentle vertical bob so it catches the eye
  signRoot.setAttribute('animation', `
    property: position;
    from: 0 1.05 0;
    to: 0 1.3 0;
    dir: alternate;
    dur: 850;
    loop: true;
    easing: easeInOutSine;
  `)

  // ── Ground ring beacon at the waypoint's feet ──
  const groundRing = document.createElement('a-torus')
  groundRing.setAttribute('radius', '0.42')
  groundRing.setAttribute('radius-tubular', '0.04')
  groundRing.setAttribute('color', '#1E3A8A')
  groundRing.setAttribute('material', 'shader: flat; opacity: 0.55; transparent: true;')
  groundRing.setAttribute('rotation', '90 0 0')
  groundRing.setAttribute('position', '0 0.01 0')
  groundRing.setAttribute('animation', `
    property: scale;
    from: 0.65 0.65 0.65;
    to: 1.35 1.35 1.35;
    dir: alternate;
    dur: 850;
    loop: true;
    easing: easeInOutSine;
  `)

  container.appendChild(signRoot)
  container.appendChild(groundRing)

  // root = signRoot (Y-rotated by updateARElements to aim at destination)
  return { container, root: signRoot }
}

const createDestinationPin = () => {
  const container = document.createElement('a-entity')
  
  // Master Pin Entity with unified float animation
  const pinRoot = document.createElement('a-entity')
  pinRoot.setAttribute('position', '0 0 0')
  pinRoot.setAttribute('rotation', '0 0 0')
  pinRoot.setAttribute('scale', `${DESTINATION_PIN_SCALE} ${DESTINATION_PIN_SCALE} ${DESTINATION_PIN_SCALE}`)
  pinRoot.setAttribute('animation', `
    property: position; 
    from: 0 0.1 0; 
    to: 0 0.45 0; 
    dir: alternate; 
    dur: 1400; 
    loop: true; 
    easing: easeInOutSine
  `)

  // Animated ground shadow — shrinks while the pin bobs up (matches HTML design)
  const pinGlow = document.createElement('a-plane')
  pinGlow.setAttribute('width', '1.4')
  pinGlow.setAttribute('height', '0.5')
  pinGlow.setAttribute('color', '#000000')
  pinGlow.setAttribute('material', 'shader: flat; transparent: true; opacity: 0.16; side: double;')
  pinGlow.setAttribute('rotation', '-90 0 0')
  pinGlow.setAttribute('position', '0 0.01 0')
  pinGlow.setAttribute('animation', `
    property: scale;
    from: 0.7 0.7 0.7;
    to: 1.25 1.25 1.25;
    dir: alternate;
    dur: 1400;
    loop: true;
    easing: easeInOutSine
  `)

  const headY = DESTINATION_PIN_POLE_HEIGHT

  // ─── GOOGLE MAPS 4-COLOR SVG PIN (billboard image) ────────────────
  // Exact replica of the SVG in the reference HTML, encoded as data URI
  const svgString = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 220"><path d="M100 10 C60 10,30 40,30 78 C30 95,37 110,48 122 L100 185 L100 10 Z" fill="#4285F4"/><path d="M100 10 C140 10,170 40,170 78 C170 95,163 110,152 122 L100 185 L100 10 Z" fill="#EA4335"/><path d="M48 122 Q60 138,75 152 L100 185 L100 120 Z" fill="#FBBC04"/><path d="M152 122 Q140 138,125 152 L100 185 L100 120 Z" fill="#34A853"/><circle cx="100" cy="78" r="30" fill="white"/><circle cx="91" cy="70" r="9" fill="white" opacity="0.4"/></svg>`
  const encodedSvg = `data:image/svg+xml,${encodeURIComponent(svgString)}`

  const pinImage = document.createElement('a-image')
  pinImage.setAttribute('src', encodedSvg)
  pinImage.setAttribute('width', '1.4')
  pinImage.setAttribute('height', '1.6')
  pinImage.setAttribute('material', 'transparent: true; alphaTest: 0.01; shader: flat; side: double;')
  pinImage.setAttribute('position', `0 ${headY + 0.8} 0`)
  pinImage.setAttribute('look-at', '[gps-camera]')

  // Pulsing red ring below the pin head — beacon effect
  const ring = document.createElement('a-torus')
  ring.setAttribute('radius', '0.35')
  ring.setAttribute('radius-tubular', '0.04')
  ring.setAttribute('color', '#EA4335')
  ring.setAttribute('material', 'shader: flat; opacity: 0.75; transparent: true;')
  ring.setAttribute('position', `0 ${headY * 0.55} 0`)
  ring.setAttribute('rotation', '90 0 0')
  ring.setAttribute('animation', `
    property: scale;
    from: 0.65 0.65 0.65;
    to: 1.35 1.35 1.35;
    dir: alternate;
    dur: 900;
    loop: true;
    easing: easeInOutSine
  `)

  // ─── INFO PANEL ────────────────────────────────────────────────────
  const textContainer = document.createElement('a-entity')
  textContainer.setAttribute('look-at', '[gps-camera]')
  textContainer.setAttribute('position', `0 ${headY + 2.4} 0`)
  
  const textBackground = document.createElement('a-plane')
  textBackground.setAttribute('width', '5.2')
  textBackground.setAttribute('height', '0.85')
  textBackground.setAttribute('color', '#0D1117')
  textBackground.setAttribute('material', 'opacity: 0.92; transparent: true; shader: flat; side: double;')
  textBackground.setAttribute('position', '0 0 -0.05')
  textBackground.setAttribute('class', 'distance-bg')

  // Red top accent line
  const topAccent = document.createElement('a-plane')
  topAccent.setAttribute('width', '5.2')
  topAccent.setAttribute('height', '0.08')
  topAccent.setAttribute('color', '#EA4335')
  topAccent.setAttribute('material', 'shader: flat; opacity: 1;')
  topAccent.setAttribute('position', '0 0.385 -0.04')
  topAccent.setAttribute('class', 'distance-bg')

  // Facility name — centered, no distance text
  const distanceLabel = document.createElement('a-text')
  const facilityName = props.destination?.name || 'Destination'
  distanceLabel.setAttribute('value', facilityName.toUpperCase())
  distanceLabel.setAttribute('color', '#EA4335')
  distanceLabel.setAttribute('align', 'center')
  distanceLabel.setAttribute('width', '10')
  distanceLabel.setAttribute('position', '0 0 0')
  distanceLabel.setAttribute('font', 'kelsonsans')
  distanceLabel.setAttribute('class', 'distance-label')

  textContainer.appendChild(textBackground)
  textContainer.appendChild(topAccent)
  textContainer.appendChild(distanceLabel)

  // Assemble
  pinRoot.appendChild(pinImage)
  pinRoot.appendChild(ring)
  pinRoot.appendChild(textContainer)

  container.appendChild(pinGlow)  // Stays on ground
  container.appendChild(pinRoot)  // Bobs together

  return { container, root: pinRoot, textBackground, distanceLabel, textContainer, topAccent }
}


const startARNavigation = async () => {
  try {
    isLoading.value = true
    loadError.value = null

    await new Promise(resolve => setTimeout(resolve, 300))

    if (!window.AFRAME) {
      throw new Error('A-Frame not ready yet. Please wait a moment and try again.')
    }

    isARActive.value = true
    isLoading.value = false

    // Wait for the next tick to ensure AR overlay is in the DOM
    import('vue').then(({ nextTick }) => {
      nextTick(() => {
        createARElements()
        initializeMiniMap()
        startGPSTracking()

        // If we already have coordinates, sync map and navigation elements immediately
        if (userPosition.value.lat !== 0) {
          updateNavigation()
          updateMiniMap()
        }
      })
    })

    emit('ar-started')
  } catch (error) {
    console.error('Failed to start AR:', error)
    loadError.value = error.message
    isLoading.value = false
  }
}

const toggleAR = () => {
  if (isARActive.value) {
    stopARNavigation()
    return
  }

  startARNavigation()
}

const stopARNavigation = () => {
  isARActive.value = false
  clearARElements()

  if (miniMapInstance.value) {
    miniMapInstance.value.remove()
    miniMapInstance.value = null
  }

  stopGPSTracking()
  emit('ar-stopped')
}

const createARElements = () => {
  if (!arScene.value || !window.AFRAME) {
    console.error('A-Frame scene not ready')
    return
  }

  clearARElements()

  const scene = arScene.value
  const signPoints = displayedRoutePoints.value

  signPoints.forEach((point, index) => {
    const sign = createRoadSign()
    sign.container.setAttribute('gps-entity-place', `latitude: ${point.lat}; longitude: ${point.lng};`)
    scene.appendChild(sign.container)

    arrowEntities.value.push({
      container: markRaw(sign.container),
      root: markRaw(sign.root),
      materialChildren: markRaw(sign.root.querySelectorAll('[material]')),
      point,
      index,
    })

    const breadcrumb = document.createElement('a-entity')
    breadcrumb.setAttribute('gps-entity-place', `latitude: ${point.lat}; longitude: ${point.lng};`)
    breadcrumb.setAttribute('geometry', 'primitive: cylinder; radius: 0.22; height: 0.08;')
    breadcrumb.setAttribute('material', `color: ${index === signPoints.length - 1 ? '#10B981' : '#FBBF24'}; opacity: 0.95; metalness: 0.1; roughness: 0.65;`)
    breadcrumb.setAttribute('position', '0 0.01 0')

    scene.appendChild(breadcrumb)
    breadcrumbEntities.value.push(markRaw(breadcrumb))
  })

  const destinationPin = createDestinationPin()
  destinationPin.container.setAttribute('gps-entity-place', `latitude: ${props.destination.lat}; longitude: ${props.destination.lng};`)
  scene.appendChild(destinationPin.container)
  
  destinationEntities.value.push({
    container: markRaw(destinationPin.container),
    root: markRaw(destinationPin.root),
    textBackground: markRaw(destinationPin.textBackground),
    distanceLabel: markRaw(destinationPin.distanceLabel),
    textContainer: markRaw(destinationPin.textContainer),
    topAccent: markRaw(destinationPin.topAccent),
    materialChildren: markRaw(destinationPin.root.querySelectorAll('[material]')),
  })

  setTimeout(() => {
    updateARElements()
  }, 100)
}

const clearARElements = () => {
  arrowEntities.value.forEach(entity => {
    if (entity.container?.parentNode) {
      entity.container.parentNode.removeChild(entity.container)
    }
  })
  arrowEntities.value = []

  breadcrumbEntities.value.forEach(entity => {
    if (entity.parentNode) {
      entity.parentNode.removeChild(entity)
    }
  })
  breadcrumbEntities.value = []

  destinationEntities.value.forEach(entity => {
    if (entity.container?.parentNode) {
      entity.container.parentNode.removeChild(entity.container)
    }
  })
  destinationEntities.value = []
}

const initializeMiniMap = () => {
  if (!miniMap.value) {
    return
  }

  miniMapInstance.value = L.map(miniMap.value, {
    zoomControl: false,
    attributionControl: false,
    dragging: false,
    scrollWheelZoom: false,
  }).setView([userPosition.value.lat, userPosition.value.lng], 17)

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
  }).addTo(miniMapInstance.value)

  // Add campus roads to minimap
  if (props.allRoads && props.allRoads.features) {
    L.geoJSON(props.allRoads, {
      style: {
        color: '#FF6B6B',
        weight: 3,
        opacity: 0.6,
        dashArray: '5, 5'
      }
    }).addTo(miniMapInstance.value)
  }

  const userIcon = L.divIcon({
    className: 'user-location-marker',
    html: `
      <div class="user-marker-wrap">
        <div class="accuracy-ring"></div>
        <div class="user-dot-outer">
          <div class="user-dot-inner"></div>
        </div>
        <!-- Direction Arrow pointing strictly North relative to map (which rotates) -->
        <div class="user-direction-arrow"></div>
      </div>
    `,
    iconSize: [46, 46],
    iconAnchor: [23, 23],
  })

  userMarker.value = L.marker([userPosition.value.lat, userPosition.value.lng], { icon: userIcon })
    .addTo(miniMapInstance.value)

  accuracyCircle.value = L.circle([userPosition.value.lat, userPosition.value.lng], {
    radius: USER_ACCURACY_CIRCLE_METERS,
    color: '#4DA3FF',
    weight: 1.5,
    fillColor: '#4DA3FF',
    fillOpacity: 0.2,
  }).addTo(miniMapInstance.value)

  const destinationIcon = L.divIcon({
    className: 'destination-marker',
    html: `
      <div style="
        width: 0;
        height: 0;
        border-left: 12px solid transparent;
        border-right: 12px solid transparent;
        border-top: 24px solid #EF4444;
        filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.5));
        position: relative;
        top: -24px;
      "></div>
    `,
    iconSize: [24, 24],
    iconAnchor: [12, 0],
  })

  L.marker([props.destination.lat, props.destination.lng], { icon: destinationIcon })
    .addTo(miniMapInstance.value)
    .bindPopup(props.destination.name)

  if (props.routePoints.length > 0) {
    miniMapPolyline.value = L.polyline(props.routePoints.map(point => [point.lat, point.lng]), {
      color: '#3B82F6',
      weight: 3,
      opacity: 0.7,
    }).addTo(miniMapInstance.value)
  }
}

// Watch for route updates (e.g., when road-following route completes)
watch(() => props.routePoints, (newPoints) => {
  if (miniMapInstance.value && newPoints && newPoints.length > 0) {
    // Update Mini-Map Polyline
    if (miniMapPolyline.value) {
      miniMapInstance.value.removeLayer(miniMapPolyline.value)
    }
    miniMapPolyline.value = L.polyline(newPoints.map(p => [p.lat, p.lng]), {
      color: '#3B82F6',
      weight: 3,
      opacity: 0.7,
    }).addTo(miniMapInstance.value)

    // Also update 3D AR Arrows
    createARElements()
    
    // Zoom to fit if needed
    if (newPoints.length > 1) {
       // Optional: adjust view to show start of route
    }
  }
}, { deep: true })

let watchId = null

const startGPSTracking = () => {
  if (!navigator.geolocation) {
    alert('Geolocation is not supported by your browser')
    return
  }

  watchId = navigator.geolocation.watchPosition(
    (position) => {
      const normalizedHeading = getNormalizedHeading(position)

      userPosition.value = {
        lat: position.coords.latitude,
        lng: position.coords.longitude,
        heading: normalizedHeading,
        accuracy: position.coords.accuracy ?? Infinity,
        speed: position.coords.speed ?? 0,
      }

      updateCompassDirection(normalizedHeading)
      updateNavigation()
      updateMiniMap()
    },
    (error) => {
      // GPS error handled silently
    },
    {
      enableHighAccuracy: true,
      maximumAge: 0,
      timeout: 5000,
    },
  )

  window.addEventListener('deviceorientationabsolute', handleOrientation)
  window.addEventListener('deviceorientation', handleOrientation)
}

const stopGPSTracking = () => {
  if (watchId !== null) {
    navigator.geolocation.clearWatch(watchId)
    watchId = null
  }

  window.removeEventListener('deviceorientationabsolute', handleOrientation)
  window.removeEventListener('deviceorientation', handleOrientation)
}

const handleOrientation = (event) => {
  const heading = getOrientationHeading(event)
  if (heading === null) {
    return
  }

  userPosition.value.heading = smoothHeading(heading)
  updateCompassDirection(userPosition.value.heading)
}

const updateCompassDirection = (heading) => {
  const directions = ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW']
  const index = Math.round(normalizeHeading(heading) / 45) % 8
  compassDirection.value = directions[index]
}

const updateNavigation = () => {
  updateARElements()

  if (currentDistance.value < 10 && userPosition.value.accuracy <= GPS_ACCURACY_THRESHOLD_METERS) {
    emit('destination-reached')
  }
}


const updateARElements = () => {
  // We removed the early return here so that destination pinning and distance updating
  // continue to function even in "AR Explore" mode (when there are no routing arrows).

  arrowEntities.value.forEach((entity, index) => {
    const currentPoint = entity.point
    const nextPoint = index < arrowEntities.value.length - 1
      ? arrowEntities.value[index + 1].point
      : props.destination

    const bearing = calculateBearing(
      currentPoint.lat,
      currentPoint.lng,
      nextPoint.lat,
      nextPoint.lng,
    )

    const distanceFromUser = calculateDistance(
      userPosition.value.lat,
      userPosition.value.lng,
      currentPoint.lat,
      currentPoint.lng,
    )

    // Arrows are always fully visible — no aggressive near-fade that makes path look cut
    const opacity = Math.min(1, Math.max(0, (distanceFromUser - 0) / 5))

    const visible = userPosition.value.accuracy <= GPS_ACCURACY_THRESHOLD_METERS &&
      distanceFromUser >= MIN_ROUTE_SIGN_DISTANCE_METERS &&
      distanceFromUser <= MAX_VISIBLE_AHEAD_DISTANCE_METERS

    entity.container.setAttribute('visible', visible)

    // ── Bearing formula: tip faces approaching user ──
    // Arrow local -Z points toward user (opposite of destination bearing).
    // Shared: cone tip faces user as they approach; shaft tail extends toward destination.
    // Formula: 180 - bearing  (flips arrow so pointed end greets the walker)
    entity.root.setAttribute('rotation', `0 ${180 - bearing} 0`)

    // Apply fading to children using cached nodes for 60fps
    if (entity.materialChildren) {
      entity.materialChildren.forEach(child => {
        const currentMaterial = child.getAttribute('material')
        if (currentMaterial) {
          const newMaterial = currentMaterial
            .replace(/opacity: [0-9.]+;?/, '')
            .replace(/transparent: [a-z]+;?/, '')
          child.setAttribute('material', `${newMaterial} opacity: ${opacity}; transparent: true;`)
        }
      })
    }

    const scaleMultiplier = visible 
      ? (distanceFromUser < 18 ? 1.0 : distanceFromUser < 45 ? 1.4 : 1.8) // Larger arrows
      : 0

    entity.root.setAttribute('scale', `${scaleMultiplier} ${scaleMultiplier} ${scaleMultiplier}`)
  })

  // Update breadcrumb visibility
  breadcrumbEntities.value.forEach((entity) => {
    const isVisible = userPosition.value.accuracy <= GPS_ACCURACY_THRESHOLD_METERS
    entity.setAttribute('visible', isVisible)
    if (!isVisible) {
      entity.setAttribute('scale', '0 0 0')
    } else {
      entity.setAttribute('scale', '1 1 1')
    }
  })

  destinationEntities.value.forEach((entity) => {
    const distanceFromUser = calculateDistance(
      userPosition.value.lat,
      userPosition.value.lng,
      props.destination.lat,
      props.destination.lng,
    )

    const destOpacity = Math.min(1, Math.max(0.2, (distanceFromUser - 1) / 9))
    const textOp = Math.max(0.6, destOpacity)

    const visible = userPosition.value.accuracy <= GPS_ACCURACY_THRESHOLD_METERS &&
      distanceFromUser <= DESTINATION_PIN_MAX_VISIBLE_DISTANCE_METERS

    const destinationScale = visible
      ? (distanceFromUser < 20 ? DESTINATION_PIN_SCALE : distanceFromUser < 80 ? DESTINATION_PIN_SCALE * 1.5 : DESTINATION_PIN_SCALE * 2.5)
      : 0

    entity.container.setAttribute('visible', visible)
    entity.root.setAttribute('rotation', `0 ${normalizeHeading(userPosition.value.heading)} 0`)
    
    // Ensure text container looks toward camera position
    if (entity.textContainer) {
       // Since the root translates/rotates, A-Frame look-at component can sometimes be tricky.
       // We'll let look-at component handle it for now as we added look-at="[gps-camera]".
    }
    
    // Apply fading to destination children using cached nodes for 60fps
    if (entity.materialChildren) {
      entity.materialChildren.forEach(child => {
        const currentMaterial = child.getAttribute('material')
        // Don't fade the distance text elements quite as aggressively as the pin, keep them more readable
        const isDistanceUI = child.classList.contains('distance-bg') || child.classList.contains('distance-label')
        const finalOpacity = isDistanceUI ? Math.max(0.5, destOpacity) : destOpacity

        if (currentMaterial) {
          const newMaterial = currentMaterial
            .replace(/opacity: [0-9.]+;?/, '')
            .replace(/transparent: [a-z]+;?/, '')
          child.setAttribute('material', `${newMaterial} opacity: ${finalOpacity}; transparent: true;`)
        }
      })
    }


    // Sync label opacity safely
    if (entity.distanceLabel) {
       const rawLabelEl = toRaw(entity.distanceLabel)
       if (typeof rawLabelEl.setAttribute === 'function') {
         rawLabelEl.setAttribute('text', 'opacity', textOp)
       }
    }

    entity.root.setAttribute('scale', `${destinationScale} ${destinationScale} ${destinationScale}`)
  })
}

const updateMiniMap = () => {
  if (!miniMapInstance.value || !userPosition.value.lat) {
    return
  }

  const newLatLng = [userPosition.value.lat, userPosition.value.lng]
  const currentCenter = miniMapInstance.value.getCenter()
  
  // Create a 1.5 meter "deadzone" before the map pans to prevent constant micro-shaking
  const mapCenterOffset = calculateDistance(
    currentCenter.lat, 
    currentCenter.lng, 
    userPosition.value.lat, 
    userPosition.value.lng
  )

  if (mapCenterOffset > 1.5) {
    miniMapInstance.value.panTo(newLatLng, { 
      animate: true, 
      duration: 0.35, 
      easeLinearity: 0.25 
    })
  }

  if (userMarker.value) {
    userMarker.value.setLatLng(newLatLng)
  }

  if (accuracyCircle.value) {
    accuracyCircle.value.setLatLng(newLatLng)
  }
}

const recenterAR = () => {
  if (arCamera.value) {
    arCamera.value.setAttribute('rotation', '0 0 0')
  }
}

const handleErrorDismiss = () => {
  loadError.value = null
  emit('ar-stopped')
}

onMounted(() => {
  startARNavigation()
})

onBeforeUnmount(() => {
  stopARNavigation()
})

watch(() => props.routePoints, () => {
  if (isARActive.value) {
    createARElements()
  }
}, { deep: true })

// Reactive minimap update
watch(() => userPosition.value, (newPos) => {
  if (isARActive.value && newPos.lat !== 0) {
    updateMiniMap()
  }
}, { deep: true })
</script>

<style scoped>
/* ─── Base ──────────────────────────────────────────────────── */
.ar-navigation-container {
  width: 100%;
  height: 100%;
  font-family: 'Outfit', 'Inter', system-ui, -apple-system, sans-serif;
}

/* ─── AR View ───────────────────────────────────────────────── */
.ar-view {
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  height: 100dvh;
  z-index: 9999;
  background: #000;
  overflow: hidden;
}

a-scene {
  position: absolute !important;
  top: 0 !important;
  left: 0 !important;
  width: 100% !important;
  height: 100% !important;
  z-index: 1 !important;
}

a-scene canvas {
  position: absolute !important;
  top: 0 !important;
  left: 0 !important;
  width: 100% !important;
  height: 100% !important;
  z-index: 2 !important;
}

a-scene video,
a-scene .a-canvas {
  position: absolute !important;
  top: 0 !important;
  left: 0 !important;
  width: 100% !important;
  height: 100% !important;
  object-fit: cover !important;
  z-index: 1 !important;
}

/* ─── AR Overlay ────────────────────────────────────────────── */
.ar-overlay {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  pointer-events: none;
  z-index: 100;
}

.ar-overlay > * {
  pointer-events: auto;
}

/* ─── Top Nav Bar ────────────────────────────────────────────── */
.nav-bar {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  display: flex;
  align-items: stretch;
  padding-top: max(14px, env(safe-area-inset-top));
  padding-left: 16px;
  padding-right: 16px;
  padding-bottom: 0;
  z-index: 200;
  pointer-events: none;
}

.nav-bar::before {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(
    to bottom,
    rgba(5, 10, 25, 0.82) 0%,
    rgba(5, 10, 25, 0.55) 75%,
    transparent 100%
  );
  backdrop-filter: blur(18px) saturate(1.4);
  -webkit-backdrop-filter: blur(18px) saturate(1.4);
  mask-image: linear-gradient(to bottom, black 70%, transparent 100%);
  pointer-events: none;
}

.nav-stat {
  position: relative;
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 2px;
  padding: 10px 6px 14px;
}

.nav-stat-label {
  font-size: 9px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.12em;
  color: rgba(148, 163, 184, 0.9);
  position: relative;
}

.nav-stat-value {
  display: flex;
  align-items: center;
  gap: 5px;
  font-size: 17px;
  font-weight: 800;
  color: #ffffff;
  letter-spacing: -0.02em;
  font-variant-numeric: tabular-nums;
  position: relative;
  text-shadow: 0 1px 6px rgba(0, 0, 0, 0.5);
}

.nav-icon {
  width: 13px;
  height: 13px;
  color: #60A5FA;
  flex-shrink: 0;
}

.nav-divider {
  width: 1px;
  background: rgba(255, 255, 255, 0.12);
  margin: 14px 0 18px;
  align-self: stretch;
  position: relative;
}

/* ─── Mini Map ───────────────────────────────────────────────── */
.mini-map-container {
  position: absolute;
  bottom: 96px;
  left: 16px;
  width: 120px;
  height: 120px;
  border-radius: 20px;
  overflow: hidden;
  z-index: 1000;
  cursor: pointer;
  pointer-events: auto;
  transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1),
              box-shadow 0.35s ease;
  box-shadow:
    0 0 0 2px rgba(255, 255, 255, 0.18),
    0 0 0 4px rgba(59, 130, 246, 0.2),
    0 16px 40px rgba(0, 0, 0, 0.55);
  animation: slideInLeft 0.45s cubic-bezier(0.34, 1.56, 0.64, 1) both;
}

.mini-map-glow-ring {
  position: absolute;
  inset: -3px;
  border-radius: 23px;
  border: 1.5px solid rgba(59, 130, 246, 0.45);
  pointer-events: none;
  z-index: 5;
  animation: glowPulse 2.5s ease-in-out infinite;
}

@keyframes glowPulse {
  0%, 100% { border-color: rgba(59, 130, 246, 0.35); box-shadow: 0 0 8px rgba(59, 130, 246, 0.2); }
  50%       { border-color: rgba(96, 165, 250, 0.7);  box-shadow: 0 0 16px rgba(59, 130, 246, 0.45); }
}

@keyframes slideInLeft {
  from { opacity: 0; transform: translateX(-28px) scale(0.88); }
  to   { opacity: 1; transform: translateX(0)      scale(1); }
}

.mini-map-container:hover {
  transform: scale(1.06) translateY(-2px);
  box-shadow:
    0 0 0 2px rgba(255, 255, 255, 0.3),
    0 0 0 4px rgba(59, 130, 246, 0.45),
    0 20px 48px rgba(0, 0, 0, 0.65);
}

.mini-map-container:active {
  transform: scale(0.97);
}

.mini-map-expand-hint {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  background: rgba(5, 12, 30, 0.88);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  color: rgba(255, 255, 255, 0.85);
  font-size: 9px;
  font-weight: 700;
  text-align: center;
  padding: 6px 0 7px;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  pointer-events: none;
  z-index: 6;
}

.mini-map {
  position: absolute;
  top: -40%;
  left: -40%;
  width: 180%;
  height: 180%;
  background-color: #f8fafc;
  will-change: transform;
  transform-origin: center center;
}

/* ─── Bottom Controls ────────────────────────────────────────── */
.ar-controls {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  display: flex;
  gap: 10px;
  justify-content: center;
  padding: 14px 20px max(20px, env(safe-area-inset-bottom));
  background: linear-gradient(
    to top,
    rgba(5, 10, 25, 0.75) 0%,
    rgba(5, 10, 25, 0.4) 70%,
    transparent 100%
  );
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  mask-image: linear-gradient(to top, black 60%, transparent 100%);
  z-index: 200;
}

.ar-controls button {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  flex: 1;
  max-width: 180px;
  min-height: 52px;
  border: none;
  border-radius: 999px;
  font-family: 'Outfit', 'Inter', system-ui, -apple-system, sans-serif;
  font-size: 14px;
  font-weight: 700;
  letter-spacing: 0.01em;
  cursor: pointer;
  transition:
    transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1),
    box-shadow 0.25s ease,
    filter 0.2s ease;
  -webkit-tap-highlight-color: transparent;
  user-select: none;
}

.btn-icon {
  width: 16px;
  height: 16px;
  flex-shrink: 0;
}

.btn-close-ar {
  background: linear-gradient(135deg, #EF4444 0%, #DC2626 60%, #B91C1C 100%);
  color: #ffffff;
  box-shadow:
    0 0 0 1px rgba(255, 255, 255, 0.15) inset,
    0 0 18px rgba(239, 68, 68, 0.45),
    0 8px 24px rgba(0, 0, 0, 0.4);
}

.btn-close-ar:hover {
  transform: translateY(-2px) scale(1.03);
  box-shadow:
    0 0 0 1px rgba(255, 255, 255, 0.2) inset,
    0 0 28px rgba(239, 68, 68, 0.65),
    0 12px 32px rgba(0, 0, 0, 0.5);
  filter: brightness(1.08);
}

.btn-close-ar:active {
  transform: scale(0.97);
}

.btn-recenter {
  background: rgba(15, 23, 42, 0.72);
  color: #ffffff;
  border: 1.5px solid rgba(255, 255, 255, 0.22);
  box-shadow:
    0 0 0 1px rgba(255, 255, 255, 0.06) inset,
    0 8px 24px rgba(0, 0, 0, 0.35);
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
}

.btn-recenter:hover {
  transform: translateY(-2px) scale(1.03);
  background: rgba(30, 41, 59, 0.85);
  border-color: rgba(255, 255, 255, 0.4);
  box-shadow:
    0 0 0 1px rgba(255, 255, 255, 0.12) inset,
    0 0 18px rgba(96, 165, 250, 0.2),
    0 12px 32px rgba(0, 0, 0, 0.45);
}

.btn-recenter:active {
  transform: scale(0.97);
}

/* ─── Leaflet: User Marker ───────────────────────────────────── */
:deep(.user-marker-wrap) {
  position: relative;
  width: 46px;
  height: 46px;
}

:deep(.accuracy-ring) {
  position: absolute;
  inset: 4px;
  border-radius: 999px;
  background: rgba(77, 163, 255, 0.22);
  border: 1.5px solid rgba(77, 163, 255, 0.4);
}

:deep(.user-dot-outer) {
  position: absolute;
  top: 50%;
  left: 50%;
  width: 20px;
  height: 20px;
  transform: translate(-50%, -50%);
  border-radius: 999px;
  background: #ffffff;
  box-shadow: 0 2px 8px rgba(37, 99, 235, 0.3);
}

:deep(.user-dot-inner) {
  position: absolute;
  top: 50%;
  left: 50%;
  width: 14px;
  height: 14px;
  transform: translate(-50%, -50%);
  border-radius: 999px;
  background: #2196f3;
  box-shadow: 0 0 0 0 rgba(33, 150, 243, 0.45);
  animation: pulse 2s infinite;
}

:deep(.user-direction-arrow) {
  position: absolute;
  top: -8px;
  left: 50%;
  transform: translateX(-50%);
  width: 0;
  height: 0;
  border-left: 8px solid transparent;
  border-right: 8px solid transparent;
  border-bottom: 12px solid #2563eb;
  z-index: 10;
  filter: drop-shadow(0 -2px 2px rgba(37, 99, 235, 0.4));
}

@keyframes pulse {
  0% {
    box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.7);
  }
  70% {
    box-shadow: 0 0 0 10px rgba(59, 130, 246, 0);
  }
  100% {
    box-shadow: 0 0 0 0 rgba(59, 130, 246, 0);
  }
}

:deep(.destination-marker) {
  background: transparent !important;
  border: none !important;
}

/* ─── Responsive ─────────────────────────────────────────────── */
@media (max-width: 640px) {
  .mini-map-container {
    width: 104px;
    height: 104px;
    bottom: 88px;
    left: 12px;
  }

  .nav-stat-value {
    font-size: 15px;
  }

  .nav-stat-label {
    font-size: 8px;
  }

  .ar-controls {
    gap: 8px;
    padding-left: 14px;
    padding-right: 14px;
  }

  .ar-controls button {
    font-size: 13px;
    min-height: 48px;
  }
}

@media (max-width: 375px) {
  .mini-map-container {
    width: 88px;
    height: 88px;
    bottom: 82px;
    left: 10px;
  }

  .nav-stat-value {
    font-size: 14px;
  }

  .nav-stat-label {
    display: none;
  }

  .ar-controls button {
    font-size: 12px;
    min-height: 46px;
  }
}

@media (max-height: 500px) and (orientation: landscape) {
  .mini-map-container {
    width: 76px;
    height: 76px;
    bottom: 8px;
    left: 10px;
  }

  .nav-stat {
    padding: 6px 4px 10px;
  }

  .nav-stat-value {
    font-size: 14px;
  }

  .nav-stat-label {
    display: none;
  }

  .ar-controls {
    padding-top: 10px;
    padding-bottom: max(10px, env(safe-area-inset-bottom));
  }

  .ar-controls button {
    min-height: 42px;
    font-size: 12px;
  }
}

/* ─── Loading Screen ─────────────────────────────────────────── */
.ar-loading {
  position: fixed;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: radial-gradient(
    ellipse at center,
    rgba(10, 18, 40, 0.98) 0%,
    rgba(3, 7, 18, 1) 100%
  );
  z-index: 10000;
}

.ar-loading-inner {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
}

.radar-ring {
  position: absolute;
  top: 50%;
  left: 50%;
  border-radius: 50%;
  border: 1.5px solid rgba(59, 130, 246, 0.5);
  transform: translate(-50%, -50%) scale(0);
  animation: radarPulse 2.4s ease-out infinite;
  pointer-events: none;
}

.radar-ring--1 {
  width: 80px;
  height: 80px;
  animation-delay: 0s;
}

.radar-ring--2 {
  width: 130px;
  height: 130px;
  animation-delay: 0.6s;
  border-color: rgba(59, 130, 246, 0.3);
}

.radar-ring--3 {
  width: 180px;
  height: 180px;
  animation-delay: 1.2s;
  border-color: rgba(59, 130, 246, 0.15);
}

@keyframes radarPulse {
  0%   { transform: translate(-50%, -50%) scale(0.3); opacity: 1; }
  80%  { opacity: 0.2; }
  100% { transform: translate(-50%, -50%) scale(1);   opacity: 0; }
}

.loading-icon-wrap {
  width: 72px;
  height: 72px;
  border-radius: 20px;
  background: rgba(15, 30, 60, 0.85);
  border: 1px solid rgba(59, 130, 246, 0.3);
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow:
    0 0 0 1px rgba(255,255,255,0.04) inset,
    0 0 28px rgba(59, 130, 246, 0.2);
  margin-bottom: 6px;
  animation: iconFloat 3s ease-in-out infinite;
}

@keyframes iconFloat {
  0%, 100% { transform: translateY(0);    }
  50%       { transform: translateY(-6px); }
}

.loading-title {
  font-size: 17px;
  font-weight: 700;
  color: #f8fafc;
  margin: 0;
  letter-spacing: -0.01em;
  animation: fadeInUp 0.5s ease both;
}

.loading-hint {
  font-size: 12px;
  font-weight: 400;
  color: rgba(148, 163, 184, 0.75);
  margin: 0;
  animation: fadeInUp 0.5s 0.1s ease both;
}

@keyframes fadeInUp {
  from { opacity: 0; transform: translateY(8px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* ─── Error Toast ────────────────────────────────────────────── */
.ar-error {
  position: fixed;
  bottom: max(24px, env(safe-area-inset-bottom));
  left: 50%;
  transform: translateX(-50%);
  width: min(92vw, 380px);
  z-index: 10001;
  animation: slideUp 0.4s cubic-bezier(0.34, 1.56, 0.64, 1) both;
}

@keyframes slideUp {
  from { opacity: 0; transform: translateX(-50%) translateY(24px) scale(0.95); }
  to   { opacity: 1; transform: translateX(-50%) translateY(0)     scale(1); }
}

.ar-error-inner {
  background: rgba(10, 15, 30, 0.94);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-left: 3px solid #EF4444;
  border-radius: 16px;
  padding: 16px 18px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(239,68,68,0.15);
}

.ar-error-header {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 8px;
}

.ar-error-header span {
  font-size: 13px;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #FBBF24;
}

.ar-error-msg {
  font-size: 13px;
  color: rgba(226, 232, 240, 0.85);
  margin: 0 0 14px;
  line-height: 1.5;
}

.btn-dismiss {
  display: block;
  width: 100%;
  background: rgba(239, 68, 68, 0.15);
  color: #FCA5A5;
  border: 1px solid rgba(239, 68, 68, 0.3);
  padding: 9px 16px;
  border-radius: 10px;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
  transition: background 0.2s ease, color 0.2s ease;
  font-family: inherit;
}

.btn-dismiss:hover {
  background: rgba(239, 68, 68, 0.28);
  color: #ffffff;
}

/* ─── Legacy warning (kept for safety) ──────────────────────── */
.ar-road-warning {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  width: 85%;
  max-width: 320px;
  background: rgba(17, 24, 39, 0.95);
  backdrop-filter: blur(12px);
  border: 1px solid rgba(255, 255, 255, 0.2);
  border-radius: 24px;
  padding: 24px;
  text-align: center;
  color: white;
  z-index: 500;
  box-shadow: 0 20px 40px rgba(0, 0, 0, 0.6);
  pointer-events: auto;
  animation: fadeIn 0.3s ease-out;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translate(-50%, -45%); }
  to   { opacity: 1; transform: translate(-50%, -50%); }
}

.warning-content {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
}

.warning-icon {
  font-size: 40px;
  margin-bottom: 4px;
}

.ar-road-warning h3 {
  font-size: 18px;
  font-weight: 700;
  margin: 0;
  color: #FBBF24;
}

.ar-road-warning p {
  font-size: 14px;
  opacity: 0.8;
  margin: 0;
  line-height: 1.5;
}

.distance-badge {
  display: inline-block;
  background: rgba(255, 255, 255, 0.1);
  padding: 6px 16px;
  border-radius: 99px;
  font-size: 13px;
  font-weight: 600;
  margin-top: 8px;
  color: #FBBF24;
}
</style>
