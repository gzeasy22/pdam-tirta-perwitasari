@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 900px; margin: 48px auto; padding: 0 20px;">
    <a href="{{ route('berita.pelanggan') }}" style="display: inline-block; margin-bottom: 24px; color: #0369a1; text-decoration: none; font-weight: 700;">&larr; Kembali ke berita</a>

    <article style="background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; overflow: hidden; box-shadow: 0 12px 36px rgba(15, 23, 42, .07);">
        @if($berita->foto)
            <img src="{{ asset('storage/' . $berita->foto) }}" alt="{{ $berita->judul }}" style="display: block; width: 100%; max-height: 480px; object-fit: cover;">
        @endif
        <div style="padding: clamp(24px, 5vw, 48px);">
            <p style="margin: 0 0 12px; color: #64748b; font-size: 14px;">{{ optional($berita->created_at)->format('d M Y') }}</p>
            <h1 style="margin: 0 0 24px; color: #0f172a; font-size: clamp(28px, 4vw, 40px); line-height: 1.2;">{{ $berita->judul }}</h1>
            <div style="color: #334155; line-height: 1.85; white-space: pre-line;">{{ $berita->isi }}</div>
        </div>
    </article>
</div>
@endsection
