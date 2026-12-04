// Типы для ответов API каталога и расчёта корзины.

export interface CatalogEntity {
  id: string;
  name: string;
}

export interface CatalogCategory {
  id: string;
  name: string;
  parentId: string | null;
  hidden: boolean;
}

export interface CatalogProduct {
  id: string;
  name: string;
  priceRub: number;
  entityId: string;
  categoryIds: string[];
}

export interface CategoryPromo {
  id: string;
  categoryId: string;
  percent: number;
  /** Дата начала акции, YYYY-MM-DD. */
  from: string;
  /** Дата окончания акции, YYYY-MM-DD. */
  to: string;
}

export interface DeliveryMethod {
  id: string;
  name: string;
  priceRub: number;
  freeThresholdRub: number | null;
}

export interface CatalogGift {
  productId: string;
  thresholdRub: number;
}

export interface CatalogResponse {
  entities: CatalogEntity[];
  categories: CatalogCategory[];
  products: CatalogProduct[];
  categoryPromos: CategoryPromo[];
  delivery: {
    methods: DeliveryMethod[];
  };
  gift: CatalogGift;
}

// --- Расчёт корзины ---

export interface CartItem {
  productId: string;
  quantity: number;
}

export interface CartCustomer {
  registered?: boolean;
}

export interface CartCalculateRequest {
  customer?: CartCustomer;
  promoCode?: string;
  deliveryMethod: string;
  items: CartItem[];
}

export interface Discount {
  percent: number;
  amountRub: number;
}

export interface CartLine {
  productId: string;
  name: string;
  quantity: number;
  unitPriceRub: number;
  baseAmountRub: number;
  categoryDiscount: Discount | null;
  personalDiscount: Discount | null;
  promoCodeDiscount: Discount | null;
  lineTotalRub: number;
}

export interface CartPayment {
  entityId: string;
  entityName: string;
  amountRub: number;
}

export interface CartGiftLine {
  productId: string;
  name: string;
}

export interface CartSummary {
  goodsBaseRub: number;
  categoryDiscountRub: number;
  personalDiscountRub: number;
  promoCodeDiscountRub: number;
  goodsTotalRub: number;
  delivery: {
    method: string;
    name: string;
    priceRub: number;
    free: boolean;
  };
  gift: CartGiftLine | null;
  totalRub: number;
  payments: CartPayment[];
}

export interface CartCalculateResponse {
  lines: CartLine[];
  summary: CartSummary;
}

export interface ApiErrorResponse {
  error: {
    code: string;
    message: string;
  };
}
