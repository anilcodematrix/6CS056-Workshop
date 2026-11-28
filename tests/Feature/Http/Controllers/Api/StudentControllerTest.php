<?php

namespace Tests\Feature\Http\Controllers\Api;

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StudentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_every_student_as_a_resource(): void
    {
        $this->travelTo(Carbon::create(2026, 6, 1));
        $student = Student::factory()->create([
            'name' => 'Asha Rai',
            'email' => 'asha@example.com',
            'phone' => '9800000000',
            'address' => 'Kathmandu',
            'date_of_birth' => '2000-05-15',
        ]);

        $response = $this->getJson('/api/students');

        $response->assertOk()->assertExactJson([
            'data' => [[
                'id' => $student->id,
                'name' => 'Asha Rai',
                'email' => 'asha@example.com',
                'phone' => '9800000000',
                'address' => 'Kathmandu',
                'date_of_birth' => '2000-05-15',
                'age' => 26,
            ]],
        ]);
    }

    public function test_store_creates_student_and_returns_201_with_resource(): void
    {
        $response = $this->postJson('/api/students', $this->validPayload());

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Asha Rai')
            ->assertJsonPath('data.email', 'asha@example.com')
            ->assertJsonPath('data.date_of_birth', '2000-05-15');
        $this->assertDatabaseHas('students', [
            'id' => $response->json('data.id'),
            'email' => 'asha@example.com',
        ]);
    }

    public function test_store_returns_422_json_errors_without_json_accept_header(): void
    {
        $response = $this->post('/api/students', []);

        $response->assertUnprocessable()->assertJsonValidationErrors([
            'name' => 'The name field is required.',
            'email' => 'The email field is required.',
            'phone' => 'The phone field is required.',
        ]);
        $this->assertDatabaseCount('students', 0);
    }

    public function test_store_returns_422_when_email_is_already_taken(): void
    {
        Student::factory()->create(['email' => 'taken@example.com']);

        $response = $this->postJson('/api/students', $this->validPayload(['email' => 'taken@example.com']));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'The email has already been taken.']);
        $this->assertDatabaseCount('students', 1);
    }

    public function test_show_returns_the_student_resource(): void
    {
        $student = Student::factory()->create(['name' => 'Asha Rai']);

        $response = $this->getJson("/api/students/{$student->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $student->id)
            ->assertJsonPath('data.name', 'Asha Rai');
    }

    public function test_show_returns_404_json_for_missing_student(): void
    {
        $response = $this->get('/api/students/9999');

        $response->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_update_returns_updated_resource_when_student_keeps_own_email(): void
    {
        $student = Student::factory()->create(['email' => 'asha@example.com']);

        $response = $this->putJson("/api/students/{$student->id}", $this->validPayload(['name' => 'Asha R.']));

        $response->assertOk()
            ->assertJsonPath('data.name', 'Asha R.')
            ->assertJsonPath('data.email', 'asha@example.com');
        $this->assertSame('Asha R.', $student->fresh()->name);
    }

    public function test_update_returns_422_when_email_belongs_to_another_student(): void
    {
        Student::factory()->create(['email' => 'taken@example.com']);
        $student = Student::factory()->create(['email' => 'asha@example.com']);

        $response = $this->putJson("/api/students/{$student->id}", $this->validPayload(['email' => 'taken@example.com']));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'The email has already been taken.']);
        $this->assertSame('asha@example.com', $student->fresh()->email);
    }

    public function test_destroy_deletes_student_and_returns_204(): void
    {
        $student = Student::factory()->create();

        $response = $this->deleteJson("/api/students/{$student->id}");

        $response->assertNoContent();
        $this->assertModelMissing($student);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Asha Rai',
            'email' => 'asha@example.com',
            'phone' => '9800000000',
            'address' => 'Kathmandu',
            'date_of_birth' => '2000-05-15',
        ], $overrides);
    }
}
