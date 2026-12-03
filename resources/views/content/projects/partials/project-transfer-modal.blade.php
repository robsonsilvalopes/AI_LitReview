{{--
    Export / Import Project modal for the project page: exports the chosen planning sections
    (protocol, framework, search strings, questions, criteria, prompt templates) as a JSON file.
    Needs $project.
--}}
<div class="modal fade" id="projectTransferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="icon-base ri ri-arrow-up-down-line me-2"></i>Export / Import Project</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="projectExportForm" method="GET" action="{{ route('projects.export', $project) }}">
                <div class="modal-body">
                    <h6 class="mb-1">Export</h6>
                    <p class="text-muted small mb-3">Choose what to save in the JSON file.</p>
                    <div class="form-check mb-2 pb-2 border-bottom">
                        <input class="form-check-input" type="checkbox" id="exportSelectAll" checked>
                        <label class="form-check-label fw-medium" for="exportSelectAll">Select all</label>
                    </div>
                    @foreach (\App\Http\Controllers\ProjectController::EXPORT_SECTIONS as $key => $label)
                        <div class="form-check mb-2">
                            <input class="form-check-input export-section" type="checkbox" name="sections[]" value="{{ $key }}" id="export-{{ $key }}" checked>
                            <label class="form-check-label" for="export-{{ $key }}">{{ $label }}</label>
                        </div>
                    @endforeach
                    <div id="projectExportError" class="alert alert-danger mt-3 mb-0 d-none">Select at least one item to export.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="projectExportBtn">
                        <i class="icon-base ri ri-download-2-line me-1"></i>Export JSON
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('projectExportForm');
    if (!form) return;
    const selectAll = document.getElementById('exportSelectAll');
    const boxes = Array.from(form.querySelectorAll('.export-section'));
    const error = document.getElementById('projectExportError');
    const submit = document.getElementById('projectExportBtn');

    const refresh = function () {
        const checked = boxes.filter(b => b.checked).length;
        selectAll.checked = checked === boxes.length;
        selectAll.indeterminate = checked > 0 && checked < boxes.length;
        submit.disabled = checked === 0;
        if (checked > 0) error.classList.add('d-none');
    };

    selectAll.addEventListener('change', function () {
        boxes.forEach(b => { b.checked = selectAll.checked; });
        refresh();
    });
    boxes.forEach(b => b.addEventListener('change', refresh));

    form.addEventListener('submit', function (e) {
        if (!boxes.some(b => b.checked)) {
            e.preventDefault();
            error.classList.remove('d-none');
        }
    });
});
</script>
