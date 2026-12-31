import assert from "node:assert/strict"
import { test } from "node:test"
import { formatCountdown, formatDose, formatMinutes, parseQuantity, quantityToText } from "../src/lib/format.js"
import { findDurations, splitSteps } from "../src/lib/instructions.js"
import { addIngredients, formatItemDose, groupByCategory, toPlainText } from "../src/lib/shoppingList.js"
import { createTile } from "../src/lib/tile.js"

const secondsIn = (text) => findDurations(text).flatMap((segment) => segment.seconds ?? [])

test("steps are split on blank lines, keeping line breaks inside a step", () => {
  assert.deepEqual(splitSteps("Bolli l'acqua.\nSala.\r\n\r\nButta la pasta."), ["Bolli l'acqua.\nSala.", "Butta la pasta."])
})

test("numbered lines become steps without their number", () => {
  assert.deepEqual(splitSteps("1. Trita\nfinemente\n2) Cuoci\n\nServi"), ["Trita\nfinemente", "Cuoci", "Servi"])
})

test("without blank lines every line is a step, and decimals are not list numbers", () => {
  assert.deepEqual(splitSteps("- Impasta\n1.5 kg di farina"), ["Impasta", "1.5 kg di farina"])
  assert.deepEqual(splitSteps(null), [])
})

test("durations are recognised in the forms used by Italian recipes", () => {
  assert.deepEqual(secondsIn("Cuoci 10 minuti, poi 30 sec e ancora 2 ore"), [600, 30, 7200])
  assert.deepEqual(secondsIn("per 9-10 minuti"), [540])
  assert.deepEqual(secondsIn("1 ora e 30 minuti"), [5400])
  assert.deepEqual(secondsIn("2 ore e mezza"), [9000])
  assert.deepEqual(secondsIn("1,5 ore"), [5400])
  assert.deepEqual(secondsIn("mezz'ora o un’ora e mezza"), [1800, 5400])
})

test("text that only resembles a duration is left alone", () => {
  assert.deepEqual(secondsIn("Aggiungi 2 orate, 3 minestre e 0 minuti di attesa. Allora servi."), [])
})

test("duration segments rebuild the original text", () => {
  const text = "Rosola 8 minuti, poi copri."
  assert.equal(findDurations(text).map((segment) => segment.text).join(""), text)
})

test("doses are scaled and written the Italian way", () => {
  assert.equal(formatDose({ quantity: "320.00", unit: "g" }, 0.5), "160 g")
  assert.equal(formatDose({ quantity: 1, unit: "cucchiaio" }, 1.5), "1½ cucchiai")
  assert.equal(formatDose({ quantity: 2, unit: "cucchiai" }, 0.5), "1 cucchiaio")
  assert.equal(formatDose({ quantity: "0.33", unit: "tazza" }), "⅓ tazza")
  assert.equal(formatDose({ quantity: 1, unit: "l" }, 0.5), "0,5 l")
  assert.equal(formatDose({ quantity: null, unit: "q.b." }, 3), "q.b.")
  assert.equal(formatDose({ quantity: null, unit: null }), "")
})

test("times are readable", () => {
  assert.equal(formatMinutes(45), "45 min")
  assert.equal(formatMinutes(210), "3 h 30 min")
  assert.equal(formatCountdown(65), "01:05")
  assert.equal(formatCountdown(3605), "1:00:05")
})

test("quantities are read as people write them", () => {
  const readings = { "1/2": 0.5, "1 1/2": 1.5, "½": 0.5, "2¼": 2.25, "1,5": 1.5, "1.5": 1.5, "1.500": 1500, " 200 ": 200 }
  for (const [text, value] of Object.entries(readings)) assert.equal(parseQuantity(text), value, text)
  assert.equal(parseQuantity(""), null)
  for (const text of ["200 g", "2-3", "1/0", "poco", "-1"]) assert.ok(Number.isNaN(parseQuantity(text)), text)
  assert.equal(quantityToText("1.50"), "1,5")
  assert.equal(quantityToText(null), "")
})

test("a single long paragraph is split into sentences, keeping short ones together", () => {
  const paragraph = `${"Impasta la farina con l'acqua ".repeat(5)}per 10 min. Sala. ${"Lascia lievitare in una ciotola ".repeat(4)}coperta.`
  assert.equal(splitSteps(paragraph).length, 2)
  assert.match(splitSteps(paragraph)[0], /Sala\.$/)
  assert.equal(splitSteps("Mescola tutto. Servi subito in tavola con pane.").length, 1)
})

test("section titles introduce the following step", () => {
  assert.deepEqual(splitSteps("Per la crema:\n\nMonta i tuorli.\n\nServi."), ["Per la crema:\nMonta i tuorli.", "Servi."])
})

test("less common durations are recognised too", () => {
  const readings = {
    "un quarto d'ora": 900, "tre quarti d’ora": 2700, mezzora: 1800, "un minuto": 60, "dieci minuti": 600,
    "1h30": 5400, "1 h 30 min": 5400, "1 ora, 30 minuti": 5400, "1 ora e un quarto": 4500, "40'": 2400,
    "da 10 a 12 minuti": 600, "10 o 12 minuti": 600, "tra 20 e 25 minuti": 1200, "due ore": 7200,
  }
  for (const [text, seconds] of Object.entries(readings)) assert.deepEqual(secondsIn(`Cuoci ${text}.`), [seconds], text)
})

test("compatible units are summed and shown in the most readable one", () => {
  const items = addIngredients([], [
    { name: "farina", quantity: 500, unit: "g" }, { name: "farina", quantity: 1, unit: "kg" },
    { name: "olio", quantity: 1, unit: "cucchiaio" }, { name: "olio", quantity: 2, unit: "cucchiai" },
  ])
  assert.deepEqual(items.map(formatItemDose), ["1,5 kg", "3 cucchiai"])
})

test("shopping list sums equal ingredients only within the same unit", () => {
  const items = addIngredients([], [
    { name: "Farina", quantity: "200.00", unit: "g" },
    { name: "farina", quantity: 100, unit: "g" },
    { name: "farina", quantity: 1, unit: "cucchiaio" },
  ], 2)
  assert.deepEqual(items.map(({ quantity, unit }) => [quantity, unit]), [[600, "g"], [2, "cucchiaio"]])
})

test("adding an item already bought asks only for the new quantity", () => {
  const bought = addIngredients([], [{ name: "uova", quantity: 6 }]).map((item) => ({ ...item, checked: true }))
  const [eggs] = addIngredients(bought, [{ name: "uova", quantity: 2 }])
  assert.equal(eggs.quantity, 2)
  assert.equal(eggs.checked, false)
})

test("shopping list groups by category with uncategorised items last", () => {
  const items = addIngredients([], [{ name: "sale" }, { name: "zucca", category: "verdura" }, { name: "aglio", category: "verdura" }])
  assert.deepEqual(groupByCategory(items).map((group) => [group.category, group.items.map((item) => item.name)]), [
    ["verdura", ["aglio", "zucca"]],
    ["Altro", ["sale"]],
  ])
  assert.equal(toPlainText([{ ...items[0], checked: true }, items[1]]), "- zucca")
})

test("the same title always gets the same tile", () => {
  assert.deepEqual(createTile("Tiramisù"), createTile("Tiramisù"))
  assert.notDeepEqual(createTile("Tiramisù"), createTile("Carbonara"))
})
