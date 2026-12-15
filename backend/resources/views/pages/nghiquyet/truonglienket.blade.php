{{--
  Partial: Khối chọn liên kết Hồ sơ trình & Biểu quyết căn cứ cho Nghị quyết (`nghiquyet/truonglienket.blade.php`).
  Công dụng: Lọc động danh sách Hồ sơ trình (`nghi_quyet_ho_so`) và Nội dung biểu quyết (`nghi_quyet_bieu_quyet`)
  chỉ thuộc đúng Phiên họp đang được chọn (không đổ lẫn dữ liệu của phiên họp khác).
--}}
@php
    $selectedDossierIds = array_map('intval', $selectedDossierIds ?? []);
    $selectedVotingIds = array_map('intval', $selectedVotingIds ?? []);
    $containerId = $containerId ?? ('linkEvidence_' . uniqid());
    $currentMeetingId = (int) ($currentMeetingId ?? 0);
@endphp

<div id="{{ $containerId }}" data-link-evidence-box data-current-meeting="{{ $currentMeetingId }}" class="stu-grid stu-grid-cols-2" style="gap: 12px; background: var(--color-bg-subtle); padding: 14px; border-radius: 10px; border: 1px solid var(--color-border); margin-bottom: 14px; width: 100%; box-sizing: border-box;">
    <div style="min-width: 0;">
        <label class="stu-form-label" style="font-size: 11.5px; font-weight: 700; text-transform: uppercase; margin-bottom: 6px;">
            Căn cứ Hồ sơ tờ trình (theo phiên họp đã chọn)
        </label>
        <div data-dossier-list style="max-height: 145px; overflow-y: auto; background: var(--color-bg-surface); padding: 8px 10px; border-radius: 8px; border: 1px solid var(--color-border);">
            @forelse($dossiers as $dos)
                @php
                    $dosMeetings = $dos->chuongTrinhHop->pluck('MaPhienHop')->map(fn ($v) => (int) $v)->all();
                    $inCurrentMeeting = $currentMeetingId > 0 && in_array($currentMeetingId, $dosMeetings, true);
                    $shouldHide = $currentMeetingId <= 0 || ! $inCurrentMeeting;
                @endphp
                <label
                    data-meeting-ids="{{ implode(',', $dosMeetings) }}"
                    style="display: {{ $shouldHide ? 'none' : 'flex' }}; align-items: flex-start; gap: 7px; font-size: 12px; line-height: 1.4; padding: 4px 5px; margin-bottom: 3px; border-radius: 6px; cursor: pointer; background: #EFF6FF;"
                >
                    <input
                        type="checkbox"
                        name="dossier_ids[]"
                        value="{{ $dos->MaHoSo }}"
                        {{ (! $shouldHide && in_array((int) $dos->MaHoSo, $selectedDossierIds, true)) ? 'checked' : '' }}
                        style="margin-top: 2px; flex-shrink: 0;"
                    >
                    <span style="min-width: 0; word-break: break-word;">
                        <strong style="color: var(--color-primary);">{{ $dos->ma_ho_so_hien_thi }}</strong>: {{ Str::limit($dos->TieuDe, 65) }}
                        @if($dos->donVi)
                            <span style="color: var(--color-text-muted); font-size: 11px;">({{ $dos->donVi->TenDonVi }})</span>
                        @endif
                    </span>
                </label>
            @empty
            @endforelse
            <div data-dossier-empty style="display: none; font-size: 12px; color: var(--color-text-muted); padding: 4px 0;">
                Không có hồ sơ trình nào thuộc chương trình họp của phiên đã chọn.
            </div>
        </div>
    </div>

    <div style="min-width: 0;">
        <label class="stu-form-label" style="font-size: 11.5px; font-weight: 700; text-transform: uppercase; margin-bottom: 6px;">
            Căn cứ Kết quả biểu quyết (theo phiên họp đã chọn)
        </label>
        <div data-voting-list style="max-height: 145px; overflow-y: auto; background: var(--color-bg-surface); padding: 8px 10px; border-radius: 8px; border: 1px solid var(--color-border);">
            @forelse($votings as $vot)
                @php
                    $votMeetingId = (int) ($vot->chuongTrinhHop?->MaPhienHop ?? 0);
                    $inCurrentMeeting = $currentMeetingId > 0 && $votMeetingId === $currentMeetingId;
                    $shouldHide = $currentMeetingId <= 0 || ! $inCurrentMeeting;
                @endphp
                <label
                    data-meeting-ids="{{ $votMeetingId > 0 ? $votMeetingId : '' }}"
                    style="display: {{ $shouldHide ? 'none' : 'flex' }}; align-items: flex-start; gap: 7px; font-size: 12px; line-height: 1.4; padding: 4px 5px; margin-bottom: 3px; border-radius: 6px; cursor: pointer; background: #EFF6FF;"
                >
                    <input
                        type="checkbox"
                        name="voting_ids[]"
                        value="{{ $vot->MaNoiDung }}"
                        {{ (! $shouldHide && in_array((int) $vot->MaNoiDung, $selectedVotingIds, true)) ? 'checked' : '' }}
                        style="margin-top: 2px; flex-shrink: 0;"
                    >
                    <span style="min-width: 0; word-break: break-word;">
                        <strong style="color: var(--color-primary);">#BQ-{{ str_pad($vot->MaNoiDung, 3, '0', STR_PAD_LEFT) }}</strong>: {{ Str::limit($vot->NoiDung, 65) }}
                        @if($votMeetingId > 0)
                            <span style="color: var(--color-text-muted); font-size: 11px;">(Phiên #{{ $votMeetingId }})</span>
                        @endif
                    </span>
                </label>
            @empty
            @endforelse
            <div data-voting-empty style="display: none; font-size: 12px; color: var(--color-text-muted); padding: 4px 0;">
                Chưa có nội dung biểu quyết nào thuộc phiên họp đã chọn.
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__stuFilterEvidenceInitialized) return;
        window.__stuFilterEvidenceInitialized = true;

        window.filterResolutionEvidenceByMeeting = function (containerId, meetingId) {
            const box = document.getElementById(containerId);
            if (!box) return;
            const targetId = String(meetingId || '').trim();

            const filterList = function (listSelector, emptySelector) {
                const list = box.querySelector(listSelector);
                if (!list) return;
                const labels = list.querySelectorAll('label[data-meeting-ids]');
                const emptyNotice = list.querySelector(emptySelector);
                let visibleCount = 0;

                labels.forEach(function (lbl) {
                    const ids = (lbl.getAttribute('data-meeting-ids') || '').split(',').filter(Boolean);
                    const matched = targetId !== '' && targetId !== '0' && ids.includes(targetId);
                    lbl.style.display = matched ? 'flex' : 'none';
                    if (!matched) {
                        const cb = lbl.querySelector('input[type="checkbox"]');
                        if (cb) cb.checked = false;
                    } else {
                        visibleCount++;
                    }
                });

                if (emptyNotice) {
                    emptyNotice.style.display = visibleCount === 0 ? 'block' : 'none';
                    emptyNotice.textContent = (targetId === '' || targetId === '0')
                        ? 'Vui lòng chọn phiên họp đã kết thúc ở trên để lọc hồ sơ/biểu quyết thuộc phiên đó.'
                        : (emptySelector === '[data-dossier-empty]'
                            ? 'Không có hồ sơ trình nào thuộc chương trình họp của phiên đã chọn.'
                            : 'Chưa có nội dung biểu quyết nào thuộc phiên họp đã chọn.');
                }
            };

            filterList('[data-dossier-list]', '[data-dossier-empty]');
            filterList('[data-voting-list]', '[data-voting-empty]');
        };

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-link-evidence-box]').forEach(function (box) {
                window.filterResolutionEvidenceByMeeting(box.id, box.getAttribute('data-current-meeting'));
            });
        });
    })();
</script>
