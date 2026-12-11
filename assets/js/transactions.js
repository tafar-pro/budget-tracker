(() => {
  const form = document.getElementById('transaction-form');
  if (form) {
    const type = document.getElementById('transaction-type');
    const category = document.getElementById('category-id');
    const categoryField = document.querySelector('.category-field');
    const source = document.getElementById('source-account');
    const destination = document.getElementById('destination-account');
    const amount = document.getElementById('transaction-amount');
    const received = document.getElementById('destination-amount');
    const currency = document.getElementById('transaction-currency');
    const rateNote = document.getElementById('exchange-rate-note');
    const transferFields = document.querySelector('.transfer-fields');
    const sync = () => {
      const isTransfer = type.value === 'transfer';
      transferFields.hidden = !isTransfer;
      categoryField.hidden = isTransfer;
      category.required = !isTransfer;
      destination.required = isTransfer;
      received.required = isTransfer && source.selectedOptions[0]?.dataset.currency !== destination.selectedOptions[0]?.dataset.currency;
      const sourceCurrency = source.selectedOptions[0]?.dataset.currency || '';
      const destCurrency = destination.selectedOptions[0]?.dataset.currency || '';
      currency.value = sourceCurrency || currency.value;
      currency.disabled = true;
      if (isTransfer && sourceCurrency && destCurrency) {
        const sent = Number(amount.value), got = Number(received.value);
        if (sourceCurrency === destCurrency) {
          received.value = amount.value;
          rateNote.textContent = `Same currency: ${sourceCurrency} ${amount.value || '0.00'} sent and received.`;
        } else if (sent > 0 && got > 0) {
          rateNote.textContent = `Exchange rate: 1 ${sourceCurrency} = ${(got / sent).toFixed(6)} ${destCurrency}.`;
        } else rateNote.textContent = `Rate direction: amount received in ${destCurrency} ÷ amount sent in ${sourceCurrency}.`;
      }
    };
    type.addEventListener('change', sync); source.addEventListener('change', sync); destination.addEventListener('change', sync);
    amount.addEventListener('input', sync); received.addEventListener('input', sync);
    category.addEventListener('change', () => {
      const selectedType = type.value;
      [...category.options].forEach(option => { option.hidden = option.value !== '' && option.dataset.type !== selectedType; });
      if (category.selectedOptions[0]?.dataset.type !== selectedType) category.value = '';
    });
    type.addEventListener('change', () => category.dispatchEvent(new Event('change')));
    form.addEventListener('submit', () => { currency.disabled = false; });
    sync(); category.dispatchEvent(new Event('change'));
  }
  const period = document.getElementById('period-select');
  if (period) {
    const dates = document.querySelector('.custom-dates');
    const update = () => { dates.hidden = period.value !== 'custom'; };
    period.addEventListener('change', update); update();
  }
})();
