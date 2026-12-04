<script setup lang="ts">
import { computed } from 'vue';
import { buildCategoryIndex, getActivePromoPercent, todayString } from '../catalog';
import { formatRub } from '../format';
import type { CatalogProduct, CatalogResponse } from '../types/api';

const props = defineProps<{
  catalog: CatalogResponse;
  selectedCategory: string | null;
  quantities: Record<string, number>;
}>();

const emit = defineEmits<{
  (e: 'select-category', categoryId: string | null): void;
  (e: 'add', productId: string): void;
}>();

const index = computed(() => buildCategoryIndex(props.catalog.categories));

const visibleCategories = computed(() =>
  props.catalog.categories.filter((c) => !index.value.hiddenIds.has(c.id)),
);

const promoByProduct = computed<Record<string, number>>(() => {
  const today = todayString();
  const map: Record<string, number> = {};
  for (const p of props.catalog.products) {
    const percent = getActivePromoPercent(p, index.value, props.catalog.categoryPromos, today);
    if (percent !== null) map[p.id] = percent;
  }
  return map;
});

const visibleProducts = computed<CatalogProduct[]>(() => {
  const idx = index.value;
  return props.catalog.products.filter((p) => {
    if (p.categoryIds.length > 0 && p.categoryIds.every((id) => idx.hiddenIds.has(id))) {
      return false;
    }
    if (props.selectedCategory) {
      const sub = idx.subtree.get(props.selectedCategory) ?? new Set([props.selectedCategory]);
      if (p.categoryIds.length === 0 || !p.categoryIds.some((id) => sub.has(id))) {
        return false;
      }
    }
    return true;
  });
});

function discountedPrice(product: CatalogProduct): number {
  const percent = promoByProduct.value[product.id];
  if (!percent) return product.priceRub;
  return Math.round((product.priceRub * (100 - percent)) / 100);
}
</script>

<template>
  <section class="catalog">
    <div class="filters">
      <button
        type="button"
        class="filter-chip"
        :class="{ active: selectedCategory === null }"
        @click="emit('select-category', null)"
      >
        Все
      </button>
      <button
        v-for="cat in visibleCategories"
        :key="cat.id"
        type="button"
        class="filter-chip"
        :class="{ active: selectedCategory === cat.id }"
        @click="emit('select-category', cat.id)"
      >
        {{ cat.name }}
      </button>
    </div>

    <div v-if="visibleProducts.length" class="grid">
      <article v-for="product in visibleProducts" :key="product.id" class="card">
        <div class="card-head">
          <h3 class="card-name">{{ product.name }}</h3>
          <span v-if="promoByProduct[product.id]" class="badge">
            −{{ promoByProduct[product.id] }}%
          </span>
        </div>
        <div class="card-price">
          <span v-if="promoByProduct[product.id]" class="price-old">
            {{ formatRub(product.priceRub) }}
          </span>
          <span class="price">{{ formatRub(discountedPrice(product)) }}</span>
        </div>
        <button
          type="button"
          class="btn-accent"
          :data-testid="`add-to-cart-${product.id}`"
          @click="emit('add', product.id)"
        >
          В корзину<span v-if="quantities[product.id]" class="btn-count"> · {{ quantities[product.id] }}</span>
        </button>
      </article>
    </div>

    <p v-else class="empty">Нет товаров в этой категории</p>
  </section>
</template>

<style scoped>
.catalog {
  min-width: 0;
}

.filters {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 18px;
}

.filter-chip {
  background: var(--surface);
  border: 1px solid var(--border);
  color: var(--text-muted);
  border-radius: 999px;
  padding: 6px 14px;
  cursor: pointer;
  font-size: 14px;
  transition: background 0.15s, color 0.15s, border-color 0.15s;
}

.filter-chip:hover {
  color: var(--text);
  border-color: #4a515c;
}

.filter-chip.active {
  background: var(--accent);
  border-color: var(--accent);
  color: var(--accent-text);
}

.grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
  gap: 14px;
}

.card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.card-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 8px;
}

.card-name {
  margin: 0;
  font-size: 15px;
  font-weight: 600;
  line-height: 1.3;
}

.badge {
  flex-shrink: 0;
  background: #2b3a1f;
  color: var(--success);
  border-radius: 999px;
  padding: 2px 8px;
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
}

.card-price {
  display: flex;
  align-items: baseline;
  gap: 8px;
}

.price {
  font-size: 17px;
  font-weight: 700;
}

.price-old {
  color: var(--text-muted);
  text-decoration: line-through;
  font-size: 13px;
}

.btn-accent {
  margin-top: auto;
  background: var(--accent);
  color: var(--accent-text);
  border: none;
  border-radius: var(--radius-sm);
  padding: 9px 14px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s;
}

.btn-accent:hover {
  background: var(--accent-hover);
}

.btn-count {
  font-weight: 500;
  opacity: 0.9;
}

.empty {
  color: var(--text-muted);
  padding: 12px 0;
}
</style>
