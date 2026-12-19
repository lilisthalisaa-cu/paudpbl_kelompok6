@php
    $schoolName = optional($siteProfile)->name ?: 'KB Roudlotul Ilmi';
    $addressText = optional($siteProfile)->address ?: 'Alamat belum tersedia';
    $emailText = optional($siteProfile)->email ?: 'Email belum tersedia';
    $phoneText = optional($siteProfile)->phone ?: 'Telepon belum tersedia';
@endphp

<footer>

    <div class="container footer-grid">

        <div>
            <h3>{{ $schoolName }}</h3>

            <p>
                Membentuk generasi cerdas dan berakhlak mulia
            </p>
        </div>

        <div>
            <h3>Kontak</h3>

            <p>{{ $addressText }}</p>

            <p>Email: {{ $emailText }}</p>

            <p>Telp: {{ $phoneText }}</p>
        </div>

        <div>
            <h3>Informasi</h3>

            <p>Senin - Jumat</p>

            <p>07.00 - 11.00</p>
        </div>

    </div>

    <div class="copyright">
        &copy; {{ date('Y') }} {{ $schoolName }}
    </div>

</footer>