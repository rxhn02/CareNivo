<!-- The PHP version talks to the database instead of the static demo handlers. -->
<script>
const booking=document.getElementById('booking');
let request=0;
async function loadSlots(){
 const seq=++request, f=booking.elements;
 const times=document.getElementById('times');
 times.textContent='Loading…';
 document.getElementById('sum-date').textContent=f.day.value;
 document.getElementById('sum-time').textContent='Choose a time';
 try {
  const params=new URLSearchParams({action:'slots',id:f.doctor_id.value,day:f.day.value,skip:f.namedItem('id').value});
  const slots=await (await fetch('?'+params)).json();
  if(seq!==request)return;
  times.textContent=slots.length?'':'No slots. Try another date.';
  for(const t of slots){
    const label=document.createElement('label'),radio=document.createElement('input'),span=document.createElement('span');
    radio.type='radio';radio.name='appointment_time';radio.required=true;radio.value=t;
    span.textContent=t;label.append(radio,span);times.append(label);
  }
 }catch{if(seq===request)times.textContent='Refresh to reconnect.'}
}
if(booking){
 booking.elements.day.onchange=booking.elements.doctor_id.onchange=loadSlots;
 loadSlots();
}
for(const el of document.querySelectorAll('[data-live]')){
 const update=async()=>{
  try{
   const queue=await (await fetch('?action=queue&id='+el.dataset.live)).json();
   const current=queue.find(r=>r.status==='called');
   el.textContent='Serving '+(current?'#'+current.serial_no:'—')+' · Waiting '+queue.filter(r=>r.status==='waiting').length;
   if(el.dataset.mine){
    const index=queue.findIndex(r=>r.serial_no==el.dataset.mine);
    if(index>=0){
     const ahead=queue.filter(r=>r.serial_no<el.dataset.mine).length;
     el.textContent+=queue[index].status==='called'?' · Your turn':' · Ahead '+ahead+' · About '+(ahead*Number(el.dataset.average))+' min';
    }
   }
  }catch{el.textContent='Connection lost. Refresh to reconnect.'}
 };
 update();setInterval(update,5000);
}
for(const f of document.querySelectorAll('form[data-draft]')){
 let timer;
 const status=document.createElement('small');f.append(status);
 const save=async()=>{
   const data=new FormData(f);
   const body=Object.fromEntries(data);
   delete body.csrf_token;
   try{
    const res=await fetch(location.href,{method:'POST',body:new URLSearchParams({op:'draft',item:f.dataset.draft,csrf_token:data.get('csrf_token'),body:JSON.stringify(body)})});
    status.textContent=(await res.json()).ok?'Draft saved':'Save failed';
   }catch{status.textContent='Draft not saved. Check connection.'}
 };
 const manual=document.createElement('button');
 manual.type='button';manual.textContent='Save draft';manual.className='btn o';
 manual.onclick=()=>{clearTimeout(timer);save()};f.append(manual);
 f.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(save,900)});
 f.addEventListener('submit',()=>clearTimeout(timer));
}
</script>
<script>
const follow=document.getElementById('followup');
if(follow)follow.elements.day.onchange=async()=>{
 const {day,slot}=follow.elements, value=day.value;
 slot.replaceChildren(new Option('Checking…',''));
 try {
  const dates=await (await fetch('?action=slots&visit='+follow.elements.namedItem('id').value+'&day='+value)).json();
  if(day.value!==value)return;
  slot.replaceChildren(new Option(dates.length?'Choose time':'No slots available',''));
  dates.forEach(t=>slot.add(new Option(t,t)));
 }catch{slot.replaceChildren(new Option('Please refresh',''))}
};
for(const add of document.querySelectorAll('[data-add]')){
 const form=add.form,template=form.querySelector('[data-repeat]');
 let n=Math.max(0,...Array.from(form.elements,i=>Number(i.name.split("_").pop())||0));
 add.onclick=()=>{
  if(form.querySelectorAll('[data-repeat]').length>=20)return;
  const row=template.cloneNode(true);n++;
  row.querySelectorAll('[name]').forEach(input=>{
    input.name+='_'+n;
    if(input.tagName==='SELECT')input.selectedIndex=0;else input.value='';
  });
  const remove=document.createElement('button');
  remove.type='button';remove.className='btn o';remove.textContent='Remove line';
  remove.onclick=()=>{row.remove();form.dispatchEvent(new Event('input'))};
  row.append(remove);add.before(row);
 };
}
</script>
