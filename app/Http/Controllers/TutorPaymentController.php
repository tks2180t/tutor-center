<?php

namespace App\Http\Controllers;

use App\Enums\TrangThaiLopHoc;
use App\Enums\TrangThaiThanhToan;
use App\Models\LopHoc;
use App\Models\ThanhToan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TutorPaymentController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $lichSuThanhToan = ThanhToan::with(['lopHoc', 'hoanPhi'])
            ->where('ma_gia_su', $user->mataikhoan)
            ->orderBy('ngay_tao', 'desc')
            ->get();

        $lopChoDongPhi = LopHoc::where('ma_gia_su_duoc_giao', $user->mataikhoan)
            ->where('trang_thai', TrangThaiLopHoc::ChoDongPhi)
            ->get();

        return view('tutor.payments', compact('lichSuThanhToan', 'lopChoDongPhi'));
    }

    // Route web.php gọi @submitProof → dùng submitProof() thay vì storePayment()
    public function submitProof(Request $request, $id)
    {
        $request->validate([
            'so_tien'       => 'required|numeric|min:0',
            'phuong_thuc'   => 'required|in:chuyen_khoan,tien_mat,vi_dien_tu',
            'ma_giao_dich'  => 'required|string|max:100',
            'anh_bien_lai'  => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $user = Auth::user();

        // Chỉ được nộp minh chứng cho lớp mình được giao và đang ở trạng thái Chờ đóng phí
        $lopHoc = LopHoc::where('ma_lop_hoc', $id)
            ->where('ma_gia_su_duoc_giao', $user->mataikhoan)
            ->where('trang_thai', TrangThaiLopHoc::ChoDongPhi)
            ->firstOrFail();

        $path = $request->file('anh_bien_lai')->store('bien_lai', 'public');

        ThanhToan::create([
            'ma_lop_hoc'    => $lopHoc->ma_lop_hoc,
            'ma_gia_su'     => $user->mataikhoan,
            'so_tien'       => $request->so_tien,
            'phuong_thuc'   => $request->phuong_thuc,
            'ma_giao_dich'  => $request->ma_giao_dich,
            'anh_bien_lai'  => $path,
            'trang_thai'    => TrangThaiThanhToan::ChoXacNhan, // PascalCase
            'ngay_tao'      => now(),
        ]);

        return redirect()->back()->with('success', 'Đã gửi thông tin thanh toán, vui lòng chờ quản trị viên xác nhận.');
    }
}
