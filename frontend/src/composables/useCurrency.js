export function useCurrency(defaultCurrency = 'USD') {
  function formatMoney(amount, currency = defaultCurrency) {
    return new Intl.NumberFormat('en-US', {
      style: 'currency',
      currency,
      minimumFractionDigits: 2,
    }).format(Number(amount || 0))
  }

  return { formatMoney }
}
