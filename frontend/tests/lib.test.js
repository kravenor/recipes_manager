import assert from "node:assert/strict"
import { test } from "node:test"
import { formatCountdown, formatDose, formatMinutes } from "../src/lib/format.js"
import { missingIngredients } from "../src/lib/ingredients.js"
import { findDurations, splitSteps } from "../src/lib/instructions.js"
import { addIngredients, groupByCategory, toPlainText } from "../src/lib/shoppingList.js"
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
  assert.equal(formatDose({ quantity: 1, unit: "cucchiaio" }, 1.5), "1½ cucchiaio")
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

test("missing ingredients ignore case, accents and partial names", () => {
  const recipe = { ingredients: [{ name: "Pomodoro ciliegino" }, { name: "caffè" }, { name: "sale" }] }
  assert.deepEqual(missingIngredients(recipe, ["pomodoro", "Caffe"]), [{ name: "sale" }])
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
  assert.equal(toPlainText([{ ...items[0], checked: true }, items[1]], formatDose), "- zucca")
})

test("the same title always gets the same tile", () => {
  assert.deepEqual(createTile("Tiramisù"), createTile("Tiramisù"))
  assert.notDeepEqual(createTile("Tiramisù"), createTile("Carbonara"))
})
