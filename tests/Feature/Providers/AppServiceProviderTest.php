<?php

namespace Tests\Feature\Providers;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AppServiceProviderTest extends TestCase
{
    use RefreshDatabase;

    public function test_manage_course_gate_allows_the_courses_owner(): void
    {
        $owner = User::factory()->create();
        $course = Course::factory()->for($owner)->create();

        $allowed = Gate::forUser($owner)->allows('manage-course', $course);

        $this->assertTrue($allowed);
    }

    public function test_manage_course_gate_denies_a_different_regular_user(): void
    {
        $course = Course::factory()->create();

        $allowed = Gate::forUser(User::factory()->create())->allows('manage-course', $course);

        $this->assertFalse($allowed);
    }

    public function test_manage_course_gate_allows_an_admin_for_any_course(): void
    {
        $course = Course::factory()->create();

        $allowed = Gate::forUser(User::factory()->admin()->create())->allows('manage-course', $course);

        $this->assertTrue($allowed);
    }
}
