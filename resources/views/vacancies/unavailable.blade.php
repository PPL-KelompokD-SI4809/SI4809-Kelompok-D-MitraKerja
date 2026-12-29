@extends('layouts.app')

@section('title', 'Lowongan Tidak Tersedia - MitraKerja')

@section('content')
<div class="bg-[#E8F0FC] px-5 py-16 sm:px-8">
    <section class="mx-auto max-w-3xl rounded-2xl border border-red-200 bg-white p-6 text-center sm:p-10" role="alert">
        <h1 class="text-2xl font-bold text-[#0B1A30]">Lowongan gagal dimuat</h1>
        <p class="mt-2 text-[#40547A]">Terjadi kendala saat memuat detail lowongan. Silakan coba lagi.</p>
        <a href="{{ route('vacancies.search') }}" class="mt-5 inline-flex rounded-xl bg-[#0055DF] px-5 py-3 font-semibold text-white hover:bg-[#0046B7]">Kembali ke daftar lowongan</a>
    </section>
</div>
@endsection
