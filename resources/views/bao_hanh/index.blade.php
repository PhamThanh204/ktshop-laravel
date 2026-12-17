@extends('bo_cuc.khach_hang')

@section('tieu_de', 'Tra cứu bảo hành điện tử IMEI | KT Shop')

@section('noi_dung')
<div class="khung-chinh" style="margin-top:20px">
    <div class="khoi-noi-dung" style="max-width:860px;margin:0 auto">
        <div style="text-align:center;margin-bottom:20px">
            <img src="{{ asset('hinh_anh/bieu_tuong/shield-warranty.png') }}" alt="Bảo hành điện tử" style="width:74px;margin:0 auto 10px">
            <h1 style="margin:0 0 6px;font-size:24px;font-weight:800;display:inline-flex;align-items:center;gap:8px"><i class="ph-duotone ph-shield-check" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>Tra cứu bảo hành điện tử IMEI</span></h1>
            <p style="margin:0;color:#4b5563">Nhập <strong>Số IMEI (15 chữ số)</strong>, <strong>Số Serial</strong>, <strong>Mã đơn hàng</strong> hoặc <strong>Số điện thoại mua hàng</strong> để kiểm tra tức thì.</p>
        </div>

        <form id="kt-form-bao-hanh" style="display:flex;gap:10px;max-width:640px;margin:0 auto 20px">
            <input type="text" id="kt-input-bao-hanh" name="tu_khoa" value="{{ $tuKhoa }}" class="o-nhap" placeholder="VD: 358694202100001 hoặc KT261201A01 hoặc 0900000002" required>
            <button type="submit" class="nut nut-xanh" style="white-space:nowrap">Tra cứu ngay</button>
        </form>

        <div id="kt-ket-qua-bao-hanh">
            @if($tuKhoa !== '' && count($ketQua) === 0)
                <div style="text-align:center;padding:24px;background:#fef2f2;border-radius:12px;color:#991b1b">
                    Không tìm thấy thiết bị nào khớp với từ khóa "<strong>{{ $tuKhoa }}</strong>".
                </div>
            @endif

            @foreach($ketQua as $item)
                <div style="border:2px solid {{ $item['con_bao_hanh'] ? '#22c55e' : '#cbd5e1' }};border-radius:14px;padding:18px;margin-bottom:14px;background:#f8fafc">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px">
                        <strong style="font-size:17px;color:var(--ss-chu-chinh);display:inline-flex;align-items:center;gap:6px"><i class="ph-duotone ph-device-mobile" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>{{ $item['san_pham'] }} ({{ $item['bien_the'] }})</span></strong>
                        <span class="huy-hieu {{ $item['con_bao_hanh'] ? 'huy-hieu-xanh-la' : 'huy-hieu-xam' }}">
                            {{ $item['con_bao_hanh'] ? "Còn bảo hành ({$item['so_ngay_con_lai']} ngày)" : 'Chưa kích hoạt / Hết hạn' }}
                        </span>
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px;font-size:13px">
                        <div>Số IMEI: <strong><code>{{ $item['imei'] }}</code></strong></div>
                        <div>Số Serial: <strong><code>{{ $item['serial_number'] ?: '—' }}</code></strong></div>
                        <div>Hãng: <strong>{{ $item['thuong_hieu'] }}</strong></div>
                        <div>Thời hạn BH: <strong>{{ $item['bao_hanh_thang'] }} tháng</strong></div>
                        <div>Ngày kích hoạt: <strong>{{ $item['ngay_kich_hoat'] ?: '—' }}</strong></div>
                        <div>Ngày hết hạn: <strong style="color:#16a34a">{{ $item['ngay_het_han'] ?: '—' }}</strong></div>
                        <div>Mã đơn hàng: <strong>{{ $item['ma_don_hang'] ?: '—' }}</strong></div>
                        <div>Chủ sở hữu: <strong>{{ $item['khach_hang'] ?: 'Kho KT Shop' }} {{ $item['so_dien_thoai_che'] ? '('.$item['so_dien_thoai_che'].')' : '' }}</strong></div>
                    </div>
                </div>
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
    box.innerHTML = '<div style="text-align:center;padding:24px;color:#6b7280">Đang truy vấn kho IMEI điện tử...</div>';

    try {
        const res = await window.KTApi.get(`/api/v1/bao-hanh/tra-cuu?tu_khoa=${encodeURIComponent(q)}`);
        const ds = res.du_lieu || [];
        const { chongXss } = window.KTTienIch;
        if (ds.length === 0) {
            box.innerHTML = `<div style="text-align:center;padding:24px;background:#fef2f2;border-radius:12px;color:#991b1b">Không tìm thấy thiết bị nào khớp với "<strong>${chongXss(q)}</strong>".</div>`;
            return;
        }
        box.innerHTML = ds.map(item => `
            <div style="border:2px solid ${item.con_bao_hanh ? '#22c55e' : '#cbd5e1'};border-radius:14px;padding:18px;margin-bottom:14px;background:#f8fafc">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px">
                    <strong style="font-size:17px;color:var(--ss-chu-chinh);display:inline-flex;align-items:center;gap:6px"><i class="ph-duotone ph-device-mobile" style="color:var(--sa-tuong-tac)" aria-hidden="true"></i><span>${chongXss(item.san_pham)} (${chongXss(item.bien_the)})</span></strong>
                    <span class="huy-hieu ${item.con_bao_hanh ? 'huy-hieu-xanh-la' : 'huy-hieu-xam'}">
                        ${item.con_bao_hanh ? `Còn bảo hành (${item.so_ngay_con_lai} ngày)` : 'Chưa kích hoạt / Hết hạn'}
                    </span>
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px;font-size:13px">
                    <div>Số IMEI: <strong><code>${chongXss(item.imei)}</code></strong></div>
                    <div>Số Serial: <strong><code>${chongXss(item.serial_number || '—')}</code></strong></div>
                    <div>Hãng: <strong>${chongXss(item.thuong_hieu)}</strong></div>
                    <div>Thời hạn BH: <strong>${item.bao_hanh_thang} tháng</strong></div>
                    <div>Ngày kích hoạt: <strong>${chongXss(item.ngay_kich_hoat || '—')}</strong></div>
                    <div>Ngày hết hạn: <strong style="color:#16a34a">${chongXss(item.ngay_het_han || '—')}</strong></div>
                    <div>Mã đơn hàng: <strong>${chongXss(item.ma_don_hang || '—')}</strong></div>
                    <div>Chủ sở hữu: <strong>${chongXss(item.khach_hang || 'Kho KT Shop')} ${item.so_dien_thoai_che ? '(' + chongXss(item.so_dien_thoai_che) + ')' : ''}</strong></div>
                </div>
            </div>
        `).join('');
    } catch (_) {
        box.innerHTML = '';
    }
});
</script>
@endpush
