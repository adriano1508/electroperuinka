document.querySelector('.nav-toggle')?.addEventListener('click', () => {
  document.querySelector('.nav-links')?.classList.toggle('open');
});

document.querySelectorAll('input[type="number"]').forEach((input) => {
  input.addEventListener('change', () => {
    if (Number(input.value) < 0) input.value = '0';
  });
});

const paymentSelect = document.querySelector('#metodo_pago');
const paymentBoxes = document.querySelectorAll('[data-payment]');

function updatePaymentFields() {
  if (!paymentSelect) return;
  paymentBoxes.forEach((box) => {
    const active = box.dataset.payment === paymentSelect.value;
    box.classList.toggle('active', active);
    box.querySelectorAll('input').forEach((input) => {
      input.required = active;
    });
  });
}

paymentSelect?.addEventListener('change', updatePaymentFields);
updatePaymentFields();
