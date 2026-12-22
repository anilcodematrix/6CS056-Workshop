@php
    $course = $course ?? new \App\Models\Course(['is_active' => true]);
@endphp

<x-form-input name="name" label="Name" :value="$course->name" />

<x-form-textarea name="description" label="Description" :value="$course->description" />

{{-- One column on mobile, side by side from the small breakpoint up. --}}
<div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
    <x-form-input name="duration" label="Duration (weeks)" type="number" min="1"
                  :value="$course->duration" />

    <x-form-input name="fee" label="Fee" type="number" step="0.01" min="0"
                  :value="$course->fee" />

    <x-form-select name="difficulty" label="Difficulty" :options="['Easy', 'Medium', 'Hard']"
                   :value="$course->difficulty" />
</div>

<div class="flex items-center gap-2">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" id="is_active" name="is_active" value="1"
           @checked(old('is_active', $course->is_active))
           class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-2 focus:ring-blue-500">
    <label for="is_active" class="text-sm font-medium text-gray-700">Active</label>
</div>
