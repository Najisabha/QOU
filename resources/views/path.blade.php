<div class="trail"><a href="/">الكليات</a> / <a href="/colleges/{{$college->id}}">{{$college->name}}</a>
@isset($major) / <a href="/majors/{{$major->id}}">{{$major->name}}</a>@endisset
@isset($section) / <a href="/majors/{{$major->id}}/sections/{{$section}}">{{$sectionLabel}}</a>@endisset
@isset($subject) / {{$subject->name}} @endisset</div>

