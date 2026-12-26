<?php

// config/home_content.php
// Editable home page blocks. Each block lists its default media (under public/web-assets), the text fields
// (default = a web string key, or a literal text) and the non-translated fields (default value).
// Text types: 'text' and 'rich' (the default may contain html such as <br> or <span>; text saved in the back office is plain text, a new line becomes a line break).
// 'accent' => true marks a heading whose default is "line one<br><span>line two</span>": a text saved in the back office is plain,
// so its first line stays as typed and the following lines are wrapped in <span> again (the coloured part of the heading).
// 'admin' => false keeps a field out of the back office form: it always shows its default.
// Plain types: 'url' (http(s) URL or a site path such as "business") and 'duration' (mm:ss or hh:mm:ss).

return [

    'max_video_kb' => 102400,
    'max_image_kb' => 5120,
    // The home page event banner background is a large full-screen picture, so it may be bigger than the other images
    'max_banner_background_kb' => 10240,
    'max_logo_kb' => 2048,
    'max_pdf_kb' => 10240,
    'max_news_pdf_kb' => 20480,

    'sections' => [

        'hero' => [
            'menu_key' => 'hero_video',
            'blocks' => [
                'hero' => [
                    'video' => 'clean-energy-flood-mitigation.mp4',
                    'poster' => 'clean-energy-flood-mitigation-poster.jpg',
                    'texts' => [
                        'eyebrow' => ['admin' => false, 'key' => 'home.egat_international_energy_beyond_borders', 'type' => 'text'],
                        'heading' => ['key' => 'home.thailand_s_gateway_to_global', 'type' => 'rich', 'accent' => true],
                        'paragraph' => ['key' => 'home.as_the_international_investment_arm', 'type' => 'rich', 'long' => true],
                        'primary_label' => ['key' => 'home.explore_our_business', 'type' => 'text'],
                        'secondary_label' => ['key' => 'home.discover_egati', 'type' => 'text'],
                        'caption_label' => ['admin' => false, 'text' => 'CLEAN ENERGY / FLOOD MITIGATION', 'type' => 'text'],
                        'caption_title' => ['admin' => false, 'key' => 'home.clean_energy_and_flood_mitigation_2', 'type' => 'text'],
                        'caption_link_label' => ['admin' => false, 'key' => 'home.watch_on_youtube', 'type' => 'text'],
                    ],
                    'plain' => [
                        'primary_url' => ['default' => 'business', 'type' => 'url'],
                        'secondary_url' => ['default' => 'about', 'type' => 'url'],
                        'caption_url' => ['admin' => false, 'default' => 'https://www.youtube.com/watch?v=oBXLjTpzpbY', 'type' => 'url'],
                    ],
                ],
            ],
        ],

        'story' => [
            'menu_key' => 'about_story',
            'blocks' => [
                'story_1' => [
                    'video' => 'about-hydro.mp4',
                    'poster' => 'about-hydro.jpg',
                    'texts' => [
                        'kicker' => ['admin' => false, 'text' => 'INTERNATIONAL ENERGY', 'type' => 'text'],
                        'title' => ['key' => 'about.beyond_borders_new_possibilities', 'type' => 'rich', 'accent' => true],
                        'text' => ['key' => 'about.egat_international_company_limited_conducts', 'type' => 'text', 'long' => true],
                        'cta_label' => ['key' => 'about.discover_egati', 'type' => 'text'],
                        'chapter_label' => ['admin' => false, 'key' => 'about.beyond_borders', 'type' => 'text'],
                    ],
                    'plain' => [
                        'cta_url' => ['default' => 'about', 'type' => 'url'],
                    ],
                ],
                'story_2' => [
                    'video' => 'about-solar.mp4',
                    'poster' => 'about-solar.jpg',
                    'texts' => [
                        'kicker' => ['admin' => false, 'text' => 'ENERGY & OPPORTUNITY', 'type' => 'text'],
                        'title' => ['key' => 'about.different_energies_shared_possibilities', 'type' => 'rich', 'accent' => true],
                        'text' => ['key' => 'about.from_hydropower_to_solar_energy', 'type' => 'text', 'long' => true],
                        'cta_label' => ['key' => 'about.explore_our_business', 'type' => 'text'],
                        'chapter_label' => ['admin' => false, 'key' => 'about.energy_opportunities', 'type' => 'text'],
                    ],
                    'plain' => [
                        'cta_url' => ['default' => 'business', 'type' => 'url'],
                    ],
                ],
                'story_3' => [
                    'video' => 'about-forest.mp4',
                    'poster' => 'about-forest.jpg',
                    'texts' => [
                        'kicker' => ['admin' => false, 'text' => 'GOVERNANCE & RESPONSIBILITY', 'type' => 'text'],
                        'title' => ['key' => 'about.building_trust_growing_together', 'type' => 'rich', 'accent' => true],
                        'text' => ['key' => 'about.corporate_governance_and_social_responsibility', 'type' => 'text', 'long' => true],
                        'cta_label' => ['key' => 'about.corporate_governance', 'type' => 'text'],
                        'chapter_label' => ['admin' => false, 'key' => 'about.responsible_growth', 'type' => 'text'],
                    ],
                    'plain' => [
                        'cta_url' => ['default' => 'about/governance', 'type' => 'url'],
                    ],
                ],
            ],
        ],

        'presentation' => [
            'menu_key' => 'video_presentation',
            'blocks' => [
                'presentation' => [
                    'video' => 'egati-presentation-en.mp4',
                    'poster' => 'presentation-poster.png',
                    'texts' => [
                        'eyebrow' => ['admin' => false, 'text' => 'EGATi’S VIDEO PRESENTATION', 'type' => 'text'],
                        'title' => ['key' => 'presentation.our_story_through_the_lens', 'type' => 'rich', 'accent' => true],
                        'text' => ['key' => 'presentation.get_to_know_egat_international', 'type' => 'text', 'long' => true],
                        'language_note' => ['admin' => false, 'key' => 'presentation.english_audio_english_subtitles', 'type' => 'text'],
                        'button_label' => ['admin' => false, 'key' => 'presentation.watch_presentation', 'type' => 'text'],
                    ],
                    'plain' => [
                        'duration' => ['default' => '03:15', 'type' => 'duration'],
                    ],
                ],
            ],
        ],

        // About the company (admin_menus id 11). Blocks have no media; the defaults are the about.ov_* web strings.
        'about_background' => [
            'route' => 'admin.about.background',
            'menu_group' => 'about_sub',
            'menu_key' => 'about_background',
            'blocks' => [
                'about_bg' => [
                    'texts' => [
                        'paragraph_1' => ['key' => 'about.ov_background_p1', 'type' => 'text', 'long' => true],
                        'paragraph_2' => ['key' => 'about.ov_background_p2', 'type' => 'text', 'long' => true],
                    ],
                ],
            ],
        ],

        'about_journey' => [
            'route' => 'admin.about.journey',
            'menu_group' => 'about_sub',
            'menu_key' => 'about_journey',
            'blocks' => [
                'about_ms1' => ['texts' => [
                    'badge' => ['key' => 'about.ov_ms1_badge', 'type' => 'text'],
                    'date' => ['key' => 'about.ov_ms1_date', 'type' => 'text'],
                    'title' => ['key' => 'about.ov_ms1_title', 'type' => 'text'],
                    'text' => ['key' => 'about.ov_ms1_text', 'type' => 'text', 'long' => true],
                ]],
                'about_ms2' => ['texts' => [
                    'badge' => ['key' => 'about.ov_ms2_badge', 'type' => 'text'],
                    'date' => ['key' => 'about.ov_ms2_date', 'type' => 'text'],
                    'title' => ['key' => 'about.ov_ms2_title', 'type' => 'text'],
                    'text' => ['key' => 'about.ov_ms2_text', 'type' => 'text', 'long' => true],
                ]],
                'about_ms3' => ['texts' => [
                    'badge' => ['key' => 'about.ov_ms3_badge', 'type' => 'text'],
                    'date' => ['key' => 'about.ov_ms3_date', 'type' => 'text'],
                    'title' => ['key' => 'about.ov_ms3_title', 'type' => 'text'],
                    'text' => ['key' => 'about.ov_ms3_text', 'type' => 'text', 'long' => true],
                ]],
            ],
        ],

        'about_purpose' => [
            'route' => 'admin.about.purpose',
            'menu_group' => 'about_sub',
            'menu_key' => 'about_purpose',
            'blocks' => [
                'about_vision' => ['texts' => [
                    'text' => ['key' => 'about.ov_vision_text', 'type' => 'text', 'long' => true],
                ]],
                'about_mission' => ['texts' => [
                    'text' => ['key' => 'about.ov_mission_text', 'type' => 'text', 'long' => true],
                    'tag_1' => ['key' => 'about.ov_mission_tag1', 'type' => 'text'],
                    'tag_2' => ['key' => 'about.ov_mission_tag2', 'type' => 'text'],
                    'tag_3' => ['key' => 'about.ov_mission_tag3', 'type' => 'text'],
                ]],
            ],
        ],

        'about_values' => [
            'route' => 'admin.about.values',
            'menu_group' => 'about_sub',
            'menu_key' => 'about_values',
            'blocks' => [
                'about_value1' => ['texts' => [
                    'name' => ['key' => 'about.ov_value1_name', 'type' => 'text'],
                    'tagline' => ['key' => 'about.ov_value1_tagline', 'type' => 'text'],
                    'text' => ['key' => 'about.ov_value1_text', 'type' => 'text', 'long' => true],
                ]],
                'about_value2' => ['texts' => [
                    'name' => ['key' => 'about.ov_value2_name', 'type' => 'text'],
                    'tagline' => ['key' => 'about.ov_value2_tagline', 'type' => 'text'],
                    'text' => ['key' => 'about.ov_value2_text', 'type' => 'text', 'long' => true],
                ]],
                'about_value3' => ['texts' => [
                    'name' => ['key' => 'about.ov_value3_name', 'type' => 'text'],
                    'tagline' => ['key' => 'about.ov_value3_tagline', 'type' => 'text'],
                    'text' => ['key' => 'about.ov_value3_text', 'type' => 'text', 'long' => true],
                ]],
                'about_value4' => ['texts' => [
                    'name' => ['key' => 'about.ov_value4_name', 'type' => 'text'],
                    'tagline' => ['key' => 'about.ov_value4_tagline', 'type' => 'text'],
                    'text' => ['key' => 'about.ov_value4_text', 'type' => 'text', 'long' => true],
                ]],
                'about_value5' => ['texts' => [
                    'name' => ['key' => 'about.ov_value5_name', 'type' => 'text'],
                    'tagline' => ['key' => 'about.ov_value5_tagline', 'type' => 'text'],
                    'text' => ['key' => 'about.ov_value5_text', 'type' => 'text', 'long' => true],
                ]],
            ],
        ],

        // Contact page (admin_menus id 9): company, address, phone and map link
        'contact_info' => [
            'route' => 'admin.contact.info',
            'menu_group' => 'contact_sub',
            'menu_key' => 'contact_info',
            'blocks' => [
                'contact' => [
                    'texts' => [
                        'company' => ['key' => 'contact.company', 'type' => 'text'],
                        'address' => ['key' => 'contact.address', 'type' => 'rich', 'long' => true],
                        'find_short' => ['key' => 'contact.find_short', 'type' => 'text'],
                        'find_sub' => ['key' => 'contact.find_sub', 'type' => 'text'],
                        'complaint_title' => ['key' => 'contact.complaint_title', 'type' => 'text'],
                        'complaint_text' => ['key' => 'contact.complaint_text', 'type' => 'text', 'long' => true],
                    ],
                    'plain' => [
                        'phone' => ['default' => '02-436-6905', 'type' => 'phone'],
                        'maps_url' => ['default' => 'https://www.google.com/maps/search/?api=1&query=EGAT+International+Bang+Kruai', 'type' => 'url'],
                        'complaint_email' => ['default' => 'whistleblowing@egati.co.th', 'type' => 'email'],
                    ],
                ],
            ],
        ],

        // Governance policy page (admin_menus id 11)
        'about_governance' => [
            'route' => 'admin.about.governance',
            'menu_group' => 'about_sub',
            'menu_key' => 'about_governance',
            'blocks' => [
                'gov_intro' => ['texts' => [
                    'intro' => ['key' => 'about.gov_intro', 'type' => 'text', 'long' => true],
                    'repeal' => ['key' => 'about.gov_repeal', 'type' => 'text', 'long' => true],
                    'policy_lead' => ['key' => 'about.gov_policy_lead', 'type' => 'text', 'long' => true],
                ]],
                'gov_principles' => ['texts' => [
                    'principle_1' => ['key' => 'about.gov_principle_1', 'type' => 'text'],
                    'principle_2' => ['key' => 'about.gov_principle_2', 'type' => 'text'],
                    'principle_3' => ['key' => 'about.gov_principle_3', 'type' => 'text'],
                    'principle_4' => ['key' => 'about.gov_principle_4', 'type' => 'text'],
                    'principle_5' => ['key' => 'about.gov_principle_5', 'type' => 'text'],
                    'principle_6' => ['key' => 'about.gov_principle_6', 'type' => 'text'],
                ]],
                'gov_policies' => ['texts' => [
                    'policy_1' => ['key' => 'about.gov_policy_1', 'type' => 'text', 'long' => true],
                    'policy_2' => ['key' => 'about.gov_policy_2', 'type' => 'text', 'long' => true],
                    'policy_3' => ['key' => 'about.gov_policy_3', 'type' => 'text', 'long' => true],
                    'policy_4' => ['key' => 'about.gov_policy_4', 'type' => 'text', 'long' => true],
                    'policy_5' => ['key' => 'about.gov_policy_5', 'type' => 'text', 'long' => true],
                    'policy_6' => ['key' => 'about.gov_policy_6', 'type' => 'text', 'long' => true],
                    'policy_7' => ['key' => 'about.gov_policy_7', 'type' => 'text', 'long' => true],
                    'policy_8' => ['key' => 'about.gov_policy_8', 'type' => 'text', 'long' => true],
                    'policy_9' => ['key' => 'about.gov_policy_9', 'type' => 'text', 'long' => true],
                ]],
            ],
        ],

        // Social, community and environmental responsibility page (admin_menus id 11)
        'about_csr' => [
            'route' => 'admin.about.csr',
            'menu_group' => 'about_sub',
            'menu_key' => 'about_csr',
            'blocks' => [
                'csr_intro' => ['texts' => ['intro' => ['key' => 'about.csr_intro', 'type' => 'text', 'long' => true]]],
                'csr_social' => ['texts' => [
                    'social_1' => ['key' => 'about.csr_social_1', 'type' => 'text', 'long' => true],
                    'social_2' => ['key' => 'about.csr_social_2', 'type' => 'text', 'long' => true],
                    'social_3' => ['key' => 'about.csr_social_3', 'type' => 'text', 'long' => true],
                ]],
                'csr_environment' => ['texts' => ['environment' => ['key' => 'about.csr_environment', 'type' => 'text', 'long' => true]]],
                'csr_closing' => ['texts' => ['closing' => ['key' => 'about.csr_closing', 'type' => 'text', 'long' => true]]],
                'csr_photo1' => ['poster' => 'responsibility/csr-scholarship-2025.jpg', 'texts' => [
                    'caption' => ['key' => 'about.csr_caption', 'type' => 'text'],
                    'alt' => ['key' => 'about.csr_alt_1', 'type' => 'text'],
                ]],
                'csr_photo2' => ['poster' => 'responsibility/csr-crab-release-01.jpg', 'texts' => ['alt' => ['key' => 'about.csr_alt_2', 'type' => 'text']]],
                'csr_photo3' => ['poster' => 'responsibility/csr-crab-release-02.jpg', 'texts' => ['alt' => ['key' => 'about.csr_alt_3', 'type' => 'text']]],
            ],
        ],

        // Home page careers banner: only a switch, its texts come from the web strings (admin_menus id 2)
        'careers_banner' => [
            'menu_key' => 'careers_banner',
            'blocks' => [
                'careers_banner' => [
                    'texts' => [],
                    'plain' => [
                        'show' => ['default' => '1', 'type' => 'toggle'],
                    ],
                ],
            ],
        ],

        // Cookie consent banner (admin_menus id 5, Settings)
        'cookie_consent' => [
            'route' => 'admin.settings.cookie',
            'menu_group' => 'set_sub',
            'menu_key' => 'cookie_consent',
            'blocks' => [
                'cookie' => [
                    'texts' => [
                        'message' => ['key' => 'cookie.message', 'type' => 'text', 'long' => true],
                        'accept' => ['key' => 'cookie.accept', 'type' => 'text'],
                        'reject' => ['key' => 'cookie.reject', 'type' => 'text'],
                        'policy_label' => ['key' => 'cookie.policy_label', 'type' => 'text'],
                    ],
                    'plain' => [
                        'enabled' => ['default' => '1', 'type' => 'toggle'],
                    ],
                ],
            ],
        ],

        // Privacy terms page (PDPA), shown at /{locale}/pdpa-term and linked from the cookie bar (admin_menus id 5, Settings)
        'pdpa' => [
            'route' => 'admin.settings.pdpa',
            'menu_group' => 'set_sub',
            'menu_key' => 'pdpa_term',
            'blocks' => [
                'pdpa' => [
                    'texts' => [
                        'page_title' => ['key' => 'pdpa.title', 'type' => 'text'],
                        's1_title' => ['key' => 'pdpa.s1_title', 'type' => 'text', 'toggle' => 'show_s1'],
                        's1_text' => ['key' => 'pdpa.s1_text', 'type' => 'text', 'long' => true, 'rows' => 8, 'max' => 4000],
                        's2_title' => ['key' => 'pdpa.s2_title', 'type' => 'text', 'toggle' => 'show_s2'],
                        's2_text' => ['key' => 'pdpa.s2_text', 'type' => 'text', 'long' => true, 'rows' => 8, 'max' => 4000],
                        's3_title' => ['key' => 'pdpa.s3_title', 'type' => 'text', 'toggle' => 'show_s3'],
                        's3_text' => ['key' => 'pdpa.s3_text', 'type' => 'text', 'long' => true, 'rows' => 8, 'max' => 4000],
                        's4_title' => ['key' => 'pdpa.s4_title', 'type' => 'text', 'toggle' => 'show_s4'],
                        's4_text' => ['key' => 'pdpa.s4_text', 'type' => 'text', 'long' => true, 'rows' => 8, 'max' => 4000],
                        's5_title' => ['key' => 'pdpa.s5_title', 'type' => 'text', 'toggle' => 'show_s5'],
                        's5_text' => ['key' => 'pdpa.s5_text', 'type' => 'text', 'long' => true, 'rows' => 8, 'max' => 4000],
                        's6_title' => ['key' => 'pdpa.s6_title', 'type' => 'text', 'toggle' => 'show_s6'],
                        's6_text' => ['key' => 'pdpa.s6_text', 'type' => 'text', 'long' => true, 'rows' => 8, 'max' => 4000],
                        's7_title' => ['key' => 'pdpa.s7_title', 'type' => 'text', 'toggle' => 'show_s7'],
                        's7_text' => ['key' => 'pdpa.s7_text', 'type' => 'text', 'long' => true, 'rows' => 8, 'max' => 4000],
                        's8_title' => ['key' => 'pdpa.s8_title', 'type' => 'text', 'toggle' => 'show_s8'],
                        's8_text' => ['key' => 'pdpa.s8_text', 'type' => 'text', 'long' => true, 'rows' => 8, 'max' => 4000],
                    ],
                    // One switch per section: a section that is switched off is left out of the page and of its contents list
                    'plain' => [
                        'show_s1' => ['default' => '1', 'type' => 'toggle'],
                        'show_s2' => ['default' => '1', 'type' => 'toggle'],
                        'show_s3' => ['default' => '1', 'type' => 'toggle'],
                        'show_s4' => ['default' => '1', 'type' => 'toggle'],
                        'show_s5' => ['default' => '1', 'type' => 'toggle'],
                        'show_s6' => ['default' => '1', 'type' => 'toggle'],
                        'show_s7' => ['default' => '1', 'type' => 'toggle'],
                        'show_s8' => ['default' => '1', 'type' => 'toggle'],
                    ],
                ],
            ],
        ],

        // SEO (admin_menus id 5, Settings): site-wide defaults and the title / description of each fixed page
        'seo' => [
            'route' => 'admin.settings.seo',
            'menu_group' => 'set_sub',
            'menu_key' => 'seo_setting',
            'blocks' => [
                'seo' => [
                    'poster' => 'egati-video-poster.jpg',
                    'texts' => [
                        'site_name' => ['key' => 'site.title', 'type' => 'text', 'max' => 80],
                        'description' => ['key' => 'site.description', 'type' => 'text', 'long' => true, 'max' => 300],
                    ],
                    'plain' => [
                        'indexing' => ['default' => '1', 'type' => 'toggle'],
                        'google_verification' => ['default' => '', 'type' => 'code'],
                    ],
                ],
                'seo_page_home' => ['texts' => [
                    'meta_title' => ['text' => '', 'type' => 'text', 'max' => 70, 'placeholder_from' => ['seo', 'site_name']],
                    'meta_description' => ['text' => '', 'type' => 'text', 'long' => true, 'max' => 300, 'placeholder_from' => ['seo', 'description']],
                ]],
                'seo_page_about' => ['texts' => [
                    'meta_title' => ['text' => '', 'type' => 'text', 'max' => 70, 'placeholder_key' => 'about.about_egati_2', 'placeholder_site' => true],
                    'meta_description' => ['text' => '', 'type' => 'text', 'long' => true, 'max' => 300, 'placeholder_from' => ['seo', 'description']],
                ]],
                'seo_page_governance' => ['texts' => [
                    'meta_title' => ['text' => '', 'type' => 'text', 'max' => 70, 'placeholder_key' => 'about.gov_title', 'placeholder_site' => true],
                    'meta_description' => ['text' => '', 'type' => 'text', 'long' => true, 'max' => 300, 'placeholder_from' => ['seo', 'description']],
                ]],
                'seo_page_csr' => ['texts' => [
                    'meta_title' => ['text' => '', 'type' => 'text', 'max' => 70, 'placeholder_key' => 'about.csr_title', 'placeholder_site' => true],
                    'meta_description' => ['text' => '', 'type' => 'text', 'long' => true, 'max' => 300, 'placeholder_from' => ['seo', 'description']],
                ]],
                'seo_page_board' => ['texts' => [
                    'meta_title' => ['text' => '', 'type' => 'text', 'max' => 70, 'placeholder_key' => 'about.page_board', 'placeholder_site' => true],
                    'meta_description' => ['text' => '', 'type' => 'text', 'long' => true, 'max' => 300, 'placeholder_from' => ['seo', 'description']],
                ]],
                'seo_page_management' => ['texts' => [
                    'meta_title' => ['text' => '', 'type' => 'text', 'max' => 70, 'placeholder_key' => 'about.page_management', 'placeholder_site' => true],
                    'meta_description' => ['text' => '', 'type' => 'text', 'long' => true, 'max' => 300, 'placeholder_from' => ['seo', 'description']],
                ]],
                'seo_page_structure' => ['texts' => [
                    'meta_title' => ['text' => '', 'type' => 'text', 'max' => 70, 'placeholder_key' => 'about.page_structure', 'placeholder_site' => true],
                    'meta_description' => ['text' => '', 'type' => 'text', 'long' => true, 'max' => 300, 'placeholder_from' => ['seo', 'description']],
                ]],
                'seo_page_business' => ['texts' => [
                    'meta_title' => ['text' => '', 'type' => 'text', 'max' => 70, 'placeholder_key' => 'business.title', 'placeholder_site' => true],
                    'meta_description' => ['text' => '', 'type' => 'text', 'long' => true, 'max' => 300, 'placeholder_from' => ['seo', 'description']],
                ]],
                'seo_page_news' => ['texts' => [
                    'meta_title' => ['text' => '', 'type' => 'text', 'max' => 70, 'placeholder_key' => 'news.newsroom', 'placeholder_site' => true],
                    'meta_description' => ['text' => '', 'type' => 'text', 'long' => true, 'max' => 300, 'placeholder_from' => ['seo', 'description']],
                ]],
                'seo_page_videos' => ['texts' => [
                    'meta_title' => ['text' => '', 'type' => 'text', 'max' => 70, 'placeholder_key' => 'news.corporate_video', 'placeholder_site' => true],
                    'meta_description' => ['text' => '', 'type' => 'text', 'long' => true, 'max' => 300, 'placeholder_from' => ['seo', 'description']],
                ]],
                'seo_page_procurement' => ['texts' => [
                    'meta_title' => ['text' => '', 'type' => 'text', 'max' => 70, 'placeholder_key' => 'proc.procurement', 'placeholder_site' => true],
                    'meta_description' => ['text' => '', 'type' => 'text', 'long' => true, 'max' => 300, 'placeholder_from' => ['seo', 'description']],
                ]],
                'seo_page_documents' => ['texts' => [
                    'meta_title' => ['text' => '', 'type' => 'text', 'max' => 70, 'placeholder_key' => 'documents.publications', 'placeholder_site' => true],
                    'meta_description' => ['text' => '', 'type' => 'text', 'long' => true, 'max' => 300, 'placeholder_from' => ['seo', 'description']],
                ]],
                'seo_page_careers' => ['texts' => [
                    'meta_title' => ['text' => '', 'type' => 'text', 'max' => 70, 'placeholder_key' => 'nav.careers', 'placeholder_site' => true],
                    'meta_description' => ['text' => '', 'type' => 'text', 'long' => true, 'max' => 300, 'placeholder_from' => ['seo', 'description']],
                ]],
                'seo_page_contact' => ['texts' => [
                    'meta_title' => ['text' => '', 'type' => 'text', 'max' => 70, 'placeholder_key' => 'contact.title', 'placeholder_site' => true],
                    'meta_description' => ['text' => '', 'type' => 'text', 'long' => true, 'max' => 300, 'placeholder_from' => ['seo', 'description']],
                ]],
            ],
        ],
    ],

];
