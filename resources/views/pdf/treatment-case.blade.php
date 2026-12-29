<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #202a35; font-size: 11pt; line-height: 1.5; }
        header { border-bottom: 2px solid #28734e; padding-bottom: 14px; margin-bottom: 24px; }
        h1 { color: #1d5b3e; font-size: 22pt; }
        h2 { color: #1d5b3e; font-size: 14pt; margin-top: 24px; }
        .muted { color: #617080; font-size: 9pt; }
        .doctor { margin-bottom: 10px; }
        .image { max-width: 46%; max-height: 240px; margin: 8px; }
        footer { position: fixed; bottom: -28px; left: 0; right: 0; text-align: center; color: #617080; font-size: 8pt; }
        .page-number:after { content: counter(page); }
    </style>
</head>
<body>
    <header>
        <div><strong>B-MAKAM Welfare Foundation</strong></div>
        <h1>{{ $case->title }}</h1>
        <div class="muted">Case {{ $case->case_code }}@if($case->treatment_start_date) · {{ $case->treatment_start_date->format('F Y') }}@endif</div>
    </header>

    <h2>Patient</h2>
    <p>
        @if($case->public_name_approved && $case->public_display_name && $case->public_identity_type->value !== 'anonymous')
            {{ $case->public_display_name }}
        @else
            Anonymous patient
        @endif
        @if($case->publish_patient_age && ($case->patient?->age || $case->patient?->date_of_birth))
            · Age {{ $case->patient->age ?? $case->patient->date_of_birth->age }}
        @endif
        @if($case->publish_patient_gender && $case->patient?->gender)
            · {{ ucfirst($case->patient->gender) }}
        @endif
    </p>

    @if($case->doctors->isNotEmpty())
        <h2>Treatment team</h2>
        @foreach($case->doctors as $doctor)
            <div class="doctor">
                <strong>{{ $doctor->full_name }}</strong>
                @if($doctor->qualifications) · {{ $doctor->qualifications }}@endif
                @if($doctor->specialty) · {{ $doctor->specialty }}@endif
                @if($doctor->designation)<br>{{ $doctor->designation }}@endif
                @if($doctor->public_contact_approved && $doctor->official_phone)<br>{{ $doctor->official_phone }}@endif
                @if($doctor->public_contact_approved && $doctor->chamber_address)<br>{{ $doctor->chamber_address }}@endif
            </div>
        @endforeach
    @endif

    @foreach([
        'Case description' => $case->description,
        'Diagnosis' => $case->diagnosis,
        'Treatment details' => $case->treatment_details,
        'Procedures performed' => $case->procedures_performed,
        'Outcome' => $case->treatment_outcome,
    ] as $heading => $content)
        @if(filled($content))
            <h2>{{ $heading }}</h2>
            <div>{!! preg_replace('/<(\/?)(p|br|h2|h3|strong|em|ul|ol|li|blockquote|u|s)(?:\s[^>]*)?>/i', '<$1$2>', strip_tags($content, '<p><br><h2><h3><strong><em><ul><ol><li><blockquote><u><s>')) !!}</div>
        @endif
    @endforeach

    @foreach($case->images as $image)
        @php
            $imagePath = \Illuminate\Support\Facades\Storage::disk('local')->path($image->file_path);
            $mime = \Illuminate\Support\Facades\Storage::disk('local')->mimeType($image->file_path);
        @endphp
        @if(\Illuminate\Support\Facades\Storage::disk('local')->exists($image->file_path) && in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true))
            <div>
                <img class="image" src="data:{{ $mime }};base64,{{ base64_encode(file_get_contents($imagePath)) }}" alt="">
                @if($image->caption)<div class="muted">{{ $image->caption }}</div>@endif
            </div>
        @endif
    @endforeach

    <footer>B-MAKAM Welfare Foundation · Page <span class="page-number"></span></footer>
</body>
</html>
