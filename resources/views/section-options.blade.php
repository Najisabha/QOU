<option value="">اختر قسم الخطة</option>
@foreach(($allowed??config('sections')) as $key=>$label)
<option value="{{$key}}" @selected(($value??null)===$key)>{{$label}}</option>
@endforeach
