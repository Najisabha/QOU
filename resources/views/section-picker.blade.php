<select class="classification" aria-label="قسم الخطة لمادة أو تخصص {{$item->name}}" name="sections[{{$item->id}}]">
@include('section-options',['value'=>old('sections.'.$item->id,$sections[$item->id]??null)])
</select>