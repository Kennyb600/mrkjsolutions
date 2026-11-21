<div class="mb-4">
    <h1 class="h2 fw-bold mb-1">Bulk CSV Import (Database Population)</h1>
    <p class="text-muted mb-0">Administrator-only tool to populate support tickets from a CSV or Excel-exported CSV file.</p>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card-clean p-4 h-100">
            <h2 class="h6 text-uppercase text-muted fw-semibold mb-3">Upload CSV File</h2>
            <form method="POST" action="<?= e(base_url('admin/import/store')) ?>" enctype="multipart/form-data" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label for="csv_file" class="form-label fw-semibold">Select CSV File <span class="text-danger">*</span></label>
                    <input
                        type="file"
                        id="csv_file"
                        name="csv_file"
                        accept=".csv,text/csv"
                        class="form-control"
                        required
                    >
                    <div class="form-text">
                        Maximum 2 MB. In Microsoft Excel, use <strong>Save As &rarr; CSV (Comma delimited)</strong> before uploading.
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100">Import Tickets into Database</button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-clean p-4 h-100">
            <h2 class="h6 text-uppercase text-muted fw-semibold mb-3">Required CSV Columns</h2>
            <p class="small text-muted mb-3">
                Your CSV file must include a header row with these 7 columns in order:
            </p>
            <ol class="small mb-4">
                <li><code>company_name</code> (e.g. Harbor Health)</li>
                <li><code>requester_name</code> (e.g. Marcus Vance)</li>
                <li><code>requester_email</code> (valid email address)</li>
                <li><code>category</code> (e.g. Bug / Defect, Performance)</li>
                <li><code>priority</code> (<code>Low</code>, <code>Medium</code>, <code>High</code>, or <code>Critical</code>)</li>
                <li><code>subject</code> (5 to 120 characters)</li>
                <li><code>description</code> (15 to 2000 characters)</li>
            </ol>

            <a href="<?= e(base_url('admin/import/sample')) ?>" class="btn btn-outline-dark btn-sm">
                Download Sample CSV Template
            </a>
        </div>
    </div>
</div>

