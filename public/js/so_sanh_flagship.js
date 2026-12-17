/**
 * KT Shop — Trang So sánh Flagship (so_sanh_flagship.js)
 * Sticky Compare Header · Đổi biến thể AJAX không reload · Modal tìm kiếm nhanh · Toggle khác biệt · Mua ngay
 */
(function (window, document) {
  'use strict';

  const { chongXss, dinhDangTienVnd, debounce, hienToast } = window.KTTienIch;

  const NHOM_ICON_MAP = {
    'Giá bán & Cấu hình biến thể': 'ph-duotone ph-tag',
    'Màn hình': 'ph-duotone ph-device-mobile',
    'Hiệu năng': 'ph-duotone ph-cpu',
    'Camera': 'ph-duotone ph-camera',
    'Pin & Sạc': 'ph-duotone ph-battery-charging',
  };

  function layIconNhom(tenNhom) {
    return NHOM_ICON_MAP[tenNhom] || 'ph-duotone ph-sliders-horizontal';
  }

  function chuanHoaAnh(url) {
    if (!url) return '/hinh_anh/san_pham/placeholder-phone.png';
    if (url.startsWith('http://') || url.startsWith('https://') || url.startsWith('/')) {
      return url;
    }
    return '/' + url;
  }

  document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('kt-compare-root');
    if (!root) return;

    const highlightsHost = document.getElementById('kt-compare-highlights');
    const boardHost = document.getElementById('kt-compare-board-host');
    const countTag = document.getElementById('kt-cmp-count-tag');
    const topAddBtn = document.getElementById('kt-cmp-open-modal-top');
    const cbDiff = document.getElementById('kt-chi-hien-khac-biet');

    const modalEl = document.getElementById('kt-compare-add-modal');
    const modalSearchInput = document.getElementById('kt-compare-modal-search');
    const modalStatusEl = document.getElementById('kt-compare-modal-status');
    const modalResultsEl = document.getElementById('kt-compare-modal-results');

    let maTranHienTai = { so_luong: 0, san_pham: [], nhom_thong_so: [], tom_tat_noi_bat: null };
    const initScript = document.getElementById('kt-compare-initial-data');
    if (initScript) {
      try {
        maTranHienTai = JSON.parse(initScript.textContent || '{}');
      } catch (_) {}
    }

    let stickyObserver = null;

    function dongBoBadgeSoSanh(soLuong) {
      const val = Math.max(0, Number(soLuong || 0));
      if (window.KTChung && typeof window.KTChung.capNhatBadgeSoSanh === 'function') {
        window.KTChung.capNhatBadgeSoSanh(val);
      } else {
        const desktopBadge = document.getElementById('kt-compare-count');
        if (desktopBadge) desktopBadge.textContent = String(val);
        document.querySelectorAll('[data-compare-badge]').forEach(el => {
          el.textContent = String(val);
        });
      }
      if (countTag) {
        countTag.textContent = `${val}/3 máy`;
      }
      if (topAddBtn) {
        topAddBtn.hidden = val >= 3;
      }
      dongBoTrangThaiGoiY();
    }

    function dongBoTrangThaiGoiY() {
      const ids = new Set((maTranHienTai.san_pham || []).map(sp => Number(sp.product_id)));
      const daDay = ids.size >= 3;
      document.querySelectorAll('[data-cmp-suggest-add]').forEach(btn => {
        const pid = Number(btn.getAttribute('data-cmp-suggest-add'));
        if (ids.has(pid)) {
          btn.disabled = true;
          btn.innerHTML = '<i class="ph-fill ph-check-circle" aria-hidden="true"></i><span>Đang so sánh</span>';
        } else if (daDay) {
          btn.disabled = true;
          btn.innerHTML = '<i class="ph ph-scales" aria-hidden="true"></i><span>Đã đủ 3 máy</span>';
        } else {
          btn.disabled = false;
          btn.innerHTML = '<i class="ph ph-plus" aria-hidden="true"></i><span>Đưa vào so sánh</span>';
        }
      });
    }

    function apDungLocKhacBiet() {
      const chiKhacBiet = Boolean(cbDiff && cbDiff.checked);
      root.querySelectorAll('.cmp-spec-row.hang-giong-nhau').forEach(row => {
        row.classList.toggle('an-giong', chiKhacBiet);
      });
      root.querySelectorAll('.cmp-spec-group').forEach(group => {
        if (!chiKhacBiet) {
          group.classList.remove('an-nhom');
          return;
        }
        const conHien = group.querySelector('.cmp-spec-row:not(.an-giong)');
        group.classList.toggle('an-nhom', !conHien);
      });
    }

    function capNhatTrangThaiSticky() {
      const fullHeader = document.getElementById('kt-cmp-full-header');
      const stickyBar = document.getElementById('kt-cmp-sticky-bar');
      if (!fullHeader || !stickyBar) return;
      const nguongTop = window.innerWidth <= 768 ? 56 : 108;
      const rect = fullHeader.getBoundingClientRect();
      stickyBar.classList.toggle('is-visible', rect.bottom <= nguongTop + 4);
    }

    function khoiTaoTheoDoiSticky() {
      if (stickyObserver) {
        stickyObserver.disconnect();
        stickyObserver = null;
      }
      const fullHeader = document.getElementById('kt-cmp-full-header');
      const stickyBar = document.getElementById('kt-cmp-sticky-bar');
      if (!fullHeader || !stickyBar) return;

      if ('IntersectionObserver' in window) {
        stickyObserver = new IntersectionObserver(
          () => capNhatTrangThaiSticky(),
          { rootMargin: '-108px 0px 0px 0px', threshold: [0, 0.05] }
        );
        stickyObserver.observe(fullHeader);
      }
      capNhatTrangThaiSticky();
    }

    window.addEventListener('scroll', capNhatTrangThaiSticky, { passive: true });
    window.addEventListener('resize', capNhatTrangThaiSticky, { passive: true });

    function renderTomTatNoiBat(maTran) {
      if (!highlightsHost) return;
      const ds = maTran.san_pham || [];
      const tt = maTran.tom_tat_noi_bat;
      if (ds.length === 0 || !tt) {
        highlightsHost.innerHTML = '';
        highlightsHost.hidden = true;
        return;
      }

      const gia = tt.gia_tot_nhat;
      const pin = tt.pin_lon_nhat;
      const hieuNang = tt.hieu_nang_cao_nhat;

      highlightsHost.hidden = false;
      highlightsHost.innerHTML = `
        <div class="cmp-highlights-grid" aria-label="So sánh nhanh nổi bật">
          <div class="cmp-highlight-card">
            <span class="cmp-highlight-icon la-gia" aria-hidden="true"><i class="ph-duotone ph-tag"></i></span>
            <div class="cmp-highlight-body">
              <div class="cmp-highlight-kicker">Giá tốt nhất</div>
              <div class="cmp-highlight-phone" title="${chongXss(gia?.ten || 'Đang cập nhật')}">${chongXss(gia?.ten || 'Đang cập nhật')}</div>
              <div class="cmp-highlight-value la-gia-so so-lieu">${chongXss(gia?.gia_hien_thi || '—')}</div>
              <div class="cmp-highlight-sub">${chongXss(gia?.mo_ta_phu || '')}</div>
            </div>
          </div>
          <div class="cmp-highlight-card">
            <span class="cmp-highlight-icon la-pin" aria-hidden="true"><i class="ph-duotone ph-battery-charging"></i></span>
            <div class="cmp-highlight-body">
              <div class="cmp-highlight-kicker">Pin lớn nhất</div>
              <div class="cmp-highlight-phone" title="${chongXss(pin?.ten || 'Đang cập nhật')}">${chongXss(pin?.ten || 'Đang cập nhật')}</div>
              <div class="cmp-highlight-value so-lieu">${chongXss(pin?.dung_luong_pin || '—')}</div>
              <div class="cmp-highlight-sub">${chongXss(pin?.mo_ta_phu || '')}</div>
            </div>
          </div>
          <div class="cmp-highlight-card">
            <span class="cmp-highlight-icon la-hieu-nang" aria-hidden="true"><i class="ph-duotone ph-cpu"></i></span>
            <div class="cmp-highlight-body">
              <div class="cmp-highlight-kicker">Hiệu năng và RAM cao nhất</div>
              <div class="cmp-highlight-phone" title="${chongXss(hieuNang?.ten || 'Đang cập nhật')}">${chongXss(hieuNang?.ten || 'Đang cập nhật')}</div>
              <div class="cmp-highlight-value">${chongXss(hieuNang?.thong_so_noi_bat || '—')}</div>
              <div class="cmp-highlight-sub">${ds.length >= 2 && (hieuNang?.so_tieu_chi_vuot_troi || 0) > 0 ? `Dẫn đầu ${hieuNang.so_tieu_chi_vuot_troi} tiêu chí kỹ thuật` : 'Cấu hình dẫn đầu bảng chọn'}</div>
            </div>
          </div>
        </div>
      `;
    }

    function renderBangSoSanh(maTran) {
      if (!boardHost) return;
      const ds = maTran.san_pham || [];
      const nhomList = maTran.nhom_thong_so || [];

      if (ds.length === 0) {
        boardHost.innerHTML = `
          <div class="cmp-board-wrap">
            <div class="cmp-empty-state">
              <div class="cmp-empty-icon"><i class="ph-duotone ph-scales" aria-hidden="true"></i></div>
              <h2>Chưa có điện thoại nào trong bảng so sánh</h2>
              <p>Chọn từ 2 đến 3 mẫu máy để đối chiếu trực quan cấu hình, giá bán, pin và tự động đánh dấu thông số vượt trội.</p>
              <button type="button" class="cmp-btn-add-top" data-cmp-open-modal="1">
                <i class="ph ph-plus" aria-hidden="true"></i>
                <span>Thêm điện thoại so sánh</span>
              </button>
            </div>
          </div>
        `;
        khoiTaoTheoDoiSticky();
        return;
      }

      const coCotThem = ds.length < 3;
      const soSlotDesktop = coCotThem ? ds.length + 1 : 3;
      const mobileHeaderCols = ds.length === 1 ? 2 : ds.length;
      const mobileSpecCols = Math.max(1, ds.length);

      // 1. Sticky Compare Bar
      const stickyColsHtml = ds.map(sp => {
        const bt = sp.bien_the_dang_chon || {};
        const conHang = Number(bt.ton_kho ?? 1) > 0;
        const giaStr = bt.gia_ban_hien_thi || dinhDangTienVnd(bt.gia_ban || 0);
        return `
          <div class="cmp-sticky-col">
            <div class="cmp-sticky-top-row">
              <a href="${chongXss(sp.url || ('/san-pham/' + sp.slug))}" class="cmp-sticky-thumb">
                <img src="${chongXss(chuanHoaAnh(sp.anh_dai_dien))}" alt="${chongXss(sp.ten)}" width="44" height="44">
              </a>
              <div class="cmp-sticky-info">
                <a href="${chongXss(sp.url || ('/san-pham/' + sp.slug))}" class="cmp-sticky-name" title="${chongXss(sp.ten)}">${chongXss(sp.ten)}</a>
                <div class="cmp-sticky-price so-lieu">${chongXss(giaStr)}</div>
              </div>
            </div>
            <button type="button" class="cmp-sticky-buy" data-cmp-buy-now data-variant-id="${bt.id || ''}" ${conHang ? '' : 'disabled'}>
              ${conHang ? 'Mua ngay' : 'Hết hàng'}
            </button>
          </div>
        `;
      }).join('');

      const stickyAddSlotHtml = coCotThem ? `
        <div class="cmp-sticky-col is-add-slot">
          <button type="button" class="cmp-sticky-add-btn" data-cmp-open-modal="1">
            <i class="ph ph-plus-circle" aria-hidden="true"></i>
            <span>Thêm điện thoại</span>
          </button>
        </div>
      ` : '';

      // 2. Full Header Row
      const prodColsHtml = ds.map(sp => {
        const bt = sp.bien_the_dang_chon || {};
        const conHang = Number(bt.ton_kho ?? 1) > 0;
        const giaStr = bt.gia_ban_hien_thi || dinhDangTienVnd(bt.gia_ban || 0);
        const giaGocStr = bt.gia_goc_hien_thi || dinhDangTienVnd(bt.gia_goc || 0);
        const pct = Number(bt.phan_tram_giam || 0);
        const optionsHtml = (sp.danh_sach_bien_the || []).map(v => {
          const vGia = v.gia_ban_hien_thi || dinhDangTienVnd(v.gia_ban || 0);
          return `<option value="${v.id}" ${Number(v.id) === Number(bt.id) ? 'selected' : ''}>${chongXss(v.ten)} — ${chongXss(vGia)}</option>`;
        }).join('');

        return `
          <div class="cmp-prod-col" data-cmp-product-id="${sp.product_id}">
            <button type="button" class="cmp-col-remove" data-cmp-remove="${sp.item_id}" title="Xóa khỏi bảng so sánh" aria-label="Xóa ${chongXss(sp.ten)} khỏi bảng so sánh">
              <i class="ph ph-x" aria-hidden="true"></i>
            </button>
            <a href="${chongXss(sp.url || ('/san-pham/' + sp.slug))}" class="cmp-prod-stage">
              <img src="${chongXss(chuanHoaAnh(sp.anh_dai_dien))}" alt="${chongXss(sp.ten)}" loading="lazy">
            </a>
            <div class="cmp-prod-brand">${chongXss(sp.thuong_hieu || '')}</div>
            <a href="${chongXss(sp.url || ('/san-pham/' + sp.slug))}" class="cmp-prod-name">${chongXss(sp.ten)}</a>
            <div class="cmp-prod-price-row">
              <span class="cmp-prod-price so-lieu">${chongXss(giaStr)}</span>
              ${pct > 0 ? `<span class="cmp-prod-orig so-lieu">${chongXss(giaGocStr)}</span><span class="cmp-prod-pct so-lieu">-${pct}%</span>` : ''}
            </div>
            <div class="cmp-variant-wrap">
              <label class="cmp-variant-label" for="cmp-variant-${sp.item_id}">Phiên bản cấu hình</label>
              <select id="cmp-variant-${sp.item_id}" class="form-select cmp-variant-select" data-cmp-variant-select="${sp.item_id}">
                ${optionsHtml}
              </select>
            </div>
            <div class="cmp-prod-actions">
              <button type="button" class="cmp-btn-buy-now" data-cmp-buy-now data-variant-id="${bt.id || ''}" ${conHang ? '' : 'disabled'}>
                <i class="ph ph-shopping-bag" aria-hidden="true"></i>
                <span>${conHang ? 'Mua ngay' : 'Tạm hết'}</span>
              </button>
              <a href="${chongXss(sp.url || ('/san-pham/' + sp.slug))}" class="cmp-btn-detail">Chi tiết</a>
            </div>
          </div>
        `;
      }).join('');

      const addSlotColHtml = coCotThem ? `
        <div class="cmp-add-slot-col ${ds.length === 2 ? 'hide-on-mobile-pair' : ''}">
          <button type="button" class="cmp-add-slot-btn" data-cmp-open-modal="1">
            <span class="cmp-add-slot-icon"><i class="ph ph-plus" aria-hidden="true"></i></span>
            <span class="cmp-add-slot-title">Thêm điện thoại so sánh</span>
            <span class="cmp-add-slot-desc">Chọn thêm tối đa ${3 - ds.length} máy nữa để đối chiếu</span>
          </button>
        </div>
      ` : '';

      const mobileAddStripHtml = ds.length === 2 ? `
        <div class="cmp-mobile-add-strip">
          <button type="button" data-cmp-open-modal="1">
            <i class="ph ph-plus-circle" aria-hidden="true"></i>
            <span>Thêm điện thoại thứ 3 để so sánh</span>
          </button>
        </div>
      ` : '';

      // 3. Spec Groups & Rows
      const groupsHtml = nhomList.map(nhom => {
        const rowsHtml = (nhom.hang || []).map(hang => {
          const noiBatSet = new Set(hang.noi_bat_index || []);
          const laSoLieu = Boolean(hang.la_so_lieu);
          const valsHtml = (hang.gia_tri || []).map((gt, idx) => {
            const isWin = noiBatSet.has(idx);
            const isMobileLast = idx === ds.length - 1;
            return `
              <div class="cmp-spec-val ${isWin ? 'is-winner' : ''} ${isMobileLast ? 'is-mobile-last' : ''}">
                <span class="${laSoLieu ? 'so-lieu' : ''}">${chongXss(gt)}</span>
                ${isWin ? '<span class="cmp-winner-badge"><i class="ph-fill ph-crown-simple" aria-hidden="true"></i><span>Vượt trội</span></span>' : ''}
              </div>
            `;
          }).join('');

          const placeholderCell = coCotThem
            ? '<div class="cmp-spec-val is-empty-placeholder" aria-hidden="true">—</div>'
            : '';

          return `
            <div class="cmp-spec-row ${hang.co_khac_biet ? 'hang-khac-nhau' : 'hang-giong-nhau'}">
              <div class="cmp-spec-label">${chongXss(hang.ten)}</div>
              ${valsHtml}
              ${placeholderCell}
            </div>
          `;
        }).join('');

        return `
          <section class="cmp-spec-group">
            <div class="cmp-spec-group-bar">
              <i class="${layIconNhom(nhom.nhom)}" aria-hidden="true"></i>
              <span>${chongXss(nhom.nhom)}</span>
            </div>
            ${rowsHtml}
          </section>
        `;
      }).join('');

      boardHost.innerHTML = `
        <div class="cmp-board-wrap" style="--cmp-slots:${soSlotDesktop};--cmp-mobile-header-cols:${mobileHeaderCols};--cmp-mobile-spec-cols:${mobileSpecCols}">
          <div id="kt-cmp-sticky-bar" class="cmp-sticky-bar" aria-label="Thanh sản phẩm đang so sánh">
            <div class="cmp-sticky-lead">
              <span class="cmp-sticky-lead-title">Đang so sánh ${ds.length}/3</span>
              <span class="cmp-sticky-lead-sub">Cập nhật theo phiên bản đã chọn</span>
            </div>
            ${stickyColsHtml}
            ${stickyAddSlotHtml}
          </div>

          <div id="kt-cmp-full-header" class="cmp-full-header">
            <div class="cmp-full-lead">
              <div>
                <h2 class="cmp-full-lead-title">Đang so sánh ${ds.length}/3 máy</h2>
                <p class="cmp-full-lead-note">Đổi dung lượng hoặc màu sắc ngay trên từng cột để cập nhật giá và thông số tức thì.</p>
              </div>
              <div class="cmp-legend-box">
                <div class="cmp-legend-title"><i class="ph-fill ph-crown-simple" aria-hidden="true"></i><span>Huy hiệu Vượt trội</span></div>
                <div>Tự động đánh dấu giá tốt hơn hoặc phần cứng cao hơn khi đối chiếu từ 2 máy.</div>
              </div>
            </div>
            ${prodColsHtml}
            ${addSlotColHtml}
          </div>

          ${mobileAddStripHtml}

          <div class="cmp-spec-body">
            ${groupsHtml}
          </div>
        </div>
      `;

      apDungLocKhacBiet();
      khoiTaoTheoDoiSticky();
    }

    function capNhatToanBoMaTran(duLieuMoi) {
      maTranHienTai = duLieuMoi || { so_luong: 0, san_pham: [], nhom_thong_so: [], tom_tat_noi_bat: null };
      renderTomTatNoiBat(maTranHienTai);
      renderBangSoSanh(maTranHienTai);
      dongBoBadgeSoSanh(maTranHienTai.so_luong || 0);
    }

    async function taiLaiMaTranTuApi() {
      const fresh = await window.KTApi.get('/api/v1/so-sanh');
      capNhatToanBoMaTran(fresh.du_lieu);
    }

    // Công tắc "Chỉ hiển thị điểm khác biệt"
    cbDiff?.addEventListener('change', apDungLocKhacBiet);

    // Đổi biến thể ngay trên từng cột (PATCH -> GET /api/v1/so-sanh không reload)
    root.addEventListener('change', async (e) => {
      const sel = e.target.closest('[data-cmp-variant-select]');
      if (!sel) return;
      const itemId = Number(sel.getAttribute('data-cmp-variant-select'));
      const variantId = Number(sel.value);
      const wrap = boardHost?.querySelector('.cmp-board-wrap');
      if (wrap) wrap.classList.add('is-loading');
      sel.disabled = true;

      try {
        const res = await window.KTApi.patch(`/api/v1/so-sanh/${itemId}/bien-the`, {
          variant_id: variantId,
        });
        await taiLaiMaTranTuApi();
        hienToast(res.thong_bao || 'Đã cập nhật phiên bản máy trên bảng so sánh.', 'thanh-cong', 2600);
      } catch (_) {
        if (wrap) wrap.classList.remove('is-loading');
        sel.disabled = false;
      }
    });

    // Event delegation cho Xóa cột, Mua ngay, Mở Modal, Thêm từ gợi ý
    document.addEventListener('click', async (e) => {
      // 1. Mở Modal tìm kiếm nhanh
      if (e.target.closest('[data-cmp-open-modal]')) {
        e.preventDefault();
        if (!modalEl || !window.bootstrap?.Modal) return;
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        return;
      }

      // 2. Xóa máy khỏi cột so sánh (không reload)
      const btnRemove = e.target.closest('[data-cmp-remove]');
      if (btnRemove) {
        e.preventDefault();
        const itemId = Number(btnRemove.getAttribute('data-cmp-remove'));
        const wrap = boardHost?.querySelector('.cmp-board-wrap');
        if (wrap) wrap.classList.add('is-loading');
        try {
          const res = await window.KTApi.delete(`/api/v1/so-sanh/${itemId}`);
          capNhatToanBoMaTran(res.du_lieu);
          hienToast(res.thong_bao || 'Đã xóa sản phẩm khỏi bảng so sánh.', 'canh-bao', 2600);
        } catch (_) {
          if (wrap) wrap.classList.remove('is-loading');
        }
        return;
      }

      // 3. Mua ngay (thêm biến thể đang chọn vào giỏ & đi tới /thanh-toan)
      const btnBuy = e.target.closest('[data-cmp-buy-now]');
      if (btnBuy) {
        e.preventDefault();
        if (btnBuy.disabled) return;
        const variantId = Number(btnBuy.getAttribute('data-variant-id'));
        if (!variantId) return;
        const oldHtml = btnBuy.innerHTML;
        btnBuy.disabled = true;
        btnBuy.innerHTML = '<span>Đang xử lý...</span>';
        try {
          const res = await window.KTApi.post('/api/v1/gio-hang/them', {
            variant_id: variantId,
            quantity: 1,
          });
          window.KTChung?.capNhatBadgeGioHang(res.du_lieu?.tong_so_luong || 0);
          window.location.href = '/thanh-toan';
        } catch (err) {
          btnBuy.disabled = false;
          btnBuy.innerHTML = oldHtml;
          if (err && err.status === 401) {
            setTimeout(() => { window.location.href = '/dang-nhap'; }, 800);
          }
        }
        return;
      }

      // 4. Chọn từ Modal tìm kiếm nhanh
      const btnPick = e.target.closest('[data-cmp-modal-pick]');
      if (btnPick) {
        e.preventDefault();
        if (btnPick.disabled) return;
        const productId = Number(btnPick.getAttribute('data-cmp-modal-pick'));
        const variantId = btnPick.getAttribute('data-variant-id');
        btnPick.disabled = true;
        btnPick.innerHTML = '<span>Đang thêm...</span>';
        try {
          const res = await window.KTApi.post('/api/v1/so-sanh/them', {
            product_id: productId,
            variant_id: variantId ? Number(variantId) : null,
          });
          capNhatToanBoMaTran(res.du_lieu);
          hienToast(res.thong_bao || 'Đã thêm sản phẩm vào bảng so sánh.', 'thanh-cong');
          if ((maTranHienTai.so_luong || 0) >= 3 && modalEl && window.bootstrap?.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
          } else {
            taiKetQuaModal(modalSearchInput ? modalSearchInput.value : '');
          }
        } catch (_) {
          btnPick.disabled = false;
          btnPick.innerHTML = '<i class="ph ph-plus" aria-hidden="true"></i><span>Chọn so sánh</span>';
        }
        return;
      }

      // 5. Thêm nhanh từ khối gợi ý bên dưới (không reload)
      const btnSuggest = e.target.closest('[data-cmp-suggest-add]');
      if (btnSuggest) {
        e.preventDefault();
        if (btnSuggest.disabled) return;
        const productId = Number(btnSuggest.getAttribute('data-cmp-suggest-add'));
        const variantId = btnSuggest.getAttribute('data-variant-id');
        btnSuggest.disabled = true;
        try {
          const res = await window.KTApi.post('/api/v1/so-sanh/them', {
            product_id: productId,
            variant_id: variantId ? Number(variantId) : null,
          });
          capNhatToanBoMaTran(res.du_lieu);
          hienToast(res.thong_bao || 'Đã thêm sản phẩm vào bảng so sánh.', 'thanh-cong');
          root.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (_) {
          dongBoTrangThaiGoiY();
        }
      }
    });

    // Modal Tìm kiếm nhanh (#kt-compare-add-modal) với debounce 250ms
    async function taiKetQuaModal(tuKhoa = '') {
      if (!modalResultsEl) return;
      const q = (tuKhoa || '').trim();
      const dangCoIds = (maTranHienTai.san_pham || []).map(sp => sp.product_id).join(',');
      const giaRef = maTranHienTai.san_pham?.[0]?.bien_the_dang_chon?.gia_ban || '';

      const params = new URLSearchParams();
      params.set('gioi_han', '8');
      if (dangCoIds) params.set('loai_tru', dangCoIds);
      if (q) {
        params.set('q', q);
      } else {
        params.set('goi_y', '1');
        if (Number(giaRef) > 0) params.set('gia_tham_chieu', String(giaRef));
      }

      if (modalStatusEl) {
        modalStatusEl.textContent = q ? `Kết quả tìm nhanh cho "${q}"` : 'Gợi ý điện thoại nổi bật phù hợp để so sánh';
      }
      modalResultsEl.innerHTML = '<div class="cmp-modal-empty">Đang tìm điện thoại...</div>';

      try {
        const res = await window.KTApi.get(`/api/v1/san-pham/tim-kiem?${params.toString()}`, {
          abortKey: 'cmp_modal_search',
          imLangLoi: true,
        });
        const ds = res.du_lieu || [];
        if (ds.length === 0) {
          modalResultsEl.innerHTML = '<div class="cmp-modal-empty">Không tìm thấy điện thoại phù hợp. Thử nhập tên hãng hoặc dòng máy khác.</div>';
          return;
        }

        modalResultsEl.innerHTML = ds.map(sp => {
          const bt = sp.bien_the_mac_dinh || {};
          const rom = bt.bo_nho || (sp.danh_sach_bo_nho?.[0] || '');
          const ram = bt.ram || '';
          const chip = [ram, rom].filter(Boolean).join(' · ');
          return `
            <div class="cmp-modal-row">
              <div class="cmp-modal-thumb">
                <img src="${chongXss(chuanHoaAnh(sp.anh_dai_dien))}" alt="${chongXss(sp.ten)}" width="52" height="52" loading="lazy">
              </div>
              <div class="cmp-modal-info">
                <div class="cmp-modal-name" title="${chongXss(sp.ten)}">${chongXss(sp.ten)}</div>
                <div class="cmp-modal-meta">
                  <span class="cmp-modal-price so-lieu">${chongXss(sp.gia_ban_hien_thi)}</span>
                  ${chip ? `<span class="cmp-modal-chip">${chongXss(chip)}</span>` : ''}
                </div>
              </div>
              <button type="button" class="cmp-modal-pick-btn" data-cmp-modal-pick="${sp.id}" data-variant-id="${bt.id || ''}">
                <i class="ph ph-plus" aria-hidden="true"></i>
                <span>Chọn so sánh</span>
              </button>
            </div>
          `;
        }).join('');
      } catch (err) {
        if (err && err.name !== 'AbortError') {
          modalResultsEl.innerHTML = '<div class="cmp-modal-empty">Không thể tải danh sách sản phẩm lúc này.</div>';
        }
      }
    }

    if (modalEl && modalSearchInput) {
      const timDebounced = debounce((val) => taiKetQuaModal(val), 250);
      modalSearchInput.addEventListener('input', () => timDebounced(modalSearchInput.value));

      modalEl.addEventListener('shown.bs.modal', () => {
        modalSearchInput.value = '';
        taiKetQuaModal('');
        setTimeout(() => modalSearchInput.focus(), 50);
      });
    }

    // Khởi chạy trạng thái ban đầu trên DOM SSR
    dongBoBadgeSoSanh(maTranHienTai.so_luong || 0);
    apDungLocKhacBiet();
    khoiTaoTheoDoiSticky();
  });
})(window, document);
