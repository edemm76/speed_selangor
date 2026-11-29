<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Speed Selangor Management System (SSMS) settings
    |--------------------------------------------------------------------------
    */

    // System name shown in the navbar, page titles and PDF reports
    'name' => 'Speed Selangor',
    'full_name' => 'Sistem Pengurusan Speed Selangor',
    'council' => env('SPEED_COUNCIL', 'Majlis Perbandaran Kuala Selangor'),

    // Prefix for generated reference numbers, e.g. SS-2026-0001
    'reference_prefix' => 'SS',

    // Committee meeting that decides applications after verification
    'meeting' => [
        'department' => env('SPEED_MEETING_DEPARTMENT', 'Jabatan Perancang Bandar'),
        'title_example' => 'Mesyuarat Jawatankuasa OSC Bil. 1/' . date('Y'),
        'officer_position_example' => 'Penolong Pegawai Perancang Bandar',
    ],

    // Site location must be inside Selangor (checked on submit)
    'location' => [
        'lat' => [2.5, 3.9],
        'lng' => [100.7, 102.0],
        'center' => [3.3405, 101.2504], // Kuala Selangor
    ],

    // Uploaded documents
    // 'local' = storage/app/private: files are NOT public, they are only
    // shown through the system after checking who is logged in.
    'upload' => [
        'disk' => 'local',
        'max_kb' => 10240, // 10 MB per file
        'mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
    ],

];