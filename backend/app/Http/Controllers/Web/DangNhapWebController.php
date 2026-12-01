<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\NguoiDung;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Controller Xác thực Web (Đăng nhập / Đăng xuất qua Session - Routes `/login`, `/logout`).
 * Công dụng: Kiểm tra email/mật khẩu đối chiếu với `nguoi_dung`, tái tạo session (chống Session Fixation) và gắn role vào phiên làm việc.
 */
class DangNhapWebController extends Controller
{
    /**
     * Hiển thị biểu mẫu Đăng nhập hệ thống (GET /login). Nếu đã đăng nhập rồi thì chuyển thẳng về Dashboard.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('pages.dangnhap.dangnhap');
    }

    /**
     * Xử lý xác thực đăng nhập
     */
    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                'max:191',
                'email',
                'regex:/^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$/',
            ],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ], [
            'email.required' => 'Vui lòng nhập địa chỉ email đăng nhập.',
            'email.email' => 'Địa chỉ email không đúng định dạng (phải có ký tự @ và tên miền hợp lệ).',
            'email.regex' => 'Địa chỉ email bắt buộc phải chứa ký tự @ và dấu chấm (.) ở tên miền phía sau (ví dụ: ten@stu.edu.vn).',
            'email.max' => 'Địa chỉ email không được vượt quá 191 ký tự.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải có độ dài tối thiểu 6 ký tự.',
            'password.max' => 'Mật khẩu không được vượt quá 100 ký tự.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = NguoiDung::with(['vaiTro', 'donVi'])->where('email', $email)->first();

        // 1. Kiểm tra sự tồn tại của người dùng và mật khẩu
        if (! $user || ! Hash::check($validated['password'], $user->getAuthPassword())) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Thông tin email hoặc mật khẩu không chính xác.',
                ]);
        }

        // 2. Kiểm tra trạng thái tài khoản (chống đăng nhập tài khoản bị khóa)
        if (! $user->is_active) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Tài khoản đã bị tạm khóa. Vui lòng liên hệ Quản trị viên.',
                ]);
        }

        // 3. Tiến hành đăng nhập phiên làm việc (Session Web)
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        // 4. Lưu thông tin quyền vào session phục vụ giao diện
        session([
            'user_id' => $user->id,
            'user_name' => $user->full_name,
            'user_role' => $user->role,
            'department_id' => $user->department_id,
        ]);

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Đăng nhập thành công! Chào mừng ' . $user->full_name . ' (' . $user->role . ').');
    }

    /**
     * Xử lý đăng xuất phiên làm việc
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('info', 'Bạn đã đăng xuất an toàn khỏi hệ thống.');
    }
}
