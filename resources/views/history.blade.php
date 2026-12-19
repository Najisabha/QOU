@extends('layout')
@section('content')
<div class="wide stack"><h2>نتائجي</h2>
@forelse($rows as $row)<a class="panel" href="/exam/{{$row->exam_id}}">{{$row->subject}} · {{$row->title}} — {{$row->score}} من {{$row->total}}<div class="muted">{{$row->created_at}}</div></a>@empty<p>لم تقدّم أي امتحان بعد.</p>@endforelse<a href="/exams">تصفّح الامتحانات</a></div>@endsection
