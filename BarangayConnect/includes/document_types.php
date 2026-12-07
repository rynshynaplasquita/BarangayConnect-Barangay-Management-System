<?php
function bc_document_types(string $category): array {
 return $category === 'certificate' ? ['Certificate of Residency', 'Certificate of Indigency', 'Certificate of Good Moral Character', 'Certificate of First Time Jobseeker', 'Certificate of Low Income', 'Certificate of No Income', 'Certificate of Unemployment', 'Certificate of Solo Parent', 'Certificate of Cohabitation', 'Certificate of Guardianship', 'Certificate of Non-Residency', 'Certificate of House Ownership', 'Certificate of Actual Occupancy', 'Certificate of Farming', 'Certificate of Livelihood', 'Certificate of Calamity Victim', 'Certificate of Displacement', 'Certificate of No Business', 'Certificate of Business Existence', 'Certificate of Land Occupancy', 'Certificate of No Property', 'Certificate of Relationship', 'Certificate of Dependency', 'Certificate of Burial Assistance', 'Certificate of Late Registration', 'Certificate of Animal Ownership', 'Certificate of Tribal Membership', 'Other Certificate'] : ['Barangay Clearance', 'Barangay Business Clearance', 'Barangay Construction Clearance', 'Barangay Fencing Clearance', 'Barangay Excavation Clearance', 'Barangay Clearance for Tree Cutting', 'Barangay Clearance for Special Events', 'Other Clearance'];
}
function bc_resolve_document(string $category,array $post): string {
 $type=trim((string)($post['clearance_type']??''));
 if(!in_array($type,bc_document_types($category),true))return '';
 if($type==='Other Certificate'||$type==='Other Clearance'){
  $custom=trim((string)($post['other_document']??''));
  if($custom===''||mb_strlen($custom)>75)return '';
  return ($category==='certificate'?'Certificate - ':'Clearance - ').$custom;
 }
 return $type;
}
function bc_other_script(): void { ?>
<script>(()=>{const select=document.querySelector('select[name="clearance_type"]'),field=document.getElementById('otherDocument');if(!select||!field)return;const input=field.querySelector('input');function sync(){const show=select.value.startsWith('Other ');field.hidden=!show;field.style.display=show?'':'none';input.disabled=!show;input.required=show;}select.addEventListener('change',sync);sync();})();</script>
<?php }
