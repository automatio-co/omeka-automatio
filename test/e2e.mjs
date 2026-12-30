// Works the module in a real Omeka S with a real browser. See .github/workflows/tests.yml.
import assert from "node:assert/strict";
import { chromium } from "playwright";
import { checkDesk } from "../automatio-php/testing/desk-check.mjs";

const base = process.env.SITE ?? "http://127.0.0.1:8080";
const browser = await chromium.launch();
let page;

async function signIn(name) {
  page = await (await browser.newContext({ viewport: { width: 1360, height: 900 } })).newPage();
  page.on("pageerror", (error) => console.log("page error:", error.message.slice(0, 300)));
  await page.goto(`${base}/login`);
  await page.locator('input[name="email"]').fill(`${name}@example.org`);
  await page.locator('input[name="password"]').fill("Test-password-1");
  await page.locator('#loginform input[type="submit"], #loginform button').first().click();
  await page.waitForURL(/\/admin/);
  return page;
}

const research = `${base}/admin/automatio-research`;
const desk = `${research}/desk`;
const form = { do: "read", text: "https://example.com" };

try {
  const admin = await signIn("admin");
  await admin.goto(`${base}/admin/module`);
  const install = admin.locator('.module:has-text("Automatio"), tr:has-text("Automatio"), li:has-text("Automatio")').getByRole("button", { name: "Install" }).first();
  if (await install.count()) {
    await install.click();
    await admin.waitForURL(/configure/);
    await admin.locator("#automatio-key").fill("test-key");
    await admin.screenshot({ path: "shots/settings.png" });
    await admin.locator('#page-actions button, #page-actions input[type="submit"]').first().click();
    await admin.waitForURL((url) => !url.pathname.includes("configure"));
  }
  await admin.goto(`${base}/admin/module/configure?id=AutomatioResearch`);
  assert.equal(await admin.locator("#automatio-key").inputValue(), "");
  assert.ok(!(await admin.content()).includes("test-key"), "The key is shown again");

  // From an item: the question tells its public values, the answer becomes a private description.
  const editor = await signIn("editor");
  await editor.goto(`${base}/admin/item`);
  await editor.getByRole("link", { name: "The first heat pump" }).first().click();
  const item = editor.url();
  await editor.getByRole("link", { name: "Research", exact: true }).click();
  await editor.waitForFunction(() => document.querySelector(".automatio-desk__text")?.value);
  const question = await editor.locator(".automatio-desk__text").inputValue();
  assert.match(question, /Creator: Peter von Rittinger/);
  assert.doesNotMatch(question, /Shelf 12/);
  await editor.screenshot({ path: "shots/question.png" });
  const added = await checkDesk(editor, { shot: "shots/panel.png", save: "Add to the item", open: "Open the item" });
  assert.match(added.message, /private description/);
  assert.equal(new URL(added.url).pathname, new URL(item).pathname);
  await editor.goto(added.url);
  await editor.getByText("moves heat instead").first().waitFor();
  await editor.getByText("Peter von Rittinger").first().waitFor();
  await editor.screenshot({ path: "shots/item.png" });
  const api = await (await browser.newContext()).request.get(`${base}/api${new URL(item).pathname.replace("/admin/item", "/items")}`);
  assert.equal(api.status(), 200);
  assert.doesNotMatch(await api.text(), /moves heat/, "A visitor can read the answer");

  // Without an item: a new private item.
  await editor.goto(research);
  const saved = await checkDesk(editor, { save: "Save as a private item", open: "Open the item" });
  assert.match(saved.message, /private item/);
  assert.notEqual(saved.url, added.url);

  assert.equal((await editor.request.post(desk, { form })).status(), 400);
  assert.equal((await editor.request.get(desk)).status(), 405);

  // A role that is not switched on has no button, no page and no answer.
  for (const name of ["reader", "author"]) {
    const other = await signIn(name);
    await other.goto(item);
    assert.equal(await other.getByRole("link", { name: "Research", exact: true }).count(), 0);
    // The same answer as for a page of Omeka itself that this role may not open (500 in 4.3, 403 in others).
    const forbidden = (await other.request.get(`${base}/admin/setting`)).status();
    assert.ok(forbidden >= 400);
    assert.equal((await other.request.get(research)).status(), forbidden);
    const answer = await other.request.post(desk, { form });
    assert.equal(answer.status(), forbidden);
    assert.doesNotMatch(await answer.text(), /for examples/);
  }
  assert.notEqual((await (await browser.newContext()).request.post(desk, { form, maxRedirects: 0 })).status(), 200);

  // German
  await admin.goto(`${base}/admin/user/1/edit`);
  await admin.goto(`${base}/admin/setting`);
  await admin.locator('select[name="general[locale]"], select[name="locale"], #locale').first().evaluate((select) => {
    select.value = "de_DE";
    select.dispatchEvent(new Event("change", { bubbles: true }));
  });
  await Promise.all([
    admin.waitForResponse((response) => response.request().method() === "POST" && response.url().includes("/admin/setting")),
    admin.locator('#page-actions button, #page-actions input[type="submit"]').first().click(),
  ]);
  await admin.waitForLoadState("load");
  await admin.goto(research);
  await admin.getByRole("button", { name: "Starten" }).waitFor();
  await admin.screenshot({ path: "shots/german.png" });
  console.log("The module works in Omeka S.");
} catch (error) {
  await page?.screenshot({ path: "shots/error.png" }).catch(() => {});
  throw error;
} finally {
  await browser.close();
}
