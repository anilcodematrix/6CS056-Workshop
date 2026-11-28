<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_renders_courses_with_formatted_fee_and_courses_link_active(): void
    {
        Course::factory()->inactive()->create([
            'name' => 'Laravel Basics',
            'duration' => 8,
            'fee' => 1500.5,
        ]);

        $response = $this->get(route('courses.index'));

        $response->assertOk()
            ->assertSee('Laravel Basics')
            ->assertSee('8 weeks')
            ->assertSee('1,500.50')
            ->assertSee('<td>No</td>', false);
        $this->assertMatchesRegularExpression('#/courses"\s+class="active"#', $response->getContent());
    }

    public function test_index_shows_empty_message_when_no_courses_exist(): void
    {
        $response = $this->get(route('courses.index'));

        $response->assertOk()->assertSee('No courses found.');
    }

    public function test_create_page_checks_active_box_by_default(): void
    {
        $response = $this->get(route('courses.create'));

        $response->assertOk()->assertSee('step="0.01"', false);
        $this->assertMatchesRegularExpression('#name="is_active" value="1"\s+checked#', $response->getContent());
    }

    public function test_store_creates_course_and_redirects_to_index_with_success_message(): void
    {
        $response = $this->post(route('courses.store'), $this->validPayload());

        $response->assertRedirect(route('courses.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Course Laravel Basics created successfully!');
        $this->assertDatabaseHas('courses', [
            'name' => 'Laravel Basics',
            'duration' => 8,
            'difficulty' => 'Medium',
            'is_active' => true,
        ]);
        $this->assertSame('1500.50', Course::sole()->fee);
    }

    public function test_store_rejects_invalid_values_with_messages(): void
    {
        $response = $this->post(route('courses.store'), [
            'name' => '',
            'duration' => 0,
            'fee' => -1,
            'difficulty' => 'Impossible',
            'is_active' => '1',
        ]);

        $response->assertSessionHasErrors([
            'name' => 'The name field is required.',
            'duration' => 'The duration field must be at least 1.',
            'fee' => 'The fee field must be at least 0.',
            'difficulty' => 'The selected difficulty is invalid.',
        ]);
        $this->assertDatabaseCount('courses', 0);
    }

    public function test_show_displays_course_details(): void
    {
        $course = Course::factory()->create([
            'name' => 'Laravel Basics',
            'fee' => 2000,
            'difficulty' => 'Hard',
        ]);

        $response = $this->get(route('courses.show', $course));

        $response->assertOk()
            ->assertSee('Laravel Basics')
            ->assertSee('2,000.00')
            ->assertSee('<strong>Difficulty:</strong> Hard', false)
            ->assertSee('<strong>Active:</strong> Yes', false);
    }

    public function test_show_returns_404_for_missing_course(): void
    {
        $response = $this->get('/courses/9999');

        $response->assertNotFound();
    }

    public function test_edit_page_preselects_current_difficulty(): void
    {
        $course = Course::factory()->create(['difficulty' => 'Hard']);

        $response = $this->get(route('courses.edit', $course));

        $response->assertOk()->assertSee('name="_method" value="PUT"', false);
        $this->assertMatchesRegularExpression('#value="Hard"\s+selected#', $response->getContent());
    }

    public function test_update_saves_unchecked_active_box_as_inactive(): void
    {
        $course = Course::factory()->create();

        $response = $this->put(route('courses.update', $course), $this->validPayload(['is_active' => '0']));

        $response->assertRedirect(route('courses.show', $course))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Course updated successfully!');
        $this->assertFalse($course->fresh()->is_active);
    }

    public function test_destroy_deletes_course_and_redirects_with_success_message(): void
    {
        $course = Course::factory()->create();

        $response = $this->delete(route('courses.destroy', $course));

        $response->assertRedirect(route('courses.index'))
            ->assertSessionHas('success', 'Course deleted successfully!');
        $this->assertModelMissing($course);
    }

    /**
     * @param  array<string, string|int>  $overrides
     * @return array<string, string|int>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Laravel Basics',
            'description' => 'An introduction to Laravel.',
            'duration' => 8,
            'fee' => '1500.50',
            'difficulty' => 'Medium',
            'is_active' => '1',
        ], $overrides);
    }
}
