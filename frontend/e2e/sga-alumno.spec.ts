import type { Page } from '@playwright/test';
import { expect, test } from './fixtures';

const credentials = {
  username: '40123456',
  password: 'ClaveSegura2026',
};

async function loginAsStudent(page: Page): Promise<void> {
  await page.goto('/sga');
  await page.getByLabel('Usuario o DNI').fill(credentials.username);
  await page.getByLabel('Contraseña').fill(credentials.password);
  await page.getByRole('button', { name: 'Ingresar al SGA' }).click();
  await expect(page).toHaveURL(/\/sga\/dashboard$/, { timeout: 30_000 });
}

async function openMyExamEnrollments(page: Page): Promise<void> {
  const tab = page.getByRole('tab', { name: /Mis inscripciones/ });

  await expect(async () => {
    await tab.click();
    await expect(tab).toHaveAttribute('aria-selected', 'true');
  }).toPass();
}

test('protege las pantallas del alumno sin sesión @smoke', async ({ page }) => {
  await page.goto('/sga/mesas');

  await expect(page).toHaveURL(/\/sga$/);
  await expect(page.getByRole('heading', { name: 'Iniciar sesión' })).toBeVisible();
});

test('inicia sesión y muestra mesas disponibles e inscripciones existentes @critical', async ({ page }) => {
  await loginAsStudent(page);
  await page.goto('/sga/mesas');

  await expect(page.getByRole('heading', { name: 'Mesas de examen' })).toBeVisible();
  const algebra = page.getByRole('article').filter({ hasText: 'Álgebra Aplicada' });
  await expect(algebra).toBeVisible();
  await algebra.getByRole('button', { name: 'Ver detalle' }).click();
  await expect(page.getByRole('alertdialog', { name: 'Detalle de mesa de examen' })).toContainText(
    'Mercado Pago',
  );
  await page.getByRole('button', { name: 'Volver' }).click();
  await algebra.getByRole('button', { name: 'Inscribirme' }).click();
  await expect(page.getByRole('complementary', { name: 'Mi inscripción a mesas' })).toContainText(
    'Álgebra Aplicada',
  );

  await openMyExamEnrollments(page);
  await expect(page.getByRole('cell', { name: 'Física General' })).toBeVisible();
});

test('descarga el permiso de examen aprobado como PDF @critical', async ({ page }) => {
  await loginAsStudent(page);
  await page.goto('/sga/mesas');
  await openMyExamEnrollments(page);

  const filaFisica = page.getByRole('row').filter({ hasText: 'Física General' });
  await expect(filaFisica.getByRole('link', { name: 'Descargar comprobante' })).toBeVisible();

  const descargaPendiente = page.waitForEvent('download');
  await filaFisica.getByRole('link', { name: 'Descargar comprobante' }).click();
  const descarga = await descargaPendiente;

  expect(descarga.suggestedFilename()).toMatch(/^FichaPermiso_.+\.pdf$/i);
  const contenido = await descarga.createReadStream();
  const fragmentos: Buffer[] = [];

  if (!contenido) throw new Error('Playwright no pudo leer el comprobante descargado.');
  for await (const fragmento of contenido) fragmentos.push(Buffer.from(fragmento));

  const pdf = Buffer.concat(fragmentos);
  expect(pdf.byteLength).toBeGreaterThan(1000);
  expect(pdf.subarray(0, 5).toString('ascii')).toBe('%PDF-');
});

test('inscribe una materia elegible y actualiza la cursada @critical', async ({ page }) => {
  await loginAsStudent(page);
  await page.goto('/sga/materias');

  const disponibles = page.getByRole('region', { name: 'Materias disponibles' });
  const programacion = disponibles.getByRole('article').filter({ hasText: 'Programación Aplicada' });
  await expect(programacion).toBeVisible();
  await programacion.getByRole('button', { name: 'Elegir materia' }).click();
  await expect(page.getByRole('alertdialog', { name: 'Confirmar inscripción' })).toContainText(
    'modalidad Regular',
  );
  await page.getByRole('button', { name: 'Confirmar inscripción' }).click();

  await expect(page.getByText('Inscripción registrada correctamente.')).toBeVisible();
  await expect(disponibles.getByRole('heading', { name: 'Programación Aplicada' })).toHaveCount(0);

  await page.getByRole('link', { name: /Materias inscriptas/ }).first().click();
  await expect(page).toHaveURL(/\/sga\/materias\/inscriptas/);
  const cursadas = page.getByRole('region', { name: 'Cursadas registradas' });
  await expect(cursadas.getByRole('heading', { name: 'Programación Aplicada' })).toBeVisible();
});

test('permite solicitar un trámite BEGU desde el portal @critical', async ({ page }) => {
  await loginAsStudent(page);
  await page.goto('/sga/tramites');

  await expect(page.getByRole('heading', { name: 'Trámites y Beneficios Académicos' })).toBeVisible();
  const beguCard = page.getByRole('article').filter({ hasText: 'BEGU' }).first();
  await expect(beguCard).toBeVisible();
  await beguCard.getByRole('checkbox', { name: /Inscribirme al beneficio BEGU/i }).check();
  await beguCard.getByRole('button', { name: 'Confirmar inscripción' }).click();

  await expect(page.getByRole('region', { name: 'Mis solicitudes' })).toContainText('Boleto Estudiantil');
});
