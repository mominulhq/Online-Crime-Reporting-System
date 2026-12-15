<?php
/**
 * Domain constants shared by forms, queries, charts and the seed generator.
 * Keys are stored in the database; labels are shown in the interface.
 */

const CATEGORIES = [
    'general_crime'   => ['label' => 'General Crime',   'icon' => 'bi-shield-exclamation', 'hint' => 'Theft, robbery, assault, extortion, fraud'],
    'missing_person'  => ['label' => 'Missing Person',  'icon' => 'bi-person-bounding-box', 'hint' => 'A person who is missing or has been found'],
    'missing_vehicle' => ['label' => 'Missing Vehicle', 'icon' => 'bi-car-front',           'hint' => 'Stolen, missing or recovered vehicles'],
    'lost_item'       => ['label' => 'Lost Item',       'icon' => 'bi-bag-x',               'hint' => 'Phones, documents, wallets and other belongings'],
    'cyber_crime'     => ['label' => 'Cyber Crime',     'icon' => 'bi-laptop',              'hint' => 'Online fraud, hacking, harassment on social media'],
    'other'           => ['label' => 'Other',           'icon' => 'bi-three-dots',          'hint' => 'Accidents and anything not listed above'],
];

const STATUSES = [
    'pending'     => ['label' => 'Pending',     'icon' => 'bi-hourglass-split',  'class' => 'status-pending'],
    'in_progress' => ['label' => 'In Progress', 'icon' => 'bi-search',           'class' => 'status-progress'],
    'resolved'    => ['label' => 'Resolved',    'icon' => 'bi-check-circle-fill', 'class' => 'status-resolved'],
    'rejected'    => ['label' => 'Rejected',    'icon' => 'bi-x-circle-fill',    'class' => 'status-rejected'],
];

// The eight administrative divisions of Bangladesh.
const DIVISIONS = ['Barishal', 'Chattogram', 'Dhaka', 'Khulna', 'Mymensingh', 'Rajshahi', 'Rangpur', 'Sylhet'];

const GENDERS = ['male' => 'Male', 'female' => 'Female', 'other' => 'Other'];

const BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

const ROLES = ['admin' => 'Administrator', 'officer' => 'Officer'];
