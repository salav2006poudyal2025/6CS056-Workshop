<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class CourseAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_are_redirected_from_courses_and_students(): void
    {
        $this->get(route('courses.index'))->assertRedirect(route('login'));
        $this->get(route('students.index'))->assertRedirect(route('login'));
    }

    public function test_course_creation_assigns_the_authenticated_user_as_owner(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $response = $this->actingAs($owner)->post(route('courses.store'), [
            'name' => 'Owned Course',
            'description' => 'A course description',
            'duration' => 5,
            'fee' => 125.50,
            'difficulty' => 'Easy',
            'is_active' => 1,
            'user_id' => $otherUser->id,
        ]);

        $response->assertRedirect(route('courses.index'));
        $this->assertDatabaseHas('courses', [
            'name' => 'Owned Course',
            'user_id' => $owner->id,
        ]);
        $this->assertDatabaseMissing('courses', [
            'name' => 'Owned Course',
            'user_id' => $otherUser->id,
        ]);
    }

    public function test_regular_users_see_only_their_courses_while_admins_see_all_courses(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->createCourse($owner, 'Owner Course');
        $this->createCourse($otherUser, 'Other Course');

        $this->actingAs($owner)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSeeText('Owner Course')
            ->assertDontSeeText('Other Course');

        $this->actingAs($admin)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSeeText('Owner Course')
            ->assertSeeText('Other Course');
    }

    public function test_nonowners_are_forbidden_from_course_show_edit_update_and_delete(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $course = $this->createCourse($owner, 'Private Course');
        $this->actingAs($otherUser);

        $this->get(route('courses.show', $course))->assertForbidden();
        $this->get(route('courses.edit', $course))->assertForbidden();
        $this->put(route('courses.update', $course), [
            'name' => 'Changed Course',
            'duration' => 10,
            'fee' => 50,
            'difficulty' => 'Medium',
        ])->assertForbidden();
        $this->delete(route('courses.destroy', $course))->assertForbidden();

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'name' => 'Private Course',
        ]);
    }

    public function test_course_owner_can_view_update_and_delete_their_course(): void
    {
        $owner = User::factory()->create();
        $course = $this->createCourse($owner, 'Owner Course');
        $this->actingAs($owner);

        $this->get(route('courses.show', $course))->assertOk();
        $this->get(route('courses.edit', $course))->assertOk();
        $this->put(route('courses.update', $course), [
            'name' => 'Updated Owner Course',
            'description' => 'Updated description',
            'duration' => 6,
            'fee' => 150,
            'difficulty' => 'Medium',
            'is_active' => 1,
        ])->assertRedirect(route('courses.show', $course));

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'name' => 'Updated Owner Course',
            'user_id' => $owner->id,
        ]);

        $this->delete(route('courses.destroy', $course))
            ->assertRedirect(route('courses.index'));
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_admin_can_manage_another_users_course(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $course = $this->createCourse($owner, 'Owner Course');

        $this->actingAs($admin)
            ->put(route('courses.update', $course), [
                'name' => 'Admin Updated Course',
                'duration' => 5,
                'fee' => 125,
                'difficulty' => 'Easy',
                'is_active' => 1,
            ])
            ->assertRedirect(route('courses.show', $course));

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'name' => 'Admin Updated Course',
            'user_id' => $owner->id,
        ]);
    }

    public function test_manage_course_gate_allows_owners_and_admins_but_denies_other_users(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $course = $this->createCourse($owner, 'Owned Course');

        $this->assertTrue(Gate::forUser($owner)->allows('manage-course', $course));
        $this->assertTrue(Gate::forUser($admin)->allows('manage-course', $course));
        $this->assertFalse(Gate::forUser($otherUser)->allows('manage-course', $course));
    }

    public function test_authenticated_users_can_view_and_update_shared_students(): void
    {
        $anotherUser = User::factory()->create();
        $student = Student::query()->create([
            'name' => 'Shared Student',
            'email' => 'student@example.com',
            'phone' => '555-0100',
            'address' => 'Training Institute',
        ]);

        $this->actingAs($anotherUser)
            ->get(route('students.index'))
            ->assertOk()
            ->assertDontSeeText('Shared Student');

        $this->getJson(route('students.data'))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Shared Student']);

        $this->put(route('students.update', $student), [
            'name' => 'Updated Student',
            'email' => 'student@example.com',
            'phone' => '555-0101',
            'address' => 'Training Institute',
        ])->assertRedirect(route('students.show', $student));

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'name' => 'Updated Student',
        ]);
    }

    private function createCourse(User $owner, string $name): Course
    {
        return $owner->courses()->create([
            'name' => $name,
            'description' => 'A course description',
            'duration' => 5,
            'fee' => 125.50,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);
    }
}
