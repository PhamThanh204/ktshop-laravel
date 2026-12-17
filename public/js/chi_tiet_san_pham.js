/**
 * KT Shop - Trang Chi tiết sản phẩm: chọn Dung lượng + Màu sắc tách riêng, đổi ảnh gallery mượt, thêm giỏ, mua ngay, gửi/lọc đánh giá
 */
(function (window, document) {
  'use strict';

  const { hienToast, chongXss } = window.KTTienIch;

  document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('kt-chi-tiet-sp');
    if (!root) return;

    const productId = Number(root.getAttribute('data-product-id'));
    const anhDuPhong = root.getAttribute('data-fallback-image') || '/hinh_anh/san_pham/placeholder-phone.png';
    let duLieuBienThe = [];
    let duLieuHinhAnh = [];
    let bienTheDangChon = Number(root.getAttribute('data-default-variant'));

    try {
      duLieuBienThe = JSON.parse(root.getAttribute('data-variants') || '[]');
      duLieuHinhAnh = JSON.parse(root.getAttribute('data-images') || '[]');
    } catch (_) {}

    const anhChinh = document.getElementById('kt-anh-chinh');
    const giaBanEl = document.getElementById('kt-gia-ban');
    const giaGocEl = document.getElementById('kt-gia-goc');
    const giamPctEl = document.getElementById('kt-giam-pct');
    const skuEl = document.getElementById('kt-sku');
    const tonKhoEl = document.getElementById('kt-ton-kho');
    const tenMauEl = document.getElementById('kt-ten-mau-chon');
    const btnThemGio = document.getElementById('kt-them-gio');
    const btnMuaNgay = document.getElementById('kt-mua-ngay');

    let dungLuongChon = duLieuBienThe.find(v => Number(v.id) === bienTheDangChon)?.bo_nho || '';
    let mauSacChon = duLieuBienThe.find(v => Number(v.id) === bienTheDangChon)?.mau_sac || '';

    // Đồng bộ dữ liệu biến thể + ảnh mới nhất từ REST API v1
    window.KTApi.get(`/api/v1/san-pham/${productId}/bien-the`, { imLangLoi: true })
      .then(res => {
        if (Array.isArray(res.du_lieu?.bien_the) && res.du_lieu.bien_the.length > 0) {
          duLieuBienThe = res.du_lieu.bien_the;
        }
        if (Array.isArray(res.du_lieu?.hinh_anh) && res.du_lieu.hinh_anh.length > 0) {
          duLieuHinhAnh = res.du_lieu.hinh_anh;
        }
      })
      .catch(() => {});

    function doiAnhChinh(url) {
      if (!anhChinh || !url) return;
      anhChinh.src = url;
      document.querySelectorAll('.gallery-thumb').forEach(t => {
        const src = t.getAttribute('data-src') || '';
        const match = src === url || src.endsWith(url) || url.endsWith(src);
        t.classList.toggle('active', match);
      });
    }

    function apDungBienThe(v) {
      if (!v) return;
      bienTheDangChon = Number(v.id);
      dungLuongChon = v.bo_nho || '';
      mauSacChon = v.mau_sac || '';

      document.querySelectorAll('[data-ct-storage]').forEach(btn => {
        btn.classList.toggle('active', btn.getAttribute('data-ct-storage') === dungLuongChon);
      });
      document.querySelectorAll('[data-ct-color]').forEach(btn => {
        btn.classList.toggle('active', btn.getAttribute('data-ct-color') === mauSacChon);
      });

      if (tenMauEl && mauSacChon) tenMauEl.textContent = mauSacChon;
      if (giaBanEl) giaBanEl.textContent = v.gia_ban_hien_thi;
      if (giaGocEl) {
        giaGocEl.textContent = v.phan_tram_giam > 0 ? v.gia_goc_hien_thi : '';
        giaGocEl.style.display = v.phan_tram_giam > 0 ? '' : 'none';
      }
      if (giamPctEl) {
        giamPctEl.textContent = v.phan_tram_giam > 0 ? `-${v.phan_tram_giam}%` : '';
        giamPctEl.style.display = v.phan_tram_giam > 0 ? 'inline-flex' : 'none';
      }
      if (skuEl && v.sku) skuEl.textContent = v.sku;
      if (tonKhoEl) {
        tonKhoEl.innerHTML = v.con_hang
          ? `<span class="huy-hieu huy-hieu-xanh-la">Còn hàng (${v.ton_kho} máy IMEI sẵn sàng)</span>`
          : `<span class="huy-hieu huy-hieu-do">Tạm hết hàng</span>`;
      }
      if (btnThemGio) btnThemGio.disabled = !v.con_hang;
      if (btnMuaNgay) btnMuaNgay.disabled = !v.con_hang;

      const anhTheoBienThe = duLieuHinhAnh.find(img => Number(img.variant_id) === bienTheDangChon);
      if (anhTheoBienThe?.url) {
        doiAnhChinh(anhTheoBienThe.url);
      } else {
        const anhChinhMacDinh = duLieuHinhAnh.find(img => img.chinh)?.url || anhDuPhong;
        doiAnhChinh(anhChinhMacDinh);
      }

      const btnSoSanh = document.getElementById('kt-btn-so-sanh-ct');
      if (btnSoSanh) btnSoSanh.setAttribute('data-variant-id', String(bienTheDangChon));
    }

    document.addEventListener('click', (e) => {
      // Chọn Dung lượng
      const btnRom = e.target.closest('[data-ct-storage]');
      if (btnRom) {
        const rom = btnRom.getAttribute('data-ct-storage') || '';
        const khopChinhXac = duLieuBienThe.find(v => v.bo_nho === rom && v.mau_sac === mauSacChon);
        const khopDungLuong = khopChinhXac || duLieuBienThe.find(v => v.bo_nho === rom);
        if (khopDungLuong) apDungBienThe(khopDungLuong);
        return;
      }

      // Chọn Màu sắc
      const btnMau = e.target.closest('[data-ct-color]');
      if (btnMau) {
        const mau = btnMau.getAttribute('data-ct-color') || '';
        const khopChinhXac = duLieuBienThe.find(v => v.mau_sac === mau && v.bo_nho === dungLuongChon);
        const khopMau = khopChinhXac || duLieuBienThe.find(v => v.mau_sac === mau);
        if (khopMau) apDungBienThe(khopMau);
        return;
      }

      // Click ảnh thumbnail
      const thumb = e.target.closest('.gallery-thumb');
      if (thumb && anhChinh) {
        const src = thumb.getAttribute('data-src');
        if (src) doiAnhChinh(src);
        return;
      }

      // Lọc đánh giá theo số sao
      const starFilter = e.target.closest('[data-loc-sao]');
      if (starFilter) {
        const sao = starFilter.getAttribute('data-loc-sao');
        document.querySelectorAll('[data-loc-sao]').forEach(b => {
          b.classList.remove('nut-den');
          b.classList.add('nut-vien');
        });
        starFilter.classList.remove('nut-vien');
        starFilter.classList.add('nut-den');
        taiDanhGia(sao);
      }
    });

    async function themVaoGio(chuyenThanhToan = false) {
      if (!bienTheDangChon) return;
      const nut = chuyenThanhToan ? btnMuaNgay : btnThemGio;
      const noiDungCu = nut ? nut.innerHTML : '';
      if (nut) {
        nut.disabled = true;
        nut.innerHTML = '<span class="kt-spin" aria-hidden="true"></span><span>Đang xử lý...</span>';
      }
      try {
        const res = await window.KTApi.post('/api/v1/gio-hang/them', {
          variant_id: bienTheDangChon,
          quantity: 1,
        });
        window.KTChung?.capNhatBadgeGioHang(res.du_lieu?.tong_so_luong || 0);
        hienToast(res.thong_bao || 'Đã thêm vào giỏ hàng.', 'thanh-cong');
        if (chuyenThanhToan) {
          window.location.href = '/thanh-toan';
          return;
        }
      } catch (err) {
        if (err && err.status === 401) {
          setTimeout(() => { window.location.href = '/dang-nhap'; }, 900);
        }
      } finally {
        if (nut) {
          nut.disabled = false;
          nut.innerHTML = noiDungCu;
        }
      }
    }

    btnThemGio?.addEventListener('click', () => themVaoGio(false));
    btnMuaNgay?.addEventListener('click', () => themVaoGio(true));

    function taoHtmlSao(soSao) {
      let html = '';
      for (let i = 1; i <= 5; i++) {
        html += `<i class="${i <= Number(soSao) ? 'ph-fill' : 'ph'} ph-star" aria-hidden="true"></i>`;
      }
      return html;
    }

    // Lọc & gửi đánh giá sản phẩm không reload
    async function taiDanhGia(sao = '') {
      const box = document.getElementById('kt-danh-sach-danh-gia');
      if (!box) return;
      try {
        const url = `/api/v1/san-pham/${productId}/danh-gia${sao ? '?sao=' + encodeURIComponent(sao) : ''}`;
        const res = await window.KTApi.get(url);
        const ds = res.du_lieu?.danh_sach || [];
        if (ds.length === 0) {
          box.innerHTML = `<p class="text-center py-4 mb-0 kt-text-muted">Chưa có đánh giá nào ở mức sao này.</p>`;
          return;
        }
        box.innerHTML = ds.map(dg => `
          <div style="border-bottom:1px solid var(--kt-border);padding:14px 0">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
              <div class="d-flex align-items-center flex-wrap gap-2">
                <strong class="kt-text-ink">${chongXss(dg.nguoi_danh_gia?.ho_ten || 'Khách hàng')}</strong>
                ${dg.da_mua_tai_shop ? '<span class="huy-hieu huy-hieu-xanh-la"><i class="ph ph-check" aria-hidden="true"></i> Đã mua tại KT Shop</span>' : ''}
              </div>
              <span class="kt-text-muted so-lieu" style="font-size:12px">${chongXss(dg.ngay_tao)}</span>
            </div>
            <div class="d-flex align-items-center gap-1 my-1" style="color:var(--kt-gold);font-size:15px">
              ${taoHtmlSao(dg.so_sao)}
              ${dg.tieu_de ? `<strong class="kt-text-ink" style="font-size:14px;margin-left:6px">${chongXss(dg.tieu_de)}</strong>` : ''}
            </div>
            <p class="kt-text-muted" style="margin:6px 0 0;font-size:14px">${chongXss(dg.noi_dung)}</p>
            ${dg.phan_hoi_quan_tri ? `<div class="ct-review-reply"><strong>KT Shop phản hồi:</strong> ${chongXss(dg.phan_hoi_quan_tri)}</div>` : ''}
          </div>
        `).join('');
      } catch (_) {}
    }

    const formDg = document.getElementById('kt-form-danh-gia');
    formDg?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(formDg);
      try {
        const res = await window.KTApi.post('/api/v1/danh-gia', {
          product_id: productId,
          variant_id: bienTheDangChon,
          rating: Number(fd.get('rating') || 5),
          title: String(fd.get('title') || ''),
          comment: String(fd.get('comment') || ''),
        });
        hienToast(res.thong_bao, 'thanh-cong');
        formDg.reset();
        taiDanhGia('');
      } catch (_) {}
    });
  });
})(window, document);
