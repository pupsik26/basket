<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { calculateCart, fetchCatalog } from './api';
import type { CartCalculateRequest, CartCalculateResponse, CatalogResponse } from './types/api';
import Catalog from './components/Catalog.vue';
import Cart from './components/Cart.vue';

const catalog = ref<CatalogResponse | null>(null);
const catalogError = ref<string | null>(null);

const selectedCategory = ref<string | null>(null);
const cartItems = ref<{ productId: string; quantity: number }[]>([]);
const registered = ref(false);
const promoCode = ref('');
const deliveryMethod = ref('');

const calculation = ref<CartCalculateResponse | null>(null);
const calcError = ref<string | null>(null);
const calculating = ref(false);

const cartQuantities = computed<Record<string, number>>(() => {
  const map: Record<string, number> = {};
  for (const item of cartItems.value) map[item.productId] = item.quantity;
  return map;
});

async function loadCatalog(): Promise<void> {
  try {
    catalog.value = await fetchCatalog();
    const methods = catalog.value.delivery.methods;
    if (methods.length > 0 && !deliveryMethod.value) {
      deliveryMethod.value = methods[0].id;
    }
  } catch (e) {
    catalogError.value = e instanceof Error ? e.message : 'Не удалось загрузить каталог';
  }
}

function addToCart(productId: string): void {
  const existing = cartItems.value.find((i) => i.productId === productId);
  if (existing) existing.quantity += 1;
  else cartItems.value.push({ productId, quantity: 1 });
}

function incQuantity(productId: string): void {
  const existing = cartItems.value.find((i) => i.productId === productId);
  if (existing) existing.quantity += 1;
}

function decQuantity(productId: string): void {
  const idx = cartItems.value.findIndex((i) => i.productId === productId);
  if (idx === -1) return;
  const item = cartItems.value[idx];
  if (item.quantity <= 1) cartItems.value.splice(idx, 1);
  else item.quantity -= 1;
}

function removeItem(productId: string): void {
  cartItems.value = cartItems.value.filter((i) => i.productId !== productId);
}

async function recalculate(): Promise<void> {
  if (!catalog.value) return;
  if (cartItems.value.length === 0) {
    calculation.value = null;
    calcError.value = null;
    return;
  }

  calculating.value = true;
  calcError.value = null;

  const payload: CartCalculateRequest = {
    customer: { registered: registered.value },
    deliveryMethod: deliveryMethod.value,
    items: cartItems.value.map((i) => ({ productId: i.productId, quantity: i.quantity })),
  };
  const code = promoCode.value.trim();
  if (code) payload.promoCode = code;

  try {
    calculation.value = await calculateCart(payload);
  } catch (e) {
    calcError.value = e instanceof Error ? e.message : 'Ошибка расчёта';
  } finally {
    calculating.value = false;
  }
}

let calcTimer: number | undefined;
function scheduleCalc(): void {
  if (calcTimer !== undefined) clearTimeout(calcTimer);
  calcTimer = window.setTimeout(() => {
    calcTimer = undefined;
    void recalculate();
  }, 300);
}

watch([cartItems, registered, promoCode, deliveryMethod], scheduleCalc, { deep: true });

onMounted(loadCatalog);
</script>

<template>
  <div>
    <header class="app-header">
      <h1>Магазин</h1>
      <span class="app-subtitle">Корзина</span>
    </header>

    <div v-if="catalogError" class="error-banner">{{ catalogError }}</div>
    <div v-else-if="!catalog" class="loading">Загрузка каталога…</div>

    <div v-else class="layout">
      <Catalog
        :catalog="catalog"
        :selected-category="selectedCategory"
        :quantities="cartQuantities"
        @select-category="selectedCategory = $event"
        @add="addToCart"
      />

      <Cart
        :catalog="catalog"
        :cart-items="cartItems"
        :registered="registered"
        :promo-code="promoCode"
        :delivery-method="deliveryMethod"
        :calculation="calculation"
        :calculating="calculating"
        :calc-error="calcError"
        @update:registered="registered = $event"
        @update:promo-code="promoCode = $event"
        @update:delivery-method="deliveryMethod = $event"
        @inc="incQuantity"
        @dec="decQuantity"
        @remove="removeItem"
      />
    </div>
  </div>
</template>
