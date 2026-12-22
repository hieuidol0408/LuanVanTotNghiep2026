import React from "react";
import { useNavigate } from "react-router-dom";
import StatCard from "../../../thanh-phan/giao-dien/TheThongKe";
import { THONG_KE_BANG_DIEU_HANH_MAU } from "../../../du-lieu-mau/duLieuMau";

/**
 * DashboardStats - Khối hiển thị 6 thẻ thống kê chỉ số cốt lõi kèm điều hướng
 */
export default function DashboardStats({ stats = THONG_KE_BANG_DIEU_HANH_MAU }) {
  const navigate = useNavigate();

  return (
    <div
      style={{
        display: "grid",
        gridTemplateColumns: "repeat(auto-fit, minmax(200px, 1fr))",
        gap: "var(--space-4)",
        marginBottom: "var(--space-6)"
      }}
    >
      {stats.map((stat) => {
        const ma = stat.ma ?? stat.id;
        const tieuDe = stat.tieu_de ?? stat.title;
        const giaTri = stat.gia_tri ?? stat.value;
        const moTa = stat.mo_ta ?? stat.description;
        const xuHuong = stat.xu_huong ?? stat.trend;
        const loaiXuHuong = stat.loai_xu_huong ?? stat.trendType;
        const mauTrangThai = stat.mau_trang_thai ?? stat.statusColor;
        const tenBieuTuong = stat.ten_bieu_tuong ?? stat.iconName;
        const duongDan = stat.duong_dan ?? stat.path;

        return (
          <div
            key={ma}
            onClick={() => navigate(duongDan)}
            role="button"
            tabIndex={0}
            onKeyDown={(e) => {
              if (e.key === "Enter" || e.key === " ") {
                e.preventDefault();
                navigate(duongDan);
              }
            }}
            style={{
              cursor: "pointer",
              transition: "transform var(--transition-fast), box-shadow var(--transition-fast)",
              outline: "none"
            }}
            onMouseEnter={(e) => {
              e.currentTarget.style.transform = "translateY(-2px)";
              e.currentTarget.style.boxShadow = "var(--shadow-md)";
            }}
            onMouseLeave={(e) => {
              e.currentTarget.style.transform = "translateY(0)";
              e.currentTarget.style.boxShadow = "var(--shadow-sm)";
            }}
            title={`Bấm để xem danh sách chi tiết: ${tieuDe}`}
          >
            <StatCard
              title={tieuDe}
              value={giaTri}
              description={moTa}
              trend={xuHuong}
              trendType={loaiXuHuong}
              statusColor={mauTrangThai}
              iconName={tenBieuTuong}
            />
          </div>
        );
      })}
    </div>
  );
}
