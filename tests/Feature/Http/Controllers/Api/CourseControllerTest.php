<?php

namespace Tests\Feature\Http\Controllers\Api;

use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_every_course_as_a_resource(): void
    {
        $course = Course::factory()->inactive()->create([
            'name' => 'Laravel Basics',
            'description' => 'An introduction to Laravel.',
            'duration' => 8,
            'fee' => 1500.5,
            'difficulty' => 'Medium',
        ]);

        $response = $this->getJson('/api/courses');

        $response->assertOk()->assertExactJson([
            'data' => [[
                'id' => $course->id,
                'name' => 'Laravel Basics',
                'description' => 'An introduction to Laravel.',
                'duration' => 8,
                'fee' => '1500.50',
                'difficulty' => 'Medium',
                'is_active' => false,
            ]],
        ]);
    }

    public function test_store_creates_course_and_returns_201_with_active_default_when_flag_is_omitted(): void
    {
        $payload = $this->validPayload();
        unset($payload['is_active']);

        $response = $this->postJson('/api/courses', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Laravel Basics')
            ->assertJsonPath('data.fee', '1500.50')
            ->assertJsonPath('data.is_active', true);
        $this->assertDatabaseHas('courses', [
            'id' => $response->json('data.id'),
            'name' => 'Laravel Basics',
            'is_active' => true,
        ]);
    }

    public function test_store_returns_422_json_errors_for_invalid_values(): void
    {
        $response = $this->post('/api/courses', [
            'duration' => 0,
            'fee' => -1,
            'difficulty' => 'Impossible',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors([
            'name' => 'The name field is required.',
            'duration' => 'The duration field must be at least 1.',
            'fee' => 'The fee field must be at least 0.',
            'difficulty' => 'The selected difficulty is invalid.',
        ]);
        $this->assertDatabaseCount('courses', 0);
    }

    public function test_show_returns_the_course_resource(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel Basics']);

        $response = $this->getJson("/api/courses/{$course->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $course->id)
            ->assertJsonPath('data.name', 'Laravel Basics');
    }

    public function test_show_returns_404_json_for_missing_course(): void
    {
        $response = $this->get('/api/courses/9999');

        $response->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_update_returns_updated_resource(): void
    {
        $course = Course::factory()->create(['difficulty' => 'Easy']);

        $response = $this->putJson("/api/courses/{$course->id}", $this->validPayload([
            'difficulty' => 'Hard',
            'is_active' => false,
        ]));

        $response->assertOk()
            ->assertJsonPath('data.difficulty', 'Hard')
            ->assertJsonPath('data.is_active', false);
        $this->assertSame('Hard', $course->fresh()->difficulty);
        $this->assertFalse($course->fresh()->is_active);
    }

    public function test_update_returns_422_for_invalid_difficulty(): void
    {
        $course = Course::factory()->create(['difficulty' => 'Easy']);

        $response = $this->putJson("/api/courses/{$course->id}", $this->validPayload(['difficulty' => 'Impossible']));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['difficulty' => 'The selected difficulty is invalid.']);
        $this->assertSame('Easy', $course->fresh()->difficulty);
    }

    public function test_destroy_deletes_course_and_returns_204(): void
    {
        $course = Course::factory()->create();

        $response = $this->deleteJson("/api/courses/{$course->id}");

        $response->assertNoContent();
        $this->assertModelMissing($course);
    }

    /**
     * @param  array<string, string|int|bool>  $overrides
     * @return array<string, string|int|bool>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Laravel Basics',
            'description' => 'An introduction to Laravel.',
            'duration' => 8,
            'fee' => '1500.50',
            'difficulty' => 'Medium',
            'is_active' => true,
        ], $overrides);
    }
}
