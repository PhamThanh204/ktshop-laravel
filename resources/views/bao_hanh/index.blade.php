@extends('bo_cuc.khach_hang')

@section('tieu_de', 'Tra cứu bảo hành điện tử IMEI | KT Shop')

@section('noi_dung')
<div class="khung-chinh" style="margin-top:22px;margin-bottom:36px">
    <div class="khoi-noi-dung" style="max-width:860px;margin:0 auto">
        <div class="text-center mb-4">
            <img src="{{ asset('hinh_anh/bieu_tuong/shield-warranty.png') }}" alt="Bảo hành điện tử" style="width:70px;margin:0 auto 12px">
            <h1 class="tieu-de-trang justify-content-center mb-2">
                <i class="ph-duotone ph-shield-check" style="color:var(--kt-accent)" aria-hidden="true"></i>
                <span>Tra cứu bảo hành điện tử IMEI</span>
            </h1>
            <p class="kt-text-muted mb-0">
                Nhập <strong>Số IMEI (15 chữ số)</strong>, <strong>Số Serial</strong>, <strong>Mã đơn hàng</strong> hoặc <strong>Số điện thoại mua hàng</strong> để kiểm tra chứng thư bảo hành tức thì.
            </p>
        </div>

        <form id="kt-form-bao-hanh" class="d-flex gap-2 mx-auto mb-4" style="max-width:640px">
            <input type="text" id="kt-input-bao-hanh" name="tu_khoa" value="{{ $tuKhoa }}" class="form-control so-lieu" placeholder="VD: 358694202100001 hoặc KT261201A01" required aria-label="Nhập số IMEI hoặc mã đơn hàng">
            <button type="submit" class="nut nut-xanh text-nowrap">Tra cứu ngay</button>
        </form>

        <div id="kt-ket-qua-bao-hanh">
            @if($tuKhoa !== '' && count($ketQua) === 0)
                <div class="kt-accent-box text-center py-4 kt-text-price">
                    Không tìm thấy thiết bị nào khớp với từ khóa "<strong>{{ $tuKhoa }}</strong>".
                </div>
            @endif

            @foreach($ketQua as $item)
                <article class="bh-cert-card {{ $item['con_bao_hanh'] ? 'con-han' : '' }} mb-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3" style="border-bottom:1px solid var(--kt-border)">
                        <div>
                            <div class="kt-text-muted mb-1" style="font-size:12px;font-weight:600">Chứng thư bảo hành điện tử KT Shop</div>
                            <strong class="kt-text-ink d-inline-flex align-items-center gap-2" style="font-size:17px">
                                <i class="ph-duotone ph-device-mobile" style="color:var(--kt-accent)" aria-hidden="true"></i>
                                <span>{{ $item['san_pham'] }} ({{ $item['bien_the'] }})</span>
                            </strong>
                        </div>
                        <span class="huy-hieu {{ $item['con_bao_hanh'] ? 'huy-hieu-xanh-la' : 'huy-hieu-xam' }}">
                            {{ $item['con_bao_hanh'] ? "Còn bảo hành ({$item['so_ngay_con_lai']} ngày)" : 'Chưa kích hoạt / Hết hạn' }}
                        </span>
                    </div>
                    <div class="bao-hanh-luoi">
                        <div><span>Số IMEI:</span> <strong><code>{{ $item['imei'] }}</code></strong></div>
                        <div><span>Số Serial:</span> <strong><code>{{ $item['serial_number'] ?: '—' }}</code></strong></div>
                        <div><span>Thương hiệu:</span> <strong>{{ $item['thuong_hieu'] }}</strong></div>
                        <div><span>Thời hạn bảo hành:</span> <strong class="so-lieu">{{ $item['bao_hanh_thang'] }} tháng</strong></div>
                        <div><span>Ngày kích hoạt:</span> <strong class="so-lieu">{{ $item['ngay_kich_hoat'] ?: '—' }}</strong></div>
                        <div><span>Ngày hết hạn:</span> <strong class="kt-text-emerald so-lieu">{{ $item['ngay_het_han'] ?: '—' }}</strong></div>
                        <div><span>Mã đơn hàng:</span> <strong class="so-lieu">{{ $item['ma_don_hang'] ?: '—' }}</strong></div>
                        <div><span>Chủ sở hữu:</span> <strong>{{ $item['khach_hang'] ?: 'Kho KT Shop' }} {{ $item['so_dien_thoai_che'] ? '('.$item['so_dien_thoai_che'].')' : '' }}</strong></div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('kt-form-bao-hanh')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const q = document.getElementById('kt-input-bao-hanh').value.trim();
    const box = document.getElementById('kt-ket-qua-bao-hanh');
    if (!q) return;
    box.innerHTML = '<div class="text-center py-4 kt-text-muted">Đang truy vấn kho IMEI điện tử...</div>';

    try {
        const res = await window.KTApi.get(`/api/v1/bao-hanh/tra-cuu?tu_khoa=${encodeURIComponent(q)}`);
        const ds = res.du_lieu || [];
        const { chongXss } = window.KTTienIch;
        if (ds.length === 0) {
            box.innerHTML = `<div class="kt-accent-box text-center py-4 kt-text-price">Không tìm thấy thiết bị nào khớp với "<strong>${chongXss(q)}</strong>".</div>`;
            return;
        }
        box.innerHTML = ds.map(item => `
            <article class="bh-cert-card ${item.con_bao_hanh ? 'con-han' : ''} mb-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3" style="border-bottom:1px solid var(--kt-border)">
                    <div>
                        <div class="kt-text-muted mb-1" style="font-size:12px;font-weight:600">Chứng thư bảo hành điện tử KT Shop</div>
                        <strong class="kt-text-ink d-inline-flex align-items-center gap-2" style="font-size:17px">
                            <i class="ph-duotone ph-device-mobile" style="color:var(--kt-accent)" aria-hidden="true"></i>
                            <span>${chongXss(item.san_pham)} (${chongXss(item.bien_the)})</span>
                        </strong>
                    </div>
                    <span class="huy-hieu ${item.con_bao_hanh ? 'huy-hieu-xanh-la' : 'huy-hieu-xam'}">
                        ${item.con_bao_hanh ? `Còn bảo hành (${item.so_ngay_con_lai} ngày)` : 'Chưa kích hoạt / Hết hạn'}
                    </span>
                </div>
                <div class="bao-hanh-luoi">
                    <div><span>Số IMEI:</span> <strong><code>${chongXss(item.imei)}</code></strong></div>
                    <div><span>Số Serial:</span> <strong><code>${chongXss(item.serial_number || '—')}</code></strong></div>
                    <div><span>Thương hiệu:</span> <strong>${chongXss(item.thuong_hieu)}</strong></div>
                    <div><span>Thời hạn bảo hành:</span> <strong class="so-lieu">${item.bao_hanh_thang} tháng</strong></div>
                    <div><span>Ngày kích hoạt:</span> <strong class="so-lieu">${chongXss(item.ngay_kich_hoat || '—')}</strong></div>
                    <div><span>Ngày hết hạn:</span> <strong class="kt-text-emerald so-lieu">${chongXss(item.ngay_het_han || '—')}</strong></div>
                    <div><span>Mã đơn hàng:</span> <strong class="so-lieu">${chongXss(item.ma_don_hang || '—')}</strong></div>
                    <div><span>Chủ sở hữu:</span> <strong>${chongXss(item.khach_hang || 'Kho KT Shop')} ${item.so_dien_thoai_che ? '(' + chongXss(item.so_dien_thoai_che) + ')' : ''}</strong></div>
                </div>
            </article>
        `).join('');
    } catch (_) {
        box.innerHTML = '';
    }
});
</script>
@endpush
