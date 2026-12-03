@extends('layouts.app')

@section('title', 'Sales View')
@section('page_title', 'Sales View')

@section('content')
    <div class="dashboard-content sales-page">
        <header class="sales-page-header">
            <div>
                <h1>Sales View</h1>
                <p>Create a complete contract in three simple steps.</p>
            </div>
            <a href="{{ $salesViewExitUrl }}" class="sales-close" aria-label="Close sales view">×</a>
        </header>

        @if ($errors->any())
            <div class="alert alert-error"><strong>Please review the form.</strong>
                <ul>@foreach ($errors->all() as $error)
                <li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('warning'))
            <div class="alert alert-error">{{ session('warning') }}</div>
        @endif

        @foreach ($pendingHandoffs as $pendingHandoff)
            <form action="{{ route('sales-view.retry', $pendingHandoff->id) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-secondary">Retry Customer Care handoff for contract #{{ $pendingHandoff->id }}</button>
            </form>
        @endforeach

        <form action="{{ route('sales-view.store') }}" method="POST" id="sales-form">
            @csrf
            <input type="hidden" name="submission_uuid" value="{{ old('submission_uuid', $submissionUuid) }}">
            <div class="sales-workspace">
                <main class="sales-wizard">
                    <nav class="wizard-steps" aria-label="Contract creation steps">
                        <button type="button" class="wizard-step is-active"
                            data-step-target="1"><span>1</span><b>Company</b></button>
                        <i></i><button type="button" class="wizard-step"
                            data-step-target="2"><span>2</span><b>Representative</b></button>
                        <i></i><button type="button" class="wizard-step"
                            data-step-target="3"><span>3</span><b>Contract</b></button>
                    </nav>

                    <section class="wizard-panel is-active" data-step="1">
                        <div class="wizard-panel-heading"><span>01</span>
                            <div>
                                <h2>Choose the company</h2>
                                <p>Select the customer that will own this contract.</p>
                            </div>
                        </div>
                        <input type="hidden" id="company_mode" name="company_mode" value="{{ old('company_mode', 'existing') }}">
                        <div class="form-group">
                            <label class="form-label" for="company_id">Company <em>*</em></label>
                            <div class="company-select-actions">
                                <select class="form-input" id="company_id" name="company_id" required>
                                    <option value="">Select company</option>@foreach($companies as $company)
                                        <option value="{{ $company->id }}" data-name="{{ $company->name }}"
                                            data-phone="{{ $company->phone }}" data-location="{{ $company->location }}"
                                            @selected(old('company_id') == $company->id)>{{ $company->name }} — {{ $company->phone }}
                                    </option>@endforeach
                                </select>
                                <button type="button" class="btn btn-secondary" id="toggle-company-mode">+ Add company</button>
                            </div>
                            <small class="field-hint">Select an existing company or add a new one.</small>
                        </div>
                        <div class="form-grid sales-new-company-fields" id="new-company-fields" hidden>
                            <div class="form-group"><label class="form-label" for="new_company_name">Company name <em>*</em></label><input class="form-input" id="new_company_name" name="new_company_name" value="{{ old('new_company_name') }}" maxlength="255" placeholder="e.g. Acme Company"></div>
                            <div class="form-group"><label class="form-label" for="new_company_location">Location <em>*</em></label><input class="form-input" id="new_company_location" name="new_company_location" value="{{ old('new_company_location') }}" maxlength="255" placeholder="e.g. Amman"></div>
                            <div class="form-group form-group-full">
                                <label class="form-label" for="new_company_phone">Company phone <em>*</em></label>
                                <div class="phone-input">
                                    <select class="phone-country" id="new_company_country" name="new_company_country"
                                        aria-label="Company phone country">
                                        @foreach ($countries as $country)
                                            <option value="{{ $country['region'] }}" @selected(old('new_company_country', 'JO') === $country['region'])>
                                                {{ $country['name'] }} (+{{ $country['calling_code'] }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <input class="form-input" id="new_company_phone" name="new_company_phone"
                                        value="{{ old('new_company_phone') }}" type="text" inputmode="numeric"
                                        pattern="[0-9]+" maxlength="20" autocomplete="tel-national"
                                        placeholder="Phone number">
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="wizard-panel" data-step="2">
                        <div class="wizard-panel-heading"><span>02</span>
                            <div>
                                <h2>Company representatives</h2>
                                <p>Create or update the contacts for this company.</p>
                            </div>
                        </div>
                        <template id="country-options-template">
                            @foreach ($countries as $country)
                                <option value="{{ $country['region'] }}" @selected($country['region'] === 'JO')>
                                    {{ $country['name'] }} (+{{ $country['calling_code'] }})
                                </option>
                            @endforeach
                        </template>
                        <template id="customer-options-template">
                            <option value="">Add new representative</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" data-name="{{ $customer->name }}"
                                    data-email="{{ $customer->email }}" data-phone="{{ $customer->phone }}">
                                    {{ $customer->name }} — {{ $customer->email }}
                                </option>
                            @endforeach
                        </template>
                        <div class="representative-toolbar">
                            <span>Add all representatives who belong to this company.</span>
                            <button type="button" class="btn btn-secondary" id="add-representative">+ Add representative</button>
                        </div>
                        <div class="representative-list" id="representative-list">
                            @foreach ($representatives as $index => $representative)
                                <div class="representative-card" data-representative>
                                    <div class="representative-card-header">
                                        <strong>Representative {{ $loop->iteration }}</strong>
                                        <button type="button" class="representative-remove" data-remove-representative>Remove</button>
                                    </div>
                                    <div class="form-grid">
                                        <div class="form-group form-group-full">
                                            <label class="form-label">Existing customer <span class="optional-label">Optional</span></label>
                                            <select class="form-input representative-customer" data-customer-select>
                                                <option value="">Add new representative</option>
                                                @foreach ($customers as $customer)
                                                    <option value="{{ $customer->id }}" data-name="{{ $customer->name }}"
                                                        data-email="{{ $customer->email }}" data-phone="{{ $customer->phone }}">
                                                        {{ $customer->name }} — {{ $customer->email }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <small class="field-hint">Choose a saved customer to fill the contact details automatically.</small>
                                        </div>
                                        <div class="form-group"><label class="form-label">Full name <em>*</em></label><input class="form-input representative-name" name="representatives[{{ $index }}][name]" value="{{ $representative['name'] ?? '' }}" required maxlength="255" placeholder="e.g. Ahmad Sameer"></div>
                                        <div class="form-group"><label class="form-label">Work email <em>*</em></label><input class="form-input representative-email" type="email" name="representatives[{{ $index }}][email]" value="{{ $representative['email'] ?? '' }}" required maxlength="255" placeholder="name@company.com"></div>
                                        <div class="form-group form-group-full">
                                            <label class="form-label">Phone number <em>*</em></label>
                                            <div class="phone-input">
                                                <select class="phone-country representative-country"
                                                    name="representatives[{{ $index }}][country]"
                                                    aria-label="Representative phone country">
                                                    @foreach ($countries as $country)
                                                        <option value="{{ $country['region'] }}" @selected(($representative['country'] ?? 'JO') === $country['region'])>
                                                            {{ $country['name'] }} (+{{ $country['calling_code'] }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <input class="form-input representative-phone"
                                                    name="representatives[{{ $index }}][phone]"
                                                    value="{{ $representative['phone'] ?? '' }}" type="text"
                                                    inputmode="numeric" pattern="[0-9]+" minlength="4" maxlength="20"
                                                    autocomplete="tel-national" required placeholder="Phone number">
                                            </div>
                                            <small class="field-hint">Used as this representative's initial password.</small>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <section class="wizard-panel" data-step="3">
                        <div class="wizard-panel-heading"><span>03</span>
                            <div>
                                <h2>Configure the contract</h2>
                                <p>Choose the offering and set the agreed commercial details.</p>
                            </div>
                        </div>
                        <fieldset class="contract-type">
                            <legend>Contract type <em>*</em></legend><label><input type="radio" name="type" value="service"
                                    @checked(old('type', 'service') === 'service')><span><b>Service</b><small>Installation,
                                        maintenance and charging</small></span></label><label><input type="radio"
                                    name="type" value="tech"
                                    @checked(old('type') === 'tech')><span><b>Tech</b><small>Websites, systems and
                                        applications</small></span></label>
                        </fieldset>
                        <div class="form-grid">
                            <div class="form-group"><label class="form-label" for="item_id">Offering
                                    <em>*</em></label><select class="form-input" id="item_id" name="item_id" required
                                    disabled>
                                    <option value="">Loading offerings…</option>
                                </select><small class="field-hint" id="items-status">Loading available offerings</small>
                            </div>
                            <div class="form-group"><label class="form-label" for="final_price">Final price
                                    <em>*</em></label>
                                <div class="price-input"><span>JOD</span><input class="form-input" type="number" step="0.01"
                                        min="0" id="final_price" name="final_price" value="{{ old('final_price') }}"
                                        required placeholder="0.00"></div>
                            </div>
                            <div class="form-group form-group-full"><label class="form-label" for="description">Contract
                                    description</label><textarea class="form-input" id="description" name="description"
                                    rows="3"
                                    placeholder="Scope, deliverables and special terms…">{{ old('description') }}</textarea>
                            </div>
                            <div class="form-group form-group-full"><label class="form-label" for="note">Internal note <span
                                        class="optional-label">Optional</span></label><textarea class="form-input" id="note"
                                    name="note" rows="5"
                                    placeholder="Private context for your sales team…">{{ old('note') }}</textarea><small class="field-hint">Use the toolbar to format the note.</small></div>
                        </div>
                    </section>

                    <footer class="wizard-actions"><button type="button" class="btn btn-secondary" id="back-step"
                            hidden>Back</button><a href="{{ $salesViewExitUrl }}" class="btn btn-secondary"
                            id="cancel-flow">Cancel</a><button type="button" class="btn btn-primary" id="next-step">Continue
                            <span>→</span></button><button type="submit" class="btn btn-primary" id="submit-contract"
                            hidden>Create contract <span>→</span></button></footer>
                </main>

                <aside class="contract-summary" aria-live="polite">
                    <div class="summary-heading">
                        <div>
                            <h2>Contract summary</h2>
                            <p>Updates as you complete the form.</p>
                        </div><span id="summary-progress">1 of 3</span>
                    </div>
                    <ol class="summary-status">
                        <li class="is-active"><span>1</span>
                            <div><b>Company</b><small id="status-company">Not selected</small></div>
                        </li>
                        <li><span>2</span>
                            <div><b>Representative</b><small id="status-representative">Not provided</small></div>
                        </li>
                        <li><span>3</span>
                            <div><b>Contract</b><small id="status-contract">Not configured</small></div>
                        </li>
                    </ol>
                    <dl class="summary-details">
                        <div>
                            <dt>Company</dt>
                            <dd id="summary-company">—</dd>
                        </div>
                        <div>
                            <dt>Location</dt>
                            <dd id="summary-location">—</dd>
                        </div>
                        <div>
                            <dt>Representative</dt>
                            <dd id="summary-name">—</dd>
                        </div>
                        <div>
                            <dt>Email</dt>
                            <dd id="summary-email">—</dd>
                        </div>
                        <div>
                            <dt>Type</dt>
                            <dd id="summary-type">Service</dd>
                        </div>
                        <div>
                            <dt>Offering</dt>
                            <dd id="summary-offering">—</dd>
                        </div>
                        <div class="summary-price">
                            <dt>Final price</dt>
                            <dd id="summary-price">JOD 0.00</dd>
                        </div>
                    </dl>
                    <div class="summary-safe"><span>✓</span>
                        <p><b>Saved securely</b><small>The contract starts in Draft status.</small></p>
                    </div>
                </aside>
            </div>
        </form>
    </div>

    <script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const noteEditor = document.getElementById('note');
            if (noteEditor && window.ClassicEditor) {
                ClassicEditor.create(noteEditor, {
                    toolbar: ['heading', '|', 'bold', 'italic', 'bulletedList', 'numberedList', '|', 'undo', 'redo'],
                }).catch(() => {});
            }

            const form = document.getElementById('sales-form'); let step = 1;
            const panels = [...document.querySelectorAll('.wizard-panel')]; const steps = [...document.querySelectorAll('.wizard-step')]; const statusItems = [...document.querySelectorAll('.summary-status li')];
            const back = document.getElementById('back-step'); const next = document.getElementById('next-step'); const submit = document.getElementById('submit-contract'); const cancel = document.getElementById('cancel-flow');
            const company = document.getElementById('company_id'); const companyMode = document.getElementById('company_mode'); const toggleCompanyMode = document.getElementById('toggle-company-mode'); const newCompanyFields = document.getElementById('new-company-fields'); const newCompanyName = document.getElementById('new_company_name'); const newCompanyLocation = document.getElementById('new_company_location'); const newCompanyPhone = document.getElementById('new_company_phone'); const representativeList = document.getElementById('representative-list'); const addRepresentative = document.getElementById('add-representative'); const typeInputs = [...document.querySelectorAll('input[name="type"]')]; const item = document.getElementById('item_id'); const price = document.getElementById('final_price'); let representativeIndex = {{ count($representatives) }};

            function showStep(value) { step = value; panels.forEach(panel => panel.classList.toggle('is-active', Number(panel.dataset.step) === step)); steps.forEach((node, index) => { node.classList.toggle('is-active', index + 1 === step); node.classList.toggle('is-complete', index + 1 < step); }); statusItems.forEach((node, index) => { node.classList.toggle('is-active', index + 1 === step); node.classList.toggle('is-complete', index + 1 < step); }); back.hidden = step === 1; cancel.hidden = step !== 1; next.hidden = step === 3; submit.hidden = step !== 3; document.getElementById('summary-progress').textContent = `${step} of 3`; window.scrollTo({ top: 0, behavior: 'smooth' }); }
            function validateStep() { const active = panels[step - 1]; const invalid = active.querySelector(':invalid'); if (invalid) { invalid.reportValidity(); invalid.focus(); return false; } return true; }
            function setCompanyMode(mode) { const isNew = mode === 'new'; companyMode.value = isNew ? 'new' : 'existing'; company.disabled = isNew; company.required = !isNew; newCompanyFields.hidden = !isNew; toggleCompanyMode.textContent = isNew ? 'Use existing company' : '+ Add company'; toggleCompanyMode.setAttribute('aria-pressed', String(isNew)); [newCompanyName, newCompanyLocation, newCompanyPhone].forEach(field => field.required = isNew); updateSummary(); }
            function representativeCards() { return [...representativeList.querySelectorAll('[data-representative]')]; }
            function fillCustomer(card, customerSelect) { const option = customerSelect.selectedOptions[0]; if (!option?.value) return; card.querySelector('.representative-name').value = option.dataset.name || ''; card.querySelector('.representative-email').value = option.dataset.email || ''; card.querySelector('.representative-phone').value = option.dataset.phone || ''; updateSummary(); }
            function refreshRepresentatives() { const cards = representativeCards(); cards.forEach((card, index) => { card.querySelector('.representative-card-header strong').textContent = `Representative ${index + 1}`; card.querySelector('[data-remove-representative]').hidden = cards.length === 1; }); updateSummary(); }
            function updateSummary() { const option = company.selectedOptions[0]; const isNew = companyMode.value === 'new'; const companyName = isNew ? newCompanyName.value : option?.dataset.name; const companyLocation = isNew ? newCompanyLocation.value : option?.dataset.location; const names = representativeCards().map(card => card.querySelector('.representative-name').value).filter(Boolean); const emails = representativeCards().map(card => card.querySelector('.representative-email').value).filter(Boolean); document.getElementById('summary-company').textContent = companyName || '—'; document.getElementById('summary-location').textContent = companyLocation || '—'; document.getElementById('status-company').textContent = companyName || 'Not selected'; document.getElementById('summary-name').textContent = names.join(', ') || '—'; document.getElementById('summary-email').textContent = emails.join(', ') || '—'; document.getElementById('status-representative').textContent = names.length ? `${names.length} representative${names.length === 1 ? '' : 's'}` : 'Not provided'; const type = typeInputs.find(input => input.checked)?.value || 'service'; document.getElementById('summary-type').textContent = type === 'tech' ? 'Tech' : 'Service'; document.getElementById('summary-offering').textContent = item.selectedOptions[0]?.dataset.name || '—'; document.getElementById('summary-price').textContent = `JOD ${Number(price.value || 0).toFixed(2)}`; document.getElementById('status-contract').textContent = item.value ? 'Ready to create' : 'Not configured'; }
            async function loadItems() { const selectedType = typeInputs.find(input => input.checked)?.value || 'service'; item.disabled = true; item.innerHTML = '<option>Loading offerings…</option>'; document.getElementById('items-status').textContent = 'Loading available offerings…'; try { const response = await fetch(`{{ route('sales-view.items') }}?type=${selectedType}`, { headers: { 'Accept': 'application/json' } }); if (!response.ok) throw new Error(); const items = await response.json(); item.innerHTML = '<option value="">Select an offering</option>'; items.forEach(entry => { const option = new Option(`${entry.name} — JOD ${Number(entry.price).toFixed(2)}`, entry.id); option.dataset.price = entry.price; option.dataset.name = entry.name; item.add(option); }); item.disabled = false; document.getElementById('items-status').textContent = `${items.length} offerings available`; } catch { item.innerHTML = '<option value="">Could not load offerings</option>'; document.getElementById('items-status').textContent = 'Please try changing the contract type again.'; } updateSummary(); }
            next.addEventListener('click', () => { if (validateStep()) showStep(step + 1); }); back.addEventListener('click', () => showStep(step - 1)); steps.forEach(button => button.addEventListener('click', () => { const target = Number(button.dataset.stepTarget); if (target < step || validateStep()) showStep(target); }));
            addRepresentative.addEventListener('click', () => { representativeList.insertAdjacentHTML('beforeend', `<div class="representative-card" data-representative><div class="representative-card-header"><strong></strong><button type="button" class="representative-remove" data-remove-representative>Remove</button></div><div class="form-grid"><div class="form-group form-group-full"><label class="form-label">Existing customer <span class="optional-label">Optional</span></label><select class="form-input representative-customer" data-customer-select></select><small class="field-hint">Choose a saved customer to fill the contact details automatically.</small></div><div class="form-group"><label class="form-label">Full name <em>*</em></label><input class="form-input representative-name" name="representatives[${representativeIndex}][name]" required maxlength="255" placeholder="e.g. Ahmad Sameer"></div><div class="form-group"><label class="form-label">Work email <em>*</em></label><input class="form-input representative-email" type="email" name="representatives[${representativeIndex}][email]" required maxlength="255" placeholder="name@company.com"></div><div class="form-group form-group-full"><label class="form-label">Phone number <em>*</em></label><div class="phone-input"><select class="phone-country representative-country" name="representatives[${representativeIndex}][country]" aria-label="Representative phone country"></select><input class="form-input representative-phone" name="representatives[${representativeIndex}][phone]" type="text" inputmode="numeric" pattern="[0-9]+" minlength="4" maxlength="20" autocomplete="tel-national" required placeholder="Phone number"></div><small class="field-hint">Used as this representative's initial password.</small></div></div></div>`); const newCard = representativeList.lastElementChild; newCard.querySelector('.representative-country').innerHTML = document.getElementById('country-options-template').innerHTML; newCard.querySelector('.representative-customer').innerHTML = document.getElementById('customer-options-template').innerHTML; representativeIndex++; refreshRepresentatives(); });
            representativeList.addEventListener('click', event => { if (!event.target.matches('[data-remove-representative]') || representativeCards().length === 1) return; event.target.closest('[data-representative]').remove(); refreshRepresentatives(); }); representativeList.addEventListener('change', event => { if (event.target.matches('[data-customer-select]')) fillCustomer(event.target.closest('[data-representative]'), event.target); }); representativeList.addEventListener('input', event => { if (event.target.matches('.representative-phone')) event.target.value = event.target.value.replace(/\D/g, ''); updateSummary(); });
            company.addEventListener('change', updateSummary); toggleCompanyMode.addEventListener('click', () => setCompanyMode(companyMode.value === 'new' ? 'existing' : 'new')); [newCompanyName, newCompanyLocation].forEach(field => field.addEventListener('input', updateSummary)); newCompanyPhone.addEventListener('input', () => { newCompanyPhone.value = newCompanyPhone.value.replace(/\D/g, ''); updateSummary(); }); price.addEventListener('input', updateSummary); item.addEventListener('change', () => { const option = item.selectedOptions[0]; if (option?.dataset.price) price.value = option.dataset.price; updateSummary(); }); typeInputs.forEach(input => input.addEventListener('change', loadItems));
            form.addEventListener('submit', event => { if (!validateStep()) event.preventDefault(); }); setCompanyMode(companyMode.value); refreshRepresentatives(); showStep(1); loadItems(); updateSummary();
        });
    </script>
@endsection
