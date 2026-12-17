/**
 * KT Shop Admin - Dashboard Chart.js, Kiểm tra trùng IMEI real-time, Nhập/Xuất kho IMEI, Cập nhật đơn & Phản hồi đánh giá
 */
(function (window, document) {
  'use strict';

  const { hienToast, chongXss, dinhDangTienVnd } = window.KTTienIch;
  const THEME_STORAGE_KEY = 'ktshop_theme';

  // 0. HỆ THỐNG CHẾ ĐỘ SÁNG / TỐI QUẢN TRỊ + ĐỒNG BỘ CHART.JS ĐỘNG
  function layThemeHienTai() {
    const attr = document.documentElement.getAttribute('data-theme');
    if (attr === 'dark' || attr === 'light') return attr;
    try {
      const saved = window.localStorage.getItem(THEME_STORAGE_KEY);
      if (saved === 'dark' || saved === 'light') return saved;
    } catch (_) {}
    return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }

  function dongBoNutTheme(theme) {
    const laToi = theme === 'dark';
    const nhanTooltip = laToi ? 'Chuyển sang chế độ sáng' : 'Chuyển sang chế độ tối';
    document.querySelectorAll('.js-kt-theme-toggle').forEach(btn => {
      btn.setAttribute('aria-pressed', laToi ? 'true' : 'false');
      btn.setAttribute('aria-label', nhanTooltip);
      btn.setAttribute('title', nhanTooltip);
      btn.setAttribute('data-bs-original-title', nhanTooltip);
      const ico = btn.querySelector('i');
      if (ico) {
        ico.classList.remove('ph-moon', 'ph-sun', 'ph-fill', 'ph-duotone');
        ico.classList.add('ph', laToi ? 'ph-sun' : 'ph-moon');
      }
      if (window.bootstrap && window.bootstrap.Tooltip) {
        const tip = window.bootstrap.Tooltip.getInstance(btn);
        if (tip && typeof tip.setContent === 'function') {
          tip.setContent({ '.tooltip-inner': nhanTooltip });
        }
      }
    });
  }

  function apDungTheme(theme, luuStorage = true) {
    const t = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', t);
    document.documentElement.setAttribute('data-bs-theme', t);
    if (luuStorage) {
      try {
        window.localStorage.setItem(THEME_STORAGE_KEY, t);
      } catch (_) {}
    }
    dongBoNutTheme(t);
    window.dispatchEvent(new CustomEvent('ktshop:themechange', { detail: { theme: t } }));
    return t;
  }

  function chuyenDoiTheme() {
    return apDungTheme(layThemeHienTai() === 'dark' ? 'light' : 'dark', true);
  }

  function layBangMauBieuDo(theme) {
    const laToi = theme === 'dark';
    return {
      text: laToi ? '#94A3B8' : '#475569',
      legend: laToi ? '#F1F5F9' : '#0F172A',
      grid: laToi ? 'rgba(255, 255, 255, 0.09)' : 'rgba(15, 23, 42, 0.08)',
      tooltipBg: laToi ? '#1A2438' : '#0B1120',
      tooltipBorder: laToi ? 'rgba(252, 173, 56, 0.32)' : 'rgba(255, 255, 255, 0.14)',
      tooltipTitle: '#F1F5F9',
      tooltipBody: '#CBD5E1',
      lineColor: laToi ? '#E45742' : '#C23C28',
      lineFill: laToi ? 'rgba(228, 87, 66, 0.22)' : 'rgba(228, 87, 66, 0.14)',
      pointBg: laToi ? '#FCAD38' : '#972828',
      barColor: laToi ? '#EB7F31' : '#972828',
      barHover: laToi ? '#FCAD38' : '#E45742',
    };
  }

  function capNhatMauBieuDo(chart, loai, theme) {
    if (!chart) return;
    const p = layBangMauBieuDo(theme);
    if (chart.options?.plugins?.legend?.labels) {
      chart.options.plugins.legend.labels.color = p.legend;
    }
    if (chart.options?.plugins?.tooltip) {
      chart.options.plugins.tooltip.backgroundColor = p.tooltipBg;
      chart.options.plugins.tooltip.borderColor = p.tooltipBorder;
      chart.options.plugins.tooltip.titleColor = p.tooltipTitle;
      chart.options.plugins.tooltip.bodyColor = p.tooltipBody;
    }
    if (chart.options?.scales?.x) {
      if (chart.options.scales.x.ticks) chart.options.scales.x.ticks.color = p.text;
      if (chart.options.scales.x.grid) chart.options.scales.x.grid.color = p.grid;
    }
    if (chart.options?.scales?.y) {
      if (chart.options.scales.y.ticks) chart.options.scales.y.ticks.color = p.text;
      if (chart.options.scales.y.grid) chart.options.scales.y.grid.color = p.grid;
    }
    const ds = chart.data?.datasets?.[0];
    const meta = typeof chart.getDatasetMeta === 'function' ? chart.getDatasetMeta(0) : null;
    if (loai === 'line' && ds) {
      ds.borderColor = p.lineColor;
      ds.backgroundColor = p.lineFill;
      ds.pointBackgroundColor = p.pointBg;
      ds.pointBorderColor = p.lineColor;
      if (meta?.dataset?.options) {
        meta.dataset.options.borderColor = p.lineColor;
        meta.dataset.options.backgroundColor = p.lineFill;
      }
      if (Array.isArray(meta?.data)) {
        meta.data.forEach(pt => {
          if (pt?.options) {
            pt.options.backgroundColor = p.pointBg;
            pt.options.borderColor = p.lineColor;
          }
        });
      }
    }
    if (loai === 'bar' && ds) {
      ds.backgroundColor = p.barColor;
      ds.borderColor = p.barColor;
      ds.hoverBackgroundColor = p.barHover;
      if (Array.isArray(meta?.data)) {
        meta.data.forEach(bar => {
          if (bar?.options) {
            bar.options.backgroundColor = p.barColor;
            bar.options.borderColor = p.barColor;
          }
        });
      }
    }
    if (typeof chart.stop === 'function') chart.stop();
    chart.update('none');
  }

  window.KTQuanTriTheme = { layThemeHienTai, apDungTheme, chuyenDoiTheme };

  document.addEventListener('DOMContentLoaded', () => {
    dongBoNutTheme(layThemeHienTai());

    if (window.bootstrap && window.bootstrap.Tooltip) {
      document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
        if (!window.bootstrap.Tooltip.getInstance(el)) {
          new window.bootstrap.Tooltip(el, { trigger: 'hover focus' });
        }
      });
    }

    document.addEventListener('click', (e) => {
      const btn = e.target.closest('.js-kt-theme-toggle');
      if (!btn) return;
      e.preventDefault();
      if (window.bootstrap && window.bootstrap.Tooltip) {
        window.bootstrap.Tooltip.getInstance(btn)?.hide();
      }
      chuyenDoiTheme();
    });

    window.addEventListener('storage', (e) => {
      if (e.key === THEME_STORAGE_KEY && (e.newValue === 'dark' || e.newValue === 'light')) {
        apDungTheme(e.newValue, false);
      }
    });

    // 1. BIỂU ĐỒ DOANH THU & TOP BÁN CHẠY TRÊN DASHBOARD (API /api/v1/quan-tri/thong-ke)
    let chartDoanhThu = null;
    let chartBanChay = null;

    window.addEventListener('ktshop:themechange', (e) => {
      const nextTheme = e?.detail?.theme || layThemeHienTai();
      capNhatMauBieuDo(chartDoanhThu, 'line', nextTheme);
      capNhatMauBieuDo(chartBanChay, 'bar', nextTheme);
    });

    const revCanvas = document.getElementById('qt-chart-doanh-thu');
    if (revCanvas && window.Chart) {
      window.KTApi.get('/api/v1/quan-tri/thong-ke?so_ngay=30', { imLangLoi: true })
        .then(res => {
          const d = res.du_lieu || {};
          const dtNgay = d.doanh_thu_theo_ngay || [];
          const p = layBangMauBieuDo(layThemeHienTai());

          chartDoanhThu = new window.Chart(revCanvas, {
            type: 'line',
            data: {
              labels: dtNgay.map(x => x.ngay),
              datasets: [{
                label: 'Doanh thu đã giao (VNĐ)',
                data: dtNgay.map(x => x.doanh_thu),
                borderColor: p.lineColor,
                backgroundColor: p.lineFill,
                pointBackgroundColor: p.pointBg,
                pointBorderColor: p.lineColor,
                fill: true,
                tension: 0.3,
              }],
            },
            options: {
              responsive: true,
              plugins: {
                legend: {
                  display: true,
                  labels: { color: p.legend },
                },
                tooltip: {
                  backgroundColor: p.tooltipBg,
                  borderColor: p.tooltipBorder,
                  borderWidth: 1,
                  titleColor: p.tooltipTitle,
                  bodyColor: p.tooltipBody,
                },
              },
              scales: {
                x: {
                  ticks: { color: p.text },
                  grid: { color: p.grid },
                },
                y: {
                  beginAtZero: true,
                  ticks: { color: p.text },
                  grid: { color: p.grid },
                },
              },
            },
          });

          const topCanvas = document.getElementById('qt-chart-ban-chay');
          const topList = d.san_pham_ban_chay || [];
          if (topCanvas && topList.length > 0) {
            chartBanChay = new window.Chart(topCanvas, {
              type: 'bar',
              data: {
                labels: topList.map(x => x.ten_san_pham),
                datasets: [{
                  label: 'Số lượng bán',
                  data: topList.map(x => x.so_luong_ban),
                  backgroundColor: p.barColor,
                  borderColor: p.barColor,
                  hoverBackgroundColor: p.barHover,
                  borderRadius: 6,
                }],
              },
              options: {
                responsive: true,
                indexAxis: 'y',
                plugins: {
                  legend: {
                    display: true,
                    labels: { color: p.legend },
                  },
                  tooltip: {
                    backgroundColor: p.tooltipBg,
                    borderColor: p.tooltipBorder,
                    borderWidth: 1,
                    titleColor: p.tooltipTitle,
                    bodyColor: p.tooltipBody,
                  },
                },
                scales: {
                  x: {
                    beginAtZero: true,
                    ticks: { color: p.text, precision: 0, stepSize: 1 },
                    grid: { color: p.grid },
                  },
                  y: {
                    ticks: { color: p.text },
                    grid: { color: p.grid },
                  },
                },
              },
            });
          }
        })
        .catch(() => {});
    }

    // 2. CẬP NHẬT TRẠNG THÁI ĐƠN HÀNG TỨC THÌ (KHÔNG RELOAD)
    document.querySelectorAll('.qt-select-trang-thai-don').forEach(sel => {
      sel.addEventListener('change', async () => {
        const orderId = sel.getAttribute('data-order-id');
        const newStatus = sel.value;
        try {
          const res = await window.KTApi.patch(`/api/v1/quan-tri/don-hang/${orderId}/trang-thai`, {
            order_status: newStatus,
          });
          const badge = document.querySelector(`[data-order-badge="${orderId}"]`);
          if (badge && res.du_lieu) {
            badge.className = 'huy-hieu ' + res.du_lieu.trang_thai_don_lop;
            badge.textContent = res.du_lieu.trang_thai_don_nhan;
          }
          hienToast(res.thong_bao, 'thanh-cong');
        } catch (_) {}
      });
    });

    // 3. PHẢN HỒI ĐÁNH GIÁ KHÁCH HÀNG TỨC THÌ
    document.querySelectorAll('.qt-form-phan-hoi-dg').forEach(form => {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = form.getAttribute('data-review-id');
        const reply = form.querySelector('[name="admin_reply"]').value;
        const status = form.querySelector('[name="status"]').value;
        try {
          const res = await window.KTApi.patch(`/api/v1/quan-tri/danh-gia/${id}/phan-hoi`, {
            admin_reply: reply,
            status,
          });
          hienToast(res.thong_bao, 'thanh-cong');
        } catch (_) {}
      });
    });

    // 4. PHIẾU NHẬP KHO HÀNG LOẠT IMEI + KIỂM TRA TRÙNG REAL-TIME
    const formNhap = document.getElementById('qt-form-nhap-kho');
    if (formNhap) {
      const boxKiemTra = document.getElementById('qt-ket-qua-kiem-tra-imei');
      const txtImei = document.getElementById('qt-textarea-imeis');

      document.getElementById('qt-btn-kiem-tra-imei')?.addEventListener('click', async () => {
        const text = txtImei?.value || '';
        if (!text.trim()) {
          hienToast('Vui lòng dán ít nhất 1 mã IMEI để kiểm tra.', 'canh-bao');
          return;
        }
        try {
          const res = await window.KTApi.post('/api/v1/quan-tri/imei/kiem-tra-trung', { imeis: text });
          const d = res.du_lieu;
          if (!boxKiemTra) return;
          if (d.co_loi) {
            boxKiemTra.innerHTML = `
              <div class="qt-ket-qua-box loi">
                <strong>Phát hiện lỗi IMEI:</strong><br>
                ${d.trung_trong_db.length ? `• Đã có trong CSDL (${d.trung_trong_db.length}): <code>${chongXss(d.trung_trong_db.join(', '))}</code><br>` : ''}
                ${d.trung_trong_danh_sach.length ? `• Trùng trong ô nhập (${d.trung_trong_danh_sach.length}): <code>${chongXss(d.trung_trong_danh_sach.join(', '))}</code><br>` : ''}
                ${d.sai_dinh_dang.length ? `• Sai định dạng (${d.sai_dinh_dang.length}): <code>${chongXss(d.sai_dinh_dang.join(', '))}</code>` : ''}
              </div>`;
          } else {
            boxKiemTra.innerHTML = `
              <div class="qt-ket-qua-box thanh-cong">
                Hợp lệ 100%! Sẵn sàng nhập <strong>${d.hop_le_count}</strong> mã IMEI mới vào kho.
              </div>`;
          }
        } catch (_) {}
      });

      document.getElementById('qt-btn-sinh-imei-mau')?.addEventListener('click', () => {
        const base = Math.floor(Date.now() / 1000).toString().slice(-6);
        const lines = [];
        for (let i = 1; i <= 5; i++) {
          lines.push(`359988${base}${String(i).padStart(3, '0')},SN${base}${i}`);
        }
        if (txtImei) txtImei.value = lines.join('\n');
        document.getElementById('qt-btn-kiem-tra-imei')?.click();
      });

      formNhap.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(formNhap);
        try {
          const res = await window.KTApi.post('/api/v1/quan-tri/nhap-kho', {
            supplier_id: Number(fd.get('supplier_id')),
            warehouse_id: Number(fd.get('warehouse_id')),
            note: String(fd.get('note') || ''),
            items: [{
              variant_id: Number(fd.get('variant_id')),
              unit_cost: Number(fd.get('unit_cost')),
              imeis: String(fd.get('imeis') || ''),
            }],
          });
          hienToast(res.thong_bao, 'thanh-cong');
          setTimeout(() => { window.location.href = res.du_lieu.redirect_url; }, 700);
        } catch (_) {}
      });
    }

    // 5. PHIẾU XUẤT KHO GẮN IMEI (TỰ NẠP IMEI IN_STOCK THEO ĐƠN HÀNG HOẶC BIẾN THỂ)
    const formXuat = document.getElementById('qt-form-xuat-kho');
    if (formXuat) {
      const selOrder = document.getElementById('qt-xuat-order-id');
      const selKho = document.getElementById('qt-xuat-warehouse-id');
      const vungDong = document.getElementById('qt-vung-dong-xuat');
      const selBienTheLe = document.getElementById('qt-xuat-variant-le');

      async function napDongTheoDonHang() {
        const orderId = selOrder?.value;
        const warehouseId = selKho?.value;
        if (!orderId || !vungDong) return;
        vungDong.innerHTML = '<p class="qt-trang-thai-nap">Đang nạp sản phẩm trong đơn và danh sách IMEI khả dụng...</p>';
        try {
          const res = await window.KTApi.get(`/api/v1/quan-tri/don-hang/${orderId}/chi-tiet-xuat?warehouse_id=${warehouseId}`);
          const items = res.du_lieu?.items || [];
          vungDong.innerHTML = items.map(it => `
            <div class="qt-xuat-line-card" data-export-line data-variant-id="${it.variant_id}" data-order-item-id="${it.order_item_id}" data-unit-price="${it.unit_price}">
              <div class="qt-xuat-line-head">
                <div>
                  <strong>${chongXss(it.product_name)} — ${chongXss(it.variant_name)}</strong>
                  <div class="qt-xuat-meta">SKU: <code>${chongXss(it.sku)}</code> • Đặt: ${it.so_luong_dat} • Đã xuất: ${it.da_xuat} • <strong class="qt-xuat-can-chon">Cần chọn ${it.con_can_xuat} IMEI</strong></div>
                </div>
                <strong class="so-lieu">${dinhDangTienVnd(it.unit_price)}</strong>
              </div>
              <div class="qt-xuat-imei-grid">
                ${it.imei_kha_dung.length === 0
                  ? '<span class="huy-hieu huy-hieu-do">Hết IMEI sẵn sàng trong kho này.</span>'
                  : it.imei_kha_dung.map((im, idx) => `
                    <label class="qt-imei-chip ${idx < it.con_can_xuat ? 'chon' : ''}">
                      <input type="checkbox" value="${im.id}" ${idx < it.con_can_xuat ? 'checked' : ''}>
                      <span>${chongXss(im.imei)}</span>
                    </label>
                  `).join('')}
              </div>
            </div>
          `).join('');
        } catch (_) {
          vungDong.innerHTML = '';
        }
      }

      async function napImeiBienTheLe() {
        const variantId = selBienTheLe?.value;
        const warehouseId = selKho?.value;
        if (!variantId || !vungDong) return;
        try {
          const res = await window.KTApi.get(`/api/v1/quan-tri/imei/kha-dung?variant_id=${variantId}&warehouse_id=${warehouseId}`);
          const imeis = res.du_lieu || [];
          const tenText = selBienTheLe.options[selBienTheLe.selectedIndex]?.text || 'Biến thể';
          vungDong.innerHTML = `
            <div class="qt-xuat-line-card" data-export-line data-variant-id="${variantId}" data-order-item-id="" data-unit-price="0">
              <strong style="display:block;margin-bottom:10px">${chongXss(tenText)} — Chọn IMEI xuất kho:</strong>
              <div class="qt-xuat-imei-grid">
                ${imeis.length === 0
                  ? '<span class="huy-hieu huy-hieu-do">Không có IMEI khả dụng trong kho này.</span>'
                  : imeis.map(im => `
                    <label class="qt-imei-chip">
                      <input type="checkbox" value="${im.id}">
                      <span>${chongXss(im.imei)}</span>
                    </label>
                  `).join('')}
              </div>
            </div>
          `;
        } catch (_) {}
      }

      selOrder?.addEventListener('change', () => {
        if (selOrder.value) napDongTheoDonHang();
      });
      selKho?.addEventListener('change', () => {
        if (selOrder?.value) napDongTheoDonHang();
        else if (selBienTheLe?.value) napImeiBienTheLe();
      });
      selBienTheLe?.addEventListener('change', () => {
        if (selBienTheLe.value) {
          if (selOrder) selOrder.value = '';
          napImeiBienTheLe();
        }
      });

      vungDong?.addEventListener('change', (e) => {
        if (e.target.matches('input[type="checkbox"]')) {
          e.target.closest('.qt-imei-chip')?.classList.toggle('chon', e.target.checked);
        }
      });

      if (selOrder?.value) napDongTheoDonHang();

      formXuat.addEventListener('submit', async (e) => {
        e.preventDefault();
        const lines = Array.from(formXuat.querySelectorAll('[data-export-line]'));
        const items = [];
        lines.forEach(line => {
          const imeiIds = Array.from(line.querySelectorAll('input[type="checkbox"]:checked')).map(c => Number(c.value));
          if (imeiIds.length > 0) {
            items.push({
              variant_id: Number(line.getAttribute('data-variant-id')),
              order_item_id: line.getAttribute('data-order-item-id') ? Number(line.getAttribute('data-order-item-id')) : null,
              unit_price: Number(line.getAttribute('data-unit-price') || 0),
              imei_ids: imeiIds,
            });
          }
        });

        if (items.length === 0) {
          hienToast('Vui lòng tích chọn ít nhất 1 mã IMEI để xuất kho.', 'canh-bao');
          return;
        }

        const fd = new FormData(formXuat);
        try {
          const res = await window.KTApi.post('/api/v1/quan-tri/xuat-kho', {
            warehouse_id: Number(fd.get('warehouse_id')),
            order_id: fd.get('order_id') ? Number(fd.get('order_id')) : null,
            export_type: String(fd.get('export_type') || 'sale'),
            note: String(fd.get('note') || ''),
            items,
          });
          hienToast(res.thong_bao, 'thanh-cong');
          setTimeout(() => { window.location.href = res.du_lieu.redirect_url; }, 700);
        } catch (_) {}
      });
    }
  });
})(window, document);
