import { test, expect } from '@playwright/test';

const rub = (n: number): string => new Intl.NumberFormat('ru-RU').format(n) + ' ₽';

test('полный сценарий: каталог → корзина → скидка → промокод → доставка → платежи', async ({ page }) => {
    await page.goto('/');

    // Каталог загрузился.
    await expect(page.locator('[data-testid="add-to-cart-p1"]')).toBeVisible();

    // Протеин 1 кг ×2.
    await page.locator('[data-testid="add-to-cart-p1"]').click();
    await page.locator('[data-testid="add-to-cart-p1"]').click();
    await expect(page.locator('[data-testid="qty-p1"]')).toHaveText('2');

    // Скидка зарегистрированного 5% + промокод SPORT10.
    await page.locator('[data-testid="registered-checkbox"]').check();
    await page.locator('[data-testid="promo-code-input"]').fill('SPORT10');

    // p1: 1999×2 = 3998; категория −15%, личные −5%, промокод −10% → итог 3206 (доставка 300, не бесплатная).
    await expect(page.locator('[data-testid="total-rub"]')).toHaveText(rub(3206));
    await expect(page.locator('[data-testid="payments"]')).toContainText('ООО СпортПит');
    await expect(page.locator('[data-testid="payments"]')).toContainText(rub(3206));
});

test('разбивка платежей по двум юрлицам', async ({ page }) => {
    await page.goto('/');
    await expect(page.locator('[data-testid="add-to-cart-p1"]')).toBeVisible();

    await page.locator('[data-testid="add-to-cart-p1"]').click(); // ООО СпортПит
    await page.locator('[data-testid="add-to-cart-p5"]').click(); // ООО Мерч

    const payments = page.locator('[data-testid="payments"]');
    await expect(payments).toContainText('ООО СпортПит');
    await expect(payments).toContainText('ООО Мерч');
});

test('невалидный промокод показывает ошибку', async ({ page }) => {
    await page.goto('/');
    await expect(page.locator('[data-testid="add-to-cart-p1"]')).toBeVisible();

    await page.locator('[data-testid="add-to-cart-p1"]').click();
    await page.locator('[data-testid="promo-code-input"]').fill('NOPE');

    await expect(page.locator('[data-testid="error-box"]')).toContainText('Промокод не найден');
});
