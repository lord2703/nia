// Two-step farmer registration form. The page root's data-step shows one step. This file also:
//   - checks step 1's required fields, marking them next to the field, before moving on;
//   - fills the farmer's details into the side panel ([data-fill]) and the repeated blanks ([data-copy]);
//   - works out the age from the date of birth and turns the Spouse field off for Single;
//   - keeps a draft in sessionStorage, so a refresh or an accidental tap away loses nothing
//     (sessionStorage is cleared when the browser closes, so nothing stays on a shared computer);
//   - makes the browser/phone Back button go from step 2 to step 1 instead of leaving the page;
//   - makes Cancel ask before it throws typed data away.
// The buttons call RegisterForm.next(), RegisterForm.back() and RegisterForm.cancel(url).
var RegisterForm = (function () {
    var active = null; // { form, root, key }
    var BLANK = '_______________';
    var LAND_MESSAGE = 'The irrigated size (mairigahan) cannot be larger than the size of the lot.';

    // ── Draft ──
    // Never stored: the CSRF token, read-only numbers (Farmer ID, receipt), the spam trap and the consent box,
    // which must be ticked again on purpose.
    function skipped(el) {
        return el.type === 'hidden' || el.type === 'password' || el.type === 'submit' || el.readOnly
            || el.name === 'website' || el.name === 'privacy_consent';
    }

    function fields() {
        return Array.prototype.filter.call(active.form.querySelectorAll('input[name], select[name], textarea[name]'), function (el) {
            return !skipped(el);
        });
    }

    function save() {
        var data = {};
        fields().forEach(function (el) {
            if (el.type === 'checkbox') {
                if (el.name.slice(-2) === '[]') {
                    data[el.name] = data[el.name] || [];
                    if (el.checked) data[el.name].push(el.value);
                } else {
                    data[el.name] = el.checked;
                }
            } else {
                data[el.name] = el.value;
            }
        });
        try { sessionStorage.setItem(active.key, JSON.stringify(data)); } catch (e) {}
    }

    // Whatever gets typed or pasted, only its digits stay, and the cursor stays where it was.
    function keepDigits(el) {
        var clean = el.value.replace(/[^0-9]/g, '');
        if (el.value === clean) return;
        var caret = el.value.slice(0, el.selectionStart).replace(/[^0-9]/g, '').length;
        el.value = clean;
        if (document.activeElement === el) el.setSelectionRange(caret, caret);
    }

    function restore() {
        var data = null;
        try { data = JSON.parse(sessionStorage.getItem(active.key) || 'null'); } catch (e) {}
        if (!data) return;
        fields().forEach(function (el) {
            if (!(el.name in data)) return;
            if (el.type === 'checkbox') {
                el.checked = Array.isArray(data[el.name]) ? data[el.name].indexOf(el.value) !== -1 : !!data[el.name];
            } else {
                el.value = data[el.name] || '';
                if (el.hasAttribute('data-digits-only')) keepDigits(el);
            }
        });
    }

    function clearDraft() {
        try { sessionStorage.removeItem(active.key); } catch (e) {}
    }

    function hasData() {
        return fields().some(function (el) {
            if (el.type === 'checkbox') return el.checked;
            if (el.tagName === 'SELECT') return el.name !== 'status' && el.selectedIndex > 0 && !!el.value;
            return el.value.trim() !== '';
        });
    }

    // ── Details shown elsewhere on the page ──
    function value(name) {
        var el = active.form.elements[name];
        return el && el.value ? el.value.trim() : '';
    }

    function areaName(code) {
        try {
            return JSON.parse(active.form.dataset.areaNames || '{}')[code] || code;
        } catch (e) {
            return code;
        }
    }

    // The next number shows only once a fee is entered; the server decides the real one when saving.
    function receiptPreview() {
        var preview = parseFloat(value('membership_fee_paid')) > 0 ? active.form.dataset.nextReceipt || '' : '';
        var field = active.form.elements.receipt_no;
        if (field) field.value = preview;
        return preview;
    }

    // The association blank starts as the chosen area's name and follows it until something else is typed.
    function followArea() {
        var field = active.form.elements.association_name;
        if (!field) return;
        var name = areaName(value('irrigation_area'));
        if (!field.value.trim() || field.value === active.areaFilled) field.value = name;
        active.areaFilled = name;
    }

    // Some details are asked in more than one place ([data-copy] names the real field); typing in one fills the others.
    function syncCopies(typedIn) {
        if (typedIn && typedIn.dataset.copy) active.form.elements[typedIn.dataset.copy].value = typedIn.value;
        active.form.querySelectorAll('[data-copy]').forEach(function (copy) {
            var field = active.form.elements[copy.dataset.copy];
            if (copy !== typedIn && copy.value !== field.value) copy.value = field.value;
        });
    }

    function refreshDetails() {
        var area = value('irrigation_area');
        var details = {
            name: value('name'),
            area: area,
            receipt: receiptPreview(),
        };
        active.root.querySelectorAll('[data-fill]').forEach(function (el) {
            var empty = el.dataset.fillEmpty !== undefined ? el.dataset.fillEmpty : BLANK;
            el.textContent = details[el.dataset.fill] || empty;
        });
    }

    function calcAge() {
        var dob = active.form.elements.date_of_birth;
        var age = active.form.elements.age;
        if (!dob || !age || !dob.value) return;
        var years = Math.floor((Date.now() - new Date(dob.value)) / (365.25 * 24 * 3600 * 1000));
        if (years > 0) age.value = years;
    }

    // "Single" (or blank) civil status turns the Spouse Name field off.
    function applySpouseState() {
        var status = active.form.elements.civil_status;
        var spouse = active.form.elements.spouse_name;
        var spouseAge = active.form.elements.spouse_age;
        if (!status || !spouse) return;
        var single = status.value === 'Single' || status.value === '';
        spouse.disabled = single;
        if (single) spouse.value = '';
        if (spouseAge) {
            spouseAge.disabled = single;
            if (single) spouseAge.value = '';
        }
        spouse.placeholder = single ? 'N/A — not applicable for Single' : 'Spouse full name';
    }

    // ── Errors next to the fields ──
    function setError(el, message) {
        var wrap = el.closest('.rg-field, .rg-consent');
        if (!wrap) return;
        wrap.classList.toggle('is-invalid', !!message);
        if (message) el.setAttribute('aria-invalid', 'true');
        else el.removeAttribute('aria-invalid');
        var text = wrap.querySelector('.rg-field-error');
        if (text) text.textContent = message || '';
    }

    function setSummary(text) {
        var box = active.root.querySelector('[data-reg-summary]');
        if (!box) return;
        box.textContent = text;
        box.hidden = !text;
    }

    // A land row with more irrigated than the lot's size (marked by landTotals()).
    function landProblem() {
        return active.form.querySelector('[data-land-size="irrigated"][aria-invalid="true"]');
    }

    function step1IsComplete() {
        var missing = [];
        active.root.querySelectorAll('[data-reg-step="1"] input[required], [data-reg-step="1"] select[required]').forEach(function (el) {
            if (el.readOnly || el.disabled) return;
            var empty = !el.value.trim();
            setError(el, empty ? 'Please fill in this field.' : '');
            if (empty) missing.push(el);
        });
        if (!missing.length) {
            var wrong = landProblem();
            if (wrong) {
                setSummary(LAND_MESSAGE);
                wrong.focus({ preventScroll: true });
                wrong.scrollIntoView({ block: 'center' });
                return false;
            }
            setSummary('');
            return true;
        }
        setSummary('Please fill in: ' + missing.map(function (el) {
            return el.closest('.rg-field').dataset.label;
        }).join(', '));
        var box = active.root.querySelector('[data-reg-summary]');
        missing[0].focus({ preventScroll: true });
        if (missing[0].getBoundingClientRect().bottom - box.getBoundingClientRect().top < window.innerHeight - 200) {
            box.scrollIntoView({ block: 'start' });
        } else {
            missing[0].scrollIntoView({ block: 'center' });
        }
        return false;
    }

    function clearErrorWhenFilled(e) {
        var el = e.target;
        if (el.dataset.copy && el.value.trim()) {
            el.removeAttribute('aria-invalid');
            setError(active.form.elements[el.dataset.copy], '');
        }
        if (el.closest('.is-invalid') && (el.type === 'checkbox' ? el.checked : el.value.trim())) setError(el, '');
        if (!active.root.querySelector('[data-reg-step="1"] .is-invalid')) setSummary('');
    }

    // ── Steps ──
    function show(step) {
        active.root.dataset.step = String(step);
        active.root.querySelectorAll('[data-step-index]').forEach(function (li) {
            if (li.dataset.stepIndex === String(step)) li.setAttribute('aria-current', 'step');
            else li.removeAttribute('aria-current');
        });
    }

    function goStep2() {
        if (!step1IsComplete()) return false;
        calcAge();
        refreshDetails();
        show(2);
        return true;
    }

    function onStep2() {
        return !!(history.state && history.state.regForm === active.form.id && history.state.regStep === 2);
    }

    function toTop() {
        active.root.querySelector('.rg-steps').scrollIntoView({ block: 'start' });
    }

    function next() {
        if (!active || !goStep2()) return;
        if (!onStep2()) history.pushState(Object.assign({}, history.state, { regForm: active.form.id, regStep: 2 }), '');
        toTop();
    }

    function back() {
        if (!active) return;
        if (onStep2()) {
            history.back(); // the popstate handler below shows step 1
        } else {
            show(1);
            toTop();
        }
    }

    function cancel(url) {
        if (active) {
            if (hasData() && !confirm('Leave this form? What you typed will be cleared.')) return;
            clearDraft();
        }
        if (typeof window.navigate === 'function') {
            window.navigate(url, true);
        } else {
            window.location.href = url;
        }
    }

    function onSubmit(e) {
        // Enter in a step 1 field means Next, not submit.
        if (active.root.dataset.step !== '2') {
            e.preventDefault();
            next();
            return;
        }
        // The name and address can also be changed in the agreement, so they may have been emptied there.
        var emptied = Array.prototype.filter.call(active.form.querySelectorAll('.rg-paper [data-copy]'), function (copy) {
            return active.form.elements[copy.dataset.copy].required && !copy.value.trim();
        })[0];
        if (emptied) {
            e.preventDefault();
            emptied.setAttribute('aria-invalid', 'true');
            emptied.focus({ preventScroll: true });
            emptied.scrollIntoView({ block: 'center' });
            return;
        }
        var consent = active.form.elements.privacy_consent;
        if (consent && !consent.checked) {
            e.preventDefault(); // submit-once.js leaves a cancelled submit alone
            setError(consent, 'Please tick this box to continue.');
            consent.focus({ preventScroll: true });
            consent.scrollIntoView({ block: 'center' });
            return;
        }
        clearDraft();
    }

    window.addEventListener('popstate', function (e) {
        if (!active || !document.body.contains(active.form)) return;
        var s = e.state;
        if (!s || s.regForm !== active.form.id) return;
        if (s.regStep === 2) {
            // Forward again: only allowed while step 1 is still complete.
            if (!goStep2()) history.back();
        } else {
            show(1);
        }
        toTop();
    });

    // Runs on load and after navigate.js swaps a staff page.
    function init() {
        var form = document.querySelector('form[data-register-form]');
        if (!form || form.dataset.regBound) return;
        form.dataset.regBound = '1';
        active = { form: form, root: form.closest('[data-register-page]'), key: form.dataset.draftKey };

        // After a failed submit the server refills the form (old input), which wins over the draft.
        if (form.dataset.hasErrors !== '1') restore();
        applySpouseState();
        followArea();
        syncCopies();
        refreshDetails();
        active.root.querySelectorAll('[data-land-table]').forEach(landTotals);

        form.addEventListener('input', function (e) {
            syncCopies(e.target);
            refreshDetails();
            clearErrorWhenFilled(e);
            save();
        });
        form.addEventListener('change', function (e) {
            if (e.target.name === 'date_of_birth') calcAge();
            if (e.target.name === 'civil_status') applySpouseState();
            if (e.target.name === 'irrigation_area') {
                followArea();
                syncCopies();
            }
            refreshDetails();
            clearErrorWhenFilled(e);
            save();
        });
        form.addEventListener('submit', onSubmit);

        // navigate.js leaves history entries marked with regForm to this file.
        history.replaceState(Object.assign({}, history.state, { regForm: form.id, regStep: 1 }), '');
        show(1);
        if (form.dataset.hasErrors === '1' && form.dataset.errorStep === '2') next();
    }

    // Capture phase, so the form's own listeners (draft, side panel) only ever see the clean value.
    document.addEventListener('input', function (e) {
        if (e.target.matches && e.target.matches('[data-digits-only]')) keepDigits(e.target);
    }, true);

    document.addEventListener('DOMContentLoaded', init);
    document.addEventListener('page:loaded', init);

    function longDate(iso) {
        var d = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso);
        return d ? new Date(+d[1], d[2] - 1, +d[3]).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' }) : '';
    }

    // A copy of the agreement with what was typed as plain text, and a line to write on where nothing was.
    function paperForPrint(paper) {
        var copy = paper.cloneNode(true);
        var typed = paper.querySelectorAll('input');
        copy.querySelectorAll('input').forEach(function (input, i) {
            var text = input.type === 'date' ? longDate(typed[i].value) : typed[i].value.trim();
            var el;
            if (input.classList.contains('rg-fill-line')) {
                el = document.createElement('div');
                el.className = 'rg-signature-line';
            } else if (input.closest('.rg-paper-date')) {
                el = document.createElement('span');
                el.className = 'rg-paper-date-line';
            } else {
                el = document.createElement(text ? 'strong' : 'span');
                text = text || input.dataset.printBlank || BLANK;
            }
            el.textContent = text;
            input.replaceWith(el);
        });
        return copy;
    }

    function printPaper() {
        var paper = active && active.root.querySelector('.rg-paper');
        if (!paper) return;
        var form = active.form;
        var checked = function (name) { return !!(form.elements[name] && form.elements[name].checked); };
        var land = [];
        form.querySelectorAll('[data-land-table] tbody tr').forEach(function (row) {
            var cells = {};
            row.querySelectorAll('input').forEach(function (input) {
                cells[input.name.replace(/^.*\[(\w+)\]$/, '$1')] = input.value.trim();
            });
            land.push(cells);
        });
        var details = {
            ia_name: value('association_name'), land: land,
            sahi_aktwal: checked('sahi_aktwal'), sahi_ginasuhulan: checked('sahi_ginasuhulan'),
            tenurial: Array.prototype.filter.call(form.querySelectorAll('input[name="tenurial_status[]"]:checked'), Boolean)
                .map(function (el) { return el.value; }),
        };
        ['name', 'position_in_ia', 'address', 'birthplace', 'date_of_birth', 'age', 'civil_status', 'occupation', 'education',
            'spouse_name', 'spouse_age', 'num_children', 'other_livelihood', 'tenurial_others', 'owner_name', 'owner_address',
            'membership_fee_paid', 'receipt_no', 'date_of_payment', 'applicant_signature', 'recommended_by', 'board_meeting_date'].forEach(function (name) { details[name] = value(name); });
        printMembershipForm(details, paperForPrint(paper));
    }

    var TENURIAL = ['Tag-iya', 'Agsador', 'Ariendador', 'Porsientador', 'Amortizing Owner'];

    // The printed form of a saved farmer or registration (Admin → Farmers), as a whole HTML page.
    // The agreement's wording comes from #agreementTemplate on that page.
    function paperFormHtml(record) {
        var details = Object.assign({}, record);
        var paper = document.getElementById('agreementTemplate').content.querySelector('.rg-paper').cloneNode(true);
        paper.querySelectorAll('input').forEach(function (input) {
            input.value = record[input.dataset.copy || input.name] || '';
        });

        details.land = (record.land_parcels || []).slice();
        while (details.land.length < 4) details.land.push({});

        // The ticked options and "Others" are saved as one comma list.
        var tenurial = (record.tenurial_status || '').split(',').map(function (t) { return t.trim(); }).filter(Boolean);
        details.tenurial = tenurial.filter(function (t) { return TENURIAL.indexOf(t) !== -1; });
        details.tenurial_others = tenurial.filter(function (t) { return TENURIAL.indexOf(t) === -1; }).join(', ');

        // The age isn't saved; the form shows the age on the day it was submitted.
        var born = /^(\d{4})-(\d{2})-(\d{2})/.exec(record.date_of_birth || '');
        var on = new Date(String(record.submitted_at || record.created_at || '').replace(' ', 'T'));
        if (born && !isNaN(on)) {
            var hadBirthday = on.getMonth() + 1 > +born[2] || (on.getMonth() + 1 === +born[2] && on.getDate() >= +born[3]);
            details.age = on.getFullYear() - born[1] - (hadBirthday ? 0 : 1);
        }
        details.ia_name = record.association_name;
        return membershipFormHtml(details, paperForPrint(paper));
    }

    // Works out the size that can't be irrigated (lot minus irrigated) for each row of a land table, adds up the
    // size columns, and fills an empty Farm Size from the first of them. typedIn: the box being typed in, if any.
    function landTotals(table, typedIn) {
        var totals = {};
        var tooLarge = false;
        table.querySelectorAll('tbody tr').forEach(function (row) {
            var area = row.querySelector('[data-land-size="area"]');
            var irrigated = row.querySelector('[data-land-size="irrigated"]');
            var rest = row.querySelector('[data-land-size="not_irrigated"]');
            var both = area.value !== '' && irrigated.value !== '';
            var left = Math.round((parseFloat(area.value) - parseFloat(irrigated.value)) * 100) / 100;
            var wrong = both && left < 0;
            if (both) rest.value = wrong ? '' : String(left);
            else if (typedIn && (typedIn === area || typedIn === irrigated)) rest.value = '';
            if (wrong) irrigated.setAttribute('aria-invalid', 'true');
            else irrigated.removeAttribute('aria-invalid');
            irrigated.setCustomValidity(wrong ? LAND_MESSAGE : ''); // stops the Edit Farmer window from saving it
            tooLarge = tooLarge || wrong;
        });
        var error = table.parentNode.parentNode.querySelector('[data-land-error]');
        if (error) {
            error.textContent = tooLarge ? LAND_MESSAGE : '';
            error.hidden = !tooLarge;
        }
        table.querySelectorAll('[data-land-size]').forEach(function (input) {
            var key = input.dataset.landSize;
            if (input.value === '') return;
            totals[key] = (totals[key] || 0) + (parseFloat(input.value) || 0);
        });
        table.querySelectorAll('[data-land-total]').forEach(function (cell) {
            var total = totals[cell.dataset.landTotal];
            cell.textContent = total === undefined ? '' : String(Math.round(total * 100) / 100);
        });
        var farmSize = table.closest('form') && table.closest('form').elements.farm_size;
        if (farmSize && table.closest('[data-register-form]') && (!farmSize.value || farmSize.dataset.fromLand)) {
            farmSize.value = totals.area ? String(Math.round(totals.area * 100) / 100) : '';
            farmSize.dataset.fromLand = '1';
        }
    }

    document.addEventListener('input', function (e) {
        if (!e.target.closest) return;
        if (e.target.name === 'farm_size') delete e.target.dataset.fromLand;
        var table = e.target.closest('[data-land-table]');
        if (table) landTotals(table, e.target);
    }, true);

    return { next: next, back: back, cancel: cancel, print: printPaper, paperFormHtml: paperFormHtml, landTotals: landTotals };
})();
