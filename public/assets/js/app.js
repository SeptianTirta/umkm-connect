document.addEventListener('DOMContentLoaded', () => {
  initSidebarToggle();
  initAlerts();
  initConfirmActions();
  initPurchaseOrderForm();
  initPosForm();
});

/**
 * Toggle sidebar on mobile/tablet viewports.
 */
function initSidebarToggle() {
  const sidebar = document.querySelector('[data-sidebar]');
  const backdrop = document.querySelector('[data-sidebar-backdrop]');
  const toggleButtons = document.querySelectorAll('[data-sidebar-toggle]');
  const closeButtons = document.querySelectorAll('[data-sidebar-close]');

  if (!sidebar) {
    return;
  }

  const openSidebar = () => {
    sidebar.classList.add('is-open');
    if (backdrop) {
      backdrop.classList.add('is-open');
    }
  };

  const closeSidebar = () => {
    sidebar.classList.remove('is-open');
    if (backdrop) {
      backdrop.classList.remove('is-open');
    }
  };

  toggleButtons.forEach((button) => {
    button.addEventListener('click', () => {
      if (sidebar.classList.contains('is-open')) {
        closeSidebar();
      } else {
        openSidebar();
      }
    });
  });

  closeButtons.forEach((button) => {
    button.addEventListener('click', closeSidebar);
  });

  if (backdrop) {
    backdrop.addEventListener('click', closeSidebar);
  }

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
      closeSidebar();
    }
  });
}

/**
 * Support manual close and auto-dismiss on flash alerts.
 */
function initAlerts() {
  const alerts = document.querySelectorAll('[data-alert]');

  alerts.forEach((alertEl) => {
    const closeBtn = alertEl.querySelector('[data-alert-close]');
    if (closeBtn) {
      closeBtn.addEventListener('click', () => {
        alertEl.remove();
      });
    }

    const dismissAttr = alertEl.getAttribute('data-auto-dismiss');
    if (dismissAttr !== null && dismissAttr !== 'false') {
      const delay = parseInt(dismissAttr, 10) || 5000;
      window.setTimeout(() => {
        if (alertEl.isConnected) {
          alertEl.remove();
        }
      }, delay);
    }
  });
}

/**
 * Ask for confirmation before destructive or critical actions.
 */
function initConfirmActions() {
  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) {
      return;
    }

    const message = form.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
      event.preventDefault();
    }
  });

  document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target.closest('[data-confirm]') : null;
    if (!target || target instanceof HTMLFormElement) {
      return;
    }

    const message = target.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
      event.preventDefault();
    }
  });
}

/**
 * Add/remove purchase-order item rows and keep the client-side estimate current.
 */
function initPurchaseOrderForm() {
  const forms = document.querySelectorAll('[data-purchase-order-form]');
  const currencyFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 2,
  });

  forms.forEach((form) => {
    const itemsContainer = form.querySelector('[data-purchase-items]');
    const itemTemplate = form.querySelector('template[data-po-item-template]');
    const estimate = form.querySelector('[data-po-estimated-total]');

    if (!itemsContainer || !itemTemplate || !estimate) {
      return;
    }

    const updateEstimate = () => {
      let total = 0;

      itemsContainer.querySelectorAll('[data-po-item-row]').forEach((row) => {
        const quantity = Number(row.querySelector('[data-po-qty]')?.value || 0);
        const unitCost = Number(row.querySelector('[data-po-unit-cost]')?.value || 0);
        const subtotal = Number.isFinite(quantity * unitCost) ? quantity * unitCost : 0;
        const subtotalElement = row.querySelector('[data-po-subtotal]');

        total += subtotal;
        if (subtotalElement) {
          subtotalElement.textContent = currencyFormatter.format(subtotal);
        }
      });

      estimate.textContent = currencyFormatter.format(total);
    };

    form.addEventListener('click', (event) => {
      if (!(event.target instanceof Element)) {
        return;
      }

      if (event.target.closest('[data-add-po-item]')) {
        const nextIndex = Number(form.dataset.nextIndex || 0);
        const newRow = itemTemplate.content.cloneNode(true);

        newRow.querySelectorAll('[name], [id], [for]').forEach((element) => {
          ['name', 'id', 'for'].forEach((attribute) => {
            const value = element.getAttribute(attribute);
            if (value) {
              element.setAttribute(attribute, value.replaceAll('__INDEX__', String(nextIndex)));
            }
          });
        });

        form.dataset.nextIndex = String(nextIndex + 1);
        itemsContainer.appendChild(newRow);
        updateEstimate();
        return;
      }

      const removeButton = event.target.closest('[data-remove-po-item]');
      if (!removeButton) {
        return;
      }

      const row = removeButton.closest('[data-po-item-row]');
      if (!row) {
        return;
      }

      const rows = itemsContainer.querySelectorAll('[data-po-item-row]');
      if (rows.length === 1) {
        row.querySelector('[data-po-product]').value = '';
        row.querySelector('[data-po-qty]').value = '1';
        row.querySelector('[data-po-unit-cost]').value = '0';
      } else {
        row.remove();
      }

      updateEstimate();
    });

    form.addEventListener('input', updateEstimate);
    form.addEventListener('change', (event) => {
      if (event.target instanceof HTMLSelectElement && event.target.matches('[data-po-product]')) {
        const selectedOption = event.target.selectedOptions[0];
        const row = event.target.closest('[data-po-item-row]');
        const unitCost = row?.querySelector('[data-po-unit-cost]');
        if (unitCost && selectedOption?.dataset.unitCost !== undefined) {
          unitCost.value = selectedOption.dataset.unitCost;
        }
      }

      updateEstimate();
    });

    updateEstimate();
  });
}

/**
 * Add/remove POS sale rows and estimate totals from the selected active items.
 */
function initPosForm() {
  const forms = document.querySelectorAll('[data-pos-form]');
  const currencyFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 2,
  });

  forms.forEach((form) => {
    const itemsContainer = form.querySelector('[data-pos-items]');
    const itemTemplate = form.querySelector('template[data-pos-item-template]');
    const estimate = form.querySelector('[data-pos-estimated-total]');

    if (!itemsContainer || !itemTemplate || !estimate) {
      return;
    }

    const updateEstimate = () => {
      let total = 0;

      itemsContainer.querySelectorAll('[data-pos-item-row]').forEach((row) => {
        const product = row.querySelector('[data-pos-product]');
        const quantity = Number(row.querySelector('[data-pos-qty]')?.value || 0);
        const price = Number(product?.selectedOptions[0]?.dataset.price || 0);
        const subtotal = Number.isFinite(quantity * price) ? quantity * price : 0;
        const subtotalElement = row.querySelector('[data-pos-subtotal]');
        const stockInfo = row.querySelector('[data-pos-stock-info]');
        const selectedOption = product?.selectedOptions[0];

        total += subtotal;
        if (subtotalElement) {
          subtotalElement.textContent = currencyFormatter.format(subtotal);
        }

        if (stockInfo && selectedOption?.dataset.itemType === 'physical') {
          stockInfo.textContent = `Stok tersedia: ${selectedOption.dataset.stock || 0}`;
        } else if (stockInfo && selectedOption?.dataset.itemType === 'creative_service') {
          stockInfo.textContent = 'Jasa kreatif tidak menggunakan stok fisik.';
        } else if (stockInfo) {
          stockInfo.textContent = 'Pilih item untuk melihat keterangan stok.';
        }
      });

      estimate.textContent = currencyFormatter.format(total);
    };

    form.addEventListener('click', (event) => {
      if (!(event.target instanceof Element)) {
        return;
      }

      if (event.target.closest('[data-add-pos-item]')) {
        const nextIndex = Number(form.dataset.nextIndex || 0);
        const newRow = itemTemplate.content.cloneNode(true);

        newRow.querySelectorAll('[name], [id], [for]').forEach((element) => {
          ['name', 'id', 'for'].forEach((attribute) => {
            const value = element.getAttribute(attribute);
            if (value) {
              element.setAttribute(attribute, value.replaceAll('__INDEX__', String(nextIndex)));
            }
          });
        });

        form.dataset.nextIndex = String(nextIndex + 1);
        itemsContainer.appendChild(newRow);
        updateEstimate();
        return;
      }

      const removeButton = event.target.closest('[data-remove-pos-item]');
      if (!removeButton) {
        return;
      }

      const row = removeButton.closest('[data-pos-item-row]');
      if (!row) {
        return;
      }

      const rows = itemsContainer.querySelectorAll('[data-pos-item-row]');
      if (rows.length === 1) {
        row.querySelector('[data-pos-product]').value = '';
        row.querySelector('[data-pos-qty]').value = '1';
      } else {
        row.remove();
      }

      updateEstimate();
    });

    form.addEventListener('input', updateEstimate);
    form.addEventListener('change', updateEstimate);
    updateEstimate();
  });
}
