import type { CatalogCategory, CatalogProduct, CategoryPromo } from './types/api';

export interface CategoryIndex {
  byId: Map<string, CatalogCategory>;
  /** Категория id -> множество id самой категории и всех предков. */
  ancestors: Map<string, Set<string>>;
  /** Категория id -> множество id самой категории и всех потомков. */
  subtree: Map<string, Set<string>>;
  /** Эффективно скрытые категории (hidden:true или скрытый предок). */
  hiddenIds: Set<string>;
}

export function buildCategoryIndex(categories: CatalogCategory[]): CategoryIndex {
  const byId = new Map<string, CatalogCategory>();
  for (const c of categories) byId.set(c.id, c);

  const children = new Map<string, string[]>();
  for (const c of categories) {
    const pid = c.parentId ?? '';
    const list = children.get(pid) ?? [];
    list.push(c.id);
    children.set(pid, list);
  }

  const ancestors = new Map<string, Set<string>>();
  const collectAncestors = (id: string): Set<string> => {
    const cached = ancestors.get(id);
    if (cached) return cached;
    const set = new Set<string>([id]);
    const parentId = byId.get(id)?.parentId;
    if (parentId && byId.has(parentId)) {
      for (const a of collectAncestors(parentId)) set.add(a);
    }
    ancestors.set(id, set);
    return set;
  };
  for (const c of categories) collectAncestors(c.id);

  const subtree = new Map<string, Set<string>>();
  const collectSubtree = (id: string): Set<string> => {
    const cached = subtree.get(id);
    if (cached) return cached;
    const set = new Set<string>([id]);
    for (const child of children.get(id) ?? []) {
      for (const a of collectSubtree(child)) set.add(a);
    }
    subtree.set(id, set);
    return set;
  };
  for (const c of categories) collectSubtree(c.id);

  const hiddenIds = new Set<string>();
  for (const c of categories) {
    // Категория скрыта, если скрыта она сама или любой её предок.
    const chain = [...(ancestors.get(c.id) ?? [])];
    if (chain.some((id) => byId.get(id)?.hidden)) {
      hiddenIds.add(c.id);
    }
  }

  return { byId, ancestors, subtree, hiddenIds };
}

/** Локальная дата в формате YYYY-MM-DD. */
export function todayString(): string {
  const d = new Date();
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

/**
 * Максимальный процент активной акции категории для товара (по его категориям
 * и их предкам). Возвращает null, если активных акций нет.
 */
export function getActivePromoPercent(
  product: CatalogProduct,
  index: CategoryIndex,
  promos: CategoryPromo[],
  today: string,
): number | null {
  const related = new Set<string>();
  for (const categoryId of product.categoryIds) {
    for (const id of index.ancestors.get(categoryId) ?? [categoryId]) related.add(id);
  }

  let best: number | null = null;
  for (const promo of promos) {
    if (!related.has(promo.categoryId)) continue;
    const from = promo.from.slice(0, 10);
    const to = promo.to.slice(0, 10);
    if (from <= today && today <= to) {
      if (best === null || promo.percent > best) best = promo.percent;
    }
  }
  return best;
}
