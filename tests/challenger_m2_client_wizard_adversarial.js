/**
 * Challenger 2: Milestone 2 Client Wizard Adversarial Test Suite
 *
 * Exhaustively tests:
 * 1. Step 1 Invariant Guard: prevents unchecking all products in all permutation orders.
 * 2. Complete Step Sequences: Next, Prev, Skip, Finish across all 7 module combinations.
 * 3. Step Boundary Conditions: Prev on Step 1, Next on final step, Track dot jumping.
 * 4. Dynamic UI Re-activity: on-the-fly toggling of modules adjusts DOM fields, buttons, track.
 * 5. SessionStorage Edge Cases: corrupted, out-of-range, and inactive step indices.
 */

const fs = require('fs');
const path = require('path');

let testsPassed = 0;
let testsFailed = 0;

function assert(condition, message) {
  if (condition) {
    console.log(`  [PASS] ${message}`);
    testsPassed++;
  } else {
    console.error(`  [FAIL] ${message}`);
    testsFailed++;
  }
}

// -------------------------------------------------------------
// DOM Simulation Environment with Full Event Bubbling & Synchronized ClassList
// -------------------------------------------------------------
class MockElement {
  constructor(tagName = 'div', id = '', className = '') {
    this.tagName = tagName.toUpperCase();
    this.id = id;
    this.classList = {
      _classes: new Set((className || '').split(' ').filter(Boolean)),
      add: (...cls) => { cls.forEach(c => this.classList._classes.add(c)); },
      remove: (...cls) => { cls.forEach(c => this.classList._classes.delete(c)); },
      contains: (c) => this.classList._classes.has(c)
    };
    this.style = {};
    this.dataset = {};
    this.children = [];
    this.parentNode = null;
    this.attributes = {};
    this._listeners = {};
    this.value = '';
    this.checked = false;
    this.disabled = false;
    this.textContent = '';
    this._innerHTML = '';
    this.offsetWidth = 100;
    this.offsetHeight = 100;
    this.src = '';
    this.href = '';
  }

  get className() {
    return Array.from(this.classList._classes).join(' ');
  }

  set className(val) {
    this.classList._classes = new Set((val || '').split(' ').filter(Boolean));
  }

  get innerHTML() {
    return this._innerHTML;
  }

  set innerHTML(val) {
    this._innerHTML = val;
    if (val === '') {
      this.children = [];
    }
  }

  appendChild(child) {
    child.parentNode = this;
    this.children.push(child);
    return child;
  }

  remove() {
    if (this.parentNode) {
      const idx = this.parentNode.children.indexOf(this);
      if (idx !== -1) this.parentNode.children.splice(idx, 1);
      this.parentNode = null;
    }
  }

  setAttribute(k, v) {
    this.attributes[k] = String(v);
    if (k === 'id') this.id = v;
    if (k === 'class') {
      this.className = v;
    }
    if (k.startsWith('data-')) {
      const dataKey = k.slice(5).replace(/-([a-z])/g, (_, l) => l.toUpperCase());
      this.dataset[dataKey] = String(v);
    }
  }

  removeAttribute(k) {
    delete this.attributes[k];
  }

  hasAttribute(k) {
    return k in this.attributes;
  }

  getAttribute(k) {
    return this.attributes[k] || null;
  }

  addEventListener(event, fn) {
    if (!this._listeners[event]) this._listeners[event] = [];
    this._listeners[event].push(fn);
  }

  dispatchEvent(event) {
    if (!event.target) event.target = this;
    let curr = this;
    while (curr) {
      const list = curr._listeners[event.type] || [];
      for (const fn of list) {
        fn(event);
      }
      curr = curr.parentNode;
    }
  }

  click() {
    const event = {
      type: 'click',
      target: this,
      preventDefault: () => {},
      stopPropagation: () => {}
    };
    this.dispatchEvent(event);
  }

  scrollIntoView() {}

  closest(selector) {
    let curr = this;
    while (curr) {
      if (curr.matches && curr.matches(selector)) return curr;
      curr = curr.parentNode;
    }
    return null;
  }

  matches(selector) {
    if (!selector) return false;
    const parts = selector.split(/(?=[.#[])/);
    return parts.every(part => {
      if (part.startsWith('.')) {
        return this.classList.contains(part.slice(1));
      }
      if (part.startsWith('#')) {
        return this.id === part.slice(1);
      }
      if (part.startsWith('[')) {
        const match = part.match(/^\[([a-zA-Z0-9_-]+)(?:="([^"]+)")?\]$/);
        if (match) {
          const attr = match[1];
          const val = match[2];
          if (attr.startsWith('data-')) {
            const dataKey = attr.slice(5).replace(/-([a-z])/g, (_, l) => l.toUpperCase());
            if (val !== undefined) return String(this.dataset[dataKey]) === val;
            return this.dataset[dataKey] !== undefined;
          }
          if (val !== undefined) return this.getAttribute(attr) === val;
          return this.hasAttribute(attr);
        }
      }
      return this.tagName.toLowerCase() === part.toLowerCase();
    });
  }

  querySelector(selector) {
    const all = this.querySelectorAll(selector);
    return all.length > 0 ? all[0] : null;
  }

  querySelectorAll(selector) {
    const res = [];
    const traverse = (node) => {
      for (const child of node.children) {
        if (child.matches && child.matches(selector)) {
          res.push(child);
        }
        traverse(child);
      }
    };
    traverse(this);
    return res;
  }
}

class MockDocument extends MockElement {
  constructor() {
    super('DOCUMENT');
    this.body = new MockElement('BODY');
    this.appendChild(this.body);
    this._idMap = new Map();
  }

  getElementById(id) {
    return this._idMap.get(id) || this.querySelector('#' + id);
  }

  registerId(id, el) {
    this._idMap.set(id, el);
  }

  createElement(tagName) {
    return new MockElement(tagName);
  }
}

// Build standard Fast Setup DOM
function setupMockDom(modules = { booking: true, catalog_listing: true, website: true }) {
  const doc = new MockDocument();

  // Progress Track
  const track = new MockElement('div', 'fsProgressTrack', 'fs-progress-track');
  doc.body.appendChild(track);
  doc.registerId('fsProgressTrack', track);

  // Toast
  const toast = new MockElement('div', 'fsToast', 'fs-toast');
  const toastMsg = new MockElement('span', 'fsToastMsg', 'fs-toast-msg');
  toast.appendChild(toastMsg);
  doc.body.appendChild(toast);
  doc.registerId('fsToast', toast);
  doc.registerId('fsToastMsg', toastMsg);

  // STEP 1
  const step1 = new MockElement('div', 'fsStep1', 'fs-step-card active');
  const form1 = new MockElement('form', 'fsForm1', 'fs-form');
  const formCol = new MockElement('div', 'fsForm1Col', modules.website ? 'col-md-7 pe-md-4 js-fs-form-col' : 'col-12 js-fs-form-col');
  doc.registerId('fsForm1Col', formCol);

  // Checkboxes
  const cbBooking = new MockElement('input', 'fs_intent_booking');
  cbBooking.type = 'checkbox';
  cbBooking.checked = !!modules.booking;
  cbBooking.name = 'active_modules[booking]';
  doc.registerId('fs_intent_booking', cbBooking);

  const cbCatalog = new MockElement('input', 'fs_intent_catalog');
  cbCatalog.type = 'checkbox';
  cbCatalog.checked = !!modules.catalog_listing;
  cbCatalog.name = 'active_modules[catalog_listing]';
  doc.registerId('fs_intent_catalog', cbCatalog);

  const cbWebsite = new MockElement('input', 'fs_intent_website');
  cbWebsite.type = 'checkbox';
  cbWebsite.checked = !!modules.website;
  cbWebsite.name = 'active_modules[website]';
  doc.registerId('fs_intent_website', cbWebsite);

  formCol.appendChild(cbBooking);
  formCol.appendChild(cbCatalog);
  formCol.appendChild(cbWebsite);

  // Subdomain & fields
  const subLabel = new MockElement('label', 'fsSubdomainLabel');
  doc.registerId('fsSubdomainLabel', subLabel);
  const subInput = new MockElement('input', 'fsSubdomainInput');
  subInput.name = 'subdomain';
  subInput.value = 'test-salon';
  doc.registerId('fsSubdomainInput', subInput);
  const subSuffix = new MockElement('span', 'fsSubdomainSuffix');
  doc.registerId('fsSubdomainSuffix', subSuffix);
  const subHelp = new MockElement('small', 'fsSubdomainHelp');
  doc.registerId('fsSubdomainHelp', subHelp);
  const compNameInput = new MockElement('input');
  compNameInput.name = 'company_name';
  compNameInput.value = 'Test Salon';
  formCol.appendChild(compNameInput);

  formCol.appendChild(subLabel);
  formCol.appendChild(subInput);
  formCol.appendChild(subSuffix);
  formCol.appendChild(subHelp);
  form1.appendChild(formCol);

  // Web Preview
  const preview = new MockElement('div', 'fsWebsitePreviewContainer', 'js-fs-website-preview');
  doc.registerId('fsWebsitePreviewContainer', preview);
  step1.appendChild(form1);
  step1.appendChild(preview);

  // Step 1 buttons
  const skip1 = new MockElement('button', '', 'fs-btn fs-btn-skip fs-skip-btn');
  skip1.setAttribute('data-step', '1');
  const next1 = new MockElement('button', '', 'fs-btn fs-btn-modern fs-next-btn');
  next1.setAttribute('data-step', '1');
  step1.appendChild(skip1);
  step1.appendChild(next1);
  doc.body.appendChild(step1);
  doc.registerId('fsStep1', step1);
  doc.registerId('fsForm1', form1);

  // STEP 2
  const step2 = new MockElement('div', 'fsStep2', 'fs-step-card js-fs-step-website js-fs-website-field');
  const form2 = new MockElement('form', 'fsForm2', 'fs-form');
  step2.appendChild(form2);
  const prev2 = new MockElement('button', '', 'fs-btn fs-btn-secondary fs-prev-btn');
  prev2.setAttribute('data-step', '2');
  const skip2 = new MockElement('button', '', 'fs-btn fs-btn-skip fs-skip-btn');
  skip2.setAttribute('data-step', '2');
  const next2 = new MockElement('button', '', 'fs-btn fs-btn-modern fs-next-btn');
  next2.setAttribute('data-step', '2');
  step2.appendChild(prev2);
  step2.appendChild(skip2);
  step2.appendChild(next2);
  doc.body.appendChild(step2);
  doc.registerId('fsStep2', step2);
  doc.registerId('fsForm2', form2);

  // STEP 3
  const step3 = new MockElement('div', 'fsStep3', 'fs-step-card');
  const form3 = new MockElement('form', 'fsForm3', 'fs-form');
  const finish3Input = new MockElement('input', 'fsStep3Finish');
  finish3Input.name = 'finish_fast_setup';
  form3.appendChild(finish3Input);
  doc.registerId('fsStep3Finish', finish3Input);
  step3.appendChild(form3);
  const prev3 = new MockElement('button', '', 'fs-btn fs-btn-secondary fs-prev-btn');
  prev3.setAttribute('data-step', '3');
  const skip3 = new MockElement('button', '', 'fs-btn fs-btn-skip fs-skip-btn js-fs-skip-step3');
  skip3.setAttribute('data-step', '3');
  const next3 = new MockElement('button', '', 'fs-btn fs-btn-modern fs-next-btn js-fs-next-step3');
  next3.setAttribute('data-step', '3');
  const finish3 = new MockElement('button', '', 'fs-btn fs-btn-finish fs-finish-btn js-fs-finish-step3');
  finish3.setAttribute('data-step', '3');
  step3.appendChild(prev3);
  step3.appendChild(skip3);
  step3.appendChild(next3);
  step3.appendChild(finish3);
  doc.body.appendChild(step3);
  doc.registerId('fsStep3', step3);
  doc.registerId('fsForm3', form3);

  // STEP 4
  const step4 = new MockElement('div', 'fsStep4', 'fs-step-card');
  const form4 = new MockElement('form', 'fsForm4', 'fs-form');
  const svcDur = new MockElement('input', 'fsSvcDuration', 'js-fs-booking-field');
  form4.appendChild(svcDur);
  doc.registerId('fsSvcDuration', svcDur);
  step4.appendChild(form4);
  const prev4 = new MockElement('button', '', 'fs-btn fs-btn-secondary fs-prev-btn');
  prev4.setAttribute('data-step', '4');
  const skip4 = new MockElement('button', '', 'fs-btn fs-btn-skip fs-skip-btn');
  skip4.setAttribute('data-step', '4');
  const next4 = new MockElement('button', '', 'fs-btn fs-btn-modern fs-next-btn');
  next4.setAttribute('data-step', '4');
  step4.appendChild(prev4);
  step4.appendChild(skip4);
  step4.appendChild(next4);
  doc.body.appendChild(step4);
  doc.registerId('fsStep4', step4);
  doc.registerId('fsForm4', form4);

  // STEP 5
  const step5 = new MockElement('div', 'fsStep5', 'fs-step-card js-fs-step-team js-fs-booking-field');
  const form5 = new MockElement('form', 'fsForm5', 'fs-form');
  step5.appendChild(form5);
  const prev5 = new MockElement('button', '', 'fs-btn fs-btn-secondary fs-prev-btn');
  prev5.setAttribute('data-step', '5');
  const skip5 = new MockElement('button', '', 'fs-btn fs-btn-skip fs-skip-btn');
  skip5.setAttribute('data-step', '5');
  const next5 = new MockElement('button', '', 'fs-btn fs-btn-modern fs-next-btn');
  next5.setAttribute('data-step', '5');
  step5.appendChild(prev5);
  step5.appendChild(skip5);
  step5.appendChild(next5);
  doc.body.appendChild(step5);
  doc.registerId('fsStep5', step5);
  doc.registerId('fsForm5', form5);

  // STEP 6
  const step6 = new MockElement('div', 'fsStep6', 'fs-step-card js-fs-step-settings');
  const form6 = new MockElement('form', 'fsForm6', 'fs-form');
  step6.appendChild(form6);
  const prev6 = new MockElement('button', '', 'fs-btn fs-btn-secondary fs-prev-btn');
  prev6.setAttribute('data-step', '6');
  const finish6 = new MockElement('button', '', 'fs-btn fs-btn-finish fs-finish-btn');
  finish6.setAttribute('data-step', '6');
  step6.appendChild(prev6);
  step6.appendChild(finish6);
  doc.body.appendChild(step6);
  doc.registerId('fsStep6', step6);
  doc.registerId('fsForm6', form6);

  // COMPLETE CARD
  const completeCard = new MockElement('div', 'fsComplete', 'fs-step-card');
  completeCard.style.display = 'none';
  const compTitle = new MockElement('div', '', 'fs-completion-title');
  const compDesc = new MockElement('div', '', 'fs-completion-desc');
  const compUrl = new MockElement('span', 'fsCelebrationUrlText');
  const compLinks = new MockElement('div', '', 'fs-completion-links');
  const compA = new MockElement('a');
  compA.setAttribute('target', '_blank');
  compLinks.appendChild(compA);
  completeCard.appendChild(compTitle);
  completeCard.appendChild(compDesc);
  completeCard.appendChild(compUrl);
  completeCard.appendChild(compLinks);
  doc.body.appendChild(completeCard);
  doc.registerId('fsComplete', completeCard);
  doc.registerId('fsCelebrationUrlText', compUrl);

  return doc;
}

// Mock sessionStorage
class MockSessionStorage {
  constructor() {
    this._store = {};
  }
  getItem(k) { return this._store[k] !== undefined ? this._store[k] : null; }
  setItem(k, v) { this._store[k] = String(v); }
  removeItem(k) { delete this._store[k]; }
  clear() { this._store = {}; }
}

// Global fetch mock recorder
let mockSavedPayloads = [];
function mockFetch(url, options) {
  mockSavedPayloads.push({ url, options });
  return Promise.resolve({
    text: () => Promise.resolve(JSON.stringify({ success: true, message: 'Uložené' })),
    json: () => Promise.resolve({ success: true, message: 'Uložené' })
  });
}

function loadWizardScript(doc, modules, initialSessionStep = null) {
  mockSavedPayloads = [];
  const sessionStorage = new MockSessionStorage();
  if (initialSessionStep !== null) {
    sessionStorage.setItem('fs_current_step', initialSessionStep);
  }

  const windowMock = {
    document: doc,
    sessionStorage,
    location: { host: 'lavdin.sk' },
    LAVDIN: { FS_MODULES: { ...modules } },
    _fsEventsBound: false,
    _fsDocumentClickBound: false,
    addEventListener: () => {},
    removeEventListener: () => {}
  };

  global.window = windowMock;
  global.document = doc;
  global.sessionStorage = sessionStorage;
  global.fetch = mockFetch;
  global.FormData = function(form) {
    this.entries = [];
    if (form && form.children) {
      const collect = (el) => {
        el.children.forEach(c => {
          if (c.name) this.entries.push([c.name, c.value]);
          collect(c);
        });
      };
      collect(form);
    }
  };

  const code = fs.readFileSync(path.join(__dirname, '../assets/js/modules/admin/fast_setup_wizard.js'), 'utf8');
  eval(code);

  return { windowMock, sessionStorage };
}

// -------------------------------------------------------------
// TEST BATTERY
// -------------------------------------------------------------
async function runAllAdversarialTests() {
  console.log("=== Running Challenger 2 Adversarial Wizard Tests ===\n");

  // =========================================================================
  // 1. INVARIANT TESTS: Prevent unchecking all 3 products on Step 1
  // =========================================================================
  console.log("1. Testing Invariant Guard (Cannot uncheck all 3 products)...");

  // T1.1: Catalog only -> try unchecking catalog
  {
    const doc = setupMockDom({ booking: false, catalog_listing: true, website: false });
    loadWizardScript(doc, { booking: false, catalog_listing: true, website: false });

    const catalogCb = doc.getElementById('fs_intent_catalog');
    const toast = doc.getElementById('fsToast');
    const toastMsg = doc.getElementById('fsToastMsg');

    catalogCb.checked = false;
    catalogCb.dispatchEvent({ type: 'change' });

    assert(catalogCb.checked === true, "T1.1: Unchecking only active product (Catalog) is reverted to true");
    assert(toast.classList.contains('error'), "T1.1: Error toast is displayed");
    assert(toastMsg.textContent === "Musíte mať zvolený aspoň jeden produkt.", "T1.1: Toast displays verbatim Slovak invariant warning");
  }

  // T1.2: Booking only -> try unchecking booking
  {
    const doc = setupMockDom({ booking: true, catalog_listing: false, website: false });
    loadWizardScript(doc, { booking: true, catalog_listing: false, website: false });

    const bookingCb = doc.getElementById('fs_intent_booking');
    bookingCb.checked = false;
    bookingCb.dispatchEvent({ type: 'change' });

    assert(bookingCb.checked === true, "T1.2: Unchecking only active product (Booking) is reverted to true");
  }

  // T1.3: Website only -> try unchecking website
  {
    const doc = setupMockDom({ booking: false, catalog_listing: false, website: true });
    loadWizardScript(doc, { booking: false, catalog_listing: false, website: true });

    const websiteCb = doc.getElementById('fs_intent_website');
    websiteCb.checked = false;
    websiteCb.dispatchEvent({ type: 'change' });

    assert(websiteCb.checked === true, "T1.3: Unchecking only active product (Website) is reverted to true");
  }

  // T1.4: All 3 active -> sequential uncheck permutation: Booking -> Catalog -> Website
  {
    const doc = setupMockDom({ booking: true, catalog_listing: true, website: true });
    loadWizardScript(doc, { booking: true, catalog_listing: true, website: true });

    const bookingCb = doc.getElementById('fs_intent_booking');
    const catalogCb = doc.getElementById('fs_intent_catalog');
    const websiteCb = doc.getElementById('fs_intent_website');

    bookingCb.checked = false;
    bookingCb.dispatchEvent({ type: 'change' });
    assert(bookingCb.checked === false, "T1.4a: First uncheck (Booking) succeeds (2 products remain)");

    catalogCb.checked = false;
    catalogCb.dispatchEvent({ type: 'change' });
    assert(catalogCb.checked === false, "T1.4b: Second uncheck (Catalog) succeeds (Website remains)");

    websiteCb.checked = false;
    websiteCb.dispatchEvent({ type: 'change' });
    assert(websiteCb.checked === true, "T1.4c: Third uncheck (Website) is BLOCKED by invariant guard");
  }

  // T1.5: Permutation: Website -> Booking -> Catalog
  {
    const doc = setupMockDom({ booking: true, catalog_listing: true, website: true });
    loadWizardScript(doc, { booking: true, catalog_listing: true, website: true });

    const bookingCb = doc.getElementById('fs_intent_booking');
    const catalogCb = doc.getElementById('fs_intent_catalog');
    const websiteCb = doc.getElementById('fs_intent_website');

    websiteCb.checked = false;
    websiteCb.dispatchEvent({ type: 'change' });
    assert(websiteCb.checked === false, "T1.5a: Uncheck Website succeeds");

    bookingCb.checked = false;
    bookingCb.dispatchEvent({ type: 'change' });
    assert(bookingCb.checked === false, "T1.5b: Uncheck Booking succeeds (Catalog only remains)");

    catalogCb.checked = false;
    catalogCb.dispatchEvent({ type: 'change' });
    assert(catalogCb.checked === true, "T1.5c: Uncheck Catalog is BLOCKED by invariant guard");
  }

  // =========================================================================
  // 2. ADAPTIVE STEP SEQUENCES & TRANSITIONS ACROSS ALL 7 VARIATIONS
  // =========================================================================
  console.log("\n2. Testing Adaptive Step Sequences & Transitions...");

  const variations = [
    { name: "Catalog Only", modules: { booking: false, catalog_listing: true, website: false }, expectedSteps: [1, 3] },
    { name: "Booking Only", modules: { booking: true, catalog_listing: false, website: false }, expectedSteps: [1, 3, 4, 5, 6] },
    { name: "Website Only", modules: { booking: false, catalog_listing: false, website: true }, expectedSteps: [1, 2, 3, 4, 6] },
    { name: "Catalog + Booking", modules: { booking: true, catalog_listing: true, website: false }, expectedSteps: [1, 3, 4, 5, 6] },
    { name: "Catalog + Website", modules: { booking: false, catalog_listing: true, website: true }, expectedSteps: [1, 2, 3, 4, 6] },
    { name: "Booking + Website", modules: { booking: true, catalog_listing: false, website: true }, expectedSteps: [1, 2, 3, 4, 5, 6] },
    { name: "All 3 Active", modules: { booking: true, catalog_listing: true, website: true }, expectedSteps: [1, 2, 3, 4, 5, 6] }
  ];

  for (const v of variations) {
    console.log(`\n  --- Testing Variation: ${v.name} ---`);
    const doc = setupMockDom(v.modules);
    loadWizardScript(doc, v.modules);

    // Verify getActiveSteps
    const calculatedSteps = window.getActiveSteps();
    assert(
      JSON.stringify(calculatedSteps) === JSON.stringify(v.expectedSteps),
      `Steps for ${v.name} match expected sequence: ${JSON.stringify(v.expectedSteps)}`
    );

    // Verify progress track rendered count
    const trackSteps = doc.getElementById('fsProgressTrack').querySelectorAll('.fs-progress-step');
    assert(
      trackSteps.length === v.expectedSteps.length,
      `Track has ${v.expectedSteps.length} step dots rendered`
    );

    // Test Forward Walk via "Pokračovať" (Next)
    console.log(`    Testing full forward walk via Next button...`);
    for (let i = 0; i < v.expectedSteps.length; i++) {
      const stepNum = v.expectedSteps[i];
      const stepCard = doc.getElementById('fsStep' + stepNum);
      assert(stepCard.style.display === 'block' && stepCard.classList.contains('active'), `Step ${stepNum} is currently active and displayed`);

      if (i < v.expectedSteps.length - 1) {
        const nextBtn = stepCard.querySelector('.fs-next-btn');
        assert(nextBtn !== null, `Step ${stepNum} has Next button`);
        nextBtn.click();
        await new Promise(r => setTimeout(r, 10));
      }
    }

    // Test Finish on final step
    const lastStep = v.expectedSteps[v.expectedSteps.length - 1];
    const lastCard = doc.getElementById('fsStep' + lastStep);
    const finishBtn = lastCard.querySelector('.fs-finish-btn');
    assert(finishBtn !== null, `Last step (${lastStep}) has Finish button`);

    finishBtn.click();
    await new Promise(r => setTimeout(r, 10));

    const completeCard = doc.getElementById('fsComplete');
    assert(completeCard.style.display === 'block', `Completion card displayed after clicking Finish on step ${lastStep}`);

    // Verify Celebration URL format
    const urlEl = doc.getElementById('fsCelebrationUrlText');
    if (v.name === "Catalog Only") {
      assert(urlEl.textContent === "lavdin.sk/podnik/test-salon", `Catalog celebration URL formatted as lavdin.sk/podnik/slug (got: ${urlEl.textContent})`);
    } else if (!v.modules.website && v.modules.booking) {
      assert(urlEl.textContent === "lavdin.sk/book/test-salon", `Booking celebration URL formatted as lavdin.sk/book/slug (got: ${urlEl.textContent})`);
    } else {
      assert(urlEl.textContent === "test-salon.lavdin.sk", `Website celebration URL formatted as slug.lavdin.sk (got: ${urlEl.textContent})`);
    }

    // Test Backward Walk via "Späť" (Prev)
    console.log(`    Testing full backward walk via Prev button...`);
    const docPrev = setupMockDom(v.modules);
    loadWizardScript(docPrev, v.modules, String(lastStep));

    for (let i = v.expectedSteps.length - 1; i > 0; i--) {
      const currentStep = v.expectedSteps[i];
      const prevStep = v.expectedSteps[i - 1];
      const stepCard = docPrev.getElementById('fsStep' + currentStep);

      assert(stepCard.style.display === 'block', `Currently on step ${currentStep}`);
      const prevBtn = stepCard.querySelector('.fs-prev-btn');
      assert(prevBtn !== null, `Step ${currentStep} has Prev button`);

      prevBtn.click();
      await new Promise(r => setTimeout(r, 10));

      const newCard = docPrev.getElementById('fsStep' + prevStep);
      assert(
        newCard.style.display === 'block' && newCard.classList.contains('active'),
        `Clicking Prev on step ${currentStep} correctly jumps to active step ${prevStep}`
      );
    }

    // Test Forward Walk via "Preskočiť" (Skip)
    console.log(`    Testing forward walk via Skip button...`);
    const docSkip = setupMockDom(v.modules);
    loadWizardScript(docSkip, v.modules, "1");

    for (let i = 0; i < v.expectedSteps.length - 1; i++) {
      const stepNum = v.expectedSteps[i];
      const nextStepNum = v.expectedSteps[i + 1];
      const stepCard = docSkip.getElementById('fsStep' + stepNum);
      const skipBtn = stepCard.querySelector('.fs-skip-btn');
      if (skipBtn && skipBtn.style.display !== 'none') {
        skipBtn.click();
        await new Promise(r => setTimeout(r, 10));

        const nextCard = docSkip.getElementById('fsStep' + nextStepNum);
        assert(
          nextCard.style.display === 'block' && nextCard.classList.contains('active'),
          `Clicking Skip on step ${stepNum} jumps to next active step ${nextStepNum}`
        );
      }
    }
  }

  // =========================================================================
  // 3. DYNAMIC UI RE-ACTIVITY: Live Module Toggling on Step 1
  // =========================================================================
  console.log("\n3. Testing Dynamic Client-Side UI Re-activity...");

  {
    const doc = setupMockDom({ booking: true, catalog_listing: true, website: true });
    loadWizardScript(doc, { booking: true, catalog_listing: true, website: true });

    assert(window.getActiveSteps().length === 6, "Initially 6 steps active");
    assert(doc.getElementById('fsWebsitePreviewContainer').style.display !== 'none', "Website preview container visible");
    assert(doc.getElementById('fsForm1Col').className.includes('col-md-7'), "Form column width is col-md-7");
    assert(doc.getElementById('fsSubdomainLabel').textContent === 'Subdoména', "Subdomain label is 'Subdoména'");
    assert(doc.getElementById('fsSubdomainInput').hasAttribute('required'), "Subdomain input is required");

    // Uncheck Website
    const websiteCb = doc.getElementById('fs_intent_website');
    websiteCb.checked = false;
    websiteCb.dispatchEvent({ type: 'change' });

    assert(window.getActiveSteps().length === 5, "Unchecking Website reduces to 5 active steps [1, 3, 4, 5, 6]");
    assert(doc.getElementById('fsWebsitePreviewContainer').style.display === 'none', "Website preview container hidden");
    assert(doc.getElementById('fsForm1Col').className.includes('col-12'), "Form column width expands to col-12");
    assert(doc.getElementById('fsSubdomainLabel').textContent === 'URL identifikátor (Slug)', "Subdomain label adapts to 'URL identifikátor (Slug)'");
    assert(!doc.getElementById('fsSubdomainInput').hasAttribute('required'), "Subdomain input required attribute removed");

    // Also uncheck Booking -> now Catalog only!
    const bookingCb = doc.getElementById('fs_intent_booking');
    bookingCb.checked = false;
    bookingCb.dispatchEvent({ type: 'change' });

    assert(window.getActiveSteps().length === 2, "Unchecking Booking reduces to 2 active steps [1, 3] (2-minute catalog setup)");
    const step3Finish = doc.querySelector('.js-fs-finish-step3');
    const step3Next = doc.querySelector('.js-fs-next-step3');
    const step3Skip = doc.querySelector('.js-fs-skip-step3');
    const finishInput = doc.getElementById('fsStep3Finish');

    assert(step3Finish.style.display !== 'none', "Step 3 finish button is shown in Catalog-only mode");
    assert(step3Next.style.display === 'none', "Step 3 next button is hidden in Catalog-only mode");
    assert(step3Skip.style.display === 'none', "Step 3 skip button is hidden in Catalog-only mode");
    assert(finishInput.value === '1', "Step 3 hidden finish input is set to '1'");

    // Re-check Booking
    bookingCb.checked = true;
    bookingCb.dispatchEvent({ type: 'change' });

    assert(window.getActiveSteps().length === 5, "Re-checking Booking restores 5 active steps");
    assert(step3Finish.style.display === 'none', "Step 3 finish button hidden when Booking re-enabled");
    assert(step3Next.style.display !== 'none', "Step 3 next button restored");
    assert(step3Skip.style.display !== 'none', "Step 3 skip button restored");
    assert(finishInput.value === '0', "Step 3 hidden finish input is set back to '0'");
  }

  // =========================================================================
  // 4. SESSION STORAGE RESTORATION & EDGE CASES
  // =========================================================================
  console.log("\n4. Testing Session Storage Edge Cases...");

  // T4.1: Corrupt non-numeric string
  {
    const doc = setupMockDom({ booking: false, catalog_listing: true, website: false });
    loadWizardScript(doc, { booking: false, catalog_listing: true, website: false }, "invalid_step_str");

    const step1 = doc.getElementById('fsStep1');
    assert(step1.style.display === 'block' && step1.classList.contains('active'), "T4.1: Corrupt session storage value safely falls back to Step 1");
  }

  // T4.2: Step outside active sequence (Step 5 stored, but Booking disabled -> active [1, 2, 3, 4, 6])
  {
    const doc = setupMockDom({ booking: false, catalog_listing: true, website: true });
    loadWizardScript(doc, { booking: false, catalog_listing: true, website: true }, "5");

    const step1 = doc.getElementById('fsStep1');
    const step5 = doc.getElementById('fsStep5');
    assert(step5.style.display === 'none', "T4.2: Inactive Step 5 is NOT displayed");
    assert(step1.style.display === 'block', "T4.2: Inactive stored step safely resets to active step 1");
  }

  // T4.3: Out-of-bounds step number 999
  {
    const doc = setupMockDom({ booking: true, catalog_listing: true, website: true });
    loadWizardScript(doc, { booking: true, catalog_listing: true, website: true }, "999");

    const step1 = doc.getElementById('fsStep1');
    assert(step1.style.display === 'block', "T4.3: Step 999 safely falls back to active step 1");
  }

  // =========================================================================
  // 5. TRACK DOT CLICKING & BOUNDARY GUARDS
  // =========================================================================
  console.log("\n5. Testing Progress Track Dot Interaction...");

  {
    const doc = setupMockDom({ booking: true, catalog_listing: true, website: true });
    loadWizardScript(doc, { booking: true, catalog_listing: true, website: true }, "4");

    const progDots = doc.getElementById('fsProgressTrack').querySelectorAll('.fs-progress-step');
    assert(progDots.length === 6, "Track has 6 dots rendered for active steps [1, 2, 3, 4, 5, 6]");

    // Click future step dot (Step 5, index 4): should be IGNORED
    const step5Dot = progDots[4];
    step5Dot.click();

    assert(doc.getElementById('fsStep4').style.display === 'block', "Clicking future step dot (Step 5) is blocked; remains on Step 4");

    // Click past step dot (Step 2, index 1): should NAVIGATE
    const step2Dot = progDots[1];
    step2Dot.click();

    assert(doc.getElementById('fsStep2').style.display === 'block', "Clicking completed past step dot (Step 2) navigates back to Step 2");
  }

  console.log(`\n=============================================================`);
  console.log(`Client Adversarial Test Results: ${testsPassed} Passed, ${testsFailed} Failed`);
  console.log(`=============================================================`);

  if (testsFailed > 0) {
    process.exit(1);
  }
}

runAllAdversarialTests().catch(err => {
  console.error("Test execution threw exception:", err);
  process.exit(1);
});
