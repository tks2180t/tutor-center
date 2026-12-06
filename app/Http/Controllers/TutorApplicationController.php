<?php

namespace App\Http\Controllers;

use App\Enums\TrangThaiDuyetHoSo;
use App\Enums\TrangThaiLopHoc;
use App\Enums\TrangThaiUngTuyen;
use App\Models\DonUngTuyen;
use App\Models\LopHoc;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TutorApplicationController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $donUngTuyens = DonUngTuyen::with(['lopHoc.monHoc'])
            ->where('ma_gia_su', $user->mataikhoan)
            ->orderBy('ngay_tao', 'desc')
            ->get();

        return view('tutor.applications', compact('donUngTuyens'));
    }

    public function store(Request $request, $id)
    {
        $user = Auth::user();
        $hoSo = $user->hoSoGiaSu;

        // Enum: DaDuyet (PascalCase)
        if (!$hoSo || $hoSo->trang_thai_duyet !== TrangThaiDuyetHoSo::DaDuyet) {
            return redirect()->back()->with('error', 'Hồ sơ của bạn chưa được duyệt. Vui lòng cập nhật và chờ duyệt trước khi ứng tuyển.');
        }

        $lopHoc = LopHoc::findOrFail($id);

        if ($lopHoc->trang_thai !== TrangThaiLopHoc::DaDang) {
            return redirect()->back()->with('error', 'Lớp học này hiện không còn nhận ứng tuyển.');
        }

        $daUngTuyen = DonUngTuyen::where('ma_lop_hoc', $id)
            ->where('ma_gia_su', $user->mataikhoan)
            ->exists();

        if ($daUngTuyen) {
            return redirect()->back()->with('error', 'Bạn đã ứng tuyển lớp học này rồi.');
        }

        DonUngTuyen::create([
            'ma_lop_hoc' => $id,
            'ma_gia_su'  => $user->mataikhoan,
            'loi_nhan'   => $request->input('loi_nhan'),
            'trang_thai' => TrangThaiUngTuyen::ChoDuyet, // PascalCase
            'ngay_tao'   => now(),
        ]);

        return redirect()->route('tutor.applications.index')
            ->with('success', 'Gửi đơn ứng tuyển thành công! Vui lòng chờ quản trị viên xét duyệt.');
    }

    // Route web.php gọi @withdraw → dùng withdraw() thay vì cancel()
    public function withdraw($id)
    {
        $user = Auth::user();

        $don = DonUngTuyen::where('ma_don_ung_tuyen', $id)
            ->where('ma_gia_su', $user->mataikhoan)
            ->firstOrFail();

        if ($don->trang_thai !== TrangThaiUngTuyen::ChoDuyet) {
            return redirect()->back()->with('error', 'Chỉ có thể rút đơn khi đơn đang ở trạng thái Chờ duyệt.');
        }

        $don->update(['trang_thai' => TrangThaiUngTuyen::DaRut]); // PascalCase

        return redirect()->back()->with('success', 'Đã rút đơn ứng tuyển.');
    }
}
