@extends('layouts.app')
@section('title', 'Draft Lowongan - MitraKerja')
@section('content')
@include('employer.drafts.styles')
@php
    $inputClass = 'mt-2 w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-200';
    $skillValue = fn ($field) => is_array(old($field, $vacancy->$field)) ? implode(', ', old($field, $vacancy->$field)) : old($field, $vacancy->$field);
@endphp
<div class="vacancy-ui min-h-screen bg-[#E8F0FC] px-4 py-10 text-[#0B1A30] sm:px-6 sm:py-12">
    <div class="mx-auto max-w-5xl">
        <a href="{{ route('employer.drafts.index') }}" class="vacancy-back text-sm font-semibold text-blue-700 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-700"><svg class="vacancy-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m0 0 6-6m-6 6 6 6"/></svg>Kembali ke daftar draft</a>
        <div class="mt-6 flex flex-wrap items-start justify-between gap-4">
            <div><h1 class="text-3xl font-bold tracking-tight">{{ $vacancy->exists ? 'Edit draft lowongan' : 'Buat draft lowongan' }}</h1><p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Ceritakan kebutuhan perusahaan Anda. Informasi yang jelas membantu pencari kerja menemukan lowongan yang sesuai.</p></div>
            <div class="flex items-center gap-3"><span class="rounded-full bg-blue-100 px-4 py-2 text-sm font-semibold text-blue-800">Draft</span><button type="submit" form="vacancy-draft-form" class="vacancy-button rounded-lg bg-[#0055DF] px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Simpan draft</button></div>
        </div>
        @if (session('success'))<p role="status" class="mt-6 rounded-xl bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</p>@endif
        @if ($errors->any())<div role="alert" class="mt-6 rounded-xl bg-red-50 p-4 text-sm text-red-800"><p>Periksa kembali isian Anda:</p><ul class="mt-2 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form id="vacancy-draft-form" class="mt-8 space-y-5" method="POST" action="{{ $vacancy->exists ? route('employer.drafts.update', $vacancy->id) : route('employer.drafts.store') }}">
            @csrf
            @if ($vacancy->exists) @method('PATCH') @endif
            <section class="rounded-2xl border border-blue-100 bg-white p-6 sm:p-8">
                <h2 class="text-xl font-bold">Informasi pekerjaan</h2><p class="mt-1 text-sm text-slate-600">Informasi dasar yang akan dilihat pencari kerja.</p>
                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    @foreach (['position' => ['Posisi pekerjaan', 'Contoh: Staf Administrasi'], 'location' => ['Lokasi kerja', 'Contoh: Jakarta Selatan']] as $field => [$label, $placeholder])
                        <div><label for="{{ $field }}" class="block text-sm font-semibold">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $vacancy->$field) }}" placeholder="{{ $placeholder }}" maxlength="255" class="{{ $inputClass }}"></div>
                    @endforeach
                    @foreach (['employment_type' => ['Tipe pekerjaan', ['Penuh waktu','Paruh waktu','Kontrak','Magang','Freelance']], 'work_arrangement' => ['Sistem kerja', ['On-site','Hybrid','Remote']]] as $field => [$label, $options])
                        <div><label for="{{ $field }}" class="block text-sm font-semibold">{{ $label }}</label><div class="vacancy-select-wrap"><select id="{{ $field }}" name="{{ $field }}" class="vacancy-select {{ $inputClass }}"><option value="">Pilih {{ strtolower($label) }}</option>@foreach ($options as $option)<option value="{{ $option }}" @selected(old($field, $vacancy->$field) === $option)>{{ $option }}</option>@endforeach</select><svg class="vacancy-select-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></div></div>
                    @endforeach
                    <div class="sm:col-span-2"><label for="description" class="block text-sm font-semibold">Deskripsi pekerjaan</label><textarea id="description" name="description" rows="4" maxlength="10000" placeholder="Jelaskan peran dan tanggung jawab pekerjaan." class="{{ $inputClass }}">{{ old('description', $vacancy->description) }}</textarea></div>
                </div>
            </section>
            <section class="rounded-2xl border border-blue-100 bg-white p-6 sm:p-8">
                <h2 class="text-xl font-bold">Keterampilan</h2><p class="mt-1 text-sm text-slate-600">Tambahkan keterampilan yang dibutuhkan untuk posisi ini.</p>
                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    @foreach (['required_skills' => ['Keterampilan wajib', 'Contoh: Microsoft Excel, Administrasi'], 'preferred_skills' => ['Keterampilan nilai tambah', 'Contoh: Canva, Desain Grafis'], 'languages' => ['Bahasa', 'Contoh: Bahasa Inggris, Bahasa Indonesia']] as $field => [$label, $placeholder])
                        <div class="vacancy-skills"><label for="{{ $field }}" class="block text-sm font-semibold">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" value="{{ $skillValue($field) }}" placeholder="{{ $placeholder }}" class="vacancy-skills-original {{ $inputClass }}"><p class="vacancy-skills-hint mt-2 text-xs text-slate-600">Pisahkan dengan koma. Maksimal 30 keterampilan.</p></div>
                    @endforeach
                </div>
            </section>
            <section class="rounded-2xl border border-blue-100 bg-white p-6 sm:p-8">
                <h2 class="text-xl font-bold">Pengalaman dan pendidikan</h2><p class="mt-1 text-sm text-slate-600">Isi sesuai kebutuhan posisi. Kosongkan jika tidak ditentukan.</p>
                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <div><label for="experience_months" class="block text-sm font-semibold">Minimal pengalaman (bulan)</label><input id="experience_months" name="experience_months" type="number" min="0" max="600" value="{{ old('experience_months', $vacancy->experience_months) }}" placeholder="Contoh: 12" class="{{ $inputClass }}"><p class="mt-2 text-xs text-slate-600">Isi 0 jika tidak memerlukan pengalaman.</p></div>
                    <div><label for="education_level" class="block text-sm font-semibold">Pendidikan minimal</label><div class="vacancy-select-wrap"><select id="education_level" name="education_level" class="vacancy-select {{ $inputClass }}"><option value="">Tidak ditentukan</option>@foreach (['SMA/SMK','Diploma','S1','S2','S3'] as $option)<option value="{{ $option }}" @selected(old('education_level', $vacancy->education_level) === $option)>{{ $option }}</option>@endforeach</select><svg class="vacancy-select-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></div></div>
                    <div class="sm:col-span-2"><label for="education_field" class="block text-sm font-semibold">Bidang pendidikan</label><input id="education_field" name="education_field" value="{{ old('education_field', $vacancy->education_field) }}" maxlength="255" placeholder="Contoh: Administrasi Bisnis" class="{{ $inputClass }}"></div>
                </div>
            </section>
            <section class="rounded-2xl border border-blue-100 bg-white p-6 sm:p-8">
                <h2 class="text-xl font-bold">Persyaratan tambahan</h2><p class="mt-1 text-sm text-slate-600">Tambahkan informasi lain yang relevan untuk posisi ini.</p>
                <div class="mt-6 grid gap-5">@foreach (['requirements' => 'Persyaratan lainnya', 'qualifications' => 'Kualifikasi lainnya'] as $field => $label)<div><label for="{{ $field }}" class="block text-sm font-semibold">{{ $label }}</label><textarea id="{{ $field }}" name="{{ $field }}" rows="3" maxlength="10000" class="{{ $inputClass }}">{{ old($field, $vacancy->$field) }}</textarea></div>@endforeach</div>
            </section>
            <div class="flex flex-wrap items-center justify-between gap-4 pb-4"><p class="max-w-xl text-sm text-slate-600">Semua bagian boleh dikosongkan saat menyimpan draft. Draft belum dipublikasikan.</p><button type="submit" class="vacancy-button rounded-lg bg-[#0055DF] px-7 py-3 font-semibold text-white hover:bg-blue-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Simpan draft</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.vacancy-skills').forEach((container) => {
    const original = container.querySelector('.vacancy-skills-original');
    const label = container.querySelector('label');
    const hint = container.querySelector('.vacancy-skills-hint');
    const editor = document.createElement('div');
    const tags = document.createElement('div');
    const row = document.createElement('div');
    const input = document.createElement('input');
    const add = document.createElement('button');
    const notice = document.createElement('p');
    const itemName = original.name === 'languages' ? 'bahasa' : 'keterampilan';
    let skills = original.value.split(',').map((skill) => skill.trim()).filter(Boolean);
    editor.className = 'vacancy-skills-editor';
    tags.className = 'vacancy-skills-tags';
    row.className = 'vacancy-skills-row';
    input.type = 'text';
    input.id = `${original.id}-entry`;
    input.placeholder = original.placeholder;
    input.maxLength = 100;
    input.className = 'vacancy-skills-entry';
    input.setAttribute('aria-describedby', `${original.id}-hint ${original.id}-notice`);
    add.type = 'button';
    add.className = 'vacancy-skills-add';
    add.textContent = 'Tambah';
    add.disabled = true;
    notice.id = `${original.id}-notice`;
    notice.className = 'vacancy-skills-notice';
    notice.setAttribute('role', 'status');
    hint.id = `${original.id}-hint`;
    hint.textContent = `Tekan Enter atau Tambah. Maksimal 30 ${itemName}.`;
    label.htmlFor = input.id;
    const renderSkills = () => {
        original.value = skills.join(', ');
        tags.replaceChildren();
        skills.forEach((skill, index) => {
            const tag = document.createElement('span');
            const text = document.createElement('span');
            const remove = document.createElement('button');
            tag.className = 'vacancy-skill-tag';
            text.textContent = skill;
            remove.type = 'button';
            remove.className = 'vacancy-skill-remove';
            remove.setAttribute('aria-label', `Hapus ${skill}`);
            remove.textContent = '×';
            remove.addEventListener('click', () => { skills.splice(index, 1); renderSkills(); notice.textContent = `${skill} dihapus.`; input.focus(); });
            tag.append(text, remove);
            tags.append(tag);
        });
        tags.hidden = skills.length === 0;
    };
    const addSkills = () => {
        const pending = input.value.split(',').map((skill) => skill.trim()).filter(Boolean);
        const newSkills = pending.filter((skill, index) => !skills.some((existing) => existing.toLocaleLowerCase() === skill.toLocaleLowerCase()) && pending.findIndex((other) => other.toLocaleLowerCase() === skill.toLocaleLowerCase()) === index);
        if (skills.length + newSkills.length > 30) { notice.textContent = `Maksimal 30 ${itemName}. Kurangi jumlahnya sebelum menyimpan.`; return false; }
        skills.push(...newSkills);
        input.value = '';
        add.disabled = true;
        notice.textContent = newSkills.length ? `${newSkills.length} ${itemName} ditambahkan.` : (pending.length ? 'Pilihan tersebut sudah ada.' : '');
        renderSkills();
        return true;
    };
    add.addEventListener('click', () => { addSkills(); input.focus(); });
    input.addEventListener('input', () => { add.disabled = !input.value.split(',').some((part) => part.trim()); });
    input.addEventListener('keydown', (event) => { if (event.key === 'Enter' || event.key === ',') { event.preventDefault(); addSkills(); } });
    original.form.addEventListener('submit', (event) => { if (!addSkills()) { event.preventDefault(); input.focus(); } });
    row.append(input, add);
    editor.append(tags, row);
    original.insertAdjacentElement('afterend', editor);
    hint.insertAdjacentElement('afterend', notice);
    original.type = 'hidden';
    renderSkills();
});
document.querySelectorAll('.vacancy-select-wrap').forEach((wrap) => {
    const select = wrap.querySelector('select');
    const label = document.querySelector(`label[for="${select.id}"]`);
    const trigger = document.createElement('button');
    const value = document.createElement('span');
    const menu = document.createElement('div');
    const svg = (path, className) => {
        const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        icon.setAttribute('viewBox', '0 0 24 24');
        icon.setAttribute('fill', 'none');
        icon.setAttribute('stroke', 'currentColor');
        icon.setAttribute('stroke-width', '2');
        icon.setAttribute('stroke-linecap', 'round');
        icon.setAttribute('stroke-linejoin', 'round');
        icon.setAttribute('aria-hidden', 'true');
        icon.setAttribute('class', className);
        const line = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        line.setAttribute('d', path);
        icon.append(line);
        return icon;
    };
    label.id = `${select.id}-label`;
    value.id = `${select.id}-value`;
    trigger.type = 'button';
    trigger.className = 'vacancy-select-trigger mt-2 w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-200';
    trigger.setAttribute('role', 'combobox');
    trigger.setAttribute('aria-labelledby', `${label.id} ${value.id}`);
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-controls', `${select.id}-listbox`);
    trigger.append(value, svg('m6 9 6 6 6-6', 'vacancy-chevron'));
    menu.id = `${select.id}-listbox`;
    menu.className = 'vacancy-menu';
    menu.setAttribute('role', 'listbox');
    menu.setAttribute('aria-labelledby', label.id);
    menu.hidden = true;
    let active = select.selectedIndex;
    const options = Array.from(select.options).map((option, index) => {
        const item = document.createElement('div');
        item.id = `${select.id}-option-${index}`;
        item.className = 'vacancy-option';
        item.setAttribute('role', 'option');
        if (!option.value) item.dataset.placeholder = '';
        const text = document.createElement('span');
        text.textContent = option.textContent;
        item.append(text, svg('m6 12 4 4 8-8', 'vacancy-check'));
        item.addEventListener('click', () => { select.selectedIndex = index; select.dispatchEvent(new Event('change', { bubbles: true })); close(); trigger.focus(); });
        menu.append(item);
        return item;
    });
    const render = () => {
        value.textContent = select.selectedOptions[0]?.textContent || '';
        options.forEach((item, index) => {
            item.setAttribute('aria-selected', String(index === select.selectedIndex));
            item.classList.toggle('is-active', index === active && !menu.hidden);
        });
        if (!menu.hidden) trigger.setAttribute('aria-activedescendant', options[active].id);
        else trigger.removeAttribute('aria-activedescendant');
    };
    const close = () => { menu.hidden = true; trigger.setAttribute('aria-expanded', 'false'); render(); };
    const open = () => { active = select.selectedIndex; menu.hidden = false; trigger.setAttribute('aria-expanded', 'true'); render(); options[active].scrollIntoView({ block: 'nearest' }); };
    trigger.addEventListener('click', () => menu.hidden ? open() : close());
    trigger.addEventListener('keydown', (event) => {
        if (['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
            event.preventDefault();
            if (menu.hidden) open();
            else if (event.key === 'Home') active = 0;
            else if (event.key === 'End') active = options.length - 1;
            else active = Math.max(0, Math.min(options.length - 1, active + (event.key === 'ArrowDown' ? 1 : -1)));
            render(); options[active].scrollIntoView({ block: 'nearest' });
        } else if (event.key === 'Escape' && !menu.hidden) { event.preventDefault(); close(); }
        else if ((event.key === 'Enter' || event.key === ' ') && !menu.hidden) { event.preventDefault(); options[active].click(); }
        else if (event.key === 'Tab') close();
    });
    document.addEventListener('pointerdown', (event) => { if (!wrap.contains(event.target)) close(); });
    select.addEventListener('change', render);
    select.form?.addEventListener('reset', () => setTimeout(() => { active = select.selectedIndex; close(); }, 0));
    wrap.append(trigger, menu);
    wrap.classList.add('is-enhanced');
    select.hidden = true;
    label.addEventListener('click', (event) => { event.preventDefault(); trigger.focus(); });
    render();
});
</script>
@endpush
