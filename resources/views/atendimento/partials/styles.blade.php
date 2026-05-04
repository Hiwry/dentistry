<style>
.care-page{display:grid;gap:18px;animation: fadeIn 0.4s ease-out;width:100%;max-width:100%;overflow-x:clip;}
@keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
.care-toolbar,.care-stat,.care-card{border-radius:28px;background:rgba(255,255,255,0.92);border:1px solid rgba(255,255,255,0.4);box-shadow: 0 10px 30px -5px rgba(0,0,0,0.05), 0 0 0 1px rgba(0,0,0,0.01);backdrop-filter:blur(16px);position:relative;overflow:hidden;}
.care-toolbar::before, .care-stat::before, .care-card::before { content:''; position:absolute; inset:0; background: linear-gradient(135deg, rgba(255,255,255,0.2) 0%, transparent 100%); pointer-events:none; }
.care-toolbar{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:12px 14px 12px 18px;flex-wrap:wrap}
.care-toolbar-note{display:flex;align-items:center;gap:12px;color:var(--muted);font-size:.93rem;line-height:1.55}
.care-toolbar-note i{width:34px;height:34px;border-radius:12px;display:grid;place-items:center;color:var(--accent-dark);background:rgba(24,184,190,0.1);flex-shrink:0}
.care-toolbar-actions,.patient-actions,.record-footer-actions{display:flex;align-items:center;gap:10px}
.care-button{min-height:46px;padding:0 18px;border-radius:16px;border:1px solid rgba(210,223,240,0.94);background:rgba(255,255,255,0.8);backdrop-filter:blur(8px);display:inline-flex;align-items:center;justify-content:center;gap:10px;font-size:.92rem;font-weight:800;text-decoration:none;cursor:pointer;transition:all 0.2s cubic-bezier(0.4, 0, 0.2, 1);box-shadow: 0 2px 4px rgba(0,0,0,0.02);}
.care-button:hover{transform:translateY(-2px);box-shadow: 0 6px 12px rgba(0,0,0,0.06);background:#fff;}.care-button:disabled{opacity:.55;cursor:not-allowed;transform:none}
.care-button.is-secondary{color:var(--ink)}.care-button.is-primary{background:linear-gradient(135deg,var(--accent),var(--accent-dark));color:#fff;border-color:transparent;box-shadow:0 12px 24px rgba(24,184,190,0.25)}
.care-button.is-primary:hover{box-shadow:0 16px 32px rgba(24,184,190,0.35);transform:translateY(-3px)}
.care-button.is-danger{background:linear-gradient(135deg,#ef4444,#dc2626);color:#fff;border-color:transparent}
.care-button.is-small{min-height:36px;padding:0 12px;font-size:.82rem;border-radius:12px}
.care-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
.care-stat{min-height:114px;padding:18px 20px;display:flex;align-items:center;gap:14px}
.care-stat-icon{width:58px;height:58px;border-radius:18px;display:grid;place-items:center;font-size:1.3rem;flex-shrink:0}
.care-stat-icon.teal{color:var(--accent-dark);background:rgba(24,184,190,0.1)}.care-stat-icon.blue{color:#2563eb;background:rgba(59,130,246,0.12)}
.care-stat-icon.cyan{color:#0b7da5;background:rgba(32,194,214,0.12)}.care-stat-icon.orange{color:#f97316;background:rgba(249,115,22,0.12)}
.care-stat-copy{min-width:0}.care-stat-copy span{display:block;color:var(--muted);font-size:.84rem;margin-bottom:6px}
.care-stat-copy strong{display:block;font-size:clamp(1.2rem,2vw,1.95rem);line-height:1.08;letter-spacing:-.05em;margin-bottom:8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.care-stat-meta{display:inline-flex;align-items:center;gap:7px;font-size:.8rem;font-weight:700;color:var(--muted)}
.care-stat-meta::before{content:'';width:7px;height:7px;border-radius:999px;background:#d0dbe8}.care-stat-meta.live::before{background:#10b981}.care-stat-meta.alert::before{background:#f97316}
.care-layout{display:grid;grid-template-columns:274px minmax(0,1fr) 342px;gap:18px;align-items:start;width:100%;max-width:100%}
.care-left,.care-center,.care-right{display:grid;gap:18px;min-width:0}.care-center{width:100%}.care-center > form{display:grid;gap:18px;min-width:0;width:100%}.care-card{overflow:hidden;min-width:0;width:100%}.card-pad{padding:18px}
.card-title{font-size:1.08rem;letter-spacing:-.03em}.card-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px}
.ghost-icon-button{width:36px;height:36px;border-radius:12px;border:1px solid rgba(214,226,241,0.92);background:#fff;color:var(--muted);display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
.patient-profile{display:flex;align-items:center;gap:14px;margin-bottom:14px}
.patient-avatar{width:58px;height:58px;border-radius:999px;display:grid;place-items:center;background:linear-gradient(135deg,var(--accent),#1f6eea);color:#fff;font-size:1rem;font-weight:800;flex-shrink:0}
.patient-name{font-size:1.36rem;letter-spacing:-.05em;margin-bottom:6px}.patient-meta{color:var(--muted);font-size:.84rem}
.patient-contact-list,.history-list,.alerts-list,.timeline-list,.steps-list,.record-legend,.financial-summary-grid{display:grid;gap:10px}
.patient-contact{display:flex;align-items:center;gap:10px;color:var(--ink);font-size:.9rem}.patient-contact i{width:18px;color:var(--muted);text-align:center}
.status-pill{display:inline-flex;align-items:center;justify-content:center;min-height:28px;padding:0 10px;border-radius:999px;font-size:.74rem;font-weight:800;white-space:nowrap}
.status-pill.live{color:var(--success);background:rgba(18,161,80,0.12)}.patient-status-wrap{margin:14px 0 16px}
.patient-actions,.record-footer-actions{flex-wrap:wrap}.patient-actions .care-button,.record-footer-actions .care-button{flex:1 1 0}
.history-item,.step-item,.signature-item{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border-radius:16px;background:rgba(247,250,255,0.92);border:1px solid rgba(224,233,244,0.92)}
.history-main,.step-main,.signature-main{display:flex;align-items:center;gap:10px;min-width:0}
.history-main i,.step-main i,.signature-main i{width:16px;color:var(--muted);text-align:center}
.history-copy,.step-copy,.signature-copy{min-width:0}
.history-copy strong,.step-copy strong,.signature-copy strong{display:block;font-size:.9rem;line-height:1.35;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.history-copy span,.step-copy span,.signature-copy span{display:block;color:var(--muted);font-size:.78rem;margin-top:4px}
.history-link{display:inline-flex;align-items:center;gap:8px;margin-top:14px;color:var(--accent-dark);text-decoration:none;font-size:.88rem;font-weight:800}
.alert-item{display:flex;align-items:center;gap:10px;padding:11px 12px;border-radius:14px;font-size:.86rem;font-weight:700}
.alert-item.warning{color:#b45309;background:rgba(251,191,36,0.12);border:1px solid rgba(245,158,11,0.24)}
.alert-item.danger{color:#dc2626;background:rgba(254,226,226,0.78);border:1px solid rgba(248,113,113,0.26)}
.alert-item.info{color:#2563eb;background:rgba(219,234,254,0.68);border:1px solid rgba(96,165,250,0.26)}
.record-card-head{padding:18px 18px 0}
.record-tabs{display:flex;align-items:center;gap:20px;padding:0 18px;border-bottom:1px solid rgba(223,233,244,0.92);overflow-x:auto}
.record-tab{position:relative;padding:0 0 12px;color:var(--muted);font-size:.88rem;font-weight:700;white-space:nowrap;cursor:pointer}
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
.odontogram-shell{display:grid;gap:0;background:#fff;padding:20px 10px;border-radius:20px}
.odontogram-row{display:grid;grid-template-columns:repeat(16,minmax(0,1fr));gap:0;align-items:end}.odontogram-row.lower-arch{align-items:start}
.odontogram-midline{border-top:1px dashed #cbd5e1;margin:14px 0;width:100%}
.tooth-item{display:flex;flex-direction:column;align-items:center;gap:6px;position:relative;cursor:pointer;padding:4px;transition:all .2s;border-radius:8px}
.tooth-item:hover{background:rgba(59,130,246,0.04);transform:translateY(-4px)}.tooth-item.selected{background:rgba(59,130,246,0.08);box-shadow:0 4px 12px rgba(59,130,246,0.15)}
.tooth-item:active{transform:scale(0.92)}
.tooth-figure{width:auto;height:80px;display:block;margin:0 auto;transition:all .2s;filter:brightness(0) saturate(100%) invert(50%) sepia(10%) saturate(300%) hue-rotate(180deg);opacity:.7}
.tooth-item.selected .tooth-figure{filter:brightness(0) saturate(100%) invert(35%) sepia(85%) saturate(2000%) hue-rotate(210deg);opacity:1;transform:scale(1.08)}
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
</style>
