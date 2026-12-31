// Ogni ricetta senza foto ha la sua maiolica: stesso titolo, stessa piastrella.
const PALETTES = [
  { ground: "#f4f6fb", main: "#1c3f94", accent: "#f2b91d" },
  { ground: "#1c3f94", main: "#f4f6fb", accent: "#f2b91d" },
  { ground: "#fff3c9", main: "#1c3f94", accent: "#c93a24" },
  { ground: "#e3efe4", main: "#2c6b45", accent: "#f2b91d" },
  { ground: "#f4f6fb", main: "#2c6b45", accent: "#c93a24" },
  { ground: "#f2b91d", main: "#1c3f94", accent: "#f4f6fb" },
]
const PETAL_COUNTS = [4, 6, 8, 12]
const PETAL_SHAPES = [
  "M0 0 C5 -5 5 -13 0 -17 C-5 -13 -5 -5 0 0Z",
  "M0 -3 L4 -10 L0 -17 L-4 -10Z",
  "M0 0 C7 -6 4 -15 0 -13 C-4 -15 -7 -6 0 0Z",
]
const CORNER_SHAPES = [
  "M0 0 H13 A13 13 0 0 1 0 13Z",
  "M0 0 H15 C8 4 4 8 0 15Z",
  "M0 5 V0 H5 L14 14Z",
]

const hashText = (text) => {
  let hash = 2166136261
  for (const char of text) hash = Math.imul(hash ^ char.codePointAt(0), 16777619)
  return (hash ^ (hash >>> 15)) >>> 0
}

export const createTile = (title) => {
  let hash = hashText(title)
  const pick = (options) => {
    const option = options[hash % options.length]
    hash = Math.floor(hash / options.length)
    return option
  }
  const petals = pick(PETAL_COUNTS)
  return {
    ...pick(PALETTES),
    petal: pick(PETAL_SHAPES),
    corner: pick(CORNER_SHAPES),
    hasRing: pick([true, false]),
    angles: Array.from({ length: petals }, (_, index) => (360 / petals) * index),
  }
}
