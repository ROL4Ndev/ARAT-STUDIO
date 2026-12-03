import { chromium } from 'playwright-core';
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { execFileSync } from 'node:child_process';

const base = 'http://127.0.0.1:8017';
const demo = action => execFileSync('powershell', ['-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', 'tools/demo.ps1', action], { stdio: 'inherit' });
demo('Verificar');
const accounts = JSON.parse(await readFile('storage/app/private/ensayo-final/cuentas.json', 'utf8'));
const browser = await chromium.launch({ channel: 'chrome', headless: true });
const errors = [];
async function session() {
    const page = await browser.newPage({ viewport: { width: 1440, height: 980 }, locale: 'es-PE' });
    page.on('dialog', dialog => dialog.accept());
    page.on('pageerror', error => errors.push(error.message));
    return page;
}
const link = (page, name) => page.getByRole('link', { name, exact: true });
async function submit(page, name) {
    await page.getByRole('button', { name, exact: true }).click();
    await page.waitForLoadState('networkidle');
}
async function login(page, account) {
    await page.goto(base + '/ingresar');
    await page.locator('#email').fill(account.email);
    await page.locator('#password').fill(account.password);
    await submit(page, 'Ingresar');
}
const sample = n => 'docs/tercera-presentacion/archivos/entrega-version-' + n + '.pdf';
async function downloaded(page, button) {
    const [download] = await Promise.all([page.waitForEvent('download'), button.click()]);
    return readFile(await download.path());
}
async function documentFields(page, n) {
    await page.locator('#delivery-title').fill('Distribución de vivienda · revisión ' + n);
    await page.locator('#delivery-description').fill('Planos de distribución con medidas verificadas, revisión ' + n);
    await page.locator('#delivery-file').setInputFiles(sample(n));
}

try {
    const staff = await session(), client = await session(), other = await session();
    await login(staff, accounts.admin);
    await staff.waitForURL('**/admin');
    const nav = staff.locator('#workspace-navigation');
    for (const name of ['Categorías', 'Proyectos', 'Servicios', 'Tarifas']) {
        await link(nav, name).click();
        await staff.getByRole('heading', { level: 1 }).waitFor();
        assert.match(new URL(staff.url()).pathname, /^\/admin\//);
    }
    await client.goto(base);
    await link(client.locator('#site-navigation'), 'Solicitar proyecto').click();
    await client.locator('#service_id').selectOption(await client.locator('#service_id option').filter({ hasText: 'Modelado BIM' }).getAttribute('value'));
    for (const [field, value] of Object.entries({ client_name: 'Valeria del Ensayo', client_email: 'valeria@example.test', client_phone: '999000123', city: 'Lima', area_m2: '80', description: 'Modelo arquitectónico de vivienda con sala y dos dormitorios para coordinar medidas y alturas.' })) {
        await client.locator('#' + field).fill(value);
    }
    await client.locator('#lod_selected').selectOption('LOD_300');
    await client.locator('#consent').check();
    await client.waitForFunction(() => Boolean(document.querySelector('#estimate_token').value));
    await client.locator('#estimate_confirmed').check();
    await submit(client, 'Confirmar estimación y registrar solicitud');
    const number = await client.locator('.workspace-hero strong').innerText();
    assert.match(number, /^\d+$/);
    await link(client, 'Acceder a mi expediente').click();
    assert.equal(await client.locator('#code').inputValue(), number);
    await link(nav, 'Gestión comercial').click();
    await staff.locator('#search').fill(number);
    await submit(staff, 'Aplicar filtros');
    await link(staff, 'Abrir expediente ' + number).click();
    const dossier = staff.url();
    await staff.locator('#assigned_to').selectOption({ label: 'Ensayo admin (Administrador)' });
    await staff.locator('#assign_reason').fill('Revisión del alcance de la vivienda.');
    await submit(staff, 'Confirmar asignación');
    await staff.locator('#reason-start').fill('Revisar medidas y alcance.');
    await submit(staff, 'Iniciar evaluación');
    await staff.locator('#reason-approve').fill('Referencias y medidas verificadas.');
    await staff.locator('#assessment').fill('El modelo de vivienda y las medidas permiten cotizar el alcance solicitado.');
    await submit(staff, 'Aprobar con evaluación técnica');
    for (const [field, value] of Object.entries({ scope: 'Vivienda de 80 m², modelo LOD 300.', deliverables: 'Modelo y planos acotados de distribución.', exclusions: 'Se excluyen licencias municipales y obra.', execution_term: '20 días hábiles.', reason: 'Primera propuesta tras la evaluación técnica.' })) {
        await staff.locator('#quote-' + field).fill(value);
    }
    await staff.locator('#official_amount').fill('10800');
    await submit(staff, 'Guardar borrador de cotización');
    await submit(staff, 'Preparar emisión PDF');
    demo('Procesar');
    await link(staff, 'Actualizar estado de emisión').click();
    assert.equal((await downloaded(staff, link(staff, 'Descargar PDF inmutable de esta versión'))).subarray(0, 5).toString(), '%PDF-');
    await link(staff, 'Volver al expediente').click();
    await staff.locator('#demo-client-access > summary').click();
    await submit(staff, 'Preparar acceso de cliente para demostración');
    // Equivale a abrir el enlace desde su menú contextual en una sesión privada.
    await client.goto(await link(staff, 'Acceso temporal del cliente').getAttribute('href'));
    await submit(client, 'Verificar y abrir expediente');
    await submit(client, 'Aceptar propuesta vigente');
    await client.getByText('La propuesta fue aceptada.', { exact: false }).waitFor();
    console.log('Aceptación verificada en expediente ' + number);
    await link(staff, 'Volver al expediente ' + number).click();
    await link(staff, 'Entregables').click();
    await link(staff, 'Preparar entregable').click();
    await documentFields(staff, 1);
    await submit(staff, 'Guardar borrador');
    const internalFile = await staff.getByRole('link', { name: /Descargar .*versión 1/ }).getAttribute('href');
    await client.reload();
    assert.equal(await client.locator('#entregables article').count(), 0);
    await submit(staff, 'Enviar a revisión');
    await client.reload();
    await link(client, 'Entregables').click();
    await link(client, 'Ver detalle de la versión 1').click();
    const v1 = client.locator('#entregables').getByRole('link', { name: /Descargar .*versión 1/ });
    assert.deepEqual(await downloaded(client, v1), await readFile(sample(1)));
    await client.getByText('Observar esta versión', { exact: true }).click();
    await client.locator('form').filter({ has: client.locator('[name="decision"][value="observado"]') }).evaluate(form => form.noValidate = true);
    await submit(client, 'Observar');
    await client.getByText('Describe qué debe revisarse en el documento.', { exact: true }).first().waitFor();
    const comment = 'Aclarar las medidas del dormitorio en el plano.';
    await client.getByLabel('Comentario de revisión', { exact: false }).fill(comment);
    await submit(client, 'Observar');
    await staff.reload();
    await documentFields(staff, 2);
    await submit(staff, 'Guardar borrador');
    await client.reload();
    assert.equal(await link(client, 'Ver detalle de la versión 2').count(), 0);
    await submit(staff, 'Enviar a revisión');
    await link(staff, 'Volver al expediente ' + number).click();
    for (const n of [1, 2]) {
        await link(staff, 'Ver detalle de la versión ' + n).click();
        assert.equal(new URL(staff.url()).hash, '#version-' + n);
        await staff.locator('#version-' + n).waitFor();
        await link(staff, 'Volver al expediente ' + number).click();
    }
    await client.reload();
    await link(client, 'Ver detalle de la versión 2').click();
    await client.getByLabel('Revisé la versión 2', { exact: false }).check();
    await submit(client, 'Dar conformidad');
    const versions = client.locator('#entregables');
    await versions.getByText('Conforme', { exact: true }).first().waitFor();
    await versions.getByText(comment, { exact: true }).waitFor();
    assert.deepEqual(await downloaded(client, v1), await readFile(sample(1)));
    assert.deepEqual(await downloaded(client, versions.getByRole('link', { name: /Descargar .*versión 2/ })), await readFile(sample(2)));
    await client.getByText('La propuesta fue aceptada.', { exact: false }).waitFor();
    assert.doesNotMatch(await client.locator('body').innerText(), /(?:SOL|COT|ENT)-[0-9A-Z]{12}/i);
    await link(client, 'Volver al resumen del expediente').click();
    assert.equal(new URL(client.url()).hash, '#dossier-title');
    await login(other, accounts.gestor);
    for (const url of [dossier, internalFile]) assert.equal((await other.request.get(url)).status(), 403);
    assert.deepEqual(errors, []);
    console.log('v1 observada y conservada, v2 conforme, cierre comercial conservado, borradores ocultos y dos accesos ajenos denegados.');
} finally {
    await browser.close();
}
