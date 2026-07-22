# Implementation Plan - Milestone 5: Odontograma e Exames

Implement the interactive SVG odontogram, lateral detail drawer with dental history (exams, treatment plans, evolution history, conditions), sync tooth conditions to pivot tables, and implement the "Exames" tab with upload functionality and tooth mapping.

## User Review Required

> [!IMPORTANT]
> **Tooth SVG Coloring**: Instead of using static image files which cannot be styled, we will inline the SVGs dynamically using PHP. This allows us to use CSS styles (`fill: <color>`) to color each tooth directly based on its conditions and status.
>
> **Global Odontograma State vs Consultation Draft**:
> 1. The `AtendimentoRegistro` model continues to store a JSON draft snapshot of the odontogram state for the specific consultation.
> 2. When the user clicks "Salvar rascunho" or "Finalizar atendimento", the system will synchronize the tooth conditions and observations directly to the database tables `odontograma` and `odontograma_condicoes` for persistent historical patient tracking.
> 3. When starting a new consultation, the previous persistent state is preloaded.

## Open Questions

None. The database migrations and designs are fully aligned with the requirements.

## Proposed Changes

### Backend Controllers and Routing

#### [MODIFY] [AtendimentoController.php](file:///c:/xampp/htdocs/dental/app/Http/Controllers/Web/AtendimentoController.php)
- Update `prepareViewData` to:
  - Load available conditions (`ConfiguracaoCondicao`).
  - Load patient exams (`Exame`) with their types and files.
  - Fetch all exam types (`ConfiguracaoExame`) for the dropdown.
  - Initialize the odontogram map from the persistent database tables (`odontograma` & `odontograma_condicoes`) if no consultation record (`AtendimentoRegistro`) is present yet.
- Update `save` to:
  - Save the selected conditions to the `odontograma` and `odontograma_condicoes` pivot tables for the patient.
  - Properly format and clean up deleted teeth records.
- Implement `denteDetalhes(int $pacienteId, int $denteNumero)`:
  - Query and return JSON data for a specific tooth:
    - Current conditions.
    - Requested exams.
    - Treatment plan items (`PlanoTratamentoItem`) matching the tooth.
    - Evolution history (past final appointments with notes/procedures for this tooth).
- Implement `storeExame`, `updateExame`, and `destroyExame` to support creation, updates, status changes, and file uploads (pdf, images) up to 15MB.

#### [MODIFY] [web.php](file:///c:/xampp/htdocs/dental/routes/web.php)
- Add route for `/atendimento/dente-detalhes/{paciente}/{dente}`.
- Add routes for exam CRUD:
  - `POST /atendimento/{consulta}/exame`
  - `POST /atendimento/{consulta}/exame/{exame}/update`
  - `DELETE /atendimento/{consulta}/exame/{exame}`

---

### View Templates

#### [MODIFY] [index.blade.php](file:///c:/xampp/htdocs/dental/resources/views/atendimento/index.blade.php)
- Add "Exames" tab in the navigation bar.
- Add the `tab-exames` pane container.
- Map and inject selected condition codes into `$upperTeeth`, `$lowerTeeth`, etc., so they are rendered as CSS classes on the `.tooth-item` container on initial load.

#### [NEW] [tab-exames.blade.php](file:///c:/xampp/htdocs/dental/resources/views/atendimento/partials/tab-exames.blade.php)
- Create a UI to display existing exams with their status, dates, description, and attached files (with download links).
- Include an inline form/modal to add new exams or edit existing ones, including a dropdown for exam types (`configuracoes_exames`), tooth number selection (optional), and file input.

#### [MODIFY] [tooth-panel.blade.php](file:///c:/xampp/htdocs/dental/resources/views/atendimento/partials/tooth-panel.blade.php)
- Replace the text input "Condição" with a checkbox checklist of all configured conditions (`ConfiguracaoCondicao`).
- Add sections to display:
  - **Exames do dente**: List of exams for this tooth, with a quick link to request a new exam.
  - **Plano de tratamento**: Proposed procedures for this tooth.
  - **Histórico de evoluções**: Chronological list of notes/procedures from past appointments.

#### [MODIFY] [tooth-svg.blade.php](file:///c:/xampp/htdocs/dental/resources/views/atendimento/partials/tooth-svg.blade.php)
- Inline the SVG contents dynamically using `file_get_contents()` and regex cleanup to strip the XML wrapper and inject CSS classes, enabling color manipulation.

#### [MODIFY] [styles.blade.php](file:///c:/xampp/htdocs/dental/resources/views/atendimento/partials/styles.blade.php)
- Define CSS fill overrides for each condition class (e.g. `.cond-carie_mesial`, `.cond-restaurado`, `.cond-ausente`).
- Add layout styling for the drawer's conditions checklist, exams list, plan list, and evolution timeline.

#### [MODIFY] [scripts.blade.php](file:///c:/xampp/htdocs/dental/resources/views/atendimento/partials/scripts.blade.php)
- In `openToothPanel`:
  - Fetch detailed tooth info (exams, plans, evolutions) from the new AJAX endpoint.
  - Render lists dynamically inside the Drawer.
  - Populate checkboxes based on current conditions (merging local draft changes with DB values).
- In `saveToothPanel`:
  - Gather all checked condition IDs/codes.
  - Update the local `od` JSON map and classes on the tooth elements.
- Implement Javascript functions to handle AJAX exam creation and deletion.

## Verification Plan

### Automated Tests
Verify that pages render correctly and compile without errors:
- Execute `php artisan route:list` to verify the new routes.
- Execute `php artisan config:clear` and run tests if any exist.

### Manual Verification
1. Open the appointment page.
2. Select a tooth in the Odontograma.
3. Verify that the Drawer shows:
   - Checkbox checklist of conditions.
   - Dynamic sections for exams, plans, and evolutions.
4. Check some conditions (e.g. Cárie Mesial, Restaurado) and click "Salvar dente".
5. Verify the tooth colors update immediately in the SVG.
6. Click "Salvar rascunho" or "Finalizar" and verify that conditions are synced to the database.
7. Open the "Exames" tab:
   - Add a new exam, attach a PDF or image, and optionally link to a tooth.
   - Verify it displays in the exams list and shows inside that tooth's Drawer.
