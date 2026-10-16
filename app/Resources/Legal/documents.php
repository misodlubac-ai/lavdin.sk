<?php

/**
 * Legal Documents Resource Registry: Canonical Whitelist
 *
 * Architectural Role:
 * Defines the canonical whitelist and metadata registry of approved legal documents
 * rendered 1:1 from verified DOCX sources located in ./source into ./rendered HTML.
 *
 * Compliance & Governance:
 * - Governs platform compliance for GDPR / EU Regulation 2016/679, Slovak Data Protection Act (Zákon č. 18/2018 Z. z.)
 * - Documents: Platform Terms of Service ('platform'), B2B Business Terms ('business'),
 *   Booking Terms ('reservations'), Community Guidelines ('community'), Privacy Policy ('privacy'),
 *   Data Processing Agreement ('dpa'), Cookie Policy ('cookies')
 * - Cryptographic Integrity: Each document record contains a 'source_sha256' hash verifying DOCX authenticity
 *
 * Upstream Access Points:
 * - \App\Controllers\Public\LegalController::show() - Resolves requested document slug against whitelist
 * - \App\Controllers\Public\PrivacyController / CookieController
 * - Presentation: app/Views/Public/Legal/ templates render pre-compiled HTML fragments
 *
 * Invariants:
 * - Legal text is rendered from DOCX; do not edit legal wording directly in PHP views.
 * - If source DOCX does not state a version or effective date (e.g. DPA), leave strings empty.
 *
 * @return array<string, array{title: string, url: string, icon: string, version: string, effective: string, source: string, rendered: string, source_sha256: string}>
 */

// UPDATE 1: Canonical whitelist of legal documents. Legal text is rendered 1:1 from the DOCX files in ./source.
// IMPORTANT: Do not edit legal wording in PHP/views. Replace the approved DOCX and regenerate ./rendered instead.
return [
    'platform' => [
        'title' => "Podmienky používania platformy Lavdin",
        'url' => '/legal/platform',
        'icon' => 'file-contract',
        'version' => "1.0",
        'effective' => "31. 8. 2026",
        'source' => __DIR__ . '/source/platform.docx',
        'rendered' => __DIR__ . '/rendered/platform.html',
        'source_sha256' => '5c9aff07ef61eeae7df68ee6a7591746d431f47a1f8fed559df8ff7e5c5aff02',
    ],
    'business' => [
        'title' => "Obchodné podmienky pre firmy Lavdin",
        'url' => '/legal/business',
        'icon' => 'briefcase',
        'version' => "1.0",
        'effective' => "31. 8. 2026",
        'source' => __DIR__ . '/source/business.docx',
        'rendered' => __DIR__ . '/rendered/business.html',
        'source_sha256' => '535b81f64513d77c64abeae541bedf531a3da0baed1f5b92e249818f6b482d77',
    ],
    'reservations' => [
        'title' => "Podmienky rezervácie Lavdin",
        'url' => '/legal/reservations',
        'icon' => 'calendar-check',
        'version' => "1.0",
        'effective' => "31. 8. 2026",
        'source' => __DIR__ . '/source/reservations.docx',
        'rendered' => __DIR__ . '/rendered/reservations.html',
        'source_sha256' => '67c8f492073fe98fa6d96787f94476c98a38d59ed346bed48bc80d57cd637cc3',
    ],
    'community' => [
        'title' => "Pravidlá komunity Lavdin",
        'url' => '/legal/community',
        'icon' => 'users',
        'version' => "1.0",
        'effective' => "31. 8. 2026",
        'source' => __DIR__ . '/source/community.docx',
        'rendered' => __DIR__ . '/rendered/community.html',
        'source_sha256' => '82517b5cc016ba48e8c010a40b09c3ff951a378666d0b387fa09dc5443595cdb',
    ],
    'privacy' => [
        'title' => "Zásady ochrany osobných údajov Lavdin",
        'url' => '/privacy',
        'icon' => 'user-shield',
        'version' => "1.0",
        'effective' => "31. 8. 2026",
        'source' => __DIR__ . '/source/privacy.docx',
        'rendered' => __DIR__ . '/rendered/privacy.html',
        'source_sha256' => 'd459ab535d1b0fea70c5d23d3073346c05968065dc06030d6ce144bac8ab73b9',
    ],
    'dpa' => [
        'title' => "DPA – Zmluva o spracúvaní osobných údajov",
        'url' => '/legal/dpa',
        'icon' => 'shield-alt',
        // Source DOCX does not state a version/effective date; do not invent legal metadata in the UI.
        'version' => '',
        'effective' => '',
        'source' => __DIR__ . '/source/dpa.docx',
        'rendered' => __DIR__ . '/rendered/dpa.html',
        'source_sha256' => '4ca32fef0551ee1026f9f7ba510ec30fbdc8bf274ab8ae6defc560b359f34adc',
    ],
    'cookies' => [
        'title' => "Cookies",
        'url' => '/cookies',
        'icon' => 'cookie-bite',
        'version' => "1.0",
        'effective' => "31. 8. 2026",
        'source' => __DIR__ . '/source/cookies.docx',
        'rendered' => __DIR__ . '/rendered/cookies.html',
        'source_sha256' => 'bf5c21a95019cc9451f58b29093d6212ee11627540d77fcca8bde4a3ecac2c55',
    ],
];
