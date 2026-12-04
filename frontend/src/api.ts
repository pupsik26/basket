import type {
  ApiErrorResponse,
  CartCalculateRequest,
  CartCalculateResponse,
  CatalogResponse,
} from './types/api';

// В дев-режиме запросы идут через Vite-прокси (/api -> http://127.0.0.1:8080).
const BASE_URL = '/api';

export class ApiError extends Error {
  code: string;

  constructor(code: string, message: string) {
    super(message);
    this.name = 'ApiError';
    this.code = code;
  }
}

async function request<T>(path: string, init?: RequestInit): Promise<T> {
  const res = await fetch(`${BASE_URL}${path}`, {
    headers: { 'Content-Type': 'application/json' },
    ...init,
  });

  if (!res.ok) {
    let message = `Ошибка ${res.status}`;
    let code = String(res.status);
    try {
      const data = (await res.json()) as ApiErrorResponse;
      if (data?.error?.message) message = data.error.message;
      if (data?.error?.code) code = data.error.code;
    } catch {
      // тело ответа не JSON — оставляем сообщение по умолчанию
    }
    throw new ApiError(code, message);
  }

  return (await res.json()) as T;
}

export function fetchCatalog(): Promise<CatalogResponse> {
  return request<CatalogResponse>('/v1/catalog');
}

export function calculateCart(payload: CartCalculateRequest): Promise<CartCalculateResponse> {
  return request<CartCalculateResponse>('/v1/cart/calculate', {
    method: 'POST',
    body: JSON.stringify(payload),
  });
}
