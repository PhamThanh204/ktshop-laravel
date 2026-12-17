/**
 * KT Shop - Giỏ hàng AJAX, Áp mã khuyến mãi, Đặt hàng & Polling thanh toán payOS QR
 */
(function (window, document) {
  'use strict';

  const { debounce, hienToast, dinhDangTienVnd } = window.KTTienIch;

  document.addEventListener('DOMContentLoaded', () => {
    // 1. Trang Giỏ hàng
    const cartWrap = document.getElementById('kt-gio-hang-wrap');
    if (cartWrap) {
      const capNhatSoLuongApi = debounce(async (itemId, qty) => {
        try {
          const res = await window.KTApi.patch(`/api/v1/gio-hang/${itemId}`, { quantity: qty });
          capNhatGiaoDienGio(res.du_lieu);
          hienToast('Đã cập nhật giỏ hàng.', 'thanh-cong', 2000);
        } catch (_) {
          window.location.reload();
        }
      }, 280);

      function capNhatGiaoDienGio(data) {
        window.KTChung?.capNhatBadgeGioHang(data.tong_so_luong);
        const elTamTinh = document.getElementById('kt-cart-subtotal');
        const elPhiShip = document.getElementById('kt-cart-ship');
        const elTong = document.getElementById('kt-cart-total');
        if (elTamTinh) elTamTinh.textContent = data.tam_tinh_hien_thi;
        if (elPhiShip) elPhiShip.textContent = data.phi_van_chuyen_hien_thi;
        if (elTong) elTong.textContent = data.tong_thanh_toan_hien_thi;

        (data.danh_sach || []).forEach(it => {
          const lineEl = document.querySelector(`[data-line-total="${it.id}"]`);
          if (lineEl) lineEl.textContent = it.thanh_tien_hien_thi;
        });

        if ((data.danh_sach || []).length === 0) {
          window.location.reload();
        }
      }

      cartWrap.addEventListener('click', async (e) => {
        const btnTru = e.target.closest('[data-qty-minus]');
        const btnCong = e.target.closest('[data-qty-plus]');
        const btnXoa = e.target.closest('[data-cart-remove]');

        if (btnTru || btnCong) {
          const itemId = Number((btnTru || btnCong).getAttribute(btnTru ? 'data-qty-minus' : 'data-qty-plus'));
          const inp = cartWrap.querySelector(`input[data-qty-input="${itemId}"]`);
          if (!inp) return;
          const max = Number(inp.getAttribute('max') || 20);
          let val = Number(inp.value || 1) + (btnCong ? 1 : -1);
          if (val < 1) val = 1;
          if (val > max) {
            hienToast(`Kho chỉ còn ${max} máy cho phiên bản này.`, 'canh-bao');
            val = max;
          }
          inp.value = String(val);
          capNhatSoLuongApi(itemId, val);
          return;
        }

        if (btnXoa) {
          const itemId = Number(btnXoa.getAttribute('data-cart-remove'));
          try {
            const res = await window.KTApi.delete(`/api/v1/gio-hang/${itemId}`);
            btnXoa.closest('[data-cart-row]')?.remove();
            capNhatGiaoDienGio(res.du_lieu);
            hienToast(res.thong_bao, 'canh-bao');
          } catch (_) {}
        }
      });
    }

    // 2. Trang Thanh toán (Áp mã khuyến mãi + Đặt hàng API)
    const formDatHang = document.getElementById('kt-form-dat-hang');
    if (formDatHang) {
      const inpCoupon = document.getElementById('kt-coupon-code');
      const btnApMa = document.getElementById('kt-btn-ap-ma');
      const subtotal = Number(formDatHang.getAttribute('data-subtotal') || 0);
      const shipFee = Number(formDatHang.getAttribute('data-ship-fee') || 0);

      // Chọn nhanh từ sổ địa chỉ đã lưu
      document.querySelectorAll('[data-chon-dia-chi]').forEach(card => {
        card.addEventListener('click', () => {
          document.querySelectorAll('[data-chon-dia-chi]').forEach(c => c.classList.remove('is-selected'));
          card.classList.add('is-selected');
          formDatHang.querySelector('[name="recipient_name"]').value = card.getAttribute('data-name') || '';
          formDatHang.querySelector('[name="recipient_phone"]').value = card.getAttribute('data-phone') || '';
          formDatHang.querySelector('[name="shipping_address"]').value = card.getAttribute('data-address') || '';
        });
      });

      document.querySelectorAll('[data-ma-goi-y]').forEach(b => {
        b.addEventListener('click', () => {
          if (inpCoupon) inpCoupon.value = b.getAttribute('data-ma-goi-y') || '';
          btnApMa?.click();
        });
      });

      btnApMa?.addEventListener('click', async () => {
        const code = (inpCoupon?.value || '').trim();
        if (!code) {
          hienToast('Vui lòng nhập mã khuyến mãi.', 'canh-bao');
          return;
        }
        try {
          const res = await window.KTApi.post('/api/v1/khuyen-mai/kiem-tra', { code, subtotal });
          const d = res.du_lieu;
          document.getElementById('kt-checkout-discount').textContent = '-' + d.so_tien_giam_hien_thi;
          document.getElementById('kt-checkout-total').textContent = d.tong_thanh_toan_hien_thi;
          const note = document.getElementById('kt-coupon-note');
          if (note) {
            note.innerHTML = `<span class="huy-hieu huy-hieu-xanh-la"><i class="ph-fill ph-check-circle" aria-hidden="true"></i> Đã áp dụng ${d.ma_code}: Giảm ${d.so_tien_giam_hien_thi}</span>`;
          }
          hienToast(res.thong_bao, 'thanh-cong');
        } catch (_) {
          document.getElementById('kt-checkout-discount').textContent = '0₫';
          document.getElementById('kt-checkout-total').textContent = dinhDangTienVnd(subtotal + shipFee);
        }
      });

      // Modal xác thực OTP 6 ô khi mua sắm
      const otpModalEl = document.getElementById('kt-checkout-otp-modal');
      const otpBoxes = Array.from(document.querySelectorAll('#kt-checkout-otp-boxes .kt-otp-box'));
      const otpErrorEl = document.getElementById('kt-checkout-otp-error');
      const otpErrorTextEl = document.getElementById('kt-checkout-otp-error-text');
      const otpEmailEl = document.getElementById('kt-otp-masked-email');
      const otpMinEl = document.getElementById('kt-otp-expire-min');
      const otpDevEl = document.getElementById('kt-checkout-otp-dev');
      const btnResendOtp = document.getElementById('kt-checkout-otp-resend');
      const btnConfirmOtp = document.getElementById('kt-checkout-otp-confirm');
      const btnSubmit = document.getElementById('kt-btn-dat-hang');
      const bsOtpModal = (otpModalEl && window.bootstrap) ? new window.bootstrap.Modal(otpModalEl) : null;

      let resendTimer = null;
      let resendSeconds = 0;
      let otpSessionActive = false;

      function hienLoiModalOtp(msg) {
        if (!otpErrorEl || !otpErrorTextEl) return;
        if (!msg) {
          otpErrorEl.classList.remove('hien');
          otpErrorTextEl.textContent = '';
          otpBoxes.forEach(b => b.classList.remove('is-invalid'));
          return;
        }
        otpErrorTextEl.textContent = msg;
        otpErrorEl.classList.add('hien');
        otpBoxes.forEach(b => b.classList.add('is-invalid'));
      }

      function batDauDemNguocGuiLai(soGiay) {
        if (resendTimer) clearInterval(resendTimer);
        resendSeconds = Math.max(0, Number(soGiay || 60));
        if (!btnResendOtp) return;
        const capNhatNhan = () => {
          if (resendSeconds > 0) {
            btnResendOtp.disabled = true;
            btnResendOtp.innerHTML = `Gửi lại (<span class="so-lieu">${resendSeconds}</span>s)`;
          } else {
            btnResendOtp.disabled = false;
            btnResendOtp.textContent = 'Gửi lại mã OTP';
          }
        };
        capNhatNhan();
        if (resendSeconds <= 0) return;
        resendTimer = setInterval(() => {
          resendSeconds--;
          capNhatNhan();
          if (resendSeconds <= 0) {
            clearInterval(resendTimer);
            resendTimer = null;
          }
        }, 1000);
      }

      function layMaOtpNhap() {
        return otpBoxes.map(b => (b.value || '').trim()).join('');
      }

      function xoaTrangOInputOtp() {
        otpBoxes.forEach(b => {
          b.value = '';
          b.classList.remove('is-invalid');
        });
      }

      function thuThapDuLieuDonHang() {
        const fd = new FormData(formDatHang);
        return {
          recipient_name: String(fd.get('recipient_name') || '').trim(),
          recipient_phone: String(fd.get('recipient_phone') || '').trim(),
          shipping_address: String(fd.get('shipping_address') || '').trim(),
          payment_method: String(fd.get('payment_method') || 'payos'),
          coupon_code: String(fd.get('coupon_code') || '').trim(),
          note: String(fd.get('note') || '').trim(),
        };
      }

      otpBoxes.forEach((inp, idx) => {
        inp.addEventListener('input', () => {
          hienLoiModalOtp('');
          inp.value = inp.value.replace(/\D/g, '').slice(0, 1);
          if (inp.value && idx < otpBoxes.length - 1) {
            otpBoxes[idx + 1].focus();
          }
        });
        inp.addEventListener('keydown', (e) => {
          if (e.key === 'Backspace' && !inp.value && idx > 0) {
            otpBoxes[idx - 1].focus();
          } else if (e.key === 'ArrowLeft' && idx > 0) {
            otpBoxes[idx - 1].focus();
          } else if (e.key === 'ArrowRight' && idx < otpBoxes.length - 1) {
            otpBoxes[idx + 1].focus();
          } else if (e.key === 'Enter' && layMaOtpNhap().length === 6) {
            e.preventDefault();
            btnConfirmOtp?.click();
          }
        });
        inp.addEventListener('paste', (e) => {
          const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
          if (pasted.length > 0) {
            e.preventDefault();
            hienLoiModalOtp('');
            pasted.split('').forEach((ch, i) => {
              if (otpBoxes[i]) otpBoxes[i].value = ch;
            });
            otpBoxes[Math.min(pasted.length, otpBoxes.length) - 1]?.focus();
          }
        });
      });

      otpModalEl?.addEventListener('shown.bs.modal', () => {
        const oTrong = otpBoxes.find(b => !b.value) || otpBoxes[0];
        oTrong?.focus();
      });

      async function guiYeuCauOtpDatHang(laGuiLai) {
        hienLoiModalOtp('');
        try {
          const res = await window.KTApi.post('/api/v1/don-hang/gui-otp-xac-nhan', {}, { imLangLoi: true });
          const d = res.du_lieu || {};
          otpSessionActive = true;
          if (otpEmailEl && d.email_che) otpEmailEl.textContent = d.email_che;
          if (otpMinEl && d.thoi_han_phut) otpMinEl.textContent = String(d.thoi_han_phut);
          if (otpDevEl) {
            if (d.ma_otp_test) {
              otpDevEl.style.display = 'block';
              otpDevEl.innerHTML = `<i class="ph-duotone ph-key" aria-hidden="true"></i> <strong>Mã OTP đặt hàng (kiểm thử):</strong> <span class="so-lieu" style="font-size:18px;font-weight:800;letter-spacing:3px;color:var(--kt-crimson)">${d.ma_otp_test}</span>`;
            } else {
              otpDevEl.style.display = 'none';
              otpDevEl.innerHTML = '';
            }
          }
          xoaTrangOInputOtp();
          batDauDemNguocGuiLai(d.cho_gui_lai_giay || 60);
          hienToast(res.thong_bao || 'Đã gửi mã OTP 6 chữ số về Gmail của bạn.', 'thanh-cong');
          if (!laGuiLai) bsOtpModal?.show();
          return true;
        } catch (err) {
          const status = err?.status || 0;
          const msg = err?.message || 'Không thể gửi mã OTP lúc này.';
          if (status === 429 && !laGuiLai) {
            // Mã OTP gửi gần đây vẫn còn hiệu lực — mở modal để khách nhập ngay
            otpSessionActive = true;
            const matchSec = msg.match(/(\d+)\s*giây/);
            batDauDemNguocGuiLai(matchSec ? Number(matchSec[1]) : 30);
            bsOtpModal?.show();
            hienToast('Mã OTP vừa gửi trước đó vẫn còn hiệu lực. Vui lòng kiểm tra Gmail.', 'canh-bao');
            return true;
          }
          if (laGuiLai) {
            hienLoiModalOtp(msg);
          } else {
            hienToast(msg, 'loi');
          }
          return false;
        }
      }

      btnResendOtp?.addEventListener('click', async () => {
        if (btnResendOtp.disabled) return;
        btnResendOtp.disabled = true;
        btnResendOtp.textContent = 'Đang gửi lại...';
        const ok = await guiYeuCauOtpDatHang(true);
        if (!ok && resendSeconds <= 0) {
          btnResendOtp.disabled = false;
          btnResendOtp.textContent = 'Gửi lại mã OTP';
        }
      });

      btnConfirmOtp?.addEventListener('click', async () => {
        const otpCode = layMaOtpNhap();
        if (!/^\d{6}$/.test(otpCode)) {
          hienLoiModalOtp('Vui lòng nhập đủ 6 chữ số mã OTP đã gửi về Gmail.');
          (otpBoxes.find(b => !b.value) || otpBoxes[0])?.focus();
          return;
        }

        hienLoiModalOtp('');
        const duLieu = thuThapDuLieuDonHang();
        btnConfirmOtp.disabled = true;
        btnConfirmOtp.innerHTML = '<i class="ph ph-spinner-gap" aria-hidden="true"></i><span>Đang xác thực &amp; tạo đơn...</span>';

        try {
          const res = await window.KTApi.post('/api/v1/don-hang/dat-hang', {
            ...duLieu,
            otp_code: otpCode,
          }, { imLangLoi: true });
          otpSessionActive = false;
          bsOtpModal?.hide();
          hienToast(res.thong_bao || 'Đặt hàng thành công.', 'thanh-cong');
          window.location.href = res.du_lieu.redirect_url;
        } catch (err) {
          hienLoiModalOtp(err?.message || 'Mã OTP không chính xác hoặc đã hết hạn.');
          btnConfirmOtp.disabled = false;
          btnConfirmOtp.innerHTML = '<i class="ph ph-check-circle" aria-hidden="true"></i><span>Xác nhận đặt hàng</span>';
        }
      });

      formDatHang.addEventListener('submit', async (e) => {
        e.preventDefault();
        const duLieu = thuThapDuLieuDonHang();
        if (!duLieu.recipient_name || !duLieu.recipient_phone || !duLieu.shipping_address) {
          hienToast('Vui lòng điền đầy đủ họ tên, số điện thoại và địa chỉ giao hàng.', 'canh-bao');
          return;
        }

        if (otpSessionActive && resendSeconds > 0 && bsOtpModal) {
          hienLoiModalOtp('');
          bsOtpModal.show();
          return;
        }

        if (btnSubmit) {
          btnSubmit.disabled = true;
          btnSubmit.innerHTML = '<i class="ph ph-spinner-gap" aria-hidden="true"></i><span>Đang gửi mã OTP xác thực...</span>';
        }

        await guiYeuCauOtpDatHang(false);

        if (btnSubmit) {
          btnSubmit.disabled = false;
          btnSubmit.innerHTML = '<i class="ph-duotone ph-shield-check" aria-hidden="true"></i><span>Xác nhận &amp; Đặt hàng</span>';
        }
      });
    }

    // 3. Màn hình VietQR thanh toán PayOS (Render QR thật + Sao chép nhanh + Đồng bộ realtime 3 giây)
    const payosBox = document.getElementById('kt-payos-screen');
    if (payosBox) {
      const maDon = payosBox.getAttribute('data-order-code');
      let conLai = Number(payosBox.getAttribute('data-seconds-left') || 900);
      const timerEl = document.getElementById('kt-payos-countdown');
      const statusTextEl = document.getElementById('kt-payos-status-text');
      let daThanhCong = false;

      // Render mã VietQR thật từ chuỗi EMVCo của PayOS bằng QRCode.js (có fallback ảnh VietQR chuẩn NAPAS)
      const qrEl = document.getElementById('kt-vietqr-canvas');
      if (qrEl) {
        const payload = qrEl.getAttribute('data-qr-payload') || '';
        const fallbackImg = qrEl.getAttribute('data-fallback-img') || '';
        if (payload && typeof window.QRCode === 'function') {
          try {
            qrEl.innerHTML = '';
            new window.QRCode(qrEl, {
              text: payload,
              width: 224,
              height: 224,
              colorDark: '#102A43',
              colorLight: '#FFFFFF',
              correctLevel: window.QRCode.CorrectLevel.M,
            });
          } catch (_) {
            if (fallbackImg) {
              qrEl.innerHTML = `<img src="${fallbackImg}" alt="Mã VietQR thanh toán" style="width:224px;height:224px;object-fit:contain">`;
            }
          }
        } else if (fallbackImg) {
          qrEl.innerHTML = `<img src="${fallbackImg}" alt="Mã VietQR thanh toán" style="width:224px;height:224px;object-fit:contain">`;
        }
      }

      // Nút sao chép nhanh số tài khoản, số tiền, nội dung chuyển khoản
      payosBox.addEventListener('click', async (e) => {
        const btnCopy = e.target.closest('[data-copy-text]');
        if (!btnCopy) return;
        const text = btnCopy.getAttribute('data-copy-text') || '';
        const label = btnCopy.getAttribute('data-copy-label') || 'thông tin';
        if (!text) return;
        try {
          if (navigator.clipboard && navigator.clipboard.writeText) {
            await navigator.clipboard.writeText(text);
          } else {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            ta.remove();
          }
          const span = btnCopy.querySelector('span');
          const oldText = span ? span.textContent : 'Sao chép';
          if (span) span.textContent = 'Đã chép';
          btnCopy.classList.add('da-chep');
          hienToast(`Đã sao chép ${label}.`, 'thanh-cong', 2200);
          setTimeout(() => {
            if (span) span.textContent = oldText;
            btnCopy.classList.remove('da-chep');
          }, 1800);
        } catch (_) {
          hienToast('Không thể sao chép tự động. Vui lòng bôi đen để sao chép.', 'canh-bao');
        }
      });

      const tick = setInterval(() => {
        if (conLai <= 0) {
          clearInterval(tick);
          if (timerEl) timerEl.textContent = '00:00 (Hết hạn)';
          return;
        }
        conLai--;
        const mm = String(Math.floor(conLai / 60)).padStart(2, '0');
        const ss = String(conLai % 60).padStart(2, '0');
        if (timerEl) timerEl.textContent = `${mm}:${ss}`;
      }, 1000);

      const poll = setInterval(async () => {
        if (daThanhCong) return;
        try {
          const res = await window.KTApi.get(`/api/v1/thanh-toan/trang-thai/${encodeURIComponent(maDon)}`, {
            imLangLoi: true,
          });
          if (res.du_lieu?.da_thanh_toan) {
            daThanhCong = true;
            clearInterval(poll);
            clearInterval(tick);
            if (statusTextEl) {
              statusTextEl.classList.add('thanh-cong');
              statusTextEl.innerHTML = '<i class="ph-fill ph-check-circle" aria-hidden="true"></i><span>Thanh toán thành công! Đang chuyển hướng...</span>';
            }
            hienToast('Thanh toán VietQR PayOS thành công. Đang chuyển tới chi tiết đơn hàng...', 'thanh-cong');
            setTimeout(() => { window.location.href = res.du_lieu.redirect_url; }, 1100);
          }
        } catch (_) {}
      }, 3000);

      const btnGiaLap = document.getElementById('kt-btn-gia-lap-payos');
      btnGiaLap?.addEventListener('click', async () => {
        btnGiaLap.disabled = true;
        btnGiaLap.textContent = 'Đang xác nhận giao dịch...';
        try {
          const res = await window.KTApi.post('/api/v1/thanh-toan/gia-lap-payos', { order_code: maDon });
          daThanhCong = true;
          clearInterval(poll);
          clearInterval(tick);
          hienToast(res.thong_bao, 'thanh-cong');
          setTimeout(() => { window.location.href = `/don-hang/${encodeURIComponent(maDon)}`; }, 900);
        } catch (_) {
          btnGiaLap.disabled = false;
          btnGiaLap.innerHTML = '<i class="ph ph-lightning" aria-hidden="true"></i><span>Xác nhận thanh toán PayOS kiểm thử</span>';
        }
      });
    }
  });
})(window, document);
