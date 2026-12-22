{{-- Thành phần chân trang (Footer) hiển thị thông tin bản quyền và phiên bản hệ thống STU. --}}
<footer class="stu-footer">
    <div>
        <strong>Hội đồng trường STU</strong> &copy; {{ date('Y') }} Trường Đại học Công nghệ Sài Gòn.
    </div>
    <div style="display: flex; align-items: center; gap: var(--space-4);">
        <span>Phiên bản: <strong>2.0.0 (Enterprise)</strong></span>
        <span>•</span>
        <span>Môi trường: <strong>WampServer 64 / Laravel</strong></span>
    </div>
</footer>
