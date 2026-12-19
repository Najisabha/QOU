@extends('management')
@section('heading','ربط المادة بالتخصصات')
@section('description',$subject->name.' · '.$subject->code)
@section('action')<a href="/admin/subjects">جميع المواد ←</a>@endsection
@section('page')
<form class="stack" id="assign" method="post">@csrf
<section class="panel stack">
<h3>اختر التخصصات التي تدرس هذه المادة</h3>
<p class="muted">حدّد قسم المادة في كل تخصص، أو طبّق القسم نفسه على جميع التخصصات المحددة. إلغاء التحديد يزيل المادة من الخطة فقط.</p>
<div class="line"><select id="bulk" aria-label="قسم مشترك">@include('section-options',['allowed'=>$bulk])</select>
<button type="button" class="secondary" id="apply" disabled>تطبيق على المحدد</button></div>
<input type="search" id="lookup" aria-label="بحث الكليات والتخصصات" placeholder="ابحث عن كلية أو تخصص">
<div class="line scope"><button type="button" class="secondary" id="all">تحديد كل التخصصات</button><button type="button" class="secondary" id="only">عرض المحدد فقط</button></div>
</section>
@foreach($colleges as $college)
@if($college->total)
<section class="panel stack faculty">
<div class="bar"><h3>{{$college->name}}</h3><small></small></div>
<label class="line batch"><input type="checkbox"> تحديد كل تخصصات الكلية</label>
<div class="pair">
@foreach($majors[$college->id] as $major)
<div class="course-row"><label class="option"><input type="checkbox" name="majors[]" value="{{$major->id}}" @checked(in_array($major->id,old('complete')?old('majors',[]):$selected))>{{$major->name}}</label>
@php($allowed=$byMajor[$major->id]??[])
@unless(empty($allowed))
@include('section-picker',['item'=>$major])
@endunless
</div>
@endforeach
</div></section>
@endif
@endforeach
<p class="panel" id="none" hidden>لا توجد تخصصات مطابقة.</p>
<input type="hidden" name="complete" value="1">
<div class="panel bar publish"><strong id="summary" aria-live="polite"></strong><button>حفظ التخصصات</button></div>
</form>
<script>
const form=document.getElementById('assign'),lookup=document.getElementById('lookup')
const groups=Array.from(form.querySelectorAll('.faculty')), boxes=Array.from(form.querySelectorAll('[name="majors[]"]'))
const only=document.getElementById('only'),all=document.getElementById('all')
let selectedOnly=false
function render(){
 const term=lookup.value.trim().toLowerCase()
 let colleges=0
 for(const group of groups){
  const batch=group.querySelector('.batch input')
  const options=Array.from(group.querySelectorAll('.option input'))
  const n=options.filter(o=>o.checked).length
  if(n)colleges++
  group.querySelector('small').textContent=n+' من '+options.length
  batch.checked=n===options.length
  batch.indeterminate=n>0&&n<options.length
  const matches=group.querySelector('h3').textContent.toLowerCase().includes(term)
  for(const option of options){
   const row=option.closest('.course-row'), pick=row.querySelector('select')
   if(pick){pick.disabled=pick.hidden=!option.checked;pick.required=option.checked}
   row.hidden=(selectedOnly&&!option.checked)||(!matches&&!option.parentElement.textContent.toLowerCase().includes(term))
  }
  group.hidden=options.every(o=>o.closest('.course-row').hidden)
  batch.parentElement.hidden=selectedOnly||!matches
 }
 document.getElementById('none').hidden=groups.some(g=>!g.hidden)
 document.getElementById('summary').textContent='التخصصات '+boxes.filter(b=>b.checked).length+' من '+boxes.length+' · الكليات '+colleges
 only.textContent=selectedOnly?'عرض الجميع':'عرض المحدد فقط'
 all.hidden=selectedOnly||!!term
}
const bulk=document.getElementById('bulk'),applyButton=document.getElementById('apply')
bulk.onchange=()=>applyButton.disabled=!bulk.value
applyButton.onclick=()=>{
 for(const box of boxes)if(box.checked){const pick=box.closest('.course-row').querySelector('select');if(pick&&Array.from(pick.options).some(o=>o.value===bulk.value))pick.value=bulk.value}
}
form.addEventListener('invalid',()=>{lookup.value='';selectedOnly=false;render()},true)
lookup.oninput=render
lookup.onkeydown=e=>{if(e.key==='Enter')e.preventDefault()}
only.onclick=()=>{selectedOnly=!selectedOnly;render()}
all.onclick=()=>{boxes.forEach(b=>b.checked=true);render()}
form.onchange=e=>{
 if(e.target.closest('.batch'))e.target.closest('.faculty').querySelectorAll('.option input').forEach(b=>b.checked=e.target.checked)
 render()
}
window.onpageshow=render
render()
</script>
@endsection



