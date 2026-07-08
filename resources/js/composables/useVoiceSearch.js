import { ref } from 'vue'

export function useVoiceSearch() {
  const isListening = ref(false)
  const isSupported = ref(false)
  const recognition = ref(null)

  const initSpeech = () => {
    if (typeof window === 'undefined') {
      return false
    }

    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition

    if (!SpeechRecognition) {
      isSupported.value = false
      return false
    }

    recognition.value = new SpeechRecognition()
    recognition.value.lang = 'fil-PH'
    recognition.value.interimResults = false
    recognition.value.maxAlternatives = 1
    isSupported.value = true
    return true
  }

  const processTranscript = (text) => {
    const prefixes = [
      'mag navigate sa',
      'iadto ko sa',
      'navigate to',
      'go to',
      'iadto ko',
      'e adto ko sa'
    ]

    let result = text.trim().toLowerCase()

    for (const prefix of prefixes) {
      if (result.startsWith(prefix)) {
        result = result.substring(prefix.length).trim()
        break
      }
    }

    return result
  }

  const startListening = (onResult, onError) => {
    if (!recognition.value && !initSpeech()) {
      onError?.(new Error('Speech recognition is not supported in this browser.'))
      return false
    }

    if (!recognition.value) {
      return false
    }

    recognition.value.onstart = () => {
      isListening.value = true
    }

    recognition.value.onresult = (event) => {
      const transcript = event.results?.[0]?.[0]?.transcript?.toLowerCase?.() ?? ''
      const cleaned = processTranscript(transcript)
      onResult?.(cleaned, transcript)
    }

    recognition.value.onerror = (event) => {
      isListening.value = false
      onError?.(event)
    }

    recognition.value.onend = () => {
      isListening.value = false
    }

    recognition.value.start()
    return true
  }

  const stopListening = () => {
    if (recognition.value && isListening.value) {
      recognition.value.stop()
    }
    isListening.value = false
  }

  return {
    isListening,
    isSupported,
    startListening,
    stopListening,
    processTranscript
  }
}
