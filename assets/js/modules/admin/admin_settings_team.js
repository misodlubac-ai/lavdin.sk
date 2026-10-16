(function () {
    "use strict";

    function initTeamLogic() {
        if (!document.querySelector('.settings-main-container')) return;

        // 1. Direct DOM bindings: Cleaned up on every SPA navigation
        if (window._adminTeamAbortController) window._adminTeamAbortController.abort();
        window._adminTeamAbortController = new AbortController();
        const { signal } = window._adminTeamAbortController;

        const btnAddEmployeeToggle = document.getElementById('btnAddEmployeeToggle');
        const collapseAddEmployee = document.getElementById('collapseAddEmployee');
        const employeeFormTitle = document.getElementById('employeeFormTitle');
        const btnSubmitEmployee = document.getElementById('btnSubmitEmployee');
        const btnCancelEmployee = document.getElementById('btnCancelEmployee');
        const employeeIdField = document.getElementById('employee_id_field');
        const passwordWrap = document.getElementById('password_wrap');
        const createAccessCheck = document.getElementById('create_access_check');
        const empImageFileInput = document.getElementById('emp_image_file');
        const empImagePreview = document.getElementById('emp_image_preview');

        // UPDATE 2 [TEAM-PHOTO-001]: client preview mirrors the existing server MIME/5 MB limits; server validation remains authoritative.
        if (empImageFileInput) {
            empImageFileInput.addEventListener('change', () => {
                const file = empImageFileInput.files && empImageFileInput.files[0];
                if (!file) {
                    if (empImagePreview) empImagePreview.classList.add('d-none');
                    return;
                }
                const allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                if (!allowed.includes(file.type) || file.size > 5 * 1024 * 1024) {
                    window.alert('Fotografia musí byť JPEG, PNG, WebP alebo GIF a mať najviac 5 MB.');
                    empImageFileInput.value = '';
                    if (empImagePreview) empImagePreview.classList.add('d-none');
                    return;
                }
                if (empImagePreview) {
                    const reader = new FileReader();
                    reader.onload = (event) => {
                        empImagePreview.src = String(event.target?.result || '');
                        empImagePreview.classList.remove('d-none');
                    };
                    reader.readAsDataURL(file);
                }
            }, { signal });
        }

        if (btnAddEmployeeToggle && collapseAddEmployee && typeof bootstrap !== 'undefined' && bootstrap.Collapse) {
            const collapseInstance = new bootstrap.Collapse(collapseAddEmployee, {
                toggle: false
            });
            btnAddEmployeeToggle.addEventListener('click', (e) => {
                if (employeeIdField) employeeIdField.value = '';
                if (employeeFormTitle) employeeFormTitle.innerText = 'Pridať nového zamestnanca';
                if (btnSubmitEmployee) btnSubmitEmployee.name = 'Employee::add';
                ['emp_firstname', 'emp_lastname', 'emp_email', 'emp_phone', 'emp_position', 'emp_description'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el) el.value = '';
                });
                // UPDATE 2 [TEAM-PHOTO-001]: reset both the new upload and the persisted-photo reference when creating an employee.
                const empImageFile = document.getElementById('emp_image_file');
                const empImageExisting = document.getElementById('emp_image_existing');
                const empImageCurrentWrap = document.getElementById('emp_image_current_wrap');
                const empImagePreviewReset = document.getElementById('emp_image_preview');
                if (empImageFile) empImageFile.value = '';
                if (empImageExisting) empImageExisting.value = '';
                if (empImageCurrentWrap) empImageCurrentWrap.classList.add('d-none');
                if (empImagePreviewReset) empImagePreviewReset.classList.add('d-none');
                document.querySelectorAll('.emp-service-checkbox').forEach(cb => cb.checked = false);
            }, { signal });
            
            collapseAddEmployee.addEventListener('show.bs.collapse', () => {
                btnAddEmployeeToggle.classList.replace('btn-primary', 'btn-danger');
                const span = btnAddEmployeeToggle.querySelector('span');
                if (span) span.textContent = 'Zavrieť';
                const icon = btnAddEmployeeToggle.querySelector('i');
                if (icon) icon.classList.replace('fa-plus', 'fa-times');
            }, { signal });
            collapseAddEmployee.addEventListener('hide.bs.collapse', () => {
                btnAddEmployeeToggle.classList.replace('btn-danger', 'btn-primary');
                const span = btnAddEmployeeToggle.querySelector('span');
                if (span) span.textContent = 'Pridať zamestnanca';
                const icon = btnAddEmployeeToggle.querySelector('i');
                if (icon) icon.classList.replace('fa-times', 'fa-plus');
            }, { signal });
        }

        if (btnCancelEmployee && collapseAddEmployee) {
            btnCancelEmployee.addEventListener('click', () => {
                if (typeof bootstrap !== 'undefined' && bootstrap.Collapse) {
                    bootstrap.Collapse.getOrCreateInstance(collapseAddEmployee).hide();
                }
            }, { signal });
        }

        if (createAccessCheck && passwordWrap) {
            createAccessCheck.addEventListener('change', function () {
                passwordWrap.style.display = this.checked ? 'block' : 'none';
            }, { signal });
        }

        // 2. Global Delegated Bindings: Bound exactly once
        if (!window._adminTeamGlobalBound) {
            window._adminTeamGlobalBound = true;
            
            document.addEventListener('click', function(e) {
                const btn = e.target.closest('.btn-edit-employee');
                if (btn) {
                    e.stopPropagation();
                    const empIdField = document.getElementById('employee_id_field');
                    const empFormTitle = document.getElementById('employeeFormTitle');
                    const submitEmp = document.getElementById('btnSubmitEmployee');
                    const collapseEmp = document.getElementById('collapseAddEmployee');
                    
                    if (empIdField) empIdField.value = btn.dataset.id;
                    if (empFormTitle) empFormTitle.innerText = 'Upraviť zamestnanca: ' + btn.dataset.firstname;
                    if (submitEmp) submitEmp.name = 'Employee::edit';

                    const mapping = {
                        'emp_firstname': 'firstname',
                        'emp_lastname': 'lastname',
                        'emp_email': 'email',
                        'emp_phone': 'phone',
                        'emp_position': 'position',
                        'emp_description': 'description'
                    };

                    for (const [id, dataKey] of Object.entries(mapping)) {
                        const el = document.getElementById(id);
                        if (el) el.value = btn.dataset[dataKey] || '';
                    }

                    // UPDATE 2 [TEAM-PHOTO-001]: editing without a replacement file must preserve the current stored image.
                    const empImageFile = document.getElementById('emp_image_file');
                    const empImageExisting = document.getElementById('emp_image_existing');
                    const empImageCurrentWrap = document.getElementById('emp_image_current_wrap');
                    const empImageCurrentName = document.getElementById('emp_image_current_name');
                    if (empImageFile) empImageFile.value = '';
                    const empImagePreviewEdit = document.getElementById('emp_image_preview');
                    if (empImagePreviewEdit) empImagePreviewEdit.classList.add('d-none');
                    if (empImageExisting) empImageExisting.value = btn.dataset.image || '';
                    if (empImageCurrentName) empImageCurrentName.textContent = btn.dataset.image || '—';
                    if (empImageCurrentWrap) empImageCurrentWrap.classList.toggle('d-none', !btn.dataset.image);

                    const activeCheck = document.getElementById('emp_is_active');
                    if (activeCheck) activeCheck.checked = btn.dataset.is_active == 1;

                    try {
                        const svcIds = JSON.parse(btn.dataset.services || '[]');
                        document.querySelectorAll('.emp-service-checkbox').forEach(cb => {
                            cb.checked = svcIds.includes(parseInt(cb.value));
                        });
                    } catch (err) { }

                    if (collapseEmp && typeof bootstrap !== 'undefined' && bootstrap.Collapse) {
                        bootstrap.Collapse.getOrCreateInstance(collapseEmp).show();
                        collapseEmp.scrollIntoView({ behavior: 'smooth' });
                    }
                }
            });

            // Avatar Upload
            document.addEventListener('click', function(e) {
                const wrap = e.target.closest('#adminAvatarWrap');
                if (wrap) {
                    const avatarInput = document.getElementById('adminAvatarFileInput');
                    if (avatarInput) avatarInput.click();
                }
            });

            document.addEventListener('change', function(e) {
                if (e.target.id === 'adminAvatarFileInput') {
                    if (e.target.files && e.target.files[0]) {
                        const reader = new FileReader();
                        reader.onload = function (evt) {
                            const img = document.getElementById('adminAvatarImg');
                            const initials = document.getElementById('adminAvatarInitials');
                            if (img) {
                                img.src = evt.target.result;
                                img.style.display = 'block';
                            }
                            if (initials) initials.style.display = 'none';
                        }
                        reader.readAsDataURL(e.target.files[0]);
                    }
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTeamLogic);
    } else {
        initTeamLogic();
    }
    window.addEventListener('lavdin:pageLoaded', initTeamLogic);
})();

/*
LAVDIN UPDATE 1+2 — ARCHÍV PÔVODNÉHO KÓDU (NEAKTÍVNY)
Zdroj: pôvodný Archive.zip.
Účel: zachovať presný odstránený/nahradený kód spolu s dôvodom zmeny pre ručné rozhodnutie programátora.
Aktívny kód sa nachádza vyššie v súbore; tento archív je NEAKTÍVNY a nesmie sa automaticky obnovovať.
Pri návrate starého kódu treba najprv odstrániť alebo zosúladiť aktuálnu náhradu, aby nevznikla duplicitná logika.

--- OLD-CODE HUNK 001 | REPLACED | Archive.zip lines 29-29 ---
DÔVOD / ROZHODNUTIE: UPDATE 2 [TEAM-PHOTO-001]: reset both the new upload and the persisted-photo reference when creating an employee.
AKTUÁLNA NÁHRADA / MIESTO: finálne riadky 57-57.
KEDY UVAŽOVAŤ O VRÁTENÍ: iba ak programátor po runtime/regresnom teste potvrdí, že nové správanie je nesprávne alebo že pôvodná logika je stále požadovaná. Nevracať automaticky.
----- BEGIN ORIGINAL CODE -----
                ['emp_firstname', 'emp_lastname', 'emp_email', 'emp_phone', 'emp_position', 'emp_description', 'emp_image'].forEach(id => {
----- END ORIGINAL CODE -----

--- OLD-CODE HUNK 002 | REPLACED | Archive.zip lines 89-90 ---
DÔVOD / ROZHODNUTIE: UPDATE 2 [TEAM-PHOTO-001]: editing without a replacement file must preserve the current stored image.
AKTUÁLNA NÁHRADA / MIESTO: finálne riadky 126-126.
KEDY UVAŽOVAŤ O VRÁTENÍ: iba ak programátor po runtime/regresnom teste potvrdí, že nové správanie je nesprávne alebo že pôvodná logika je stále požadovaná. Nevracať automaticky.
----- BEGIN ORIGINAL CODE -----
                        'emp_description': 'description',
                        'emp_image': 'image'
----- END ORIGINAL CODE -----

*/
