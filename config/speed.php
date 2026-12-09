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

    // Speed Selangor processing target (days). Applications older than this
    // (since submission) and not yet decided are "Melebihi 14 Hari" (overdue).
    'target_days' => (int) env('SPEED_TARGET_DAYS', 14),

    // Prefix for the file number (No. Fail) given on submit, e.g. MPKS/0001
    'reference_prefix' => 'MPKS',

    // Committee meeting that decides applications after verification
    'meeting' => [
        'department' => env('SPEED_MEETING_DEPARTMENT', 'Jabatan Perancang Bandar'),
        'title_example' => 'Mesyuarat Jawatankuasa OSC Bil. 1/' . date('Y'),
    ],

    // Pegawai Bertanggungjawab that the officer can appoint (dropdown, max 3).
    // They are not system users: choosing a name fills in the position and department.
    'pegawai' => [
        ['name' => 'Encik Hafiz bin Omar', 'position' => 'Penolong Pegawai Perancang Bandar', 'department' => 'Jabatan Perancang Bandar'],
        ['name' => 'Puan Norazlina binti Ahmad', 'position' => 'Pegawai Perancang Bandar', 'department' => 'Jabatan Perancang Bandar'],
        ['name' => 'Encik Kumaran a/l Rajan', 'position' => 'Penolong Pegawai Perancang Bandar', 'department' => 'Jabatan Perancang Bandar'],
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