import test from "node:test";
import assert from "node:assert/strict";
import demo from "../../contracts/demo.json" with { type: "json" };
import { mock } from "../src/data.ts";
test("VIP confirms once and reset is isolated", async () => {
  const store = mock(demo);
  await store.send({ path: "publish" });
  const action = { path: "reservations", tierId: 3 } as const;
  const data = await store.send(action);
  assert.equal(data.published, true);
  assert.equal(data.event.status, "confirmed");
  assert.equal(data.event.funded, 1000);
  assert.equal(data.event.fees, 50);
  await assert.rejects(store.send(action));
  assert.equal(demo.event.funded, 940);
});
test("Duplicate requests count once, GA keeps the event proposed", async () => {
  const store = mock(demo);
  for (const email of ["Fan@demo.test", "fan@demo.test"]) {
    const state = await store.send({ path: "demands", city: "iași", email });
    assert.equal(state.demands["Iași"], 5);
  }
  const state = await store.send({ path: "reservations", tierId: 2 });
  assert.equal(state.event.funded, 965);
  assert.equal(state.event.status, "proposed");
  assert.equal(state.event.fees, 48.25);
});
