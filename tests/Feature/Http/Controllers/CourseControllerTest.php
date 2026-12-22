<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CourseControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_renders_own_courses_with_formatted_fee_and_courses_link_active(): void
    {
        $user = User::factory()->create();
        Course::factory()->for($user)->inactive()->create([
            'name' => 'Laravel Basics',
            'duration' => 8,
            'fee' => 1500.5,
        ]);

        $response = $this->actingAs($user)->get(route('courses.index'));

        $response->assertOk()
            ->assertSee('Laravel Basics')
            ->assertSee('8 weeks')
            ->assertSee('1,500.50');
        $this->assertMatchesRegularExpression('#<span[^>]*>No</span>#', $response->getContent());
        $this->assertMatchesRegularExpression('#/courses"\s+class="[^"]*"\s+aria-current="page"#', $response->getContent());
    }

    public function test_index_lists_only_the_logged_in_users_courses(): void
    {
        $user = User::factory()->create();
        Course::factory()->for($user)->create(['name' => 'My Course']);
        Course::factory()->create(['name' => 'Someone Elses Course']);

        $response = $this->actingAs($user)->get(route('courses.index'));

        $response->assertOk()
            ->assertSee('My Course')
            ->assertDontSee('Someone Elses Course')
            ->assertDontSee('Owner</th>', false);
    }

    public function test_admin_index_lists_every_users_courses_with_their_owner(): void
    {
        $admin = User::factory()->admin()->create();
        Course::factory()->for(User::factory()->create(['name' => 'Bina']))->create(['name' => 'Bina Course']);
        Course::factory()->for(User::factory()->create(['name' => 'Chandra']))->create(['name' => 'Chandra Course']);

        $response = $this->actingAs($admin)->get(route('courses.index'));

        $response->assertOk()
            ->assertSee('Owner</th>', false)
            ->assertSeeInOrder(['Bina Course', '>Bina</td>'], false)
            ->assertSeeInOrder(['Chandra Course', '>Chandra</td>'], false);
    }

    public function test_index_shows_empty_message_when_user_has_no_courses(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get(route('courses.index'));

        $response->assertOk()->assertSee('No courses found.');
    }

    public function test_index_renders_search_box_and_results_body_for_fetch(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get(route('courses.index'));

        $response->assertOk()
            ->assertSee('<input type="search" id="course-search"', false)
            ->assertSee('<tbody id="course-results">', false)
            ->assertSee('<meta name="csrf-token"', false);
    }

    public function test_search_returns_only_the_users_own_courses_matching_the_term(): void
    {
        $user = User::factory()->create();
        Course::factory()->for($user)->create(['name' => 'Laravel Basics']);
        Course::factory()->for($user)->create(['name' => 'PHP Fundamentals']);
        Course::factory()->create(['name' => 'Laravel Advanced']);

        $response = $this->actingAs($user)->getJson(route('courses.search', ['search' => 'laravel']));

        $response->assertOk()
            ->assertJsonCount(1, 'courses')
            ->assertJsonPath('courses.0.name', 'Laravel Basics');
    }

    public function test_admin_search_returns_matching_courses_of_every_user_with_their_owner(): void
    {
        $admin = User::factory()->admin()->create();
        Course::factory()->for(User::factory()->create(['name' => 'Bina']))->create(['name' => 'Laravel Basics']);
        Course::factory()->for(User::factory()->create(['name' => 'Chandra']))->create(['name' => 'Laravel Advanced']);
        Course::factory()->create(['name' => 'PHP Fundamentals']);

        $response = $this->actingAs($admin)->getJson(route('courses.search', ['search' => 'laravel']));

        $response->assertOk()->assertJsonCount(2, 'courses');
        $this->assertSame(
            ['Laravel Advanced' => 'Chandra', 'Laravel Basics' => 'Bina'],
            collect($response->json('courses'))->pluck('user.name', 'name')->sortKeys()->all(),
        );
    }

    public function test_search_without_a_term_returns_all_of_the_users_courses(): void
    {
        $user = User::factory()->create();
        Course::factory()->for($user)->count(3)->create();
        Course::factory()->create();

        $response = $this->actingAs($user)->getJson(route('courses.search', ['search' => '']));

        $response->assertOk()->assertJsonCount(3, 'courses');
    }

    public function test_search_returns_an_empty_list_when_nothing_matches(): void
    {
        $user = User::factory()->create();
        Course::factory()->for($user)->create(['name' => 'Laravel Basics']);

        $response = $this->actingAs($user)->getJson(route('courses.search', ['search' => 'python']));

        $response->assertOk()->assertExactJson(['courses' => []]);
    }

    public function test_guest_fetch_search_gets_401_instead_of_course_data(): void
    {
        Course::factory()->create(['name' => 'Laravel Basics']);

        $response = $this->getJson(route('courses.search', ['search' => 'laravel']));

        $response->assertUnauthorized()->assertJsonMissingPath('courses');
    }

    public function test_create_page_checks_active_box_by_default(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get(route('courses.create'));

        $response->assertOk()->assertSee('step="0.01"', false);
        $this->assertMatchesRegularExpression('#name="is_active" value="1"\s+checked#', $response->getContent());
    }

    public function test_store_creates_course_owned_by_logged_in_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('courses.store'), $this->validPayload());

        $response->assertRedirect(route('courses.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Course Laravel Basics created successfully!');
        $this->assertDatabaseHas('courses', [
            'user_id' => $user->id,
            'name' => 'Laravel Basics',
            'duration' => 8,
            'difficulty' => 'Medium',
            'is_active' => true,
        ]);
        $this->assertSame('1500.50', Course::sole()->fee);
    }

    public function test_store_ignores_user_id_sent_by_the_browser(): void
    {
        $user = User::factory()->create();
        $someoneElse = User::factory()->create();

        $response = $this->actingAs($user)->post(
            route('courses.store'),
            $this->validPayload(['user_id' => $someoneElse->id]),
        );

        $response->assertRedirect(route('courses.index'));
        $this->assertSame($user->id, Course::sole()->user_id);
    }

    public function test_store_rejects_invalid_values_with_messages(): void
    {
        $this->actingAs(User::factory()->create());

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

    public function test_show_displays_own_course_details_with_owner(): void
    {
        $user = User::factory()->create(['name' => 'Asha Rai']);
        $course = Course::factory()->for($user)->create([
            'name' => 'Laravel Basics',
            'fee' => 2000,
            'difficulty' => 'Hard',
        ]);

        $response = $this->actingAs($user)->get(route('courses.show', $course));

        $response->assertOk()
            ->assertSee('Laravel Basics')
            ->assertSee('2,000.00');
        $this->assertMatchesRegularExpression('#<dt[^>]*>Owner</dt>\s*<dd[^>]*>Asha Rai</dd>#', $response->getContent());
        $this->assertMatchesRegularExpression('#<dt[^>]*>Difficulty</dt>\s*<dd[^>]*>Hard</dd>#', $response->getContent());
        $this->assertMatchesRegularExpression('#<dt[^>]*>Active</dt>\s*<dd[^>]*>Yes</dd>#', $response->getContent());
    }

    public function test_show_returns_404_for_missing_course(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get('/courses/9999');

        $response->assertNotFound();
    }

    public function test_edit_page_preselects_current_difficulty(): void
    {
        $user = User::factory()->create();
        $course = Course::factory()->for($user)->create(['difficulty' => 'Hard']);

        $response = $this->actingAs($user)->get(route('courses.edit', $course));

        $response->assertOk()->assertSee('name="_method" value="PUT"', false);
        $this->assertMatchesRegularExpression('#value="Hard"\s+selected#', $response->getContent());
    }

    public function test_update_saves_unchecked_active_box_as_inactive(): void
    {
        $user = User::factory()->create();
        $course = Course::factory()->for($user)->create();

        $response = $this->actingAs($user)->put(route('courses.update', $course), $this->validPayload(['is_active' => '0']));

        $response->assertRedirect(route('courses.show', $course))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Course updated successfully!');
        $this->assertFalse($course->fresh()->is_active);
    }

    public function test_destroy_deletes_own_course_and_redirects_with_success_message(): void
    {
        $user = User::factory()->create();
        $course = Course::factory()->for($user)->create();

        $response = $this->actingAs($user)->delete(route('courses.destroy', $course));

        $response->assertRedirect(route('courses.index'))
            ->assertSessionHas('success', 'Course deleted successfully!');
        $this->assertModelMissing($course);
    }

    #[DataProvider('courseReadPages')]
    public function test_user_gets_403_opening_another_users_course(string $routeName): void
    {
        $course = Course::factory()->create();

        $response = $this->actingAs(User::factory()->create())->get(route($routeName, $course));

        $response->assertForbidden();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function courseReadPages(): array
    {
        return [
            'details page' => ['courses.show'],
            'edit form' => ['courses.edit'],
        ];
    }

    public function test_user_gets_403_updating_another_users_course(): void
    {
        $course = Course::factory()->create(['name' => 'Original Name']);

        $response = $this->actingAs(User::factory()->create())
            ->put(route('courses.update', $course), $this->validPayload(['name' => 'Hijacked']));

        $response->assertForbidden();
        $this->assertSame('Original Name', $course->fresh()->name);
    }

    public function test_user_gets_403_deleting_another_users_course(): void
    {
        $course = Course::factory()->create();

        $response = $this->actingAs(User::factory()->create())->delete(route('courses.destroy', $course));

        $response->assertForbidden();
        $this->assertModelExists($course);
    }

    #[DataProvider('courseReadPages')]
    public function test_admin_can_open_any_users_course(string $routeName): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create(['name' => 'Staff Course']);

        $response = $this->actingAs($admin)->get(route($routeName, $course));

        $response->assertOk()->assertSee('Staff Course');
    }

    public function test_admin_can_update_any_users_course_without_taking_ownership(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $ownerId = $course->user_id;

        $response = $this->actingAs($admin)->put(route('courses.update', $course), $this->validPayload(['name' => 'Renamed By Admin']));

        $response->assertRedirect(route('courses.show', $course));
        $this->assertSame('Renamed By Admin', $course->fresh()->name);
        $this->assertSame($ownerId, $course->fresh()->user_id);
    }

    public function test_admin_can_delete_any_users_course(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();

        $response = $this->actingAs($admin)->delete(route('courses.destroy', $course));

        $response->assertRedirect(route('courses.index'));
        $this->assertModelMissing($course);
    }

    #[DataProvider('protectedCoursePages')]
    public function test_guest_is_redirected_to_login_from_course_pages(string $url): void
    {
        $response = $this->get($url);

        $response->assertRedirect(route('login'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function protectedCoursePages(): array
    {
        return [
            'list' => ['/courses'],
            'search' => ['/courses/search?search=laravel'],
            'create form' => ['/courses/create'],
            'details' => ['/courses/1'],
            'edit form' => ['/courses/1/edit'],
        ];
    }

    public function test_guest_cannot_create_a_course(): void
    {
        $response = $this->post(route('courses.store'), $this->validPayload());

        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('courses', 0);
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
