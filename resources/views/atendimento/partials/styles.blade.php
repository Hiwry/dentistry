<style>
/* ==========================================================================
   Dentistry - Clinical Attendance Screen Modern Redesign (Pixel-Perfect)
   ========================================================================== */

.care-page {
    display: grid;
    gap: 14px;
    animation: fadeIn 0.3s ease-out;
    width: 100%;
    max-width: 100%;
    padding-bottom: 90px;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(4px); }
    to { opacity: 1; transform: translateY(0); }
}

/* ==========================================================================
   Top Header Override / Navigation Trail
   ========================================================================== */
.care-top-trail {
    display: flex;
    align-items: center;
    gap: 12px;
}

.care-back-btn {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #475569;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    transition: all 0.15s ease;
}

.care-back-btn:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
    color: #0f172a;
}

.care-breadcrumb {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.92rem;
    font-weight: 700;
}

.care-breadcrumb a {
    color: #64748b;
    text-decoration: none;
    transition: color 0.15s ease;
}

.care-breadcrumb a:hover {
    color: #0d9488;
}

.care-breadcrumb .crumb-sep {
    color: #cbd5e1;
    font-weight: 400;
}

.care-breadcrumb .crumb-current {
    color: #0f172a;
}

/* ==========================================================================
   1. Attendance Summary Bar (Horizontal Compact Banner)
   ========================================================================== */
.care-summary-bar {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 12px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
}

.summary-bar-left {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
    flex-wrap: wrap;
}

.patient-avatar-badge {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: #e0f2fe;
    color: #0284c7;
    font-size: 1.05rem;
    font-weight: 800;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    letter-spacing: -0.02em;
}

.summary-details-wrap {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
}

.summary-patient-name {
    font-size: 1.22rem;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.02em;
    line-height: 1.2;
}

.summary-meta-row {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.82rem;
    color: #64748b;
    flex-wrap: wrap;
}

.summary-meta-item {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.summary-meta-item i {
    color: #94a3b8;
    font-size: 0.78rem;
}

.meta-divider {
    color: #cbd5e1;
    font-size: 0.7rem;
}

.status-tag {
    display: inline-flex;
    align-items: center;
    padding: 2px 9px;
    border-radius: 6px;
    font-size: 0.75rem;
    font-weight: 700;
}

.status-tag.scheduled,
.status-tag.agendada {
    background: #fef3c7;
    color: #b45309;
}

.status-tag.live,
.status-tag.em_atendimento {
    background: #dcfce7;
    color: #15803d;
}

.status-tag.confirmed,
.status-tag.confirmada {
    background: #dbeafe;
    color: #1d4ed8;
}

.status-tag.finished,
.status-tag.realizada,
.status-tag.finalizado {
    background: #f1f5f9;
    color: #475569;
}

.alert-incomplete-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 9px;
    border-radius: 6px;
    background: #fffbeb;
    border: 1px solid #fef3c7;
    color: #d97706;
    font-size: 0.75rem;
    font-weight: 700;
}

.summary-bar-right {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
    position: relative;
}

.btn-whatsapp-action {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 38px;
    padding: 0 14px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a;
    font-size: 0.84rem;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.15s ease;
}

.btn-whatsapp-action:hover {
    background: #f8fafc;
    border-color: #94a3b8;
}

.btn-whatsapp-action i {
    color: #16a34a;
    font-size: 0.95rem;
}

.btn-more-actions {
    width: 38px;
    height: 38px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #475569;
    font-size: 1rem;
    display: grid;
    place-items: center;
    cursor: pointer;
    transition: all 0.15s ease;
}

.btn-more-actions:hover {
    background: #f8fafc;
    border-color: #94a3b8;
    color: #0f172a;
}

.dropdown-actions-menu {
    position: absolute;
    right: 0;
    top: calc(100% + 6px);
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.1);
    min-width: 200px;
    padding: 6px 0;
    z-index: 60;
    display: none;
}

.dropdown-actions-menu.active {
    display: block;
}

.dropdown-actions-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 14px;
    color: #334155;
    font-size: 0.82rem;
    font-weight: 600;
    text-decoration: none;
    background: transparent;
    border: none;
    width: 100%;
    text-align: left;
    cursor: pointer;
    transition: background 0.12s ease;
}

.dropdown-actions-item:hover {
    background: #f8fafc;
    color: #0f172a;
}

.dropdown-actions-item.is-danger {
    color: #dc2626;
}

.dropdown-actions-item.is-danger:hover {
    background: #fef2f2;
}

/* ==========================================================================
   2. Clinical Steps Navigation Bar
   ========================================================================== */
.care-steps-nav {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 3px 14px;
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 14px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
    overflow-x: auto;
    scrollbar-width: thin;
    min-height: 48px;
}

.step-tab-btn {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 11px 8px;
    font-size: 0.86rem;
    font-weight: 600;
    color: #64748b;
    background: transparent;
    border: none;
    cursor: pointer;
    white-space: nowrap;
    transition: all 0.15s ease;
}

.step-tab-btn:hover {
    color: #0f172a;
}

.step-tab-btn.active {
    color: #0d9488;
    font-weight: 700;
}

.step-tab-btn.active::after {
    content: '';
    position: absolute;
    bottom: -3px;
    left: 4px;
    right: 4px;
    height: 2.5px;
    background: #0d9488;
    border-radius: 999px;
}

.step-dot-completed {
    width: 17px;
    height: 17px;
    border-radius: 50%;
    background: #ccfbf1;
    color: #0d9488;
    font-size: 0.62rem;
    display: grid;
    place-items: center;
    font-weight: bold;
}

.step-dot-gray {
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: #cbd5e1;
    display: inline-block;
    margin-left: 2px;
}

.step-dot-pending {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #f59e0b;
    display: inline-block;
    margin-left: 2px;
}

.step-tab-more-wrap {
    position: relative;
    margin-left: auto;
}

.step-tab-more-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #475569;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
}

.step-tab-more-btn:hover {
    background: #f8fafc;
    color: #0f172a;
}

.step-more-dropdown {
    position: absolute;
    right: 0;
    top: calc(100% + 5px);
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.1);
    min-width: 165px;
    padding: 6px 0;
    z-index: 50;
    display: none;
}

.step-more-dropdown.active {
    display: block;
}

.step-more-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 14px;
    color: #334155;
    font-size: 0.82rem;
    font-weight: 600;
    background: transparent;
    border: none;
    width: 100%;
    text-align: left;
    cursor: pointer;
    transition: background 0.12s ease;
}

.step-more-item:hover,
.step-more-item.active {
    background: #f0fdfa;
    color: #0d9488;
    font-weight: 700;
}

/* ==========================================================================
   3. Main 2-Column Grid (Wide Form / ~310px Sidebar)
   ========================================================================== */
.care-main-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 310px;
    gap: 14px;
    align-items: start;
    width: 100%;
}

.care-form-column {
    display: grid;
    gap: 14px;
    min-width: 0;
}

.care-today-column {
    display: grid;
    gap: 14px;
    min-width: 0;
}

/* ==========================================================================
   4. Patient Data Card (Tab Paciente)
   ========================================================================== */
.care-patient-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 22px 26px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
}

.patient-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 22px;
}

.patient-card-title {
    font-size: 1.05rem;
    font-weight: 700;
    color: #0f172a;
    letter-spacing: -0.01em;
}

.btn-edit-patient-action {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #0d9488;
    font-size: 0.85rem;
    font-weight: 600;
    background: transparent;
    border: none;
    cursor: pointer;
    transition: opacity 0.15s ease;
}

.btn-edit-patient-action:hover {
    opacity: 0.8;
}

.patient-grid-fields {
    display: grid;
    grid-template-columns: 1fr 1fr;
    row-gap: 24px;
    column-gap: 36px;
}

.patient-field-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
}

.patient-field-icon {
    color: #94a3b8;
    font-size: 1.1rem;
    width: 20px;
    text-align: center;
    margin-top: 1px;
    flex-shrink: 0;
}

.patient-field-content {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
}

.patient-field-label {
    font-size: 0.78rem;
    font-weight: 500;
    color: #64748b;
}

.patient-field-value {
    font-size: 0.94rem;
    font-weight: 700;
    color: #0f172a;
    word-break: break-word;
}

.patient-obs-section {
    grid-column: 1 / -1;
    margin-top: 6px;
    padding-top: 18px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    align-items: flex-start;
    gap: 12px;
}

/* ==========================================================================
   5. "Consulta de Hoje" Card (Right Column)
   ========================================================================== */
.care-today-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 20px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
}

.today-card-title {
    font-size: 1.05rem;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 14px;
    letter-spacing: -0.01em;
}

.today-info-list {
    display: grid;
}

.today-info-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #f1f5f9;
}

.today-info-label {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #475569;
    font-size: 0.85rem;
    font-weight: 500;
}

.today-info-label i {
    color: #94a3b8;
    font-size: 0.86rem;
    width: 16px;
    text-align: center;
}

.today-info-value {
    font-size: 0.85rem;
    font-weight: 600;
    color: #0f172a;
}

.today-info-value.is-financial {
    color: #0d9488;
    font-weight: 700;
}

.btn-open-record-link {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 14px;
    padding: 11px 14px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    color: #0284c7;
    text-decoration: none;
    font-size: 0.84rem;
    font-weight: 600;
    transition: all 0.15s ease;
}

.btn-open-record-link:hover {
    background: #f0f9ff;
    border-color: #bae6fd;
    color: #0369a1;
}

.today-history-section {
    margin-top: 18px;
    padding-top: 14px;
    border-top: 1px solid #f1f5f9;
}

.today-history-title {
    font-size: 0.85rem;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 10px;
}

.today-history-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 9px 12px;
    background: #f8fafc;
    border: 1px solid #eef2f6;
    border-radius: 8px;
    margin-bottom: 7px;
    text-decoration: none;
    color: #334155;
    font-size: 0.8rem;
    font-weight: 600;
    transition: all 0.15s ease;
}

.today-history-row:hover {
    background: #f1f5f9;
    color: #0f172a;
}

.today-history-left {
    display: flex;
    align-items: center;
    gap: 8px;
}

.today-history-left i {
    color: #94a3b8;
    font-size: 0.78rem;
}

.today-history-row i.fa-chevron-right {
    color: #cbd5e1;
    font-size: 0.7rem;
}

/* ==========================================================================
   6. Fixed Bottom Action Bar
   ========================================================================== */
.care-fixed-bottom-bar {
    position: fixed;
    bottom: 0;
    left: var(--sidebar-width, 242px);
    right: 0;
    z-index: 80;
    background: #ffffff;
    border-top: 1px solid #e2e8f0;
    padding: 12px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 -3px 12px rgba(0, 0, 0, 0.03);
}

.bottom-autosave-wrap {
    display: flex;
    align-items: center;
    gap: 10px;
}

.autosave-check-icon {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    border: 1.5px solid #0d9488;
    color: #0d9488;
    display: grid;
    place-items: center;
    font-size: 0.8rem;
    flex-shrink: 0;
}

.autosave-check-icon.saving {
    border-color: #0284c7;
    color: #0284c7;
}

.autosave-check-icon.error {
    border-color: #ef4444;
    color: #ef4444;
}

.autosave-text-group {
    display: flex;
    flex-direction: column;
    gap: 1px;
}

.autosave-primary-text {
    font-size: 0.85rem;
    font-weight: 700;
    color: #0f172a;
}

.autosave-secondary-text {
    font-size: 0.74rem;
    color: #64748b;
}

.bottom-actions-group {
    display: flex;
    align-items: center;
    gap: 10px;
}

/* ==========================================================================
   7. Form Group, Card & Modals Styles
   ========================================================================== */
.care-btn-secondary {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 38px;
    padding: 0 16px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a;
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
}

.care-btn-secondary:hover {
    background: #f8fafc;
    border-color: #94a3b8;
}

.care-btn-primary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    height: 38px;
    padding: 0 18px;
    border-radius: 8px;
    border: none;
    background: #0d9488;
    color: #ffffff;
    font-size: 0.85rem;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    box-shadow: 0 2px 6px rgba(13, 148, 136, 0.2);
    transition: all 0.15s ease;
}

.care-btn-primary:hover {
    background: #0f766e;
}

.care-btn-primary:disabled,
.care-btn-secondary:disabled {
    opacity: 0.55;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

.care-card {
    background: #ffffff;
    border: 1px solid rgba(223, 233, 244, 0.95);
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 2px 10px rgba(87, 120, 162, 0.03);
}

.form-group {
    display: grid;
    gap: 7px;
}

.form-group label {
    font-size: 0.82rem;
    font-weight: 800;
    color: #1e293b;
}

.care-textarea,
.care-input {
    width: 100%;
    border-radius: 12px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #1e293b;
    font-family: inherit;
    outline: none;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.care-textarea:focus,
.care-input:focus {
    border-color: #0d9488;
    box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
}

.care-textarea {
    min-height: 52px;
    padding: 12px 14px;
    font-size: 0.88rem;
    line-height: 1.5;
    resize: vertical;
}

.care-input {
    min-height: 44px;
    padding: 0 14px;
    font-size: 0.88rem;
    font-weight: 600;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}

.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    backdrop-filter: blur(4px);
    z-index: 1000;
    display: none;
    place-items: center;
}

.modal-overlay.active {
    display: grid;
}

.modal-box {
    background: #ffffff;
    border-radius: 20px;
    padding: 24px;
    max-width: 580px;
    width: 92%;
    max-height: 86vh;
    overflow-y: auto;
    box-shadow: 0 20px 45px rgba(15, 23, 42, 0.18);
}

/* ==========================================================================
   8. Responsive Adjustments
   ========================================================================== */
@media (max-width: 1100px) {
    .care-main-grid {
        grid-template-columns: 1fr;
    }
    .care-fixed-bottom-bar {
        left: 0;
    }
}

@media (max-width: 768px) {
    .care-summary-bar {
        flex-direction: column;
        align-items: stretch;
    }
    .summary-bar-right {
        justify-content: flex-end;
    }
    .patient-grid-fields,
    .form-row {
        grid-template-columns: 1fr;
    }
    .care-fixed-bottom-bar {
        padding: 10px 16px;
    }
    .bottom-autosave-wrap {
        display: none;
    }
    .bottom-actions-group {
        width: 100%;
        justify-content: space-between;
    }
}

.record-tab.active{color:var(--accent-dark)}.record-tab.active::after{content:'';position:absolute;left:0;right:0;bottom:-1px;height:3px;border-radius:999px;background:var(--accent)}
.record-body{padding:18px;display:grid;gap:18px;min-width:0;width:100%;overflow:hidden}
.form-group{display:grid;gap:8px}.form-group label,.section-title,.assessment-field span{font-size:.82rem;font-weight:800;color:var(--ink)}
.care-textarea,.care-input,.plan-input,.notes-editor,.assessment-value{border-radius:14px;border:1px solid rgba(214,226,241,0.94);background:#fff}
.care-textarea,.care-input,.plan-input{width:100%;color:#425979;font:inherit;outline:none}
.care-textarea{min-height:52px;padding:14px;font-size:.9rem;line-height:1.55;resize:vertical}.care-input{min-height:48px;padding:0 14px;font-size:.9rem;font-weight:700}
.appointment-picker{min-width:280px}.empty-state{padding:34px 24px;border-radius:20px;background:rgba(247,250,255,0.92);border:1px dashed rgba(188,204,226,0.96);color:var(--muted);display:grid;gap:10px;text-align:center}
.empty-state strong{color:var(--ink);font-size:1rem}
.assessment-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.assessment-field{display:grid;gap:8px}
.assessment-value{min-height:48px;padding:0 14px;display:flex;align-items:center;justify-content:space-between;gap:10px;color:#425979;font-size:.9rem;font-weight:700}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.odontogram-shell{display:grid;gap:16px;background:#fff;padding:20px;border-radius:20px}
.odontogram-quadrantes{display:flex;flex-direction:column;gap:16px}
.arcada{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.quadrante{border:1px solid #e2e8f0;border-radius:16px;padding:12px 14px;background:#ffffff;transition:border-color 0.2s}
.quadrante:hover{border-color:#cbd5e1}
.quadrante-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;border-bottom:1px solid #f1f5f9;padding-bottom:6px}
.quadrante-titulo{font-weight:800;color:var(--accent-dark);font-size:0.82rem;text-transform:uppercase;letter-spacing:0.03em}
.quadrante-nome{font-size:0.76rem;color:var(--muted);font-weight:700}
.lista-dentes{display:flex;justify-content:center;align-items:end;gap:6px;flex-wrap:nowrap}
.dente-btn{border:none;background:transparent;cursor:pointer;padding:4px;border-radius:10px;transition:0.2s;text-align:center}
.tooth-item{display:flex;flex-direction:column;align-items:center;gap:6px;position:relative;cursor:pointer;padding:6px 4px;transition:all .2s;border-radius:10px;border:none;background:transparent;text-align:center}
.tooth-item:hover{background:rgba(24,184,190,0.06);transform:translateY(-3px)}
.tooth-item.selected, .tooth-item.selecionado{background:#dff7f8;outline:2px solid #17b7bd;box-shadow:0 4px 12px rgba(23,183,189,0.15)}
.tooth-item:active{transform:scale(0.95)}
.tooth-figure{width:auto;height:64px;display:block;margin:0 auto;transition:all .2s;filter:brightness(0) saturate(100%) invert(50%) sepia(10%) saturate(300%) hue-rotate(180deg);opacity:.7}
.tooth-item.selected .tooth-figure, .tooth-item.selecionado .tooth-figure{filter:brightness(0) saturate(100%) invert(35%) sepia(85%) saturate(2000%) hue-rotate(210deg);opacity:1;transform:scale(1.06)}
.tooth-item.observation .tooth-figure{filter:brightness(0) saturate(100%) invert(60%) sepia(60%) saturate(500%) hue-rotate(140deg);opacity:.9}
.tooth-item.treatment .tooth-figure{filter:brightness(0) saturate(100%) invert(35%) sepia(85%) saturate(2000%) hue-rotate(210deg);opacity:.9}
.tooth-item.follow-up .tooth-figure{filter:brightness(0) saturate(100%) invert(65%) sepia(90%) saturate(1000%) hue-rotate(10deg);opacity:.9}
.tooth-dot{position:absolute;top:0;right:4px;width:8px;height:8px;border-radius:999px;display:none}
.lower-arch .tooth-dot{top:auto;bottom:0}
.tooth-item.observation .tooth-dot,.tooth-item.treatment .tooth-dot,.tooth-item.follow-up .tooth-dot{display:block}
.tooth-item.observation .tooth-dot{background:#18b8be}.tooth-item.treatment .tooth-dot{background:#3b82f6}.tooth-item.follow-up .tooth-dot{background:#f59e0b}
.tooth-number{font-size:.68rem;color:#5f7696;font-weight:700;line-height:1}
.record-legend{grid-template-columns:repeat(3,auto);align-items:center;gap:16px;color:var(--muted);font-size:.76rem;font-weight:700;margin-top:6px}
.record-legend span{display:inline-flex;align-items:center;gap:7px}.record-legend span::before{content:'';width:10px;height:10px;border-radius:999px}
.record-legend .legend-observation::before{background:#18b8be}.record-legend .legend-treatment::before{background:#3b82f6}.record-legend .legend-follow-up::before{background:#f59e0b}
.plan-card{padding:12px;border-radius:18px;border:1px solid rgba(223,233,244,0.92);background:rgba(249,252,255,0.94)}.plan-card .section-title{margin-bottom:10px}
.plan-list{display:grid;gap:10px}.plan-item{display:flex;align-items:center;gap:10px;color:var(--ink);font-size:.88rem}
.plan-input{min-height:38px;padding:0 10px;font-size:.86rem}
.plan-check input{position:absolute;opacity:0;pointer-events:none}
.plan-check{position:relative;width:18px;height:18px;border-radius:5px;border:1px solid rgba(186,201,221,0.94);display:inline-flex;align-items:center;justify-content:center;font-size:.72rem;color:transparent;background:#fff;flex-shrink:0;cursor:pointer}
.plan-item.done .plan-check{background:var(--accent);border-color:var(--accent);color:#fff}
.timeline-list{gap:12px}.timeline-item{display:grid;grid-template-columns:40px 28px minmax(0,1fr);gap:12px;align-items:center}
.timeline-time{color:var(--muted);font-size:.82rem;font-weight:700}
.timeline-icon{width:28px;height:28px;border-radius:999px;display:grid;place-items:center;font-size:.8rem;border:1px solid rgba(218,228,240,0.96);background:#fff;color:#90a4be;position:relative}
.timeline-icon::after{content:'';position:absolute;left:50%;top:calc(100% + 6px);transform:translateX(-50%);width:1px;height:24px;background:rgba(221,231,242,0.96)}
.timeline-item:last-child .timeline-icon::after{display:none}
.timeline-item.done .timeline-icon{color:var(--accent-dark);background:rgba(24,184,190,0.1);border-color:rgba(24,184,190,0.22)}
.timeline-item.current .timeline-icon{color:#2563eb;background:rgba(59,130,246,0.12);border-color:rgba(59,130,246,0.24)}
.timeline-content{padding:10px 12px;border-radius:14px;font-size:.88rem;font-weight:700;color:#445a79}
.timeline-item.current .timeline-content{background:rgba(238,244,255,0.96);color:var(--ink)}
.financial-summary-grid{grid-template-columns:repeat(3,minmax(0,1fr));margin-bottom:14px}
.financial-summary-item{padding-right:8px}.financial-summary-item:not(:last-child){border-right:1px solid rgba(223,233,244,0.92)}
.financial-summary-item span{display:block;color:var(--muted);font-size:.75rem;margin-bottom:8px}.financial-summary-item strong{display:block;font-size:1.02rem;letter-spacing:-.04em}
.financial-coverage{display:flex;align-items:flex-end;justify-content:space-between;gap:14px;margin-top:10px}
.financial-coverage-copy span{display:block;color:var(--muted);font-size:.76rem;margin-bottom:8px}
.financial-coverage-copy strong{display:block;font-size:1.9rem;line-height:1;letter-spacing:-.05em}
.financial-gauge{--value:68;width:128px;aspect-ratio:2/1;position:relative;overflow:hidden;flex-shrink:0}
.financial-gauge::before{content:'';position:absolute;inset:0;border-radius:140px 140px 0 0;background:radial-gradient(circle at 50% 100%,transparent 0 52%,white 52.4%),conic-gradient(from 180deg at 50% 100%,var(--accent) 0deg calc(var(--value)*1.8deg),#dbe5f0 calc(var(--value)*1.8deg) 180deg,transparent 180deg 360deg)}
.steps-list{gap:12px}.step-date{color:var(--muted);font-size:.78rem;font-weight:700;white-space:nowrap}
.signature-item{padding:14px}.signature-main i{color:#8b5cf6}
.critical-banner{padding:12px 18px;border-radius:16px;background:linear-gradient(90deg,rgba(239,68,68,0.08),rgba(239,68,68,0.04));border:1px solid rgba(239,68,68,0.2);display:flex;align-items:center;gap:12px;color:#dc2626;font-size:.88rem;font-weight:700;animation:pulse-border 2s infinite}
@keyframes pulse-border{0%,100%{border-color:rgba(239,68,68,0.2)}50%{border-color:rgba(239,68,68,0.5)}}
.critical-banner i{font-size:1.1rem;animation:pulse 2s infinite}@keyframes pulse{0%,100%{opacity:1}50%{opacity:.5}}
.plano-table{width:100%;border-collapse:separate;border-spacing:0;font-size:.85rem}
.plano-table th{text-align:left;padding:10px 12px;color:var(--muted);font-size:.76rem;font-weight:800;text-transform:uppercase;letter-spacing:.05em;border-bottom:1px solid rgba(223,233,244,0.92)}
.plano-table td{padding:10px 12px;border-bottom:1px solid rgba(240,244,250,0.9);vertical-align:middle}
.plano-table tr:hover td{background:rgba(247,250,255,0.8)}
.status-badge{display:inline-flex;padding:3px 10px;border-radius:99px;font-size:.72rem;font-weight:800}

.autosave-status {
    font-size: .75rem;
    color: var(--muted);
    font-weight: 500;
    margin-right: 8px;
    display: flex;
    align-items: center;
    gap: 4px;
}
.autosave-status.saving { color: var(--primary); }
.autosave-status.saved { color: #10b981; }

.status-badge.planejado{background:rgba(59,130,246,0.1);color:#2563eb}.status-badge.aceito{background:rgba(16,185,129,0.1);color:#059669}
.status-badge.em_andamento{background:rgba(245,158,11,0.1);color:#d97706}.status-badge.concluido{background:rgba(16,185,129,0.15);color:#047857}
.status-badge.recusado{background:rgba(239,68,68,0.1);color:#dc2626}.status-badge.cancelado{background:rgba(107,114,128,0.1);color:#6b7280}
.doc-item{display:flex;align-items:center;justify-content:space-between;padding:12px 14px;border-radius:14px;background:rgba(247,250,255,0.92);border:1px solid rgba(224,233,244,0.92);gap:12px}
.doc-item-info{display:flex;align-items:center;gap:10px;min-width:0}.doc-item-info i{color:var(--muted);font-size:1rem}
.doc-item-text{min-width:0}.doc-item-text strong{display:block;font-size:.88rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.doc-item-text span{font-size:.75rem;color:var(--muted)}
.anexo-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:12px}
.anexo-card{border-radius:14px;border:1px solid rgba(224,233,244,0.92);background:rgba(247,250,255,0.92);padding:12px;text-align:center;font-size:.78rem;color:var(--muted)}
.anexo-card i{font-size:2rem;margin-bottom:8px;color:var(--accent-dark)}.anexo-card strong{display:block;font-size:.82rem;color:var(--ink);margin-bottom:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.4);backdrop-filter:blur(4px);z-index:1000;display:none;place-items:center}
.modal-overlay.active{display:grid}
.modal-box{background:#fff;border-radius:24px;padding:24px;max-width:600px;width:90%;max-height:85vh;overflow-y:auto;box-shadow:0 24px 48px rgba(0,0,0,0.15)}
.modal-box h3{font-size:1.15rem;margin-bottom:16px;letter-spacing:-.03em}
.orcamento-mini{padding:10px 12px;border-radius:12px;background:rgba(247,250,255,0.92);border:1px solid rgba(224,233,244,0.92);font-size:.82rem;display:flex;justify-content:space-between;align-items:center}
.orcamento-mini strong{font-size:.88rem}
@media(max-width:1400px){.care-layout{grid-template-columns:254px minmax(0,1fr) 320px}}
@media(max-width:1240px){.care-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.care-layout{grid-template-columns:1fr}.care-left,.care-right{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:900px){.care-toolbar,.care-toolbar-actions,.patient-actions,.record-footer-actions,.care-left,.care-right,.financial-coverage{flex-direction:column;align-items:stretch}.assessment-grid,.financial-summary-grid,.form-row{grid-template-columns:1fr}.financial-summary-item:not(:last-child){border-right:0;border-bottom:1px solid rgba(223,233,244,0.92);padding-bottom:12px}}
@media(max-width:760px){.care-stats{grid-template-columns:1fr}.record-tabs{gap:14px}.odontogram-shell{overflow-x:auto}.odontogram-row{min-width:560px}.tooth-figure{width:28px;height:42px}}

/* Toolbar Enhancements */
.care-toolbar-left{display:flex;align-items:center;gap:14px;flex-wrap:wrap;min-width:0}
.toolbar-badges{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.toolbar-badge{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:99px;font-size:.76rem;font-weight:800;white-space:nowrap}
.toolbar-badge.type{background:rgba(59,130,246,0.1);color:#2563eb}
.toolbar-badge.status{background:rgba(16,185,129,0.1);color:#059669}
.toolbar-badge.status.live{background:rgba(16,185,129,0.15);color:#059669;animation:pulse-badge 2s infinite}
.toolbar-badge.status.finished{background:rgba(107,114,128,0.1);color:#6b7280}
.toolbar-badge.status.confirmed{background:rgba(59,130,246,0.1);color:#2563eb}
.toolbar-badge.status.scheduled{background:rgba(245,158,11,0.1);color:#d97706}
.toolbar-badge.timer{background:rgba(139,92,246,0.1);color:#7c3aed}
.toolbar-badge.timer.finished{opacity:.6}
.toolbar-badge.info{background:rgba(107,114,128,0.08);color:#6b7280}
.toolbar-badge i.fa-circle{font-size:.45rem}
@keyframes pulse-badge{0%,100%{opacity:1}50%{opacity:.7}}

/* Status pill variants */
.status-pill.finished{color:#6b7280;background:rgba(107,114,128,0.12)}
.status-pill.confirmed{color:#2563eb;background:rgba(59,130,246,0.12)}
.status-pill.scheduled{color:#d97706;background:rgba(245,158,11,0.12)}

/* Evolução footer */
.evolucao-footer{display:flex;align-items:center;gap:18px;padding:14px 0 0;border-top:1px solid rgba(223,233,244,0.92);color:var(--muted);font-size:.8rem;font-weight:700}
.evolucao-footer i{margin-right:6px;font-size:.78rem}

/* Record tab icons */
.record-tab i{margin-right:5px;font-size:.78rem}
.tab-pane{min-width:0;width:100%;overflow:hidden}

.checklist-items{display:grid;gap:8px;margin-bottom:14px}
.checklist-section-title{font-size:.7rem;font-weight:900;text-transform:uppercase;letter-spacing:.1em;color:var(--muted);margin-top:14px;padding-left:4px}
.checklist-section-title.warning{color:#b45309}
.checklist-section-title.info{color:var(--accent-dark)}
.checklist-row{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:14px;background:rgba(247,250,255,0.92);border:1px solid rgba(224,233,244,0.92);transition:all .2s}
.checklist-row[data-status="ok"]{border-color:rgba(16,185,129,0.3);background:rgba(236,253,245,0.6)}
.checklist-row[data-type="blocking"].pending{border-color:rgba(239,68,68,0.2);background:rgba(254,226,226,0.3)}
.checklist-indicator{width:24px;flex-shrink:0;text-align:center}
.checklist-indicator .ok{color:#10b981}.checklist-indicator .pending{color:#f59e0b}
.checklist-indicator .fa-circle-xmark.pending{color:#ef4444}
.checklist-label{flex:1;min-width:0}
.checklist-label strong{display:block;font-size:.88rem}
.checklist-label span{display:block;font-size:.76rem;color:var(--muted);margin-top:2px}
.checklist-skip{display:flex;align-items:center;gap:6px;font-size:.78rem;font-weight:700;color:var(--muted);cursor:pointer;white-space:nowrap;flex-shrink:0}
.checklist-skip input{width:16px;height:16px;accent-color:var(--accent)}
.checklist-pending-notice{display:flex;align-items:center;gap:10px;padding:10px 14px;border-radius:12px;background:rgba(251,191,36,0.1);border:1px solid rgba(245,158,11,0.2);color:#b45309;font-size:.82rem;font-weight:700}

/* Tooth Panel Drawer */
.tooth-panel-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.3);backdrop-filter:blur(3px);z-index:1001;display:flex;justify-content:flex-end}
.tooth-panel{width:380px;max-width:90vw;height:100vh;background:#fff;box-shadow:-8px 0 32px rgba(0,0,0,0.12);display:flex;flex-direction:column;animation:slideIn .25s ease}
@keyframes slideIn{from{transform:translateX(100%)}to{transform:translateX(0)}}
.tooth-panel-header{display:flex;align-items:center;justify-content:space-between;padding:18px 20px;border-bottom:1px solid rgba(223,233,244,0.92)}
.tooth-panel-title{display:flex;align-items:center;gap:12px}
.tooth-panel-avatar{width:44px;height:44px;border-radius:14px;display:grid;place-items:center;background:linear-gradient(135deg,var(--accent),#1f6eea);color:#fff;font-size:1rem;font-weight:800}
.tooth-panel-title h3{font-size:1.1rem;letter-spacing:-.03em;margin:0}
.tooth-panel-region{font-size:.78rem;color:var(--muted)}
.tooth-panel-body{flex:1;overflow-y:auto;padding:18px 20px;display:grid;gap:16px;align-content:start}
.tooth-panel-section{display:grid;gap:8px}
.tooth-panel-footer{display:flex;gap:10px;justify-content:flex-end;padding:14px 20px;border-top:1px solid rgba(223,233,244,0.92)}
.tooth-status-options{display:flex;flex-wrap:wrap;gap:6px}
.tooth-status-btn{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:10px;border:1px solid rgba(214,226,241,0.94);background:#fff;font-size:.78rem;font-weight:700;cursor:pointer;transition:all .15s}
.tooth-status-btn:hover,.tooth-status-btn.active{background:rgba(59,130,246,0.06);border-color:rgba(59,130,246,0.3)}
.tooth-status-dot{width:10px;height:10px;border-radius:99px;flex-shrink:0}
.tooth-status-dot.neutral{background:#cbd5e1}.tooth-status-dot.obs{background:#18b8be}
.tooth-status-dot.treat{background:#3b82f6}.tooth-status-dot.progress{background:#8b5cf6}
.tooth-status-dot.completed{background:#10b981}.tooth-status-dot.followup{background:#f59e0b}
.tooth-status-dot.urgency{background:#ef4444}

/* Expanded odontogram tones */
.tooth-item.in-progress .tooth-figure{filter:brightness(0) saturate(100%) invert(40%) sepia(80%) saturate(1500%) hue-rotate(240deg);opacity:.9}
.tooth-item.done .tooth-figure{filter:brightness(0) saturate(100%) invert(55%) sepia(70%) saturate(800%) hue-rotate(110deg);opacity:.9}
.tooth-item.urgent .tooth-figure{filter:brightness(0) saturate(100%) invert(35%) sepia(90%) saturate(2500%) hue-rotate(340deg);opacity:.9}
.tooth-item.in-progress .tooth-dot{display:block;background:#8b5cf6}
.tooth-item.done .tooth-dot{display:block;background:#10b981}
.tooth-item.urgent .tooth-dot{display:block;background:#ef4444}
.record-legend .legend-in-progress::before{background:#8b5cf6}
.record-legend .legend-done::before{background:#10b981}
.record-legend .legend-urgent::before{background:#ef4444}
.record-legend{grid-template-columns:repeat(6,auto)}

/* Milestone 5: Odontograma e Exames styles */
/* Color inline tooth SVG based on conditions */
.tooth-item.cond-carie_mesial .fil0,
.tooth-item.cond-carie_distal .fil0,
.tooth-item.cond-carie_oclusal .fil0,
.tooth-item.cond-carie_cervical .fil0 {
    fill: #EF4444 !important;
}
.tooth-item.cond-lesao_periapical .fil0 {
    fill: #DC2626 !important;
}
.tooth-item.cond-ausente .fil0 {
    fill: #94A3B8 !important;
}
.tooth-item.cond-ausente .tooth-figure {
    opacity: 0.15 !important;
}
.tooth-item.cond-incluso .fil0 {
    fill: #EAB308 !important;
}
.tooth-item.cond-ectopico .fil0 {
    fill: #F59E0B !important;
}
.tooth-item.cond-tartaro .fil0 {
    fill: #10B981 !important;
}
.tooth-item.cond-restaurado .fil0 {
    fill: #3B82F6 !important;
}
.tooth-item.cond-escurecido .fil0 {
    fill: #4B5563 !important;
}

/* Strip filters if condition color is active */
.tooth-item[class*="cond-"] .tooth-figure {
    filter: none !important;
    opacity: 1;
}

/* Conditions checklist styling in drawer */
.conditions-checklist {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    padding: 10px;
    background: #f8fafc;
    border-radius: 12px;
    border: 1px solid rgba(224,233,244,0.92);
}
.condition-checkbox-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--ink);
    cursor: pointer;
}
.condition-checkbox-item input {
    width: 16px;
    height: 16px;
    accent-color: var(--accent);
}
.condition-color-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    display: inline-block;
    flex-shrink: 0;
}

/* Sections for exams, plans and evolutions inside Drawer */
.tooth-history-list {
    display: grid;
    gap: 10px;
    max-height: 250px;
    overflow-y: auto;
}
.tooth-history-item {
    padding: 10px;
    border-radius: 12px;
    background: #f8fafc;
    border: 1px solid rgba(224,233,244,0.92);
    font-size: 0.8rem;
    line-height: 1.4;
}
.tooth-history-item-header {
    display: flex;
    justify-content: space-between;
    font-weight: 800;
    color: var(--ink);
    margin-bottom: 4px;
}
.tooth-history-item-body {
    color: var(--muted);
}
.tooth-history-badge {
    padding: 2px 6px;
    border-radius: 99px;
    font-size: 0.7rem;
    font-weight: 800;
    text-transform: uppercase;
}
.tooth-history-badge.solicitado { background: rgba(59,130,246,0.1); color: #2563eb; }
.tooth-history-badge.realizado { background: rgba(16,185,129,0.1); color: #10b981; }
.tooth-history-badge.cancelado { background: rgba(239,68,68,0.1); color: #ef4444; }

.quick-exam-btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.74rem;
    font-weight: 800;
    color: var(--accent-dark);
    background: none;
    border: none;
    cursor: pointer;
    padding: 0;
    margin-left: auto;
}

/* Exams Tab styles */
.exams-tab-container {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(260px, 320px);
    gap: 16px;
    align-items: start;
}
@media(max-width: 1250px) {
    .exams-tab-container {
        grid-template-columns: 1fr;
    }
}
.exams-list-grid {
    display: grid;
    gap: 12px;
}
.exam-card-item {
    display: flex;
    flex-direction: column;
    padding: 16px;
    border-radius: 18px;
    background: #fff;
    border: 1px solid rgba(224,233,244,0.92);
    box-shadow: 0 4px 6px rgba(0,0,0,0.01);
}
.exam-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 12px;
}
.exam-card-title {
    font-size: 0.95rem;
    font-weight: 800;
    color: var(--ink);
}
.exam-card-tooth {
    font-size: 0.75rem;
    font-weight: 800;
    color: var(--accent-dark);
    background: rgba(24,184,190,0.1);
    padding: 2px 8px;
    border-radius: 12px;
}
.exam-card-dates {
    font-size: 0.78rem;
    color: var(--muted);
    margin-bottom: 8px;
}
.exam-card-results {
    font-size: 0.84rem;
    color: var(--ink);
    background: #f8fafc;
    padding: 10px;
    border-radius: 10px;
    margin-bottom: 10px;
}
.exam-card-attachments {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 8px;
}
.exam-attachment-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 8px;
    background: #f1f5f9;
    font-size: 0.76rem;
    color: var(--ink);
    text-decoration: none;
    font-weight: 700;
    transition: background 0.15s;
}
.exam-attachment-link:hover {
    background: #e2e8f0;
}
.exam-card-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 12px;
    border-top: 1px solid #f1f5f9;
    padding-top: 10px;
}

/* Odontogram header */
.odontogram-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}

/* Collapsible anamnese sections */
.anamnese-section{border:1px solid rgba(224,233,244,0.92);border-radius:16px;overflow:hidden;margin-bottom:2px}
.anamnese-section-header{display:flex;align-items:center;justify-content:space-between;padding:12px 16px;background:rgba(247,250,255,0.92);cursor:pointer;font-size:.88rem;font-weight:800;transition:background .2s}
.anamnese-section-header:hover{background:rgba(238,244,255,0.96)}
.anamnese-section-header i{color:var(--muted);font-size:.78rem;transition:transform .2s}
.anamnese-section-header.open i{transform:rotate(180deg)}
.anamnese-section-body{padding:14px 16px;display:grid;gap:12px}

/* Etapa 2 — Plano filters & actions */
.plano-filters{display:flex;gap:6px;flex-wrap:wrap}
.plano-filter-btn{padding:4px 12px;border-radius:99px;border:1px solid rgba(214,226,241,0.94);background:#fff;font-size:.76rem;font-weight:800;cursor:pointer;transition:all .15s;color:var(--muted)}
.plano-filter-btn.active,.plano-filter-btn:hover{background:rgba(59,130,246,0.08);border-color:rgba(59,130,246,0.3);color:#2563eb}
.plano-action-btn{width:28px;height:28px;border-radius:8px;border:1px solid rgba(214,226,241,0.94);background:#fff;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;font-size:.72rem;transition:all .15s}
.plano-action-btn.accept{color:#059669}.plano-action-btn.accept:hover{background:rgba(16,185,129,0.1);border-color:#059669}
.plano-action-btn.reject{color:#dc2626}.plano-action-btn.reject:hover{background:rgba(239,68,68,0.1);border-color:#dc2626}
.plano-action-btn.progress{color:#7c3aed}.plano-action-btn.progress:hover{background:rgba(139,92,246,0.1);border-color:#7c3aed}
.plano-action-btn.complete{color:#059669}.plano-action-btn.complete:hover{background:rgba(16,185,129,0.15);border-color:#059669}
.plano-summary{display:flex;gap:16px;margin-top:14px;padding:12px;border-radius:14px;background:rgba(247,250,255,0.92);border:1px solid rgba(224,233,244,0.92)}
.plano-summary-item{flex:1;text-align:center}.plano-summary-item span{display:block;font-size:.72rem;color:var(--muted);margin-bottom:4px}
.plano-summary-item strong{font-size:1rem;letter-spacing:-.03em}
.plano-alert{display:flex;align-items:center;gap:8px;padding:8px 12px;border-radius:10px;background:rgba(251,191,36,0.1);border:1px solid rgba(245,158,11,0.2);color:#b45309;font-size:.78rem;font-weight:700}
.status-badge.pendente{background:rgba(245,158,11,0.1);color:#d97706}
.status-badge.pago{background:rgba(16,185,129,0.1);color:#059669}
.status-badge.baixa{background:rgba(59,130,246,0.08);color:#2563eb}
.status-badge.media{background:rgba(245,158,11,0.08);color:#d97706}
.status-badge.alta,.status-badge.urgente{background:rgba(239,68,68,0.08);color:#dc2626}

/* Document quick actions */
.doc-quick-actions{display:flex;gap:4px}
.doc-quick-btn{width:34px;height:34px;border-radius:10px;border:1px solid rgba(214,226,241,0.94);background:#fff;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;color:var(--muted);font-size:.82rem;transition:all .15s}
.doc-quick-btn:hover{background:rgba(59,130,246,0.06);color:var(--accent-dark);border-color:rgba(59,130,246,0.3)}
.doc-item-enhanced{transition:all .2s}.doc-item-enhanced:hover{border-color:rgba(59,130,246,0.3);box-shadow:0 4px 12px rgba(0,0,0,0.04)}
.doc-icon-wrap{width:36px;height:36px;border-radius:10px;display:grid;place-items:center;flex-shrink:0;font-size:.9rem}
.doc-icon-wrap{background:rgba(59,130,246,0.08);color:#2563eb}
.doc-icon-wrap.emitido{background:rgba(16,185,129,0.08);color:#059669}
.doc-icon-wrap.assinado{background:rgba(139,92,246,0.08);color:#7c3aed}
.doc-icon-wrap.cancelado{background:rgba(107,114,128,0.08);color:#6b7280}
.doc-signed-badge{width:24px;height:24px;border-radius:6px;background:rgba(139,92,246,0.1);color:#7c3aed;display:inline-flex;align-items:center;justify-content:center;font-size:.68rem}
.doc-preview-content{padding:20px;border-radius:16px;border:1px solid rgba(223,233,244,0.92);background:#fff;min-height:200px;font-size:.9rem;line-height:1.65}
.status-badge.rascunho{background:rgba(107,114,128,0.1);color:#6b7280}
.status-badge.emitido{background:rgba(59,130,246,0.1);color:#2563eb}
.status-badge.assinado{background:rgba(139,92,246,0.1);color:#7c3aed}

/* Enhanced attachment cards */
.anexo-category-tabs{display:flex;gap:6px;flex-wrap:wrap}
.anexo-cat-btn{padding:4px 12px;border-radius:99px;border:1px solid rgba(214,226,241,0.94);background:#fff;font-size:.76rem;font-weight:800;cursor:pointer;color:var(--muted);transition:all .15s}
.anexo-cat-btn.active,.anexo-cat-btn:hover{background:rgba(59,130,246,0.08);border-color:rgba(59,130,246,0.3);color:#2563eb}
.anexo-card-enhanced{border-radius:14px;border:1px solid rgba(224,233,244,0.92);background:rgba(247,250,255,0.92);overflow:hidden;cursor:pointer;transition:all .2s;position:relative}
.anexo-card-enhanced:hover{border-color:rgba(59,130,246,0.3);box-shadow:0 4px 14px rgba(0,0,0,0.06);transform:translateY(-2px)}
.anexo-card-preview{width:100%;aspect-ratio:4/3;background:#f0f4fa;display:grid;place-items:center;overflow:hidden;position:relative}
.anexo-card-preview img{width:100%;height:100%;object-fit:cover}
.anexo-card-icon-fallback{display:grid;place-items:center;font-size:2rem;color:var(--accent-dark)}
.anexo-card-zoom{position:absolute;inset:0;background:rgba(0,0,0,0.3);display:none;place-items:center;color:#fff;font-size:1.2rem}
.anexo-card-enhanced:hover .anexo-card-zoom{display:grid}
.anexo-card-info{padding:10px 12px;font-size:.78rem;color:var(--muted)}
.anexo-card-info strong{display:block;font-size:.82rem;color:var(--ink);margin-bottom:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.anexo-tooth-badge{display:inline-flex;padding:1px 6px;border-radius:6px;font-size:.68rem;font-weight:800;background:rgba(59,130,246,0.08);color:#2563eb;margin-top:2px}
.anexo-card-obs{position:absolute;top:8px;right:8px;width:22px;height:22px;border-radius:6px;background:rgba(0,0,0,0.5);color:#fff;display:grid;place-items:center;font-size:.65rem}

/* Lightbox */
.lightbox-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.85);z-index:1002;display:flex;align-items:center;justify-content:center}
.lightbox-content{max-width:90vw;max-height:90vh;display:flex;flex-direction:column;align-items:center;gap:14px}
.lightbox-close{position:fixed;top:20px;right:20px;width:44px;height:44px;border-radius:12px;background:rgba(255,255,255,0.15);border:0;color:#fff;font-size:1.2rem;cursor:pointer;display:grid;place-items:center;z-index:1003}
.lightbox-title{color:#fff;font-size:.9rem;font-weight:700}
.lightbox-body{max-width:85vw;max-height:80vh;border-radius:12px;overflow:hidden}
.lightbox-body img{max-width:100%;max-height:80vh;object-fit:contain}

/* Signature pad */
.signature-pad-wrap{border-radius:14px;border:2px dashed rgba(214,226,241,0.94);background:#fafcff;overflow:hidden}
.signature-pad-wrap canvas{width:100%;height:200px;cursor:crosshair;touch-action:none}

/* Financial alert */
.financial-alert{display:flex;align-items:center;gap:8px;padding:8px 12px;border-radius:10px;font-size:.78rem;font-weight:700}
.financial-alert.warning{background:rgba(251,191,36,0.1);border:1px solid rgba(245,158,11,0.2);color:#b45309}

/* ============================================
   MILESTONE 6: Plano + Evolução Clínica Styles
   ============================================ */

/* Plano Summary Cards */
.plano-summary-cards{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
.plano-summary-card{display:flex;align-items:center;gap:12px;padding:16px 18px;border-radius:18px;background:rgba(255,255,255,0.92);border:1px solid rgba(224,233,244,0.6);box-shadow:0 4px 12px rgba(0,0,0,0.03);transition:all .2s ease}
.plano-summary-card:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(0,0,0,0.06)}
.plano-summary-card-icon{width:48px;height:48px;border-radius:14px;display:grid;place-items:center;font-size:1.2rem;flex-shrink:0}
.plano-summary-card div:last-child strong{display:block;font-size:1.15rem;font-weight:800;letter-spacing:-.03em}
.plano-summary-card div:last-child span{display:block;font-size:.76rem;color:var(--muted);margin-top:2px}

/* Plano Progress Ring (SVG) */
.plano-progress-ring{width:48px;height:48px}
.plano-ring-bg{fill:none;stroke:#e8ecf3;stroke-width:3}
.plano-ring-fill{fill:none;stroke-width:3;stroke-linecap:round;transform:rotate(-90deg);transform-origin:50% 50%;transition:stroke-dasharray .6s ease}
.plano-ring-text{fill:#6366f1;font-size:.65rem;font-weight:800;text-anchor:middle;dominant-baseline:central}

/* Plano Session Progress */
.plano-session-progress{display:flex;align-items:center;gap:8px;min-width:80px}
.plano-session-bar{flex:1;height:6px;border-radius:99px;background:#e8ecf3;overflow:hidden;min-width:40px}
.plano-session-fill{height:100%;border-radius:99px;background:linear-gradient(90deg,#6366f1,#8b5cf6);transition:width .5s cubic-bezier(.4,0,.2,1)}
.plano-session-text{font-size:.72rem;font-weight:800;color:var(--muted);white-space:nowrap}

/* Plano Table */
.plano-table{width:100%;border-collapse:separate;border-spacing:0}
.plano-table thead th{padding:10px 12px;font-size:.76rem;font-weight:800;color:var(--muted);text-align:left;text-transform:uppercase;letter-spacing:.05em;border-bottom:1px solid rgba(224,233,244,0.6)}
.plano-table tbody td{padding:12px;font-size:.86rem;border-bottom:1px solid rgba(240,244,250,0.8);vertical-align:middle}
.plano-table tbody tr:hover{background:rgba(99,102,241,0.02)}
.plano-table tbody tr:last-child td{border-bottom:0}

/* Plano Evolve Button */
.plano-evolve-btn{display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:8px;border:1px solid rgba(99,102,241,0.2);background:linear-gradient(135deg,rgba(99,102,241,0.08),rgba(139,92,246,0.08));color:#6366f1;font-size:.72rem;font-weight:800;cursor:pointer;transition:all .2s ease;white-space:nowrap}
.plano-evolve-btn:hover{background:linear-gradient(135deg,rgba(99,102,241,0.15),rgba(139,92,246,0.15));transform:translateY(-1px);box-shadow:0 4px 8px rgba(99,102,241,0.15)}

/* Plano Sync Badge */
.plano-sync-badge{display:inline-flex;align-items:center;gap:4px;padding:2px 7px;border-radius:6px;font-size:.66rem;font-weight:800;background:rgba(99,102,241,0.08);color:#6366f1;border:1px solid rgba(99,102,241,0.15);white-space:nowrap}

/* Plano Action Buttons */
.plano-action-btn{width:30px;height:30px;border-radius:8px;border:1px solid rgba(224,233,244,0.8);background:#fff;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:all .15s ease;font-size:.78rem}
.plano-action-btn:hover{transform:translateY(-1px);box-shadow:0 3px 6px rgba(0,0,0,0.06)}
.plano-action-btn.accept{color:#059669;border-color:rgba(5,150,105,0.2);background:rgba(5,150,105,0.04)}
.plano-action-btn.accept:hover{background:rgba(5,150,105,0.1)}
.plano-action-btn.reject{color:#dc2626;border-color:rgba(220,38,38,0.2);background:rgba(220,38,38,0.04)}
.plano-action-btn.reject:hover{background:rgba(220,38,38,0.1)}
.plano-action-btn.complete{color:#6366f1;border-color:rgba(99,102,241,0.2);background:rgba(99,102,241,0.04)}
.plano-action-btn.progress{color:#f59e0b;border-color:rgba(245,158,11,0.2);background:rgba(245,158,11,0.04)}

/* Plano Filters */
.plano-filter-btn{padding:5px 12px;border-radius:20px;border:1px solid rgba(224,233,244,0.8);background:#fff;font-size:.76rem;font-weight:700;color:var(--muted);cursor:pointer;transition:all .15s ease;white-space:nowrap}
.plano-filter-btn:hover{border-color:var(--accent);color:var(--accent-dark)}
.plano-filter-btn.active{background:linear-gradient(135deg,var(--accent),var(--accent-dark));color:#fff;border-color:transparent;box-shadow:0 4px 8px rgba(24,184,190,0.2)}

/* Plano Summary */
.plano-summary{display:flex;gap:20px;padding:14px 16px;margin-top:12px;border-radius:14px;background:rgba(247,250,255,0.92);border:1px solid rgba(224,233,244,0.6)}
.plano-summary-item{display:flex;flex-direction:column;gap:2px}
.plano-summary-item span{font-size:.75rem;color:var(--muted);font-weight:700}
.plano-summary-item strong{font-size:1rem;font-weight:800;letter-spacing:-.02em}

/* Plano Alert */
.plano-alert{display:flex;align-items:center;gap:8px;padding:10px 14px;border-radius:12px;font-size:.82rem;font-weight:700;background:rgba(251,191,36,0.08);color:#b45309;border:1px solid rgba(245,158,11,0.18)}

/* Status Badges */
.status-badge{display:inline-flex;align-items:center;padding:3px 9px;border-radius:8px;font-size:.72rem;font-weight:800;white-space:nowrap}
.status-badge.planejado{background:rgba(148,163,184,0.12);color:#64748b}
.status-badge.aceito{background:rgba(16,185,129,0.1);color:#059669}
.status-badge.em_andamento{background:rgba(245,158,11,0.1);color:#d97706}
.status-badge.concluido{background:rgba(99,102,241,0.1);color:#6366f1}
.status-badge.recusado{background:rgba(220,38,38,0.08);color:#dc2626}
.status-badge.cancelado{background:rgba(148,163,184,0.08);color:#94a3b8}
.status-badge.pendente{background:rgba(251,191,36,0.1);color:#b45309}
.status-badge.pago{background:rgba(16,185,129,0.1);color:#059669}
.status-badge.baixa{background:rgba(148,163,184,0.08);color:#64748b}
.status-badge.media{background:rgba(245,158,11,0.1);color:#d97706}
.status-badge.alta,.status-badge.urgente{background:rgba(220,38,38,0.08);color:#dc2626}

/* ==========================================
   EVOLUÇÃO CLÍNICA TIMELINE
   ========================================== */

/* Timeline Container */
.evolucao-timeline{position:relative;display:grid;gap:0;padding-left:30px}
.evolucao-timeline::before{content:'';position:absolute;left:14px;top:0;bottom:0;width:2px;background:linear-gradient(to bottom,var(--accent),rgba(99,102,241,0.3),rgba(148,163,184,0.15));border-radius:2px}

/* Timeline Dot */
.evolucao-dot{position:absolute;left:-30px;top:22px;width:28px;height:28px;border-radius:50%;display:grid;place-items:center;font-size:.65rem;z-index:2;border:2px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,0.08);transition:all .2s ease}
.evolucao-dot.editable{background:linear-gradient(135deg,var(--accent),var(--accent-dark));color:#fff}
.evolucao-dot.locked{background:#e2e8f0;color:#94a3b8}

/* Evolução Card */
.evolucao-card{position:relative;margin-bottom:20px;animation:evolFadeIn .4s ease-out both}
@keyframes evolFadeIn{from{opacity:0;transform:translateX(-10px)}to{opacity:1;transform:translateX(0)}}
.evolucao-card:nth-child(1){animation-delay:.05s}.evolucao-card:nth-child(2){animation-delay:.1s}.evolucao-card:nth-child(3){animation-delay:.15s}.evolucao-card:nth-child(4){animation-delay:.2s}

.evolucao-card-inner{border-radius:20px;background:rgba(255,255,255,0.92);border:1px solid rgba(224,233,244,0.6);box-shadow:0 6px 18px rgba(0,0,0,0.03);backdrop-filter:blur(12px);overflow:hidden;transition:all .25s ease}
.evolucao-card:hover .evolucao-card-inner{box-shadow:0 10px 30px rgba(0,0,0,0.06);transform:translateY(-1px)}
.evolucao-card.locked .evolucao-card-inner{opacity:.88;border-color:rgba(224,233,244,0.4)}
.evolucao-card.editable .evolucao-card-inner{border-color:rgba(24,184,190,0.2)}

/* Evolução Header */
.evolucao-header{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px;border-bottom:1px solid rgba(240,244,250,0.8);flex-wrap:wrap}
.evolucao-header-left{display:flex;align-items:center;gap:10px;min-width:0}
.evolucao-header-right{display:flex;align-items:center;gap:8px}
.evolucao-avatar{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;font-size:.72rem;font-weight:800;flex-shrink:0}
.evolucao-prof-name{display:block;font-size:.9rem;font-weight:800;letter-spacing:-.02em}
.evolucao-meta{display:block;font-size:.76rem;color:var(--muted);margin-top:2px}

/* Lock Badge */
.evolucao-lock-badge{display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:20px;font-size:.7rem;font-weight:800;white-space:nowrap}
.evolucao-lock-badge.is-locked{background:rgba(148,163,184,0.1);color:#94a3b8;border:1px solid rgba(148,163,184,0.15)}
.evolucao-lock-badge.is-editable{background:rgba(16,185,129,0.08);color:#059669;border:1px solid rgba(16,185,129,0.15);animation:editPulse 2s infinite}
@keyframes editPulse{0%,100%{box-shadow:0 0 0 0 rgba(16,185,129,0)}50%{box-shadow:0 0 0 4px rgba(16,185,129,0.1)}}

/* Evolução Body */
.evolucao-body{padding:16px 18px;display:grid;gap:12px}
.evolucao-section{display:grid;gap:4px}
.evolucao-section-label{display:flex;align-items:center;gap:6px;font-size:.76rem;font-weight:800;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
.evolucao-section-label i{font-size:.7rem;color:var(--accent)}
.evolucao-section p{font-size:.86rem;line-height:1.55;color:var(--ink);margin:0}
.evolucao-section.evolucao-alert{padding:10px 14px;border-radius:12px;background:rgba(220,38,38,0.04);border:1px solid rgba(220,38,38,0.1)}
.evolucao-section.evolucao-alert .evolucao-section-label{color:#dc2626}

/* Evolução Detail Chips */
.evolucao-detail-chips{display:flex;gap:6px;flex-wrap:wrap}
.evolucao-chip{display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:8px;font-size:.74rem;font-weight:700;background:rgba(247,250,255,0.92);border:1px solid rgba(224,233,244,0.6);color:var(--muted)}
.evolucao-chip i{font-size:.66rem;color:var(--accent)}

/* Evolução Procedures */
.evolucao-procs{padding:0 18px 12px;border-top:1px solid rgba(240,244,250,0.8)}
.evolucao-procs-list{display:grid;gap:6px;margin-top:8px}
.evolucao-proc-item{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 12px;border-radius:12px;background:rgba(16,185,129,0.03);border:1px solid rgba(16,185,129,0.08)}
.evolucao-proc-info strong{display:block;font-size:.84rem;font-weight:700}
.evolucao-proc-info span{display:block;font-size:.74rem;color:var(--muted);margin-top:2px}

/* Evolução Attachments */
.evolucao-attachments{padding:0 18px 16px;border-top:1px solid rgba(240,244,250,0.8)}
.evolucao-attachments-grid{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}
.evolucao-attachment-item{width:72px;cursor:pointer;text-align:center;transition:transform .15s ease}
.evolucao-attachment-item:hover{transform:scale(1.05)}
.evolucao-attachment-item img{width:72px;height:54px;object-fit:cover;border-radius:10px;border:1px solid rgba(224,233,244,0.6)}
.evolucao-attachment-icon{width:72px;height:54px;border-radius:10px;background:rgba(220,38,38,0.06);border:1px solid rgba(220,38,38,0.1);display:grid;place-items:center;font-size:1.2rem;color:#dc2626}
.evolucao-attachment-item span{display:block;font-size:.64rem;color:var(--muted);margin-top:4px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}

/* Evolução Edit Audit Notice */
.evolucao-edit-audit-notice{display:flex;align-items:center;gap:8px;padding:10px 14px;border-radius:12px;background:rgba(99,102,241,0.04);border:1px solid rgba(99,102,241,0.1);font-size:.78rem;font-weight:700;color:#6366f1}

/* Responsive */
@media(max-width:900px){
    .plano-summary-cards{grid-template-columns:repeat(2,1fr)}
    .evolucao-header{flex-direction:column;align-items:flex-start}
}
@media(max-width:640px){
    .plano-summary-cards{grid-template-columns:1fr}
    .evolucao-timeline{padding-left:20px}
    .evolucao-dot{left:-20px;width:22px;height:22px;font-size:.55rem}
}

/* ============================
   Odontograma Interativo (Estilo Imagem 2)
   ============================ */

.odontogram-shell {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 20px;
    box-shadow: 0 4px 20px -2px rgba(0,0,0,0.03);
}

.odontogram-header-title {
    font-size: 1.25rem;
    font-weight: 800;
    color: #1e293b;
    margin: 0;
    letter-spacing: -0.02em;
}

.odontogram-subtitle {
    font-size: 0.8rem;
    color: #64748b;
    margin-top: 2px;
    font-weight: 500;
}

.odontogram-quadrantes {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.arcada {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.quadrante {
    background: #fafbfc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 14px;
}

.quadrante-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    padding-bottom: 6px;
    border-bottom: 1px dashed #e2e8f0;
}

.quadrante-titulo {
    font-size: 0.8rem;
    font-weight: 800;
    color: #0284c7;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.quadrante-nome {
    font-size: 0.8rem;
    color: #94a3b8;
    font-weight: 600;
}

.lista-dentes {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 2px;
}

/* Container de cada Dente */
.tooth-item {
    width: 44px;
    display: flex;
    flex-direction: column;
    align-items: center;
    position: relative;
    padding: 4px 2px;
    border-radius: 10px;
    border: 2px solid transparent;
    transition: all 0.2s ease;
    box-sizing: border-box;
}

.tooth-item:hover {
    background: #f8fafc;
}

.tooth-item.selected,
.tooth-item.selecionado {
    border: 2px dashed #f59e0b !important;
    background: rgba(245, 158, 11, 0.05) !important;
    border-radius: 10px;
}

/* Pinos e Marcadores Superiores/Inferiores */
.tooth-top-pin {
    height: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    width: 100%;
}

.top-status-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    display: inline-block;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.pin-line-wrapper {
    position: absolute;
    display: flex;
    flex-direction: column;
    align-items: center;
    width: 100%;
}

.upper-arch .pin-line-wrapper {
    top: 0;
}

.lower-arch .pin-line-wrapper {
    bottom: 0;
}

.pin-dot-head {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #10b981;
}

.pin-vertical-stem {
    width: 2px;
    height: 18px;
    background: #10b981;
}

/* Botão do Dente & Imagem Wrap */
.tooth-button {
    background: transparent;
    border: none;
    padding: 0;
    cursor: pointer;
    position: relative;
}

.tooth-image-wrap {
    position: relative;
    width: 42px;
    height: 68px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.tooth-figure {
    max-width: 38px;
    max-height: 64px;
    width: auto;
    height: auto;
    display: block;
    position: relative;
    z-index: 1;
    opacity: 0.85;
    transition: opacity 0.15s ease, filter 0.15s ease;
}

.tooth-figure path,
.tooth-figure .fil0 {
    fill: #64748b !important;
    stroke: none !important;
}

.tooth-item:hover .tooth-figure {
    opacity: 1;
    filter: drop-shadow(0 2px 5px rgba(0,0,0,0.15));
}

/* 5-Surface Geometric Diagram Overlay (Desenha apenas a face preenchida/marcada) */
.tooth-faces-svg {
    position: absolute;
    z-index: 6;
    width: 20px;
    height: 20px;
    pointer-events: none;
    opacity: 1;
    filter: drop-shadow(0 1px 2px rgba(0,0,0,0.12));
}

.upper-arch .tooth-faces-svg {
    bottom: 2px;
    left: 50%;
    transform: translateX(-50%);
}

.lower-arch .tooth-faces-svg {
    top: 2px;
    left: 50%;
    transform: translateX(-50%);
}

.tooth-face-polygon {
    stroke: transparent;
    stroke-width: 1px;
    fill: transparent;
    transition: fill 0.15s ease, stroke 0.15s ease;
}

.tooth-face-polygon[data-filled="true"] {
    stroke: rgba(0, 0, 0, 0.25);
}

/* Extraído Overlay X */
.tooth-extraction-x {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 7;
    pointer-events: none;
    display: none;
}

.tooth-item.is-extracted .tooth-extraction-x,
.tooth-button.extracted .tooth-extraction-x,
.tooth-item.cond-extracao .tooth-extraction-x,
.tooth-item.cond-ausente .tooth-extraction-x,
.tooth-item.is-ausente .tooth-extraction-x,
.tooth-item.tone-extracted .tooth-extraction-x,
.tooth-item[data-tone="extracted"] .tooth-extraction-x {
    display: block !important;
}

/* Número do Dente */
.tooth-number {
    font-size: 12px;
    font-weight: 800;
    color: #1e293b;
    margin-top: 4px;
    line-height: 1;
}

/* Pontos de Status abaixo do Número */
.tooth-status-dots {
    display: flex;
    gap: 3px;
    align-items: center;
    justify-content: center;
    min-height: 8px;
    margin-top: 3px;
}

.status-dot-item {
    width: 5px;
    height: 5px;
    border-radius: 50%;
    display: inline-block;
}

/* Legenda */
.record-legend {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 16px;
    padding-top: 14px;
    border-top: 1px solid #e2e8f0;
    flex-wrap: wrap;
    gap: 10px;
}

.legend-items {
    display: flex;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}

.legend-item-dot {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.8rem;
    font-weight: 700;
    color: #475569;
}

.legend-item-dot::before {
    content: '';
    width: 10px;
    height: 10px;
    border-radius: 50%;
    display: inline-block;
}

.legend-item-dot.obs::before { background: #14b8a6; }
.legend-item-dot.treat::before { background: #3b82f6; }
.legend-item-dot.progress::before { background: #8b5cf6; }
.legend-item-dot.done::before { background: #10b981; }
.legend-item-dot.followup::before { background: #f59e0b; }
.legend-item-dot.urgent::before { background: #ef4444; }

.legend-extracted-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 8px;
    background: #fef2f2;
    border: 1px solid #fca5a5;
    color: #dc2626;
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s ease;
}

.legend-extracted-btn:hover {
    background: #fee2e2;
}

.condicao-em-andamento,
.condicao-andamento {
    background: rgba(139, 92, 246, 0.35);
    border: 2px solid #8b5cf6;
}

.condicao-acompanhamento,
.condicao-followup {
    background: rgba(245, 158, 11, 0.35);
    border: 2px solid #f59e0b;
}

/* ============================
   Painel – Seleção de Face
   ============================ */

.face-options {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 8px;
}

.face-radio-label {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 10px;
    border-radius: 20px;
    border: 1.5px solid rgba(203, 213, 225, 0.8);
    background: #f8fafc;
    cursor: pointer;
    font-size: .78rem;
    font-weight: 600;
    color: #475569;
    transition: all 0.15s ease;
    user-select: none;
}

.face-radio-label:hover {
    border-color: var(--accent);
    background: rgba(24, 184, 190, 0.05);
    color: var(--accent-dark);
}

.face-radio-label input[type="radio"] {
    display: none;
}

.face-radio-label:has(input:checked) {
    border-color: var(--accent);
    background: rgba(24, 184, 190, 0.12);
    color: var(--accent-dark);
    box-shadow: 0 0 0 2px rgba(24, 184, 190, 0.15);
}

.face-radio-icon {
    font-size: .85rem;
    line-height: 1;
}

.face-dot {
    display: inline-block;
    width: 9px;
    height: 9px;
    border-radius: 50%;
    border: 1.5px solid rgba(255,255,255,0.6);
    box-shadow: 0 1px 3px rgba(0,0,0,0.2);
    flex-shrink: 0;
}
</style>
