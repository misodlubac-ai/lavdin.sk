<?php



/**
 * View: Tools/minifier
 * CSS Minifier Developer Tool
 *
 * Architectural Role:
 * Developer utility interface for compiling and minifying CSS stylesheets via external API.
 *
 * Layout Mode:
 * Rendered as an included developer utility fragment or standalone tool page.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\SettingsController or developer tools panel via View::render().
 *
 * Layout & Partial Dependencies:
 * - Form Security: csrf_field() CSRF token injection
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $minified              Resulting minified CSS code from API execution
 * @var string         $input                 Raw CSS input string submitted via POST form
 */
$minified = '';
$input = $_POST['input'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($input)) {
    $url = 'https://www.toptal.com/developers/cssminifier/api/raw';

    $ch = curl_init();
    curl_setopt_array($ch, [
      CURLOPT_URL => $url,
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_POST => true,
      CURLOPT_HTTPHEADER => ["Content-Type: application/x-www-form-urlencoded"],
      CURLOPT_POSTFIELDS => http_build_query(["input" => $input])
    ]);

    $minified = curl_exec($ch);
}
?>
<div class="mt-4 pt-4 border-top">
  <h6 class="fw-bold mb-3"><i class="fas fa-compress-arrows-alt text-primary me-2"></i> CSS Minifier Tool</h6>
  <form method="POST">
    <div class="mb-3">
      <textarea name="input" id="css-input" class="form-control font-monospace" style="font-size: 13px;" rows="8"
        placeholder="body { color: red; }"><?= htmlspecialchars($input) ?></textarea>
      <?php csrf_field(); ?>
    </div>
    <button type="submit" class="btn btn-primary w-100">
      <i class="fas fa-magic me-1"></i> Minify CSS
    </button>
  </form>

  <?php if ($minified): ?>
    <div class="mt-4 p-3 rounded border">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="mb-0 fw-bold text-success">Minified Output:</h6>
        <button id="Minifyker" type="button" class="btn btn-sm btn-success">
          <i class="fas fa-copy me-1"></i> Copy
        </button>
      </div>
      <textarea readonly id="minified-output" class="form-control font-monospace" style="font-size: 13px;"
        rows="6"><?= htmlspecialchars($minified) ?></textarea>
    </div>
  <?php endif; ?>
</div>