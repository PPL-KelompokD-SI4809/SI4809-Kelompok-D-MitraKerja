@if ($user->profile_photo_path)
    <img src="{{ route('jobseeker.profile.photo.show') }}" alt="" class="size-full rounded-full object-cover" data-profile-avatar>
    <span class="sr-only" data-profile-initials>{{ $initials }}</span>
@else
    <span aria-hidden="true">{{ $initials }}</span>
@endif
