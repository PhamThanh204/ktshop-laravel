/**
 * KT Shop - Tương tác chung toàn trang: Live Search Header, Slider, Thanh So sánh nổi + Popover Tìm nhanh,
 * Chọn biến thể trên thẻ SP, Thêm giỏ / Mua ngay, Yêu thích đồng bộ tài khoản, Xóa lịch sử đã xem
 */
(function (window, document) {
  'use strict';

  const { debounce, chongXss, hienToast } = window.KTTienIch;
  const GUEST_WISHLIST_STORAGE_KEY = 'ktshop_guest_wishlist_ids';
  const THEME_STORAGE_KEY = 'ktshop_theme';
  const SEARCH_HISTORY_STORAGE_KEY = 'ktshop_search_history';

  // 0. Hệ thống Chế độ Sáng / Tối (Zero-FOUC + Đồng bộ mọi nút & đa tab)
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

  function khoiTaoChuyenCheDoSangToi() {
    dongBoNutTheme(layThemeHienTai());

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
  }

  // 1. Live Search trên Header (Debounce 300ms + AbortController)
  function khoiTaoTimKiemHeader() {
    const input = document.getElementById('kt-header-search');
    const dropdown = document.getElementById('kt-search-dropdown');
    if (!input || !dropdown) return;

    const timNhanh = debounce(async () => {
      const q = input.value.trim();
      if (q.length < 1) {
        dropdown.classList.remove('hien');
        dropdown.innerHTML = '';
        return;
      }

      try {
        const res = await window.KTApi.get(`/api/v1/san-pham/tim-kiem?q=${encodeURIComponent(q)}&gioi_han=6`, {
          abortKey: 'header_search',
          imLangLoi: true,
        });
        const ds = res.du_lieu || [];
        if (ds.length === 0) {
          dropdown.innerHTML = `<div class="goi-y-rong">Không tìm thấy điện thoại phù hợp cho "<strong>${chongXss(q)}</strong>"</div>`;
        } else {
          dropdown.innerHTML = ds.map(sp => `
            <a href="${chongXss(sp.url)}" class="goi-y-item">
              <img src="${chongXss(sp.anh_dai_dien)}" alt="${chongXss(sp.ten)}">
              <div class="goi-y-noi-dung">
                <div class="goi-y-ten">${chongXss(sp.ten)}</div>
                <div class="goi-y-gia">${chongXss(sp.gia_ban_hien_thi)} ${sp.phan_tram_giam > 0 ? `<small class="goi-y-gia-goc">${chongXss(sp.gia_goc_hien_thi)}</small>` : ''}</div>
              </div>
            </a>
          `).join('') + `<a href="/dien-thoai?tu_khoa=${encodeURIComponent(q)}" class="goi-y-xem-tat-ca">Xem tất cả kết quả cho "${chongXss(q)}"</a>`;
        }
        dropdown.classList.add('hien');
      } catch (e) {
        if (e.name !== 'AbortError') dropdown.classList.remove('hien');
      }
    }, 300);

    input.addEventListener('input', timNhanh);
    document.addEventListener('click', (e) => {
      if (!input.contains(e.target) && !dropdown.contains(e.target)) {
        dropdown.classList.remove('hien');
      }
    });
  }

  // 2. Hero Slider mượt mà
  function khoiTaoSlider() {
    const track = document.getElementById('kt-hero-track');
    if (!track) return;
    const slides = track.querySelectorAll('.slider-item');
    if (slides.length <= 1) return;

    let current = 0;
    const dotsWrap = document.getElementById('kt-hero-dots');
    const dots = dotsWrap ? dotsWrap.querySelectorAll('button') : [];

    function diToi(idx) {
      current = (idx + slides.length) % slides.length;
      track.style.transform = `translateX(-${current * 100}%)`;
      dots.forEach((d, i) => d.classList.toggle('active', i === current));
    }

    document.getElementById('kt-hero-prev')?.addEventListener('click', () => diToi(current - 1));
    document.getElementById('kt-hero-next')?.addEventListener('click', () => diToi(current + 1));
    dots.forEach((d, i) => d.addEventListener('click', () => diToi(i)));

    setInterval(() => diToi(current + 1), 6000);
  }

  // Đồng bộ trạng thái active trên tất cả nút icon So sánh
  function dongBoNutSoSanh(dsSanPham) {
    const activeIds = new Set((dsSanPham || []).map(item => Number(item.product_id || item.id)));
    document.querySelectorAll('[data-them-so-sanh]').forEach(btn => {
      const pid = Number(btn.getAttribute('data-them-so-sanh'));
      const active = activeIds.has(pid);
      btn.classList.toggle('dang-so-sanh', active);
      const ico = btn.querySelector('i');
      if (ico && ico.classList.contains('ph-scales')) {
        ico.classList.toggle('ph-fill', active);
        ico.classList.toggle('ph', !active);
      }
    });
  }

  function dongPopoverSoSanh() {
    const popover = document.getElementById('kt-so-sanh-popover');
    if (popover) popover.hidden = true;
  }

  function capNhatBadgeSoSanh(soLuong) {
    const val = Math.max(0, Number(soLuong || 0));
    const countHeader = document.getElementById('kt-compare-count');
    if (countHeader) {
      countHeader.textContent = String(val);
      countHeader.classList.toggle('is-empty', val === 0);
    }
    document.querySelectorAll('[data-compare-badge]').forEach(el => {
      el.textContent = String(val);
      el.classList.toggle('is-empty', val === 0);
    });
  }

  // 3. Thanh So sánh nổi đáy màn hình + Popover tìm nhanh khi bấm "+ Thêm máy thứ 2/3"
  function capNhatThanhSoSanh(duLieu) {
    const bar = document.getElementById('kt-thanh-so-sanh');
    const ds = duLieu?.san_pham || [];

    capNhatBadgeSoSanh(ds.length);
    dongBoNutSoSanh(ds);
    if (!bar) return;

    const idsCsv = ds.map(sp => Number(sp.product_id || sp.id)).filter(Boolean).join(',');
    const giaRef = Number(ds[0]?.bien_the_dang_chon?.gia_ban || 0);
    bar.setAttribute('data-compare-ids', idsCsv);
    bar.setAttribute('data-compare-price', String(giaRef));

    if (ds.length === 0) {
      dongPopoverSoSanh();
      bar.classList.remove('hien');
      document.body.classList.remove('co-thanh-so-sanh');
      return;
    }

    const slotsHtml = [0, 1, 2].map(idx => {
      const sp = ds[idx];
      if (!sp) {
        return `
          <button type="button" class="o-sp-so-sanh-noi o-sp-so-sanh-trong" data-mo-tim-so-sanh="${idx + 1}">
            <i class="ph ph-plus-circle" aria-hidden="true"></i>
            <span>Thêm máy thứ ${idx + 1}</span>
          </button>
        `;
      }
      return `
        <div class="o-sp-so-sanh-noi">
          <img src="${chongXss(sp.anh_dai_dien)}" alt="${chongXss(sp.ten)}">
          <div class="o-sp-so-sanh-info">
            <div class="o-sp-so-sanh-ten">${chongXss(sp.ten)}</div>
            <div class="o-sp-so-sanh-gia so-lieu">${window.KTTienIch.dinhDangTienVnd(sp.bien_the_dang_chon?.gia_ban || 0)}</div>
          </div>
          <button type="button" class="xoa-nho" data-xoa-so-sanh="${sp.item_id}" title="Xóa khỏi so sánh" aria-label="Xóa khỏi so sánh"><i class="ph ph-x" aria-hidden="true"></i></button>
        </div>
      `;
    }).join('');

    const grid = bar.querySelector('.thanh-so-sanh-grid');
    if (grid) {
      grid.innerHTML = slotsHtml + `
        <div class="thanh-so-sanh-hanh-dong">
          <a href="/so-sanh" class="nut nut-xanh nut-nho" style="width:100%">So sánh ngay (${ds.length}/3)</a>
          <button type="button" class="nut nut-vien nut-nho" id="kt-an-thanh-so-sanh" style="width:100%">Thu gọn</button>
        </div>
      `;
    }
    bar.classList.add('hien');
    document.body.classList.add('co-thanh-so-sanh');
  }

  function khoiTaoPopoverTimSoSanh() {
    const bar = document.getElementById('kt-thanh-so-sanh');
    const popover = document.getElementById('kt-so-sanh-popover');
    const input = document.getElementById('kt-so-sanh-tim-input');
    const listEl = document.getElementById('kt-so-sanh-goi-y-list');
    const subEl = document.getElementById('kt-so-sanh-popover-nhan');
    if (!bar || !popover || !input || !listEl) return;

    async function taiGoiYSoSanh(tuKhoa = '') {
      const q = tuKhoa.trim();
      const loaiTru = bar.getAttribute('data-compare-ids') || '';
      const giaRef = bar.getAttribute('data-compare-price') || '';
      const params = new URLSearchParams();
      params.set('gioi_han', '6');
      if (loaiTru) params.set('loai_tru', loaiTru);
      if (q) {
        params.set('q', q);
      } else {
        params.set('goi_y', '1');
        if (Number(giaRef) > 0) params.set('gia_tham_chieu', giaRef);
      }

      if (subEl) {
        subEl.textContent = q ? `Kết quả tìm nhanh cho "${q}"` : 'Gợi ý cùng tầm giá và nổi bật';
      }
      listEl.innerHTML = `<div class="so-sanh-popover-empty">Đang tìm sản phẩm phù hợp...</div>`;

      try {
        const res = await window.KTApi.get(`/api/v1/san-pham/tim-kiem?${params.toString()}`, {
          abortKey: 'compare_quick_search',
          imLangLoi: true,
        });
        const ds = res.du_lieu || [];
        if (ds.length === 0) {
          listEl.innerHTML = `<div class="so-sanh-popover-empty">Không tìm thấy điện thoại phù hợp để thêm vào so sánh.</div>`;
          return;
        }

        listEl.innerHTML = ds.map(sp => {
          const rom = sp.bien_the_mac_dinh?.bo_nho || '';
          const vid = sp.bien_the_mac_dinh?.id || '';
          return `
            <div class="so-sanh-goi-y-row">
              <img src="${chongXss(sp.anh_dai_dien)}" alt="${chongXss(sp.ten)}" width="44" height="44">
              <div class="so-sanh-goi-y-info">
                <div class="so-sanh-goi-y-ten">${chongXss(sp.ten)}</div>
                <div class="so-sanh-goi-y-meta">
                  ${rom ? `<span class="thong-so-chip">${chongXss(rom)}</span>` : ''}
                  <strong class="so-sanh-goi-y-gia so-lieu">${chongXss(sp.gia_ban_hien_thi)}</strong>
                </div>
              </div>
              <button
                type="button"
                class="nut-chon-so-sanh-nhanh"
                data-chon-so-sanh-nhanh="${sp.id}"
                data-variant-id="${vid}"
              >
                <i class="ph ph-plus" aria-hidden="true"></i>
                <span>Chọn</span>
              </button>
            </div>
          `;
        }).join('');
      } catch (e) {
        if (e.name !== 'AbortError') {
          listEl.innerHTML = `<div class="so-sanh-popover-empty">Không thể tải gợi ý lúc này.</div>`;
        }
      }
    }

    const timDebounced = debounce((val) => taiGoiYSoSanh(val), 250);
    input.addEventListener('input', () => timDebounced(input.value));

    document.addEventListener('click', async (e) => {
      const btnMo = e.target.closest('[data-mo-tim-so-sanh]');
      if (btnMo) {
        e.preventDefault();
        popover.hidden = false;
        input.value = '';
        taiGoiYSoSanh('');
        setTimeout(() => input.focus(), 40);
        return;
      }

      if (e.target.closest('#kt-dong-so-sanh-popover')) {
        dongPopoverSoSanh();
        return;
      }

      const btnChon = e.target.closest('[data-chon-so-sanh-nhanh]');
      if (btnChon) {
        e.preventDefault();
        const productId = Number(btnChon.getAttribute('data-chon-so-sanh-nhanh'));
        const variantId = btnChon.getAttribute('data-variant-id');
        btnChon.disabled = true;
        try {
          const res = await window.KTApi.post('/api/v1/so-sanh/them', {
            product_id: productId,
            variant_id: variantId ? Number(variantId) : null,
          });
          capNhatThanhSoSanh(res.du_lieu);
          dongPopoverSoSanh();
          hienToast(res.thong_bao, 'thanh-cong');
        } catch (_) {
          btnChon.disabled = false;
        }
        return;
      }

      if (!popover.hidden && !popover.contains(e.target) && !e.target.closest('[data-mo-tim-so-sanh]')) {
        dongPopoverSoSanh();
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !popover.hidden) {
        dongPopoverSoSanh();
      }
    });
  }

  function capNhatBadgeGioHang(tongSoLuong) {
    const val = Math.max(0, Number(tongSoLuong || 0));
    document.querySelectorAll('[data-cart-badge]').forEach(el => {
      el.textContent = String(val);
      el.classList.toggle('is-empty', val === 0);
    });
  }

  function dongBoTrangThaiBadgeBanDau() {
    document.querySelectorAll('[data-compare-badge], [data-cart-badge], [data-wishlist-badge]').forEach(el => {
      const val = Number((el.textContent || '0').trim()) || 0;
      el.classList.toggle('is-empty', val === 0);
    });
  }

  function capNhatBadgeYeuThich(tongSoLuong) {
    const val = Math.max(0, Number(tongSoLuong || 0));
    document.querySelectorAll('[data-wishlist-badge]').forEach(el => {
      el.textContent = String(val);
      el.classList.toggle('is-empty', val === 0);
    });
  }

  // Đồng bộ guest localStorage wishlist vào tài khoản DB ngay sau khi đăng nhập
  function dongBoYeuThichTuLocalStorage() {
    try {
      const raw = window.localStorage.getItem(GUEST_WISHLIST_STORAGE_KEY);
      if (!raw) return;
      const ids = JSON.parse(raw);
      if (!Array.isArray(ids) || ids.length === 0) return;
      const daDangNhap = Boolean(document.querySelector('a[href$="/tai-khoan"]'));
      if (!daDangNhap) return;

      window.KTApi.post('/api/v1/yeu-thich/dong-bo', { product_ids: ids }, { imLangLoi: true })
        .then(res => {
          window.localStorage.removeItem(GUEST_WISHLIST_STORAGE_KEY);
          if (res.du_lieu) capNhatBadgeYeuThich(res.du_lieu.so_luong || 0);
        })
        .catch(() => {});
    } catch (_) {}
  }

  function khoiTaoTooltips() {
    if (!window.bootstrap || !window.bootstrap.Tooltip) return;
    document.querySelectorAll('[data-bs-toggle="tooltip"], [data-kt-tooltip]').forEach(el => {
      if (!window.bootstrap.Tooltip.getInstance(el)) {
        const placement = el.getAttribute('data-kt-tooltip') || el.getAttribute('data-bs-placement') || 'top';
        new window.bootstrap.Tooltip(el, { trigger: 'hover', placement });
      }
    });
    const accBtn = document.getElementById('kt-account-menu-btn');
    const accWrap = accBtn?.closest('.kt-account-dropdown');
    if (accBtn && accWrap && !accBtn.dataset.tipBound) {
      accBtn.dataset.tipBound = '1';
      accWrap.addEventListener('show.bs.dropdown', () => {
        const tip = window.bootstrap.Tooltip.getInstance(accWrap);
        tip?.hide();
        tip?.disable();
      });
      accWrap.addEventListener('hidden.bs.dropdown', () => {
        window.bootstrap.Tooltip.getInstance(accWrap)?.enable();
      });
    }
  }

  // Event Delegation toàn trang (Biến thể thẻ SP, Thêm giỏ/Mua ngay, Yêu thích, So sánh, Xóa lịch sử xem)
  document.addEventListener('click', async (e) => {
    // Chọn dung lượng hoặc chấm màu biến thể ngay trên thẻ sản phẩm không reload
    const btnRom = e.target.closest('[data-card-variant-id]');
    if (btnRom) {
      e.preventDefault();
      const card = btnRom.closest('[data-product-card]');
      if (!card) return;
      const vid = btnRom.getAttribute('data-card-variant-id') || '';
      const romVal = btnRom.getAttribute('data-card-rom') || '';
      const colorVal = btnRom.getAttribute('data-card-color') || '';
      const imgUrl = btnRom.getAttribute('data-card-img') || '';

      const isColorSwatch = btnRom.classList.contains('the-sp-color-dot');
      if (isColorSwatch) {
        card.querySelectorAll('.the-sp-color-dot').forEach(b => {
          b.classList.toggle('active', b === btnRom);
          b.setAttribute('aria-pressed', b === btnRom ? 'true' : 'false');
        });
        if (romVal) {
          card.querySelectorAll('.nut-rom-the[data-card-variant-id]').forEach(b => {
            b.classList.toggle('active', (b.getAttribute('data-card-rom') || b.textContent.trim()) === romVal);
          });
        }
      } else {
        card.querySelectorAll('.nut-rom-the[data-card-variant-id]').forEach(b => b.classList.remove('active'));
        btnRom.classList.add('active');
        if (colorVal || vid) {
          card.querySelectorAll('.the-sp-color-dot').forEach(b => {
            const match = b.getAttribute('data-card-variant-id') === vid || (colorVal && b.getAttribute('data-card-color') === colorVal);
            b.classList.toggle('active', match);
            b.setAttribute('aria-pressed', match ? 'true' : 'false');
          });
        }
      }

      if (imgUrl) {
        const cardImg = card.querySelector('.anh-san-pham-khung img');
        if (cardImg && cardImg.getAttribute('src') !== imgUrl) {
          cardImg.setAttribute('src', imgUrl);
        }
      }

      const sale = btnRom.getAttribute('data-card-sale') || '';
      const orig = btnRom.getAttribute('data-card-orig') || '';
      const pct = Number(btnRom.getAttribute('data-card-pct') || 0);
      const stockAttr = btnRom.getAttribute('data-card-stock');
      const conHang = stockAttr === null ? true : Number(stockAttr) > 0;

      const priceEl = card.querySelector('[data-card-price]');
      const origEl = card.querySelector('[data-card-orig-price]');
      const discEl = card.querySelector('[data-card-discount]');
      const cmpBtn = card.querySelector('[data-them-so-sanh]');
      const wishBtn = card.querySelector('[data-toggle-yeu-thich]');
      const addCartBtn = card.querySelector('[data-card-add-cart]');
      const buyNowBtn = card.querySelector('[data-card-buy-now]');

      if (priceEl && sale) priceEl.textContent = sale;
      if (origEl) {
        origEl.textContent = pct > 0 ? orig : '';
        origEl.style.display = pct > 0 ? '' : 'none';
      }
      if (discEl) {
        discEl.textContent = `-${pct}%`;
        discEl.style.display = pct > 0 ? '' : 'none';
      }
      if (cmpBtn && vid) cmpBtn.setAttribute('data-variant-id', vid);
      if (wishBtn && vid) wishBtn.setAttribute('data-variant-id', vid);
      if (addCartBtn && vid) {
        addCartBtn.setAttribute('data-variant-id', vid);
        addCartBtn.disabled = !conHang;
      }
      if (buyNowBtn && vid) {
        buyNowBtn.setAttribute('data-variant-id', vid);
        buyNowBtn.disabled = !conHang;
        const lbl = buyNowBtn.querySelector('span');
        if (lbl) lbl.textContent = conHang ? 'Mua ngay' : 'Hết hàng';
      }
      return;
    }

    // Nút Thêm giỏ / Mua ngay trực tiếp trên thẻ sản phẩm hoặc thẻ Yêu thích
    const btnCardAction = e.target.closest('[data-card-add-cart], [data-card-buy-now]');
    if (btnCardAction) {
      e.preventDefault();
      if (btnCardAction.disabled) return;
      const variantId = Number(btnCardAction.getAttribute('data-variant-id'));
      if (!variantId) return;
      const laMuaNgay = btnCardAction.hasAttribute('data-card-buy-now');
      const noiDungCu = btnCardAction.innerHTML;
      btnCardAction.disabled = true;
      btnCardAction.innerHTML = '<span class="kt-spin" aria-hidden="true"></span><span>Đang xử lý...</span>';
      try {
        const res = await window.KTApi.post('/api/v1/gio-hang/them', {
          variant_id: variantId,
          quantity: 1,
        });
        capNhatBadgeGioHang(res.du_lieu?.tong_so_luong || 0);
        hienToast(res.thong_bao || 'Đã thêm sản phẩm vào giỏ hàng.', 'thanh-cong');
        if (laMuaNgay) {
          window.location.href = '/thanh-toan';
          return;
        }
      } catch (err) {
        if (err && err.status === 401) {
          setTimeout(() => { window.location.href = '/dang-nhap'; }, 900);
        }
      } finally {
        btnCardAction.disabled = false;
        btnCardAction.innerHTML = noiDungCu;
      }
      return;
    }

    // Nút Yêu thích sản phẩm (lưu DB user_wishlists nếu đăng nhập, session + localStorage nếu khách)
    const btnYeuThich = e.target.closest('[data-toggle-yeu-thich]');
    if (btnYeuThich) {
      e.preventDefault();
      const productId = Number(btnYeuThich.getAttribute('data-toggle-yeu-thich'));
      const variantId = btnYeuThich.getAttribute('data-variant-id');
      try {
        const res = await window.KTApi.post('/api/v1/yeu-thich/chuyen-doi', {
          product_id: productId,
          variant_id: variantId ? Number(variantId) : null,
        });
        const daThich = Boolean(res.du_lieu?.da_yeu_thich);
        const tongYeuThich = Number(res.du_lieu?.so_luong || 0);
        capNhatBadgeYeuThich(tongYeuThich);

        // Nếu là khách chưa đăng nhập -> lưu dự phòng vào localStorage để tự gộp khi đăng nhập
        const daDangNhap = Boolean(document.querySelector('a[href$="/tai-khoan"]'));
        if (!daDangNhap) {
          try {
            window.localStorage.setItem(GUEST_WISHLIST_STORAGE_KEY, JSON.stringify(res.du_lieu?.danh_sach_id || []));
          } catch (_) {}
        }

        document.querySelectorAll(`[data-toggle-yeu-thich="${productId}"]`).forEach(el => {
          el.classList.toggle('da-thich', daThich);
          el.setAttribute('aria-label', daThich ? 'Bỏ yêu thích' : 'Lưu vào yêu thích');
          el.setAttribute('title', daThich ? 'Bỏ yêu thích' : 'Lưu vào yêu thích');
          const ico = el.querySelector('i');
          if (ico && ico.classList.contains('ph-heart')) {
            ico.classList.toggle('ph-fill', daThich);
            ico.classList.toggle('ph', !daThich);
            ico.classList.remove('ph-duotone');
          }
        });

        // Nếu đang ở mục Yêu thích trong trang Tài khoản và vừa bỏ thích -> gỡ thẻ mượt mà không reload
        if (!daThich && btnYeuThich.hasAttribute('data-remove-wishlist-card')) {
          const itemCard = btnYeuThich.closest('[data-wishlist-item]');
          const gridWrap = document.getElementById('kt-wishlist-grid');
          itemCard?.remove();
          if (gridWrap && gridWrap.querySelectorAll('[data-wishlist-item]').length === 0) {
            gridWrap.innerHTML = `
              <div class="tk-wishlist-empty">
                <i class="ph-duotone ph-heart" aria-hidden="true"></i>
                <h3>Danh sách yêu thích đang trống</h3>
                <p>Nhấn biểu tượng trái tim trên bất kỳ điện thoại nào để lưu lại theo dõi giá và mua nhanh sau này.</p>
                <a href="/dien-thoai" class="nut nut-xanh nut-nho">Xem điện thoại chính hãng</a>
              </div>
            `;
          }
        }

        hienToast(res.thong_bao, daThich ? 'thanh-cong' : 'canh-bao');
      } catch (_) {}
      return;
    }

    const btnThemSoSanh = e.target.closest('[data-them-so-sanh]');
    if (btnThemSoSanh) {
      e.preventDefault();
      const productId = Number(btnThemSoSanh.getAttribute('data-them-so-sanh'));
      const variantId = btnThemSoSanh.getAttribute('data-variant-id');
      try {
        const res = await window.KTApi.post('/api/v1/so-sanh/them', {
          product_id: productId,
          variant_id: variantId ? Number(variantId) : null,
        });
        capNhatThanhSoSanh(res.du_lieu);
        hienToast(res.thong_bao, 'thanh-cong');
      } catch (_) {}
      return;
    }

    const btnXoaSoSanh = e.target.closest('[data-xoa-so-sanh]');
    if (btnXoaSoSanh) {
      e.preventDefault();
      const itemId = Number(btnXoaSoSanh.getAttribute('data-xoa-so-sanh'));
      try {
        const res = await window.KTApi.delete(`/api/v1/so-sanh/${itemId}`);
        capNhatThanhSoSanh(res.du_lieu);
        hienToast(res.thong_bao, 'canh-bao');
        if (window.location.pathname === '/so-sanh') {
          window.location.reload();
        }
      } catch (_) {}
      return;
    }

    if (e.target.closest('#kt-an-thanh-so-sanh')) {
      dongPopoverSoSanh();
      document.getElementById('kt-thanh-so-sanh')?.classList.remove('hien');
      document.body.classList.remove('co-thanh-so-sanh');
      return;
    }

    // Nút "Xóa lịch sử xem" trên Trang chủ & Trang chi tiết
    if (e.target.closest('#kt-xoa-lich-su-xem')) {
      e.preventDefault();
      try {
        const res = await window.KTApi.delete('/api/v1/da-xem');
        document.getElementById('kt-khoi-da-xem')?.remove();
        hienToast(res.thong_bao || 'Đã xóa lịch sử sản phẩm đã xem.', 'canh-bao');
      } catch (_) {}
    }
  });

  // 4. Mega Menu 3 cột (Click / Esc / Click ngoài + Lazy-load 4 SP nổi bật)
  function khoiTaoMegaMenu() {
    const trigger = document.getElementById('kt-mega-trigger');
    const panel = document.getElementById('kt-mega-panel');
    const featuredList = document.getElementById('kt-mega-featured-list');
    if (!trigger || !panel) return;

    let dangTaiNoiBat = false;

    async function taiSanPhamNoiBatMenu() {
      if (!featuredList || featuredList.dataset.loaded === '1' || dangTaiNoiBat) return;
      dangTaiNoiBat = true;
      try {
        const res = await window.KTApi.get('/api/v1/san-pham/tim-kiem?goi_y=1&gioi_han=4', {
          abortKey: 'mega_menu_featured',
          imLangLoi: true,
        });
        const ds = Array.isArray(res.du_lieu) ? res.du_lieu.slice(0, 4) : [];
        if (ds.length === 0) {
          featuredList.innerHTML = '<div class="kt-mega-empty">Chưa có sản phẩm nổi bật.</div>';
        } else {
          featuredList.innerHTML = ds.map(sp => `
            <a href="${chongXss(sp.url)}" class="kt-mega-prod">
              <img src="${chongXss(sp.anh_dai_dien)}" alt="${chongXss(sp.ten)}" width="52" height="52" loading="lazy">
              <div class="kt-mega-prod-info">
                <div class="kt-mega-prod-name">${chongXss(sp.ten)}</div>
                <div class="kt-mega-prod-price so-lieu">
                  <strong>${chongXss(sp.gia_ban_hien_thi)}</strong>
                  ${Number(sp.phan_tram_giam || 0) > 0 ? `<small>${chongXss(sp.gia_goc_hien_thi)}</small>` : ''}
                </div>
              </div>
            </a>
          `).join('');
        }
        featuredList.dataset.loaded = '1';
      } catch (err) {
        if (!err || err.name !== 'AbortError') {
          featuredList.innerHTML = '<div class="kt-mega-empty">Không thể tải gợi ý lúc này.</div>';
        }
      } finally {
        dangTaiNoiBat = false;
      }
    }

    function datTrangThai(mo) {
      panel.hidden = !mo;
      trigger.setAttribute('aria-expanded', mo ? 'true' : 'false');
      if (mo) taiSanPhamNoiBatMenu();
    }

    trigger.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      datTrangThai(panel.hidden);
    });

    document.addEventListener('click', (e) => {
      if (!panel.hidden && !panel.contains(e.target) && !trigger.contains(e.target)) {
        datTrangThai(false);
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !panel.hidden) {
        datTrangThai(false);
      }
    });
  }

  // 5. Đồng hồ đếm ngược Flash Sale cuối ngày (JetBrains Mono tabular-nums)
  function khoiTaoFlashSaleCountdown() {
    const hEl = document.getElementById('kt-flash-h');
    const mEl = document.getElementById('kt-flash-m');
    const sEl = document.getElementById('kt-flash-s');
    if (!hEl || !mEl || !sEl) return;

    function capNhat() {
      const now = new Date();
      const end = new Date(now.getFullYear(), now.getMonth(), now.getDate(), 23, 59, 59);
      const diff = Math.max(0, Math.floor((end.getTime() - now.getTime()) / 1000));
      const h = Math.floor(diff / 3600);
      const m = Math.floor((diff % 3600) / 60);
      const s = diff % 60;
      hEl.textContent = String(h).padStart(2, '0');
      mEl.textContent = String(m).padStart(2, '0');
      sEl.textContent = String(s).padStart(2, '0');
    }
    capNhat();
    setInterval(capNhat, 1000);
  }

  // 6. Bong bóng hỗ trợ Zalo / Hotline
  function khoiTaoBongBongChat() {
    const toggle = document.getElementById('kt-chat-toggle');
    const menu = document.getElementById('kt-chat-menu');
    const closeBtn = document.getElementById('kt-chat-close');
    if (!toggle || !menu) return;

    if (document.getElementById('kt-thanh-so-sanh')?.classList.contains('hien')) {
      document.body.classList.add('co-thanh-so-sanh');
    }

    function datTrangThai(mo) {
      menu.hidden = !mo;
      toggle.setAttribute('aria-expanded', mo ? 'true' : 'false');
    }

    toggle.addEventListener('click', (e) => {
      e.stopPropagation();
      datTrangThai(menu.hidden);
    });
    closeBtn?.addEventListener('click', () => datTrangThai(false));

    document.addEventListener('click', (e) => {
      if (!menu.hidden && !menu.contains(e.target) && !toggle.contains(e.target)) {
        datTrangThai(false);
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !menu.hidden) {
        datTrangThai(false);
      }
    });

    // Sao chép số Hotline từ popover bong bóng hỗ trợ
    menu.addEventListener('click', async (e) => {
      const btnCopy = e.target.closest('[data-copy-hotline]');
      if (!btnCopy) return;
      e.preventDefault();
      e.stopPropagation();
      const so = btnCopy.getAttribute('data-copy-hotline') || '';
      const nhan = btnCopy.getAttribute('data-hotline-label') || so;
      if (!so) return;
      let thanhCong = false;
      try {
        if (navigator.clipboard && window.isSecureContext) {
          await navigator.clipboard.writeText(so);
          thanhCong = true;
        }
      } catch (_) {}
      if (!thanhCong) {
        try {
          const ta = document.createElement('textarea');
          ta.value = so;
          ta.setAttribute('readonly', '');
          ta.style.position = 'fixed';
          ta.style.opacity = '0';
          document.body.appendChild(ta);
          ta.select();
          thanhCong = document.execCommand('copy');
          ta.remove();
        } catch (_) {}
      }
      if (thanhCong) {
        const ico = btnCopy.querySelector('i');
        btnCopy.classList.add('is-copied');
        if (ico) {
          ico.classList.remove('ph-copy');
          ico.classList.add('ph-check');
        }
        hienToast(`Đã sao chép số Hotline ${nhan}.`, 'thanh-cong', 2600);
        setTimeout(() => {
          btnCopy.classList.remove('is-copied');
          if (ico) {
            ico.classList.remove('ph-check');
            ico.classList.add('ph-copy');
          }
        }, 1800);
      } else {
        hienToast('Không thể tự động sao chép, vui lòng gọi trực tiếp ' + nhan, 'canh-bao');
      }
    });
  }

  // 7. Full-Screen Mobile Search Overlay (Lịch sử localStorage + Gợi ý nhanh + Live Search API)
  function khoiTaoTimKiemMobile() {
    const trigger = document.getElementById('kt-mobile-search-trigger');
    const overlay = document.getElementById('kt-mobile-search-overlay');
    const closeBtn = document.getElementById('kt-mobile-search-close');
    const form = document.getElementById('kt-mobile-search-form');
    const input = document.getElementById('kt-mobile-search-input');
    const clearBtn = document.getElementById('kt-mobile-search-clear');
    const historySec = document.getElementById('kt-mobile-history-section');
    const historyList = document.getElementById('kt-mobile-history-list');
    const clearAllBtn = document.getElementById('kt-mobile-history-clear-all');
    const suggestSec = document.getElementById('kt-mobile-suggest-section');
    const resultsSec = document.getElementById('kt-mobile-results-section');
    const resultsTitle = document.getElementById('kt-mobile-results-title');
    const resultsList = document.getElementById('kt-mobile-search-results');

    if (!trigger || !overlay || !input || !resultsList) return;

    let closeTimer = null;

    function docLichSu() {
      try {
        const raw = window.localStorage.getItem(SEARCH_HISTORY_STORAGE_KEY);
        const arr = raw ? JSON.parse(raw) : [];
        return Array.isArray(arr) ? arr.filter(x => typeof x === 'string' && x.trim()).slice(0, 8) : [];
      } catch (_) {
        return [];
      }
    }

    function ghiLichSu(arr) {
      try {
        window.localStorage.setItem(SEARCH_HISTORY_STORAGE_KEY, JSON.stringify(arr.slice(0, 8)));
      } catch (_) {}
    }

    function luuTuKhoaLichSu(term) {
      const clean = String(term || '').trim();
      if (!clean) return;
      const list = docLichSu().filter(item => item.toLowerCase() !== clean.toLowerCase());
      list.unshift(clean);
      ghiLichSu(list);
      veLichSu();
    }

    function veLichSu() {
      if (!historySec || !historyList) return;
      const list = docLichSu();
      const dangNhapTuKhoa = input.value.trim().length > 0;
      if (list.length === 0 || dangNhapTuKhoa) {
        historySec.hidden = true;
        historyList.innerHTML = '';
        return;
      }
      historySec.hidden = false;
      historyList.innerHTML = list.map(term => `
        <div class="kt-mobile-history-item">
          <button type="button" class="kt-mobile-history-term" data-history-term="${chongXss(term)}">
            <i class="ph ph-clock-counter-clockwise" aria-hidden="true"></i>
            <span>${chongXss(term)}</span>
          </button>
          <button type="button" class="kt-mobile-history-remove" data-remove-history="${chongXss(term)}" aria-label="Xóa từ khóa ${chongXss(term)}">
            <i class="ph ph-x" aria-hidden="true"></i>
          </button>
        </div>
      `).join('');
    }

    function capNhatHienThiTheoTuKhoa() {
      const q = input.value.trim();
      if (clearBtn) clearBtn.hidden = q.length === 0;
      if (q.length === 0) {
        if (resultsSec) resultsSec.hidden = true;
        if (suggestSec) suggestSec.hidden = false;
        resultsList.innerHTML = '';
        veLichSu();
        return;
      }
      if (historySec) historySec.hidden = true;
      if (suggestSec) suggestSec.hidden = true;
      if (resultsSec) resultsSec.hidden = false;
    }

    async function chayTimKiemMobile(tuKhoa) {
      const q = String(tuKhoa || '').trim();
      capNhatHienThiTheoTuKhoa();
      if (!q) return;

      if (resultsTitle) resultsTitle.textContent = `Kết quả cho "${q}"`;
      resultsList.innerHTML = '<div class="kt-mobile-search-empty">Đang tìm điện thoại phù hợp...</div>';

      try {
        const res = await window.KTApi.get(`/api/v1/san-pham/tim-kiem?q=${encodeURIComponent(q)}&gioi_han=8`, {
          abortKey: 'mobile_search',
          imLangLoi: true,
        });
        const ds = res.du_lieu || [];
        if (ds.length === 0) {
          resultsList.innerHTML = `<div class="kt-mobile-search-empty">Không tìm thấy sản phẩm khớp với "<strong>${chongXss(q)}</strong>".</div>`;
          return;
        }
        resultsList.innerHTML = ds.map(sp => `
          <a href="${chongXss(sp.url)}" class="kt-mobile-search-item" data-mobile-search-hit="${chongXss(q)}">
            <img src="${chongXss(sp.anh_dai_dien)}" alt="${chongXss(sp.ten)}" width="48" height="48">
            <div class="kt-mobile-search-item-info">
              <div class="kt-mobile-search-item-name">${chongXss(sp.ten)}</div>
              <div class="kt-mobile-search-item-price">
                <strong>${chongXss(sp.gia_ban_hien_thi)}</strong>
                ${sp.phan_tram_giam > 0 ? `<small>${chongXss(sp.gia_goc_hien_thi)}</small>` : ''}
              </div>
            </div>
          </a>
        `).join('') + `
          <a href="/dien-thoai?tu_khoa=${encodeURIComponent(q)}" class="kt-mobile-search-all" data-mobile-search-hit="${chongXss(q)}">
            <span>Xem tất cả kết quả cho "${chongXss(q)}"</span>
            <i class="ph ph-arrow-right" aria-hidden="true"></i>
          </a>
        `;
      } catch (err) {
        if (err && err.name !== 'AbortError') {
          resultsList.innerHTML = '<div class="kt-mobile-search-empty">Không thể tải kết quả tìm kiếm lúc này.</div>';
        }
      }
    }

    const timDebounced = debounce((val) => chayTimKiemMobile(val), 250);

    function moOverlay() {
      clearTimeout(closeTimer);
      dongSheetDanhMucMobile();
      overlay.hidden = false;
      trigger.setAttribute('aria-expanded', 'true');
      document.body.classList.add('kt-overlay-open');
      capNhatHienThiTheoTuKhoa();
      if (input.value.trim()) chayTimKiemMobile(input.value);
      window.requestAnimationFrame(() => {
        overlay.classList.add('is-open');
        input.focus();
      });
    }

    function dongOverlay() {
      if (overlay.hidden) return;
      overlay.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
      document.body.classList.remove('kt-overlay-open');
      closeTimer = setTimeout(() => {
        overlay.hidden = true;
      }, 190);
    }

    trigger.addEventListener('click', moOverlay);
    closeBtn?.addEventListener('click', dongOverlay);

    input.addEventListener('input', () => {
      capNhatHienThiTheoTuKhoa();
      timDebounced(input.value);
    });

    clearBtn?.addEventListener('click', () => {
      input.value = '';
      capNhatHienThiTheoTuKhoa();
      input.focus();
    });

    form?.addEventListener('submit', () => {
      luuTuKhoaLichSu(input.value);
    });

    clearAllBtn?.addEventListener('click', () => {
      ghiLichSu([]);
      veLichSu();
    });

    overlay.addEventListener('click', (e) => {
      const btnDel = e.target.closest('[data-remove-history]');
      if (btnDel) {
        const target = btnDel.getAttribute('data-remove-history') || '';
        ghiLichSu(docLichSu().filter(item => item !== target));
        veLichSu();
        return;
      }

      const btnTerm = e.target.closest('[data-history-term], [data-mobile-suggest]');
      if (btnTerm) {
        const term = btnTerm.getAttribute('data-history-term') || btnTerm.getAttribute('data-mobile-suggest') || '';
        input.value = term;
        luuTuKhoaLichSu(term);
        chayTimKiemMobile(term);
        return;
      }

      const hitLink = e.target.closest('[data-mobile-search-hit]');
      if (hitLink) {
        luuTuKhoaLichSu(hitLink.getAttribute('data-mobile-search-hit') || input.value);
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !overlay.hidden) {
        dongOverlay();
      }
    });
  }

  // 8. Mobile Bottom Sheet Danh mục & Thương hiệu
  let dongSheetDanhMucMobile = () => {};

  function khoiTaoSheetDanhMucMobile() {
    const trigger = document.getElementById('kt-mobile-cat-trigger');
    const sheet = document.getElementById('kt-mobile-category-sheet');
    const backdrop = document.getElementById('kt-mobile-sheet-backdrop');
    const closeBtn = document.getElementById('kt-mobile-sheet-close');
    if (!trigger || !sheet || !backdrop) return;

    let closeTimer = null;

    function moSheet() {
      clearTimeout(closeTimer);
      sheet.hidden = false;
      backdrop.hidden = false;
      trigger.setAttribute('aria-expanded', 'true');
      document.body.classList.add('kt-overlay-open');
      window.requestAnimationFrame(() => {
        backdrop.classList.add('is-open');
        sheet.classList.add('is-open');
      });
    }

    function dongSheet() {
      if (sheet.hidden) return;
      backdrop.classList.remove('is-open');
      sheet.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
      document.body.classList.remove('kt-overlay-open');
      closeTimer = setTimeout(() => {
        sheet.hidden = true;
        backdrop.hidden = true;
      }, 220);
    }

    dongSheetDanhMucMobile = dongSheet;

    trigger.addEventListener('click', (e) => {
      e.preventDefault();
      if (sheet.hidden) moSheet();
      else dongSheet();
    });
    closeBtn?.addEventListener('click', dongSheet);
    backdrop.addEventListener('click', dongSheet);

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !sheet.hidden) {
        dongSheet();
      }
    });
  }

  window.KTChung = {
    capNhatThanhSoSanh,
    capNhatBadgeSoSanh,
    capNhatBadgeGioHang,
    capNhatBadgeYeuThich,
    khoiTaoTooltips,
    layThemeHienTai,
    apDungTheme,
    chuyenDoiTheme,
  };

  document.addEventListener('DOMContentLoaded', () => {
    khoiTaoChuyenCheDoSangToi();
    dongBoTrangThaiBadgeBanDau();
    khoiTaoTimKiemHeader();
    khoiTaoTimKiemMobile();
    khoiTaoSheetDanhMucMobile();
    khoiTaoSlider();
    khoiTaoPopoverTimSoSanh();
    khoiTaoMegaMenu();
    khoiTaoFlashSaleCountdown();
    khoiTaoBongBongChat();
    khoiTaoTooltips();
    dongBoYeuThichTuLocalStorage();
  });
})(window, document);
