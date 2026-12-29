@if ($user->profile_photo_path)
    <img src="{{ route($user->isEmployer() ? 'employer.profile.photo.show' : 'jobseeker.profile.photo.show') }}" alt="" class="size-full rounded-full object-cover" data-profile-avatar>
    <span class="sr-only" data-profile-initials>{{ $initials }}</span>
@else
    <span aria-hidden="true">{{ $initials }}</span>
@endif
