@php
    $labels = [
        'required_skills' => 'Keterampilan wajib',
        'preferred_skills' => 'Keterampilan tambahan',
        'experience_fields' => 'Bidang pengalaman',
        'education_field' => 'Jurusan pendidikan',
    ];
    $requirements = array_filter($match, fn ($group) => $group['total'] > 0);
    $hasMissingData = collect($requirements)->contains(fn ($group) => $group['matched'] === null);
@endphp

@if ($requirements !== [])
    <section class="mt-6 rounded-2xl border border-[#D9E5F7] bg-[#F5F9FF] p-5" aria-labelledby="vacancy-match-heading">
        <h2 id="vacancy-match-heading" class="text-lg font-bold text-[#0B1A30]">Kecocokan dengan profilmu</h2>
        <dl class="mt-3 grid gap-4 text-sm text-[#40547A] sm:grid-cols-2">
            @foreach ($requirements as $key => $result)
                <div>
                    <dt class="font-semibold text-[#0B1A30]">{{ $labels[$key] }}</dt>
                    <dd class="mt-1">
                        @if ($result['matched'] === null)
                            Belum dapat dibandingkan.
                        @else
                            {{ count($result['matched']) }} dari {{ $result['total'] }} tercantum
                            @if ($result['matched'] !== [])
                                <span class="block break-words">{{ implode(', ', $result['matched']) }}</span>
                            @endif
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
        @if ($hasMissingData)
            <a href="{{ route('dashboard.job_seeker', ['edit' => 'choose']) }}" class="mt-4 inline-block text-sm font-semibold text-[#0055DF] link-hover">Lengkapi profilmu</a>
        @endif
        <p class="mt-4 text-sm text-[#40547A]">Perbandingan ini berdasarkan data yang tercatat di profilmu. Keputusan seleksi tetap ditentukan perusahaan.</p>
    </section>
@endif
