import { ref } from 'vue'

export function useVoiceNavigation() {
  const isVoiceEnabled = ref(true)
  const isSpeechSupported = ref(typeof window !== 'undefined' && 'speechSynthesis' in window)
  const voices = ref([])
  const announcedDistances = ref(new Set())
  const hasAnnouncedArrival = ref(false)
  const hasAnnouncedStart = ref(false)

  const loadVoices = () => {
    if (!isSpeechSupported.value) {
      return
    }

    voices.value = window.speechSynthesis.getVoices()

    if (voices.value.length === 0) {
      window.speechSynthesis.onvoiceschanged = () => {
        voices.value = window.speechSynthesis.getVoices()
      }
    }
  }

  if (typeof window !== 'undefined') {
    loadVoices()
  }

  const speak = (text) => {
    if (!text || !isVoiceEnabled.value || !isSpeechSupported.value) {
      return
    }

    // WARNING: Do NOT call window.speechSynthesis.cancel() aggressively here.
    // It causes a known bug on Android WebViews where the TTS engine completely locks up and goes silent.
    if (window.speechSynthesis.speaking) {
      window.speechSynthesis.cancel()
    }

    const utterance = new SpeechSynthesisUtterance(text)
    
    // Crucial for Android WebView: always define a fallback language
    utterance.lang = 'en-US'
    utterance.volume = 1
    utterance.rate = 1
    utterance.pitch = 1

    if (voices.value.length > 0) {
      const preferredVoice = voices.value.find(voice =>
        voice.lang?.startsWith('en-') && (
          voice.name?.includes('Female') ||
          voice.name?.includes('Google') ||
          voice.name?.includes('Samantha')
        )
      )

      if (preferredVoice) {
        utterance.voice = preferredVoice
      }
    }

    // Slight delay can help Android WebView TTS initialize properly after a cancel
    setTimeout(() => {
       window.speechSynthesis.speak(utterance)
    }, 50)
  }

  const announceStart = (distanceText, minutes, arrivalAt, directionText) => {
    if (hasAnnouncedStart.value) {
      return
    }

    hasAnnouncedStart.value = true
    announcedDistances.value.clear()
    hasAnnouncedArrival.value = false

    const cleanDistance = distanceText
      ? distanceText.replace(' m', ' meters').replace(' km', ' kilometers')
      : ''

    let message = 'Navigation started. '

    if (typeof minutes === 'number' && cleanDistance) {
      const timeStr = minutes === 0
        ? 'less than 1 minute'
        : minutes === 1
          ? '1 minute'
          : `${minutes} minutes`

      message += `In ${timeStr} and ${cleanDistance}, you will arrive at your destination. `

      if (arrivalAt) {
        message += `Estimated arrival is ${arrivalAt}. `
      }
    }

    if (directionText) {
      message += directionText.toLowerCase().includes('turn')
        ? `Then ${directionText.toLowerCase()}.`
        : `Head ${directionText}.`
    }

    speak(message.trim())
  }

  const announceArrival = () => {
    if (hasAnnouncedArrival.value) {
      return
    }

    hasAnnouncedArrival.value = true
    speak('You have arrived at your destination.')
  }

  const processGPSUpdate = (distanceToDestination, distanceToNextTurn, nextTurnInstruction) => {
    if (typeof distanceToDestination !== 'number') {
      return
    }

    if (distanceToDestination <= 15) {
      announceArrival()
      return
    }

    if (!nextTurnInstruction?.text || typeof distanceToNextTurn !== 'number') {
      return
    }

    let announceText = null
    const turnKey = nextTurnInstruction.text

    if (distanceToNextTurn <= 5 && !announcedDistances.value.has(`${turnKey}-5`)) {
      announceText = `In 5 meters, ${nextTurnInstruction.text.toLowerCase()}`
      announcedDistances.value.add(`${turnKey}-5`)
    } else if (
      distanceToNextTurn <= 20 &&
      distanceToNextTurn > 5 &&
      !announcedDistances.value.has(`${turnKey}-20`)
    ) {
      announceText = `In 20 meters, ${nextTurnInstruction.text.toLowerCase()}`
      announcedDistances.value.add(`${turnKey}-20`)
    }

    if (announceText) {
      speak(announceText)
    }
  }

  const resetVoiceState = () => {
    hasAnnouncedStart.value = false
    hasAnnouncedArrival.value = false
    announcedDistances.value.clear()

    if (isSpeechSupported.value) {
      window.speechSynthesis.cancel()
    }
  }

  const prepareForRoute = ({ preserveStart = false } = {}) => {
    hasAnnouncedArrival.value = false
    announcedDistances.value.clear()
    hasAnnouncedStart.value = preserveStart

    if (isSpeechSupported.value) {
      window.speechSynthesis.cancel()
    }
  }

  return {
    isVoiceEnabled,
    isSpeechSupported,
    speak,
    announceStart,
    announceArrival,
    processGPSUpdate,
    resetVoiceState,
    prepareForRoute
  }
}
