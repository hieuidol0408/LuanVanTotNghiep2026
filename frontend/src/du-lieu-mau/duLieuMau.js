/**
 * DỮ LIỆU MẪU DÀNH RIÊNG CHO BẢN MẪU GIAO DIỆN (CHỈ PHÍA GIAO DIỆN)
 *
 * LƯU Ý KỸ THUẬT:
 * - Toàn bộ dữ liệu dưới đây CHỈ PHỤC VỤ TRÌNH DIỄN & KIỂM THỬ TRỰC QUAN GIAO DIỆN.
 * - Không đại diện cho CSDL thật hay backend thật.
 * - Khi kết nối API thật, toàn bộ dữ liệu này sẽ được thay thế bằng kết quả từ dịch vụ gọi API.
 * - Toàn bộ tên biến và khóa dữ liệu đều dùng tiếng Việt không dấu để dễ đọc, dễ thuyết trình;
 *   chỉ giữ nguyên các mã hằng hệ thống (ADMIN, CHAIR, IN_PROGRESS, Calendar...) phục vụ đối chiếu logic & icon.
 */

// Danh sách đầy đủ 7 vai trò chuẩn nghiệp vụ theo tài liệu quy tắc nghiệp vụ và yêu cầu hệ thống
export const VAI_TRO_MAU = [
  {
    ma_vai_tro: "ADMIN",
    ten_vai_tro: "Quản trị viên hệ thống",
    nhan_vai_tro: "Quản trị viên hệ thống",
    ten_nguoi_dung: "Kỹ sư Quản Trị Hệ Thống",
    ho_ten: "Kỹ sư Quản Trị Hệ Thống",
    email: "admin@stu.edu.vn",
    don_vi: "Trung tâm CNTT & Truyền thông",
    ten_don_vi: "Trung tâm CNTT & Truyền thông",
    ky_tu_dai_dien: "AD",
    nhiem_vu_chinh: "Quản trị tài khoản, phân quyền & hệ thống"
  },
  {
    ma_vai_tro: "CHAIR",
    ten_vai_tro: "Chủ tịch Hội đồng trường",
    nhan_vai_tro: "Chủ tịch Hội đồng trường",
    ten_nguoi_dung: "PGS.TS. Nguyễn Văn Chủ Tịch",
    ho_ten: "PGS.TS. Nguyễn Văn Chủ Tịch",
    email: "chutich_hdt@stu.edu.vn",
    don_vi: "Hội đồng trường STU",
    ten_don_vi: "Hội đồng trường STU",
    ky_tu_dai_dien: "CT",
    nhiem_vu_chinh: "Chủ trì & Ký ban hành Nghị quyết"
  },
  {
    ma_vai_tro: "SECRETARY",
    ten_vai_tro: "Thư ký Hội đồng trường",
    nhan_vai_tro: "Thư ký Hội đồng trường",
    ten_nguoi_dung: "TS. Trần Văn Thư Ký",
    ho_ten: "TS. Trần Văn Thư Ký",
    email: "thuky_hdt@stu.edu.vn",
    don_vi: "Văn phòng Hội đồng trường",
    ten_don_vi: "Văn phòng Hội đồng trường",
    ky_tu_dai_dien: "TK",
    nhiem_vu_chinh: "Thẩm tra & Điều hành phiên họp"
  },
  {
    ma_vai_tro: "MEMBER",
    ten_vai_tro: "Thành viên Hội đồng trường",
    nhan_vai_tro: "Thành viên Hội đồng trường",
    ten_nguoi_dung: "TS. Lê Hoàng Thành Viên",
    ho_ten: "TS. Lê Hoàng Thành Viên",
    email: "thanhvien_hdt@stu.edu.vn",
    don_vi: "Khoa Điện - Điện tử",
    ten_don_vi: "Khoa Điện - Điện tử",
    ky_tu_dai_dien: "TV",
    nhiem_vu_chinh: "Tham dự họp & Thực hiện biểu quyết"
  },
  {
    ma_vai_tro: "RECTOR_OFFICE",
    ten_vai_tro: "Văn phòng Hiệu trưởng",
    nhan_vai_tro: "Văn phòng Hiệu trưởng",
    ten_nguoi_dung: "ThS. Hoàng Thị Văn Phòng",
    ho_ten: "ThS. Hoàng Thị Văn Phòng",
    email: "vphieutruong@stu.edu.vn",
    don_vi: "Văn phòng Hiệu trưởng STU",
    ten_don_vi: "Văn phòng Hiệu trưởng STU",
    ky_tu_dai_dien: "VP",
    nhiem_vu_chinh: "Tham mưu Ban Giám hiệu & Giám sát thực thi"
  },
  {
    ma_vai_tro: "UNIT_REP",
    ten_vai_tro: "Đại diện Đơn vị trình hồ sơ",
    nhan_vai_tro: "Đại diện Đơn vị trình hồ sơ",
    ten_nguoi_dung: "ThS. Đỗ Thị Đại Diện",
    ho_ten: "ThS. Đỗ Thị Đại Diện",
    email: "daotao@stu.edu.vn",
    don_vi: "Phòng Đào tạo",
    ten_don_vi: "Phòng Đào tạo",
    ky_tu_dai_dien: "ĐT",
    nhiem_vu_chinh: "Nộp tờ trình & Theo dõi thẩm tra"
  },
  {
    ma_vai_tro: "EXECUTING_UNIT",
    ten_vai_tro: "Đơn vị thực hiện Nghị quyết",
    nhan_vai_tro: "Đơn vị thực hiện Nghị quyết",
    ten_nguoi_dung: "TS. Vũ Minh Thực Hiện",
    ho_ten: "TS. Vũ Minh Thực Hiện",
    email: "cntt@stu.edu.vn",
    don_vi: "Khoa Công nghệ Thông tin",
    ten_don_vi: "Khoa Công nghệ Thông tin",
    ky_tu_dai_dien: "TH",
    nhiem_vu_chinh: "Thực hiện nhiệm vụ & Nộp minh chứng"
  }
];

// Tài khoản mẫu mặc định khi mở bản giao diện trình diễn (Thư ký HĐT)
export const NGUOI_DUNG_MAU = VAI_TRO_MAU[2];

// Danh sách mục điều hướng thanh bên trái mẫu
export const MUC_DIEU_HUONG_MAU = [
  { ma_muc: "overview", nhan: "Tổng quan Bảng điều hành", bieu_tuong: "LayoutDashboard", duong_dan: "/" },
  { ma_muc: "councils", nhan: "Hội đồng trường", bieu_tuong: "GraduationCap", duong_dan: "/councils", huy_hieu: "Khóa IV" },
  { ma_muc: "dossiers", nhan: "Hồ sơ trình", bieu_tuong: "FileText", duong_dan: "/dossiers", so_luong: 4 },
  { ma_muc: "meetings", nhan: "Phiên họp & Tài liệu", bieu_tuong: "Calendar", duong_dan: "/meetings", so_luong: 2 },
  { ma_muc: "voting", nhan: "Biểu quyết", bieu_tuong: "Vote", duong_dan: "/voting" },
  { ma_muc: "resolutions", nhan: "Nghị quyết HĐT", bieu_tuong: "ScrollText", duong_dan: "/resolutions" },
  { ma_muc: "tasks", nhan: "Nhiệm vụ & Tiến độ", bieu_tuong: "CheckSquare", duong_dan: "/tasks", so_luong: 3 },
  { ma_muc: "documents", nhan: "Kho văn bản", bieu_tuong: "FolderArchive", duong_dan: "/documents" },
  { ma_muc: "users", nhan: "Người dùng & Quyền", bieu_tuong: "Users", duong_dan: "/users" }
];

// 6 thẻ thống kê cốt lõi chuẩn nghiệp vụ Bảng điều hành
export const THONG_KE_BANG_DIEU_HANH_MAU = [
  {
    ma: "total_meetings",
    tieu_de: "Tổng số phiên họp",
    gia_tri: "08",
    mo_ta: "06 định kỳ, 02 chuyên đề",
    xu_huong: "Khóa IV (2020-2025)",
    loai_xu_huong: "neutral",
    mau_trang_thai: "info",
    ten_bieu_tuong: "Calendar",
    duong_dan: "/meetings"
  },
  {
    ma: "pending_dossiers",
    tieu_de: "Hồ sơ trình chờ xử lý",
    gia_tri: "04",
    mo_ta: "02 đang thẩm tra, 02 yêu cầu bổ sung",
    xu_huong: "Cần xử lý trước kỳ họp",
    loai_xu_huong: "negative",
    mau_trang_thai: "warning",
    ten_bieu_tuong: "FileText",
    duong_dan: "/dossiers"
  },
  {
    ma: "issued_resolutions",
    tieu_de: "Nghị quyết đã ban hành",
    gia_tri: "14",
    mo_ta: "100% có văn bản ký số/bản quét",
    xu_huong: "+3 nghị quyết trong năm nay",
    loai_xu_huong: "positive",
    mau_trang_thai: "info",
    ten_bieu_tuong: "ScrollText",
    duong_dan: "/resolutions"
  },
  {
    ma: "tasks_in_progress",
    tieu_de: "Nhiệm vụ đang thực hiện",
    gia_tri: "09",
    mo_ta: "Thuộc 4 phòng ban và khoa",
    xu_huong: "Tiến độ trung bình: 68%",
    loai_xu_huong: "neutral",
    mau_trang_thai: "info",
    ten_bieu_tuong: "Clock",
    duong_dan: "/tasks"
  },
  {
    ma: "tasks_completed",
    tieu_de: "Nhiệm vụ hoàn thành",
    gia_tri: "26",
    mo_ta: "Đã nghiệm thu minh chứng đạt",
    xu_huong: "Tỷ lệ hoàn thành: 81.2%",
    loai_xu_huong: "positive",
    mau_trang_thai: "success",
    ten_bieu_tuong: "CheckCircle2",
    duong_dan: "/tasks"
  },
  {
    ma: "tasks_overdue",
    tieu_de: "Nhiệm vụ quá hạn",
    gia_tri: "03",
    mo_ta: "Vượt quá hạn chót giao việc",
    xu_huong: "Cần đôn đốc báo cáo gấp",
    loai_xu_huong: "negative",
    mau_trang_thai: "danger",
    ten_bieu_tuong: "AlertTriangle",
    duong_dan: "/tasks"
  }
];

// Danh sách công việc cần chú ý và thông báo khẩn
export const CONG_VIEC_KHAN_MAU = [
  {
    ma: "ACT-01",
    tieu_de: "Hồ sơ HST-2026-002 (Mở ngành Robot & AI) cần hoàn tất thẩm tra",
    han_chot: "Trước 05/11/2026",
    vai_tro_phu_trach: "SECRETARY",
    muc_do: "danger",
    nhan_loai: "Thẩm tra hồ sơ",
    don_vi_phu_trach: "Khoa Công nghệ Thông tin",
    so_ngay_con_lai: 2
  },
  {
    ma: "ACT-02",
    tieu_de: "Nhiệm vụ NV-NQ02-03 (Khảo sát doanh nghiệp AI) đã quá hạn 5 ngày",
    han_chot: "Hạn chót: 19/10/2026",
    vai_tro_phu_trach: "EXECUTING_UNIT",
    muc_do: "danger",
    nhan_loai: "Quá hạn",
    don_vi_phu_trach: "Khoa Công nghệ Thông tin",
    so_ngay_con_lai: -5
  },
  {
    ma: "ACT-03",
    tieu_de: "Nhiệm vụ NV-NQ01-02 (Rà soát quy chế chi tiêu) sắp đến hạn",
    han_chot: "Hạn chót: 28/10/2026",
    vai_tro_phu_trach: "EXECUTING_UNIT",
    muc_do: "warning",
    nhan_loai: "Sắp đến hạn",
    don_vi_phu_trach: "Phòng Kế hoạch - Tài chính",
    so_ngay_con_lai: 4
  },
  {
    ma: "ACT-04",
    tieu_de: "Nghiên cứu trước 06 tệp tài liệu Phiên họp thứ 5 HĐT",
    han_chot: "Khai mạc: 15/11/2026",
    vai_tro_phu_trach: "MEMBER",
    muc_do: "info",
    nhan_loai: "Nghiên cứu tài liệu",
    don_vi_phu_trach: "Thành viên Hội đồng trường",
    so_ngay_con_lai: 22
  }
];

// Lịch các phiên họp sắp tới của Hội đồng trường
export const PHIEN_HOP_SAP_TOI_MAU = [
  {
    ma: "PH-2026-K4-05",
    tieu_de: "Phiên họp lần thứ 5 Hội đồng trường STU (Khóa IV)",
    loai: "REGULAR",
    nhan_loai: "Họp định kỳ",
    hinh_thuc: "IN_PERSON",
    nhan_hinh_thuc: "Trực tiếp",
    thoi_gian_bat_dau: "15/11/2026 08:30",
    dia_diem: "Phòng họp A101, Nhà A - Cơ sở chính STU",
    chu_tri: "PGS.TS. Nguyễn Văn Chủ Tịch",
    thu_ky: "TS. Trần Văn Thư Ký",
    so_muc_chuong_trinh: 4,
    so_tai_lieu: 6,
    trang_thai: "SCHEDULED",
    nhan_trang_thai: "Đã triệu tập"
  },
  {
    ma: "PH-2026-K4-06",
    tieu_de: "Phiên họp chuyên đề về Đề án Tự chủ Đại học giai đoạn 2026-2030",
    loai: "EXTRAORDINARY",
    nhan_loai: "Họp chuyên đề",
    hinh_thuc: "ONLINE",
    nhan_hinh_thuc: "Trực tuyến (Meet)",
    thoi_gian_bat_dau: "28/11/2026 14:00",
    dia_diem: "meet.google.com/stu-hdt-2026",
    chu_tri: "PGS.TS. Nguyễn Văn Chủ Tịch",
    thu_ky: "TS. Trần Văn Thư Ký",
    so_muc_chuong_trinh: 2,
    so_tai_lieu: 3,
    trang_thai: "PREPARING",
    nhan_trang_thai: "Đang chuẩn bị"
  }
];

// Danh sách hồ sơ trình đang chờ thẩm tra hoặc bổ sung
export const HO_SO_CHO_XU_LY_MAU = [
  {
    ma: "HST-2026-002",
    tieu_de: "Đề án mở ngành đào tạo Kỹ thuật Robot & Trí tuệ nhân tạo (AI) bậc Đại học",
    don_vi: "Khoa Công nghệ Thông tin",
    nguoi_trinh: "TS. Lê Hoàng B",
    ngay_nop: "20/10/2026",
    trang_thai: "in_review",
    nhan_trang_thai: "Đang thẩm tra",
    linh_vuc: "Đào tạo & Đề án",
    so_tep: 5
  },
  {
    ma: "HST-2026-003",
    tieu_de: "Kế hoạch nâng cấp cơ sở vật chất khu thực hành thí nghiệm giai đoạn 2",
    don_vi: "Phòng Quản trị Thiết bị",
    nguoi_trinh: "ThS. Phạm Quốc C",
    ngay_nop: "21/10/2026",
    trang_thai: "revision_required",
    nhan_trang_thai: "Yêu cầu bổ sung",
    linh_vuc: "Cơ sở vật chất",
    so_tep: 2
  },
  {
    ma: "HST-2026-004",
    tieu_de: "Báo cáo điều chỉnh chỉ tiêu tuyển sinh các ngành kỹ thuật khóa 2026",
    don_vi: "Phòng Đào tạo",
    nguoi_trinh: "ThS. Trần Thị D",
    ngay_nop: "22/10/2026",
    trang_thai: "in_review",
    nhan_trang_thai: "Đang thẩm tra",
    linh_vuc: "Tuyển sinh",
    so_tep: 1
  },
  {
    ma: "HST-2026-006",
    tieu_de: "Quy hoạch nhân sự chủ chốt các đơn vị trực thuộc năm 2027",
    don_vi: "Phòng Tổ chức - Hành chính",
    nguoi_trinh: "ThS. Hoàng Thị H",
    ngay_nop: "23/10/2026",
    trang_thai: "in_review",
    nhan_trang_thai: "Đang thẩm tra",
    linh_vuc: "Tổ chức & Nhân sự",
    so_tep: 3
  }
];

// Tình hình thực hiện các Nghị quyết đã ban hành
export const TIEN_DO_NGHI_QUYET_MAU = [
  {
    ma: "01/NQ-HĐTSTU",
    tieu_de: "Nghị quyết về việc ban hành Quy chế chi tiêu nội bộ năm tài chính 2026",
    ngay_ban_hanh: "15/01/2026",
    don_vi_chu_tri: "Phòng Kế hoạch - Tài chính",
    tong_nhiem_vu: 4,
    nhiem_vu_hoan_thanh: 4,
    ty_le_hoan_thanh: 100,
    trang_thai: "COMPLETED",
    nhan_trang_thai: "Hoàn thành 100%"
  },
  {
    ma: "02/NQ-HĐTSTU",
    tieu_de: "Nghị quyết thông qua Chủ trương xây dựng đề án mở ngành Kỹ thuật Robot & AI",
    ngay_ban_hanh: "18/03/2026",
    don_vi_chu_tri: "Khoa Công nghệ Thông tin",
    tong_nhiem_vu: 3,
    nhiem_vu_hoan_thanh: 2,
    ty_le_hoan_thanh: 75,
    trang_thai: "IN_PROGRESS",
    nhan_trang_thai: "Đang thực hiện (75%)"
  },
  {
    ma: "03/NQ-HĐTSTU",
    tieu_de: "Nghị quyết về kế hoạch kiểm định chất lượng 03 chương trình đào tạo kỹ thuật",
    ngay_ban_hanh: "20/05/2026",
    don_vi_chu_tri: "Phòng Khảo thí & ĐBCL",
    tong_nhiem_vu: 5,
    nhiem_vu_hoan_thanh: 3,
    ty_le_hoan_thanh: 60,
    trang_thai: "IN_PROGRESS",
    nhan_trang_thai: "Đang thực hiện (60%)"
  },
  {
    ma: "04/NQ-HĐTSTU",
    tieu_de: "Nghị quyết về nâng cấp trang thiết bị phòng thí nghiệm Cơ điện tử",
    ngay_ban_hanh: "10/08/2026",
    don_vi_chu_tri: "Phòng Quản trị Thiết bị",
    tong_nhiem_vu: 4,
    nhiem_vu_hoan_thanh: 1,
    ty_le_hoan_thanh: 30,
    trang_thai: "OVERDUE",
    nhan_trang_thai: "Chậm tiến độ (30%)"
  }
];

// Danh sách thông báo mẫu hiển thị trên thanh tiêu đề
export const THONG_BAO_MAU = [
  {
    ma: "n-1",
    tieu_de: "Triệu tập Phiên họp thứ 5 Hội đồng trường Khóa IV",
    thoi_gian: "10 phút trước",
    da_doc: false,
    loai: "meeting"
  },
  {
    ma: "n-2",
    tieu_de: "Nhiệm vụ số NV-NQ02-03 đã quá hạn 5 ngày (Khoa CNTT)",
    thoi_gian: "2 giờ trước",
    da_doc: false,
    loai: "task"
  },
  {
    ma: "n-3",
    tieu_de: "Khoa CNTT đã cập nhật báo cáo tiến độ nhiệm vụ mở ngành Robot",
    thoi_gian: "Hôm qua",
    da_doc: true,
    loai: "report"
  }
];

// Danh sách tệp đính kèm mẫu phục vụ kiểm thử chức năng tải lên và hiển thị tệp
export const TEP_DINH_KEM_MAU = [
  {
    ma: "f-1",
    ten_tep: "To_trinh_so_12_KHTC_2026.pdf",
    dung_luong: 2457600, // 2.34 MB
    duoi_tep: "pdf",
    ngay_tai_len: "18/10/2026 14:30",
    la_tep_chinh: true
  },
  {
    ma: "f-2",
    ten_tep: "Phu_luc_1_Du_toan_chi_tiet_2026.xlsx",
    dung_luong: 1572864, // 1.5 MB
    duoi_tep: "xlsx",
    ngay_tai_len: "18/10/2026 14:32",
    la_tep_chinh: false
  },
  {
    ma: "f-3",
    ten_tep: "Bien_ban_hop_lay_y_kien_can_bo.docx",
    dung_luong: 845200, // 825 KB
    duoi_tep: "docx",
    ngay_tai_len: "18/10/2026 14:35",
    la_tep_chinh: false
  }
];
