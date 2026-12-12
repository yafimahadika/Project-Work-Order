(() => {
  let hasUnsubmittedChanges = false;
  document.querySelector('.password-toggle')?.addEventListener('click', (event) => {
    const input = document.getElementById('password');
    const button = event.currentTarget;
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    button.innerHTML = `<i class="bi bi-eye${isHidden ? '-slash' : ''}"></i>`;
    button.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
  });

  document.getElementById('menuToggle')?.addEventListener('click', () => {
    document.getElementById('sidebar')?.classList.toggle('open');
  });

  const sidebar = document.getElementById('sidebar');
  const sidebarToggle = document.getElementById('sidebarToggle');
  const applySidebarState = (collapsed) => {
    document.body.classList.toggle('sidebar-collapsed', collapsed);
    sidebarToggle?.setAttribute('aria-pressed', String(collapsed));
    const label = collapsed ? 'Buka menu samping' : 'Tutup menu samping';
    sidebarToggle?.setAttribute('aria-label', label);
    sidebarToggle?.setAttribute('title', label);
    sidebar?.querySelectorAll('.nav-item').forEach((item) => {
      const itemLabel = item.querySelector('span')?.textContent.trim();
      if (collapsed && itemLabel) item.setAttribute('title', itemLabel);
      else item.removeAttribute('title');
    });
    sidebar?.querySelector('.help-card')?.setAttribute('title', collapsed ? 'Butuh bantuan?' : '');
    sidebar?.querySelector('.profile-mini')?.setAttribute('title', collapsed ? 'Profil pengguna' : '');
    sidebar?.querySelector('.logout-button')?.setAttribute('title', collapsed ? 'Keluar' : '');
  };
  applySidebarState(localStorage.getItem('myrepublic-sidebar-collapsed') === 'true');
  sidebarToggle?.addEventListener('click', () => {
    const collapsed = !document.body.classList.contains('sidebar-collapsed');
    localStorage.setItem('myrepublic-sidebar-collapsed', String(collapsed));
    applySidebarState(collapsed);
  });

  const search = document.getElementById('globalSearch');
  const rows = [...document.querySelectorAll('#jobsBody tr')];
  let activeFilter = 'all';
  const filterRows = () => {
    const query = (search?.value || '').trim().toLocaleLowerCase('id');
    rows.forEach((row) => {
      const allowedStatuses = activeFilter.split(',');
      const matchesStatus = activeFilter === 'all' || allowedStatuses.includes(row.dataset.status);
      const matchesQuery = !query || row.textContent.toLocaleLowerCase('id').includes(query);
      row.hidden = !(matchesStatus && matchesQuery);
    });
  };
  search?.addEventListener('input', filterRows);
  document.querySelectorAll('.filter-tab').forEach((tab) => tab.addEventListener('click', () => {
    document.querySelector('.filter-tab.selected')?.classList.remove('selected');
    tab.classList.add('selected');
    activeFilter = tab.dataset.filter === 'all' ? 'all' : tab.dataset.filter;
    filterRows();
  }));


  const woModal = document.getElementById('woModal');
  const woForm = document.getElementById('woForm');
  const woMethod = document.getElementById('woMethod');
  const woFormContext = document.getElementById('woFormContext');
  const woFormId = document.getElementById('woFormId');
  const woCustomer = document.getElementById('woCustomer');
  const customerToggle = document.getElementById('addCustomerToggle');
  const customerToggleLabel = document.getElementById('quickCustomerToggle');
  const customerFields = document.getElementById('quickCustomerFields');
  const setCustomerMode = () => {
    if (!customerToggle || !customerFields) return;
    const adding = customerToggle.checked;
    customerFields.hidden = !adding;
    customerFields.querySelectorAll('input, textarea').forEach((field) => { field.disabled = !adding; });
    if (woCustomer) woCustomer.disabled = adding;
  };
  customerToggle?.addEventListener('change', setCustomerMode);

  const openWoModal = (mode, editButton = null, preserve = false) => {
    if (!woModal || !woForm) return;
    if (mode === 'create') {
      if (!preserve) woForm.reset();
      woForm.action = woForm.dataset.createUrl;
      if (woMethod) { woMethod.disabled = true; woMethod.value = ''; }
      if (woFormContext) woFormContext.value = 'create';
      if (woFormId) woFormId.value = '';
      if (customerToggleLabel) customerToggleLabel.hidden = false;
      if (customerToggle && !preserve) customerToggle.checked = woCustomer?.options.length <= 1;
      const title = document.getElementById('woModalTitle');
      const submit = document.getElementById('woSubmitButton');
      if (title) title.textContent = 'Buat Work Order';
      if (submit) submit.innerHTML = '<i class="bi bi-check2"></i> Simpan Work Order';
    } else if (editButton) {
      if (!preserve) {
        woForm.reset();
        const values = {
          woCustomer: editButton.dataset.customerId,
          woTechnician: editButton.dataset.technicianId,
          woTitle: editButton.dataset.title,
          woWorkType: editButton.dataset.workType,
          woDescription: editButton.dataset.description,
          woServiceAddress: editButton.dataset.serviceAddress,
          woPriority: editButton.dataset.priority,
          woScheduledAt: editButton.dataset.scheduledAt,
        };
        Object.entries(values).forEach(([id, value]) => {
          const field = document.getElementById(id);
          if (field) field.value = value || '';
        });
      }
      woForm.action = editButton.dataset.updateUrl;
      if (woMethod) { woMethod.disabled = false; woMethod.value = 'PUT'; }
      if (woFormContext) woFormContext.value = 'edit';
      if (woFormId) woFormId.value = editButton.dataset.workOrderId;
      if (customerToggleLabel) customerToggleLabel.hidden = true;
      if (customerToggle) customerToggle.checked = false;
      const title = document.getElementById('woModalTitle');
      const submit = document.getElementById('woSubmitButton');
      if (title) title.textContent = 'Edit Work Order';
      if (submit) submit.innerHTML = '<i class="bi bi-check2"></i> Simpan Perubahan';
    }

    setCustomerMode();
    woModal.hidden = false;
    requestAnimationFrame(() => woModal.classList.add('show'));
    document.body.classList.add('modal-open');
    woModal.querySelector('input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea')?.focus();
  };

  const closeWoModal = () => {
    if (!woModal) return;
    woModal.classList.remove('show');
    woModal.hidden = true;
    document.body.classList.remove('modal-open');
  };

  document.getElementById('createWoButton')?.addEventListener('click', () => openWoModal('create'));
  document.querySelectorAll('[data-edit-work-order]').forEach((button) => button.addEventListener('click', () => openWoModal('edit', button)));
  document.querySelectorAll('[data-close-modal]').forEach((button) => button.addEventListener('click', closeWoModal));
  woModal?.addEventListener('click', (event) => { if (event.target === woModal) closeWoModal(); });
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && woModal && !woModal.hidden) closeWoModal(); });

  if (woModal?.dataset.openModal) {
    const mode = woModal.dataset.openModal;
    const errorId = woModal.dataset.errorWorkOrder;
    const editButton = errorId ? [...document.querySelectorAll('[data-edit-work-order]')].find((button) => button.dataset.workOrderId === errorId) : null;
    if (mode === 'edit' && editButton) openWoModal('edit', editButton, true);
    else openWoModal('create', null, true);
  }

  const scheduleModal = document.getElementById('scheduleModal');
  const scheduleForm = document.getElementById('scheduleForm');
  const openScheduleModal = (button, preserve = false) => {
    if (!scheduleModal || !scheduleForm || !button) return;
    if (!preserve) {
      document.getElementById('scheduleDateTime').value = button.dataset.scheduledAt || '';
      document.getElementById('scheduleTechnician').value = button.dataset.technicianId || '';
    }
    scheduleForm.action = button.dataset.updateUrl;
    document.getElementById('scheduleWorkOrderId').value = button.dataset.workOrderId;
    document.getElementById('scheduleModalWorkOrder').textContent = `${button.dataset.woNumber} · ${button.dataset.title}`;
    scheduleModal.hidden = false;
    requestAnimationFrame(() => scheduleModal.classList.add('show'));
    document.body.classList.add('modal-open');
    document.getElementById('scheduleDateTime')?.focus();
  };
  const closeScheduleModal = () => {
    if (!scheduleModal) return;
    scheduleModal.classList.remove('show');
    scheduleModal.hidden = true;
    document.body.classList.remove('modal-open');
  };
  document.querySelectorAll('[data-edit-schedule]').forEach((button) => button.addEventListener('click', () => openScheduleModal(button)));
  document.querySelectorAll('[data-close-schedule-modal]').forEach((button) => button.addEventListener('click', closeScheduleModal));
  scheduleModal?.addEventListener('click', (event) => { if (event.target === scheduleModal) closeScheduleModal(); });
  if (scheduleModal?.dataset.openModal === 'edit') {
    const errorId = scheduleModal.dataset.errorWorkOrder;
    const editButton = [...document.querySelectorAll('[data-edit-schedule]')].find((button) => button.dataset.workOrderId === errorId);
    if (editButton) openScheduleModal(editButton, true);
  }
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && scheduleModal && !scheduleModal.hidden) closeScheduleModal(); });

  const opsModal = document.getElementById('opsModal');
  const opsForm = document.getElementById('opsForm');
  const setOpsMode = (button = null, preserve = false) => {
    if (!opsModal || !opsForm) return;
    if (!preserve) opsForm.reset();
    const isEdit = Boolean(button);
    document.getElementById('opsRecordId').value = isEdit ? button.dataset.recordId : '';
    document.getElementById('opsFormContext').value = isEdit ? 'edit' : 'create';
    document.getElementById('opsModalTitle').textContent = isEdit ? 'Edit Data' : 'Tambah Data';
    opsForm.querySelectorAll('[data-create-only]').forEach((wrapper) => {
      wrapper.hidden = isEdit;
      wrapper.querySelectorAll('input, select, textarea').forEach((field) => {
        field.disabled = isEdit;
        field.required = !isEdit && field.dataset.wasRequired === 'true';
      });
    });
    if (isEdit) {
      opsForm.querySelectorAll('[name]').forEach((field) => {
        if (field.name === '_token' || field.name === 'id') return;
        const value = button.getAttribute(`data-${field.name}`);
        if (value !== null && !field.disabled) field.value = value;
      });
    }
    opsModal.hidden = false;
    requestAnimationFrame(() => opsModal.classList.add('show'));
    document.body.classList.add('modal-open');
  };
  opsForm?.querySelectorAll('[required]').forEach((field) => { field.dataset.wasRequired = 'true'; });
  const closeOpsModal = () => {
    if (!opsModal) return;
    opsModal.classList.remove('show');
    opsModal.hidden = true;
    document.body.classList.remove('modal-open');
  };
  document.getElementById('openOpsModal')?.addEventListener('click', () => setOpsMode());
  document.querySelectorAll('[data-edit-ops]').forEach((button) => button.addEventListener('click', () => setOpsMode(button)));
  const opsPage = document.querySelector('.ops-page');
  if (opsPage?.dataset.openOpsModal) {
    const errorId = opsPage.dataset.errorOpsId;
    const editButton = errorId ? [...document.querySelectorAll('[data-edit-ops]')].find((button) => button.dataset.recordId === errorId) : null;
    setOpsMode(opsPage.dataset.openOpsModal === 'edit' ? editButton : null, true);
  }
  document.querySelectorAll('[data-close-ops]').forEach((button) => button.addEventListener('click', closeOpsModal));
  opsModal?.addEventListener('click', (event) => { if (event.target === opsModal) closeOpsModal(); });
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && opsModal && !opsModal.hidden) closeOpsModal(); });

  const technicianReportModal = document.getElementById('technicianReportModal');
  const technicianReportForm = document.getElementById('technicianReportForm');
  const technicianReportAttachments = document.getElementById('technicianReportAttachments');
  const technicianReportAttachmentHint = document.getElementById('technicianReportAttachmentHint');
  const reportDraftKey = (workOrderId) => `myrepublic:technician-report:${workOrderId}`;
  const reportDraftFields = ['work_summary', 'resolution', 'follow_up', 'duration_minutes'];
  const reportDraftInputs = () => reportDraftFields
    .map((name) => technicianReportForm?.elements.namedItem(name))
    .filter(Boolean);
  const saveTechnicianReportDraft = () => {
    const workOrderId = technicianReportForm?.elements.namedItem('work_order_id')?.value;
    if (!workOrderId) return;
    const draft = Object.fromEntries(reportDraftInputs().map((input) => [input.name, input.value]));
    try { sessionStorage.setItem(reportDraftKey(workOrderId), JSON.stringify(draft)); } catch (error) { console.warn('Draf laporan tidak dapat disimpan di browser.', error); }
  };
  if (technicianReportModal?.dataset.reportSuccess) {
    try { sessionStorage.removeItem(reportDraftKey(technicianReportModal.dataset.reportSuccess)); } catch (error) { console.warn('Draf laporan tidak dapat dibersihkan.', error); }
  }
  let reportDraftSaveTimer = null;
  technicianReportForm?.addEventListener('input', () => {
    window.clearTimeout(reportDraftSaveTimer);
    reportDraftSaveTimer = window.setTimeout(saveTechnicianReportDraft, 200);
  });
  technicianReportForm?.addEventListener('change', saveTechnicianReportDraft);
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'hidden') {
      window.clearTimeout(reportDraftSaveTimer);
      saveTechnicianReportDraft();
    }
  });
  window.addEventListener('pagehide', () => {
    window.clearTimeout(reportDraftSaveTimer);
    saveTechnicianReportDraft();
  });
  const updateTechnicianReportAttachmentHint = () => {
    if (!technicianReportAttachments || !technicianReportAttachmentHint) return 0;
    const files = [...technicianReportAttachments.files];
    const totalBytes = files.reduce((total, file) => total + file.size, 0);
    const totalMegabytes = (totalBytes / (1024 * 1024)).toFixed(2);
    const overLimit = files.length > 5 || files.some((file) => file.size > 5 * 1024 * 1024) || totalBytes > 10 * 1024 * 1024;
    technicianReportAttachmentHint.textContent = overLimit
      ? 'Lampiran maksimal 5 file, 5 MB per file, dan 10 MB total.'
      : files.length
        ? `${files.length} file dipilih (${totalMegabytes} MB dari batas total 10 MB).`
      : 'Pilih file pendukung. Ukuran total maksimal 10 MB.';
    technicianReportAttachmentHint.classList.toggle('field-error', overLimit);
    return overLimit;
  };
  technicianReportAttachments?.addEventListener('change', updateTechnicianReportAttachmentHint);
  const openTechnicianReport = (button, preserve = false) => {
    if (!technicianReportModal || !technicianReportForm || !button) return;
    if (!preserve) {
      technicianReportForm.reset();
      updateTechnicianReportAttachmentHint();
    }
    const reportUrl = button.getAttribute('data-report-url');
    const workOrderId = button.getAttribute('data-work-order-id');
    const workOrderNumber = button.getAttribute('data-wo-number');
    const workOrderTitle = button.getAttribute('data-title');
    if (!reportUrl || !workOrderId) {
      console.error('Tombol laporan teknisi tidak memiliki URL atau ID Work Order.');
      return;
    }
    technicianReportForm.action = reportUrl;
    document.getElementById('technicianReportWorkOrderId').value = workOrderId;
    const reportFieldsGrid = technicianReportForm.querySelector('.wo-form-grid');
    if (reportFieldsGrid) reportFieldsGrid.scrollTop = 0;
    technicianReportModal.querySelector('.wo-modal')?.scrollTo({ top: 0 });
    try {
      const savedDraft = JSON.parse(sessionStorage.getItem(reportDraftKey(workOrderId)) || 'null');
      if (savedDraft) {
        reportDraftInputs().forEach((input) => {
          if (typeof savedDraft[input.name] === 'string') input.value = savedDraft[input.name];
        });
        if (technicianReportAttachmentHint) technicianReportAttachmentHint.textContent = 'Draf laporan dipulihkan. Pilih ulang lampiran jika diperlukan.';
      }
    } catch (error) { console.warn('Draf laporan tidak dapat dipulihkan.', error); }
    document.getElementById('technicianReportWorkOrder').textContent = [workOrderNumber, workOrderTitle].filter(Boolean).join(' · ') || 'Work Order';
    technicianReportModal.hidden = false;
    hasUnsubmittedChanges = true;
    requestAnimationFrame(() => technicianReportModal.classList.add('show'));
    document.body.classList.add('modal-open');
    technicianReportModal.querySelector('textarea')?.focus();
  };
  const closeTechnicianReport = () => {
    if (!technicianReportModal) return;
    technicianReportModal.classList.remove('show');
    technicianReportModal.hidden = true;
    document.body.classList.remove('modal-open');
    hasUnsubmittedChanges = false;
  };
  document.querySelectorAll('button[data-open-report]').forEach((button) => button.addEventListener('click', () => openTechnicianReport(button)));
  technicianReportForm?.addEventListener('submit', (event) => {
    if (updateTechnicianReportAttachmentHint()) {
      event.preventDefault();
      technicianReportAttachmentHint?.focus?.();
      technicianReportAttachmentHint?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });
  document.querySelectorAll('[data-close-report]').forEach((button) => button.addEventListener('click', closeTechnicianReport));
  technicianReportModal?.addEventListener('click', (event) => { if (event.target === technicianReportModal) closeTechnicianReport(); });
  if (technicianReportModal?.dataset.openReport) {
    const errorId = technicianReportModal.dataset.errorWorkOrder;
    const button = [...document.querySelectorAll('button[data-open-report]')].find((item) => item.getAttribute('data-work-order-id') === errorId);
    if (button) openTechnicianReport(button, true);
  }
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && technicianReportModal && !technicianReportModal.hidden) closeTechnicianReport(); });

  const cancelWorkOrderModal = document.getElementById('cancelWorkOrderModal');
  const cancelWorkOrderForm = document.getElementById('cancelWorkOrderForm');
  const closeCancelWorkOrder = () => {
    if (!cancelWorkOrderModal) return;
    cancelWorkOrderModal.classList.remove('show');
    cancelWorkOrderModal.hidden = true;
    document.body.classList.remove('modal-open');
  };
  document.querySelectorAll('[data-cancel-work-order]').forEach((button) => button.addEventListener('click', () => {
    if (!cancelWorkOrderModal || !cancelWorkOrderForm) return;
    cancelWorkOrderForm.reset();
    cancelWorkOrderForm.action = button.dataset.cancelUrl;
    document.getElementById('cancelWorkOrderNumber').textContent = button.dataset.woNumber;
    cancelWorkOrderModal.hidden = false;
    requestAnimationFrame(() => cancelWorkOrderModal.classList.add('show'));
    document.body.classList.add('modal-open');
    cancelWorkOrderModal.querySelector('textarea')?.focus();
  }));
  document.querySelectorAll('[data-close-cancel-wo]').forEach((button) => button.addEventListener('click', closeCancelWorkOrder));
  cancelWorkOrderModal?.addEventListener('click', (event) => { if (event.target === cancelWorkOrderModal) closeCancelWorkOrder(); });
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && cancelWorkOrderModal && !cancelWorkOrderModal.hidden) closeCancelWorkOrder(); });

  const notificationToggle = document.getElementById('notificationToggle');
  const notificationPanel = document.getElementById('notificationPanel');
  notificationToggle?.addEventListener('click', () => {
    if (!notificationPanel) return;
    notificationPanel.hidden = !notificationPanel.hidden;
    notificationToggle.setAttribute('aria-expanded', String(!notificationPanel.hidden));
  });
  document.addEventListener('click', (event) => {
    if (notificationPanel && !notificationPanel.hidden && !event.target.closest('#notificationCenter')) {
      notificationPanel.hidden = true;
      notificationToggle?.setAttribute('aria-expanded', 'false');
    }
  });

  const userModal = document.getElementById('userModal');
  const userForm = document.getElementById('userForm');
  const userRole = document.getElementById('userRole');
  const refreshServiceAreaRequirement = () => {
    const serviceArea = document.getElementById('userServiceArea');
    const needsArea = userRole?.selectedOptions[0]?.dataset.roleName === 'technician';
    document.getElementById('userServiceAreaField')?.toggleAttribute('hidden', !needsArea);
    if (serviceArea) {
      serviceArea.required = needsArea;
      serviceArea.disabled = !needsArea;
    }
  };
  const setUserModalMode = (button = null, preserve = false) => {
    if (!userModal || !userForm) return;
    if (!preserve) userForm.reset();
    const editing = Boolean(button);
    const fields = {
      userName: button?.dataset.userName,
      userEmail: button?.dataset.userEmail,
      userPhone: button?.dataset.userPhone,
      userRoleLabel: button?.dataset.userRole,
      userActive: button?.dataset.userActive,
    };
    if (editing && !preserve) Object.entries(fields).forEach(([id, value]) => { const field = document.getElementById(id); if (field) field.value = value || ''; });
    document.getElementById('userModalTitle').textContent = editing ? 'Edit Akun' : 'Buat Akun';
    document.getElementById('userModalRoleNote').textContent = editing ? 'Role akun tidak dapat diubah setelah dibuat.' : 'Pilih role sesuai tugas pengguna.';
    document.getElementById('userContext').value = editing ? 'edit' : 'create';
    document.getElementById('userId').value = editing ? button.dataset.userId : '';
    document.getElementById('userRoleCreateField').hidden = editing;
    document.getElementById('userRoleEditField').hidden = !editing;
    document.getElementById('userMethod').disabled = !editing;
    document.getElementById('userMethod').value = editing ? 'PUT' : '';
    userForm.action = editing ? button.dataset.updateUrl : userForm.dataset.createUrl;
    userForm.querySelectorAll('[data-user-create-only]').forEach((wrapper) => {
      wrapper.hidden = editing;
      wrapper.querySelectorAll('input').forEach((field) => { field.disabled = editing; field.required = !editing; });
    });
    userForm.querySelectorAll('[data-user-edit-only]').forEach((wrapper) => {
      wrapper.hidden = !editing;
      wrapper.querySelectorAll('input, select').forEach((field) => { field.disabled = !editing; });
    });
    userRole.disabled = editing;
    refreshServiceAreaRequirement();
    userModal.hidden = false;
    requestAnimationFrame(() => userModal.classList.add('show'));
    document.body.classList.add('modal-open');
  };
  const closeUserModal = () => {
    if (!userModal) return;
    userModal.classList.remove('show');
    userModal.hidden = true;
    document.body.classList.remove('modal-open');
  };
  userRole?.addEventListener('change', refreshServiceAreaRequirement);
  document.getElementById('createUserButton')?.addEventListener('click', () => setUserModalMode());
  document.querySelectorAll('[data-edit-user]').forEach((button) => button.addEventListener('click', () => setUserModalMode(button)));
  document.querySelectorAll('[data-close-user-modal]').forEach((button) => button.addEventListener('click', closeUserModal));
  userModal?.addEventListener('click', (event) => { if (event.target === userModal) closeUserModal(); });
  if (userModal?.dataset.openUserModal) {
    const id = userModal.dataset.errorUserId;
    const button = [...document.querySelectorAll('[data-edit-user]')].find((item) => item.dataset.userId === id);
    setUserModalMode(userModal.dataset.openUserModal === 'edit' ? button : null, true);
  }
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && userModal && !userModal.hidden) closeUserModal(); });

  const liveRefreshConfig = document.getElementById('liveRefreshConfig');
  const liveUpdateBanner = document.getElementById('liveUpdateBanner');
  const liveUpdateReload = document.getElementById('liveUpdateReload');
  let liveVersion = null;
  document.addEventListener('input', (event) => { if (event.target.closest('form')) hasUnsubmittedChanges = true; });
  document.addEventListener('change', (event) => { if (event.target.closest('form')) hasUnsubmittedChanges = true; });
  document.addEventListener('submit', () => { hasUnsubmittedChanges = false; });
  liveUpdateReload?.addEventListener('click', () => window.location.reload());
  const pollLiveVersion = async () => {
    if (!liveRefreshConfig) return;
    try {
      const response = await fetch(liveRefreshConfig.dataset.versionUrl, { headers: { Accept: 'application/json' }, cache: 'no-store', credentials: 'same-origin' });
      if (!response.ok) return;
      const data = await response.json();
      if (liveVersion === null) { liveVersion = data.version; return; }
      if (data.version === liveVersion) return;
      liveVersion = data.version;
      const modalIsOpen = [...document.querySelectorAll('.wo-modal-backdrop')].some((modal) => !modal.hidden);
      if (hasUnsubmittedChanges || modalIsOpen) {
        if (liveUpdateBanner) liveUpdateBanner.hidden = false;
        return;
      }
      window.location.reload();
    } catch (error) {
      // A temporary connection failure should not interrupt an active form.
    }
  };
  pollLiveVersion();
  window.setInterval(pollLiveVersion, 30000);
})();
