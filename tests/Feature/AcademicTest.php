<?php

namespace Tests\Feature;

use App\Models\Exam;
use Database\Seeders\AcademicCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AcademicTest extends TestCase
{
    use RefreshDatabase;

    public function test_academic_flow(): void
    {
        $id = DB::table('subjects')->insertGetId(['name' => 'Math', 'code' => '5301']);
        Exam::create(['subject_id' => $id, 'subject' => 'Math', 'title' => 'Midterm', 'questions' => []]);
        $this->get('/admin/colleges')->assertForbidden();
        $this->post('/admin/colleges', ['name' => 'Test'])->assertForbidden();
        $this->post('/admin/majors/1/plan', ['subjects' => [$id], 'plan' => 1])->assertForbidden();
        $this->withSession(['admin' => true]);
        $this->get('/admin/colleges')->assertOk();
        $this->post('/admin/colleges', ['name' => 'Science'])->assertRedirect('/admin/colleges/1');
        $this->get('/admin/colleges/1')->assertOk()->assertSee('Science');
        $this->post('/admin/colleges/1/majors', ['name' => 'Biology'])->assertRedirect('/admin/majors/1/plan');
        $this->post('/admin/colleges/1/majors', ['name' => 'Biology'])->assertSessionHasErrors('name');
        $this->post('/admin/colleges/1/majors', ['name' => 'Physics'])->assertRedirect('/admin/majors/2/plan');
        $this->get('/admin/majors/1/plan')->assertOk()->assertSee('5301')->assertSee('class="courseList" hidden',false)->assertDontSee('مادة جديدة');
        $this->post('/admin/majors/1/plan', ['subjects' => [99], 'plan' => 1])->assertSessionHasErrors('subjects');
        foreach ([1, 2] as $major) {
            $this->post("/admin/majors/$major/plan", ['subjects' => [$id], 'sections' => [$id => 'major-required'], 'plan' => 1])->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('major_subject', 2);
        $this->post('/admin/majors/2/plan', ['plan' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('major_subject', 1);
        $this->assertDatabaseCount('subjects', 1);
        $this->post('/logout');
        $this->get('/')->assertOk()->assertSee('Science')->assertDontSee('Midterm');
        $this->get('/colleges/1')->assertOk()->assertSee('Biology')->assertSee('Physics');
        $this->get('/majors/1')->assertOk()->assertSeeInOrder(array_values(config('sections')))->assertDontSee('Math');
        $this->get('/majors/1/sections/invalid')->assertNotFound();
        $this->get('/majors/1/sections/free')->assertDontSee('Math');
        $this->get('/majors/1/sections/major-required')->assertOk()->assertSee('Math')->assertSee('5301');
        $this->get('/majors/2')->assertOk()->assertDontSee('Math');
        $this->get('/majors/2/subjects/1')->assertNotFound();
        $this->get('/majors/1/subjects/1')->assertOk()->assertSee('Midterm')->assertSee('Biology');
        $this->get('/exams')->assertOk()->assertSee('Midterm');
    }

    public function test_sharing_across_colleges(): void
    {
        $this->seed(AcademicCatalogSeeder::class);
        $url = '/admin/subjects/1/majors';
        $this->get($url)->assertForbidden();
        $this->post($url, ['complete' => 1])->assertForbidden();
        $this->withSession(['admin' => true]);
        $this->post('/admin/subjects', ['name' => 'Shared', 'code' => '5301', 'next' => 'majors'])->assertRedirect($url);
        $this->get('/admin/subjects')->assertOk()->assertSee($url);
        $this->get($url)->assertOk()->assertSee('الأمن السيبراني')->assertSee('الإنتاج الحيواني');
        $this->post($url, ['complete' => 1, 'majors' => [1]])->assertSessionHasErrors('sections.1');
        $this->post($url, ['complete' => 1, 'majors' => [1], 'sections' => [1 => 'wrong']])->assertSessionHasErrors('sections.1');
        $this->post($url, ['majors' => [1, 11, 12], 'sections' => [1 => 'major-required', 11 => 'free', 12 => 'college-required'], 'complete' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('major_subject', 3);
        $this->post($url, ['majors' => [11, 9999], 'complete' => 1])->assertSessionHasErrors('majors');
        $this->assertDatabaseCount('major_subject', 3);
        $this->post('/admin/subjects',['name'=>'Additional','code'=>'5302'])->assertSessionHasNoErrors();
        $this->post('/admin/majors/1/courses',['mode'=>'existing','section'=>'major-elective','subjects'=>[2]])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('subjects', 2);
        $this->get('/majors/1/sections/major-required')->assertSee('Shared')->assertDontSee('Additional');
        $this->get('/majors/1/sections/major-elective')->assertSee('Additional');
        $this->get('/majors/11/sections/major-required')->assertDontSee('Shared');
        $this->get('/majors/11/sections/free')->assertSee('Shared')->assertDontSee('Additional');
        $this->post($url, ['majors' => [11, 12], 'sections' => [11 => 'free', 12 => 'college-required'], 'complete' => 1])->assertSessionHasNoErrors();
        $this->get('/majors/1/sections/major-elective')->assertDontSee('Shared')->assertSee('Additional');
        $this->get('/majors/11/sections/free')->assertSee('Shared');
        $this->assertDatabaseCount('subjects', 2);
    }

    public function test_diploma_materials_without_sections(): void
    {
        $this->seed(AcademicCatalogSeeder::class);
        $this->withSession(['admin' => true]);
        $this->post('/admin/subjects',['name'=>'Teaching','code'=>'500'])->assertSessionHasNoErrors();
        $this->post('/admin/majors/46/courses',['mode'=>'existing','section'=>'major-required','subjects'=>[1]])->assertSessionHasNoErrors();
        $this->get('/admin/majors/46/plan')->assertOk()->assertSee('تخصصي إجباري')->assertDontSee('مقررات حرة');
        $this->post('/admin/subjects/1/majors', ['complete' => 1, 'majors' => [1, 46, 47], 'sections' => [1 => 'free', 46 => 'major-required']])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('major_subject', ['major_id' => 47, 'section' => null]);
        $this->get('/majors/46')->assertOk()->assertSee('تخصصي إجباري')->assertSee('تخصصي اختياري')->assertDontSee('مقررات حرة');
        $this->get('/majors/46/sections/major-required')->assertSee('Teaching');
        $this->get('/majors/47')->assertOk()->assertSee('Teaching');
        $this->get('/majors/46/sections/free')->assertNotFound();
        $this->get('/majors/46/subjects/1')->assertOk();
        $this->get('/majors/46/subjects/99')->assertNotFound();
        $this->get('/majors/1/sections/free')->assertSee('Teaching');
    }

    public function test_custom_plan_builder(): void
    {
        $root = '/admin/majors/1';
        $this->post("$root/sections", ['section_name' => 'X'])->assertForbidden();
        $this->post("$root/courses")->assertForbidden();
        $this->withSession(['admin' => true]);
        $this->post('/admin/colleges', ['name' => 'Science'])->assertRedirect('/admin/colleges/1');
        $this->post('/admin/colleges/1/majors', ['name' => 'Lab', 'template' => 'direct'])->assertRedirect("$root/plan");
        $this->post("$root/courses", ['mode' => 'new', 'code' => '0123', 'name' => 'Example', 'credit_hours' => 2])->assertSessionHasErrors('mode');
        $this->post("$root/plan",['plan'=>1,'name'=>'Example','code'=>'0123'])->assertSessionHasErrors('name');
        $this->assertDatabaseCount('subjects',0);
        $this->post('/admin/subjects',['code'=>'0123','name'=>'Example','credit_hours'=>2])->assertSessionHasNoErrors();
        $this->post("$root/courses",['mode'=>'existing','subjects'=>[1]])->assertSessionHasNoErrors();
        $this->get('/majors/1')->assertSee('Example');
        $this->post("$root/sections", ['section_name' => 'Lab Skills'])->assertSessionHasNoErrors();
        $key = DB::table('plan_sections')->value('slug');
        $this->get("$root/plan?section=$key")->assertOk()->assertSee('Lab Skills')->assertSee('0123');
        $this->get('/majors/1')->assertSee('Lab Skills');
        $this->get("/majors/1/sections/$key")->assertOk()->assertSee('Lab Skills')->assertSee('Example');
        $this->get('/majors/1/subjects/1')->assertOk()->assertSee('Lab Skills');
        $this->post("$root/sections", ['section_name' => 'Lab Skills'])->assertSessionHasErrors('section_name');
        $this->post("$root/courses", ['mode' => 'existing', 'section' => 'free', 'subjects' => [1]])->assertStatus(422);
        $this->post("$root/sections", ['section_name' => 'Elective'])->assertSessionHasNoErrors();
        $second = DB::table('plan_sections')->latest('id')->value('slug');
        $this->post("$root/courses", ['mode' => 'existing', 'section' => $second, 'subjects' => [1]])->assertSessionHasNoErrors();
        $this->get("/majors/1/sections/$second")->assertSee('Example');
        $this->get("/majors/1/sections/$key")->assertDontSee('Example');
        $this->delete("$root/courses/1", ['section' => $second])->assertRedirect();
        $this->assertDatabaseCount('major_subject', 0);
        $this->assertDatabaseHas('subjects', ['code' => '0123', 'credit_hours' => 2]);
    }
}

