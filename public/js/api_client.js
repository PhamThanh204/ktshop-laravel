/**
 * KT Shop - Bộ gọi RESTful API v1 trung tâm (Fetch + CSRF + AbortController + Timeout)
 */
(function (window) {
  'use strict';

  const boHuyTheoKhoa = new Map();

  function layCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
  }

  async function goiApi(url, tuyChon = {}) {
    const {
      method = 'GET',
      body = null,
      abortKey = null,
      timeoutMs = 15000,
      imLangLoi = false,
    } = tuyChon;

    if (abortKey && boHuyTheoKhoa.has(abortKey)) {
      boHuyTheoKhoa.get(abortKey).abort();
    }

    const controller = new AbortController();
    if (abortKey) {
      boHuyTheoKhoa.set(abortKey, controller);
    }

    const timer = setTimeout(() => controller.abort(), timeoutMs);

    const headers = {
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-TOKEN': layCsrfToken(),
    };

    const fetchOpts = {
      method,
      headers,
      credentials: 'same-origin',
      signal: controller.signal,
    };

    if (body !== null && method !== 'GET' && method !== 'HEAD') {
      if (body instanceof FormData) {
        fetchOpts.body = body;
      } else {
        headers['Content-Type'] = 'application/json';
        fetchOpts.body = JSON.stringify(body);
      }
    }

    try {
      const res = await fetch(url, fetchOpts);
      clearTimeout(timer);

      let data = null;
      try {
        data = await res.json();
      } catch (_) {
        data = { thanh_cong: false, thong_bao: 'Phản hồi máy chủ không hợp lệ.' };
      }

      if (!res.ok || data.thanh_cong === false) {
        const msg = data?.thong_bao || `Lỗi hệ thống (${res.status}).`;
        if (!imLangLoi && window.KTTienIch) {
          window.KTTienIch.hienToast(msg, 'loi');
        }
        const err = new Error(msg);
        err.status = res.status;
        err.payload = data;
        throw err;
      }

      return data;
    } catch (err) {
      clearTimeout(timer);
      if (err.name === 'AbortError') {
        throw err;
      }
      if (!err.status && !imLangLoi && window.KTTienIch) {
        window.KTTienIch.hienToast('Không thể kết nối máy chủ. Vui lòng thử lại.', 'loi');
      }
      throw err;
    } finally {
      if (abortKey && boHuyTheoKhoa.get(abortKey) === controller) {
        boHuyTheoKhoa.delete(abortKey);
      }
    }
  }

  window.KTApi = {
    get: (url, opts = {}) => goiApi(url, { ...opts, method: 'GET' }),
    post: (url, body, opts = {}) => goiApi(url, { ...opts, method: 'POST', body }),
    patch: (url, body, opts = {}) => goiApi(url, { ...opts, method: 'PATCH', body }),
    put: (url, body, opts = {}) => goiApi(url, { ...opts, method: 'PUT', body }),
    delete: (url, opts = {}) => goiApi(url, { ...opts, method: 'DELETE' }),
  };
})(window);
