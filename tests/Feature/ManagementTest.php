<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_directory_and_exam_names(): void
    {
        $student = User::factory()->create(['name' => 'Student One']);
        $other = User::factory()->create(['name' => 'Other']);
        foreach (['users', 'names', 'create', 'subjects'] as $page) {
            $this->actingAs($student)->get('/admin/'.$page)->assertForbidden();
        }
        $this->post('/admin/names', ['name' => 'bad'])->assertForbidden();
        $this->post('/logout');
        $this->withSession(['admin' => true]);
        $this->get('/admin/users?q=Student')->assertOk()->assertSee($student->email)->assertDontSee($other->email)->assertDontSee($student->password);
        $this->get('/admin/names')->assertOk()->assertSee('امتحان نصفي')->assertSee('امتحان نهائي');
        $this->get('/admin/create')->assertOk()->assertSee('أضف مادة');
        $this->post('/admin/subjects', ['name' => 'Math', 'code' => '5301']);
        $this->post('/admin/names', ['name' => 'اختبار تجريبي', 'subject' => 1])->assertRedirect('/admin/create?type=3&subject=1');
        $this->get('/admin/create?type=3&subject=1')->assertOk()->assertSee('اختبار تجريبي')->assertSee('name="exam_name_id"', false);
        $this->post('/admin/names', ['name' => 'امتحان نصفي'])->assertSessionHasErrors('name');
        $data = ['subject_id' => 1, 'mode' => 'manual', 'q' => [['test', '1']]];
        $this->post('/admin', $data + ['title' => 'arbitrary'])->assertSessionHasErrors('exam_name_id');
        $this->post('/admin', $data + ['exam_name_id' => 3])->assertRedirect('/admin')->assertSessionHas('notice');
        $this->get('/admin')->assertOk()->assertSee('اختبار تجريبي');
        $this->get('/exams')->assertOk()->assertSee('اختبار تجريبي');
    }
}


