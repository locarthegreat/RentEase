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
    const getDashboardViews = () => document.querySelectorAll('[data-dashboard-view]');
    const addTenantAction = document.querySelector('[data-add-tenant-action]');
    const addAdminAction = document.querySelector('[data-add-admin-action]');
    const trendCharts = document.querySelectorAll('[data-trend-chart]');
    const occupancyCharts = document.querySelectorAll('[data-occupancy-chart]');
    const reportMonth = document.getElementById('report_month');
    const reportForm = document.getElementById('revenueReportForm');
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
            const maximumAdvance = Math.min(advanceCredit, balance);
            advanceAmountInput.max = maximumAdvance.toFixed(2);
            if (useAdvanceInput?.checked && (!advanceAmountInput.value || Number(advanceAmountInput.value) === 0)) {
                advanceAmountInput.value = maximumAdvance.toFixed(2);
            }
        }

        if (cashAmountInput) {
            const balance = Number(selectedBilling?.dataset.balance || 0);
            cashAmountInput.max = balance > 0 ? String(balance) : '';
        }

        const advanceToUse = useAdvanceInput?.checked
            ? Math.min(Number(advanceAmountInput?.value || 0), advanceCredit, Number(selectedBilling?.dataset.balance || 0))
            : 0;
        const advanceHelp = document.getElementById('cash_advance_help');
        if (advanceHelp) {
            advanceHelp.textContent = advanceCredit > 0
                ? `Available advance credit: ${formatCurrency(advanceCredit)}. Cash is optional if the advance only covers part of the balance.`
                : 'This tenant has no available advance credit.';
        }
        if (cashAmountInput) {
            const remainingCashBalance = Math.max(0, Number(selectedBilling?.dataset.balance || 0) - advanceToUse);
            cashAmountInput.max = remainingCashBalance.toFixed(2);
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
    const availableAdvanceCredit = Number(advanceAmountInput?.max || 0);
    let onlineAmountWasEdited = Number(onlineAmountInput?.value || 0) > 0;

    const updateAdvancePaymentFields = () => {
        if (!payBillingSelect || !onlineAmountInput) {
            return;
        }

        const billingBalance = Number(payBillingSelect.selectedOptions[0]?.dataset.balance || 0);
        const useAdvance = Boolean(useAdvanceCheckbox?.checked);
        const cappedAdvance = Math.min(availableAdvanceCredit, billingBalance);

        if (advanceAmountInput) {
            advanceAmountInput.disabled = !useAdvance;
            advanceAmountInput.max = cappedAdvance.toFixed(2);

            const requestedAdvance = Number(advanceAmountInput.value || 0);
            if (useAdvance && (requestedAdvance === 0 || requestedAdvance > cappedAdvance)) {
                advanceAmountInput.value = cappedAdvance.toFixed(2);
            }
        }

        const advanceToUse = useAdvance ? Math.min(Number(advanceAmountInput?.value || 0), cappedAdvance) : 0;
        const remainingBalance = Math.max(0, billingBalance - advanceToUse);
        onlineAmountInput.max = remainingBalance.toFixed(2);
        onlineAmountInput.min = remainingBalance > 0 ? (advanceToUse > 0 ? '0.01' : '1') : '0';
        onlineAmountInput.readOnly = remainingBalance === 0;

        if (remainingBalance === 0) {
            onlineAmountInput.value = '';
        } else if (
            !onlineAmountWasEdited
            || !Number(onlineAmountInput.value)
            || Number(onlineAmountInput.value) > remainingBalance
        ) {
            onlineAmountInput.value = remainingBalance.toFixed(2);
        }
    };

    const refreshSuggestedOnlineAmount = () => {
        onlineAmountWasEdited = false;
        updateAdvancePaymentFields();
    };

    payBillingSelect?.addEventListener('change', refreshSuggestedOnlineAmount);
    useAdvanceCheckbox?.addEventListener('change', refreshSuggestedOnlineAmount);
    advanceAmountInput?.addEventListener('input', refreshSuggestedOnlineAmount);
    onlineAmountInput?.addEventListener('input', () => {
        onlineAmountWasEdited = true;
    });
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

    let inquirySearchTimer;
    let inquiryRequestController = null;

    const loadInquiries = async (url) => {
        inquiryRequestController?.abort();
        inquiryRequestController = new AbortController();
        const inquirySection = document.querySelector('[data-dashboard-view="inquiries"]');
        inquirySection?.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, {
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: inquiryRequestController.signal,
            });

            if (!response.ok) {
                throw new Error('Unable to filter inquiries.');
            }

            const documentHtml = await response.text();
            const nextDocument = new DOMParser().parseFromString(documentHtml, 'text/html');
            const nextSection = nextDocument.querySelector('[data-dashboard-view="inquiries"]');
            const currentSection = document.querySelector('[data-dashboard-view="inquiries"]');

            if (nextSection && currentSection) {
                nextSection.hidden = currentSection.hidden;
                const nextModals = [...nextDocument.querySelectorAll('.inquiry-detail-modal')];
                document.querySelectorAll('.inquiry-detail-modal').forEach((modal) => modal.remove());
                currentSection.replaceWith(nextSection);
                nextModals.forEach((modal) => document.body.append(modal));
                setupInquiryFilterListeners();
            }

            const browserUrl = new URL(url, window.location.origin);
            browserUrl.hash = window.location.hash || 'inquiries';
            window.history.replaceState({}, '', `${browserUrl.pathname}${browserUrl.search}${browserUrl.hash}`);
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error(error);
            }
        } finally {
            document.querySelector('[data-dashboard-view="inquiries"]')?.removeAttribute('aria-busy');
        }
    };

    function setupInquiryFilterListeners() {
        const inquiryFilterForm = document.querySelector('.inquiry-filter-form');
        const inquirySearchInput = inquiryFilterForm?.querySelector('[name="inquiry_search"]');
        if (!inquiryFilterForm) {
            return;
        }

        inquiryFilterForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const inquiryUrl = new URL(inquiryFilterForm.action, window.location.origin);
            inquiryUrl.search = new URLSearchParams(new FormData(inquiryFilterForm)).toString();
            inquiryUrl.hash = 'inquiries';
            loadInquiries(inquiryUrl);
        });

        inquiryFilterForm.querySelectorAll('select').forEach((select) => {
            select.addEventListener('change', () => inquiryFilterForm.requestSubmit());
        });

        inquirySearchInput?.addEventListener('input', () => {
            window.clearTimeout(inquirySearchTimer);
            inquirySearchTimer = window.setTimeout(() => inquiryFilterForm.requestSubmit(), 300);
        });
    }

    setupInquiryFilterListeners();

    document.addEventListener('click', (event) => {
        const paginationLink = event.target.closest('.inquiry-pagination a');
        if (!paginationLink) {
            return;
        }

        event.preventDefault();
        loadInquiries(paginationLink.href);
    });
    document.querySelectorAll('[data-table-search], [data-list-search]').forEach((input) => {
        if (input.id === 'maintenanceSearch') {
            return;
        }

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
    const maintenanceSearch = document.getElementById('maintenanceSearch');
    const maintenanceStatusFilter = document.getElementById('maintenanceStatusFilter');
    const maintenanceRows = [...document.querySelectorAll('#maintenance-table [data-search-row]')];
    const maintenanceEmpty = document.querySelector('[data-maintenance-empty]');

    const filterMaintenance = () => {
        const query = maintenanceSearch?.value.trim().toLocaleLowerCase() || '';
        const status = maintenanceStatusFilter?.value || '';
        let visibleRows = 0;

        maintenanceRows.forEach((row) => {
            const matchesQuery = !query || (row.dataset.searchValue || '').includes(query);
            const matchesStatus = !status || row.dataset.maintenanceStatus === status;
            const matches = matchesQuery && matchesStatus;
            row.hidden = !matches;
            visibleRows += Number(matches);
        });

        if (maintenanceEmpty) {
            maintenanceEmpty.hidden = visibleRows > 0 || maintenanceRows.length === 0;
        }
    };

    maintenanceSearch?.addEventListener('input', filterMaintenance);
    maintenanceStatusFilter?.addEventListener('change', filterMaintenance);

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

    const paymentHistoryStatusFilter = document.getElementById('paymentHistoryStatusFilter');
    const paymentHistoryRows = [...document.querySelectorAll('#tenant-payment-history-list [data-payment-history-status]')];
    const paymentHistoryEmpty = document.querySelector('[data-payment-history-empty]');

    const filterPaymentHistory = () => {
        const status = paymentHistoryStatusFilter?.value || '';
        let visibleRows = 0;

        paymentHistoryRows.forEach((row) => {
            const matches = !status || row.dataset.paymentHistoryStatus === status;
            row.hidden = !matches;
            visibleRows += Number(matches);
        });

        if (paymentHistoryEmpty) {
            paymentHistoryEmpty.hidden = visibleRows > 0 || paymentHistoryRows.length === 0;
        }
    };

    paymentHistoryStatusFilter?.addEventListener('change', filterPaymentHistory);

    const billingTenant = document.querySelector('.billing-modal [data-billing-tenant]');
    const billingPeriod = document.querySelector('.billing-modal [data-billing-period]');
    const billingEligibility = document.querySelector('.billing-modal [data-billing-eligibility]');

    const updateBillingTenants = () => {
        if (!billingTenant) {
            return;
        }

        let eligibleCount = 0;
        let dueMonthCount = 0;

        [...billingTenant.options].slice(1).forEach((option) => {
            const pendingBillingDates = JSON.parse(option.dataset.pendingBillingDates || '[]');
            const hasPendingMonths = pendingBillingDates.length > 0;
            option.hidden = !hasPendingMonths;
            option.disabled = !hasPendingMonths;
            eligibleCount += Number(hasPendingMonths);
            dueMonthCount += pendingBillingDates.length;
        });

        if (billingTenant.selectedOptions[0]?.disabled) {
            billingTenant.value = '';
        }

        const selectedOption = billingTenant.selectedOptions[0];
        const pendingBillingDates = selectedOption?.value
            ? JSON.parse(selectedOption.dataset.pendingBillingDates || '[]')
            : [];
        const previousBillingDate = billingPeriod?.value || (
            billingTenant.value === billingPeriod?.dataset.oldBillingTenant
                ? billingPeriod.dataset.oldBillingDate
                : ''
        );

        if (billingPeriod) {
            const placeholder = new Option(
                selectedOption?.value ? 'Choose a billing month...' : 'Choose a tenant first...',
                '',
            );
            billingPeriod.replaceChildren(placeholder);

            pendingBillingDates.forEach((date) => {
                const dueDate = new Date(`${date}T00:00:00`);
                const month = new Intl.DateTimeFormat('en-PH', {
                    month: 'long',
                    year: 'numeric',
                }).format(dueDate);
                const dueDateLabel = new Intl.DateTimeFormat('en-PH', {
                    month: 'short',
                    day: 'numeric',
                    year: 'numeric',
                }).format(dueDate);
                const option = new Option(`${month} · Due ${dueDateLabel}`, date);
                option.dataset.monthLabel = month;
                billingPeriod.add(option);
            });

            billingPeriod.disabled = !selectedOption?.value || pendingBillingDates.length === 0;
            if (pendingBillingDates.includes(previousBillingDate)) {
                billingPeriod.value = previousBillingDate;
            }
        }

        if (!billingEligibility) {
            return;
        }

        if (selectedOption?.value && billingPeriod?.value) {
            const month = billingPeriod.selectedOptions[0]?.dataset.monthLabel || '';
            billingEligibility.textContent = `${month} bill selected for ${selectedOption.textContent.replace(/\s+/g, ' ').trim()}. Additional charges apply only to this month.`;
        } else if (selectedOption?.value) {
            billingEligibility.textContent = `${pendingBillingDates.length} billing month${pendingBillingDates.length === 1 ? '' : 's'} available. Choose the month to bill.`;
        } else if (eligibleCount > 0) {
            billingEligibility.textContent = `${eligibleCount} active tenant${eligibleCount === 1 ? '' : 's'} have ${dueMonthCount} unbilled month${dueMonthCount === 1 ? '' : 's'}. Select a tenant and billing month.`;
        } else {
            billingEligibility.textContent = 'There are no outstanding monthly bills for active tenants.';
        }
    };

    billingTenant?.addEventListener('change', updateBillingTenants);
    billingPeriod?.addEventListener('change', updateBillingTenants);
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
                title: 'Creating billing statements…',
                text: 'Please wait while we create the selected billing month and email the tenant.',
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

    if (!dashboardLinks.length || !getDashboardViews().length) {
        return;
    }

    const showDashboardView = (target) => {
        document.body.dataset.dashboardCurrentView = target;
        const tenantBillingPayFab = document.querySelector('.tenant-billing-pay-fab');
        if (tenantBillingPayFab) {
            tenantBillingPayFab.hidden = target !== 'billing';
        }

        getDashboardViews().forEach((view) => {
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
        if (!reportMonth?.value || !reportForm || !reportPreview || !reportMessage || !reportDownload) return;

        reportDownload.disabled = true;
        reportPreview.hidden = true;
        reportMessage.textContent = 'Loading report preview…';

        const previewUrl = new URL(reportForm.dataset.previewUrl, window.location.origin);
        previewUrl.searchParams.set('month', reportMonth.value);

        let response;
        try {
            response = await fetch(previewUrl, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
        } catch (error) {
            console.error('Revenue report preview request failed.', error);
            reportMessage.textContent = 'Unable to reach the report preview service. Check your connection and try again.';
            return;
        }

        if (!response.ok) {
            console.error(`Revenue report preview returned HTTP ${response.status}.`);
            reportMessage.textContent = `Unable to load the report preview (HTTP ${response.status}). Please try again.`;
            return;
        }

        try {
            const report = await response.json();
            if (!report || typeof report.month !== 'string' || !Array.isArray(report.revenue_transactions)
                || !Array.isArray(report.maintenance_details)) {
                throw new Error('The report preview response is missing required data.');
            }
            document.querySelector('[data-report-month]').textContent = report.month;
            document.querySelector('[data-report-count]').textContent = report.billing_count;
            document.querySelector('[data-report-total-revenue]').textContent = report.total_revenue;
            document.querySelector('[data-report-maintenance-total]').textContent = report.maintenance_total;
            document.querySelector('[data-report-net-revenue]').textContent = report.net_revenue;
            document.querySelector('[data-report-maintenance-count]').textContent = report.maintenance_count;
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
            const revenueTransactionsBody = document.querySelector('[data-report-revenue-transactions]');
            revenueTransactionsBody.replaceChildren();
            if (!report.revenue_transactions.length) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.colSpan = 4;
                cell.textContent = 'No revenue transactions were recorded this month.';
                row.append(cell);
                revenueTransactionsBody.append(row);
            } else {
                report.revenue_transactions.forEach((transaction) => {
                    const row = document.createElement('tr');
                    [
                        transaction.transaction_date,
                        `${transaction.tenant_name}${transaction.room_number ? ` · Room ${transaction.room_number}` : ''}`,
                        transaction.message || 'Payment recorded.',
                        `₱${transaction.amount}`,
                    ].forEach((value) => {
                        const cell = document.createElement('td');
                        cell.textContent = value;
                        row.append(cell);
                    });
                    revenueTransactionsBody.append(row);
                });
            }
            const maintenanceBody = document.querySelector('[data-report-maintenance]');
            maintenanceBody.replaceChildren();
            if (!report.maintenance_details.length) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.colSpan = 4;
                cell.textContent = 'No completed maintenance this month.';
                row.append(cell);
                maintenanceBody.append(row);
            } else {
                report.maintenance_details.forEach((item) => {
                    const row = document.createElement('tr');
                    [
                        item.completed_date,
                        item.description,
                        `${item.tenant_name}${item.room_number ? ` · Room ${item.room_number}` : ''}`,
                        `₱${item.actual_cost}`,
                    ].forEach((value) => {
                        const cell = document.createElement('td');
                        cell.textContent = value;
                        row.append(cell);
                    });
                    maintenanceBody.append(row);
                });
            }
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
        } catch (error) {
            console.error('Unable to render revenue report preview.', error);
            reportMessage.textContent = 'The report preview response was invalid. Please refresh the page and try again.';
        }
    };

    reportMonth?.addEventListener('change', loadReportPreview);
    document.getElementById('revenueReportModal')?.addEventListener('shown.bs.modal', loadReportPreview);

    const paymentStatusCheck = document.querySelector('[data-payment-status-check]');

    if (paymentStatusCheck) {
        const checkUrl = paymentStatusCheck.dataset.url;
        const csrfToken = paymentStatusCheck.dataset.csrfToken;
        const deadline = Date.now() + 90000;

        const showPendingNotice = () => {
            window.Swal?.fire({
                icon: 'info',
                title: 'Payment is still processing',
                text: 'PayMongo has not confirmed this payment yet. Your billing will update after confirmation; check its status before trying again.',
            });
        };

        const checkPaymentStatus = async () => {
            if (Date.now() >= deadline) {
                showPendingNotice();

                return;
            }

            try {
                const response = await fetch(checkUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });
                const result = await response.json();

                if (!response.ok && response.status !== 202) {
                    throw new Error(`Payment status request failed with HTTP ${response.status}.`);
                }

                if (result.status === 'paid') {
                    const details = [
                        result.reference_number ? `Reference number: ${result.reference_number}` : '',
                        result.receipt_email ? `Receipt email: ${result.receipt_email}` : '',
                    ].filter(Boolean).join('\n');

                    window.Swal?.fire({
                        icon: 'success',
                        title: 'Payment confirmed',
                        text: details || 'Your billing has been updated.',
                    }).then(() => window.location.reload());

                    return;
                }

                if (result.status === 'failed') {
                    window.Swal?.fire({
                        icon: 'error',
                        title: 'Payment failed',
                        text: 'PayMongo could not complete this transaction. Please try again or choose another payment method.',
                    }).then(() => window.location.reload());

                    return;
                }

                if (result.status === 'cancelled') {
                    window.Swal?.fire({
                        icon: 'warning',
                        title: 'Checkout cancelled',
                        text: 'The PayMongo checkout was cancelled or expired. No online payment was recorded.',
                    }).then(() => window.location.reload());

                    return;
                }

                window.setTimeout(checkPaymentStatus, 3000);
            } catch (error) {
                console.error('Unable to check PayMongo payment status.', error);

                if (Date.now() >= deadline) {
                    showPendingNotice();

                    return;
                }

                window.setTimeout(checkPaymentStatus, 5000);
            }
        };

        checkPaymentStatus();
    }
});
