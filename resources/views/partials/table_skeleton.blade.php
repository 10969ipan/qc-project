<div id="{{ $loaderId ?? 'tableLoader' }}" class="py-2">
    <div class="sk-table-card" style="padding: 1rem;">
        <div class="sk-table-row" style="border-bottom-width: 2px;">
            <div class="sk-box" style="height: 14px;"></div>
            <div class="sk-box" style="height: 14px;"></div>
            <div class="sk-box" style="height: 14px;"></div>
            <div class="sk-box" style="height: 14px;"></div>
            <div class="sk-box" style="height: 14px;"></div>
        </div>
        @for ($skR = 0; $skR < ($rows ?? 6); $skR++)
            <div class="sk-table-row">
                <div class="sk-box" style="height: 14px; width: 70%;"></div>
                <div class="sk-box" style="height: 14px; width: 90%;"></div>
                <div class="sk-box" style="height: 14px; width: 80%;"></div>
                <div class="sk-box" style="height: 20px; width: 65%; border-radius: 9999px;"></div>
                <div class="sk-box" style="height: 24px; width: 75%;"></div>
            </div>
        @endfor
    </div>
</div>
