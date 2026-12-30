<?php
declare(strict_types=1);

/**
 * Static demo showcase dataset for PUBLIC visitor pages ONLY.
 *
 * Public pages (index.php, projects.php, project.php, talents.php, talent.php)
 * MUST NOT query real portal business tables (openings, production_houses,
 * talent_profiles, portfolio_media, applications, or private user fields).
 */

/**
 * @return array<int, array<string, mixed>>
 */
function public_showcase_projects(): array
{
    return [
        [
            'id' => 101,
            'title' => 'Lead Cinematographer — Short Sci-Fi Film',
            'company_name' => 'Demo Studio Northstar',
            'category' => 'Cinematography',
            'employment_type' => 'contract',
            'work_mode' => 'on_site',
            'location_city' => 'Chennai',
            'location_country' => 'India',
            'positions_available' => 1,
            'budget_min' => 45000,
            'budget_max' => 75000,
            'currency' => 'INR',
            'description' => "Showcase sample project.\n\nWe are seeking a cinematographer experienced in low-light anamorphic framing for a 15-minute independent sci-fi short filming over four nights.",
            'published_at' => '2026-12-20 10:00:00',
            'closes_at' => '2027-02-15 18:00:00',
        ],
        [
            'id' => 102,
            'title' => 'Supporting Actor — Grounded Family Drama',
            'company_name' => 'Demo FrameCraft Media',
            'category' => 'Acting',
            'employment_type' => 'freelance',
            'work_mode' => 'hybrid',
            'location_city' => 'Bengaluru',
            'location_country' => 'India',
            'positions_available' => 3,
            'budget_min' => 20000,
            'budget_max' => 35000,
            'currency' => 'INR',
            'description' => "Showcase sample project.\n\nExpressive performers with theatre or screen experience wanted for supporting roles in a contemporary drama feature.",
            'published_at' => '2026-12-18 14:00:00',
            'closes_at' => '2027-02-01 18:00:00',
        ],
        [
            'id' => 103,
            'title' => 'Sound Designer & Foley Artist — Digital Series',
            'company_name' => 'Demo Golden Hour Films',
            'category' => 'Sound Design',
            'employment_type' => 'contract',
            'work_mode' => 'remote',
            'location_city' => 'Mumbai',
            'location_country' => 'India',
            'positions_available' => 2,
            'budget_min' => 30000,
            'budget_max' => 55000,
            'currency' => 'INR',
            'description' => "Showcase sample project.\n\nRemote post-production opportunity crafting atmospheric soundscapes, dialogue cleanup, and foley for a six-episode thriller.",
            'published_at' => '2026-12-15 09:30:00',
            'closes_at' => '2027-01-31 18:00:00',
        ],
        [
            'id' => 104,
            'title' => 'Contemporary Dancers — Music Video',
            'company_name' => 'Demo BlueFrame Collective',
            'category' => 'Dance',
            'employment_type' => 'freelance',
            'work_mode' => 'on_site',
            'location_city' => 'Hyderabad',
            'location_country' => 'India',
            'positions_available' => 5,
            'budget_min' => 12000,
            'budget_max' => 18000,
            'currency' => 'INR',
            'description' => "Showcase sample project.\n\nHigh-energy contemporary and freestyle dancers for a two-day studio shoot with choreographed lighting cues.",
            'published_at' => '2026-12-12 11:00:00',
            'closes_at' => '2027-01-25 18:00:00',
        ],
    ];
}

/**
 * @return array<int, array<string, mixed>>
 */
function public_showcase_talents(): array
{
    return [
        [
            'id' => 201,
            'first_name' => 'Sample',
            'last_name' => 'Cinematographer',
            'headline' => 'Director of Photography & Visual Storyteller',
            'bio' => "Showcase sample profile.\n\nSpecializes in moody narrative lighting, handheld choreography, and color-conscious framing for indie cinema and music videos.",
            'category' => 'Cinematography',
            'skills' => ['Anamorphic Lenses', 'Lighting Design', 'DaVinci Resolve', 'Camera Operation'],
            'experience_years' => 6,
            'location_city' => 'Chennai',
            'location_country' => 'India',
            'availability' => 'available',
            'avatar_url' => '',
            'showreel_url' => '',
            'portfolio' => [
                ['media_type' => 'video', 'title' => 'Studio Motion Reel (Sample)', 'description' => 'Sample showcase video.', 'url' => 'assets/video01.mp4', 'thumbnail_url' => ''],
            ],
        ],
        [
            'id' => 202,
            'first_name' => 'Sample',
            'last_name' => 'Actor',
            'headline' => 'Stage & Screen Performer',
            'bio' => "Showcase sample profile.\n\nTrained in contemporary theatre with experience across bilingual short films and independent web dramas.",
            'category' => 'Acting',
            'skills' => ['Screen Acting', 'Theatre', 'Voice Modulation', 'Improvisation'],
            'experience_years' => 4,
            'location_city' => 'Bengaluru',
            'location_country' => 'India',
            'availability' => 'open_to_work',
            'avatar_url' => '',
            'showreel_url' => '',
            'portfolio' => [],
        ],
        [
            'id' => 203,
            'first_name' => 'Sample',
            'last_name' => 'Sound Artist',
            'headline' => 'Sound Designer & Re-Recording Mixer',
            'bio' => "Showcase sample profile.\n\nFocused on foley layering, dialogue clarity, and immersive ambience for narrative films and podcasts.",
            'category' => 'Sound Design',
            'skills' => ['Pro Tools', 'Foley Recording', 'ADR', 'Sound Mixing'],
            'experience_years' => 5,
            'location_city' => 'Mumbai',
            'location_country' => 'India',
            'availability' => 'available',
            'avatar_url' => '',
            'showreel_url' => '',
            'portfolio' => [],
        ],
        [
            'id' => 204,
            'first_name' => 'Sample',
            'last_name' => 'Editor',
            'headline' => 'Offline Editor & Colorist',
            'bio' => "Showcase sample profile.\n\nRhythm-driven editor working on commercials, music videos, and documentary shorts.",
            'category' => 'Editing',
            'skills' => ['Premiere Pro', 'DaVinci Resolve', 'Color Grading', 'Pacing'],
            'experience_years' => 3,
            'location_city' => 'Hyderabad',
            'location_country' => 'India',
            'availability' => 'open_to_work',
            'avatar_url' => '',
            'showreel_url' => '',
            'portfolio' => [],
        ],
    ];
}

/**
 * @return array<string, mixed>|null
 */
function public_showcase_find_project(int $id): ?array
{
    foreach (public_showcase_projects() as $project) {
        if ((int) $project['id'] === $id) {
            return $project;
        }
    }

    return null;
}

/**
 * @return array<string, mixed>|null
 */
function public_showcase_find_talent(int $id): ?array
{
    foreach (public_showcase_talents() as $talent) {
        if ((int) $talent['id'] === $id) {
            return $talent;
        }
    }

    return null;
}
