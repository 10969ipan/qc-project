@php $skType = $type ?? 'detail'; @endphp
@if ($skType === 'edit-form')
    <div class="sk-modal-wrap">
        <div class="sk-grid-2">
            <div class="sk-modal-card">
                <div class="sk-box" style="height: 16px; width: 55%; margin-bottom: 0.25rem;"></div>
                <div class="sk-box" style="height: 34px; width: 100%;"></div>
                <div class="sk-grid-2">
                    <div class="sk-box" style="height: 34px; width: 100%;"></div>
                    <div class="sk-box" style="height: 34px; width: 100%;"></div>
                </div>
                <div class="sk-box" style="height: 34px; width: 100%;"></div>
                <div class="sk-box" style="height: 34px; width: 85%;"></div>
            </div>
            <div class="sk-modal-card">
                <div class="sk-box" style="height: 16px; width: 50%; margin-bottom: 0.25rem;"></div>
                <div class="sk-grid-2">
                    <div class="sk-box" style="height: 34px; width: 100%;"></div>
                    <div class="sk-box" style="height: 34px; width: 100%;"></div>
                </div>
                <div class="sk-box" style="height: 34px; width: 100%;"></div>
                <div class="sk-box" style="height: 68px; width: 100%;"></div>
            </div>
        </div>
        <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
            <div class="sk-box" style="height: 34px; width: 90px;"></div>
            <div class="sk-box" style="height: 34px; width: 130px;"></div>
        </div>
    </div>
@elseif ($skType === 'table')
    <div class="sk-modal-wrap">
        <div class="sk-modal-card">
            <div class="sk-box" style="height: 16px; width: 35%;"></div>
            <div class="sk-box" style="height: 32px; width: 100%;"></div>
            <div class="sk-box" style="height: 32px; width: 100%;"></div>
            <div class="sk-box" style="height: 32px; width: 100%;"></div>
            <div class="sk-box" style="height: 32px; width: 92%;"></div>
        </div>
    </div>
@elseif ($skType === 'preview')
    <div class="sk-modal-wrap" style="align-items: center;">
        <div class="sk-modal-card" style="width: 100%; max-width: 420px; align-items: center;">
            <div class="sk-box" style="height: 16px; width: 60%;"></div>
            <div class="sk-box" style="height: 200px; width: 100%;"></div>
            <div class="sk-box" style="height: 14px; width: 75%;"></div>
        </div>
    </div>
@else
    <div class="sk-modal-wrap">
        <div class="sk-modal-card">
            <div class="sk-box" style="height: 18px; width: 45%;"></div>
            <div class="sk-grid-3">
                <div class="sk-box" style="height: 44px; width: 100%;"></div>
                <div class="sk-box" style="height: 44px; width: 100%;"></div>
                <div class="sk-box" style="height: 44px; width: 100%;"></div>
            </div>
        </div>
        <div class="sk-modal-card">
            <div class="sk-box" style="height: 16px; width: 35%;"></div>
            <div class="sk-box" style="height: 28px; width: 100%;"></div>
            <div class="sk-box" style="height: 28px; width: 95%;"></div>
            <div class="sk-box" style="height: 28px; width: 88%;"></div>
        </div>
    </div>
@endif
