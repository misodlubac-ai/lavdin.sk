#!/usr/bin/env python3
"""
Empirical Challenger M3-1 Test Suite:
Milestone 3 Card Conflict Resolution, DOM Nesting, Syntax & Structural Integrity Verification.

Author: Challenger M3-1 (critic / specialist)
Target Scopes:
  - app/Views/Auth (1 file)
  - app/Views/Employee (11 files)
  - app/Views/Modals (10 files)
  - app/Views/Public (65 files)
  - app/Views/User (36 files)
Total View Templates: 123 files
"""

import os
import re
import subprocess
import sys

ROOT_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), ".."))
os.chdir(ROOT_DIR)

passed_count = 0
failed_count = 0
findings = []

def record(condition: bool, description: str, detail: str = ""):
    global passed_count, failed_count, findings
    if condition:
        print(f"  [PASS] {description}")
        passed_count += 1
    else:
        print(f"  [FAIL] {description} -> {detail}")
        failed_count += 1
        findings.append(f"{description}: {detail}")

print("======================================================================")
print("=== Empirical Challenger M3-1: Milestone 3 Stress Test Suite       ===")
print("======================================================================\n")

# ----------------------------------------------------------------------
# Section 1: Scope Inventory & PHP Syntax Validation (php -l)
# ----------------------------------------------------------------------
print("1. Collecting View Files & Running PHP Syntax Validation (php -l)...")

target_dirs = [
    "app/Views/Auth",
    "app/Views/Employee",
    "app/Views/Modals",
    "app/Views/Public",
    "app/Views/User"
]

all_view_files = []
dir_counts = {}
for td in target_dirs:
    flist = []
    for root, _, files in sorted(os.walk(td)):
        for f in sorted(files):
            if f.endswith(".php"):
                flist.append(os.path.join(root, f))
    dir_counts[td] = len(flist)
    all_view_files.extend(flist)

all_view_files = sorted(all_view_files)

print(f"  Discovered files per directory: {dir_counts}")
record(len(all_view_files) == 123, f"Total M3 view files count is exactly 123 (found {len(all_view_files)})")
record(dir_counts["app/Views/Auth"] == 8, f"Auth files count is 8 (found {dir_counts['app/Views/Auth']})")
record(dir_counts["app/Views/Employee"] == 10, f"Employee files count is 10 (found {dir_counts['app/Views/Employee']})")
record(dir_counts["app/Views/Modals"] == 44, f"Modals files count is 44 (found {dir_counts['app/Views/Modals']})")
record(dir_counts["app/Views/Public"] == 41, f"Public files count is 41 (found {dir_counts['app/Views/Public']})")
record(dir_counts["app/Views/User"] == 20, f"User files count is 20 (found {dir_counts['app/Views/User']})")

syntax_errors = []
for p in all_view_files:
    res = subprocess.run(["php", "-l", p], capture_output=True, text=True)
    if res.returncode != 0:
        syntax_errors.append((p, (res.stderr or res.stdout).strip()))

record(len(syntax_errors) == 0, "All 123 view template files pass php -l validation", f"{syntax_errors}")

# ----------------------------------------------------------------------
# Section 2: DOM Tokenizer & Card Nesting Architecture Analysis
# ----------------------------------------------------------------------
print("\n2. Tokenizing and Analyzing Card Nesting Architecture across all 123 files...")

VOID_ELEMENTS = {
    "area", "base", "br", "col", "embed", "hr", "img", "input",
    "link", "meta", "param", "source", "track", "wbr"
}

CARD_CONTAINER_CLASSES = {
    "card", "glass-card", "sa-glass-card", "dash-card", "res-card",
    "card-lavdin", "card-standard", "card-interactive", "pricing-card",
    "package-card"
}

class DOMTreeChecker:
    def __init__(self, filepath, content):
        self.filepath = filepath
        self.raw_content = content
        self.cleaned_content = self._strip_php(content)
        self.stack = []  # list of (tag, classes, line_num)
        self.nested_conflicts = []
        self.card_modern_nested_in_card_modern = []
        self.card_modern_elements = []  # list of (tag, classes, line_num, ancestors)

    def _strip_php(self, text):
        def replace_with_whitespace(match):
            return re.sub(r"[^\n]", " ", match.group(0))
        return re.sub(r"<\?.*?\?>", replace_with_whitespace, text, flags=re.DOTALL)

    def analyze(self):
        tag_pattern = re.compile(r"<(/?)(\w+)([^>]*)>", re.DOTALL)
        for m in tag_pattern.finditer(self.cleaned_content):
            is_closing = (m.group(1) == "/")
            tag_name = m.group(2).lower()
            attrs_str = m.group(3)
            pos = m.start()
            line_num = self.raw_content.count("\n", 0, pos) + 1

            is_self_closing = attrs_str.rstrip().endswith("/") or (tag_name in VOID_ELEMENTS)

            if is_closing:
                if tag_name in VOID_ELEMENTS:
                    continue
                for i in range(len(self.stack) - 1, -1, -1):
                    if self.stack[i][0] == tag_name:
                        self.stack = self.stack[:i]
                        break
            else:
                cls_match = re.search(r'\bclass\s*=\s*["\']([^"\']*)["\']', attrs_str, re.DOTALL)
                classes = set(cls_match.group(1).split()) if cls_match else set()

                if "card-modern" in classes:
                    ancestor_classes = []
                    for s_tag, s_cls, s_line in self.stack:
                        ancestor_classes.append((s_tag, s_cls, s_line))
                    self.card_modern_elements.append((tag_name, classes, line_num, ancestor_classes))

                    # Check if nested inside card container
                    for s_tag, s_cls, s_line in self.stack:
                        intersect = s_cls.intersection(CARD_CONTAINER_CLASSES)
                        if intersect:
                            self.nested_conflicts.append({
                                "file": self.filepath,
                                "line": line_num,
                                "tag": tag_name,
                                "parent_tag": s_tag,
                                "parent_line": s_line,
                                "parent_classes": list(intersect)
                            })
                            break
                        if "card-modern" in s_cls:
                            self.card_modern_nested_in_card_modern.append({
                                "file": self.filepath,
                                "line": line_num,
                                "tag": tag_name,
                                "parent_tag": s_tag,
                                "parent_line": s_line
                            })

                if not is_self_closing:
                    self.stack.append((tag_name, classes, line_num))

all_nested_conflicts = []
all_card_modern_in_card_modern = []
all_card_modern_found = {}

for p in all_view_files:
    with open(p, "r", encoding="utf-8", errors="ignore") as fh:
        c = fh.read()
    checker = DOMTreeChecker(p, c)
    checker.analyze()
    if checker.nested_conflicts:
        all_nested_conflicts.extend(checker.nested_conflicts)
    if checker.card_modern_nested_in_card_modern:
        all_card_modern_in_card_modern.extend(checker.card_modern_nested_in_card_modern)
    if checker.card_modern_elements:
        all_card_modern_found[p] = checker.card_modern_elements

record(
    len(all_nested_conflicts) == 0,
    "Zero .card-modern nested inside .card, .dash-card, .res-card, or other card containers across all 123 files",
    f"Found {len(all_nested_conflicts)} conflicts: {all_nested_conflicts}"
)

record(
    len(all_card_modern_in_card_modern) == 0,
    "Zero .card-modern nested inside another .card-modern across all 123 files",
    f"Found {len(all_card_modern_in_card_modern)} conflicts: {all_card_modern_in_card_modern}"
)

# ----------------------------------------------------------------------
# Section 3: Global Repositories Check for dash-card-modern & res-card-modern
# ----------------------------------------------------------------------
print("\n3. Scanning Entire app/Views Repository for Deprecated Custom Modern Cards...")

dash_card_modern_files = []
res_card_modern_files = []

for root, _, files in os.walk("app/Views"):
    for f in files:
        if f.endswith(".php"):
            fp = os.path.join(root, f)
            with open(fp, "r", encoding="utf-8", errors="ignore") as fh:
                fc = fh.read()
                if "dash-card-modern" in fc:
                    dash_card_modern_files.append(fp)
                if "res-card-modern" in fc:
                    res_card_modern_files.append(fp)

record(
    len(dash_card_modern_files) == 0,
    "Zero dash-card-modern remaining across ALL view templates in app/Views",
    f"Found in: {dash_card_modern_files}"
)

record(
    len(res_card_modern_files) == 0,
    "Zero res-card-modern remaining across ALL view templates in app/Views",
    f"Found in: {res_card_modern_files}"
)

# ----------------------------------------------------------------------
# Section 4: Standalone Category F Cards Preservation Oracle
# ----------------------------------------------------------------------
print("\n4. Verifying Standalone Modern Cards (Category F) Preservation...")

total_standalone_instances = sum(len(instances) for instances in all_card_modern_found.values())
record(
    total_standalone_instances == 3,
    f"Exact presence of 3 standalone .card-modern instances across all M3 files (found {total_standalone_instances})",
    f"Found: {all_card_modern_found}"
)

booking_file = "app/Views/Public/ECommerce/booking.php"
booking_instances = all_card_modern_found.get(booking_file, [])
record(
    len(booking_instances) == 2,
    f"Public/ECommerce/booking.php contains exactly 2 standalone .card-modern (found {len(booking_instances)})"
)
for tag, classes, line_num, ancestors in booking_instances:
    record(
        len(ancestors) > 0 and not any(set(a[1]).intersection(CARD_CONTAINER_CLASSES) for a in ancestors),
        f"booking.php:{line_num} .card-modern is verified standalone without parent card container"
    )

service_file = "app/Views/Public/ECommerce/service_detail.php"
service_instances = all_card_modern_found.get(service_file, [])
record(
    len(service_instances) == 1,
    f"Public/ECommerce/service_detail.php contains exactly 1 standalone .card-modern (found {len(service_instances)})"
)
for tag, classes, line_num, ancestors in service_instances:
    record(
        len(ancestors) > 0 and not any(set(a[1]).intersection(CARD_CONTAINER_CLASSES) for a in ancestors),
        f"service_detail.php:{line_num} .card-modern is verified standalone without parent card container"
    )

# ----------------------------------------------------------------------
# Section 5: Invariant DOM IDs, Forms, and Interactive Hooks
# ----------------------------------------------------------------------
print("\n5. Testing Invariant DOM IDs, Forms, and Interactive Hooks...")

profile_miscellaneous = "app/Views/Public/Miscellaneous/profile.php"
with open(profile_miscellaneous, "r", encoding="utf-8") as fh:
    prof_content = fh.read()

record(
    'id="profileTopicsWrapper"' in prof_content,
    "Public/Miscellaneous/profile.php preserves DOM ID #profileTopicsWrapper"
)
record(
    'class="card-body p-4 pt-2" id="profileTopicsWrapper"' in prof_content or 'id="profileTopicsWrapper" class="card-body p-4 pt-2"' in prof_content,
    "Public/Miscellaneous/profile.php has card-body p-4 pt-2 cleanly bound to #profileTopicsWrapper"
)

record(
    'id="profilePostsWrapper"' in prof_content,
    "Public/Miscellaneous/profile.php preserves DOM ID #profilePostsWrapper"
)
record(
    'class="card-body p-4 pt-2" id="profilePostsWrapper"' in prof_content or 'id="profilePostsWrapper" class="card-body p-4 pt-2"' in prof_content,
    "Public/Miscellaneous/profile.php has card-body p-4 pt-2 cleanly bound to #profilePostsWrapper"
)

# Auth/register.php
auth_reg_file = "app/Views/Auth/register.php"
with open(auth_reg_file, "r", encoding="utf-8") as fh:
    auth_reg_content = fh.read()

for plan_id in ["plan-free", "plan-starter", "plan-pro", "plan-ultimate", "vm_card", "vm_email"]:
    record(
        f'id="{plan_id}"' in auth_reg_content,
        f"Auth/register.php preserves radio ID #{plan_id}"
    )

# Employee/profile.php
emp_prof_file = "app/Views/Employee/profile.php"
with open(emp_prof_file, "r", encoding="utf-8") as fh:
    emp_prof_content = fh.read()

for emp_id in ["empProfileForm", "empPasswordForm", "empAvatarFileInput", "empProfileSaveBtn", "revokeAllSessionsBtn", "sessionsList"]:
    record(
        f'id="{emp_id}"' in emp_prof_content,
        f"Employee/profile.php preserves ID #{emp_id}"
    )

# Modals
modals_file = "app/Views/Modals/global/global_cropper.php"
with open(modals_file, "r", encoding="utf-8") as fh:
    cropper_content = fh.read()
record('id="globalCropperRatio"' in cropper_content, "global_cropper.php preserves #globalCropperRatio")

sa_roles_modal = "app/Views/Modals/Superadmin_roles_modals.php"
with open(sa_roles_modal, "r", encoding="utf-8") as fh:
    sa_roles_content = fh.read()
record('js-role-perm-row' in sa_roles_content, "Superadmin_roles_modals.php preserves js-role-perm-row class")

# Public eCommerce
gift_card_file = "app/Views/Public/ECommerce/gift_cards.php"
with open(gift_card_file, "r", encoding="utf-8") as fh:
    gc_content = fh.read()
record('id="purchaseGiftCardForm"' in gc_content, "gift_cards.php preserves #purchaseGiftCardForm")

cart_detail_file = "app/Views/Public/ECommerce/cart_detail.php"
with open(cart_detail_file, "r", encoding="utf-8") as fh:
    cd_content = fh.read()
record('Súhrn objednávky' in cd_content and 'K úhrade:' in cd_content, "cart_detail.php order summary intact")

# User dashboard
gamif_file = "app/Views/User/dashboard/gamification_tab.php"
with open(gamif_file, "r", encoding="utf-8") as fh:
    gamif_content = fh.read()
record('class="dash-card-body p-4"' in gamif_content, "gamification_tab.php has dash-card-body p-4")

res_tab_file = "app/Views/User/dashboard/reservations_tab.php"
with open(res_tab_file, "r", encoding="utf-8") as fh:
    res_tab_content = fh.read()
record('class="dash-card-body p-4"' in res_tab_content, "reservations_tab.php has dash-card-body p-4")

# ----------------------------------------------------------------------
# Section 6: Regression Test Suite Execution
# ----------------------------------------------------------------------
print("\n6. Running Full Regression Test Suites...")

regression_suites = [
    "tests/test_campaigns_design.php",
    "tests/test_milestone4_admin_dashboard_decoupling.php",
    "tests/test_milestone2_adaptive_onboarding.php",
    "tests/test_phase_b_compliance_and_seo.php",
    "tests/test_b2b_landing_full.php"
]

for suite in regression_suites:
    res = subprocess.run(["php", suite], capture_output=True, text=True)
    record(res.returncode == 0, f"Regression Suite: {suite}", (res.stderr or res.stdout).strip()[:200])

# ----------------------------------------------------------------------
# Section 7: Adversarial Stress Test: Runtime Execution & Escaped Tokens
# ----------------------------------------------------------------------
print("\n7. Adversarial Stress Testing: Runtime Render & Corrupted Literal Token Detection...")

# Test A: Scan all M3 files for escaped literal single quotes \x27 in PHP code
hex_quote_files = []
for p in all_view_files:
    with open(p, "r", encoding="utf-8", errors="ignore") as fh:
        fc = fh.read()
        if r"\x27" in fc:
            hex_quote_files.append(p)

record(
    len(hex_quote_files) == 0,
    "Zero corrupted hex escape tokens '\\x27' in PHP array keys across all 123 view templates",
    f"Detected in: {hex_quote_files}"
)

# Test B: Runtime execution of packages.php with realistic populated dataset
packages_render_code = """
define('IN_LAVDIN', true);
error_reporting(E_ALL);
ini_set('display_errors', '1');
$company = ['id' => 10, 'name' => 'Top Salón', 'logo' => ''];
$packages = [
    [
        'id' => 1,
        'name' => 'Prémium Balíček',
        'price' => 50.0,
        'description' => '3x strih',
        'items' => [['quantity' => 3, 'service_name' => 'Strih']],
        'validity_days' => 60
    ]
];
ob_start();
include 'app/Views/Public/ECommerce/packages.php';
$html = ob_get_clean();
echo 'SUCCESS: ' . strlen($html);
"""

res_packages = subprocess.run(["php", "-r", packages_render_code], capture_output=True, text=True)
record(
    res_packages.returncode == 0 and "SUCCESS" in res_packages.stdout,
    "Runtime execution of app/Views/Public/ECommerce/packages.php succeeds without fatal errors",
    f"Stderr: {res_packages.stderr.strip() or res_packages.stdout.strip()}"
)

# ----------------------------------------------------------------------
# Summary & Verdict
# ----------------------------------------------------------------------
print("\n======================================================================")
print(f"=== Empirical Challenger M3-1 Results: {passed_count} Passed, {failed_count} Failed ===")
print("======================================================================")

if failed_count == 0:
    print("VERDICT: APPROVE")
    sys.exit(0)
else:
    print("VERDICT: REQUEST_CHANGES")
    print(f"Defects Found ({failed_count}):")
    for f in findings:
        print(f" - {f}")
    sys.exit(1)
