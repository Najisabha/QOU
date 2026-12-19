@if($rows->hasPages())<div class="bar">
@if($rows->previousPageUrl())<a href="{{$rows->previousPageUrl()}}">السابق</a>@endif
<span>صفحة {{$rows->currentPage()}} من {{$rows->lastPage()}}</span>
@if($rows->nextPageUrl())<a href="{{$rows->nextPageUrl()}}">التالي</a>@endif</div>@endif