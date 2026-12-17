/**
 * KT Shop - Bộ lọc đóng/mở bằng Icon Offcanvas + Chọn nhanh + Chip "Đang lọc theo" + Skeleton + history.pushState
 */
(function (window, document) {
  'use strict';

  const { taoSkeletonTheSanPham, taoHtmlTheSanPham, chongXss } = window.KTTienIch;

  document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('kt-bo-loc-form');
    const grid = document.getElementById('kt-luoi-san-pham');
    const ketQuaCount = document.getElementById('kt-tong-ket-qua');
    const btnSoMay = document.getElementById('kt-btn-so-may');
    const phanTrangBox = document.getElementById('kt-phan-trang-ajax');
    const sapXepSelect = document.getElementById('kt-sap-xep');
    const demBoLocEl = document.getElementById('kt-dem-bo-loc');
    const activeBar = document.getElementById('kt-chip-dang-loc');
    const activeList = document.getElementById('kt-chip-dang-loc-list');
    if (!form || !grid) return;

    function thuThapThamSo(trang = 1) {
      const params = new URLSearchParams();

      const multiKeys = ['thuong_hieu', 'ram_gb', 'storage_gb', 'nhom_mau', 'tinh_nang'];
      multiKeys.forEach(k => {
        const vals = Array.from(form.querySelectorAll(`.chip-loc.dang-chon[data-filter="${k}"]`))
          .map(el => el.getAttribute('data-value'));
        if (vals.length) params.set(k, vals.join(','));
      });

      const singleKeys = ['danh_muc', 'gia_tu', 'gia_den', 'pin_tu', 'sac_nhanh_tu', 'tan_so_quet_tu', 'he_dieu_hanh', 'tu_khoa'];
      singleKeys.forEach(k => {
        const inp = form.querySelector(`[name="${k}"]`);
        if (inp && inp.value.trim() !== '') params.set(k, inp.value.trim());
      });

      ['con_hang', 'giam_gia'].forEach(k => {
        const cb = form.querySelector(`[name="${k}"]`);
        if (cb && cb.checked) params.set(k, '1');
      });

      if (sapXepSelect && sapXepSelect.value) {
        params.set('sap_xep', sapXepSelect.value);
      }
      if (trang > 1) params.set('page', String(trang));

      return params;
    }

    function dongBoNutChonNhanhVaChipDangLoc() {
      const chips = [];

      // Đồng bộ dải thương hiệu nhanh
      const activeBrands = new Set(
        Array.from(form.querySelectorAll('.chip-loc.dang-chon[data-filter="thuong_hieu"]')).map(el => el.getAttribute('data-value'))
      );
      document.querySelectorAll('[data-quick-brand]').forEach(btn => {
        btn.classList.toggle('dang-chon', activeBrands.has(btn.getAttribute('data-quick-brand')));
      });

      // Đồng bộ nút mức giá nhanh
      const giaTu = (form.querySelector('[name="gia_tu"]')?.value || '').trim();
      const giaDen = (form.querySelector('[name="gia_den"]')?.value || '').trim();
      document.querySelectorAll('[data-quick-price-tu]').forEach(btn => {
        const match = (btn.getAttribute('data-quick-price-tu') || '') === giaTu
          && (btn.getAttribute('data-quick-price-den') || '') === giaDen;
        btn.classList.toggle('dang-chon', (giaTu !== '' || giaDen !== '') && match);
      });

      // Đồng bộ nút nhu cầu nhanh
      const activeFeatures = new Set(
        Array.from(form.querySelectorAll('.chip-loc.dang-chon[data-filter="tinh_nang"]')).map(el => el.getAttribute('data-value'))
      );
      document.querySelectorAll('[data-quick-feature]').forEach(btn => {
        btn.classList.toggle('dang-chon', activeFeatures.has(btn.getAttribute('data-quick-feature')));
      });

      // Gom danh sách chip "Đang lọc theo"
      form.querySelectorAll('.chip-loc.dang-chon[data-filter]').forEach(el => {
        chips.push({
          type: 'multi',
          key: el.getAttribute('data-filter'),
          value: el.getAttribute('data-value'),
          label: el.getAttribute('data-label') || el.textContent.trim(),
        });
      });

      const activeGiaBtn = form.querySelector('.chip-muc-gia.dang-chon');
      if (activeGiaBtn) {
        chips.push({
          type: 'price',
          key: 'gia',
          value: '',
          label: activeGiaBtn.getAttribute('data-label') || activeGiaBtn.textContent.trim(),
        });
      } else if (giaTu !== '' || giaDen !== '') {
        chips.push({ type: 'price', key: 'gia', value: '', label: 'Khoảng giá đã chọn' });
      }

      ['pin_tu', 'sac_nhanh_tu', 'tan_so_quet_tu', 'he_dieu_hanh'].forEach(name => {
        const sel = form.querySelector(`select[name="${name}"]`);
        if (sel && sel.value) {
          const optText = sel.options[sel.selectedIndex]?.text || sel.value;
          chips.push({ type: 'select', key: name, value: sel.value, label: optText });
        }
      });

      if (form.querySelector('[name="con_hang"]')?.checked) {
        chips.push({ type: 'checkbox', key: 'con_hang', value: '1', label: 'Còn hàng sẵn' });
      }
      if (form.querySelector('[name="giam_gia"]')?.checked) {
        chips.push({ type: 'checkbox', key: 'giam_gia', value: '1', label: 'Đang giảm giá sốc' });
      }

      // Cập nhật số lượng trên nút Bộ lọc (N)
      if (demBoLocEl) {
        demBoLocEl.textContent = String(chips.length);
        demBoLocEl.hidden = chips.length === 0;
      }

      if (activeBar && activeList) {
        activeBar.hidden = chips.length === 0;
        activeList.innerHTML = chips.map(c => `
          <span class="filter-active-chip">
            <span>${chongXss(c.label)}</span>
            <button type="button" data-remove-filter-type="${chongXss(c.type)}" data-remove-filter-key="${chongXss(c.key)}" data-remove-filter-val="${chongXss(c.value)}" aria-label="Bỏ lọc ${chongXss(c.label)}">
              <i class="ph ph-x" aria-hidden="true"></i>
            </button>
          </span>
        `).join('');
      }
    }

    async function taiSanPham(trang = 1) {
      dongBoNutChonNhanhVaChipDangLoc();
      const params = thuThapThamSo(trang);
      const query = params.toString();
      const newUrl = window.location.pathname + (query ? '?' + query : '');
      window.history.pushState({}, '', newUrl);

      grid.innerHTML = taoSkeletonTheSanPham(8);

      try {
        const res = await window.KTApi.get(`/api/v1/san-pham/loc${query ? '?' + query : ''}`, {
          abortKey: 'product_filter',
        });
        const ds = res.du_lieu || [];
        const pt = res.phan_trang || {};
        const tongSo = Number(pt.tong_so ?? ds.length);

        if (ketQuaCount) ketQuaCount.textContent = String(tongSo);
        if (btnSoMay) btnSoMay.textContent = String(tongSo);

        if (ds.length === 0) {
          grid.innerHTML = `
            <div class="trang-thai-rong" style="grid-column:1/-1">
              <div style="font-size:36px;color:var(--ss-chu-mo);margin-bottom:8px"><i class="ph-duotone ph-device-mobile" aria-hidden="true"></i></div>
              <h3 style="margin:0 0 6px;color:var(--ss-chu-chinh)">Không tìm thấy điện thoại phù hợp</h3>
              <p class="chu-phu" style="margin:0 0 14px">Thử bỏ bớt điều kiện lọc hoặc mở rộng khoảng giá để xem thêm sản phẩm.</p>
              <button type="button" class="nut nut-xanh nut-nho" id="kt-xoa-bo-loc-rong">Bỏ chọn tất cả bộ lọc</button>
            </div>
          `;
          if (phanTrangBox) phanTrangBox.innerHTML = '';
          return;
        }

        grid.innerHTML = ds.map(taoHtmlTheSanPham).join('');
        window.KTChung?.khoiTaoTooltips?.();

        if (phanTrangBox) {
          const tongTrang = Number(pt.tong_trang || 1);
          const hienTai = Number(pt.trang_hien_tai || 1);
          if (tongTrang <= 1) {
            phanTrangBox.innerHTML = '';
          } else {
            let btns = '';
            for (let p = 1; p <= tongTrang; p++) {
              btns += `<button type="button" class="nut nut-nho ${p === hienTai ? 'nut-den' : 'nut-vien'}" data-page="${p}">${p}</button>`;
            }
            phanTrangBox.innerHTML = `<div class="d-flex justify-content-center gap-2 flex-wrap">${btns}</div>`;
          }
        }
      } catch (e) {
        if (e.name !== 'AbortError') {
          grid.innerHTML = `<div class="chu-loi" style="grid-column:1/-1;padding:24px;text-align:center">${chongXss(e.message)}</div>`;
        }
      }
    }

    function xoaToanBoLoc() {
      form.reset();
      form.querySelectorAll('.chip-loc').forEach(c => c.classList.remove('dang-chon'));
      form.querySelectorAll('input[type="hidden"]').forEach(h => {
        if (h.name !== 'danh_muc') h.value = '';
      });
      if (sapXepSelect) sapXepSelect.value = 'noi_bat';
      taiSanPham(1);
    }

    // Event Delegation trong Offcanvas Form
    form.addEventListener('click', (e) => {
      const chip = e.target.closest('.chip-loc[data-filter]');
      if (chip) {
        e.preventDefault();
        chip.classList.toggle('dang-chon');
        taiSanPham(1);
        return;
      }

      const mucGia = e.target.closest('.chip-muc-gia');
      if (mucGia) {
        e.preventDefault();
        const dangChon = mucGia.classList.contains('dang-chon');
        form.querySelectorAll('.chip-muc-gia').forEach(b => b.classList.remove('dang-chon'));
        const inpTu = form.querySelector('[name="gia_tu"]');
        const inpDen = form.querySelector('[name="gia_den"]');
        if (dangChon) {
          if (inpTu) inpTu.value = '';
          if (inpDen) inpDen.value = '';
        } else {
          mucGia.classList.add('dang-chon');
          if (inpTu) inpTu.value = mucGia.getAttribute('data-tu') || '';
          if (inpDen) inpDen.value = mucGia.getAttribute('data-den') || '';
        }
        taiSanPham(1);
      }
    });

    form.addEventListener('change', () => taiSanPham(1));
    sapXepSelect?.addEventListener('change', () => taiSanPham(1));

    // Chọn nhanh trên dải thương hiệu + thanh công cụ + xóa từng chip đang lọc + phân trang
    document.addEventListener('click', (e) => {
      const quickBrand = e.target.closest('[data-quick-brand]');
      if (quickBrand) {
        const slug = quickBrand.getAttribute('data-quick-brand');
        const targetChip = form.querySelector(`.chip-loc[data-filter="thuong_hieu"][data-value="${CSS.escape(slug)}"]`);
        if (targetChip) {
          targetChip.classList.toggle('dang-chon');
          taiSanPham(1);
        }
        return;
      }

      const quickPrice = e.target.closest('[data-quick-price-tu]');
      if (quickPrice) {
        const tu = quickPrice.getAttribute('data-quick-price-tu') || '';
        const den = quickPrice.getAttribute('data-quick-price-den') || '';
        const matchingDrawerBtn = Array.from(form.querySelectorAll('.chip-muc-gia'))
          .find(b => (b.getAttribute('data-tu') || '') === tu && (b.getAttribute('data-den') || '') === den);
        if (matchingDrawerBtn) {
          matchingDrawerBtn.click();
        }
        return;
      }

      const quickFeat = e.target.closest('[data-quick-feature]');
      if (quickFeat) {
        const slug = quickFeat.getAttribute('data-quick-feature');
        const targetChip = form.querySelector(`.chip-loc[data-filter="tinh_nang"][data-value="${CSS.escape(slug)}"]`);
        if (targetChip) {
          targetChip.classList.toggle('dang-chon');
          taiSanPham(1);
        }
        return;
      }

      const removeChipBtn = e.target.closest('[data-remove-filter-type]');
      if (removeChipBtn) {
        const type = removeChipBtn.getAttribute('data-remove-filter-type');
        const key = removeChipBtn.getAttribute('data-remove-filter-key');
        const val = removeChipBtn.getAttribute('data-remove-filter-val');

        if (type === 'multi') {
          form.querySelector(`.chip-loc[data-filter="${CSS.escape(key)}"][data-value="${CSS.escape(val)}"]`)?.classList.remove('dang-chon');
        } else if (type === 'price') {
          form.querySelectorAll('.chip-muc-gia').forEach(b => b.classList.remove('dang-chon'));
          const inpTu = form.querySelector('[name="gia_tu"]');
          const inpDen = form.querySelector('[name="gia_den"]');
          if (inpTu) inpTu.value = '';
          if (inpDen) inpDen.value = '';
        } else if (type === 'select') {
          const sel = form.querySelector(`select[name="${CSS.escape(key)}"]`);
          if (sel) sel.value = '';
        } else if (type === 'checkbox') {
          const cb = form.querySelector(`input[name="${CSS.escape(key)}"]`);
          if (cb) cb.checked = false;
        }
        taiSanPham(1);
        return;
      }

      const pageBtn = e.target.closest('#kt-phan-trang-ajax [data-page]');
      if (pageBtn) {
        taiSanPham(Number(pageBtn.getAttribute('data-page')));
        window.scrollTo({ top: 120, behavior: 'smooth' });
        return;
      }

      if (e.target.closest('#kt-xoa-bo-loc, #kt-xoa-bo-loc-inline, #kt-xoa-bo-loc-rong')) {
        xoaToanBoLoc();
      }
    });

    // Khởi tạo hiển thị chip đang lọc ban đầu nếu có query params trên URL
    dongBoNutChonNhanhVaChipDangLoc();
  });
})(window, document);
