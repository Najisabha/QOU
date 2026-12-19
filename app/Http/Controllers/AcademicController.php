<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\PlanSections;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AcademicController extends Controller
{
    public const DIPLOMAS = 'دبلومات التأهيل';

    private function college(int $id)
    {
        return DB::table('colleges')->where('id', $id)->firstOrFail();
    }

    private function major(int $id)
    {
        return DB::table('majors')->where('id', $id)->firstOrFail();
    }

    private function colleges()
    {
        return DB::table('colleges')->select('colleges.*')
            ->selectSub(DB::table('majors')->selectRaw('count(*)')->whereColumn('college_id', 'colleges.id'), 'total')
            ->orderBy('id')->get();
    }

    private function majors(int $college)
    {
        return DB::table('majors')->where('college_id', $college)->select('majors.*')->selectSub(DB::table('plan_sections')->selectRaw('count(*)')->whereColumn('major_id', 'majors.id'), 'section_count')
            ->selectSub(DB::table('major_subject')->selectRaw('count(*)')->whereColumn('major_id', 'majors.id'), 'total')
            ->orderBy('id')->get();
    }

    private function links(int $major)
    {
        return DB::table('major_subject')->where('major_id', $major)->select('subject_id');
    }

    public function home()
    {
        return view('home', ['items' => $this->colleges()]);
    }

    public function programs(int $college)
    {
        return view('home', ['college' => $this->college($college), 'items' => $this->majors($college)]);
    }

    public function plan(int $major)
    {
        $major = $this->major($major);
        $college = $this->college($major->college_id);

        $available = PlanSections::forMajor($major->id);
        if (! $available) {
            return $this->subjectList($major, $college, null);
        }
        $counts = DB::table('major_subject')->where('major_id', $major->id)->groupBy('section')->selectRaw('section, count(*) as total')->pluck('total', 'section');

        return view('sections', compact('counts', 'major', 'college', 'available'));
    }

    public function courses(int $major, string $section)
    {
        $major = $this->major($major);
        $college = $this->college($major->college_id);
        $sections = PlanSections::forMajor($major->id);
        abort_unless(isset($sections[$section]), 404);

        return $this->subjectList($major, $college, $section, $sections[$section]);
    }

    private function subjectList(object $major, object $college, ?string $section, ?string $sectionLabel = null)
    {
        $links = $this->links($major->id);
        if ($section !== null) {
            $links->where('section', $section);
        }
        $items = DB::table('subjects')->whereIn('id', $links)->select('subjects.*')
            ->selectSub(DB::table('exams')->selectRaw('count(*)')->whereColumn('subject_id', 'subjects.id'), 'total')
            ->orderBy('code')->get();

        return view('home', compact('items', 'major', 'college', 'section', 'sectionLabel'));
    }

    public function exams(int $major, int $subject)
    {
        $section = DB::table('major_subject')->where('major_id', $major)->where('subject_id', $subject)->firstOrFail()->section;
        $exams = Exam::catalog()->where('subject_id', $subject)->latest('id')->get();
        $subject = DB::table('subjects')->where('id', $subject)->firstOrFail();
        $major = $this->major($major);
        $college = $this->college($major->college_id);

        $available = PlanSections::forMajor($major->id);
        if (! $available) {
            $section = null;
        } else {
            abort_unless(isset($available[$section]), 404);
        }

        $sectionLabel = $available[$section] ?? null;

        return view('exams', compact('sectionLabel', 'major', 'college', 'subject', 'exams', 'section'));
    }

    public function manage(?int $college = null)
    {
        abort_unless(session('admin'), 403);

        return $this->builder($college === null ? null : $this->college($college));
    }

    public function createCollege(Request $request)
    {
        abort_unless(session('admin'), 403);
        $data = $request->validate(['name' => 'required|string|max:150|unique:colleges,name'], ['*' => 'أدخل اسم كلية غير مكرر حتى 150 حرفًا.']);
        $id = DB::table('colleges')->insertGetId($data);

        return redirect("/admin/colleges/$id")->with('notice', 'تمت إضافة الكلية. أضف تخصصاتها الآن.');
    }

    public function createMajor(Request $request, int $college)
    {
        abort_unless(session('admin'), 403);
        $this->college($college);
        $data = $request->validate(['name' => ['required', 'string', 'max:150', Rule::unique('majors')->where('college_id', $college)]], ['*' => 'أدخل اسم تخصص غير مكرر في هذه الكلية حتى 150 حرفًا.']);
        $request->validate(['template' => 'sometimes|in:standard,specialty,direct']);
        $id = DB::transaction(function () use ($college, $data, $request) {
            $id = DB::table('majors')->insertGetId(['college_id' => $college] + $data);
            PlanSections::initialize($id, $request->input('template', 'standard'));

            return $id;
        });

        return redirect("/admin/majors/$id/plan")->with('notice', 'تمت إضافة التخصص. اختر مواد الخطة الدراسية.');
    }

    public function edit(int $major)
    {
        abort_unless(session('admin'), 403);
        $major = $this->major($major);

        return $this->builder($this->college($major->college_id), $major);
    }

    private function builder(?object $college, ?object $major = null)
    {
        $colleges = $this->colleges();
        $majors = $college ? $this->majors($college->id) : collect();
        $available = $major ? PlanSections::forMajor($major->id) : [];
        $section = request()->query('section', array_key_first($available));
        abort_if($section !== null && (! is_string($section) || ! isset($available[$section])), 404);
        $subjects = DB::table('subjects')->orderBy('code')->get();
        $links = $major ? DB::table('major_subject')->where('major_id', $major->id)->pluck('section', 'subject_id')->all() : [];
        $assigned = $subjects->filter(fn ($s) => array_key_exists($s->id, $links) && $links[$s->id] === $section);

        return view('plan', compact('college', 'major', 'colleges', 'majors', 'available', 'section', 'links', 'assigned', 'subjects'));
    }

    public function createSection(Request $request, int $major)
    {
        abort_unless(session('admin'), 403);
        $request->validate(['section_name' => ['required', 'string', 'max:150', Rule::unique('plan_sections', 'name')->where('major_id', $major)]], ['*' => 'أدخل اسم قسم غير مكرر في هذا التخصص.']);
        $name = $request->section_name;
        $slug = array_search($name, config('sections'), true) ?: 's-'.substr(hash('sha256', $name), 0, 24);
        DB::transaction(function () use ($major, $name, $slug) {
            DB::table('majors')->where('id', $major)->lockForUpdate()->firstOrFail();
            DB::table('plan_sections')->insert(['major_id' => $major, 'slug' => $slug, 'name' => $name]);
            DB::table('major_subject')->where('major_id', $major)->whereNull('section')->update(['section' => $slug]);
        });

        return redirect("/admin/majors/$major/plan?section=$slug")->with('notice', 'تمت إضافة القسم.');
    }

    public function addCourses(Request $request, int $major)
    {
        abort_unless(session('admin'), 403);
        $request->validate(['mode'=>'required|in:existing','section'=>'nullable|string','subjects'=>'required|array|list|min:1|exists:subjects,id','subjects.*'=>'integer|distinct'],['*'=>'اختر مادة مسجّلة من نتائج البحث.']);
        $section = $request->input('section');
        DB::transaction(function () use ($major, $request, $section) {
            DB::table('majors')->where('id', $major)->lockForUpdate()->firstOrFail();
            $allowed = PlanSections::forMajor($major);
            abort_unless($allowed ? isset($allowed[$section]) : $section === null, 422);
            foreach ($request->subjects as $id) {
                DB::table('major_subject')->updateOrInsert(['major_id' => $major, 'subject_id' => $id], ['section' => $section]);
            }
        });

        return back()->with('notice', 'تم حفظ المواد في الخطة.');
    }

    public function detach(Request $request, int $major, int $subject)
    {
        abort_unless(session('admin'), 403);
        DB::table('major_subject')->where('major_id', $major)->where('subject_id', $subject)->where('section', $request->input('section'))->delete();

        return back()->with('notice', 'تم فصل المادة عن هذه الخطة فقط.');
    }

    private function classifications(Request $request, array $choices): array
    {
        $rules = [];
        foreach ($choices as $id => $allowed) {
            $rules['sections.'.$id] = ['required', 'string', Rule::in(array_keys($allowed))];
        }
        $request->validate($rules, ['*' => 'اختر قسم الخطة لكل عنصر محدد.']);

        return array_intersect_key($request->array('sections'), $choices);
    }

    public function save(Request $request, int $major)
    {
        abort_unless(session('admin'), 403);
        $program = $this->major($major);
        $allowed = PlanSections::forMajor($program->id);
        $request->validate(['name'=>'prohibited','code'=>'prohibited','new_section'=>'prohibited','plan' => 'required|accepted', 'subjects' => 'sometimes|array|list|exists:subjects,id', 'subjects.*' => 'integer|distinct'], ['*' => 'تحقق من المواد المختارة وأعد المحاولة.']);
        $ids = $request->input('subjects', []);
        $sections = $allowed ? $this->classifications($request, array_fill_keys($ids, $allowed)) : [];
        $count = DB::transaction(function () use ($major, $ids, $sections) {
            DB::table('majors')->where('id', $major)->lockForUpdate()->firstOrFail();
            $current = $this->links($major)->pluck('subject_id')->all();
            $this->links($major)->whereIn('subject_id', array_diff($current, $ids))->delete();
            foreach ($ids as $id) {
                DB::table('major_subject')->updateOrInsert(['major_id' => $major, 'subject_id' => $id], ['section' => $sections[$id] ?? null]);
            }

            return count($ids);
        });

        return redirect("/admin/majors/$major/plan")->with('notice', 'تم حفظ الخطة الدراسية. عدد المواد المختارة '.$count);
    }

    public function assign(int $subject)
    {
        abort_unless(session('admin'), 403);
        $subject = DB::table('subjects')->where('id', $subject)->firstOrFail();
        $sections = DB::table('major_subject')->where('subject_id', $subject->id)->pluck('section', 'major_id')->all();
        $selected = array_keys($sections);
        $colleges = $this->colleges();
        $majors = DB::table('majors')->orderBy('id')->get()->groupBy('college_id');

        $byMajor = DB::table('plan_sections')->orderBy('id')->get()->groupBy('major_id')->map(fn ($rows) => $rows->pluck('name', 'slug')->all());
        $bulk = $byMajor->reduce(fn ($all, $options) => $all + $options, []);

        return view('assign', compact('byMajor', 'bulk', 'subject', 'selected', 'colleges', 'majors', 'sections'));
    }

    public function syncMajors(Request $request, int $subject)
    {
        abort_unless(session('admin'), 403);
        $request->validate(['complete' => 'required|accepted', 'majors' => 'sometimes|array|list|exists:majors,id', 'majors.*' => 'integer|distinct'], ['*' => 'تحقق من التخصصات المحددة ثم أعد الحفظ.']);
        $ids = $request->input('majors', []);
        $choices = DB::table('plan_sections')->whereIn('major_id', $ids)->get()->groupBy('major_id')->map(fn ($rows) => $rows->pluck('name', 'slug')->all())->all();
        $sections = $this->classifications($request, $choices);
        DB::transaction(function () use ($subject, $ids, $sections) {
            DB::table('subjects')->where('id', $subject)->lockForUpdate()->firstOrFail();
            $links = DB::table('major_subject')->where('subject_id', $subject);
            $current = $links->pluck('major_id')->all();
            $links->whereIn('major_id', array_diff($current, $ids))->delete();
            foreach ($ids as $id) {
                DB::table('major_subject')->updateOrInsert(['major_id' => $id, 'subject_id' => $subject], ['section' => $sections[$id] ?? null]);
            }
        });

        return redirect("/admin/subjects/$subject/majors")->with('notice', 'تم حفظ ارتباطات المادة. عدد التخصصات '.count($ids));
    }
}

