import React, { useState, useEffect, useCallback } from "react";
import { useNavigate, useSearchParams } from "react-router-dom";
import {
  Layers,
  Search,
  Filter,
  Plus,
  RefreshCw,
  Eye,
  CheckCircle2,
  Clock,
  AlertTriangle,
  Send,
  Building2,
  Calendar,
  FileCheck,
  Award,
  ChevronRight,
  TrendingUp,
  FileText,
  ExternalLink,
  Edit,
  Paperclip
} from "lucide-react";
import PageHeader from "../../../thanh-phan/bo-cuc/TieuDeTrang";
import StatusBadge from "../../../thanh-phan/giao-dien/NhanTrangThai";
import EmptyState from "../../../thanh-phan/giao-dien/TrangThaiTrong";
import ConfirmDialog from "../../../thanh-phan/giao-dien/HopThoaiXacNhan";
import { useAuth } from "../../xac-thuc/ngu-canh/NguCanhXacThuc";
import { useToast } from "../../../thanh-phan/giao-dien/ThongBaoNhanh";
import taskService from "../dich-vu/dichVuNhiemVu";
import resolutionService from "../../nghi-quyet/dich-vu/dichVuNghiQuyet";
import apiClient from "../../../dich-vu/khachApi";
import Pagination from "../../../thanh-phan/giao-dien/PhanTrang";

/**
 * TaskListPage (`/tasks`) - Trang Phân rã Nhiệm vụ & Theo dõi Báo cáo tiến độ.
 * Công dụng: Giao nhiệm vụ từ Nghị quyết (đơn vị chủ trì/phối hợp - BR-10),
 * cho phép `EXECUTING_UNIT` nộp log tiến độ 0-100% và Thư ký/Chủ tịch phê duyệt tiến độ.
 */
export default function TaskListPage() {
  const { user } = useAuth();
  const toast = useToast();
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();

  const [tasks, setTasks] = useState([]);
  const [resolutions, setResolutions] = useState([]);
  const [departments, setDepartments] = useState([]);
  const [loading, setLoading] = useState(false);
  const [meta, setMeta] = useState({ total: 0, current_page: 1, total_pages: 1, kpi: null });

  // Filters
  const [search, setSearch] = useState(searchParams.get("search") || "");
  const [statusFilter, setStatusFilter] = useState("ALL");
  const [deptFilter, setDeptFilter] = useState("ALL");
  const [resFilter, setResFilter] = useState(searchParams.get("resolution_id") || "ALL");
  const [page, setPage] = useState(1);
  const [perPage, setPerPage] = useState(10);

  // Sync with searchParams
  useEffect(() => {
    if (searchParams.get("resolution_id")) {
      setResFilter(searchParams.get("resolution_id"));
    }
    if (searchParams.get("search")) {
      setSearch(searchParams.get("search"));
    }
  }, [searchParams]);

  // Selected Task Detail Modal
  const [selectedTask, setSelectedTask] = useState(null);
  const [detailModalOpen, setDetailModalOpen] = useState(false);

  // Progress Log Modal
  const [progressModalOpen, setProgressModalOpen] = useState(false);
  const [progressFormData, setProgressFormData] = useState({
    progress_percentage: 50,
    report_content: "",
    challenges: "",
    file: null
  });
  const [targetTaskId, setTargetTaskId] = useState(null);

  // Create Task Modal
  const [createModalOpen, setCreateModalOpen] = useState(false);
  const [createFormData, setCreateFormData] = useState({
    resolution_id: "",
    title: "",
    content: "",
    lead_department_id: "",
    coordinating_department_ids: [],
    start_date: new Date().toISOString().split("T")[0],
    due_date: "",
    person_in_charge: ""
  });

  // Edit Task Modal
  const [editModalOpen, setEditModalOpen] = useState(false);
  const [editFormData, setEditFormData] = useState({
    id: null,
    resolution_id: "",
    title: "",
    content: "",
    lead_department_id: "",
    coordinating_department_ids: [],
    start_date: "",
    due_date: "",
    person_in_charge: "",
    progress_percentage: 0
  });

  // Confirm Dialog
  const [confirmDialog, setConfirmDialog] = useState({
    isOpen: false,
    title: "",
    message: "",
    confirmLabel: "Xác nhận",
    confirmVariant: "primary",
    onConfirm: () => {}
  });

  const isSecretaryOrChair = user && ["CHAIR", "SECRETARY", "ADMIN"].includes(user.role);

  // 1. Tải danh mục phụ trợ (Nghị quyết & Đơn vị)
  const fetchAuxiliaryData = useCallback(async () => {
    try {
      const resRes = await resolutionService.getResolutions({ perPage: 100 });
      if (resRes.success && resRes.data) {
        setResolutions([...resRes.data].sort((a, b) => Number(b.id) - Number(a.id)));
      }

      // Tải danh sách đơn vị từ endpoint nội bộ hoặc mock
      try {
        const deptRes = await apiClient.get("/departments");
        if (deptRes.success && deptRes.data) {
          setDepartments(deptRes.data);
        }
      } catch (deptErr) {
        // Fallback default departments
        setDepartments([
          { id: 1, name: "Văn phòng Hội đồng trường" },
          { id: 2, name: "Ban Giám hiệu / Văn phòng BGH" },
          { id: 3, name: "Phòng Đào tạo" },
          { id: 4, name: "Phòng Quản lý Khoa học & Hợp tác Quốc tế" },
          { id: 5, name: "Phòng Kế hoạch - Tài chính" },
          { id: 6, name: "Khoa Công nghệ Thông tin" },
          { id: 7, name: "Khoa Điện - Điện tử" },
          { id: 8, name: "Khoa Kỹ thuật Công trình" }
        ]);
      }
    } catch (err) {
      console.warn("Lỗi tải danh mục phụ trợ:", err);
    }
  }, []);

  useEffect(() => {
    fetchAuxiliaryData();
  }, [fetchAuxiliaryData]);

  // 2. Tải danh sách nhiệm vụ
  const fetchTasks = useCallback(async () => {
    setLoading(true);
    try {
      const res = await taskService.getTasks({
        search,
        status: statusFilter,
        department_id: deptFilter,
        resolution_id: resFilter,
        page,
        perPage
      });

      if (res.success) {
        setTasks(res.data);
        if (res.meta) setMeta(res.meta);
      } else {
        toast.error(res.message || "Không thể tải danh sách nhiệm vụ");
      }
    } catch (err) {
      console.warn("Lỗi tải danh sách nhiệm vụ:", err);
      toast.error("Lỗi kết nối khi tải danh sách nhiệm vụ");
    } finally {
      setLoading(false);
    }
  }, [search, statusFilter, deptFilter, resFilter, page, perPage, toast]);

  useEffect(() => {
    fetchTasks();
  }, [fetchTasks]);

  // Xem chi tiết
  const handleViewDetail = async (id) => {
    try {
      const res = await taskService.getTaskById(id);
      if (res.success) {
        setSelectedTask(res.data);
        setDetailModalOpen(true);
      } else {
        toast.error(res.message || "Không thể lấy chi tiết nhiệm vụ");
      }
    } catch (err) {
      console.warn("Lỗi xem chi tiết nhiệm vụ:", err);
      toast.error("Lỗi khi tải chi tiết nhiệm vụ");
    }
  };

  // Mở modal nộp báo cáo tiến độ
  const handleOpenProgressModal = (task) => {
    setTargetTaskId(task.id);
    setProgressFormData({
      progress_percentage: task.progress_percentage || 50,
      report_content: "",
      challenges: "",
      file: null
    });
    setProgressModalOpen(true);
  };

  // Gửi báo cáo tiến độ
  const handleSubmitProgress = async (e) => {
    e.preventDefault();
    if (!progressFormData.report_content.trim()) {
      toast.error("Vui lòng nhập nội dung chi tiết báo cáo tiến độ");
      return;
    }

    try {
      const res = await taskService.submitProgressLog(targetTaskId, progressFormData);
      if (res.success) {
        toast.success(res.message);
        setProgressModalOpen(false);
        fetchTasks();
        if (detailModalOpen && selectedTask?.id === targetTaskId) {
          handleViewDetail(targetTaskId);
        }
      } else {
        toast.error(res.message || "Không thể nộp báo cáo");
      }
    } catch (err) {
      console.warn("Lỗi nộp báo cáo:", err);
      toast.error("Lỗi kết nối khi nộp báo cáo");
    }
  };

  // Thư ký / Chủ tịch nghiệm thu báo cáo
  const handleReviewLog = (logId, status) => {
    const actionLabel = status === "APPROVED" ? "Nghiệm thu đạt" : "Yêu cầu chỉnh sửa";
    setConfirmDialog({
      isOpen: true,
      title: `${actionLabel} báo cáo tiến độ`,
      message: `Xác nhận ${actionLabel.toLowerCase()} cho báo cáo tiến độ này?`,
      confirmLabel: actionLabel,
      confirmVariant: status === "APPROVED" ? "primary" : "danger",
      onConfirm: async () => {
        try {
          const res = await taskService.reviewProgressLog(logId, { status });
          if (res.success) {
            toast.success(res.message);
            fetchTasks();
            if (selectedTask) {
              handleViewDetail(selectedTask.id);
            }
          } else {
            toast.error(res.message || "Không thể xử lý nghiệm thu");
          }
        } catch (err) {
          console.warn("Lỗi nghiệm thu:", err);
          toast.error("Lỗi khi nghiệm thu báo cáo");
        }
      }
    });
  };

  // Tạo nhiệm vụ mới từ Nghị quyết
  const handleCreateTask = async (e) => {
    e.preventDefault();
    if (!createFormData.resolution_id) {
      toast.error("Vui lòng chọn Nghị quyết gốc");
      return;
    }
    if (!createFormData.lead_department_id) {
      toast.error("Vui lòng chọn đơn vị chủ trì thực hiện");
      return;
    }
    if (!createFormData.title.trim()) {
      toast.error("Vui lòng nhập tên nhiệm vụ");
      return;
    }
    if (!createFormData.content.trim()) {
      toast.error("Vui lòng nhập mô tả chi tiết nội dung nhiệm vụ");
      return;
    }
    if (!createFormData.due_date) {
      toast.error("Vui lòng chọn hạn chót hoàn thành");
      return;
    }

    try {
      const res = await taskService.createTask(createFormData);
      if (res.success) {
        toast.success(res.message);
        setCreateModalOpen(false);
        setCreateFormData({
          resolution_id: "",
          title: "",
          content: "",
          lead_department_id: "",
          coordinating_department_ids: [],
          start_date: new Date().toISOString().split("T")[0],
          due_date: "",
          person_in_charge: ""
        });
        fetchTasks();
        fetchAuxiliaryData();
      } else {
        toast.error(res.message || "Không thể tạo nhiệm vụ");
      }
    } catch (err) {
      console.warn("Lỗi tạo nhiệm vụ:", err);
      toast.error("Lỗi khi tạo nhiệm vụ mới");
    }
  };

  // Mở modal chỉnh sửa nhiệm vụ & phân công đơn vị
  const handleOpenEditModal = (task) => {
    setEditFormData({
      id: task.id,
      resolution_id: task.resolution_id ? String(task.resolution_id) : "",
      title: task.title || "",
      content: task.content || "",
      lead_department_id: task.lead_department_id ? String(task.lead_department_id) : "",
      coordinating_department_ids: Array.isArray(task.coordinating_department_ids) ? task.coordinating_department_ids.map(Number) : [],
      start_date: task.start_date || "",
      due_date: task.due_date || "",
      person_in_charge: task.person_in_charge || "",
      progress_percentage: Number(task.progress_percentage ?? 0)
    });
    setDetailModalOpen(false);
    setEditModalOpen(true);
  };

  // Gửi yêu cầu cập nhật thông tin nhiệm vụ và đơn vị phân công lên API
  const handleUpdateTask = async (e) => {
    e.preventDefault();
    try {
      const res = await taskService.updateTask(editFormData.id, {
        resolution_id: editFormData.resolution_id ? Number(editFormData.resolution_id) : undefined,
        title: editFormData.title,
        content: editFormData.content,
        lead_department_id: Number(editFormData.lead_department_id),
        coordinating_department_ids: editFormData.coordinating_department_ids,
        start_date: editFormData.start_date || undefined,
        due_date: editFormData.due_date,
        person_in_charge: editFormData.person_in_charge,
        progress_percentage: Math.max(0, Math.min(100, Number(editFormData.progress_percentage ?? 0)))
      });
      if (res.success) {
        toast.success(res.message || "Đã cập nhật nhiệm vụ thành công!");
        setEditModalOpen(false);
        fetchTasks();
        fetchAuxiliaryData();
        handleViewDetail(editFormData.id);
      } else {
        toast.error(res.message || "Không thể cập nhật nhiệm vụ");
      }
    } catch (err) {
      toast.error("Lỗi kết nối khi cập nhật nhiệm vụ");
    }
  };

  // Xác nhận hoàn thành nhiệm vụ trực tiếp
  const handleCompleteTask = (taskId) => {
    setConfirmDialog({
      isOpen: true,
      title: "Xác nhận hoàn thành nhiệm vụ",
      message: "Xác nhận nhiệm vụ này đã hoàn thành toàn bộ yêu cầu và đạt tiến độ 100%?",
      confirmLabel: "Xác nhận hoàn thành",
      confirmVariant: "primary",
      onConfirm: async () => {
        const res = await taskService.completeTask(taskId);
        if (res.success) {
          toast.success(res.message);
          fetchTasks();
          fetchAuxiliaryData();
          if (selectedTask && String(selectedTask.id) === String(taskId)) {
            setSelectedTask(res.data);
          }
        } else {
          toast.error(res.message || "Không thể xác nhận hoàn thành");
        }
      }
    });
  };

  // Helper render các trường phân công đơn vị / người phụ trách & thời hạn dùng chung cho Tạo mới & Chỉnh sửa
  const toggleCoordinatingDept = (formSetter, deptId) => {
    const idNum = Number(deptId);
    formSetter((prev) => {
      const current = Array.isArray(prev.coordinating_department_ids) ? prev.coordinating_department_ids : [];
      const exists = current.includes(idNum);
      return {
        ...prev,
        coordinating_department_ids: exists ? current.filter((x) => x !== idNum) : [...current, idNum]
      };
    });
  };

  // Kết xuất các trường nhập tên đầu việc, phân công đơn vị và thời hạn dùng chung cho form tạo/sửa
  const renderAssignmentAndTimeFields = (formData, setFormData) => (
    <>
      <div>
        <label className="form-label" style={{ display: "block", marginBottom: "4px", fontSize: "var(--font-size-sm)" }}>
          Tên đầu việc nhiệm vụ *
        </label>
        <input
          type="text"
          required
          placeholder="Ví dụ: Xây dựng chuẩn đầu ra ngành Kỹ thuật Robot..."
          className="form-control"
          value={formData.title}
          onChange={(e) => setFormData({ ...formData, title: e.target.value })}
        />
      </div>

      <div>
        <label className="form-label" style={{ display: "block", marginBottom: "4px", fontSize: "var(--font-size-sm)" }}>
          Nội dung chi tiết giao việc & Yêu cầu đầu ra *
        </label>
        <textarea
          className="form-control"
          rows={3}
          required
          placeholder="Mô tả các yêu cầu cần hoàn thành..."
          value={formData.content}
          onChange={(e) => setFormData({ ...formData, content: e.target.value })}
        />
      </div>

      <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: "var(--space-3)" }}>
        <div>
          <label className="form-label" style={{ display: "block", marginBottom: "4px", fontSize: "var(--font-size-sm)" }}>
            Đơn vị chủ trì *
          </label>
          <select
            className="form-control"
            required
            value={formData.lead_department_id}
            onChange={(e) => {
              const nextLead = e.target.value;
              setFormData((prev) => ({
                ...prev,
                lead_department_id: nextLead,
                coordinating_department_ids: (prev.coordinating_department_ids || []).filter((id) => String(id) !== String(nextLead))
              }));
            }}
          >
            <option value="">-- Chọn đơn vị --</option>
            {departments.map((d) => (
              <option key={d.id} value={d.id}>
                {d.name || d.TenDonVi}
              </option>
            ))}
          </select>
        </div>

        <div>
          <label className="form-label" style={{ display: "block", marginBottom: "4px", fontSize: "var(--font-size-sm)" }}>
            Người phụ trách trực tiếp
          </label>
          <input
            type="text"
            className="form-control"
            placeholder="VD: TS. Nguyễn Văn A - Trưởng phòng..."
            value={formData.person_in_charge || ""}
            onChange={(e) => setFormData({ ...formData, person_in_charge: e.target.value })}
          />
        </div>
      </div>

      <div>
        <label className="form-label" style={{ display: "block", marginBottom: "4px", fontSize: "var(--font-size-sm)" }}>
          Đơn vị phối hợp thực hiện (tùy chọn)
        </label>
        <div
          style={{
            display: "grid",
            gridTemplateColumns: "1fr 1fr",
            gap: "6px",
            maxHeight: "110px",
            overflowY: "auto",
            padding: "8px",
            border: "1px solid var(--color-border)",
            borderRadius: "var(--radius-md)",
            backgroundColor: "var(--color-bg-muted)"
          }}
        >
          {departments
            .filter((d) => String(d.id) !== String(formData.lead_department_id))
            .map((d) => {
              const checked = Array.isArray(formData.coordinating_department_ids) && formData.coordinating_department_ids.includes(Number(d.id));
              return (
                <label key={d.id} style={{ display: "flex", alignItems: "center", gap: "6px", fontSize: "12px", cursor: "pointer" }}>
                  <input
                    type="checkbox"
                    checked={checked}
                    onChange={() => toggleCoordinatingDept(setFormData, d.id)}
                  />
                  <span>{d.name || d.TenDonVi}</span>
                </label>
              );
            })}
        </div>
      </div>

      <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: "var(--space-3)" }}>
        <div>
          <label className="form-label" style={{ display: "block", marginBottom: "4px", fontSize: "var(--font-size-sm)" }}>
            Ngày bắt đầu thực hiện
          </label>
          <input
            type="date"
            className="form-control"
            value={formData.start_date || ""}
            onChange={(e) => setFormData({ ...formData, start_date: e.target.value })}
          />
        </div>

        <div>
          <label className="form-label" style={{ display: "block", marginBottom: "4px", fontSize: "var(--font-size-sm)" }}>
            Hạn chót hoàn thành *
          </label>
          <input
            type="date"
            required
            className="form-control"
            value={formData.due_date || ""}
            onChange={(e) => setFormData({ ...formData, due_date: e.target.value })}
          />
        </div>
      </div>
    </>
  );

  // Thống kê nhanh (ưu tiên KPI toàn cục từ API)
  const kpi = meta.kpi;
  const totalTasks = kpi?.total ?? tasks.length;
  const inProgressCount = kpi?.in_progress ?? tasks.filter((t) => t.status === "IN_PROGRESS" || t.status === "ASSIGNED").length;
  const completedCount = kpi?.completed ?? tasks.filter((t) => t.status === "COMPLETED").length;
  const overdueCount = kpi?.overdue ?? tasks.filter((t) => t.is_overdue || t.status === "OVERDUE").length;
  const dueSoonCount = kpi?.due_soon ?? tasks.filter((t) => t.is_due_soon).length;

  return (
    <div>
      <PageHeader
        title="Phân rã Nhiệm vụ & Theo dõi thực hiện"
        description="Quản lý chi tiết việc tách nhiệm vụ từ các Nghị quyết HĐT, theo dõi phân công đơn vị chủ trì, nhật ký tiến độ và minh chứng nghiệm thu."
        breadcrumbItems={[
          { label: "Bảng điều hành", path: "/" },
          { label: "Nhiệm vụ & Tiến độ", path: "" }
        ]}
        actions={
          <div style={{ display: "flex", alignItems: "center", gap: "var(--space-2)" }}>
            <button
              type="button"
              className="btn btn-secondary"
              onClick={fetchTasks}
              title="Tải lại dữ liệu"
            >
              <RefreshCw size={16} />
              <span>Làm mới</span>
            </button>

            {isSecretaryOrChair && (
              <button
                type="button"
                className="btn btn-primary"
                onClick={() => setCreateModalOpen(true)}
              >
                <Plus size={16} />
                <span>Phân rã nhiệm vụ</span>
              </button>
            )}
          </div>
        }
      />

      {/* Cảnh báo Sắp đến hạn / Quá hạn */}
      {(overdueCount > 0 || dueSoonCount > 0) && (
        <div
          className="card"
          style={{
            padding: "12px 16px",
            marginBottom: "var(--space-4)",
            backgroundColor: overdueCount > 0 ? "#FEF2F2" : "#FFFBEB",
            border: `1px solid ${overdueCount > 0 ? "#FECACA" : "#FDE68A"}`,
            display: "flex",
            alignItems: "center",
            justifyContent: "space-between",
            flexWrap: "wrap",
            gap: "12px"
          }}
        >
          <div style={{ display: "flex", alignItems: "center", gap: "10px", fontSize: "13px", color: overdueCount > 0 ? "#991B1B" : "#92400E" }}>
            <AlertTriangle size={18} />
            <span>
              <strong>Cảnh báo thời hạn:</strong>{" "}
              {overdueCount > 0 && `Có ${overdueCount} nhiệm vụ đã quá hạn. `}
              {dueSoonCount > 0 && `Có ${dueSoonCount} nhiệm vụ sắp đến hạn trong 3 ngày tới. `}
              <span style={{ opacity: 0.85 }}>(Có thể chọn ở mục Trạng thái bên dưới để lọc danh sách.)</span>
            </span>
          </div>
        </div>
      )}

      {/* Biểu đồ Tổng hợp tình hình thực hiện Nghị quyết (Đưa lên trên bộ lọc & danh sách) */}
      {(() => {
        const deployedResolutions = resolutions.filter((r) => (r.total_tasks || 0) > 0);
        if (deployedResolutions.length === 0) return null;

        const sumTotal = deployedResolutions.reduce((acc, r) => acc + (r.total_tasks || 0), 0);
        const sumCompleted = deployedResolutions.reduce((acc, r) => acc + (r.completed_tasks || 0), 0);
        const sumOverdue = deployedResolutions.reduce((acc, r) => acc + (r.overdue_tasks || 0), 0);
        const sumDueSoon = deployedResolutions.reduce((acc, r) => acc + (r.due_soon_tasks || 0), 0);
        const sumOnTrack = Math.max(0, sumTotal - sumCompleted - sumOverdue - sumDueSoon);
        const avgPct = Math.round(
          deployedResolutions.reduce((acc, r) => acc + (r.progress_percentage || 0), 0) / deployedResolutions.length
        );

        const donutR = 54;
        const donutCirc = 2 * Math.PI * donutR;
        const safeDiv = Math.max(1, sumTotal);
        const segments = [
          { label: "Hoàn thành", count: sumCompleted, color: "#10B981" },
          { label: "Đang làm", count: sumOnTrack, color: "#0284C7" },
          { label: "Sắp đến hạn", count: sumDueSoon, color: "#F59E0B" },
          { label: "Quá hạn", count: sumOverdue, color: "#EF4444" }
        ];
        let offsetAcc = 0;

        return (
          <div
            className="card"
            style={{
              padding: "var(--space-5)",
              marginBottom: "var(--space-4)",
              background: "linear-gradient(180deg, #ffffff 0%, #f8fafc 100%)"
            }}
          >
            <div style={{ display: "flex", alignItems: "flex-start", justifyContent: "space-between", flexWrap: "wrap", gap: "8px", paddingBottom: "12px", marginBottom: "16px", borderBottom: "1px solid var(--color-border)" }}>
              <div>
                <h3 style={{ fontSize: "16px", fontWeight: "700", color: "var(--color-primary)", margin: 0, display: "flex", alignItems: "center", gap: "8px" }}>
                  <TrendingUp size={18} />
                  <span>Tổng hợp tình hình thực hiện Nghị quyết Hội đồng trường</span>
                </h3>
                <div style={{ fontSize: "12px", color: "var(--color-text-muted)", marginTop: "2px" }}>
                  Biểu đồ trực quan cơ cấu nhiệm vụ và % tiến độ hoàn thành theo từng Nghị quyết
                </div>
              </div>
              <span style={{ fontSize: "12px", fontWeight: "600", padding: "4px 10px", borderRadius: "999px", backgroundColor: "var(--color-primary-light)", color: "var(--color-primary)" }}>
                {deployedResolutions.length} Nghị quyết đang triển khai • {sumTotal} nhiệm vụ
              </span>
            </div>

            <div style={{ display: "flex", flexWrap: "wrap", gap: "20px", alignItems: "stretch" }}>
              {/* Biểu đồ tròn Donut */}
              <div style={{ flex: "0 0 260px", maxWidth: "100%", backgroundColor: "#ffffff", border: "1px solid var(--color-border)", borderRadius: "var(--radius-md)", padding: "16px", display: "flex", flexDirection: "column", alignItems: "center", justifyContent: "center", gap: "12px" }}>
                <div style={{ fontSize: "11.5px", fontWeight: "700", color: "var(--color-text-muted)", textTransform: "uppercase" }}>
                  Cơ cấu trạng thái nhiệm vụ
                </div>
                <div style={{ position: "relative", width: "140px", height: "140px" }}>
                  <svg width="140" height="140" viewBox="0 0 140 140" style={{ transform: "rotate(-90deg)" }}>
                    <circle cx="70" cy="70" r={donutR} fill="none" stroke="#E2E8F0" strokeWidth="18" />
                    {sumTotal > 0 &&
                      segments.map((seg) => {
                        if (seg.count <= 0) return null;
                        const segLen = (seg.count / safeDiv) * donutCirc;
                        const curOffset = offsetAcc;
                        offsetAcc += segLen;
                        return (
                          <circle
                            key={seg.label}
                            cx="70"
                            cy="70"
                            r={donutR}
                            fill="none"
                            stroke={seg.color}
                            strokeWidth="18"
                            strokeDasharray={`${segLen.toFixed(2)} ${donutCirc.toFixed(2)}`}
                            strokeDashoffset={`-${curOffset.toFixed(2)}`}
                          />
                        );
                      })}
                  </svg>
                  <div style={{ position: "absolute", inset: 0, display: "flex", flexDirection: "column", alignItems: "center", justifyContent: "center" }}>
                    <span style={{ fontSize: "22px", fontWeight: "800", color: "var(--color-primary)", lineHeight: 1.1 }}>{avgPct}%</span>
                    <span style={{ fontSize: "11px", color: "var(--color-text-muted)", fontWeight: "600" }}>TB toàn HĐT</span>
                  </div>
                </div>
                <div style={{ width: "100%", display: "grid", gridTemplateColumns: "1fr 1fr", gap: "6px 8px" }}>
                  {segments.map((seg) => (
                    <div key={seg.label} style={{ display: "flex", alignItems: "center", justifyContent: "space-between", fontSize: "12px", padding: "4px 8px", borderRadius: "6px", backgroundColor: "#F8FAFC", border: "1px solid #EEF2F7" }}>
                      <span style={{ display: "inline-flex", alignItems: "center", gap: "6px" }}>
                        <span style={{ width: "8px", height: "8px", borderRadius: "999px", backgroundColor: seg.color }} />
                        <span>{seg.label}</span>
                      </span>
                      <strong>{seg.count}</strong>
                    </div>
                  ))}
                </div>
              </div>

              {/* Biểu đồ cột ngang từng Nghị quyết */}
              <div style={{ flex: "1 1 380px", minWidth: 0, display: "flex", flexDirection: "column", gap: "10px" }}>
                <div style={{ display: "flex", justifyContent: "space-between", fontSize: "11px", fontWeight: "600", color: "var(--color-text-muted)", padding: "0 4px" }}>
                  <span>TIẾN ĐỘ TỪNG NGHỊ QUYẾT</span>
                  <span>0% • 50% • 100%</span>
                </div>
                {deployedResolutions.map((r) => {
                  const pct = Math.min(100, Math.max(0, Math.round(r.progress_percentage || 0)));
                  const totalItem = Math.max(1, r.total_tasks || 0);
                  const onTrackItem = Math.max(0, (r.total_tasks || 0) - (r.completed_tasks || 0) - (r.overdue_tasks || 0) - (r.due_soon_tasks || 0));
                  const barBg =
                    pct >= 100
                      ? "linear-gradient(90deg, #059669 0%, #10B981 100%)"
                      : (r.overdue_tasks || 0) > 0 && pct === 0
                      ? "linear-gradient(90deg, #DC2626 0%, #EF4444 100%)"
                      : "linear-gradient(90deg, #003A8C 0%, #2563EB 100%)";

                  return (
                    <div key={r.id} style={{ backgroundColor: "#ffffff", border: "1px solid #E2E8F0", borderRadius: "10px", padding: "10px 12px", display: "flex", flexDirection: "column", gap: "6px" }}>
                      <div style={{ display: "flex", alignItems: "center", justifyContent: "space-between", gap: "8px", flexWrap: "wrap" }}>
                        <button
                          type="button"
                          onClick={() => navigate(`/resolutions?search=${encodeURIComponent(r.resolution_number)}`)}
                          style={{ background: "none", border: "none", padding: 0, cursor: "pointer", fontSize: "13px", fontWeight: "800", color: "var(--color-primary)" }}
                        >
                          {r.resolution_number}
                        </button>
                        <div style={{ display: "flex", alignItems: "center", gap: "10px", fontSize: "11px" }}>
                          <span style={{ color: "var(--color-text-muted)", fontWeight: "600" }}>
                            {r.completed_tasks || 0}/{r.total_tasks || 0} NV xong
                          </span>
                          {(r.overdue_tasks || 0) > 0 && <span style={{ color: "#DC2626", fontWeight: "700" }}>{r.overdue_tasks} quá hạn</span>}
                          {(r.due_soon_tasks || 0) > 0 && <span style={{ color: "#D97706", fontWeight: "700" }}>{r.due_soon_tasks} sắp hạn</span>}
                          {(r.overdue_tasks || 0) === 0 && (r.due_soon_tasks || 0) === 0 && <span style={{ color: "#059669", fontWeight: "600" }}>Đúng hạn</span>}
                        </div>
                      </div>
                      <div style={{ fontSize: "12px", color: "var(--color-text-muted)", whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis" }} title={r.title}>
                        {r.title}
                      </div>
                      <div style={{ height: "20px", backgroundColor: "#EEF2F6", borderRadius: "999px", overflow: "hidden", display: "flex", alignItems: "center" }}>
                        {pct > 0 && (
                          <div style={{ width: `${pct}%`, height: "100%", background: barBg, borderRadius: "999px", display: "flex", alignItems: "center", justifyContent: "flex-end", paddingRight: "8px", color: "#fff", fontSize: "11px", fontWeight: "700" }}>
                            {pct >= 18 ? `${pct}%` : null}
                          </div>
                        )}
                        {pct < 18 && <span style={{ marginLeft: "8px", fontSize: "11px", fontWeight: "700", color: "var(--color-text-secondary)" }}>{pct}%</span>}
                      </div>
                      <div style={{ height: "4px", backgroundColor: "#E2E8F0", borderRadius: "999px", overflow: "hidden", display: "flex" }}>
                        {(r.completed_tasks || 0) > 0 && <div style={{ width: `${((r.completed_tasks || 0) / totalItem) * 100}%`, backgroundColor: "#10B981" }} />}
                        {onTrackItem > 0 && <div style={{ width: `${(onTrackItem / totalItem) * 100}%`, backgroundColor: "#0284C7" }} />}
                        {(r.due_soon_tasks || 0) > 0 && <div style={{ width: `${((r.due_soon_tasks || 0) / totalItem) * 100}%`, backgroundColor: "#F59E0B" }} />}
                        {(r.overdue_tasks || 0) > 0 && <div style={{ width: `${((r.overdue_tasks || 0) / totalItem) * 100}%`, backgroundColor: "#EF4444" }} />}
                      </div>
                    </div>
                  );
                })}
              </div>
            </div>
          </div>
        );
      })()}

      {/* 2. Bộ lọc & Tìm kiếm */}
      <div
        className="card"
        style={{
          padding: "var(--space-4)",
          marginBottom: "var(--space-4)",
          display: "flex",
          flexWrap: "wrap",
          alignItems: "center",
          justifyContent: "space-between",
          gap: "var(--space-3)"
        }}
      >
        <div style={{ display: "flex", flex: 1, minWidth: "260px", position: "relative" }}>
          <Search
            size={18}
            style={{
              position: "absolute",
              left: "12px",
              top: "50%",
              transform: "translateY(-50%)",
              color: "var(--color-text-muted)"
            }}
          />
          <input
            type="text"
            className="form-control"
            placeholder="Tìm theo mã (#NV-...), tên nhiệm vụ, đơn vị hoặc số nghị quyết..."
            style={{ paddingLeft: "38px" }}
            value={search}
            onChange={(e) => {
              setSearch(e.target.value);
              setPage(1);
            }}
          />
        </div>

        <div style={{ display: "flex", alignItems: "center", gap: "var(--space-3)", flexWrap: "wrap" }}>
          {/* Lọc Trạng thái */}
          <select
            className="form-control"
            style={{ width: "auto" }}
            value={statusFilter}
            onChange={(e) => {
              setStatusFilter(e.target.value);
              setPage(1);
            }}
          >
            <option value="ALL">Tất cả trạng thái</option>
            <option value="ASSIGNED">Mới giao việc</option>
            <option value="IN_PROGRESS">Đang thực hiện</option>
            <option value="SOON_DUE">Sắp đến hạn (≤ 3 ngày)</option>
            <option value="COMPLETED">Đã hoàn thành</option>
            <option value="OVERDUE">Quá hạn tiến độ</option>
          </select>

          {/* Lọc Đơn vị */}
          <select
            className="form-control"
            style={{ width: "auto", maxWidth: "200px" }}
            value={deptFilter}
            onChange={(e) => {
              setDeptFilter(e.target.value);
              setPage(1);
            }}
          >
            <option value="ALL">Tất cả đơn vị</option>
            {departments.map((d) => (
              <option key={d.id} value={d.id}>
                {d.name || d.TenDonVi}
              </option>
            ))}
          </select>

          {/* Lọc Nghị quyết */}
          <select
            className="form-control"
            style={{ width: "auto", maxWidth: "220px" }}
            value={resFilter}
            onChange={(e) => {
              setResFilter(e.target.value);
              setPage(1);
            }}
          >
            <option value="ALL">Tất cả Nghị quyết</option>
            {resolutions.map((r) => (
              <option key={r.id} value={r.id}>
                {r.resolution_number}: {r.title?.substring(0, 30)}...
              </option>
            ))}
          </select>

          <button
            type="button"
            className="btn btn-secondary"
            onClick={() => {
              setSearch("");
              setStatusFilter("ALL");
              setDeptFilter("ALL");
              setResFilter("ALL");
              setPage(1);
            }}
            title="Đặt lại bộ lọc về mặc định"
          >
            <RefreshCw size={14} />
            <span>Đặt lại</span>
          </button>
        </div>
      </div>

      {/* 3. Bảng danh sách nhiệm vụ */}
      <div className="card" style={{ padding: 0, overflow: "hidden" }}>
        {loading ? (
          <div style={{ padding: "var(--space-8)", textAlign: "center", color: "var(--color-text-muted)" }}>
            Đang tải dữ liệu nhiệm vụ...
          </div>
        ) : tasks.length === 0 ? (
          <div style={{ padding: "var(--space-8)" }}>
            <EmptyState
              icon={Layers}
              title="Không tìm thấy nhiệm vụ nào"
              description="Chưa có nhiệm vụ nào được phân rã khớp với điều kiện tìm kiếm hiện tại."
            />
          </div>
        ) : (
          <div className="table-responsive">
            <table className="table" style={{ width: "100%", minWidth: "1000px", borderCollapse: "collapse" }}>
              <thead>
                <tr style={{ backgroundColor: "var(--color-bg-muted)", borderBottom: "1px solid var(--color-border)" }}>
                  <th style={{ padding: "var(--space-3) var(--space-4)", minWidth: "260px", textAlign: "left", fontSize: "12px", textTransform: "uppercase" }}>Tên nhiệm vụ & Nghị quyết</th>
                  <th style={{ padding: "var(--space-3) var(--space-4)", width: "200px", textAlign: "left", fontSize: "12px", textTransform: "uppercase" }}>Đơn vị chủ trì</th>
                  <th style={{ padding: "var(--space-3) var(--space-4)", width: "120px", textAlign: "left", fontSize: "12px", textTransform: "uppercase" }}>Hạn chót</th>
                  <th style={{ padding: "var(--space-3) var(--space-4)", width: "130px", textAlign: "center", fontSize: "12px", textTransform: "uppercase" }}>Tiến độ</th>
                  <th style={{ padding: "var(--space-3) var(--space-4)", width: "140px", textAlign: "center", fontSize: "12px", textTransform: "uppercase" }}>Trạng thái</th>
                  <th style={{ padding: "var(--space-3) var(--space-4)", width: "150px", minWidth: "150px", textAlign: "right", fontSize: "12px", textTransform: "uppercase" }}>Thao tác</th>
                </tr>
              </thead>
              <tbody>
                {tasks.map((task) => {
                  const isComplete = task.status === "COMPLETED";
                  const isOverdue = task.is_overdue || task.status === "OVERDUE";
                  const progressColor = isComplete
                    ? "var(--color-success)"
                    : isOverdue
                    ? "var(--color-danger)"
                    : "var(--color-primary)";

                  return (
                    <tr key={task.id} style={{ borderBottom: "1px solid var(--color-border)" }}>
                      <td style={{ padding: "var(--space-3) var(--space-4)", maxWidth: "340px" }}>
                        <div style={{ fontWeight: "var(--font-weight-semibold)", color: "var(--color-text-primary)", marginBottom: "2px" }}>
                          {task.title}
                        </div>
                        <button
                          type="button"
                          onClick={() => navigate(`/resolutions?search=${encodeURIComponent(task.resolution_number)}`)}
                          style={{
                            background: "none",
                            border: "none",
                            padding: 0,
                            cursor: "pointer",
                            fontSize: "11px",
                            color: "var(--color-primary)",
                            fontWeight: "var(--font-weight-bold)",
                            display: "inline-flex",
                            alignItems: "center",
                            gap: "3px"
                          }}
                          title="Bấm để xem chi tiết Nghị quyết gốc"
                        >
                          <span>Nghị quyết: {task.resolution_number}</span>
                          <ExternalLink size={10} />
                        </button>
                      </td>

                      <td style={{ padding: "var(--space-3) var(--space-4)", whiteSpace: "nowrap" }}>
                        <div style={{ fontSize: "13px", fontWeight: "var(--font-weight-medium)" }}>{task.lead_department}</div>
                        {task.person_in_charge && (
                          <div style={{ fontSize: "11px", color: "var(--color-text-muted)" }}>Phụ trách: {task.person_in_charge}</div>
                        )}
                      </td>

                      <td style={{ padding: "var(--space-3) var(--space-4)", whiteSpace: "nowrap" }}>
                        <div style={{ fontSize: "11px", color: "var(--color-text-muted)" }}>
                          Giao: {task.start_date || "--"}
                        </div>
                        <div
                          style={{
                            fontSize: "12px",
                            color: isOverdue ? "var(--color-danger)" : task.is_due_soon ? "#B45309" : "var(--color-text-primary)",
                            fontWeight: isOverdue || task.is_due_soon ? "var(--font-weight-bold)" : "normal"
                          }}
                        >
                          Hạn: {task.due_date || "Chưa ấn định"}
                        </div>
                        {(isOverdue || task.is_due_soon) && task.deadline_alert?.label && (
                          <span style={{ fontSize: "10.5px", color: isOverdue ? "var(--color-danger)" : "#D97706", display: "flex", alignItems: "center", gap: "3px", fontWeight: 600 }}>
                            <AlertTriangle size={11} /> {task.deadline_alert.label}
                          </span>
                        )}
                      </td>

                      <td style={{ padding: "var(--space-3) var(--space-4)", minWidth: "140px" }}>
                        <div style={{ display: "flex", justifyContent: "space-between", fontSize: "11px", marginBottom: "4px" }}>
                          <span style={{ fontWeight: "var(--font-weight-bold)", color: progressColor }}>
                            {task.progress_percentage}%
                          </span>
                          <span style={{ color: "var(--color-text-muted)" }}>
                            {task.reports_count} báo cáo
                          </span>
                        </div>
                        <div style={{ height: "6px", backgroundColor: "var(--color-bg-muted)", borderRadius: "var(--radius-full)", overflow: "hidden" }}>
                          <div
                            style={{
                              height: "100%",
                              width: `${task.progress_percentage}%`,
                              backgroundColor: progressColor,
                              transition: "width 0.3s"
                            }}
                          />
                        </div>
                      </td>

                      <td style={{ padding: "var(--space-3) var(--space-4)", textAlign: "center" }}>
                        <StatusBadge
                          status={isComplete ? "success" : isOverdue ? "danger" : "primary"}
                          label={task.status_label}
                          size="sm"
                        />
                      </td>

                      <td style={{ padding: "var(--space-3) var(--space-4)", textAlign: "right", whiteSpace: "nowrap" }}>
                        <div style={{ display: "inline-flex", alignItems: "center", gap: "var(--space-2)" }}>
                          <button
                            type="button"
                            className="btn btn-secondary btn-sm"
                            onClick={() => handleViewDetail(task.id)}
                            title="Xem chi tiết & Nhật ký tiến độ"
                          >
                            <Eye size={14} />
                            <span>Chi tiết</span>
                          </button>

                          {task.status !== "COMPLETED" && (
                            <button
                              type="button"
                              className="btn btn-primary btn-sm"
                              onClick={() => handleOpenProgressModal(task)}
                              title="Nộp báo cáo tiến độ mới"
                            >
                              <TrendingUp size={14} />
                              <span>Báo cáo</span>
                            </button>
                          )}
                        </div>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}

        {/* Phân trang */}
        <div style={{ marginTop: "var(--space-4)" }}>
          <Pagination
            currentPage={meta.current_page || page}
            totalPages={meta.total_pages || 1}
            totalItems={meta.total || 0}
            itemsPerPage={perPage}
            onPageChange={(p) => setPage(p)}
            onItemsPerPageChange={(val) => {
              setPerPage(val);
              setPage(1);
            }}
          />
        </div>
      </div>

      {/* Modal: Chi tiết nhiệm vụ kèm nhật ký tiến độ */}
      {detailModalOpen && selectedTask && (
        <div
          style={{
            position: "fixed",
            top: 0,
            left: 0,
            right: 0,
            bottom: 0,
            backgroundColor: "rgba(0, 0, 0, 0.5)",
            display: "flex",
            alignItems: "center",
            justifyContent: "center",
            zIndex: 9999,
            padding: "var(--space-4)"
          }}
        >
          <div
            className="card"
            style={{
              width: "100%",
              maxWidth: "760px",
              maxHeight: "90vh",
              overflowY: "auto",
              padding: "var(--space-6)",
              display: "flex",
              flexDirection: "column",
              gap: "var(--space-4)"
            }}
          >
            <div style={{ display: "flex", alignItems: "flex-start", justifyContent: "space-between", borderBottom: "1px solid var(--color-border)", paddingBottom: "var(--space-3)" }}>
              <div>
                <div style={{ display: "flex", alignItems: "center", gap: "var(--space-2)", marginBottom: "4px" }}>
                  <button
                    type="button"
                    onClick={() => {
                      setDetailModalOpen(false);
                      navigate(`/resolutions?search=${encodeURIComponent(selectedTask.resolution_number)}`);
                    }}
                    style={{
                      background: "none",
                      border: "none",
                      padding: 0,
                      cursor: "pointer",
                      fontSize: "12px",
                      fontWeight: "var(--font-weight-bold)",
                      color: "var(--color-primary)",
                      display: "inline-flex",
                      alignItems: "center",
                      gap: "4px"
                    }}
                    title="Bấm để chuyển tới Nghị quyết gốc"
                  >
                    <span>Nghị quyết: {selectedTask.resolution_number}</span>
                    <ExternalLink size={12} />
                  </button>
                  <StatusBadge
                    status={selectedTask.status === "COMPLETED" ? "success" : selectedTask.is_overdue ? "danger" : selectedTask.is_due_soon ? "warning" : "primary"}
                    label={selectedTask.status_label}
                    size="sm"
                  />
                  {selectedTask.deadline_alert && (
                    <span
                      style={{
                        fontSize: "11px",
                        fontWeight: "var(--font-weight-semibold)",
                        padding: "2px 8px",
                        borderRadius: "var(--radius-full)",
                        backgroundColor: selectedTask.deadline_alert.level === "danger" ? "var(--color-danger-bg)" : "var(--color-warning-bg)",
                        color: selectedTask.deadline_alert.level === "danger" ? "var(--color-danger-text)" : "var(--color-warning-text)"
                      }}
                    >
                      {selectedTask.deadline_alert.label}
                    </span>
                  )}
                </div>
                <h3 style={{ fontSize: "var(--font-size-lg)", fontWeight: "var(--font-weight-bold)" }}>
                  {selectedTask.title}
                </h3>
                <div style={{ fontSize: "var(--font-size-xs)", color: "var(--color-text-muted)", display: "flex", flexWrap: "wrap", gap: "8px", marginTop: "4px" }}>
                  <span>Chủ trì: <strong>{selectedTask.lead_department}</strong></span>
                  {selectedTask.person_in_charge && (
                    <span>• Phụ trách: <strong>{selectedTask.person_in_charge}</strong></span>
                  )}
                  {selectedTask.coordinating_departments?.length > 0 && (
                    <span>• Phối hợp: {selectedTask.coordinating_departments.join(", ")}</span>
                  )}
                  <span>• Thời hạn: {selectedTask.start_date || "—"} → <strong>{selectedTask.due_date || "Chưa ấn định"}</strong></span>
                </div>
              </div>

              <button
                type="button"
                className="btn btn-secondary btn-sm"
                onClick={() => setDetailModalOpen(false)}
              >
                ✕
              </button>
            </div>

            {selectedTask.deadline_alert && (
              <div
                style={{
                  padding: "var(--space-3)",
                  borderRadius: "var(--radius-md)",
                  display: "flex",
                  alignItems: "center",
                  gap: "var(--space-2)",
                  fontSize: "var(--font-size-sm)",
                  backgroundColor: selectedTask.deadline_alert.level === "danger" ? "var(--color-danger-bg)" : "var(--color-warning-bg)",
                  color: selectedTask.deadline_alert.level === "danger" ? "var(--color-danger-text)" : "var(--color-warning-text)",
                  border: `1px solid ${selectedTask.deadline_alert.level === "danger" ? "var(--color-danger)" : "var(--color-warning)"}`
                }}
              >
                <AlertTriangle size={16} />
                <span>
                  <strong>Cảnh báo thời hạn:</strong> {selectedTask.deadline_alert.label} (Hạn chót: {selectedTask.due_date}).
                </span>
              </div>
            )}

            {/* Nội dung giao việc */}
            <div>
              <div style={{ fontSize: "var(--font-size-sm)", fontWeight: "var(--font-weight-bold)", color: "var(--color-text-primary)", marginBottom: "var(--space-2)" }}>
                NỘI DUNG NHIỆM VỤ GIAO VIỆC
              </div>
              <div style={{ padding: "var(--space-3)", backgroundColor: "var(--color-bg-muted)", borderRadius: "var(--radius-md)", fontSize: "var(--font-size-sm)", lineHeight: 1.5 }}>
                {selectedTask.content}
              </div>
            </div>

            {/* Lịch sử báo cáo tiến độ */}
            <div>
              <div style={{ display: "flex", alignItems: "center", justifyContent: "space-between", marginBottom: "var(--space-3)" }}>
                <div style={{ fontSize: "var(--font-size-sm)", fontWeight: "var(--font-weight-bold)", color: "var(--color-text-primary)" }}>
                  NHẬT KÝ BÁO CÁO TIẾN ĐỘ ({selectedTask.progress_logs?.length || 0})
                </div>

                {selectedTask.status !== "COMPLETED" && (
                  <button
                    type="button"
                    className="btn btn-primary btn-sm"
                    onClick={() => {
                      setDetailModalOpen(false);
                      handleOpenProgressModal(selectedTask);
                    }}
                  >
                    <Plus size={14} />
                    <span>Nộp báo cáo mới</span>
                  </button>
                )}
              </div>

              {selectedTask.progress_logs?.length > 0 ? (
                <div style={{ display: "flex", flexDirection: "column", gap: "var(--space-3)" }}>
                  {selectedTask.progress_logs.map((log) => (
                    <div
                      key={log.id}
                      style={{
                        padding: "var(--space-4)",
                        border: "1px solid var(--color-border)",
                        borderRadius: "var(--radius-md)",
                        backgroundColor: "var(--color-bg-card)",
                        display: "flex",
                        flexDirection: "column",
                        gap: "var(--space-2)"
                      }}
                    >
                      <div style={{ display: "flex", alignItems: "center", justifyContent: "space-between" }}>
                        <div style={{ display: "flex", alignItems: "center", gap: "var(--space-2)" }}>
                          <span style={{ fontSize: "14px", fontWeight: "var(--font-weight-bold)", color: log.progress_percentage === 100 ? "var(--color-success)" : "var(--color-primary)" }}>
                            Tiến độ: {log.progress_percentage}%
                          </span>
                          <span style={{ fontSize: "12px", color: "var(--color-text-muted)" }}>
                            • Ngày nộp: {log.report_date}
                          </span>
                        </div>

                        <StatusBadge
                          status={log.status === "APPROVED" ? "success" : log.status === "REVISION_REQUIRED" ? "danger" : "warning"}
                          label={log.status_label}
                          size="sm"
                        />
                      </div>

                      <div style={{ fontSize: "var(--font-size-sm)", color: "var(--color-text-primary)", lineHeight: 1.5 }}>
                        {log.content}
                      </div>

                      {log.challenges && (
                        <div style={{ fontSize: "12px", color: "var(--color-warning-text)", backgroundColor: "var(--color-warning-bg)", padding: "4px 8px", borderRadius: "var(--radius-sm)" }}>
                          <strong>Khó khăn/Kiến nghị:</strong> {log.challenges}
                        </div>
                      )}

                      {log.documents?.length > 0 && (
                        <div style={{ display: "flex", flexWrap: "wrap", gap: "6px", marginTop: "2px" }}>
                          {log.documents.map((doc) => (
                            <a
                              key={doc.id}
                              href={doc.preview_url || doc.download_url}
                              target="_blank"
                              rel="noopener noreferrer"
                              style={{
                                display: "inline-flex",
                                alignItems: "center",
                                gap: "4px",
                                fontSize: "11px",
                                padding: "3px 8px",
                                borderRadius: "var(--radius-sm)",
                                backgroundColor: "var(--color-bg-muted)",
                                color: "var(--color-primary)",
                                border: "1px solid var(--color-border)",
                                textDecoration: "none",
                                fontWeight: "var(--font-weight-medium)"
                              }}
                            >
                              <Paperclip size={11} />
                              <span>{doc.title}</span>
                              <ExternalLink size={10} />
                            </a>
                          ))}
                        </div>
                      )}

                      <div style={{ display: "flex", alignItems: "center", justifyContent: "space-between", borderTop: "1px dashed var(--color-border)", paddingTop: "8px", marginTop: "4px", fontSize: "11px", color: "var(--color-text-muted)" }}>
                        <span>Người nộp: <strong>{log.reporter_name}</strong> ({log.department})</span>

                        {log.status === "PENDING" && isSecretaryOrChair && (
                          <div style={{ display: "flex", gap: "var(--space-2)" }}>
                            <button
                              type="button"
                              className="btn btn-danger btn-sm"
                              style={{ padding: "2px 8px", fontSize: "11px" }}
                              onClick={() => handleReviewLog(log.id, "REVISION_REQUIRED")}
                            >
                              Yêu cầu sửa
                            </button>
                            <button
                              type="button"
                              className="btn btn-primary btn-sm"
                              style={{ padding: "2px 8px", fontSize: "11px" }}
                              onClick={() => handleReviewLog(log.id, "APPROVED")}
                            >
                              Nghiệm thu đạt
                            </button>
                          </div>
                        )}
                      </div>
                    </div>
                  ))}
                </div>
              ) : (
                <div style={{ fontSize: "12px", color: "var(--color-text-muted)", padding: "var(--space-4)", textAlign: "center", border: "1px dashed var(--color-border)", borderRadius: "var(--radius-md)" }}>
                  Chưa có báo cáo tiến độ nào được nộp cho nhiệm vụ này.
                </div>
              )}
            </div>

            <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", borderTop: "1px solid var(--color-border)", paddingTop: "var(--space-3)", gap: "var(--space-2)", flexWrap: "wrap" }}>
              <div style={{ display: "flex", gap: "var(--space-2)" }}>
                {isSecretaryOrChair && (
                  <button
                    type="button"
                    className="btn btn-secondary btn-sm"
                    onClick={() => handleOpenEditModal(selectedTask)}
                  >
                    <Edit size={14} />
                    <span>Sửa phân công & Thời hạn</span>
                  </button>
                )}
                {isSecretaryOrChair && selectedTask.status !== "COMPLETED" && (
                  <button
                    type="button"
                    className="btn btn-primary btn-sm"
                    style={{ backgroundColor: "var(--color-success)", borderColor: "var(--color-success)" }}
                    onClick={() => handleCompleteTask(selectedTask.id)}
                  >
                    <CheckCircle2 size={14} />
                    <span>Xác nhận hoàn thành</span>
                  </button>
                )}
              </div>

              <button
                type="button"
                className="btn btn-secondary"
                onClick={() => setDetailModalOpen(false)}
              >
                Đóng
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Modal: Nộp báo cáo tiến độ */}
      {progressModalOpen && (
        <div
          style={{
            position: "fixed",
            top: 0,
            left: 0,
            right: 0,
            bottom: 0,
            backgroundColor: "rgba(0, 0, 0, 0.5)",
            display: "flex",
            alignItems: "center",
            justifyContent: "center",
            zIndex: 9999,
            padding: "var(--space-4)"
          }}
        >
          <div
            className="card"
            style={{
              width: "100%",
              maxWidth: "520px",
              padding: "var(--space-5)",
              display: "flex",
              flexDirection: "column",
              gap: "var(--space-4)"
            }}
          >
            <div style={{ display: "flex", alignItems: "center", justifyContent: "space-between" }}>
              <h3 style={{ fontSize: "var(--font-size-base)", fontWeight: "var(--font-weight-bold)" }}>
                Nộp Báo cáo tiến độ & Minh chứng
              </h3>
              <button
                type="button"
                className="btn btn-secondary btn-sm"
                onClick={() => setProgressModalOpen(false)}
              >
                ✕
              </button>
            </div>

            <form onSubmit={handleSubmitProgress} style={{ display: "flex", flexDirection: "column", gap: "var(--space-3)" }}>
              {/* Tỷ lệ tiến độ % */}
              <div>
                <div style={{ display: "flex", justifyContent: "space-between", marginBottom: "4px", fontSize: "var(--font-size-sm)" }}>
                  <span>Tỷ lệ phần trăm tiến độ đã hoàn thành *</span>
                  <strong style={{ color: "var(--color-primary)" }}>{progressFormData.progress_percentage}%</strong>
                </div>
                <input
                  type="range"
                  min="0"
                  max="100"
                  step="5"
                  className="form-range"
                  style={{ width: "100%" }}
                  value={progressFormData.progress_percentage}
                  onChange={(e) => setProgressFormData({ ...progressFormData, progress_percentage: Number(e.target.value) })}
                />
              </div>

              {/* Nội dung báo cáo */}
              <div>
                <label className="form-label" style={{ display: "block", marginBottom: "4px", fontSize: "var(--font-size-sm)" }}>
                  Nội dung kết quả đã thực hiện *
                </label>
                <textarea
                  className="form-control"
                  rows={4}
                  required
                  placeholder="Mô tả cụ thể khối lượng công việc, sản phẩm đầu ra đã hoàn tất..."
                  value={progressFormData.report_content}
                  onChange={(e) => setProgressFormData({ ...progressFormData, report_content: e.target.value })}
                />
              </div>

              {/* Khó khăn vướng mắc */}
              <div>
                <label className="form-label" style={{ display: "block", marginBottom: "4px", fontSize: "var(--font-size-sm)" }}>
                  Khó khăn, vướng mắc & Đề xuất kiến nghị (nếu có)
                </label>
                <textarea
                  className="form-control"
                  rows={2}
                  placeholder="Nêu rõ khó khăn cần HĐT hoặc Ban Giám hiệu hỗ trợ tháo gỡ..."
                  value={progressFormData.challenges}
                  onChange={(e) => setProgressFormData({ ...progressFormData, challenges: e.target.value })}
                />
              </div>

              {/* Đính kèm minh chứng */}
              <div>
                <label className="form-label" style={{ display: "block", marginBottom: "4px", fontSize: "var(--font-size-sm)" }}>
                  Tài liệu minh chứng đính kèm (PDF, Word, Excel, Ảnh — tối đa 20MB)
                </label>
                <input
                  type="file"
                  accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar,.png,.jpg,.jpeg"
                  className="form-control"
                  onChange={(e) => setProgressFormData({ ...progressFormData, file: e.target.files?.[0] || null })}
                />
                {progressFormData.file && (
                  <div style={{ fontSize: "11px", color: "var(--color-primary)", marginTop: "4px", display: "flex", alignItems: "center", gap: "4px" }}>
                    <Paperclip size={11} />
                    <span>Đã chọn: {progressFormData.file.name}</span>
                  </div>
                )}
              </div>

              <div style={{ display: "flex", justifyContent: "flex-end", gap: "var(--space-2)", marginTop: "var(--space-3)" }}>
                <button
                  type="button"
                  className="btn btn-secondary"
                  onClick={() => setProgressModalOpen(false)}
                >
                  Hủy bỏ
                </button>
                <button
                  type="submit"
                  className="btn btn-primary"
                >
                  Gửi báo cáo tiến độ
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Modal: Phân rã nhiệm vụ mới từ Nghị quyết */}
      {createModalOpen && (
        <div
          style={{
            position: "fixed",
            top: 0,
            left: 0,
            right: 0,
            bottom: 0,
            backgroundColor: "rgba(0, 0, 0, 0.5)",
            display: "flex",
            alignItems: "center",
            justifyContent: "center",
            zIndex: 9999,
            padding: "var(--space-4)"
          }}
        >
          <div
            className="card"
            style={{
              width: "100%",
              maxWidth: "640px",
              maxHeight: "90vh",
              overflowY: "auto",
              padding: "var(--space-5)",
              display: "flex",
              flexDirection: "column",
              gap: "var(--space-4)"
            }}
          >
            <div style={{ display: "flex", alignItems: "center", justifyContent: "space-between" }}>
              <h3 style={{ fontSize: "var(--font-size-base)", fontWeight: "var(--font-weight-bold)" }}>
                Phân rã Nhiệm vụ từ Nghị quyết HĐT
              </h3>
              <button
                type="button"
                className="btn btn-secondary btn-sm"
                onClick={() => setCreateModalOpen(false)}
              >
                ✕
              </button>
            </div>

            <form onSubmit={handleCreateTask} style={{ display: "flex", flexDirection: "column", gap: "var(--space-3)" }}>
              {/* Nghị quyết gốc */}
              <div>
                <label className="form-label" style={{ display: "block", marginBottom: "4px", fontSize: "var(--font-size-sm)" }}>
                  Nghị quyết gốc thông qua *
                </label>
                <select
                  className="form-control"
                  required
                  value={createFormData.resolution_id}
                  onChange={(e) => setCreateFormData({ ...createFormData, resolution_id: e.target.value })}
                >
                  <option value="">-- Chọn Nghị quyết gốc --</option>
                  {resolutions.map((r) => (
                    <option key={r.id} value={r.id}>
                      {r.resolution_number}: {r.title} ({r.status_label || r.status})
                    </option>
                  ))}
                </select>
              </div>

              {renderAssignmentAndTimeFields(createFormData, setCreateFormData)}

              <div style={{ display: "flex", justifyContent: "flex-end", gap: "var(--space-2)", marginTop: "var(--space-3)" }}>
                <button
                  type="button"
                  className="btn btn-secondary"
                  onClick={() => setCreateModalOpen(false)}
                >
                  Hủy bỏ
                </button>
                <button
                  type="submit"
                  className="btn btn-primary"
                >
                  Phân rã nhiệm vụ
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Modal: Chỉnh sửa phân công & thời hạn nhiệm vụ */}
      {editModalOpen && (
        <div
          style={{
            position: "fixed",
            top: 0,
            left: 0,
            right: 0,
            bottom: 0,
            backgroundColor: "rgba(0, 0, 0, 0.5)",
            display: "flex",
            alignItems: "center",
            justifyContent: "center",
            zIndex: 9999,
            padding: "var(--space-4)"
          }}
        >
          <div
            className="card"
            style={{
              width: "100%",
              maxWidth: "640px",
              maxHeight: "90vh",
              overflowY: "auto",
              padding: "var(--space-5)",
              display: "flex",
              flexDirection: "column",
              gap: "var(--space-4)"
            }}
          >
            <div style={{ display: "flex", alignItems: "center", justifyContent: "space-between" }}>
              <h3 style={{ fontSize: "var(--font-size-base)", fontWeight: "var(--font-weight-bold)" }}>
                Cập nhật phân công đơn vị & Thời gian thực hiện
              </h3>
              <button
                type="button"
                className="btn btn-secondary btn-sm"
                onClick={() => setEditModalOpen(false)}
              >
                ✕
              </button>
            </div>

            <form onSubmit={handleUpdateTask} style={{ display: "flex", flexDirection: "column", gap: "var(--space-3)" }}>
              <div>
                <label className="form-label" style={{ display: "block", marginBottom: "4px", fontSize: "var(--font-size-sm)" }}>
                  Nghị quyết căn cứ ban hành *
                </label>
                <select
                  className="form-control"
                  required
                  value={editFormData.resolution_id}
                  onChange={(e) => setEditFormData({ ...editFormData, resolution_id: e.target.value })}
                >
                  <option value="">-- Chọn Nghị quyết căn cứ --</option>
                  {resolutions.map((r) => (
                    <option key={r.id} value={r.id}>
                      {r.resolution_number}: {r.title} ({r.status_label || r.status})
                    </option>
                  ))}
                </select>
              </div>

              {renderAssignmentAndTimeFields(editFormData, setEditFormData)}

              <div style={{ padding: "12px", borderRadius: "var(--radius-md)", border: "1px solid var(--color-border)", backgroundColor: "var(--color-bg-muted)" }}>
                <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", marginBottom: "6px" }}>
                  <label className="form-label" style={{ margin: 0, fontSize: "var(--font-size-sm)" }}>
                    Tiến độ thực hiện (%) — đồng bộ Báo cáo tiến độ
                  </label>
                  <strong style={{ color: "var(--color-primary)" }}>{editFormData.progress_percentage ?? 0}%</strong>
                </div>
                <div style={{ display: "flex", alignItems: "center", gap: "12px" }}>
                  <input
                    type="number"
                    min="0"
                    max="100"
                    className="form-control"
                    style={{ width: "84px", textAlign: "center", fontWeight: 700 }}
                    value={editFormData.progress_percentage ?? 0}
                    onChange={(e) => setEditFormData({ ...editFormData, progress_percentage: Math.max(0, Math.min(100, Number(e.target.value) || 0)) })}
                  />
                  <input
                    type="range"
                    min="0"
                    max="100"
                    style={{ flex: 1, accentColor: "var(--color-primary)" }}
                    value={editFormData.progress_percentage ?? 0}
                    onChange={(e) => setEditFormData({ ...editFormData, progress_percentage: Number(e.target.value) })}
                  />
                </div>
              </div>

              <div style={{ display: "flex", justifyContent: "flex-end", gap: "var(--space-2)", marginTop: "var(--space-3)" }}>
                <button
                  type="button"
                  className="btn btn-secondary"
                  onClick={() => setEditModalOpen(false)}
                >
                  Hủy bỏ
                </button>
                <button
                  type="submit"
                  className="btn btn-primary"
                >
                  Lưu thay đổi
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Lifecycle Confirm Dialog */}
      <ConfirmDialog
        isOpen={confirmDialog.isOpen}
        title={confirmDialog.title}
        message={confirmDialog.message}
        confirmLabel={confirmDialog.confirmLabel}
        confirmVariant={confirmDialog.confirmVariant}
        onConfirm={() => {
          confirmDialog.onConfirm();
          setConfirmDialog((prev) => ({ ...prev, isOpen: false }));
        }}
        onCancel={() => setConfirmDialog((prev) => ({ ...prev, isOpen: false }))}
      />
    </div>
  );
}
