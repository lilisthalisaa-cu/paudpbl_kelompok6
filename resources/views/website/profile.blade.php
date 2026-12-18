@extends('website.layouts.app')

@section('title', 'Profil Sekolah')

@section('content')

<section class="profile-hero">

    <div class="overlay"></div>

    <div class="container hero-center">

        <h1>
            Profil Sekolah
        </h1>

        <div class="breadcrumb">

            <a
                href="/"
                class="crumb crumb-home"
            >
                Beranda
            </a>

            <a
                href="/profile"
                class="crumb crumb-active"
            >
                Profil Sekolah
            </a>

        </div>

    </div>

</section>

<section class="profile-section container">

    <div class="profile-card">

        <div class="section-heading">

            <span class="heading-badge"></span>

            <div>

                <h2>
                    {{ $profile?->title ?? 'Profil Sekolah' }}
                </h2>

                <div class="heading-line"></div>

            </div>

        </div>

        <div class="profile-description">

            <p>
                {{ $profile?->description ?? 'Data profil sekolah belum tersedia saat ini.' }}
            </p>

        </div>

    </div>

</section>

@endsection