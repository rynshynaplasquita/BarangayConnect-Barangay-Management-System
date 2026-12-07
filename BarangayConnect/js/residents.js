(() => {
'use strict';
const state = { residents: [], editingId: null };
const body = document.getElementById('residentTableBody');
const empty = document.getElementById('tableEmpty');
const summary = document.getElementById('residentSummary');
const search = document.getElementById('residentSearch');
const filter = document.getElementById('purokFilter');
const modal = document.getElementById('residentModal');
const viewModal = document.getElementById('viewModal');
const form = document.getElementById('residentForm');
const id = document.getElementById('residentId');
const first = document.getElementById('firstName');
const middle = document.getElementById('middleName');
const last = document.getElementById('lastName');
const suffix = document.getElementById('suffix');
const birth = document.getElementById('birthdate');
const age = document.getElementById('age');
const gender = document.getElementById('gender');
const civil = document.getElementById('civilStatus');
const purok = document.getElementById('purok');
const contact = document.getElementById('contact');
const email = document.getElementById('email');
const occupation = document.getElementById('occupation');
const occupationOther = document.getElementById('occupationOther');
const occupationChoices = Array.from(occupation.options).map(option => option.value).filter(value => value && value !== 'Other');
const religion = document.getElementById('religion');
const religionOther = document.getElementById('religionOther');
const nationality = document.getElementById('nationality');
const namePattern = /^[\p{L}]+(?:[ '\u2019-][\p{L}]+)*$/u;
const religionChoices = Array.from(religion.options).map(option => option.value).filter(Boolean);

function toast(message, good = false) {
    if (window.showToast) window.showToast(message, good ? 'success' : 'error');
    else if (!good) alert(message);
}
function safe(value) {
    return String(value ?? '').replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&#039;');
}
function calc(dateValue) {
    if (!dateValue) return '';
    const birthDate = new Date(dateValue + 'T00:00:00');
    const now = new Date();
    if (birthDate > now) return '';
    let years = now.getFullYear() - birthDate.getFullYear();
    const monthDifference = now.getMonth() - birthDate.getMonth();
    if (monthDifference < 0 || (monthDifference === 0 && now.getDate() < birthDate.getDate())) years--;
    return years >= 0 ? years : '';
}
function fullName(resident) {
    return [resident.first_name, resident.middle_name, resident.last_name, resident.suffix].filter(Boolean).join(' ');
}
function normalizedEmail(value) {
    const text = String(value || '').trim();
    if (!text) return '';
    if (/@gmail\.com$/i.test(text)) return text.replace(/@gmail\.com$/i, '@gmail.com');
    return text + '@gmail.com';
}
function getReligionPayload() {
    return religion.value === 'Other' ? religionOther.value.trim() : religion.value;
}
function getOccupationPayload() {
    return occupation.value === 'Other' ? occupationOther.value.trim() : occupation.value;
}
function updateOccupationOther() {
    const show = occupation.value === 'Other';
    occupationOther.style.display = show ? 'block' : 'none';
    occupationOther.required = show;
    if (!show) occupationOther.setCustomValidity('');
}
function updateReligionOther() {
    const show = religion.value === 'Other';
    religionOther.style.display = show ? 'block' : 'none';
    religionOther.required = show;
    if (!show) religionOther.setCustomValidity('');
}
function filtered() {
    const query = search.value.trim().toLowerCase();
    const selectedPurok = filter.value;
    return state.residents.filter(resident =>
        (fullName(resident).toLowerCase().includes(query) || String(resident.contact || '').includes(query)) &&
        (selectedPurok === 'All' || resident.purok === selectedPurok)
    );
}
function render() {
    const list = filtered();
    body.innerHTML = '';
    empty.style.display = list.length ? 'none' : 'block';
    summary.textContent = list.length
        ? `Showing ${list.length} of ${state.residents.length} resident${state.residents.length === 1 ? '' : 's'}`
        : (state.residents.length ? 'No matching residents' : 'Showing 0 residents');
    list.forEach(resident => {
        const tr = document.createElement('tr');
        tr.innerHTML = `<td>${safe(resident.id)}</td><td><strong>${safe(fullName(resident))}</strong></td><td>${safe(resident.birthdate)}</td><td>${safe(resident.age)}</td><td>${safe(resident.gender)}</td><td>${safe(resident.civil_status)}</td><td>${safe(resident.purok)}</td><td>${safe(resident.contact)}</td><td><div class="action-buttons"><button class="action-button action-view" data-a="view" data-id="${safe(resident.id)}" title="View">●</button><button class="action-button action-edit" data-a="edit" data-id="${safe(resident.id)}" title="Edit">✎</button>${resident.citizen_user_id ? '<span class="action-account-linked" title="Citizen account linked">✓</span>' : `<a class="action-button action-account" href="users/create.php?resident_id=${encodeURIComponent(resident.id)}" title="Create Citizen Account">♙</a>`}<button class="action-button action-delete" data-a="delete" data-id="${safe(resident.id)}" title="Delete">×</button></div></td>`;
        body.appendChild(tr);
    });
}
async function load() {
    try {
        const query = new URLSearchParams({ search: search.value.trim(), purok: filter.value });
        const response = await fetch(`api/residents/list.php?${query}`);
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Unable to load resident records.');
        state.residents = data.residents || [];
        render();
    } catch (error) {
        toast('Unable to load resident records. Please check the database and server error log.');
        state.residents = [];
        render();
    }
}

// Event-driven programming activity: one residentSaved event has multiple handlers.
async function handleResidentSavedRefresh(event) {
    await load();
    console.log('Handler 1: Resident list refreshed.');
}
function handleResidentSavedNotification(event) {
    const data = event.detail;
    toast(`Resident ${data.fullName} was ${data.action} successfully.`, true);
    console.log('Handler 2: Success notification displayed.');
}
function handleResidentSavedLog(event) {
    const data = event.detail;
    console.log('Handler 3: Resident activity recorded.', {
        residentId: data.id,
        residentName: data.fullName,
        purok: data.purok,
        action: data.action,
        timestamp: data.timestamp
    });
}
document.addEventListener('residentSaved', handleResidentSavedRefresh);
document.addEventListener('residentSaved', handleResidentSavedNotification);
document.addEventListener('residentSaved', handleResidentSavedLog);
document.addEventListener('residentSaved', event => {
    console.log('Lambda: New resident event detected!', event.detail);
});

function openAdd() {
    state.editingId = null;
    document.getElementById('modalTitle').textContent = 'Add Resident';
    form.reset();
    id.value = '';
    age.value = '';
    religionOther.value = '';
    occupationOther.value = '';
    updateReligionOther();
    updateOccupationOther();
    clearValidation();
    modal.hidden = false;
    first.focus();
}
function openEdit(resident) {
    state.editingId = resident.id;
    document.getElementById('modalTitle').textContent = 'Edit Resident';
    id.value = resident.id;
    first.value = resident.first_name || '';
    middle.value = resident.middle_name || '';
    last.value = resident.last_name || '';
    suffix.value = resident.suffix || '';
    birth.value = resident.birthdate || '';
    age.value = resident.age || calc(resident.birthdate);
    gender.value = resident.gender || '';
    civil.value = resident.civil_status || '';
    purok.value = resident.purok || '';
    contact.value = resident.contact || '';
    email.value = String(resident.email || '').replace(/@gmail\.com$/i, '');
    if (occupationChoices.includes(resident.occupation)) {
        occupation.value = resident.occupation;
        occupationOther.value = '';
    } else if (resident.occupation) {
        occupation.value = 'Other';
        occupationOther.value = resident.occupation;
    } else {
        occupation.value = '';
        occupationOther.value = '';
    }
    updateOccupationOther();
    if (religionChoices.includes(resident.religion)) {
        religion.value = resident.religion;
        religionOther.value = '';
    } else if (resident.religion) {
        religion.value = 'Other';
        religionOther.value = resident.religion;
    } else {
        religion.value = '';
        religionOther.value = '';
    }
    updateReligionOther();
    nationality.value = resident.nationality || '';
    clearValidation();
    modal.hidden = false;
    first.focus();
}
function close() {
    modal.hidden = true;
    state.editingId = null;
    form.reset();
    age.value = '';
    religionOther.value = '';
    occupationOther.value = '';
    updateReligionOther();
    updateOccupationOther();
    clearValidation();
}
function clearValidation() {
    form.querySelectorAll('input, select').forEach(field => field.setCustomValidity(''));
}
function details(label, value, full = false) {
    return `<div class="detail-item${full ? ' full' : ''}"><span class="detail-label">${safe(label)}</span><span class="detail-value">${safe(value || '—')}</span></div>`;
}
function view(resident) {
    document.getElementById('residentDetails').innerHTML = details('ID', resident.id) + details('Full Name', fullName(resident), true) + details('Birthdate', resident.birthdate) + details('Age', resident.age) + details('Sex', resident.gender) + details('Civil Status', resident.civil_status) + details('Purok', resident.purok) + details('Contact Number', resident.contact) + details('Email Address', resident.email) + details('Occupation', resident.occupation) + details('Religion', resident.religion) + details('Nationality', resident.nationality);
    viewModal.hidden = false;
}

// Live field checks for names and phone number.
[first, middle, last].forEach(field => {
    field.addEventListener('input', () => {
        const value = field.value.trim();
        field.setCustomValidity(value && !namePattern.test(value) ? 'Use letters, spaces, hyphens, or apostrophes only. Do not use numbers.' : '');
    });
});
contact.addEventListener('input', () => {
    contact.value = contact.value.replace(/\D/g, '').slice(0, 11);
    contact.setCustomValidity(contact.value && !/^09[0-9]{9}$/.test(contact.value) ? 'Contact number must start with 09 and contain exactly 11 digits.' : '');
});
email.addEventListener('focus', () => {
    email.value = email.value.replace(/@gmail\.com$/i, '');
});
email.addEventListener('blur', () => {
    const value = email.value.trim();
    if (value) email.value = normalizedEmail(value);
});
religion.addEventListener('change', updateReligionOther);
occupation.addEventListener('change', updateOccupationOther);
birth.addEventListener('input', () => age.value = calc(birth.value));
birth.addEventListener('change', () => age.value = calc(birth.value));
search.addEventListener('input', load);
filter.addEventListener('change', load);

form.addEventListener('submit', async event => {
    event.preventDefault();
    clearValidation();
    const firstName = first.value.trim();
    const middleName = middle.value.trim();
    const lastName = last.value.trim();
    if (!namePattern.test(firstName)) {
        first.setCustomValidity('First name may contain letters, spaces, hyphens, and apostrophes only.');
        first.reportValidity();
        return;
    }
    if (middleName && !namePattern.test(middleName)) {
        middle.setCustomValidity('Middle name may contain letters, spaces, hyphens, and apostrophes only.');
        middle.reportValidity();
        return;
    }
    if (!namePattern.test(lastName)) {
        last.setCustomValidity('Last name may contain letters, spaces, hyphens, and apostrophes only.');
        last.reportValidity();
        return;
    }
    const calculatedAge = calc(birth.value);
    if (calculatedAge === '' || calculatedAge > 120) {
        birth.setCustomValidity('Please enter a valid birthdate.');
        birth.reportValidity();
        return;
    }
    if (!/^09[0-9]{9}$/.test(contact.value.trim())) {
        contact.setCustomValidity('Contact number must start with 09 and contain exactly 11 digits.');
        contact.reportValidity();
        return;
    }
    if (!gender.value || !civil.value || !purok.value) {
        toast('Please select sex, civil status, and purok.');
        return;
    }
    if (!occupation.value) {
        occupation.setCustomValidity('Please select an occupation.');
        occupation.reportValidity();
        return;
    }
    if (occupation.value === 'Other' && !occupationOther.value.trim()) {
        occupationOther.setCustomValidity('Please type the resident’s occupation.');
        occupationOther.reportValidity();
        return;
    }
    if (religion.value === 'Other' && !religionOther.value.trim()) {
        religionOther.setCustomValidity('Please type the resident’s religion.');
        religionOther.reportValidity();
        return;
    }
    const emailAddress = normalizedEmail(email.value);
    if (emailAddress && !/^[A-Za-z0-9._%+\-]+@gmail\.com$/.test(emailAddress)) {
        email.setCustomValidity('Enter a Gmail username or a valid @gmail.com address.');
        email.reportValidity();
        return;
    }
    const payload = {
        id: state.editingId,
        first_name: firstName,
        middle_name: middleName,
        last_name: lastName,
        suffix: suffix.value,
        birthdate: birth.value,
        gender: gender.value,
        civil_status: civil.value,
        purok: purok.value,
        contact: contact.value.trim(),
        email: emailAddress,
        occupation: getOccupationPayload(),
        religion: religion.value,
        religion_other: religion.value === 'Other' ? religionOther.value.trim() : '',
        nationality: nationality.value.trim()
    };
    try {
        const response = await fetch('api/residents/save.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await response.json();
        if (!response.ok || !data.success) {
            toast(data.message || 'Unable to save resident.');
            return;
        }
        document.dispatchEvent(new CustomEvent('residentSaved', {
            detail: {
                id: data.id || state.editingId,
                fullName: data.fullName || [payload.first_name, payload.middle_name, payload.last_name, payload.suffix].filter(Boolean).join(' '),
                purok: payload.purok,
                action: state.editingId ? 'updated' : 'added',
                timestamp: new Date().toLocaleString()
            }
        }));
        close();
    } catch (error) {
        toast('Unable to save resident record. Please try again.');
    }
});

body.addEventListener('click', async event => {
    const button = event.target.closest('[data-a]');
    if (!button) return;
    const resident = state.residents.find(item => String(item.id) === String(button.dataset.id));
    if (!resident) return;
    if (button.dataset.a === 'view') view(resident);
    if (button.dataset.a === 'edit') openEdit(resident);
    if (button.dataset.a === 'delete' && confirm(`Delete ${fullName(resident)} from the resident list?`)) {
        try {
            const response = await fetch('api/residents/delete.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: resident.id })
            });
            const data = await response.json();
            if (data.success) { toast(data.message, true); await load(); }
            else toast(data.message || 'Delete failed.');
        } catch (error) { toast('Unable to delete resident.'); }
    }
});

document.getElementById('addResidentButton').addEventListener('click', openAdd);
document.getElementById('emptyAddButton').addEventListener('click', openAdd);
document.getElementById('closeModal').addEventListener('click', close);
document.getElementById('cancelModal').addEventListener('click', close);
document.getElementById('closeViewModal').addEventListener('click', () => viewModal.hidden = true);
document.getElementById('closeViewButton').addEventListener('click', () => viewModal.hidden = true);
modal.addEventListener('click', event => { if (event.target === modal) close(); });
viewModal.addEventListener('click', event => { if (event.target === viewModal) viewModal.hidden = true; });
document.addEventListener('keydown', event => { if (event.key === 'Escape') { close(); viewModal.hidden = true; } });
document.getElementById('mobileMenu')?.addEventListener('click', () => document.getElementById('sidebar').classList.toggle('open'));
document.querySelectorAll('[data-coming-soon]').forEach(element => element.addEventListener('click', event => {
    event.preventDefault(); toast(element.dataset.comingSoon + ' will be connected in the next module.');
}));

// CSV import is retained. Imported records are still validated by save.php.
const fileInput = document.getElementById('csvFile');
document.getElementById('importButton').addEventListener('click', () => fileInput?.click());
fileInput?.addEventListener('change', () => {
    const file = fileInput.files?.[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = async () => {
        const lines = String(reader.result || '').split(/\r?\n/).map(line => line.trim()).filter(Boolean);
        if (lines.length < 2) { toast('The CSV file has no resident records.'); return; }
        const headers = lines[0].split(',').map(value => value.trim().toLowerCase());
        const required = ['first name', 'last name', 'birthdate', 'gender', 'civil status', 'purok', 'contact', 'occupation', 'religion', 'nationality'];
        if (!required.every(value => headers.includes(value))) {
            toast('CSV needs First Name, Last Name, Birthdate, Gender, Civil Status, Purok, Contact, Occupation, Religion, Nationality.');
            return;
        }
        let imported = 0;
        for (const line of lines.slice(1)) {
            const values = line.split(',').map(value => value.trim());
            const get = key => values[headers.indexOf(key)] || '';
            const rawReligion = get('religion');
            const data = {
                first_name: get('first name'), middle_name: get('middle name'), last_name: get('last name'), suffix: get('suffix'),
                birthdate: get('birthdate'), gender: get('gender'), civil_status: get('civil status'), purok: get('purok'),
                contact: get('contact'), email: get('email'), occupation: get('occupation'),
                religion: religionChoices.includes(rawReligion) ? rawReligion : 'Other',
                religion_other: religionChoices.includes(rawReligion) ? '' : rawReligion,
                nationality: get('nationality')
            };
            if (!data.first_name || !data.last_name || !data.birthdate || !data.gender || !data.civil_status || !data.purok || !data.contact || !data.occupation || !rawReligion || !data.nationality) continue;
            data.email = normalizedEmail(data.email);
            try {
                const response = await fetch('api/residents/save.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
                const result = await response.json();
                if (response.ok && result.success) imported++;
            } catch (error) { /* Continue importing remaining rows. */ }
        }
        await load();
        toast(imported ? `${imported} resident record(s) imported.` : 'No valid resident rows were imported.', !!imported);
    };
    reader.onerror = () => toast('Unable to read the CSV file.');
    reader.readAsText(file);
    fileInput.value = '';
});

load();
})();
