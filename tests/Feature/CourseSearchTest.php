<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_are_redirected_from_course_search(): void
    {
        $this->get(route('courses.search'))
            ->assertRedirect(route('login'));
    }

    public function test_regular_users_search_only_their_courses(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->createCourse($owner, 'Laravel Fundamentals');
        $this->createCourse($otherUser, 'Laravel Administration');

        $this->actingAs($owner)
            ->getJson(route('courses.search', ['search' => 'Laravel']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment([
                'name' => 'Laravel Fundamentals',
                'can_manage' => true,
            ])
            ->assertJsonMissing(['name' => 'Laravel Administration']);
    }

    public function test_admins_can_search_courses_owned_by_different_users(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->createCourse($owner, 'Laravel Fundamentals');
        $this->createCourse($admin, 'Laravel Administration');

        $this->actingAs($admin)
            ->getJson(route('courses.search', ['search' => 'Laravel']))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['name' => 'Laravel Fundamentals'])
            ->assertJsonFragment(['name' => 'Laravel Administration']);
    }

    public function test_empty_and_nonmatching_searches_return_authorized_json_results(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->createCourse($owner, 'Owned Course');
        $this->createCourse($otherUser, 'Other Course');
        $this->actingAs($owner);

        $this->getJson(route('courses.search'))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['name' => 'Owned Course']);

        $this->getJson(route('courses.search', ['search' => 'missing']))
            ->assertOk()
            ->assertExactJson([]);
    }

    public function test_course_search_route_is_registered_before_course_binding(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson(route('courses.search'))
            ->assertOk()
            ->assertExactJson([]);
    }

    private function createCourse(User $owner, string $name): Course
    {
        return $owner->courses()->create([
            'name' => $name,
            'description' => 'Course description',
            'duration' => 5,
            'fee' => 1000,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);
    }
}
