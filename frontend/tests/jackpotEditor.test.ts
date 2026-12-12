import assert from "node:assert/strict";
import test from "node:test";
import { createEditor, frameAt, cueLimit } from "../src/lib/jackpotEditor.ts";

test("one drag is one edit; a new change discards the redo branch", () => {
  const editor = createEditor();
  editor.update({ zoom: 111 });
  editor.update({ zoom: 128 });
  editor.commit();
  editor.update({ cue: 1.25, layout: "fill" });
  editor.commit();
  editor.undo();
  assert.equal(editor.value.zoom, 128);
  assert.equal(editor.value.cue, 0);
  editor.undo();
  assert.equal(editor.value.zoom, 100);
  editor.redo();
  assert.equal(editor.value.zoom, 128);
  editor.update({ palette: "mint" });
  editor.commit();
  assert.equal(editor.canRedo, false);
  assert.deepEqual(editor.payload(), {cue: 0, design: {layout: "inset", zoom: 128, palette: "mint"}});
  editor.reset();
  assert.equal(editor.canUndo, false);
  assert.equal(editor.value.zoom, 100);
});

test("A pushes in and B pulls back into one shared continuous body", () => {
  assert.equal(frameAt(0, "A").scale, 1);
  assert.ok(frameAt(0, "B").scale > frameAt(2, "B").scale);
  assert.equal(frameAt(0, "B").accent, true);
  for (const t of [3, 8, 12, 15]) assert.deepEqual(frameAt(t, "A"), frameAt(t, "B"));
  assert.equal(frameAt(3, "B").accent, false);
  assert.equal(frameAt(3, "A").scale, frameAt(2.99, "B").scale);
  assert.ok(frameAt(12, "A").scale > frameAt(3, "A").scale);
  assert.equal(frameAt(15, "B").scale, 1);
});

test("the complete 15 seconds must fit inside the master", () => {
  assert.equal(cueLimit(14.5), 0);
  assert.equal(cueLimit(15), 0);
  assert.equal(cueLimit(19.257), 4.25);
  assert.equal(cueLimit(Infinity), 0);
});