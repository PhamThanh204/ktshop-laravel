/**
 * KT Shop - Tiện ích thuần tái sử dụng cao (Debounce, Format VNĐ, Toast, Skeleton, Card HTML, Chống XSS)
 */
(function (window) {
  'use strict';

  function chongXss(chuoi) {
    if (chuoi === null || chuoi === undefined) return '';
    return String(chuoi)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function dinhDangTienVnd(so) {
    const giaTri = Math.round(Number(so || 0));
    return giaTri.toLocaleString('vi-VN') + '₫';
  }

  function debounce(fn, delay = 300) {
    let timer = null;
    return function (...args) {
      clearTimeout(timer);
      timer = setTimeout(() => fn.apply(this, args), delay);
    };
  }

  function throttle(fn, delay = 200) {
    let last = 0;
    return function (...args) {
      const now = Date.now();
      if (now - last >= delay) {
        last = now;
        fn.apply(this, args);
      }
    };
  }

  function taoIconSvg(loai) {
    if (loai === 'loi') {
      return '<i class="ph-duotone ph-x-circle" aria-hidden="true"></i>';
    }
    if (loai === 'canh-bao') {
      return '<i class="ph-duotone ph-warning-circle" aria-hidden="true"></i>';
    }
    return '<i class="ph-duotone ph-check-circle" aria-hidden="true"></i>';
  }

  function hienToast(thongBao, loai = 'thanh-cong', thoiGian = 3600) {
    let container = document.getElementById('kt-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'kt-toast-container';
      document.body.appendChild(container);
    }

    const el = document.createElement('div');
    el.className = 'kt-toast ' + loai;
    el.setAttribute('role', 'status');
    el.innerHTML = `<span class="kt-toast-icon">${taoIconSvg(loai)}</span><span>${chongXss(thongBao)}</span>`;
    container.appendChild(el);

    setTimeout(() => {
      el.style.opacity = '0';
      el.style.transform = 'translateX(20px)';
      el.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
      setTimeout(() => el.remove(), 260);
    }, thoiGian);
  }

  function taoSkeletonTheSanPham(soLuong = 8) {
    let html = '';
    for (let i = 0; i < soLuong; i++) {
      html += `
        <div class="the-san-pham" aria-hidden="true">
          <div class="skeleton-box" style="aspect-ratio:1/1;margin-bottom:12px;"></div>
          <div class="skeleton-box" style="height:14px;width:55%;margin-bottom:8px;"></div>
          <div class="skeleton-box" style="height:18px;width:92%;margin-bottom:6px;"></div>
          <div class="skeleton-box" style="height:14px;width:72%;margin-bottom:14px;"></div>
          <div class="skeleton-box" style="height:22px;width:65%;"></div>
        </div>
      `;
    }
    return html;
  }

  function taoHtmlTheSanPham(sp) {
    const giam = Number(sp.phan_tram_giam || 0);
    const macDinhId = Number(sp.bien_the_mac_dinh?.id || 0);
    const bienTheList = Array.isArray(sp.bien_the_tom_tat) ? sp.bien_the_tom_tat : [];

    let romHtml = '';
    if (bienTheList.length > 0) {
      const seen = new Set();
      const uniqueBt = bienTheList.filter(v => {
        if (!v.dung_luong || seen.has(v.dung_luong)) return false;
        seen.add(v.dung_luong);
        return true;
      }).slice(0, 3);
      romHtml = `<div class="nhan-bo-nho-nhom" role="group" aria-label="Chọn dung lượng">` +
        uniqueBt.map(v => `
          <button type="button"
            class="nut-rom-the ${Number(v.id) === macDinhId ? 'active' : ''}"
            data-card-variant-id="${v.id}"
            data-card-sale="${chongXss(v.gia_ban_hien_thi)}"
            data-card-orig="${v.phan_tram_giam > 0 ? chongXss(v.gia_goc_hien_thi) : ''}"
            data-card-pct="${Number(v.phan_tram_giam || 0)}"
          >${chongXss(v.dung_luong)}</button>
        `).join('') + `</div>`;
    } else if (Array.isArray(sp.danh_sach_bo_nho) && sp.danh_sach_bo_nho.length > 0) {
      romHtml = `<div class="nhan-bo-nho-nhom">` +
        sp.danh_sach_bo_nho.slice(0, 3).map(b => `<span class="nut-rom-the">${chongXss(b)}</span>`).join('') +
        `</div>`;
    }

    const thongSoUuTien = ['Kích thước màn hình', 'Tần số quét', 'Dung lượng pin'];
    const tsObj = sp.thong_so_nhanh || {};
    const tsVals = thongSoUuTien.map(k => tsObj[k]).filter(Boolean);
    const thongSoChips = (tsVals.length ? tsVals : Object.values(tsObj)).slice(0, 3)
      .map(v => `<span class="thong-so-chip">${chongXss(v)}</span>`).join('');

    const sao = Number(sp.diem_danh_gia || 0) > 0
      ? `<span class="sao-danh-gia"><i class="ph-fill ph-star" aria-hidden="true"></i><strong>${Number(sp.diem_danh_gia).toFixed(1)}</strong><small>(${sp.so_danh_gia})</small></span>`
      : `<span class="chu-mo">Chính hãng VN</span>`;
    const conHang = sp.bien_the_mac_dinh ? Number(sp.bien_the_mac_dinh.ton_kho ?? 1) > 0 : true;

    return `
      <article class="the-san-pham" data-product-card="${sp.id}">
        <div class="the-san-pham-top">
          <div class="the-san-pham-badges">
            <span class="badge-tra-gop">Trả góp 0%</span>
            <span class="badge-giam-gia" data-card-discount ${giam <= 0 ? 'style="display:none"' : ''}>-${giam}%</span>
          </div>
          <button type="button" class="nut-yeu-thich" data-toggle-yeu-thich="${sp.id}" data-bs-toggle="tooltip" data-bs-placement="top" aria-label="Lưu vào yêu thích" title="Lưu vào yêu thích">
            <i class="ph ph-heart" aria-hidden="true"></i>
          </button>
        </div>
        <a href="${chongXss(sp.url)}" class="anh-san-pham-khung">
          <img src="${chongXss(sp.anh_dai_dien)}" alt="${chongXss(sp.ten)}" width="240" height="240" loading="lazy">
        </a>
        ${romHtml}
        <h3 class="ten-san-pham"><a href="${chongXss(sp.url)}">${chongXss(sp.ten)}</a></h3>
        <div class="thong-so-chip-nhom">${thongSoChips}</div>
        <div class="the-san-pham-day">
          <div class="gia-san-pham">
            <span class="gia-ban" data-card-price>${chongXss(sp.gia_ban_hien_thi)}</span>
            <span class="gia-goc" data-card-orig-price ${giam <= 0 ? 'style="display:none"' : ''}>${giam > 0 ? chongXss(sp.gia_goc_hien_thi) : ''}</span>
          </div>
          <div class="danh-gia-va-so-sanh">
            ${sao}
            <button type="button" class="nut-so-sanh-icon" data-them-so-sanh="${sp.id}" data-variant-id="${macDinhId || ''}" data-bs-toggle="tooltip" data-bs-placement="top" title="So sánh sản phẩm" aria-label="So sánh sản phẩm">
              <i class="ph ph-scales" aria-hidden="true"></i>
            </button>
          </div>
          <div class="the-san-pham-hanh-dong">
            <button type="button" class="nut-them-gio-the" data-card-add-cart data-variant-id="${macDinhId || ''}" ${conHang ? '' : 'disabled'}>
              <i class="ph ph-shopping-cart-simple" aria-hidden="true"></i>
              <span>Thêm giỏ</span>
            </button>
            <button type="button" class="nut-mua-ngay-the" data-card-buy-now data-variant-id="${macDinhId || ''}" ${conHang ? '' : 'disabled'}>
              <span>${conHang ? 'Mua ngay' : 'Hết hàng'}</span>
            </button>
          </div>
        </div>
      </article>
    `;
  }

  window.KTTienIch = {
    chongXss,
    dinhDangTienVnd,
    debounce,
    throttle,
    taoIconSvg,
    hienToast,
    taoSkeletonTheSanPham,
    taoHtmlTheSanPham,
  };
})(window);
