<script setup lang="ts">
import { computed } from 'vue';
import { formatRub } from '../format';
import type { CartCalculateResponse, CatalogProduct, CatalogResponse } from '../types/api';

const props = defineProps<{
  catalog: CatalogResponse;
  cartItems: { productId: string; quantity: number }[];
  registered: boolean;
  promoCode: string;
  deliveryMethod: string;
  calculation: CartCalculateResponse | null;
  calculating: boolean;
  calcError: string | null;
}>();

const emit = defineEmits<{
  (e: 'update:registered', value: boolean): void;
  (e: 'update:promo-code', value: string): void;
  (e: 'update:delivery-method', value: string): void;
  (e: 'inc', productId: string): void;
  (e: 'dec', productId: string): void;
  (e: 'remove', productId: string): void;
}>();

const registeredModel = computed({
  get: () => props.registered,
  set: (v: boolean) => emit('update:registered', v),
});

const promoCodeModel = computed({
  get: () => props.promoCode,
  set: (v: string) => emit('update:promo-code', v),
});

const deliveryMethodModel = computed({
  get: () => props.deliveryMethod,
  set: (v: string) => emit('update:delivery-method', v),
});

const productsById = computed<Record<string, CatalogProduct>>(() => {
  const map: Record<string, CatalogProduct> = {};
  for (const p of props.catalog.products) map[p.id] = p;
  return map;
});

const rows = computed(() =>
  props.cartItems.map((item) => {
    const product = productsById.value[item.productId];
    return {
      productId: item.productId,
      quantity: item.quantity,
      name: product?.name ?? item.productId,
      baseAmountRub: (product?.priceRub ?? 0) * item.quantity,
    };
  }),
);

const summary = computed(() => props.calculation?.summary ?? null);
</script>

<template>
  <aside class="cart">
    <h2 class="cart-title">Корзина</h2>

    <div v-if="rows.length === 0" class="cart-empty">
      Корзина пуста — добавьте товары из каталога.
    </div>

    <ul v-else class="rows">
      <li v-for="row in rows" :key="row.productId" class="row">
        <div class="row-info">
          <span class="row-name">{{ row.name }}</span>
          <span class="row-price">{{ formatRub(row.baseAmountRub) }}</span>
        </div>
        <div class="row-controls">
          <div class="qty">
            <button type="button" class="qty-btn" @click="emit('dec', row.productId)">−</button>
            <span class="qty-val" :data-testid="`qty-${row.productId}`">{{ row.quantity }}</span>
            <button type="button" class="qty-btn" @click="emit('inc', row.productId)">+</button>
          </div>
          <button
            type="button"
            class="btn-remove"
            :data-testid="`remove-${row.productId}`"
            @click="emit('remove', row.productId)"
          >
            Удалить
          </button>
        </div>
      </li>
    </ul>

    <div class="options">
      <label class="checkbox">
        <input
          v-model="registeredModel"
          type="checkbox"
          data-testid="registered-checkbox"
        />
        <span>У меня есть скидка 5% (зарегистрирован)</span>
      </label>

      <label class="field">
        <span class="field-label">Промокод</span>
        <input
          v-model="promoCodeModel"
          type="text"
          class="field-input"
          placeholder="Например, SPORT10"
          data-testid="promo-code-input"
        />
      </label>

      <label class="field">
        <span class="field-label">Способ доставки</span>
        <select v-model="deliveryMethodModel" class="field-input" data-testid="delivery-select">
          <option v-for="m in catalog.delivery.methods" :key="m.id" :value="m.id">
            {{ m.name }}
          </option>
        </select>
      </label>
    </div>

    <div v-if="calcError" class="error" data-testid="error-box">{{ calcError }}</div>

    <div v-if="summary" class="summary">
      <div class="summary-row">
        <span>Товары</span>
        <span>{{ formatRub(summary.goodsBaseRub) }}</span>
      </div>

      <div v-if="summary.categoryDiscountRub" class="summary-row discount">
        <span>Скидка по категории</span>
        <span>−{{ formatRub(summary.categoryDiscountRub) }}</span>
      </div>

      <div v-if="summary.personalDiscountRub" class="summary-row discount">
        <span>Персональная скидка</span>
        <span>−{{ formatRub(summary.personalDiscountRub) }}</span>
      </div>

      <div v-if="summary.promoCodeDiscountRub" class="summary-row discount">
        <span>Скидка по промокоду</span>
        <span>−{{ formatRub(summary.promoCodeDiscountRub) }}</span>
      </div>

      <div class="summary-row">
        <span>Сумма товаров</span>
        <span>{{ formatRub(summary.goodsTotalRub) }}</span>
      </div>

      <div class="summary-row">
        <span>Доставка ({{ summary.delivery.name }})</span>
        <span v-if="summary.delivery.free" class="free">бесплатно</span>
        <span v-else>{{ formatRub(summary.delivery.priceRub) }}</span>
      </div>

      <div v-if="summary.gift" class="summary-row gift" data-testid="gift">
        <span>{{ summary.gift.name }} — в подарок</span>
        <span>0 ₽</span>
      </div>

      <div class="summary-total">
        <span>Итого</span>
        <span data-testid="total-rub">{{ formatRub(summary.totalRub) }}</span>
      </div>

      <div v-if="summary.payments.length" class="payments" data-testid="payments">
        <div class="payments-title">Оплата по поставщикам</div>
        <div v-for="pay in summary.payments" :key="pay.entityId" class="summary-row">
          <span>{{ pay.entityName }}</span>
          <span>{{ formatRub(pay.amountRub) }}</span>
        </div>
      </div>
    </div>

    <div v-else-if="calculating" class="calculating">Пересчёт…</div>
  </aside>
</template>

<style scoped>
.cart {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 18px;
  position: sticky;
  top: 16px;
}

.cart-title {
  margin: 0 0 14px;
  font-size: 18px;
  font-weight: 700;
}

.cart-empty {
  color: var(--text-muted);
  padding: 8px 0 16px;
}

.rows {
  list-style: none;
  margin: 0 0 16px;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.row {
  background: var(--surface-2);
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  padding: 12px;
}

.row-info {
  display: flex;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 10px;
}

.row-name {
  font-weight: 600;
}

.row-price {
  color: var(--text-muted);
  white-space: nowrap;
}

.row-controls {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.qty {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.qty-btn {
  width: 28px;
  height: 28px;
  background: var(--surface);
  border: 1px solid var(--border);
  color: var(--text);
  border-radius: var(--radius-sm);
  cursor: pointer;
  font-size: 16px;
  line-height: 1;
}

.qty-btn:hover {
  border-color: #4a515c;
}

.qty-val {
  min-width: 22px;
  text-align: center;
  font-variant-numeric: tabular-nums;
}

.btn-remove {
  background: transparent;
  border: none;
  color: var(--danger);
  cursor: pointer;
  font-size: 13px;
  padding: 4px 6px;
}

.btn-remove:hover {
  text-decoration: underline;
}

.options {
  display: flex;
  flex-direction: column;
  gap: 12px;
  border-top: 1px solid var(--border);
  padding-top: 14px;
}

.checkbox {
  display: flex;
  align-items: center;
  gap: 9px;
  cursor: pointer;
  font-size: 14px;
}

.checkbox input {
  width: 16px;
  height: 16px;
  accent-color: var(--accent);
  cursor: pointer;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.field-label {
  font-size: 13px;
  color: var(--text-muted);
}

.field-input {
  background: var(--surface-2);
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  padding: 8px 10px;
  font-size: 14px;
}

.field-input:focus {
  outline: none;
  border-color: var(--accent);
}

.error {
  margin-top: 14px;
  background: var(--danger-bg);
  border: 1px solid var(--danger);
  color: var(--danger);
  border-radius: var(--radius-sm);
  padding: 10px 12px;
  font-size: 14px;
}

.summary {
  margin-top: 16px;
  border-top: 1px solid var(--border);
  padding-top: 14px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.summary-row {
  display: flex;
  justify-content: space-between;
  gap: 10px;
  font-size: 14px;
}

.summary-row.discount {
  color: var(--success);
}

.summary-row .free {
  color: var(--success);
  font-weight: 600;
}

.summary-row.gift {
  color: var(--accent);
}

.summary-total {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  border-top: 1px solid var(--border);
  margin-top: 6px;
  padding-top: 12px;
  font-size: 17px;
  font-weight: 700;
}

.payments {
  border-top: 1px solid var(--border);
  padding-top: 10px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.payments-title {
  font-size: 13px;
  color: var(--text-muted);
}

.calculating {
  margin-top: 16px;
  color: var(--text-muted);
  font-size: 14px;
}
</style>
