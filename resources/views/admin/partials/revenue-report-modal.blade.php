<div class="modal fade revenue-report-modal" id="revenueReportModal" tabindex="-1"
    aria-labelledby="revenueReportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form id="revenueReportForm" method="GET" action="{{ route('admin.revenue-report.download') }}"
                data-preview-url="{{ route('admin.revenue-report.preview') }}"
                data-skip-loading>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="revenueReportModalLabel">Generate revenue report</h2><button
                        type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body"><label class="form-label" for="report_month">Report month</label><input
                        class="form-control" id="report_month" name="month" type="month"
                        value="{{ now()->format('Y-m') }}" required>
                    <div class="report-preview" data-report-preview hidden><span class="dashboard-kicker">REPORT
                            PREVIEW</span>
                        <h3 data-report-month>—</h3>
                        <div class="report-preview-grid"><span>Total revenue collected<strong>₱<b
                                        data-report-total-revenue>0.00</b></strong></span><span>Maintenance costs<strong>₱<b
                                        data-report-maintenance-total>0.00</b></strong></span><span>Net revenue<strong>₱<b
                                        data-report-net-revenue>0.00</b></strong></span><span>Completed maintenance jobs<strong
                                    data-report-maintenance-count>0</strong></span><span>Billings issued<strong
                                    data-report-count>0</strong></span><span>Bills with payment this month<strong
                                    data-report-payments-received-count>0</strong></span><span>Paid to date on those bills<strong>₱<b
                                        data-report-payments-received-total>0.00</b></strong></span><span>Total billed<strong>₱<b
                                        data-report-billed>0.00</b></strong></span><span>Paid toward these bills<strong>₱<b
                                        data-report-paid>0.00</b></strong></span><span>Outstanding balance<strong>₱<b
                                        data-report-outstanding>0.00</b></strong></span><span>Collection rate<strong
                                    data-report-collection-rate>—</strong></span><span>Complaints reported<strong
                                    data-report-complaints-reported>0</strong></span><span>Complaints resolved<strong
                                    data-report-complaints-resolved>0</strong></span><span>Tenants added<strong
                                    data-report-tenants-added>0</strong></span><span>Became inactive<strong
                                    data-report-tenants-inactivated>0</strong></span></div>
                        <p class="report-preview-message" data-report-status-summary></p>
                        <p class="report-preview-message" data-report-charge-breakdown></p>
                        <div class="report-tenant-preview">
                            <h4>Revenue transactions recorded this month</h4>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Tenant / room</th>
                                            <th>Transaction</th>
                                            <th>Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody data-report-revenue-transactions></tbody>
                                </table>
                            </div>
                            <h4>Completed maintenance this month</h4>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Completed</th>
                                            <th>Work</th>
                                            <th>Tenant / room</th>
                                            <th>Actual cost</th>
                                        </tr>
                                    </thead>
                                    <tbody data-report-maintenance></tbody>
                                </table>
                            </div>
                            <h4>Bills with a payment recorded this month</h4>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Billing date</th>
                                            <th>Payment date</th>
                                            <th>Tenant / room</th>
                                            <th>Paid to date</th>
                                            <th>Balance</th>
                                        </tr>
                                    </thead>
                                    <tbody data-report-payments-received></tbody>
                                </table>
                            </div>
                            <h4>Added tenants</h4>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Room</th>
                                            <th>Email</th>
                                        </tr>
                                    </thead>
                                    <tbody data-report-added-tenants></tbody>
                                </table>
                            </div>
                            <h4>Tenants who became inactive</h4>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Room</th>
                                            <th>Email</th>
                                        </tr>
                                    </thead>
                                    <tbody data-report-inactive-tenants></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <p class="report-preview-message" data-report-message>Select a month to preview the report before
                        downloading.</p>
                </div>
                <div class="modal-footer"><button class="btn btn-light" type="button"
                        data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit"
                        data-report-download disabled><i class="bi bi-filetype-pdf me-2" aria-hidden="true"></i>Download
                        PDF</button></div>
            </form>
        </div>
    </div>
</div>
