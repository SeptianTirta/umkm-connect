document.addEventListener('DOMContentLoaded', () => {
  initToastSystem();
  initSidebarToggle();
  initConfirmModal();
  initCopyHelpers();
  initProductDetailPage();
  initPurchaseOrderForm();
  initSplitPosEngine();
  initPosForm();
});

const idrFormatter = new Intl.NumberFormat('id-ID', {
  style: 'currency',
  currency: 'IDR',
  maximumFractionDigits: 0,
});

function formatRupiah(value) {
  const num = Number(value);
  return idrFormatter.format(Number.isFinite(num) ? num : 0);
}

/* ==========================================================================
   Toast Notification System (Top-Right)
   ========================================================================== */
function getToastContainer() {
  let container = document.querySelector('[data-toast-container]');
  if (!container) {
    container = document.createElement('div');
    container.className = 'toast-container';
    container.setAttribute('data-toast-container', '');
    container.setAttribute('aria-live', 'polite');
    container.setAttribute('aria-atomic', 'false');
    document.body.appendChild(container);
  }
  return container;
}

function showToast({ title = '', message = '', type = 'info', duration = 4500 } = {}) {
  if (!message && !title) {
    return;
  }

  const container = getToastContainer();
  const toast = document.createElement('div');
  const safeType = ['success', 'error', 'warning', 'info'].includes(type) ? type : 'info';
  toast.className = `toast toast--${safeType}`;
  toast.setAttribute('role', safeType === 'error' ? 'alert' : 'status');

  const body = document.createElement('div');
  body.className = 'toast-body';

  if (title) {
    const titleEl = document.createElement('strong');
    titleEl.className = 'toast-title';
    titleEl.textContent = title;
    body.appendChild(titleEl);
  }

  if (message) {
    const msgEl = document.createElement('span');
    msgEl.className = 'toast-message';
    msgEl.textContent = message;
    body.appendChild(msgEl);
  }

  const closeBtn = document.createElement('button');
  closeBtn.type = 'button';
  closeBtn.className = 'toast-close';
  closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
  closeBtn.textContent = '×';

  const dismiss = () => {
    if (toast.isConnected) {
      toast.remove();
    }
  };

  closeBtn.addEventListener('click', dismiss);
  toast.appendChild(body);
  toast.appendChild(closeBtn);
  container.appendChild(toast);

  if (duration > 0) {
    window.setTimeout(dismiss, duration);
  }
}

window.UmkmToast = { show: showToast };

function initToastSystem() {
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
      const content = alertEl.querySelector('.alert-content')?.textContent?.trim();
      let type = 'info';
      let title = 'Informasi';

      if (alertEl.classList.contains('alert-success')) {
        type = 'success';
        title = 'Berhasil';
      } else if (alertEl.classList.contains('alert-error')) {
        type = 'error';
        title = 'Terjadi Kesalahan';
      } else if (alertEl.classList.contains('alert-warning')) {
        type = 'warning';
        title = 'Perhatian';
      }

      if (content) {
        const delay = parseInt(dismissAttr, 10) || 5000;
        showToast({ title, message: content, type, duration: delay });
        alertEl.remove();
      }
    }
  });
}

/* ==========================================================================
   Sidebar Drawer Toggle
   ========================================================================== */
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

/* ==========================================================================
   Accessible Custom Confirmation Modal (Replaces window.confirm)
   ========================================================================== */
let activeModalState = null;

function ensureConfirmModal() {
  let backdrop = document.querySelector('[data-confirm-modal]');
  if (backdrop) {
    return backdrop;
  }

  backdrop = document.createElement('div');
  backdrop.className = 'modal-backdrop';
  backdrop.setAttribute('data-confirm-modal', '');
  backdrop.hidden = true;

  backdrop.innerHTML = `
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="umkm-modal-title">
      <div class="modal-header">
        <h2 class="modal-title" id="umkm-modal-title" data-modal-title>Konfirmasi Aksi</h2>
        <button type="button" class="toast-close" aria-label="Tutup modal" data-modal-cancel>&times;</button>
      </div>
      <div class="modal-body">
        <p data-modal-message></p>
        <dl class="modal-summary-list is-hidden" data-modal-summary></dl>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-modal-cancel>Batal</button>
        <button type="button" class="btn btn-accent" data-modal-confirm>Ya, Lanjutkan</button>
      </div>
    </div>
  `;

  document.body.appendChild(backdrop);

  const closeModal = () => {
    backdrop.hidden = true;
    const prevFocus = activeModalState?.previousFocus;
    activeModalState = null;
    if (prevFocus instanceof HTMLElement && prevFocus.isConnected) {
      prevFocus.focus();
    }
  };

  backdrop.addEventListener('click', (event) => {
    if (event.target === backdrop) {
      closeModal();
    }
  });

  backdrop.querySelectorAll('[data-modal-cancel]').forEach((btn) => {
    btn.addEventListener('click', closeModal);
  });

  backdrop.querySelector('[data-modal-confirm]').addEventListener('click', () => {
    const callback = activeModalState?.onConfirm;
    closeModal();
    if (typeof callback === 'function') {
      callback();
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !backdrop.hidden) {
      event.preventDefault();
      closeModal();
    }
  });

  return backdrop;
}

function openConfirmModal({
  title = 'Konfirmasi Tindakan',
  message = '',
  summaryRows = [],
  confirmLabel = 'Ya, Lanjutkan',
  confirmVariant = 'btn-accent',
  onConfirm = null,
} = {}) {
  const backdrop = ensureConfirmModal();
  const titleEl = backdrop.querySelector('[data-modal-title]');
  const messageEl = backdrop.querySelector('[data-modal-message]');
  const summaryEl = backdrop.querySelector('[data-modal-summary]');
  const confirmBtn = backdrop.querySelector('[data-modal-confirm]');
  const cancelBtn = backdrop.querySelectorAll('[data-modal-cancel]')[1];

  titleEl.textContent = title;
  messageEl.textContent = message;
  confirmBtn.textContent = confirmLabel;
  confirmBtn.className = `btn ${confirmVariant}`;

  summaryEl.innerHTML = '';
  if (Array.isArray(summaryRows) && summaryRows.length > 0) {
    summaryRows.forEach(({ label, value }) => {
      const row = document.createElement('div');
      row.className = 'modal-summary-row';
      const dt = document.createElement('dt');
      dt.className = 'text-muted';
      dt.textContent = label;
      const dd = document.createElement('dd');
      dd.className = 'font-bold';
      dd.textContent = value;
      row.appendChild(dt);
      row.appendChild(dd);
      summaryEl.appendChild(row);
    });
    summaryEl.classList.remove('is-hidden');
  } else {
    summaryEl.classList.add('is-hidden');
  }

  activeModalState = {
    onConfirm,
    previousFocus: document.activeElement,
  };

  backdrop.hidden = false;
  if (cancelBtn instanceof HTMLElement) {
    cancelBtn.focus();
  }
}

window.UmkmModal = { confirm: openConfirmModal };

function initConfirmActions() {
  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) {
      return;
    }

    if (form.dataset.confirmed === 'true') {
      delete form.dataset.confirmed;
      return;
    }

    const message = form.getAttribute('data-confirm');
    if (!message) {
      return;
    }

    event.preventDefault();
    const isDestructive = Boolean(form.querySelector('.btn-danger'));
    openConfirmModal({
      title: form.getAttribute('data-confirm-title') || 'Konfirmasi Tindakan',
      message,
      confirmLabel: form.getAttribute('data-confirm-label') || (isDestructive ? 'Ya, Hapus / Batalkan' : 'Ya, Lanjutkan'),
      confirmVariant: isDestructive ? 'btn-danger' : 'btn-accent',
      onConfirm: () => {
        form.dataset.confirmed = 'true';
        form.submit();
      },
    });
  });

  document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target.closest('[data-confirm]') : null;
    if (!target || target instanceof HTMLFormElement) {
      return;
    }

    if (target.dataset.confirmed === 'true') {
      delete target.dataset.confirmed;
      return;
    }

    const message = target.getAttribute('data-confirm');
    if (!message) {
      return;
    }

    event.preventDefault();
    openConfirmModal({
      title: target.getAttribute('data-confirm-title') || 'Konfirmasi Tindakan',
      message,
      confirmLabel: target.getAttribute('data-confirm-label') || 'Ya, Lanjutkan',
      confirmVariant: target.classList.contains('btn-danger') ? 'btn-danger' : 'btn-accent',
      onConfirm: () => {
        if (target instanceof HTMLAnchorElement && target.href) {
          window.location.href = target.href;
          return;
        }
        const form = target.closest('form');
        if (form instanceof HTMLFormElement) {
          form.dataset.confirmed = 'true';
          form.submit();
          return;
        }
        target.dataset.confirmed = 'true';
        target.click();
      },
    });
  });
}

function initConfirmModal() {
  initConfirmActions();
}

/* ==========================================================================
   Copy-to-Clipboard Helper ([data-copy])
   ========================================================================== */
function initCopyHelpers() {
  document.addEventListener('click', async (event) => {
    const btn = event.target instanceof Element ? event.target.closest('[data-copy]') : null;
    if (!btn) {
      return;
    }

    const text = btn.getAttribute('data-copy');
    const label = btn.getAttribute('data-copy-label') || 'Teks';
    if (!text) {
      return;
    }

    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(text);
      } else {
        const helper = document.createElement('textarea');
        helper.value = text;
        helper.setAttribute('readonly', '');
        helper.className = 'sr-only';
        document.body.appendChild(helper);
        helper.select();
        document.execCommand('copy');
        helper.remove();
      }

      showToast({
        title: 'Berhasil Disalin',
        message: `${label} (${text}) siap ditempel.`,
        type: 'success',
      });
    } catch {
      showToast({
        title: 'Gagal Menyalin',
        message: 'Silakan salin nomor secara manual.',
        type: 'warning',
      });
    }
  });
}

/* ==========================================================================
   Product Detail Tabs & Quantity Stepper
   ========================================================================== */
function initProductDetailPage() {
  // Interactive Tabs
  const tabContainers = document.querySelectorAll('[data-detail-tabs]');
  tabContainers.forEach((container) => {
    const buttons = Array.from(container.querySelectorAll('[data-detail-tab]'));
    const panels = Array.from(container.querySelectorAll('[data-detail-panel]'));

    const activateTab = (tabName) => {
      buttons.forEach((btn) => {
        const active = btn.getAttribute('data-detail-tab') === tabName;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
      });

      panels.forEach((panel) => {
        const active = panel.getAttribute('data-detail-panel') === tabName;
        panel.classList.toggle('is-hidden', !active);
        panel.hidden = !active;
      });
    };

    buttons.forEach((btn, idx) => {
      btn.addEventListener('click', () => {
        activateTab(btn.getAttribute('data-detail-tab'));
      });

      btn.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight') {
          const next = buttons[(idx + 1) % buttons.length];
          next.focus();
          activateTab(next.getAttribute('data-detail-tab'));
        } else if (event.key === 'ArrowLeft') {
          const prev = buttons[(idx - 1 + buttons.length) % buttons.length];
          prev.focus();
          activateTab(prev.getAttribute('data-detail-tab'));
        }
      });
    });
  });

  // Quantity Stepper & Live Subtotal Estimator
  const steppers = document.querySelectorAll('[data-qty-stepper]');
  steppers.forEach((stepper) => {
    const input = stepper.querySelector('[data-qty-input]');
    const decBtn = stepper.querySelector('[data-qty-dec]');
    const incBtn = stepper.querySelector('[data-qty-inc]');
    const form = stepper.closest('form');
    const subtotalEl = form?.querySelector('[data-qty-subtotal]');
    const unitPrice = Number(stepper.getAttribute('data-unit-price') || 0);
    const maxStockAttr = stepper.getAttribute('data-max-stock');
    const maxStock = maxStockAttr !== null && maxStockAttr !== '' ? parseInt(maxStockAttr, 10) : null;

    if (!input) {
      return;
    }

    const syncStepper = () => {
      let qty = parseInt(input.value, 10);
      if (!Number.isFinite(qty) || qty < 1) {
        qty = 1;
      }

      if (maxStock !== null && maxStock > 0 && qty > maxStock) {
        qty = maxStock;
        showToast({
          title: 'Batas Stok Tercapai',
          message: `Stok tersedia saat ini adalah ${maxStock}.`,
          type: 'warning',
        });
      }

      input.value = String(qty);

      if (decBtn) {
        decBtn.disabled = qty <= 1;
      }
      if (incBtn && maxStock !== null && maxStock > 0) {
        incBtn.disabled = qty >= maxStock;
      }
      if (subtotalEl) {
        subtotalEl.textContent = formatRupiah(qty * unitPrice);
      }
    };

    decBtn?.addEventListener('click', () => {
      const current = parseInt(input.value, 10) || 1;
      input.value = String(Math.max(1, current - 1));
      syncStepper();
    });

    incBtn?.addEventListener('click', () => {
      const current = parseInt(input.value, 10) || 1;
      input.value = String(current + 1);
      syncStepper();
    });

    input.addEventListener('input', syncStepper);
    input.addEventListener('change', syncStepper);
    syncStepper();
  });
}

/* ==========================================================================
   Purchase Order Dynamic Form
   ========================================================================== */
function initPurchaseOrderForm() {
  const forms = document.querySelectorAll('[data-purchase-order-form]');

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
          subtotalElement.textContent = formatRupiah(subtotal);
        }
      });

      estimate.textContent = formatRupiah(total);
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

/* ==========================================================================
   Interactive Split-Screen Quick POS Engine
   ========================================================================== */
function initSplitPosEngine() {
  const workspace = document.querySelector('[data-pos-workspace]');
  if (!workspace) {
    return;
  }

  const form = workspace.querySelector('[data-pos-checkout-form]');
  const searchInput = workspace.querySelector('[data-pos-search]');
  const filterTabs = Array.from(workspace.querySelectorAll('[data-pos-filter-tab]'));
  const productCards = Array.from(workspace.querySelectorAll('[data-pos-card]'));
  const emptyFilterNotice = workspace.querySelector('[data-pos-filter-empty]');
  const cartListEl = workspace.querySelector('[data-pos-cart-list]');
  const cartEmptyEl = workspace.querySelector('[data-pos-cart-empty]');
  const hiddenInputsEl = workspace.querySelector('[data-pos-hidden-inputs]');
  const itemsCountEl = workspace.querySelector('[data-pos-items-count]');
  const subtotalEl = workspace.querySelector('[data-pos-subtotal-total]');
  const grandTotalEl = workspace.querySelector('[data-pos-grand-total]');
  const methodSelect = workspace.querySelector('[data-pos-payment-select]');
  const methodButtons = Array.from(workspace.querySelectorAll('[data-pos-method-btn]'));
  const customerSelect = workspace.querySelector('#customer-id');
  const submitBtn = workspace.querySelector('[data-pos-submit-btn]');

  if (!form || !cartListEl || !hiddenInputsEl) {
    return;
  }

  // Build product dictionary from rendered cards
  const productMap = new Map();
  productCards.forEach((card) => {
    const id = Number(card.dataset.productId);
    productMap.set(id, {
      id,
      name: card.dataset.productName || 'Produk',
      price: Number(card.dataset.productPrice || 0),
      itemType: card.dataset.itemType || 'physical',
      stock: Number(card.dataset.stock || 0),
      unit: card.dataset.unit || 'pcs',
      categoryId: String(card.dataset.categoryId || ''),
      card,
    });
  });

  // Cart state: Map<productId, qty>
  const cart = new Map();
  try {
    const initialRaw = workspace.getAttribute('data-initial-items');
    if (initialRaw) {
      const initialItems = JSON.parse(initialRaw);
      if (Array.isArray(initialItems)) {
        initialItems.forEach((item) => {
          const pid = Number(item?.product_id);
          const qty = Number(item?.qty || 0);
          if (pid > 0 && qty > 0 && productMap.has(pid)) {
            cart.set(pid, qty);
          }
        });
      }
    }
  } catch {
    // Ignore malformed initial items
  }

  let activeFilter = 'all';

  const applyCatalogFilter = () => {
    const keyword = (searchInput?.value || '').trim().toLowerCase();
    let visibleCount = 0;

    productCards.forEach((card) => {
      const name = (card.dataset.productName || '').toLowerCase();
      const itemType = card.dataset.itemType || '';
      const categoryId = String(card.dataset.categoryId || '');

      const matchesKeyword = !keyword || name.includes(keyword);
      let matchesTab = true;
      if (activeFilter === 'physical' || activeFilter === 'creative_service') {
        matchesTab = itemType === activeFilter;
      } else if (activeFilter.startsWith('cat:')) {
        matchesTab = categoryId === activeFilter.slice(4);
      }

      const visible = matchesKeyword && matchesTab;
      card.classList.toggle('is-hidden', !visible);
      if (visible) {
        visibleCount += 1;
      }
    });

    if (emptyFilterNotice) {
      emptyFilterNotice.classList.toggle('is-hidden', visibleCount > 0);
    }
  };

  const syncPaymentMethodUi = (value) => {
    if (methodSelect && methodSelect.value !== value) {
      methodSelect.value = value;
    }
    methodButtons.forEach((btn) => {
      const active = btn.getAttribute('data-pos-method-btn') === value;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
  };

  const renderCart = () => {
    cartListEl.innerHTML = '';
    hiddenInputsEl.innerHTML = '';

    let totalQty = 0;
    let totalAmount = 0;
    let index = 0;

    // Reset card UI state
    productMap.forEach((prod) => {
      const qty = cart.get(prod.id) || 0;
      const card = prod.card;
      const addBtn = card.querySelector('[data-pos-card-add]');
      const stepper = card.querySelector('[data-pos-card-stepper]');
      const qtyDisplay = card.querySelector('[data-pos-card-qty]');

      card.classList.toggle('is-in-cart', qty > 0);
      if (addBtn) {
        addBtn.classList.toggle('is-hidden', qty > 0);
      }
      if (stepper) {
        stepper.classList.toggle('is-hidden', qty <= 0);
      }
      if (qtyDisplay) {
        qtyDisplay.textContent = String(qty);
      }
    });

    cart.forEach((qty, productId) => {
      const prod = productMap.get(productId);
      if (!prod || qty <= 0) {
        return;
      }

      const lineSubtotal = prod.price * qty;
      totalQty += qty;
      totalAmount += lineSubtotal;

      // Render hidden form inputs compatible with StorePosOrderRequest (items[index][product_id], items[index][qty])
      const pidInput = document.createElement('input');
      pidInput.type = 'hidden';
      pidInput.name = `items[${index}][product_id]`;
      pidInput.value = String(prod.id);

      const qtyInput = document.createElement('input');
      qtyInput.type = 'hidden';
      qtyInput.name = `items[${index}][qty]`;
      qtyInput.value = String(qty);

      hiddenInputsEl.appendChild(pidInput);
      hiddenInputsEl.appendChild(qtyInput);
      index += 1;

      // Render cart row
      const row = document.createElement('div');
      row.className = 'pos-cart-item';
      row.innerHTML = `
        <div class="pos-cart-item-top">
          <div>
            <strong>${escapeHtml(prod.name)}</strong>
            <div class="text-xs text-muted">${formatRupiah(prod.price)} / ${escapeHtml(prod.unit)}</div>
          </div>
          <button type="button" class="toast-close" aria-label="Hapus ${escapeHtml(prod.name)}" data-pos-cart-remove="${prod.id}">&times;</button>
        </div>
        <div class="pos-cart-item-bottom">
          <div class="qty-stepper">
            <button type="button" class="qty-stepper-btn" aria-label="Kurangi ${escapeHtml(prod.name)}" data-pos-cart-dec="${prod.id}">-</button>
            <span class="qty-stepper-input flex-center justify-center">${qty}</span>
            <button type="button" class="qty-stepper-btn" aria-label="Tambah ${escapeHtml(prod.name)}" data-pos-cart-inc="${prod.id}">+</button>
          </div>
          <strong class="text-primary">${formatRupiah(lineSubtotal)}</strong>
        </div>
      `;
      cartListEl.appendChild(row);
    });

    if (cartEmptyEl) {
      cartEmptyEl.classList.toggle('is-hidden', totalQty > 0);
    }
    if (itemsCountEl) {
      itemsCountEl.textContent = `${totalQty} item`;
    }
    if (subtotalEl) {
      subtotalEl.textContent = formatRupiah(totalAmount);
    }
    if (grandTotalEl) {
      grandTotalEl.textContent = formatRupiah(totalAmount);
    }
    if (submitBtn) {
      submitBtn.disabled = totalQty === 0;
    }
  };

  const setItemQty = (productId, nextQty, announceAdd = false) => {
    const prod = productMap.get(productId);
    if (!prod) {
      return;
    }

    if (nextQty <= 0) {
      cart.delete(productId);
      renderCart();
      return;
    }

    if (prod.itemType === 'physical' && nextQty > prod.stock) {
      showToast({
        title: 'Stok Tidak Cukup',
        message: `${prod.name} tersisa ${prod.stock} ${prod.unit}.`,
        type: 'warning',
      });
      return;
    }

    cart.set(productId, nextQty);
    renderCart();

    if (announceAdd) {
      showToast({
        title: 'Ditambahkan ke Kasir',
        message: `${prod.name} masuk ke keranjang transaksi.`,
        type: 'success',
        duration: 2400,
      });
    }
  };

  // Event bindings
  filterTabs.forEach((tab) => {
    tab.addEventListener('click', () => {
      activeFilter = tab.getAttribute('data-pos-filter-tab') || 'all';
      filterTabs.forEach((t) => {
        const active = t === tab;
        t.classList.toggle('is-active', active);
        t.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      applyCatalogFilter();
    });
  });

  if (searchInput) {
    searchInput.addEventListener('input', applyCatalogFilter);
  }

  workspace.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;
    if (!target) {
      return;
    }

    const addBtn = target.closest('[data-pos-card-add]');
    if (addBtn) {
      const card = addBtn.closest('[data-pos-card]');
      const pid = Number(card?.dataset.productId || 0);
      setItemQty(pid, (cart.get(pid) || 0) + 1, true);
      return;
    }

    const incCardBtn = target.closest('[data-pos-card-inc]');
    if (incCardBtn) {
      const card = incCardBtn.closest('[data-pos-card]');
      const pid = Number(card?.dataset.productId || 0);
      setItemQty(pid, (cart.get(pid) || 0) + 1);
      return;
    }

    const decCardBtn = target.closest('[data-pos-card-dec]');
    if (decCardBtn) {
      const card = decCardBtn.closest('[data-pos-card]');
      const pid = Number(card?.dataset.productId || 0);
      setItemQty(pid, (cart.get(pid) || 0) - 1);
      return;
    }

    const incCartBtn = target.closest('[data-pos-cart-inc]');
    if (incCartBtn) {
      const pid = Number(incCartBtn.getAttribute('data-pos-cart-inc'));
      setItemQty(pid, (cart.get(pid) || 0) + 1);
      return;
    }

    const decCartBtn = target.closest('[data-pos-cart-dec]');
    if (decCartBtn) {
      const pid = Number(decCartBtn.getAttribute('data-pos-cart-dec'));
      setItemQty(pid, (cart.get(pid) || 0) - 1);
      return;
    }

    const removeCartBtn = target.closest('[data-pos-cart-remove]');
    if (removeCartBtn) {
      const pid = Number(removeCartBtn.getAttribute('data-pos-cart-remove'));
      setItemQty(pid, 0);
      return;
    }

    const methodBtn = target.closest('[data-pos-method-btn]');
    if (methodBtn) {
      syncPaymentMethodUi(methodBtn.getAttribute('data-pos-method-btn') || 'cash');
    }
  });

  methodSelect?.addEventListener('change', () => {
    syncPaymentMethodUi(methodSelect.value);
  });

  form.addEventListener('submit', (event) => {
    if (form.dataset.confirmed === 'true') {
      delete form.dataset.confirmed;
      return;
    }

    event.preventDefault();

    if (cart.size === 0) {
      showToast({
        title: 'Keranjang Kosong',
        message: 'Pilih minimal 1 produk atau jasa terlebih dahulu.',
        type: 'warning',
      });
      return;
    }

    const method = methodSelect?.value || '';
    if (!method) {
      showToast({
        title: 'Pilih Metode Pembayaran',
        message: 'Silakan pilih Tunai, QRIS, atau Transfer Manual.',
        type: 'warning',
      });
      return;
    }

    const methodLabels = {
      cash: 'Tunai (Cash)',
      qris: 'QRIS Instan',
      manual_transfer: 'Transfer Manual',
    };

    const customerLabel = customerSelect?.selectedOptions[0]?.textContent?.trim() || 'Pelanggan umum / walk-in';
    let totalAmount = 0;
    let totalQty = 0;
    cart.forEach((qty, pid) => {
      const prod = productMap.get(pid);
      if (prod) {
        totalQty += qty;
        totalAmount += prod.price * qty;
      }
    });

    openConfirmModal({
      title: 'Konfirmasi Pembayaran POS',
      message: 'Pastikan rincian transaksi di bawah ini sudah sesuai sebelum disimpan.',
      summaryRows: [
        { label: 'Pelanggan', value: customerLabel },
        { label: 'Metode Pembayaran', value: methodLabels[method] || method },
        { label: 'Jumlah Item', value: `${totalQty} item` },
        { label: 'Total Tagihan', value: formatRupiah(totalAmount) },
      ],
      confirmLabel: 'Selesaikan & Simpan Transaksi',
      confirmVariant: 'btn-accent',
      onConfirm: () => {
        form.dataset.confirmed = 'true';
        form.submit();
      },
    });
  });

  syncPaymentMethodUi(methodSelect?.value || 'cash');
  applyCatalogFilter();
  renderCart();
}

function escapeHtml(value) {
  return String(value)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');
}

/* ==========================================================================
   Legacy POS Form Fallback (only active if [data-pos-form] exists)
   ========================================================================== */
function initPosForm() {
  const forms = document.querySelectorAll('[data-pos-form]');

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
          subtotalElement.textContent = formatRupiah(subtotal);
        }

        if (stockInfo && selectedOption?.dataset.itemType === 'physical') {
          stockInfo.textContent = `Stok tersedia: ${selectedOption.dataset.stock || 0}`;
        } else if (stockInfo && selectedOption?.dataset.itemType === 'creative_service') {
          stockInfo.textContent = 'Jasa kreatif tidak menggunakan stok fisik.';
        } else if (stockInfo) {
          stockInfo.textContent = 'Pilih item untuk melihat keterangan stok.';
        }
      });

      estimate.textContent = formatRupiah(total);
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
