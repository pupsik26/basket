const rubFormatter = new Intl.NumberFormat('ru-RU');

/** Форматирует сумму в рублях: «1 999 ₽». */
export function formatRub(value: number): string {
  return `${rubFormatter.format(value)} ₽`;
}
