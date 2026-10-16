<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/Core/Classes/JsLoader.php';

use App\Core\Classes\JsLoader;

echo "=== Running JsLoader Edge Cases and Enhancements Test Suite ===\n";

// 1. Root class alias check
assert(class_exists('JsLoader'), 'Root JsLoader class alias must exist');
\JsLoader::reset();
\JsLoader::addVar('test_root', 123);
assert(\JsLoader::getGlobalVars()['test_root'] === 123, 'Root alias addVar failed');
echo "  [PASS] Root class alias \JsLoader functions properly\n";

// 2. Delayed script check
JsLoader::reset();
JsLoader::addDelayedScript('core/cookies.js');
assert(in_array('modules/core/cookies.js', JsLoader::getDelayedScripts(), true), 'Delayed script not resolved');
$late = JsLoader::renderLateScripts();
assert(str_contains($late, 'data-debloat-delay="true"'), 'Debloat delay attribute missing');
assert(str_contains($late, 'cookies.js'), 'cookies.js missing in delayed render');
assert(str_contains($late, 'defer-load.min.js'), 'defer-load script missing');
assert(str_contains($late, 'delay-load.min.js'), 'delay-load script missing');
echo "  [PASS] Delayed scripts and debloat tags render properly\n";

// 3. Delayed external script check
JsLoader::reset();
JsLoader::addDelayedScript('https://cdn.example.com/widget.js');
assert(in_array('https://cdn.example.com/widget.js', JsLoader::getDelayedScripts(), true), 'External delayed script missing');
$lateExt = JsLoader::renderLateScripts();
assert(str_contains($lateExt, 'https://cdn.example.com/widget.js'), 'External delayed script not in late scripts');
echo "  [PASS] Delayed external scripts render properly\n";

// 4. renderEntry with both .js and without .js
JsLoader::reset();
$entryWithout = JsLoader::render('katalog');
assert(!empty($entryWithout), 'render(katalog) should return script tag');
assert(str_contains($entryWithout, 'modules/public/katalog.js'), 'render(katalog) path mismatch');
assert(!str_contains($entryWithout, 'katalog.js.js'), 'render(katalog) created duplicate extension');

JsLoader::reset();
$entryWith = JsLoader::render('katalog.js');
assert(!empty($entryWith), 'render(katalog.js) should return script tag');
assert(str_contains($entryWith, 'modules/public/katalog.js'), 'render(katalog.js) path mismatch');
assert(!str_contains($entryWith, 'katalog.js.js'), 'render(katalog.js) created duplicate extension');
echo "  [PASS] renderEntry handles both bare and .js suffixes without duplicating extension\n";

// 5. Query string handling in renderEntry
JsLoader::reset();
$entryQuery = JsLoader::render('katalog.js?param=xyz');
assert(str_contains($entryQuery, 'modules/public/katalog.js'), 'render with query path mismatch');
assert(str_contains($entryQuery, 'param=xyz'), 'render with query missing query param');
assert(str_contains($entryQuery, 'v='), 'render with query missing version');
echo "  [PASS] renderEntry preserves extra query strings with proper version parameter\n";

// 6. Global vars escaping & incremental rendering
JsLoader::reset();
JsLoader::addVar('xss_test', '</script><script>alert(1)</script>');
$varsHtml = JsLoader::renderLateScripts();
assert(!str_contains($varsHtml, '</script><script>'), 'Unescaped tag in global vars');
assert(str_contains($varsHtml, '\u003C/script\u003E'), 'Improperly escaped tag in global vars');

// Test incremental rendering: newly added var rendered later, old var not repeated
JsLoader::addVar('new_var', 'fresh');
$varsHtml2 = JsLoader::renderLateScripts();
assert(str_contains($varsHtml2, 'fresh'), 'new_var should be rendered in second call');
assert(!str_contains($varsHtml2, 'xss_test'), 'xss_test should NOT be re-rendered in second call');
echo "  [PASS] Global vars JSON escaping and incremental deduplication work\n";

// 7. Aliases and getters/setters symmetry
assert(JsLoader::BOOKING === JsLoader::BOOKING_SCRIPTS);
assert(JsLoader::BOOKING_PAGE_SCRIPTS === JsLoader::BOOKING_SCRIPTS);
assert(JsLoader::PUBLIC_PAGE_SCRIPTS === JsLoader::PUBLIC_SCRIPTS);
assert(JsLoader::TENANT === JsLoader::TENANT_SCRIPTS);
assert(JsLoader::TENANT_PAGE === JsLoader::TENANT_SCRIPTS);
assert(JsLoader::TENANT_PAGE_SCRIPTS === JsLoader::TENANT_SCRIPTS);
assert(JsLoader::getBookingPageScripts() === JsLoader::BOOKING_SCRIPTS);
assert(JsLoader::getPublicPageScripts() === JsLoader::PUBLIC_SCRIPTS);
echo "  [PASS] Constant aliases and getter method symmetry verified\n";

// 8. Dynamic scripts API
JsLoader::reset();
JsLoader::addScript('core/cookies.js');
JsLoader::addScript('https://example.com/analytics.js');
$dyn = JsLoader::getDynamicScripts();
assert(count($dyn) === 2);
assert(in_array('modules/core/cookies.js', $dyn, true));
assert(in_array('https://example.com/analytics.js', $dyn, true));
echo "  [PASS] Dynamic scripts inspection API works\n";

// 9. Edge-case input handling
JsLoader::reset();
JsLoader::addScript('');
JsLoader::addScript('   ');
JsLoader::addDelayedScript('');
assert(empty(JsLoader::getDynamicScripts()), 'Empty script should not be added');
assert(empty(JsLoader::getDelayedScripts()), 'Empty delayed script should not be added');
echo "  [PASS] Empty/whitespace script inputs ignored safely\n";

// 10. URL attribute escaping & XSS prevention
JsLoader::reset();
JsLoader::addScript('https://example.com/malicious.js" onload="alert(1)"');
$maliciousHtml = JsLoader::renderLateScripts();
assert(!str_contains($maliciousHtml, 'onload="alert(1)"'), 'Unescaped script attribute breakout detected');
assert(str_contains($maliciousHtml, '&quot;'), 'Quotes should be HTML entity encoded in attributes');
echo "  [PASS] Script tag URL attributes are properly escaped against XSS breakouts\n";

// 11. Prototype pollution defense
JsLoader::reset();
JsLoader::addVar('__proto__', ['polluted' => true]);
JsLoader::addVar('constructor', ['polluted' => true]);
JsLoader::addVar('prototype', ['polluted' => true]);
JsLoader::addVar('safe_key', 'safe_value');
$protoHtml = JsLoader::renderLateScripts();
assert(!str_contains($protoHtml, '__proto__'), 'Prototype pollution key __proto__ should be blocked');
assert(!str_contains($protoHtml, 'constructor'), 'Dangerous key constructor should be blocked');
assert(!str_contains($protoHtml, 'prototype'), 'Dangerous key prototype should be blocked');
assert(str_contains($protoHtml, 'safe_key'), 'Safe keys should be rendered');
echo "  [PASS] Prototype pollution keys safely rejected in global vars\n";

// 12. Variable mutation rendering
JsLoader::reset();
JsLoader::addVar('status', 'initial');
$mutHtml1 = JsLoader::renderLateScripts();
assert(str_contains($mutHtml1, 'initial'), 'Initial var value not rendered');
JsLoader::addVar('status', 'updated');
$mutHtml2 = JsLoader::renderLateScripts();
assert(str_contains($mutHtml2, 'updated'), 'Updated var value should be emitted on subsequent render');
echo "  [PASS] Variable value updates are correctly rendered on subsequent calls\n";

// 13. Pusher Beams inclusion when logged in
JsLoader::reset();
$GLOBALS['is_logged_in'] = true;
$mainLoggedIn = JsLoader::render('main');
assert(str_contains($mainLoggedIn, 'pusher.min.js'), 'Pusher channels missing for logged in user');
assert(str_contains($mainLoggedIn, 'push-notifications-cdn.js'), 'Pusher Beams SDK missing for logged in user');
unset($GLOBALS['is_logged_in']);
echo "  [PASS] Pusher Beams SDK properly included for logged-in sessions\n";

// 14. Extensionless resolution
JsLoader::reset();
assert(JsLoader::resolveScriptRelativePath('katalog') === 'modules/public/katalog.js', 'Extensionless katalog failed');
assert(JsLoader::resolveScriptRelativePath('core/cookies') === 'modules/core/cookies.js', 'Extensionless core/cookies failed');
$entryExtensionless = JsLoader::render('public/katalog');
assert(str_contains($entryExtensionless, 'modules/public/katalog.js'), 'renderEntry extensionless failed');
echo "  [PASS] Extensionless module paths correctly resolved\n";

// 15. Convenience methods
JsLoader::reset();
JsLoader::addScripts(['core/cookies.js', 'public/katalog.js']);
assert(JsLoader::hasScript('modules/core/cookies.js'), 'hasScript failed');
assert(count(JsLoader::getDynamicScripts()) === 2, 'addScripts batch failed');
JsLoader::addDelayedScripts(['auth/login.js']);
assert(JsLoader::hasScript('modules/auth/login.js'), 'hasScript for delayed failed');
$fmt = JsLoader::formatScriptUrl('modules/core/cookies.js', '42');
assert($fmt === '/assets/js/modules/core/cookies.js?v=42', 'formatScriptUrl failed');
echo "  [PASS] Convenience methods (addScripts, addDelayedScripts, hasScript, formatScriptUrl) function properly\n";

// 16. Bundled scripts list cleanliness
JsLoader::reset();
$GLOBALS['is_booking_page'] = true;
JsLoader::render('main');
$vars = JsLoader::getGlobalVars();
assert(isset($vars['bundled_scripts']), 'bundled_scripts missing in global vars');
assert(in_array('smart_calendar', $vars['bundled_scripts'], true), 'smart_calendar basename should be in bundled_scripts');
assert(!in_array('smart_calendar.js', $vars['bundled_scripts'], true), 'bundled_scripts should not have .js extension');
unset($GLOBALS['is_booking_page']);
echo "  [PASS] bundled_scripts global variable contains clean script identifiers\n";

// 17. hasScript unnormalized and basename resolution
JsLoader::reset();
JsLoader::addScript('core/cookies.js');
assert(JsLoader::hasScript('core/cookies.js'), 'hasScript with original relative path must return true');
assert(JsLoader::hasScript('cookies.js'), 'hasScript with basename must return true');
assert(JsLoader::hasScript('modules/core/cookies.js'), 'hasScript with normalized path must return true');
assert(JsLoader::hasDynamicScript('core/cookies.js'), 'hasDynamicScript must return true');
assert(!JsLoader::hasDelayedScript('core/cookies.js'), 'hasDelayedScript must return false for dynamic script');
echo "  [PASS] hasScript, hasDynamicScript, and hasDelayedScript resolve unnormalized and basename inputs\n";

// 18. formatScriptUrl advanced input variations
JsLoader::reset();
assert(JsLoader::formatScriptUrl('cookies.js', '42') === '/assets/js/modules/core/cookies.js?v=42', 'formatScriptUrl with basename failed');
assert(JsLoader::formatScriptUrl('assets/js/modules/core/cookies.js', '42') === '/assets/js/modules/core/cookies.js?v=42', 'formatScriptUrl with assets/js prefix duplicated path');
assert(JsLoader::formatScriptUrl('/assets/js/modules/core/cookies.js', '42') === '/assets/js/modules/core/cookies.js?v=42', 'formatScriptUrl with leading slash failed');
assert(JsLoader::formatScriptUrl('modules/core/cookies.js?v=99', '42') === '/assets/js/modules/core/cookies.js?v=99', 'formatScriptUrl should not duplicate existing v=');
echo "  [PASS] formatScriptUrl handles basenames, redundant prefixes, and preserves existing version parameters\n";

// 19. resolveScriptRelativePath extensionless and vendor aliases
JsLoader::reset();
assert(JsLoader::resolveScriptRelativePath('modules/core/cookies') === 'modules/core/cookies.js', 'Extensionless path under modules/ failed');
assert(JsLoader::resolveScriptRelativePath('core/defer-load') === 'core/defer-load.min.js', 'core/defer-load failed');
assert(JsLoader::resolveScriptRelativePath('defer-load') === 'core/defer-load.min.js', 'defer-load bare failed');
assert(JsLoader::resolveScriptRelativePath('core/delay-load') === 'core/delay-load.min.js', 'core/delay-load failed');
assert(JsLoader::resolveScriptRelativePath('chart') === 'minified/chart.js', 'chart alias failed');
assert(JsLoader::resolveScriptRelativePath('chart.min') === 'minified/chart.min.js', 'chart.min alias failed');
assert(JsLoader::resolveScriptRelativePath('bootstrap.bundle') === 'minified/bootstrap.bundle.min.js', 'bootstrap.bundle alias failed');
assert(JsLoader::resolveScriptRelativePath('cropper') === 'minified/cropper.min.js', 'cropper alias failed');
echo "  [PASS] resolveScriptRelativePath handles extensionless modules, debloat variants, and vendor aliases\n";

// 20. Debloat loader scripts duplicate injection prevention
JsLoader::reset();
JsLoader::addDelayedScript('auth/login.js');
$firstLate = JsLoader::renderLateScripts();
assert(str_contains($firstLate, 'defer-load.min.js'), 'defer-load missing in first late render');
JsLoader::addDelayedScript('auth/join.js');
$secondLate = JsLoader::renderLateScripts();
assert(str_contains($secondLate, 'join.js'), 'join.js missing in second late render');
assert(!str_contains($secondLate, 'defer-load.min.js'), 'defer-load duplicated in second late render');
assert(!str_contains($secondLate, 'debloatConfig'), 'debloatConfig duplicated in second late render');
echo "  [PASS] Debloat runtime scripts are never duplicated across multiple renderLateScripts calls\n";

// 21. Non-serializable variables in addVar
JsLoader::reset();
JsLoader::addVar('fn', function () {
    return 1;
});
JsLoader::addVar('safe_num', 42);
$varsRender = JsLoader::renderLateScripts();
assert(str_contains($varsRender, '"safe_num":42'), 'safe_num should be rendered despite un-serializable closure');
echo "  [PASS] Global vars renderer gracefully handles un-serializable objects without crashing\n";

// 22. Prototype pollution with mixed-case and whitespace
JsLoader::reset();
JsLoader::addVar(' Constructor ', ['polluted' => true]);
JsLoader::addVar('__PROTO__', ['polluted' => true]);
JsLoader::addVar('Prototype', ['polluted' => true]);
JsLoader::addVar('', 'empty_val');
JsLoader::addVar('   ', 'whitespace_val');
JsLoader::addVar('valid_key', 'valid_val');
$protoRender = JsLoader::renderLateScripts();
assert(!str_contains($protoRender, 'Constructor'), 'Mixed-case constructor bypassed prototype protection');
assert(!str_contains($protoRender, '__PROTO__'), 'Uppercase __PROTO__ bypassed prototype protection');
assert(!str_contains($protoRender, 'Prototype'), 'Titlecase Prototype bypassed prototype protection');
assert(str_contains($protoRender, 'valid_key'), 'valid_key should be rendered');
echo "  [PASS] Case-insensitive prototype pollution and empty keys safely blocked\n";

// 23. Variable helper methods (addVars, getVar, hasVar, removeVar)
JsLoader::reset();
JsLoader::addVars(['a' => 1, 'b' => 2]);
assert(JsLoader::hasVar('a'), 'hasVar a failed');
assert(JsLoader::getVar('b') === 2, 'getVar b failed');
assert(JsLoader::getVar('c', 'default') === 'default', 'getVar default fallback failed');
JsLoader::removeVar('a');
assert(!JsLoader::hasVar('a'), 'removeVar a failed');
echo "  [PASS] Variable helper methods (addVars, getVar, hasVar, removeVar) function properly\n";

// 24. External URL support in renderEntry
JsLoader::reset();
$extRender = JsLoader::render('https://cdn.example.com/external-lib.js');
assert(str_contains($extRender, 'https://cdn.example.com/external-lib.js'), 'renderEntry external URL failed');
assert(JsLoader::isScriptRendered('https://cdn.example.com/external-lib.js'), 'isScriptRendered external URL failed');
$extRenderDup = JsLoader::render('https://cdn.example.com/external-lib.js');
assert($extRenderDup === '', 'renderEntry external URL should be deduplicated on subsequent call');
echo "  [PASS] renderEntry supports external script URLs with deduplication\n";

// 25. Constant symmetry for PUBLIC and BOOKING aliases
assert(JsLoader::PUBLIC === JsLoader::PUBLIC_SCRIPTS, 'PUBLIC constant alias mismatch');
assert(JsLoader::PUBLIC_PAGE === JsLoader::PUBLIC_SCRIPTS, 'PUBLIC_PAGE constant alias mismatch');
assert(JsLoader::BOOKING_PAGE === JsLoader::BOOKING_SCRIPTS, 'BOOKING_PAGE constant alias mismatch');
echo "  [PASS] Constant aliases PUBLIC, PUBLIC_PAGE, and BOOKING_PAGE match canonical definitions\n";

// 26. getRenderedScripts API inspection
JsLoader::reset();
JsLoader::addScript('core/cookies.js');
JsLoader::renderLateScripts();
$rendered = JsLoader::getRenderedScripts();
assert(is_array($rendered) && !empty($rendered), 'getRenderedScripts returned empty list');
assert(in_array('cookies.js', $rendered, true), 'cookies.js missing in rendered list');
echo "  [PASS] getRenderedScripts introspection API works properly\n";

echo "ALL 26 EDGE CASE TESTS PASSED SUCCESSFULLY!\n";
