<?php

use App\Http\Controllers\Web\DangNhapWebController;
use App\Http\Controllers\Web\ChuongTrinhHopWebController;
use App\Http\Controllers\Web\BangDieuHanhWebController;
use App\Http\Controllers\Web\TaiLieuWebController;
use App\Http\Controllers\Web\HoSoCaNhanWebController;
use App\Http\Controllers\Web\PhienHopWebController;
use App\Http\Controllers\Web\ThanhVienHdtWebController;
use App\Http\Controllers\Web\NghiQuyetWebController;
use App\Http\Controllers\Web\HoSoTrinhWebController;
use App\Http\Controllers\Web\BaoCaoWebController;
use App\Http\Controllers\Web\NhiemVuWebController;
use App\Http\Controllers\Web\NguoiDungWebController;
use App\Http\Controllers\Web\BieuQuyetWebController;
use App\Http\Controllers\Web\DonViWebController;
use App\Http\Controllers\Web\VaiTroWebController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Hệ thống Quản lý Hoạt động Hội đồng trường STU
|--------------------------------------------------------------------------
|
| Kiến trúc Laravel Blade MVC (Server-Side Rendering):
| - Trình duyệt gửi HTTP Request -> Laravel Router (`routes/web.php`)
|   -> gọi Controller tương ứng trong `app/Http/Controllers/Web/*WebController.php`
|   -> Controller kiểm tra quyền (`RolePermissions`), Validate, xử lý CSDL qua `app/Models/*`
|   -> trả về giao diện Blade (`resources/views/pages/*`).
|
*/

// --- 1. XÁC THỰC NGƯỜI DÙNG (AUTHENTICATION) ---
Route::get('/login', [DangNhapWebController::class, 'showLoginForm'])->name('login');       // Hiện trang đăng nhập (dangnhap/dangnhap.blade.php)
Route::post('/login', [DangNhapWebController::class, 'login'])->name('login.submit');       // Xử lý kiểm tra Email/Mật khẩu & khởi tạo phiên đăng nhập
Route::match(['get', 'post'], '/logout', [DangNhapWebController::class, 'logout'])->name('logout'); // Đăng xuất & xóa Session

// --- 2. BẢNG ĐIỀU HÀNH TỔNG QUAN (DASHBOARD) ---
// Hiển thị số liệu thống kê, cuộc họp sắp tới, nghị quyết và nhiệm vụ lọc theo đúng vai trò đang đăng nhập
Route::get('/', [BangDieuHanhWebController::class, 'index'])->name('home');
Route::get('/dashboard', [BangDieuHanhWebController::class, 'index'])->name('dashboard');

// --- THƯ VIỆN DESIGN SYSTEM & BLADE COMPONENTS SHOWCASE ---
Route::get('/design-system', function () {
    return view('pages.hethongthietke');
})->name('design-system');

// --- 3. PHÂN HỆ QUẢN LÝ PHIÊN HỌP (MEETINGS) ---
// Quyền truy cập: CHAIR, SECRETARY, MEMBER, ADMIN (RECTOR_OFFICE và UNIT_REP bị ẩn/chặn)
Route::prefix('meetings')->name('meetings.')->group(function () {
    Route::get('/', [PhienHopWebController::class, 'index'])->name('index');                // Danh sách phiên họp hiện tại
    Route::get('/history', [PhienHopWebController::class, 'history'])->name('history');     // Tra cứu lịch sử các phiên họp đã kết thúc
    Route::get('/create', [PhienHopWebController::class, 'create'])->name('create');        // Form tạo mới phiên họp (không nhập giờ kết thúc lúc tạo)
    Route::post('/', [PhienHopWebController::class, 'store'])->name('store');               // Lưu phiên họp mới + mời thành viên/khách mời + đính kèm tài liệu
    Route::get('/{id}', [PhienHopWebController::class, 'show'])->name('show');              // Chi tiết phiên họp (gồm các tab: Tổng quan, Thành viên, Khách mời, Chương trình họp, Tài liệu, Biểu quyết, Nghị quyết)
    Route::get('/{id}/edit', [PhienHopWebController::class, 'edit'])->name('edit');         // Form chỉnh sửa thông tin phiên họp
    Route::put('/{id}', [PhienHopWebController::class, 'update'])->name('update');          // Cập nhật phiên họp + tự động kiểm tra trùng giờ họp
    Route::post('/{id}/end', [PhienHopWebController::class, 'endMeeting'])->name('end');    // Đóng phiên họp & chốt ThoiGianKetThuc thực tế
    Route::delete('/{id}', [PhienHopWebController::class, 'destroy'])->name('destroy');     // Ẩn (xóa mềm) phiên họp

    // Thao tác nghiệp vụ chi tiết bên trong 1 phiên họp (BR-02, BR-03, BR-05, BR-08)
    Route::post('/{id}/members', [PhienHopWebController::class, 'addMember'])->name('members.add');                  // Bổ sung thành viên HĐT vào phiên họp
    Route::delete('/{id}/members/{attendeeId}', [PhienHopWebController::class, 'removeMember'])->name('members.remove'); // Gỡ thành viên (chặn nếu đã bỏ phiếu)
    Route::post('/{id}/attendance/{attendeeId}', [PhienHopWebController::class, 'updateAttendance'])->name('attendance'); // Điểm danh: Chờ điểm danh / Có mặt / Vắng có phép / Vắng không phép
    Route::post('/{id}/attendance-all', [PhienHopWebController::class, 'markAllPresent'])->name('attendance.all'); // Điểm danh nhanh tất cả thành viên HĐT sang Có mặt
    Route::post('/{id}/guests', [PhienHopWebController::class, 'addGuest'])->name('guests.add');                     // Mời khách mời tham dự phiên họp
    Route::post('/{id}/guests/{inviteId}/attendance', [PhienHopWebController::class, 'updateGuestAttendance'])->name('guests.attendance'); // Điểm danh khách mời: Đã gửi giấy mời / Xác nhận / Có mặt / Vắng
    Route::delete('/{id}/guests/{inviteId}', [PhienHopWebController::class, 'removeGuest'])->name('guests.remove');  // Gỡ khách mời khỏi phiên họp
    Route::post('/{id}/agenda', [PhienHopWebController::class, 'addAgendaItem'])->name('agenda.add');                // Thêm mục Chương trình họp ngay trong tab Phiên họp
    Route::post('/{id}/documents', [PhienHopWebController::class, 'uploadDocument'])->name('documents.upload');      // Tải tài liệu đính kèm phiên họp (tai_lieu_phien_hop)
    Route::delete('/{id}/documents/{docId}', [PhienHopWebController::class, 'removeDocument'])->name('documents.remove'); // Gỡ liên kết tài liệu khỏi phiên họp
});

Route::get('/lich-su-phien-hop', [PhienHopWebController::class, 'history'])->name('meetings.history.alias');

// --- 4. PHÂN HỆ QUẢN LÝ HỒ SƠ TRÌNH (SUBMISSIONS) ---
// Quyền truy cập: CHAIR, SECRETARY, MEMBER, UNIT_REP (đơn vị trình), ADMIN
Route::prefix('submissions')->name('submissions.')->group(function () {
    Route::get('/', [HoSoTrinhWebController::class, 'index'])->name('index');               // Danh sách hồ sơ trình (tìm kiếm theo #HS-MMYYNN hoặc từ khóa)
    Route::get('/create', [HoSoTrinhWebController::class, 'create'])->name('create');       // Form nộp hồ sơ trình mới (kèm tải lên nhiều tài liệu)
    Route::post('/', [HoSoTrinhWebController::class, 'store'])->name('store');              // Lưu hồ sơ + tệp đính kèm (tai_lieu_ho_so)
    Route::get('/{id}', [HoSoTrinhWebController::class, 'show'])->name('show');             // Chi tiết hồ sơ trình + các nghị quyết liên quan
    Route::get('/{id}/edit', [HoSoTrinhWebController::class, 'edit'])->name('edit');        // Form sửa hồ sơ trình
    Route::put('/{id}', [HoSoTrinhWebController::class, 'update'])->name('update');         // Cập nhật hồ sơ trình
    Route::delete('/{id}', [HoSoTrinhWebController::class, 'destroy'])->name('destroy');    // Ẩn (xóa mềm) hồ sơ trình
    Route::post('/{id}/review', [HoSoTrinhWebController::class, 'review'])->name('review'); // Thư ký/Chủ tịch thẩm định: Đủ điều kiện / Cần bổ sung
});

// --- 5. PHÂN HỆ BIỂU QUYẾT & BỎ PHIẾU KÍN (VOTES) ---
// Quyền truy cập: CHAIR, SECRETARY, MEMBER, ADMIN (trong đó ADMIN bị cấm mở/đóng/chốt hòa/bỏ phiếu)
Route::get('/voting', fn () => redirect()->route('votes.index'));
Route::prefix('votes')->name('votes.')->group(function () {
    Route::get('/', [BieuQuyetWebController::class, 'index'])->name('index');                                    // Danh sách vấn đề biểu quyết
    Route::post('/', [BieuQuyetWebController::class, 'store'])->name('store');                                   // Tạo mới nội dung biểu quyết gắn với Chương trình họp
    Route::get('/{id}', [BieuQuyetWebController::class, 'show'])->name('show');                                  // Giao diện chi tiết bỏ phiếu kín & kết quả kiểm phiếu
    Route::delete('/{id}', [BieuQuyetWebController::class, 'destroy'])->name('destroy');                         // Ẩn (xóa mềm) biểu quyết
    Route::post('/{id}/open', [BieuQuyetWebController::class, 'open'])->name('open');                            // Mở cổng nhận phiếu (ghi nhận người mở cổng)
    Route::post('/{id}/close', [BieuQuyetWebController::class, 'close'])->name('close');                         // Đóng cổng & tự động kiểm phiếu (Tán thành / Không tán thành / Hòa phiếu)
    Route::post('/{id}/decide-tie', [BieuQuyetWebController::class, 'decideTie'])->name('decide-tie');           // Chốt kết quả cuối khi hòa phiếu (chỉ người tạo/mở cổng được quyết định)
    Route::post('/{id}/vote', [BieuQuyetWebController::class, 'vote'])->name('vote');                            // Thành viên bỏ phiếu kín (trực tiếp hoặc thay mặt theo ủy quyền)
    Route::post('/{id}/documents', [BieuQuyetWebController::class, 'attachDocument'])->name('documents.store');    // Đính kèm thêm nhiều tài liệu biểu quyết (tai_lieu_bieu_quyet)
    Route::delete('/{id}/documents/{docId}', [BieuQuyetWebController::class, 'detachDocument'])->name('documents.destroy'); // Gỡ tài liệu biểu quyết
    Route::post('/delegations', [BieuQuyetWebController::class, 'storeDelegation'])->name('delegations.store'); // Lưu giấy ủy quyền biểu quyết (BR-04)
});

// --- 6. PHÂN HỆ QUẢN LÝ NGHỊ QUYẾT (RESOLUTIONS) ---
// Lưu ý nghiệp vụ quan trọng: Chỉ tạo và hiển thị Nghị quyết thuộc Phiên họp ĐÃ KẾT THÚC; File đính kèm bắt buộc .pdf
Route::prefix('resolutions')->name('resolutions.')->group(function () {
    Route::get('/', [NghiQuyetWebController::class, 'index'])->name('index');                                    // Danh sách nghị quyết (lọc theo phiên đã kết thúc)
    Route::get('/create', [NghiQuyetWebController::class, 'create'])->name('create');                            // Form tạo nghị quyết mới
    Route::post('/', [NghiQuyetWebController::class, 'store'])->name('store');                                   // Lưu nghị quyết + liên kết hồ sơ trình & biểu quyết thuộc đúng phiên họp đó
    Route::get('/{id}', [NghiQuyetWebController::class, 'show'])->name('show');                                  // Chi tiết nghị quyết + tiến độ thực hiện nhiệm vụ
    Route::get('/{id}/edit', [NghiQuyetWebController::class, 'edit'])->name('edit');                             // Form sửa nghị quyết
    Route::put('/{id}', [NghiQuyetWebController::class, 'update'])->name('update');                              // Cập nhật nghị quyết
    Route::delete('/{id}', [NghiQuyetWebController::class, 'destroy'])->name('destroy');                         // Ẩn (xóa mềm) nghị quyết
    Route::post('/{id}/sign', [NghiQuyetWebController::class, 'sign'])->name('sign');                            // Chủ tịch ký duyệt ban hành nghị quyết
    Route::post('/{id}/publish', [NghiQuyetWebController::class, 'publish'])->name('publish');                   // Công bố hiệu lực chính thức (khi đã công bố mới giao nhiệm vụ được)
    Route::post('/{id}/documents', [NghiQuyetWebController::class, 'attachDocument'])->name('documents.store');    // Bổ sung file PDF văn bản nghị quyết
    Route::delete('/{id}/documents/{docId}', [NghiQuyetWebController::class, 'detachDocument'])->name('documents.destroy'); // Gỡ file PDF khỏi nghị quyết
    Route::put('/{id}/links', [NghiQuyetWebController::class, 'updateLinks'])->name('links.update');             // Cập nhật liên kết Hồ sơ trình & Biểu quyết căn cứ
    Route::delete('/{id}/links/{type}/{targetId}', [NghiQuyetWebController::class, 'detachLink'])
        ->whereIn('type', ['dossier', 'voting'])
        ->name('links.destroy');                                                                                 // Gỡ từng liên kết hồ sơ/biểu quyết căn cứ
});

// --- 7. PHÂN HỆ PHÂN CÔNG NHIỆM VỤ & GÁN ĐƠN VỊ (TASKS) ---
// Văn phòng Hiệu trưởng (RECTOR_OFFICE), Thư ký, Chủ tịch tiếp nhận Nghị quyết để tạo Nhiệm vụ & gán Đơn vị chủ trì/phối hợp
Route::prefix('tasks')->name('tasks.')->group(function () {
    Route::get('/', [NhiemVuWebController::class, 'index'])->name('index');                                      // Danh sách nhiệm vụ + bộ lọc tiến độ/quá hạn/hoàn thành trễ hạn
    Route::get('/create', [NhiemVuWebController::class, 'create'])->name('create');                              // Form tạo mới nhiệm vụ từ nghị quyết
    Route::post('/', [NhiemVuWebController::class, 'store'])->name('store');                                     // Lưu nhiệm vụ + tạo phân công CHỦ TRÌ / PHỐI HỢP trong phan_cong_nhiem_vu
    Route::get('/assignments', [NhiemVuWebController::class, 'assignments'])->name('assignments.index');         // Trang hiển thị kết quả phân công đơn vị (chỉ xem/quản lý phân công)
    Route::post('/assignments', [NhiemVuWebController::class, 'storeAssignment'])->name('assignments.store');    // Thêm đơn vị chủ trì/phối hợp cho 1 nhiệm vụ
    Route::put('/assignments/{assignmentId}', [NhiemVuWebController::class, 'updateAssignment'])->whereNumber('assignmentId')->name('assignments.update'); // Cập nhật 1 phân công đơn vị
    Route::delete('/assignments/{assignmentId}', [NhiemVuWebController::class, 'destroyAssignment'])->whereNumber('assignmentId')->name('assignments.destroy'); // Gỡ 1 phân công đơn vị
    Route::get('/{id}/assignments', fn (int $id) => redirect()->route('tasks.assignments.index', ['task_id' => $id]))->whereNumber('id')->name('assignments.for-task');
    Route::get('/{id}', [NhiemVuWebController::class, 'show'])->whereNumber('id')->name('show');                 // Chi tiết nhiệm vụ + danh sách đơn vị + lịch sử báo cáo tiến độ
    Route::get('/{id}/edit', [NhiemVuWebController::class, 'edit'])->whereNumber('id')->name('edit');            // Form sửa nhiệm vụ
    Route::put('/{id}', [NhiemVuWebController::class, 'update'])->whereNumber('id')->name('update');             // Cập nhật nhiệm vụ
    Route::post('/{id}/complete', [NhiemVuWebController::class, 'complete'])->whereNumber('id')->name('complete'); // Đánh dấu hoàn thành nhiệm vụ trực tiếp
    Route::delete('/{id}', [NhiemVuWebController::class, 'destroy'])->whereNumber('id')->name('destroy');       // Ẩn (xóa mềm) nhiệm vụ
});

// --- 8. PHÂN HỆ BÁO CÁO & THEO DÕI TIẾN ĐỘ (TASK REPORTS) ---
// Chỉ Đơn vị chủ trì (EXECUTING_UNIT) được nộp báo cáo; Thư ký/Chủ tịch thẩm định/duyệt báo cáo
Route::get('/reports', fn () => redirect()->route('task-reports.index'));
Route::get('/reports/{id}', fn (int $id) => redirect()->route('task-reports.show', $id))->whereNumber('id');
Route::prefix('task-reports')->name('task-reports.')->group(function () {
    Route::get('/', [BaoCaoWebController::class, 'index'])->name('index');               // Danh sách báo cáo tiến độ
    Route::get('/create', [BaoCaoWebController::class, 'create'])->name('create');       // Form nộp báo cáo tiến độ (chỉ cho Đơn vị chủ trì)
    Route::post('/', [BaoCaoWebController::class, 'store'])->name('store');              // Lưu báo cáo % tiến độ + tệp minh chứng (tai_lieu_bao_cao)
    Route::get('/{id}', [BaoCaoWebController::class, 'show'])->name('show');             // Xem chi tiết báo cáo tiến độ
    Route::post('/{id}/review', [BaoCaoWebController::class, 'review'])->name('review'); // Thư ký/Chủ tịch duyệt hoặc yêu cầu bổ sung (nếu 100% -> chốt hoàn thành nhiệm vụ)
    Route::delete('/{id}', [BaoCaoWebController::class, 'destroy'])->name('destroy');    // Xóa mềm báo cáo
});

// --- 9. PHÂN HỆ QUẢN LÝ CHƯƠNG TRÌNH HỌP (AGENDAS / BR-08) ---
// Chương trình họp là con của Phiên họp (1 Phiên họp có nhiều Chương trình họp), cho nhập NoiDung trực tiếp và gắn MaHoSo tùy chọn
Route::prefix('agendas')->name('agendas.')->group(function () {
    Route::get('/', [ChuongTrinhHopWebController::class, 'index'])->name('index');        // Danh sách tất cả chương trình họp + nút Tạo biểu quyết nhanh
    Route::post('/', [ChuongTrinhHopWebController::class, 'store'])->name('store');       // Tạo mới mục chương trình họp
    Route::put('/{id}', [ChuongTrinhHopWebController::class, 'update'])->name('update');  // Cập nhật nội dung / thứ tự / trạng thái chương trình họp
    Route::delete('/{id}', [ChuongTrinhHopWebController::class, 'destroy'])->name('destroy'); // Gỡ/ẩn mục chương trình họp
});

// --- 10. KHO TÀI LIỆU SỐ & TRÌNH XEM FILE TRỰC TIẾP (DOCUMENTS) ---
Route::prefix('documents')->name('documents.')->group(function () {
    Route::get('/', [TaiLieuWebController::class, 'index'])->name('index');                  // Danh sách kho tài liệu số
    Route::post('/', [TaiLieuWebController::class, 'store'])->name('store');                 // Tải lên tài liệu mới (TAI_LIEU)
    Route::put('/{id}', [TaiLieuWebController::class, 'update'])->name('update');            // Cập nhật thông tin / thay tệp tài liệu (TAI_LIEU)
    Route::get('/{id}/view', [TaiLieuWebController::class, 'view'])->name('view');           // Stream file gốc để xem trực tiếp trong PDF.js / trình duyệt
    Route::get('/{id}/preview', [TaiLieuWebController::class, 'preview'])->name('preview');  // Mở trang xem trước tài liệu độc lập (tab mới)
    Route::get('/{id}/content', [TaiLieuWebController::class, 'content'])->name('content');  // Trả JSON nội dung HTML chuyển đổi từ Word/Excel/PPTX (DocumentPreviewService)
    Route::get('/{id}/download', [TaiLieuWebController::class, 'download'])->name('download'); // Tải tệp gốc về máy (chặn UNIT_REP tải tài liệu INTERNAL)
    Route::delete('/{id}', [TaiLieuWebController::class, 'destroy'])->name('destroy');       // Xóa mềm tài liệu
});

// --- 11. QUẢN LÝ THÀNH VIÊN HĐT, ĐƠN VỊ, VAI TRÒ, TÀI KHOẢN & HỒ SƠ CÁ NHÂN ---
Route::prefix('members')->name('members.')->group(function () {
    Route::get('/', [ThanhVienHdtWebController::class, 'index'])->name('index');          // Danh sách thành viên Hội đồng trường theo nhiệm kỳ
    Route::post('/', [ThanhVienHdtWebController::class, 'store'])->name('store');         // Thêm mới thành viên HĐT (THANH_VIEN_HDT)
    Route::put('/{id}', [ThanhVienHdtWebController::class, 'update'])->name('update');    // Cập nhật chức danh, nhiệm kỳ, quyền biểu quyết
    Route::delete('/{id}', [ThanhVienHdtWebController::class, 'destroy'])->name('destroy'); // Ẩn thành viên HĐT
});

Route::prefix('departments')->name('departments.')->group(function () {
    Route::get('/', [DonViWebController::class, 'index'])->name('index');                 // Danh sách đơn vị trực thuộc (DON_VI)
    Route::post('/', [DonViWebController::class, 'store'])->name('store');                // Thêm mới đơn vị
    Route::put('/{id}', [DonViWebController::class, 'update'])->name('update');           // Cập nhật đơn vị
    Route::delete('/{id}', [DonViWebController::class, 'destroy'])->name('destroy');      // Ẩn đơn vị
});

Route::prefix('roles')->name('roles.')->group(function () {
    Route::get('/', [VaiTroWebController::class, 'index'])->name('index');                // Danh sách vai trò RBAC (VAI_TRO)
    Route::post('/', [VaiTroWebController::class, 'store'])->name('store');               // Thêm mới vai trò
    Route::put('/{id}', [VaiTroWebController::class, 'update'])->name('update');          // Cập nhật vai trò
    Route::delete('/{id}', [VaiTroWebController::class, 'destroy'])->name('destroy');     // Ẩn vai trò
});

Route::prefix('users')->name('users.')->group(function () {
    Route::get('/', [NguoiDungWebController::class, 'index'])->name('index');            // Danh sách tài khoản người dùng & vai trò
    Route::post('/', [NguoiDungWebController::class, 'store'])->name('store');           // Tạo mới tài khoản người dùng
    Route::put('/{id}', [NguoiDungWebController::class, 'update'])->name('update');      // Cập nhật thông tin / vai trò / trạng thái khóa
    Route::delete('/{id}', [NguoiDungWebController::class, 'destroy'])->name('destroy'); // Khóa / ẩn tài khoản
});

// Hồ sơ cá nhân người dùng đang đăng nhập
Route::get('/profile', [HoSoCaNhanWebController::class, 'show'])->name('profile.show');      // Xem hồ sơ & đổi thông tin cá nhân
Route::put('/profile', [HoSoCaNhanWebController::class, 'update'])->name('profile.update');  // Lưu cập nhật họ tên / mật khẩu mới
Route::get('/ho-so-ca-nhan', fn () => redirect()->route('profile.show'));



