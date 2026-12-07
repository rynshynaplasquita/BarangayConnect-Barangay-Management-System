<?php
require_once __DIR__ . '/includes/auth.php';
require_admin();
$basePath='';
$pageTitle='Residents';
$pageHeading='Manage Residents';
$activePage='residents';
require __DIR__ . '/includes/admin_header.php';
require __DIR__ . '/includes/admin_sidebar.php';
?>
<div class="admin-main">
<?php require __DIR__ . '/includes/admin_topbar.php'; ?>
<main class="admin-content residents-content">
<section class="panel residents-panel">
<div class="resident-toolbar">
<div class="toolbar-left">
<label class="search-box"><span>⌕</span><input id="residentSearch" type="search" placeholder="Search resident..." autocomplete="off"></label>
<label class="filter-box"><span>Filter by Purok</span><select id="purokFilter"><option value="All">All</option><?php for($i=1;$i<=7;$i++):?><option value="Purok <?=$i?>">Purok <?=$i?></option><?php endfor;?></select></label>
</div>
<div class="toolbar-actions"><button class="import-button" id="importButton" type="button">⇧&nbsp; Import Residents</button><input id="csvFile" type="file" accept=".csv,text/csv" hidden><button class="add-button" id="addResidentButton" type="button">+&nbsp; Add Resident</button></div>
</div>
<div class="table-wrap"><table class="resident-table"><thead><tr><th>ID</th><th>Full Name</th><th>Birthdate</th><th>Age</th><th>Sex</th><th>Civil Status</th><th>Purok</th><th>Contact</th><th>Actions</th></tr></thead><tbody id="residentTableBody"></tbody></table><div class="table-empty" id="tableEmpty"><div class="empty-icon large">♟</div><h3>No residents yet</h3><p>Resident records will appear here after you add a citizen.</p><button class="add-button small" id="emptyAddButton" type="button">+ Add Resident</button></div></div>
<div class="table-footer"><span id="residentSummary">Showing 0 residents</span></div>
</section></main></div>
<div class="modal-backdrop" id="residentModal" hidden><section class="modal-card" role="dialog" aria-modal="true" aria-labelledby="modalTitle"><div class="modal-header"><div><h2 id="modalTitle">Add Resident</h2><p>Enter the resident information below.</p></div><button class="modal-close" id="closeModal" type="button" aria-label="Close">×</button></div>
<form id="residentForm" novalidate><input type="hidden" id="residentId"><div class="form-grid">
<label><span>First Name *</span><input id="firstName" maxlength="50" placeholder="Enter first name" autocomplete="given-name" required pattern="[\p{L}][\p{L} '\u2019-]*" title="Use letters, spaces, hyphens, or apostrophes only."></label>
<label><span>Middle Name</span><input id="middleName" maxlength="50" placeholder="Enter middle name" autocomplete="additional-name" pattern="[\p{L}][\p{L} '\u2019-]*" title="Use letters, spaces, hyphens, or apostrophes only."></label>
<label><span>Last Name *</span><input id="lastName" maxlength="50" placeholder="Enter last name" autocomplete="family-name" required pattern="[\p{L}][\p{L} '\u2019-]*" title="Use letters, spaces, hyphens, or apostrophes only."></label>
<label><span>Suffix</span><select id="suffix"><option value="">None</option><option>Jr.</option><option>Sr.</option><option>I</option><option>II</option><option>III</option></select></label>
<label><span>Birthdate *</span><input id="birthdate" type="date" required></label><label><span>Age</span><input id="age" type="number" readonly placeholder="Auto-calculated"></label>
<label><span>Sex *</span><select id="gender" required><option value="" selected disabled>Select sex</option><option value="Male">Male</option><option value="Female">Female</option></select></label>
<label><span>Civil Status *</span><select id="civilStatus" required><option value="" selected disabled>Select civil status</option><option>Single</option><option>Married</option><option>Widowed</option><option>Divorced</option><option>Separated</option></select></label>
<label><span>Purok *</span><select id="purok" required><option value="" selected disabled>Select purok</option><?php for($i=1;$i<=7;$i++):?><option value="Purok <?=$i?>">Purok <?=$i?></option><?php endfor;?></select></label>
<label><span>Contact Number *</span><input id="contact" type="tel" inputmode="numeric" maxlength="11" minlength="11" pattern="09[0-9]{9}" placeholder="09XXXXXXXXX" autocomplete="tel" required title="Must start with 09 and contain exactly 11 digits."></label>
<label><span>Email Address</span><input id="email" type="text" maxlength="120" placeholder="Enter Gmail username (e.g. juan123)" autocomplete="email" inputmode="email"><small id="emailHelp" style="display:block;color:#64748b;margin-top:4px;font-size:12px">@gmail.com will be added automatically.</small></label>
<label><span>Occupation *</span><select id="occupation" required><option value="" selected disabled>Select occupation</option><option>Student</option><option>Unemployed</option><option>Self-employed</option><option>Government Employee</option><option>Private Employee</option><option>Business Owner</option><option>Farmer</option><option>Fisherman/Fisherwoman</option><option>Housewife/Househusband</option><option>Retired</option><option>Other</option></select><input id="occupationOther" maxlength="100" placeholder="Enter your occupation" style="display:none;margin-top:8px" aria-label="Other occupation"></label>
<label><span>Religion *</span><select id="religion" required><option value="" selected disabled>Select religion</option><option>Roman Catholic</option><option>Christian</option><option>Iglesia ni Cristo</option><option>Islam</option><option>Seventh-day Adventist</option><option>Jehovah's Witnesses</option><option>Baptist</option><option>Born Again Christian</option><option>United Church of Christ in the Philippines</option><option>Other</option></select><input id="religionOther" maxlength="100" placeholder="Type religion" style="display:none;margin-top:8px" aria-label="Other religion"></label>
<label><span>Nationality *</span><input id="nationality" maxlength="100" placeholder="Enter nationality" required></label>
</div><div class="modal-actions"><button class="cancel-button" id="cancelModal" type="button">Cancel</button><button class="add-button" type="submit">Save Resident</button></div></form></section></div>
<div class="modal-backdrop" id="viewModal" hidden><section class="modal-card" role="dialog" aria-modal="true"><div class="modal-header"><div><h2>Resident Details</h2><p>Information for the selected resident.</p></div><button class="modal-close" id="closeViewModal" type="button">×</button></div><div class="details-grid" id="residentDetails"></div><div class="modal-actions"><button class="cancel-button" id="closeViewButton" type="button">Close</button></div></section></div>
<script src="js/residents.js"></script><?php require __DIR__ . '/includes/admin_footer.php'; ?>
