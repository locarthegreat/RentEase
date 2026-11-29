import './app.js';

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.modal-photo-upload').forEach((upload) => {
        const input = upload.querySelector('.modal-photo-upload-input');
        const preview = upload.querySelector('.modal-photo-upload-preview');

        if (!input || !preview) {
            return;
        }

        const initialPreview = [...preview.childNodes].map((node) => node.cloneNode(true));
        let previewUrl = null;

        input.addEventListener('change', () => {
            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }

            const file = input.files?.[0];

            if (!file || !file.type.startsWith('image/')) {
                preview.replaceChildren(...initialPreview.map((node) => node.cloneNode(true)));

                return;
            }

            previewUrl = URL.createObjectURL(file);

            const image = document.createElement('img');
            image.src = previewUrl;
            image.alt = '';
            preview.replaceChildren(image);
        });
    });

    const sidebar = document.querySelector('[data-sidebar-toggle]');
    const sidebarPanel = document.querySelector('[data-dashboard-sidebar]');
    const sidebarBackdrop = document.querySelector('[data-sidebar-backdrop]');
    const ownerPanel = sidebarPanel?.hasAttribute('data-owner-panel') ?? false;
    const closeSidebar = () => {
        if (!sidebar || !sidebarPanel) {
            return;
        }

        sidebarPanel.classList.remove('is-open');
        sidebarBackdrop?.classList.remove('is-visible');
        sidebar.setAttribute('aria-expanded', 'false');
    };

    if (sidebar && sidebarPanel) {
        sidebar.addEventListener('click', () => {
            const isOpen = sidebarPanel.classList.toggle('is-open');
            sidebarBackdrop?.classList.toggle('is-visible', isOpen);
            sidebar.setAttribute('aria-expanded', String(isOpen));
        });
        sidebarPanel.querySelector('[data-sidebar-close]')?.addEventListener('click', closeSidebar);

        sidebarBackdrop?.addEventListener('click', closeSidebar);

        if (ownerPanel) {
            const mobileSidebar = window.matchMedia('(max-width: 900px)');
            const syncOwnerSidebar = () => {
                if (mobileSidebar.matches) {
                    sidebarPanel.classList.remove('is-expanded', 'is-collapsed');

                    return;
                }

                sidebarPanel.classList.remove('is-open');
                sidebarBackdrop?.classList.remove('is-visible');
                sidebarPanel.classList.add('is-expanded');
                sidebarPanel.classList.remove('is-collapsed');
                sidebar.setAttribute('aria-expanded', 'false');
            };

            syncOwnerSidebar();
            mobileSidebar.addEventListener('change', syncOwnerSidebar);
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeSidebar();
                }
            });
        } else {
            const railSidebar = window.matchMedia('(min-width: 701px)');
            const wideSidebar = window.matchMedia('(min-width: 1025px)');
            const sidebarNav = sidebarPanel.querySelector('.sidebar-nav');
            let savedSidebarScrollTop = sidebarNav?.scrollTop ?? 0;
            const restoreSidebarNavPosition = () => {
                if (!sidebarNav) return;

                sidebarNav.scrollTop = savedSidebarScrollTop;

                const activeLink = sidebarNav.querySelector('.sidebar-link.active');
                if (activeLink) {
                    const navBounds = sidebarNav.getBoundingClientRect();
                    const linkBounds = activeLink.getBoundingClientRect();

                    if (linkBounds.top < navBounds.top) {
                        sidebarNav.scrollTop -= navBounds.top - linkBounds.top;
                    } else if (linkBounds.bottom > navBounds.bottom) {
                        sidebarNav.scrollTop += linkBounds.bottom - navBounds.bottom;
                    }
                }

                savedSidebarScrollTop = sidebarNav.scrollTop;
            };
            const setSidebarState = (expanded) => {
                if (!expanded && sidebarNav) {
                    savedSidebarScrollTop = sidebarNav.scrollTop;
                }

                sidebarPanel.classList.toggle('is-expanded', expanded);
                sidebarPanel.classList.toggle('is-collapsed', !expanded);

                if (expanded && sidebarNav) {
                    window.requestAnimationFrame(() => {
                        if (sidebarPanel.classList.contains('is-expanded')) {
                            restoreSidebarNavPosition();
                        }
                    });
                }
            };
            const syncSidebarState = () => {
                if (! railSidebar.matches) {
                    sidebarPanel.classList.remove('is-expanded', 'is-collapsed');

                    return;
                }

                setSidebarState(wideSidebar.matches || sidebarPanel.matches(':hover'));
            };

            syncSidebarState();
            railSidebar.addEventListener('change', syncSidebarState);
            wideSidebar.addEventListener('change', syncSidebarState);

            window.requestAnimationFrame(() => window.requestAnimationFrame(() => {
                sidebarPanel.dataset.sidebarReady = 'true';
            }));

            sidebarPanel.addEventListener('mouseenter', () => {
                if (! railSidebar.matches) return;

                setSidebarState(true);
            });
            sidebarPanel.addEventListener('mouseleave', () => {
                if (! railSidebar.matches) return;

                setSidebarState(false);
            });
            sidebarPanel.addEventListener('touchstart', () => {
                if (! railSidebar.matches) return;

                setSidebarState(true);
            }, { passive: true });
        }
    }

    const dashboardLinks = document.querySelectorAll('[data-dashboard-target]');
    const dashboardViews = document.querySelectorAll('[data-dashboard-view]');
    const upcomingBillingDialog = document.getElementById('upcomingBillingDialog');
    document.querySelector('[data-upcoming-billing-trigger]')?.addEventListener('click', () => {
        upcomingBillingDialog?.showModal();
    });
    upcomingBillingDialog?.querySelector('[data-upcoming-billing-close]')?.addEventListener('click', () => {
        upcomingBillingDialog.close();
    });
    const addTenantAction = document.querySelector('[data-add-tenant-action]');
    const addAdminAction = document.querySelector('[data-add-admin-action]');
    const trendCharts = document.querySelectorAll('[data-trend-chart]');
    const occupancyCharts = document.querySelectorAll('[data-occupancy-chart]');
    const reportMonth = document.getElementById('report_month');
    const reportPreview = document.querySelector('[data-report-preview]');
    const reportMessage = document.querySelector('[data-report-message]');
    const reportDownload = document.querySelector('[data-report-download]');
    const cashBillingSelect = document.getElementById('cash_billing_id');
    const cashBillingFields = {
        tenant: document.getElementById('cash_billing_tenant'),
        room: document.getElementById('cash_billing_room'),
        date: document.getElementById('cash_billing_date'),
        total: document.getElementById('cash_billing_total'),
        paid: document.getElementById('cash_billing_paid'),
        balance: document.getElementById('cash_billing_balance'),
    };

    const updateCashBillingDetails = () => {
        if (!cashBillingSelect) {
            return;
        }

        const selectedBilling = cashBillingSelect.selectedOptions[0];
        const formatCurrency = (amount) => `₱${Number(amount || 0).toLocaleString('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })}`;

        cashBillingFields.tenant.value = selectedBilling?.dataset.tenant || 'Select a billing';
        cashBillingFields.room.value = selectedBilling?.dataset.room || '—';
        cashBillingFields.date.value = selectedBilling?.dataset.date || '—';
        cashBillingFields.total.value = formatCurrency(selectedBilling?.dataset.total);
        cashBillingFields.paid.value = formatCurrency(selectedBilling?.dataset.paid);
        cashBillingFields.balance.value = formatCurrency(selectedBilling?.dataset.balance);

        const cashAmountInput = document.getElementById('cash_amount');
        const advanceAmountInput = document.getElementById('cash_advance_amount');
        const useAdvanceInput = document.getElementById('use_cash_advance_payment');
        const advanceCredit = Number(selectedBilling?.dataset.advance || 0);

        if (advanceAmountInput) {
            const balance = Number(selectedBilling?.dataset.balance || 0);
            advanceAmountInput.max = String(Math.min(advanceCredit, balance));
            if (useAdvanceInput?.checked && (!advanceAmountInput.value || Number(advanceAmountInput.value) === 0)) {
                advanceAmountInput.value = String(Math.min(advanceCredit, balance));
            }
        }

        if (cashAmountInput) {
            const balance = Number(selectedBilling?.dataset.balance || 0);
            cashAmountInput.max = balance > 0 ? String(balance) : '';
        }

        const advanceToUse = useAdvanceInput?.checked
            ? Math.min(Number(advanceAmountInput?.value || 0), advanceCredit, Number(selectedBilling?.dataset.balance || 0))
            : 0;
        if (cashAmountInput) {
            const remainingCashBalance = Math.max(0, Number(selectedBilling?.dataset.balance || 0) - advanceToUse);
            cashAmountInput.max = String(remainingCashBalance);
            cashAmountInput.readOnly = remainingCashBalance === 0;
            if (remainingCashBalance === 0) {
                cashAmountInput.value = '';
            }
        }
    };

    const useCashAdvanceInput = document.getElementById('use_cash_advance_payment');
    const cashAdvanceAmountInput = document.getElementById('cash_advance_amount');
    useCashAdvanceInput?.addEventListener('change', () => {
        if (cashAdvanceAmountInput) {
            cashAdvanceAmountInput.disabled = !useCashAdvanceInput.checked;
        }
        updateCashBillingDetails();
    });
    cashAdvanceAmountInput?.addEventListener('input', updateCashBillingDetails);

    cashBillingSelect?.addEventListener('change', updateCashBillingDetails);
    document.getElementById('cashPaymentModal')?.addEventListener('shown.bs.modal', updateCashBillingDetails);

    const payBillModal = document.getElementById('payBillModal');
    const payBillingSelect = document.getElementById('billing_id');
    const useAdvanceCheckbox = document.getElementById('use_advance_payment');
    const advanceAmountInput = document.getElementById('advance_amount');
    const onlineAmountInput = document.getElementById('amount');

    const updateAdvancePaymentFields = () => {
        if (!payBillingSelect || !onlineAmountInput) {
            return;
        }

        const billingBalance = Number(payBillingSelect.selectedOptions[0]?.dataset.balance || 0);
        const advanceCredit = Number(advanceAmountInput?.max || 0);
        const useAdvance = Boolean(useAdvanceCheckbox?.checked);

        if (advanceAmountInput) {
            advanceAmountInput.disabled = !useAdvance;
            const cappedAdvance = Math.min(advanceCredit, billingBalance);
            advanceAmountInput.max = String(cappedAdvance);

            if (useAdvance && (!advanceAmountInput.value || Number(advanceAmountInput.value) === 0)) {
                advanceAmountInput.value = String(cappedAdvance);
            }
        }

        const advanceToUse = useAdvance ? Math.min(Number(advanceAmountInput?.value || 0), advanceCredit, billingBalance) : 0;
        const remainingBalance = Math.max(0, billingBalance - advanceToUse);
        onlineAmountInput.max = remainingBalance > 0 ? String(remainingBalance) : '0';
        onlineAmountInput.min = remainingBalance > 0 ? '1' : '0';
        onlineAmountInput.readOnly = remainingBalance === 0;

        if (remainingBalance === 0) {
            onlineAmountInput.value = '';
        }
    };

    payBillingSelect?.addEventListener('change', updateAdvancePaymentFields);
    useAdvanceCheckbox?.addEventListener('change', updateAdvancePaymentFields);
    advanceAmountInput?.addEventListener('input', updateAdvancePaymentFields);
    payBillModal?.addEventListener('shown.bs.modal', updateAdvancePaymentFields);
    document.querySelectorAll('[data-confirm-invitation-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            window.Swal?.fire({
            icon: 'question',
            title: 'Send tenant invitation?',
            text: 'An 8-digit registration code and a link valid for 24 hours will be sent to this inquiry email.',
            showCancelButton: true,
            confirmButtonColor: '#176b52',
            cancelButtonColor: '#718078',
            confirmButtonText: 'Yes, send email',
            cancelButtonText: 'Cancel',
            }).then((result) => {
                if (!result.isConfirmed) return;

                const notesSource = document.getElementById(form.dataset.notesSource);
                const notesInput = form.querySelector('[name="admin_notes"]');
                if (notesInput && notesSource) {
                    notesInput.value = notesSource.value;
                }

                const submitButton = document.querySelector(`[form="${form.id}"]`);
                submitButton?.setAttribute('disabled', 'disabled');
                window.Swal?.fire({
                    title: 'Sending invitation…',
                    text: 'Please wait while the invitation email is sent.',
                    allowEscapeKey: false,
                    allowOutsideClick: false,
                    didOpen: () => window.Swal.showLoading(),
                });
                form.submit();
            });
        });
    });

    const inquiryFilterForm = document.querySelector('.inquiry-filter-form');
    let inquirySearchTimer;
    inquiryFilterForm?.addEventListener('submit', () => {
        const inquiryUrl = new URL(inquiryFilterForm.action, window.location.origin);
        inquiryUrl.hash = 'inquiries';
        inquiryFilterForm.action = inquiryUrl.toString();
    });
    inquiryFilterForm?.querySelectorAll('select').forEach((select) => {
        select.addEventListener('change', () => inquiryFilterForm.submit());
    });
    document.querySelectorAll('[data-table-search], [data-list-search]').forEach((input) => {
        const searchableContainer = document.getElementById(input.dataset.tableSearch || input.dataset.listSearch);
        const emptyState = searchableContainer?.parentElement.querySelector('[data-search-empty]');

        input.addEventListener('input', () => {
            const query = input.value.trim().toLocaleLowerCase();
            const rows = [...(searchableContainer?.querySelectorAll('[data-search-row]') || [])];
            let visibleRows = 0;

            rows.forEach((row) => {
                const matches = !query || row.dataset.searchValue.includes(query);
                row.hidden = !matches;
                visibleRows += Number(matches);
            });

            if (emptyState) {
                emptyState.hidden = visibleRows > 0 || rows.length === 0;
            }
        });
    });

    const paidHistorySearch = document.getElementById('paidHistorySearch');
    const paidHistoryMonth = document.getElementById('paidHistoryMonth');
    const paidHistoryRows = [...document.querySelectorAll('#paid-billing-history-table [data-search-row]')];
    const paidHistoryEmpty = document.querySelector('[data-paid-history-empty]');

    const filterPaidHistory = () => {
        const query = paidHistorySearch?.value.trim().toLocaleLowerCase() || '';
        const month = paidHistoryMonth?.value || '';
        let visibleRows = 0;

        paidHistoryRows.forEach((row) => {
            const matchesQuery = !query || (row.dataset.searchValue || '').includes(query);
            const matchesMonth = !month || (row.dataset.transactionMonth || '').startsWith(month);
            const matches = matchesQuery && matchesMonth;
            row.hidden = !matches;
            visibleRows += Number(matches);
        });

        if (paidHistoryEmpty) {
            paidHistoryEmpty.hidden = visibleRows > 0;
        }
    };

    paidHistorySearch?.addEventListener('input', filterPaidHistory);
    paidHistoryMonth?.addEventListener('change', filterPaidHistory);

    const billingDate = document.querySelector('.billing-modal [data-billing-date]');
    const billingTenant = document.querySelector('.billing-modal [data-billing-tenant]');
    const billingEligibility = document.querySelector('.billing-modal [data-billing-eligibility]');

    const updateBillingTenants = () => {
        if (!billingDate || !billingTenant) {
            return;
        }

        const selectedMonth = billingDate.value.slice(0, 7);
        let eligibleCount = 0;
        let billedCount = 0;

        [...billingTenant.options].slice(1).forEach((option) => {
            const billedMonths = JSON.parse(option.dataset.billedMonths || '[]');
            const hasBillingForMonth = billedMonths.includes(selectedMonth);
            option.hidden = hasBillingForMonth;
            option.disabled = hasBillingForMonth;
            eligibleCount += Number(!hasBillingForMonth);
            billedCount += Number(hasBillingForMonth);
        });

        if (billingTenant.selectedOptions[0]?.disabled) {
            billingTenant.value = '';
        }

        if (billingEligibility) {
            billingEligibility.textContent = eligibleCount
                ? `${eligibleCount} active tenant${eligibleCount === 1 ? '' : 's'} can be billed this month.`
                : 'There are no active tenants to bill.';
        }

        if (billingEligibility && billedCount > 0 && eligibleCount === 0) {
            billingEligibility.textContent = 'All active tenants already have a billing for this month.';
        }
    };

    billingDate?.addEventListener('change', updateBillingTenants);
    updateBillingTenants();

    document.querySelectorAll('[data-billing-form]').forEach((form) => {
        form.addEventListener('submit', () => {
            if (!form.checkValidity()) {
                return;
            }

            const submitButton = form.querySelector('[type="submit"]');
            if (submitButton) {
                submitButton.disabled = true;
            }

            window.Swal?.fire({
                title: 'Sending billing email…',
                text: 'Please wait while we notify the tenant and create the billing record.',
                allowEscapeKey: false,
                allowOutsideClick: false,
                didOpen: () => window.Swal.showLoading(),
            });
        });
    });

    document.querySelectorAll('[data-tenant-gender]').forEach((genderSelect) => {
        const tenantForm = genderSelect.closest('form');
        const roomSelect = tenantForm?.querySelector('[data-tenant-room]');
        const roomPlaceholder = roomSelect?.querySelector('[data-tenant-room-placeholder]');

        if (!roomSelect || !roomPlaceholder) {
            return;
        }

        const roomOptions = [...roomSelect.options].filter((option) => option.value !== '');
        const selectedRoomId = roomSelect.dataset.selectedRoom;
        const filterRooms = () => {
            const selectedGender = genderSelect.value.toLowerCase();
            let visibleRooms = 0;

            roomOptions.forEach((option) => {
                const roomGender = option.dataset.roomGender || '';
                const matchesGender = roomGender === selectedGender || roomGender === '';
                const isVisible = selectedGender !== '' && matchesGender;
                option.hidden = !isVisible;
                option.disabled = !isVisible;

                if (isVisible) {
                    visibleRooms++;
                }

                if (!isVisible && option.selected) {
                    roomSelect.value = '';
                }
            });

            const selectedRoom = roomOptions.find((option) => option.value === selectedRoomId);

            if (selectedRoom && !selectedRoom.disabled && !roomSelect.value) {
                roomSelect.value = selectedRoomId;
            }

            roomPlaceholder.textContent = selectedGender === ''
                ? 'Choose your gender first...'
                : visibleRooms > 0 ? 'Choose an available room...' : 'No available rooms for this gender.';
        };

        genderSelect.addEventListener('change', filterRooms);
        filterRooms();
    });

    const animateTrendCharts = () => {
        trendCharts.forEach((chart) => {
            chart.classList.remove('is-animated');
            void chart.offsetWidth;
            chart.classList.add('is-animated');
        });

        occupancyCharts.forEach((chart) => {
            chart.classList.remove('is-animated');
            void chart.offsetWidth;
            chart.classList.add('is-animated');
        });
    };

    if (!dashboardLinks.length || !dashboardViews.length) {
        return;
    }

    const showDashboardView = (target) => {
        dashboardViews.forEach((view) => {
            view.hidden = view.dataset.dashboardView !== target;
        });

        dashboardLinks.forEach((link) => {
            const isCurrent = link.dataset.dashboardTarget === target;
            link.classList.toggle('active', isCurrent);

            if (link.tagName === 'A') {
                if (isCurrent) {
                    link.setAttribute('aria-current', 'page');
                } else {
                    link.removeAttribute('aria-current');
                }
            }
        });

        if (addTenantAction) {
            addTenantAction.hidden = target !== 'tenants';
        }

        if (addAdminAction) {
            addAdminAction.hidden = target !== 'admin-accounts';
        }

        if (target === 'overview') {
            animateTrendCharts();
        }

        window.history.replaceState(null, '', `#${target}`);
    };

    dashboardLinks.forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            showDashboardView(link.dataset.dashboardTarget);

            if (window.innerWidth <= (ownerPanel ? 900 : 700)) {
                closeSidebar();
            }
        });
    });

    const initialView = window.location.hash.replace('#', '') || 'overview';
    const validationView = document.body.dataset.validationView;
    const viewToShow = validationView || initialView;
    showDashboardView([...dashboardLinks].some((link) => link.dataset.dashboardTarget === viewToShow) ? viewToShow : 'overview');

    const validationModal = document.body.dataset.validationModal;
    if (validationModal && window.bootstrap) {
        const modalElement = document.getElementById(validationModal);
        if (modalElement) {
            window.bootstrap.Modal.getOrCreateInstance(modalElement).show();
        }
    }

    const loadReportPreview = async () => {
        if (!reportMonth?.value || !reportPreview || !reportMessage || !reportDownload) return;

        reportDownload.disabled = true;
        reportPreview.hidden = true;
        reportMessage.textContent = 'Loading report preview…';

        try {
            const response = await fetch(`/admin/revenue-report/preview?month=${encodeURIComponent(reportMonth.value)}`, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Unable to load report preview.');
            const report = await response.json();
            document.querySelector('[data-report-month]').textContent = report.month;
            document.querySelector('[data-report-count]').textContent = report.billing_count;
            document.querySelector('[data-report-payments-received-count]').textContent = report.payments_received_count;
            document.querySelector('[data-report-payments-received-total]').textContent = report.payments_received_paid_to_date;
            document.querySelector('[data-report-billed]').textContent = report.billed_total;
            document.querySelector('[data-report-paid]').textContent = report.paid_total;
            document.querySelector('[data-report-outstanding]').textContent = report.outstanding_total;
            document.querySelector('[data-report-collection-rate]').textContent = report.collection_rate === null ? '—' : `${report.collection_rate}%`;
            document.querySelector('[data-report-complaints-reported]').textContent = report.complaints_reported;
            document.querySelector('[data-report-complaints-resolved]').textContent = report.complaints_resolved;
            document.querySelector('[data-report-tenants-added]').textContent = report.tenants_added;
            document.querySelector('[data-report-tenants-inactivated]').textContent = report.tenants_inactivated;
            document.querySelector('[data-report-status-summary]').textContent = `Billing status: ${Object.values(report.billing_statuses).map((status) => `${status.label} ${status.count}`).join(' · ')}`;
            document.querySelector('[data-report-charge-breakdown]').textContent = `Charges: Rent ₱${report.charge_totals.rent} · Water ₱${report.charge_totals.water} · Electricity ₱${report.charge_totals.electricity} · Other ₱${report.charge_totals.other}`;
            const renderTenantRows = (selector, tenants, emptyMessage) => {
                const body = document.querySelector(selector);
                body.replaceChildren();
                if (!tenants.length) {
                    const row = document.createElement('tr');
                    const cell = document.createElement('td');
                    cell.colSpan = 3;
                    cell.textContent = emptyMessage;
                    row.append(cell);
                    body.append(row);
                    return;
                }
                tenants.forEach((tenant) => {
                    const row = document.createElement('tr');
                    [tenant.tenant_name, tenant.room_number ? `Room ${tenant.room_number}` : '—', tenant.tenant_email].forEach((value) => {
                        const cell = document.createElement('td');
                        cell.textContent = value;
                        row.append(cell);
                    });
                    body.append(row);
                });
            };
            const paymentBody = document.querySelector('[data-report-payments-received]');
            paymentBody.replaceChildren();
            if (!report.payments_received_details.length) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.colSpan = 5;
                cell.textContent = 'No bills had a payment recorded this month.';
                row.append(cell);
                paymentBody.append(row);
            } else {
                report.payments_received_details.forEach((payment) => {
                    const row = document.createElement('tr');
                    [
                        payment.billing_date,
                        payment.payment_date,
                        `${payment.tenant_name}${payment.room_number ? ` · Room ${payment.room_number}` : ''}`,
                        `₱${payment.amount_paid}`,
                        `₱${payment.balance_due}`,
                    ].forEach((value) => {
                        const cell = document.createElement('td');
                        cell.textContent = value;
                        row.append(cell);
                    });
                    paymentBody.append(row);
                });
            }
            renderTenantRows('[data-report-added-tenants]', report.added_tenant_details, 'No tenants added this month.');
            renderTenantRows('[data-report-inactive-tenants]', report.inactivated_tenant_details, 'No tenants became inactive this month.');
            reportPreview.hidden = false;
            reportMessage.textContent = 'Preview ready. Download creates your PDF report.';
            reportDownload.disabled = false;
        } catch {
            reportMessage.textContent = 'Unable to load the report preview. Please try again.';
        }
    };

    reportMonth?.addEventListener('change', loadReportPreview);
    document.getElementById('revenueReportModal')?.addEventListener('shown.bs.modal', loadReportPreview);
});
