<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StudentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_renders_students_inside_shared_layout_with_students_link_active(): void
    {
        $this->actingAs(User::factory()->create());
        Student::factory()->create(['name' => 'Asha Rai']);

        $response = $this->get(route('students.index'));

        $response->assertOk()
            ->assertSee('<title>Students | Training Institute</title>', false)
            ->assertSee('<nav class="navbar">', false)
            ->assertSee('<footer class="footer">', false)
            ->assertSee('Asha Rai')
            ->assertSee('name="_method" value="DELETE"', false);
        $this->assertMatchesRegularExpression('#/students"\s+class="active"#', $response->getContent());
        $this->assertMatchesRegularExpression('#/courses"\s+class=""#', $response->getContent());
    }

    public function test_navbar_shows_logout_form_instead_of_login_links_when_logged_in(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Asha Rai']));

        $response = $this->get(route('students.index'));

        $response->assertOk()
            ->assertSee('Asha Rai (user)')
            ->assertSee('Log Out')
            ->assertDontSee('href="'.route('login').'"', false)
            ->assertDontSee('href="'.route('register').'"', false);
        $this->assertMatchesRegularExpression(
            '#<form action="[^"]*/logout" method="POST"#',
            $response->getContent(),
        );
    }

    public function test_index_shows_empty_message_when_no_students_exist(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get(route('students.index'));

        $response->assertOk()->assertSee('No students found.');
    }

    public function test_layout_renders_flashed_success_message(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->withSession(['success' => 'Student saved!'])->get(route('students.index'));

        $response->assertOk()
            ->assertSee('<div class="alert alert-success">', false)
            ->assertSee('Student saved!');
    }

    public function test_create_page_renders_every_shared_form_field(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get(route('students.create'));

        $response->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="phone"', false)
            ->assertSee('name="address"', false)
            ->assertSee('name="date_of_birth"', false);
    }

    public function test_store_creates_student_and_redirects_to_index_with_success_message(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->post(route('students.store'), $this->validPayload());

        $response->assertRedirect(route('students.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Student Asha Rai created successfully!');
        $this->assertDatabaseHas('students', [
            'name' => 'Asha Rai',
            'email' => 'asha@example.com',
            'phone' => '9800000000',
            'address' => 'Kathmandu',
        ]);
        $this->assertSame('2000-05-15', Student::sole()->date_of_birth->toDateString());
    }

    public function test_store_with_missing_fields_shows_errors_and_keeps_old_input(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->from(route('students.create'))
            ->followingRedirects()
            ->post(route('students.store'), ['name' => 'Kept Name']);

        $response->assertOk()
            ->assertSee('The email field is required.')
            ->assertSee('The phone field is required.')
            ->assertSee('value="Kept Name"', false);
        $this->assertDatabaseCount('students', 0);
    }

    public function test_store_rejects_duplicate_email_without_creating_record(): void
    {
        $this->actingAs(User::factory()->create());
        Student::factory()->create(['email' => 'taken@example.com']);

        $response = $this->post(route('students.store'), $this->validPayload(['email' => 'taken@example.com']));

        $response->assertSessionHasErrors(['email' => 'The email has already been taken.']);
        $this->assertDatabaseCount('students', 1);
    }

    public function test_show_displays_formatted_date_of_birth_and_age(): void
    {
        $this->actingAs(User::factory()->create());
        $this->travelTo(Carbon::create(2026, 6, 1));
        $student = Student::factory()->create(['date_of_birth' => '2000-05-15']);

        $response = $this->get(route('students.show', $student));

        $response->assertOk()
            ->assertSee('15 May 2000')
            ->assertSee('<strong>Age:</strong> 26', false);
    }

    public function test_show_displays_fallback_when_date_of_birth_is_missing(): void
    {
        $this->actingAs(User::factory()->create());
        $student = Student::factory()->withoutDateOfBirth()->create();

        $response = $this->get(route('students.show', $student));

        $response->assertOk()->assertSee('Not available');
    }

    public function test_show_returns_404_for_missing_student(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get('/students/9999');

        $response->assertNotFound();
    }

    public function test_edit_page_prefills_shared_form_with_iso_formatted_date(): void
    {
        $this->actingAs(User::factory()->create());
        $student = Student::factory()->create([
            'email' => 'asha@example.com',
            'date_of_birth' => '2000-05-15',
        ]);

        $response = $this->get(route('students.edit', $student));

        $response->assertOk()
            ->assertSee('value="asha@example.com"', false)
            ->assertSee('value="2000-05-15"', false)
            ->assertSee('name="_method" value="PUT"', false);
    }

    public function test_update_allows_student_to_keep_own_email(): void
    {
        $this->actingAs(User::factory()->create());
        $student = Student::factory()->create(['email' => 'asha@example.com']);

        $response = $this->put(route('students.update', $student), $this->validPayload(['name' => 'Asha R.']));

        $response->assertRedirect(route('students.show', $student))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Student updated successfully!');
        $this->assertSame('Asha R.', $student->fresh()->name);
    }

    public function test_update_rejects_email_belonging_to_another_student(): void
    {
        $this->actingAs(User::factory()->create());
        Student::factory()->create(['email' => 'taken@example.com']);
        $student = Student::factory()->create(['email' => 'asha@example.com']);

        $response = $this->put(route('students.update', $student), $this->validPayload(['email' => 'taken@example.com']));

        $response->assertSessionHasErrors(['email' => 'The email has already been taken.']);
        $this->assertSame('asha@example.com', $student->fresh()->email);
    }

    public function test_destroy_deletes_student_and_redirects_with_success_message(): void
    {
        $this->actingAs(User::factory()->create());
        $student = Student::factory()->create();

        $response = $this->delete(route('students.destroy', $student));

        $response->assertRedirect(route('students.index'))
            ->assertSessionHas('success', 'Student deleted successfully!');
        $this->assertModelMissing($student);
    }

    #[DataProvider('protectedStudentPages')]
    public function test_guest_is_redirected_to_login_from_student_pages(string $url): void
    {
        $response = $this->get($url);

        $response->assertRedirect(route('login'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function protectedStudentPages(): array
    {
        return [
            'list' => ['/students'],
            'create form' => ['/students/create'],
            'details' => ['/students/1'],
            'edit form' => ['/students/1/edit'],
        ];
    }

    public function test_guest_cannot_create_a_student(): void
    {
        $response = $this->post(route('students.store'), $this->validPayload());

        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('students', 0);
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
