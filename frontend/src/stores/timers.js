import { defineStore } from "pinia"
import { loadJson, saveJson } from "@/lib/storage.js"

const STORAGE_KEY = "ricette.timers"
const BEEP_INTERVAL_MS = 2000

let ticker = null
let audio = null
let lastBeepAt = 0

// Il browser permette il suono solo dopo un gesto dell'utente: l'avvio del timer lo è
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
      this.timers.push({ id: crypto.randomUUID?.() ?? `${this.now}-${this.timers.length}`, label, endsAt: this.now + seconds * 1000 })
      this.persist()
      this.resume()
    },
    stop(id) {
      this.timers = this.timers.filter((timer) => timer.id !== id)
      this.persist()
    },
    persist() {
      saveJson(STORAGE_KEY, this.timers)
    },
    resume() {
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
      if (hasExpired && this.now - lastBeepAt >= BEEP_INTERVAL_MS) {
        lastBeepAt = this.now
        beep()
      }
    },
  },
})
