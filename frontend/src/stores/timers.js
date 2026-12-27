import { defineStore } from "pinia"
import { loadJson, onStoredChange, saveJson } from "@/lib/storage.js"

const STORAGE_KEY = "ricette.timers"
const ALARM_INTERVAL_MS = 2000

let ticker = null
let audio = null
let lastAlarmAt = 0

// Il browser permette il suono solo dopo un tocco dell'utente
const unlockAudio = () => {
  audio ??= window.AudioContext ? new AudioContext() : null
  audio?.resume()
}

const beep = () => {
  if (audio?.state !== "running") return
  for (const delay of [0, 0.25, 0.5]) {
    const oscillator = audio.createOscillator()
    const volume = audio.createGain()
    oscillator.frequency.value = 880
    volume.gain.value = 0.2
    oscillator.connect(volume).connect(audio.destination)
    oscillator.start(audio.currentTime + delay)
    oscillator.stop(audio.currentTime + delay + 0.15)
  }
}

const createId = () => `${Date.now()}-${Math.random().toString(36).slice(2)}`

export const useTimersStore = defineStore("timers", {
  // Si salva l'ora di fine, non i secondi rimasti: il conto resta giusto anche dopo un ricaricamento
  state: () => ({ timers: loadJson(STORAGE_KEY, []), now: Date.now() }),
  getters: {
    running: (state) =>
      state.timers.map((timer) => ({
        ...timer,
        remaining: Math.max(0, Math.ceil((timer.endsAt - state.now) / 1000)),
      })),
  },
  actions: {
    start(label, seconds) {
      unlockAudio()
      this.now = Date.now()
      this.update((timers) => {
        // Un doppio tocco sulla stessa durata non deve creare due timer uguali
        const isRunning = timers.some((timer) => timer.label === label && timer.endsAt > this.now)
        return isRunning ? timers : [...timers, { id: createId(), label, endsAt: this.now + seconds * 1000 }]
      })
      this.runTicker()
    },
    stop(id) {
      this.update((timers) => timers.filter((timer) => timer.id !== id))
    },
    update(change) {
      this.timers = change(loadJson(STORAGE_KEY, this.timers))
      saveJson(STORAGE_KEY, this.timers)
    },
    // Dopo un ricaricamento riprende i timer salvati; il suono si sblocca al primo tocco
    resume() {
      this.runTicker()
      document.addEventListener("pointerdown", () => {
        if (this.timers.length) unlockAudio()
      })
      onStoredChange(STORAGE_KEY, () => {
        this.timers = loadJson(STORAGE_KEY, [])
        this.runTicker()
      })
    },
    runTicker() {
      if (!ticker && this.timers.length) ticker = setInterval(() => this.tick(), 500)
    },
    tick() {
      this.now = Date.now()
      if (!this.timers.length) {
        clearInterval(ticker)
        ticker = null
        return
      }
      const hasExpired = this.timers.some((timer) => timer.endsAt <= this.now)
      if (hasExpired && this.now - lastAlarmAt >= ALARM_INTERVAL_MS) {
        lastAlarmAt = this.now
        beep()
        navigator.vibrate?.([200, 100, 200])
      }
    },
  },
})
