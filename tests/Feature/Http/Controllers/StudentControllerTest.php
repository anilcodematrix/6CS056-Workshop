<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class StudentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_renders_empty_table_inside_shared_layout_with_students_link_active(): void
    {
        $this->actingAs(User::factory()->create());
        Student::factory()->create(['name' => 'Asha Rai']);

        $response = $this->get(route('students.index'));

        $response->assertOk()
            ->assertSee('<title>Students | Training Institute</title>', false)
            ->assertSee('aria-label="Main navigation"', false)
            ->assertSee('Training Institute Management System')
            ->assertSee('<input type="search" id="student-search"', false)
            ->assertSee('<button type="button" id="student-previous" disabled', false)
            ->assertDontSee('Asha Rai');
        $this->assertMatchesRegularExpression('#<tbody id="student-table-body">\s*</tbody>#', $response->getContent());
        $this->assertMatchesRegularExpression('#<button type="button" id="student-next"\s+class="[^"]*"\s*>#', $response->getContent());
        $this->assertMatchesRegularExpression('#/students"\s+class="[^"]*"\s+aria-current="page"#', $response->getContent());
        $this->assertMatchesRegularExpression('#/courses"\s+class="[^"]*"\s*>#', $response->getContent());
    }

    public function test_index_does_not_query_the_students_table(): void
    {
        $this->actingAs(User::factory()->create());
        Student::factory()->count(3)->create();
        DB::enableQueryLog();

        $response = $this->get(route('students.index'));

        $response->assertOk();
        $this->assertStringNotContainsString(
            '"students"',
            collect(DB::getQueryLog())->pluck('query')->implode("\n"),
        );
    }

    public function test_data_returns_first_page_of_ten_students_with_pagination_info(): void
    {
        $this->actingAs(User::factory()->create());
        $students = Student::factory()->count(25)->create();

        $response = $this->getJson(route('students.data', ['page' => 1]));

        $response->assertOk()
            ->assertJsonPath('students.*.id', $students->take(10)->pluck('id')->all())
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 3);
    }

    public function test_data_returns_the_requested_page(): void
    {
        $this->actingAs(User::factory()->create());
        $students = Student::factory()->count(25)->create();

        $response = $this->getJson(route('students.data', ['page' => 3]));

        $response->assertOk()
            ->assertJsonPath('students.*.id', $students->slice(20)->pluck('id')->values()->all())
            ->assertJsonPath('current_page', 3)
            ->assertJsonPath('last_page', 3);
    }

    #[TestWith([10, 1])]
    #[TestWith([11, 2])]
    #[TestWith([47, 5])]
    public function test_data_calculates_last_page_from_total_students(int $total, int $expectedLastPage): void
    {
        $this->actingAs(User::factory()->create());
        Student::factory()->count($total)->create();

        $response = $this->getJson(route('students.data'));

        $response->assertOk()->assertJsonPath('last_page', $expectedLastPage);
    }

    public function test_data_returns_only_list_columns_for_each_student(): void
    {
        $this->actingAs(User::factory()->create());
        $student = Student::factory()->create([
            'name' => 'Asha Rai',
            'email' => 'asha@example.com',
            'phone' => '9800000000',
        ]);

        $response = $this->getJson(route('students.data'));

        $response->assertOk()->assertJsonPath('students.0', [
            'id' => $student->id,
            'name' => 'Asha Rai',
            'email' => 'asha@example.com',
            'phone' => '9800000000',
        ]);
    }

    public function test_data_search_matches_name_or_email(): void
    {
        $this->actingAs(User::factory()->create());
        $byName = Student::factory()->create(['name' => 'John Smith', 'email' => 'smith@example.com']);
        $byEmail = Student::factory()->create(['name' => 'Asha Rai', 'email' => 'john.rai@example.com']);
        Student::factory()->create(['name' => 'Bina Shrestha', 'email' => 'bina@example.com']);

        $response = $this->getJson(route('students.data', ['search' => 'john']));

        $response->assertOk()
            ->assertJsonPath('students.*.id', [$byName->id, $byEmail->id])
            ->assertJsonPath('last_page', 1);
    }

    public function test_data_paginates_search_results(): void
    {
        $this->actingAs(User::factory()->create());
        $johns = Student::factory()->count(12)->sequence(fn ($sequence) => ['name' => "John {$sequence->index}"])->create();
        Student::factory()->count(5)->sequence(fn ($sequence) => [
            'name' => 'Bina Shrestha',
            'email' => "bina{$sequence->index}@example.com",
        ])->create();

        $response = $this->getJson(route('students.data', ['search' => 'john', 'page' => 2]));

        $response->assertOk()
            ->assertJsonPath('students.*.id', $johns->slice(10)->pluck('id')->values()->all())
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 2);
    }

    public function test_data_returns_empty_list_and_single_page_when_nothing_matches(): void
    {
        $this->actingAs(User::factory()->create());
        Student::factory()->create(['name' => 'Asha Rai', 'email' => 'asha@example.com']);

        $response = $this->getJson(route('students.data', ['search' => 'zzz']));

        $response->assertOk()->assertExactJson([
            'students' => [],
            'current_page' => 1,
            'last_page' => 1,
        ]);
    }

    #[TestWith(['0', 1])]
    #[TestWith(['99', 2])]
    #[TestWith(['abc', 1])]
    public function test_data_keeps_out_of_range_page_within_existing_pages(string $requestedPage, int $expectedPage): void
    {
        $this->actingAs(User::factory()->create());
        Student::factory()->count(15)->create();

        $response = $this->getJson(route('students.data', ['page' => $requestedPage]));

        $response->assertOk()->assertJsonPath('current_page', $expectedPage);
    }

    public function test_guest_fetch_for_student_data_gets_401(): void
    {
        Student::factory()->create();

        $response = $this->getJson(route('students.data'));

        $response->assertUnauthorized()->assertJsonMissingPath('students');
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

    public function test_layout_renders_flashed_success_message(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->withSession(['success' => 'Student saved!'])->get(route('students.index'));

        $response->assertOk()
            ->assertSee('role="alert"', false)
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
            ->assertSee('15 May 2000');
        $this->assertMatchesRegularExpression('#<dt[^>]*>Age</dt>\s*<dd[^>]*>26</dd>#', $response->getContent());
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
            'data' => ['/students/data?page=1'],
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
