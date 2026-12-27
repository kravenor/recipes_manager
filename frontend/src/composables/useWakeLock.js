import { onBeforeUnmount, onMounted } from "vue"

// Tiene acceso lo schermo finché la vista è aperta (serve HTTPS o localhost)
export const useWakeLock = () => {
  let lock = null
  let isActive = false

  const acquire = async () => {
    if (!isActive || document.visibilityState !== "visible") return
    try {
      lock = await navigator.wakeLock?.request("screen")
      // La vista può essersi chiusa mentre il browser rispondeva
      if (!isActive) lock?.release()
    } catch (err) {
      console.warn("Wake lock not granted:", err)
    }
  }

  onMounted(() => {
    isActive = true
    acquire()
    // Il browser rilascia il blocco quando la scheda va in secondo piano
    document.addEventListener("visibilitychange", acquire)
  })

  onBeforeUnmount(() => {
    isActive = false
    document.removeEventListener("visibilitychange", acquire)
    lock?.release()
  })
}
