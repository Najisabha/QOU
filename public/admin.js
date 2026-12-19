const get=id=>document.getElementById(id)
const editor=get('editor'), items=get('items'), review=get('review'), sheet=editor.elements.sheet
let imported=0, current, invalidFile=false
function update(){
 const manual=editor.elements.mode.value==='manual'
 for(const f of editor.querySelectorAll('fieldset')) f.hidden=f.disabled=f.id!==editor.elements.mode.value
 const ready=imported-review.querySelectorAll('select').length+Array.from(review.querySelectorAll('select')).filter(el=>el.value).length
 get('total').textContent=invalidFile&&!manual?'النشر متوقف حتى تصحيح الملف':'الأسئلة الجاهزة للنشر · '+(manual?items.children.length:ready)
 get('publish').disabled=!manual && (invalidFile || !ready || !!review.querySelector('select:invalid'))
}
function number(){
 Array.from(items.children).forEach((row,i)=>{
  row.querySelector('strong').textContent='السؤال '+(i+1)
  row.querySelector('button').hidden=items.children.length===1
 })
 update()
}
function appendRow(values=[]){
 const row=get('item').content.firstElementChild.cloneNode(true)
 const kind=row.querySelector('.kind'),answer=row.querySelector('select:last-child')
 const choices=answer.innerHTML
 kind.onchange=()=>{
  const binary=kind.value==='binary'
  row.querySelector('.options').hidden=binary
  row.querySelectorAll('.options input').forEach(el=>el.disabled=binary)
  answer.innerHTML=binary?'<option value="">اختر الإجابة</option><option value="1">صح</option><option value="2">خطأ</option>':choices
 }
 if(values.length===2)kind.value='binary'
 kind.onchange()
 row.querySelectorAll('input:not(:disabled),select:not(.kind)').forEach((field,j)=>field.value=values[j]??'')
 row.querySelector('button').onclick=()=>{row.remove();number()}
 items.append(row)
}
previous.forEach(appendRow)
number()
get('add').onclick=()=>{appendRow();number();items.lastChild.querySelector('input').focus()}
function steps(){
 get('newName').href='/admin/names?subject='+editor.elements.subject_id.value
 editor.elements.exam_name_id.disabled=!editor.elements.subject_id.value
 const locked=editor.elements.exam_name_id.disabled||!editor.elements.exam_name_id.value.trim()
 sheet.disabled=locked
 get('file').inert=locked
 get('manual').inert=locked
 get('editor').querySelector('.tabs').inert=locked
 if(locked)get('publish').disabled=true
}
editor.oninput=editor.onchange=()=>{update();steps()}

steps()
function previewQuestions(questions){
 const search=get('findQuestion'), pageSize=5
 let offset=0, indexes=questions.map((_,i)=>i)
 search.value=''
 get('preview').hidden=false
 get('preview').open=false
 function render(){
  const sample=get('sample')
  sample.replaceChildren()
  get('position').textContent=indexes.length?(offset+1)+' – '+Math.min(offset+pageSize,indexes.length)+' من '+indexes.length:'لا توجد نتائج'
  get('prevQ').disabled=offset===0
  get('nextQ').disabled=offset+pageSize>=indexes.length
  for(const index of indexes.slice(offset,offset+pageSize)){
   const q=questions[index], section=document.createElement('section')
   const answer=Number(q[5]??review.querySelector('[data-index="'+index+'"]')?.value)
   const line=(text,style='')=>{
    const el=document.createElement('div')
    el.className=style
    el.textContent=text
    section.append(el)
   }
   line((index+1)+' · '+(q[3]===null?'صح وخطأ':'ضع دائرة')+' · '+(q[6]?'صفحة المرجع '+q[6]:'رقم الصفحة غير مذكور'),'muted')
   line(q[0])
   for(let i=1;i<=(q[3]===null?2:4);i++){
    line((i===answer?'✓ ':'')+q[i],i===answer?'good':'')
   }
   if(!answer)line('لم تُحدّد الإجابة. يجب إكمالها قبل النشر.','muted')
   sample.append(section)
  }
 }
 search.oninput=()=>{
  offset=0
  indexes=questions.map((_,i)=>i).filter(i=>questions[i][0].toLowerCase().includes(search.value.trim().toLowerCase()))
  render()
 }
 search.onkeydown=e=>{if(e.key==='Enter')e.preventDefault()}
 get('prevQ').onclick=()=>{offset-=pageSize;render()}
 get('nextQ').onclick=()=>{offset+=pageSize;render()}
 review.onchange=render
 render()
}
sheet.onchange=async()=>{
 const file=sheet.files[0], status=get('summary')
 current?.abort()
 imported=0
 invalidFile=false
 get('preview').hidden=true
 review.replaceChildren()
 update()
 status.hidden=!file
 get('filename').textContent=file?.name||'ملف بصيغة XLSX'
 if(!file)return
 const request=current=new AbortController()
 status.textContent='جارٍ فحص أوراق الملف…'
 const data=new FormData()
 data.append('sheet',file)
 data.append('subject_id',editor.elements.subject_id.value)
 data.append('_token',editor.elements._token.value)
 try{
  const res=await fetch('/admin/preview',{method:'POST',body:data,headers:{Accept:'application/json'},signal:request.signal})
  const result=await res.json()
  if(!res.ok)throw new Error(result.errors?.sheet?.[0]||'تحقق من حجم الملف وصلاحيته.')
  const {counts,missing,questions,issues}=result
  invalidFile=issues.length>0
  imported=counts.binary+counts.choice
  status.textContent=counts.binary+' صح وخطأ · '+counts.choice+' اختيار من متعدد · '+questions.filter(q=>q[6]!=null).length+' سؤالًا برقم صفحة. '+(missing.length?'أسئلة بلا إجابة صحيحة ('+missing.length+'). حدّد الإجابات أدناه قبل النشر.':'كل الإجابات مكتملة.')
  if(invalidFile){
   status.textContent+=' يلزم تصحيح الملف وإعادة رفعه قبل النشر.'
   for(const message of issues){
    const warning=document.createElement('div')
    warning.className='issue'
    warning.textContent=message
    review.append(warning)
   }
  }
  for(const item of missing){
   const box=document.createElement('section'), label=document.createElement('label'), select=document.createElement('select')
   box.className='question issue'
   label.textContent='لم تُدرج إجابة صحيحة · '+item.source+(item.page?' · صفحة المرجع '+item.page:' · رقم الصفحة غير مذكور')+' — '+item.text
   select.required=true
   select.dataset.index=item.index
   select.add(new Option('حدّد الإجابة الصحيحة',''))
   item.options.forEach((text,i)=>select.add(new Option(text,i+1)))

   label.append(select);box.append(label);review.append(box)
  }
  previewQuestions(questions)
  update()
  steps()
 }catch(error){
  if(!request.signal.aborted)status.textContent=error instanceof SyntaxError?'تعذّر فحص الملف، تحقق من حجمه وحاول مجددًا.':error.message
 }
}
editor.onformdata=event=>{
 if(editor.elements.mode.value==='manual'){
  event.formData.set('packed',JSON.stringify(Array.from(items.children,row=>Array.from(row.querySelectorAll('input:not(:disabled),select:not(.kind)'),el=>el.value.trim()))))
 }else{
  const fixes={}
  for(const el of review.querySelectorAll('select')) fixes[el.dataset.index]=Number(el.value)
  event.formData.set('fixes',JSON.stringify(fixes))
 }
}
if(sheet.files.length)sheet.onchange()




