<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_are_redirected_from_student_data(): void
    {
        $this->get(route('students.data'))
            ->assertRedirect(route('login'));
    }

    public function test_student_index_returns_the_view_without_rendering_student_records(): void
    {
        Student::query()->create([
            'name' => 'Visible Only Through Data',
            'email' => 'visible@example.com',
            'phone' => '555-0100',
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('students.index'))
            ->assertOk()
            ->assertSee('id="student-table-body"', false)
            ->assertDontSeeText('Visible Only Through Data');
    }

    public function test_data_endpoint_returns_ten_students_and_five_pages_for_forty_seven_records(): void
    {
        $this->createStudents(47);

        $firstPage = $this->actingAs(User::factory()->create())
            ->getJson(route('students.data', ['page' => 1]));

        $firstPage->assertOk()
            ->assertJsonCount(10, 'students')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 5);

        $lastPage = $this->getJson(route('students.data', ['page' => 5]));

        $lastPage->assertOk()
            ->assertJsonCount(7, 'students')
            ->assertJsonPath('current_page', 5)
            ->assertJsonPath('last_page', 5);
    }

    public function test_search_matches_student_name_email_and_phone(): void
    {
        Student::query()->create([
            'name' => 'John Example',
            'email' => 'john@example.com',
            'phone' => '555-0100',
        ]);
        Student::query()->create([
            'name' => 'Jane Example',
            'email' => 'jane@johnmail.test',
            'phone' => '555-0101',
        ]);
        Student::query()->create([
            'name' => 'Other Student',
            'email' => 'other@example.com',
            'phone' => '555-0102',
        ]);

        $this->actingAs(User::factory()->create())
            ->getJson(route('students.data', ['search' => 'john']))
            ->assertOk()
            ->assertJsonCount(2, 'students')
            ->assertJsonFragment(['name' => 'John Example'])
            ->assertJsonFragment(['name' => 'Jane Example'])
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 1);
    }

    public function test_invalid_and_out_of_range_pages_are_returned_as_valid_pages(): void
    {
        $this->createStudents(12);
        $this->actingAs(User::factory()->create());

        $this->getJson(route('students.data', ['page' => 0]))
            ->assertOk()
            ->assertJsonPath('current_page', 1);

        $this->getJson(route('students.data', ['page' => 1000000]))
            ->assertOk()
            ->assertJsonCount(2, 'students')
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 2);

        $this->getJson(route('students.data', ['page' => 'not-a-page']))
            ->assertOk()
            ->assertJsonPath('current_page', 1);
    }

    public function test_empty_search_results_return_an_empty_student_list_and_one_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson(route('students.data', ['search' => 'not-found']))
            ->assertOk()
            ->assertExactJson([
                'students' => [],
                'current_page' => 1,
                'last_page' => 1,
            ]);
    }

    public function test_student_data_route_is_registered_before_student_binding(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson(route('students.data'))
            ->assertOk();
    }

    private function createStudents(int $count): void
    {
        for ($studentNumber = 1; $studentNumber <= $count; $studentNumber++) {
            Student::query()->create([
                'name' => "Student {$studentNumber}",
                'email' => "student{$studentNumber}@example.com",
                'phone' => sprintf('555-%04d', $studentNumber),
            ]);
        }
    }
}
