<?php
require_once __DIR__.'/manual_schedule.php';
require_once __DIR__.'/../includes/smtp_mailer.php';
function mc_load(PDO $pdo,int $id): array {
 $q=$pdo->prepare('SELECT state_json FROM manual_blotter_case WHERE record_id=?');$q->execute([$id]);return json_decode((string)$q->fetchColumn(),true) ?: ['contacts'=>[], 'history'=>[], 'mail'=>[]];
}
function mc_save(PDO $pdo,int $id,array $s): void {
 $pdo->prepare('INSERT INTO manual_blotter_case(record_id,state_json) VALUES(?,?) ON DUPLICATE KEY UPDATE state_json=VALUES(state_json)')->execute([$id,json_encode($s,JSON_THROW_ON_ERROR)]);
}
function mc_refresh_contacts(PDO $pdo,array &$s,array $r): void {
 $rows=$pdo->query('SELECT id,first_name,middle_name,last_name,suffix,contact,email FROM residents')->fetchAll(PDO::FETCH_ASSOC);
 foreach($s['contacts'] as &$c){
  if(array_key_exists('resident_id',$c)&&!$c['resident_id'])continue;
  $matches=[];
  foreach($rows as $person){
   $name=trim(preg_replace('/\s+/',' ',implode(' ',array_filter([$person['first_name'],$person['middle_name'],$person['last_name'],$person['suffix']]))));
   if(!empty($c['resident_id']) ? (int)$person['id']===(int)$c['resident_id'] : strcasecmp($name,trim($c['name']))===0) $matches[]=$person;
  }
  if(count($matches)===1){$p=$matches[0];$contacts=explode(',',(string)($c['role']==='Complainant'?$r['complainant_contact']:$r['respondent_contact']));if(!empty($c['resident_id'])||in_array(trim((string)$p['contact']),array_map('trim',$contacts),true)){$c['resident_id']=(int)$p['id'];$c['email']=(string)$p['email'];}}
 }unset($c);
}
function mc_send(PDO $pdo,int $id,array &$s,string $date): void {
 $round=count($s['history']);$seen=[];
 foreach($s['contacts'] as $i=>$c){
 $email=strtolower(trim($c['email']));$key=$round.':'.$i.':'.$email;
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)||isset($seen[$email])){$s['mail'][$key]=['round'=>$round,'role'=>$c['role'],'email'=>$email,'result'=>'Missing or duplicate email'];continue;}
 $seen[$email]=true;if(($s['mail'][$key]['result']??'')==='Sent')continue;
 $s['mail'][$key]=['round'=>$round,'role'=>$c['role'],'email'=>$email,'result'=>'Sending'];mc_save($pdo,$id,$s);
 $when=date('F j, Y g:i A',strtotime($date));$ok=bc_send_email($email,'Barangay Agbanga mediation notice - record #'.$id,"You are requested to attend mediation at Barangay Agbanga office on $when (Philippine time). This notice does not establish fault. Please contact the barangay if you cannot attend.\n\nPalihog pagtambong sa husay sa opisina sa Barangay Agbanga sa $when.");$s['mail'][$key]['result']=$ok?'Sent':'Failed';mc_save($pdo,$id,$s);
 }mc_save($pdo,$id,$s);
}
function mc_slots(PDO $pdo,int $id=0): array {
 $a=$pdo->query("SELECT DATE_FORMAT(hearing_date,'%Y-%m-%dT%H:%i') FROM citizen_blotter_requests WHERE status IN ('Mediation Scheduled','Mediation Rescheduled') AND hearing_date IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
 $q=$pdo->prepare("SELECT DATE_FORMAT(manual_hearing_date,'%Y-%m-%dT%H:%i') FROM blotter_records WHERE id<>? AND status IN ('Mediation Scheduled','Mediation Rescheduled') AND manual_hearing_date IS NOT NULL");$q->execute([$id]);return array_merge($a,$q->fetchAll(PDO::FETCH_COLUMN));
}
function mc_picker(PDO $pdo,int $id=0): void { $booked=mc_slots($pdo,$id); ?>
<script>(()=>{const booked=<?=json_encode($booked,JSON_HEX_TAG)?>;document.querySelectorAll('input[data-mc-slot]').forEach(input=>{const day=document.createElement('input'),slot=document.createElement('select');day.type='date';day.min=new Date(Date.now()+28800000).toISOString().slice(0,10);day.setAttribute('aria-label','Mediation date');slot.setAttribute('aria-label','Available mediation time');input.after(day,slot);const initial=input.value;input.type='hidden';day.value=initial.slice(0,10);function refresh(){slot.replaceChildren(new Option('Choose available time',''));for(const t of ['08:00','09:00','10:00','11:00','13:00','14:00','15:00','16:00']){const ms=Date.parse(day.value+'T'+t+'+08:00');const blocked=!day.value||ms<=Date.now()||booked.some(b=>Math.abs(Date.parse(b+'+08:00')-ms)<3600000);const o=new Option(t+(blocked?' — unavailable':' — available'),t);o.disabled=blocked;slot.add(o);}input.value='';}day.onchange=refresh;slot.onchange=()=>input.value=day.value&&slot.value?day.value+'T'+slot.value:'';refresh();if(initial){slot.value=initial.slice(11,16);if(slot.selectedOptions[0]?.disabled)slot.value='';slot.onchange();}const sync=()=>{day.disabled=slot.disabled=input.disabled;day.required=slot.required=input.required&&!input.disabled;};new MutationObserver(sync).observe(input,{attributes:true,attributeFilter:['disabled','required']});sync();});})();</script>
<?php }
