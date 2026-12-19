const quiz=document.querySelector('#quiz'), timer=document.querySelector('#timer')
const progress=document.querySelector('progress'), statusText=document.querySelector('#state')
let end=Date.now()+seconds*1000, sending=false, saving=false, dirty=false
function answers(){
 const values={}
 for(const el of quiz.querySelectorAll('input:checked'))values[el.dataset.index]=+el.value
 return values
}
async function save(){
 if(sending || saving)return
 dirty=false
 saving=true
 const data=new FormData()
 data.set('_token',quiz.elements._token.value)
 data.set('run',quiz.elements.run.value)
 data.set('packed',JSON.stringify(answers()))
 try{
  const response=await fetch(quiz.action+'/save',{method:'POST',body:data,headers:{Accept:'application/json'}})
  if(!response.ok)throw Error()
  const result=await response.json()
  end=Math.min(end,Date.now()+result.remaining*1000)
  statusText.textContent='تم حفظ الإجابات'
 }catch{
  statusText.textContent='تعذّر الحفظ، تحقق من الاتصال'
 }finally{
  saving=false
  if(dirty)save()
 }
}
quiz.onchange=()=>{
 progress.value=Object.keys(answers()).length
 document.querySelector('#progress').textContent=progress.value
 statusText.textContent='جارٍ الحفظ…'
 dirty=true
 save()
}
quiz.onformdata=event=>{
 for(const el of quiz.querySelectorAll('input:checked'))event.formData.delete(el.name)
 event.formData.set('packed',JSON.stringify(answers()))
}
quiz.onsubmit=event=>{
 if(sending || (Date.now()<end && progress.value<progress.max && !confirm('بقيت أسئلة دون إجابة. هل تريد تسليم الامتحان؟'))){
  event.preventDefault();return
 }
 sending=true
}
function tick(){
 const left=Math.max(0,Math.ceil((end-Date.now())/1000))
 timer.textContent=[Math.floor(left/3600),Math.floor(left/60)%60,left%60].map(n=>String(n).padStart(2,'0')).join(':')
 timer.classList.toggle('urgent',left<=300)
 if(!left&&!sending)quiz.requestSubmit()
}
window.onpageshow=e=>{if(e.persisted)location.reload()}
document.addEventListener('visibilitychange',()=>{if(!document.hidden){tick();save()}})
tick()
setInterval(tick,250)
setInterval(save,30000)