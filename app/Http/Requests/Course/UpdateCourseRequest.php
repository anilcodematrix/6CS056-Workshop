<?php

namespace App\Http\Requests\Course;

/**
 * Updating a course uses the same rules as creating one, because no course
 * field has to be unique. Extending the store request keeps the rules in one place.
 */
class UpdateCourseRequest extends StoreCourseRequest
{
    //
}
