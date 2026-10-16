# HTML & Template Guardrails

## 1. Single Attribute Invariant
- Never render duplicate attributes (`class`, `id`, `name`) on the same HTML tag.
- When adding utility classes (e.g., `rounded-3`, `shadow-sm`), merge them into the existing `class="..."` attribute string rather than appending a secondary `class="..."`.

## 2. Phrasing Content & `<label>` Structure
- `<label>` elements must only contain phrasing content (inline elements like `<span>`, `<strong>`, `<i>`).
- Do NOT wrap block elements (`<div>`, `<p>`, `<ul>`, `<h5>`, `<h6>`) inside `<label>`.
- To make an entire card clickable for a radio/checkbox, wrap the card in `<div class="position-relative">` and apply `<label class="stretched-link" for="...">`.

## 3. Bootstrap Grid Direct Children
- The direct children of any element with class `.row` must ALWAYS be a column (`.col`, `.col-*`) or a recognized grid utility (`.w-100`, `.clearfix`).
- Never place `.card`, `.alert`, or generic `<div>` directly under `.row`.

## 4. PHP Template String Interpolation
- Never write nested short-echo tags inside PHP strings: `<?= "... <?= \$val ?> ..." ?>`.
- Use standard template control structures:
  ```php
  <?php if (!empty($val)): ?>
      <span><?= htmlspecialchars($val); ?></span>
  <?php endif; ?>
  ```

## 5. Accessibility Minimums
- All `<img>` tags must feature a descriptive `alt` attribute (or `alt=""` if strictly decorative).
- All icon-only `<button>` and `<a>` elements (e.g. `<button><i class="fas fa-trash"></i></button>`) must provide an accessible name via `aria-label` or `title`.

## 6. Form Validation & Input State Guardrails
- **Immutable Field Identification:** Never rely solely on `input.type === 'password'` to apply password validation rules when password visibility toggle buttons exist (which toggle `type` between `'password'` and `'text'`). Always identify password fields by immutable attributes such as ID (`cust-pass`, `company_password`) or `autocomplete="new-password"`.
- **Symmetrical Validation States:** Always provide symmetrical styling and messaging for both invalid (`.is-invalid` with red alert) and valid (`.is-valid` with green approved message) states.
- **Multi-Step Wizard Progression Guard:** Wizard step navigation (`.c-next`) must strictly validate all required inputs in the active step and reject navigation if any field fails validation.

