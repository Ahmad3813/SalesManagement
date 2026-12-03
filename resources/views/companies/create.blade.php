@extends('layouts.app')

@section('title', 'Create Company')
@section('page_title', 'Create Company')

@section('content')
    <div class="dashboard-content sales-page">
        <div class="dashboard-banner">
            <div class="banner-text">
                <h1 class="banner-title">Create Company</h1>
                <p class="banner-subtitle">Complete company information, assign sales employees, and add representatives in three steps.</p>
            </div>
            <a href="{{ route('company.index') }}" class="btn btn-secondary">← Back to Companies</a>
        </div>

        @if ($errors->any())
            <div class="alert alert-error">
                <strong>Please review the form.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('company.store') }}" method="POST" id="company-wizard-form" novalidate>
            @csrf
            <div class="sales-workspace">
                <main class="sales-wizard">
                    <nav class="wizard-steps" aria-label="Company creation steps">
                        <button type="button" class="wizard-step is-active" data-step-target="1">
                            <span>1</span><b>Company Info</b>
                        </button>
                        <i></i>
                        <button type="button" class="wizard-step" data-step-target="2">
                            <span>2</span><b>Sales Employees</b>
                        </button>
                        <i></i>
                        <button type="button" class="wizard-step" data-step-target="3">
                            <span>3</span><b>Representatives</b>
                        </button>
                    </nav>

                    <section class="wizard-panel is-active" data-step="1">
                        <div class="wizard-panel-heading">
                            <span>01</span>
                            <div>
                                <h2>Company Information</h2>
                                <p>Enter the official contact and location details for the company.</p>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="form-group form-group-full">
                                <label for="name" class="form-label">Company Name <em>*</em></label>
                                <input type="text" id="name" name="name"
                                    class="form-input @error('name') is-invalid @enderror"
                                    value="{{ old('name') }}" maxlength="255" autocomplete="organization"
                                    placeholder="e.g. Acme Company" required autofocus>
                                @error('name')<span class="form-error">{{ $message }}</span>@enderror
                            </div>

                            <div class="form-group">
                                <label for="location" class="form-label">Location <em>*</em></label>
                                <input type="text" id="location" name="location"
                                    class="form-input @error('location') is-invalid @enderror"
                                    value="{{ old('location') }}" maxlength="255" autocomplete="address-level2"
                                    placeholder="e.g. Amman" required>
                                @error('location')<span class="form-error">{{ $message }}</span>@enderror
                            </div>

                            <div class="form-group">
                                <label for="phone" class="form-label">Phone <em>*</em></label>
                                <div class="phone-input @error('phone') has-error @enderror @error('phone_country') has-error @enderror">
                                    <select class="phone-country" id="phone_country" name="phone_country"
                                        aria-label="Company phone country" required>
                                        @foreach ($countries as $country)
                                            <option value="{{ $country['region'] }}"
                                                data-calling-code="{{ $country['calling_code'] }}"
                                                @selected(old('phone_country', 'JO') === $country['region'])>
                                                {{ $country['name'] }} (+{{ $country['calling_code'] }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <input type="text" id="phone" name="phone"
                                        class="form-input @error('phone') is-invalid @enderror"
                                        value="{{ old('phone') }}" inputmode="numeric" pattern="[0-9]+"
                                        maxlength="20" autocomplete="tel-national" placeholder="Phone number"
                                        data-phone-only required>
                                </div>
                                @error('phone_country')<span class="form-error">{{ $message }}</span>@enderror
                                @error('phone')<span class="form-error">{{ $message }}</span>@enderror
                                <span class="form-help">Choose the country, then enter the local phone number.</span>
                            </div>
                        </div>
                    </section>

                    <section class="wizard-panel" data-step="2">
                        <div class="wizard-panel-heading">
                            <span>02</span>
                            <div>
                                <h2>Sales Employees</h2>
                                <p>Select at least one employee (role: employee) who manages this company.</p>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="employee_ids" class="form-label">Sales Employees <em>*</em></label>
                            @if ($employees->isNotEmpty())
                                <input type="search" id="employee-search" class="form-input wizard-search-input"
                                    placeholder="Search sales employees by name or email...">
                            @endif

                            <div class="employee-picker @error('employee_ids') is-invalid @enderror @error('employee_ids.*') is-invalid @enderror"
                                id="employee_ids">
                                @forelse ($employees as $employee)
                                    <label class="employee-option"
                                        data-search="{{ mb_strtolower($employee->name.' '.$employee->email) }}">
                                        <input type="checkbox" name="employee_ids[]" value="{{ $employee->id }}"
                                            data-name="{{ $employee->name }}" data-employee-checkbox
                                            @checked(in_array($employee->id, $selectedEmployeeIds, true))>
                                        <span class="employee-avatar">{{ mb_strtoupper(mb_substr($employee->name, 0, 1)) }}</span>
                                        <span><b>{{ $employee->name }}</b><small>{{ $employee->email }}</small></span>
                                        <i aria-hidden="true">✓</i>
                                    </label>
                                @empty
                                    <p class="company-team-empty wizard-empty-picker">
                                        No users with the employee role found. Please create an employee user first.
                                    </p>
                                @endforelse
                            </div>
                            <span class="form-help">Required: select one or more sales employees with the employee role.</span>
                            <span class="form-error wizard-step-error" id="employee-step-error" hidden>
                                Please select at least one sales employee.
                            </span>
                            @error('employee_ids')<span class="form-error">{{ $message }}</span>@enderror
                            @error('employee_ids.*')<span class="form-error">{{ $message }}</span>@enderror
                        </div>
                    </section>

                    <section class="wizard-panel" data-step="3">
                        <div class="wizard-panel-heading">
                            <span>03</span>
                            <div>
                                <h2>Company Representatives</h2>
                                <p>Select existing customers or add new representative users for this company.</p>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="customer_ids" class="form-label">
                                Existing Customers
                                <span class="optional-label">Role: customer</span>
                            </label>
                            @if ($customers->isNotEmpty())
                                <input type="search" id="customer-search" class="form-input wizard-search-input"
                                    placeholder="Search customers by name or email...">
                            @endif

                            <div class="employee-picker @error('customer_ids') is-invalid @enderror @error('customer_ids.*') is-invalid @enderror"
                                id="customer_ids">
                                @forelse ($customers as $customer)
                                    <label class="employee-option"
                                        data-search="{{ mb_strtolower($customer->name.' '.$customer->email.' '.$customer->phone) }}">
                                        <input type="checkbox" name="customer_ids[]" value="{{ $customer->id }}"
                                            data-name="{{ $customer->name }}" data-customer-checkbox
                                            @checked(in_array($customer->id, $selectedCustomerIds, true))>
                                        <span class="employee-avatar">{{ mb_strtoupper(mb_substr($customer->name, 0, 1)) }}</span>
                                        <span>
                                            <b>{{ $customer->name }}</b>
                                            <small>{{ $customer->email }}@if ($customer->phone) · {{ $customer->phone }}@endif</small>
                                        </span>
                                        <i aria-hidden="true">✓</i>
                                    </label>
                                @empty
                                    <p class="company-team-empty wizard-empty-picker">
                                        No saved customer users yet. Add a new representative user below.
                                    </p>
                                @endforelse
                            </div>
                            @error('customer_ids')<span class="form-error">{{ $message }}</span>@enderror
                            @error('customer_ids.*')<span class="form-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="wizard-section-divider">
                            <div class="representative-toolbar">
                                <span>Add new representative users (saved automatically with the customer role).</span>
                                <button type="button" class="btn btn-secondary" id="add-representative">+ Add New User</button>
                            </div>

                            <div class="representative-list" id="representative-list">
                                @foreach ($representatives as $index => $representative)
                                    <div class="representative-card" data-representative>
                                        <div class="representative-card-header">
                                            <strong>New Representative {{ $loop->iteration }}</strong>
                                            <button type="button" class="representative-remove" data-remove-representative>Remove</button>
                                        </div>
                                        <div class="form-grid">
                                            <div class="form-group">
                                                <label class="form-label">Full Name <em>*</em></label>
                                                <input type="text"
                                                    class="form-input representative-name @error("representatives.{$index}.name") is-invalid @enderror"
                                                    name="representatives[{{ $index }}][name]"
                                                    value="{{ $representative['name'] ?? '' }}"
                                                    maxlength="255" placeholder="e.g. Ahmad Sameer" required>
                                                @error("representatives.{$index}.name")
                                                    <span class="form-error">{{ $message }}</span>
                                                @enderror
                                            </div>

                                            <div class="form-group">
                                                <label class="form-label">Email Address <em>*</em></label>
                                                <input type="email"
                                                    class="form-input representative-email @error("representatives.{$index}.email") is-invalid @enderror"
                                                    name="representatives[{{ $index }}][email]"
                                                    value="{{ $representative['email'] ?? '' }}"
                                                    maxlength="255" placeholder="name@company.com" required>
                                                @error("representatives.{$index}.email")
                                                    <span class="form-error">{{ $message }}</span>
                                                @enderror
                                            </div>

                                            <div class="form-group form-group-full">
                                                <label class="form-label">Phone Number <em>*</em></label>
                                                <div class="phone-input @error("representatives.{$index}.phone") has-error @enderror @error("representatives.{$index}.country") has-error @enderror">
                                                    <select class="phone-country representative-country"
                                                        name="representatives[{{ $index }}][country]"
                                                        aria-label="Representative phone country" required>
                                                        @foreach ($countries as $country)
                                                            <option value="{{ $country['region'] }}"
                                                                @selected(($representative['country'] ?? 'JO') === $country['region'])>
                                                                {{ $country['name'] }} (+{{ $country['calling_code'] }})
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                    <input type="text"
                                                        class="form-input representative-phone @error("representatives.{$index}.phone") is-invalid @enderror"
                                                        name="representatives[{{ $index }}][phone]"
                                                        value="{{ $representative['phone'] ?? '' }}"
                                                        inputmode="numeric" pattern="[0-9]+" minlength="4" maxlength="20"
                                                        autocomplete="tel-national" placeholder="Phone number"
                                                        data-phone-only required>
                                                </div>
                                                @error("representatives.{$index}.country")
                                                    <span class="form-error">{{ $message }}</span>
                                                @enderror
                                                @error("representatives.{$index}.phone")
                                                    <span class="form-error">{{ $message }}</span>
                                                @enderror
                                                <small class="field-hint">Used as this representative's initial password.</small>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <span class="form-error wizard-step-error" id="representative-step-error" hidden>
                                Please select at least one existing customer or add a new representative.
                            </span>
                            @error('representatives')<span class="form-error">{{ $message }}</span>@enderror
                        </div>
                    </section>

                    <footer class="wizard-actions">
                        <button type="button" class="btn btn-secondary" id="back-step" hidden>← Back</button>
                        <a href="{{ route('company.index') }}" class="btn btn-secondary" id="cancel-flow">Cancel</a>
                        <button type="button" class="btn btn-primary" id="next-step">Continue <span>→</span></button>
                        <button type="submit" class="btn btn-primary" id="submit-company" hidden>Create Company <span>→</span></button>
                    </footer>
                </main>

                <aside class="contract-summary" aria-live="polite">
                    <div class="summary-heading">
                        <div>
                            <h2>Company Summary</h2>
                            <p>Updates as you complete each step.</p>
                        </div>
                        <span id="summary-progress">1 of 3</span>
                    </div>

                    <ol class="summary-status">
                        <li class="is-active">
                            <span>1</span>
                            <div><b>Company Info</b><small id="status-company">Not completed</small></div>
                        </li>
                        <li>
                            <span>2</span>
                            <div><b>Sales Employees</b><small id="status-employees">Required</small></div>
                        </li>
                        <li>
                            <span>3</span>
                            <div><b>Representatives</b><small id="status-representatives">Required</small></div>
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
                            <dt>Phone</dt>
                            <dd id="summary-phone">—</dd>
                        </div>
                        <div>
                            <dt>Sales Employees</dt>
                            <dd id="summary-employees">—</dd>
                        </div>
                        <div>
                            <dt>Representatives</dt>
                            <dd id="summary-representatives">—</dd>
                        </div>
                    </dl>

                    <div class="summary-safe">
                        <span>✓</span>
                        <p><b>Saved in one transaction</b><small>Company, employee assignments, and new customer accounts are saved together.</small></p>
                    </div>
                </aside>
            </div>
        </form>
    </div>

    <template id="representative-card-template">
        <div class="representative-card" data-representative>
            <div class="representative-card-header">
                <strong>New Representative</strong>
                <button type="button" class="representative-remove" data-remove-representative>Remove</button>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Full Name <em>*</em></label>
                    <input type="text" class="form-input representative-name"
                        name="representatives[__INDEX__][name]" maxlength="255"
                        placeholder="e.g. Ahmad Sameer" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Email Address <em>*</em></label>
                    <input type="email" class="form-input representative-email"
                        name="representatives[__INDEX__][email]" maxlength="255"
                        placeholder="name@company.com" required>
                </div>

                <div class="form-group form-group-full">
                    <label class="form-label">Phone Number <em>*</em></label>
                    <div class="phone-input">
                        <select class="phone-country representative-country"
                            name="representatives[__INDEX__][country]"
                            aria-label="Representative phone country" required>
                            @foreach ($countries as $country)
                                <option value="{{ $country['region'] }}" @selected($country['region'] === 'JO')>
                                    {{ $country['name'] }} (+{{ $country['calling_code'] }})
                                </option>
                            @endforeach
                        </select>
                        <input type="text" class="form-input representative-phone"
                            name="representatives[__INDEX__][phone]" inputmode="numeric"
                            pattern="[0-9]+" minlength="4" maxlength="20"
                            autocomplete="tel-national" placeholder="Phone number"
                            data-phone-only required>
                    </div>
                    <small class="field-hint">Used as this representative's initial password.</small>
                </div>
            </div>
        </div>
    </template>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('company-wizard-form');
            const panels = [...document.querySelectorAll('.wizard-panel')];
            const steps = [...document.querySelectorAll('.wizard-step')];
            const statusItems = [...document.querySelectorAll('.summary-status li')];
            const backBtn = document.getElementById('back-step');
            const nextBtn = document.getElementById('next-step');
            const submitBtn = document.getElementById('submit-company');
            const cancelBtn = document.getElementById('cancel-flow');

            const nameInput = document.getElementById('name');
            const locationInput = document.getElementById('location');
            const phoneCountryInput = document.getElementById('phone_country');
            const phoneInput = document.getElementById('phone');

            const employeePicker = document.getElementById('employee_ids');
            const employeeError = document.getElementById('employee-step-error');
            const employeeSearch = document.getElementById('employee-search');

            const customerPicker = document.getElementById('customer_ids');
            const customerSearch = document.getElementById('customer-search');
            const representativeList = document.getElementById('representative-list');
            const representativeError = document.getElementById('representative-step-error');
            const addRepresentativeBtn = document.getElementById('add-representative');
            const representativeTemplate = document.getElementById('representative-card-template');

            let currentStep = {{ $initialStep }};
            let representativeIndex = {{ $nextRepresentativeIndex }};

            function representativeCards() {
                return [...representativeList.querySelectorAll('[data-representative]')];
            }

            function checkedEmployees() {
                return [...document.querySelectorAll('[data-employee-checkbox]:checked')];
            }

            function checkedCustomers() {
                return [...document.querySelectorAll('[data-customer-checkbox]:checked')];
            }

            function showStep(stepNumber, shouldScroll = true) {
                currentStep = stepNumber;
                panels.forEach(panel => {
                    panel.classList.toggle('is-active', Number(panel.dataset.step) === currentStep);
                });
                steps.forEach((button, index) => {
                    button.classList.toggle('is-active', index + 1 === currentStep);
                    button.classList.toggle('is-complete', index + 1 < currentStep);
                });
                statusItems.forEach((item, index) => {
                    item.classList.toggle('is-active', index + 1 === currentStep);
                    item.classList.toggle('is-complete', index + 1 < currentStep);
                });

                backBtn.hidden = currentStep === 1;
                cancelBtn.hidden = currentStep !== 1;
                nextBtn.hidden = currentStep === 3;
                submitBtn.hidden = currentStep !== 3;
                document.getElementById('summary-progress').textContent = `${currentStep} of 3`;
                if (shouldScroll) {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            }

            function clearEmployeeError() {
                employeeError.hidden = true;
                employeePicker.classList.remove('is-invalid');
            }

            function clearRepresentativeError() {
                representativeError.hidden = true;
                customerPicker.classList.remove('is-invalid');
            }

            function validatePanelFields(panel, stepNumber) {
                const fields = [...panel.querySelectorAll('input, select, textarea')].filter(field => !field.disabled);

                for (const field of fields) {
                    if (!field.checkValidity()) {
                        showStep(stepNumber);
                        field.reportValidity();
                        field.focus();
                        return false;
                    }
                }

                return true;
            }

            function validateStep(stepNumber) {
                if (stepNumber === 1) {
                    return validatePanelFields(panels[0], 1);
                }

                if (stepNumber === 2) {
                    if (checkedEmployees().length === 0) {
                        showStep(2);
                        employeeError.hidden = false;
                        employeePicker.classList.add('is-invalid');
                        return false;
                    }

                    clearEmployeeError();
                    return true;
                }

                if (stepNumber === 3) {
                    const hasRepresentatives = checkedCustomers().length > 0 || representativeCards().length > 0;

                    if (!hasRepresentatives) {
                        showStep(3);
                        representativeError.hidden = false;
                        customerPicker.classList.add('is-invalid');
                        return false;
                    }

                    clearRepresentativeError();
                    return validatePanelFields(panels[2], 3);
                }

                return true;
            }

            function refreshRepresentativeHeaders() {
                representativeCards().forEach((card, index) => {
                    card.querySelector('.representative-card-header strong').textContent = `New Representative ${index + 1}`;
                });
                updateSummary();
            }

            function updateSummary() {
                const companyName = nameInput.value.trim();
                const location = locationInput.value.trim();
                const callingCode = phoneCountryInput.selectedOptions[0]?.dataset.callingCode || '';
                const phone = phoneInput.value.trim();
                const formattedPhone = phone ? `+${callingCode} ${phone}` : '';

                const employeeNames = checkedEmployees().map(input => input.dataset.name).filter(Boolean);
                const selectedCustomerNames = checkedCustomers().map(input => input.dataset.name).filter(Boolean);
                const newRepresentativeNames = representativeCards()
                    .map(card => card.querySelector('.representative-name').value.trim())
                    .filter(Boolean);
                const allRepresentativeNames = [...selectedCustomerNames, ...newRepresentativeNames];
                const totalRepresentatives = selectedCustomerNames.length + representativeCards().length;

                document.getElementById('summary-company').textContent = companyName || '—';
                document.getElementById('summary-location').textContent = location || '—';
                document.getElementById('summary-phone').textContent = formattedPhone || '—';
                document.getElementById('summary-employees').textContent = employeeNames.join(', ') || '—';
                document.getElementById('summary-representatives').textContent = allRepresentativeNames.join(', ') || '—';

                document.getElementById('status-company').textContent =
                    companyName && location && phone ? companyName : 'Not completed';
                document.getElementById('status-employees').textContent =
                    employeeNames.length ? `${employeeNames.length} selected` : 'Required';
                document.getElementById('status-representatives').textContent =
                    totalRepresentatives ? `${totalRepresentatives} selected` : 'Required';
            }

            function bindSearch(searchInput, container) {
                if (!searchInput || !container) {
                    return;
                }

                searchInput.addEventListener('input', () => {
                    const query = searchInput.value.trim().toLowerCase();
                    container.querySelectorAll('.employee-option').forEach(option => {
                        option.hidden = query !== '' && !(option.dataset.search || '').includes(query);
                    });
                });
            }

            nextBtn.addEventListener('click', () => {
                if (validateStep(currentStep)) {
                    showStep(currentStep + 1);
                }
            });

            backBtn.addEventListener('click', () => {
                showStep(currentStep - 1);
            });

            steps.forEach(button => {
                button.addEventListener('click', () => {
                    const target = Number(button.dataset.stepTarget);

                    if (target < currentStep) {
                        showStep(target);
                        return;
                    }

                    for (let stepToCheck = currentStep; stepToCheck < target; stepToCheck++) {
                        if (!validateStep(stepToCheck)) {
                            return;
                        }
                    }

                    showStep(target);
                });
            });

            addRepresentativeBtn.addEventListener('click', () => {
                const html = representativeTemplate.innerHTML.replace(/__INDEX__/g, String(representativeIndex));
                representativeList.insertAdjacentHTML('beforeend', html);
                representativeIndex++;
                clearRepresentativeError();
                refreshRepresentativeHeaders();
            });

            representativeList.addEventListener('click', event => {
                if (!event.target.matches('[data-remove-representative]')) {
                    return;
                }

                event.target.closest('[data-representative]').remove();
                refreshRepresentativeHeaders();
            });

            form.addEventListener('input', event => {
                if (event.target.matches('[data-phone-only]')) {
                    event.target.value = event.target.value.replace(/\D/g, '');
                }

                updateSummary();
            });

            form.addEventListener('change', event => {
                if (event.target.matches('[data-employee-checkbox]') && checkedEmployees().length > 0) {
                    clearEmployeeError();
                }

                if (event.target.matches('[data-customer-checkbox]') && checkedCustomers().length > 0) {
                    clearRepresentativeError();
                }

                updateSummary();
            });

            form.addEventListener('submit', event => {
                if (!validateStep(1) || !validateStep(2) || !validateStep(3)) {
                    event.preventDefault();
                }
            });

            bindSearch(employeeSearch, employeePicker);
            bindSearch(customerSearch, customerPicker);
            refreshRepresentativeHeaders();
            showStep(currentStep, false);
            updateSummary();
        });
    </script>
@endsection
