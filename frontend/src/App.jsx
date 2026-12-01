import React from "react";
import { BrowserRouter } from "react-router-dom";
import AppRoutes from "./dinh-tuyen/DinhTuyenUngDung";
import { ToastProvider } from "./thanh-phan/giao-dien/ThongBaoNhanh";
import { AuthProvider } from "./tinh-nang/xac-thuc/ngu-canh/NguCanhXacThuc";
import { ThemeProvider } from "./ngu-canh/NguCanhGiaoDien";

/**
 * Thành phần gốc (Root Component) của ứng dụng React SPA.
 * Công dụng: Bọc toàn bộ ứng dụng theo thứ tự Provider:
 * BrowserRouter (định tuyến URL) -> ThemeProvider (sáng/tối) -> AuthProvider (đăng nhập & RBAC)
 * -> ToastProvider (thông báo nổi) -> AppRoutes (khai báo các trang).
 */
export default function App() {
  return (
    <BrowserRouter>
      <ThemeProvider>
        <AuthProvider>
          <ToastProvider>
            <AppRoutes />
          </ToastProvider>
        </AuthProvider>
      </ThemeProvider>
    </BrowserRouter>
  );
}
