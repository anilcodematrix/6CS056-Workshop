<?php

use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\StudentController;
use Illuminate\Support\Facades\Route;

/*
 * Route names get an "api." prefix (api.students.index, ...) so they do not
 * clash with the web routes' names (students.index, ...) from routes/web.php.
 */
Route::name('api.')->group(function () {
    Route::apiResource('students', StudentController::class);
    Route::apiResource('courses', CourseController::class);
});
