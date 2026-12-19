const picker=document.querySelector('.pickers')
const forms=document.querySelectorAll('[data-form]')
picker.querySelectorAll('select').forEach(el=>el.onchange=()=>location.assign(el.value))
for(const button of picker.querySelectorAll('[data-create]')){
 button.onclick=()=>{
  for(const form of forms){
   form.hidden=button.dataset.create!==form.dataset.form||!form.hidden
   if(!form.hidden)form.querySelector('input:not([type=hidden])').focus()
  }
 }
}
const existing=document.getElementById('existing')
if(existing){
 const input=document.getElementById('filter'),link=document.getElementById('link')
 const rows=Array.from(existing.querySelectorAll('.option'))
 function display(){
  const term=input.value.trim().toLowerCase()
  existing.querySelector('.courseList').hidden=!term
  for(const row of rows)row.hidden=!term||!row.dataset.search.toLowerCase().includes(term)
  document.getElementById('noRows').hidden=rows.some(row=>!row.hidden)
  const n=existing.querySelectorAll(':checked').length
  link.disabled=!n
  link.textContent=n?'ربط المواد المحددة ('+n+')':'ربط المواد المحددة'
 }
 input.oninput=display
 input.onkeydown=e=>{if(e.key==='Enter')e.preventDefault()}
 existing.onchange=display
 existing.onsubmit=e=>{
  if(rows.some(row=>row.querySelector(':checked')&&row.querySelector('span'))&&!confirm('سيتم نقل المواد المرتبطة بأقسام أخرى إلى القسم الحالي ضمن هذا التخصص فقط. متابعة؟'))e.preventDefault()
 }
 for(const form of document.querySelectorAll('.detach')){
  form.onsubmit=()=>confirm('فصل المادة عن هذه الخطة فقط؟ ستبقى المادة وامتحاناتها متاحة للخطط الأخرى.')
 }
 display()
 window.addEventListener('pageshow',display)
}
