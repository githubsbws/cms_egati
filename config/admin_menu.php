<?php

// config/admin_menu.php
// เก็บ icon/route ของเมนูหลังบ้าน (static, ไม่เปลี่ยนบ่อย)
// `id` must match admin_menus.id (the DB decides active/inactive and the order).
// `key` is looked up in lang/{th,en}/admin/menuleft.php to get the label.
// id 3,4 เอาออกไมได้ใช้

return [

    [
        'id' => 1,
        'key' => 'home',
        'icon' => 'bi-house-door',
        'route' => '/admin',
    ],

    [
        'id' => 2,
        'code' => 'M05',
        'key' => 'content',
        'icon' => 'bi-file-text',
        'route' => null,
        'children' => [
            // In the order of the home page: event banner, video, careers banner, video presentation, related agencies
            ['key' => 'event_banner', 'code' => 'M05-01', 'route' => 'admin.content.event_banner.edit', 'active' => ['admin.content.event_banner.*']],
            ['key' => 'hero_video', 'code' => 'M05-02', 'route' => 'admin.content.hero.edit', 'active' => ['admin.content.hero.*']],
            ['key' => 'careers_banner', 'code' => 'M05-03', 'route' => 'admin.content.careers_banner.edit', 'active' => ['admin.content.careers_banner.*']],
            ['key' => 'video_presentation', 'code' => 'M05-04', 'route' => 'admin.content.presentation.edit', 'active' => ['admin.content.presentation.*']],
            ['key' => 'related_agencies', 'code' => 'M05-05', 'route' => 'admin.content.agencies.index', 'active' => ['admin.content.agencies.*']],
            // Hidden for now (kept so it can be switched back on): the about story slides are no longer on the home page
            // ['key' => 'about_story', 'code' => 'M05-06', 'route' => 'admin.content.story.edit', 'active' => ['admin.content.story.*']],
        ],
    ],

    [
        'id' => 5,
        'code' => 'M01',
        'key' => 'settings',
        'icon' => 'bi-gear',
        'route' => null,
        'children' => [
            ['key' => 'language', 'code' => 'M01-01', 'route' => 'admin.settings.language.index', 'active' => ['admin.settings.language.*']],
            ['key' => 'cookie_consent', 'code' => 'M01-02', 'route' => 'admin.settings.cookie.edit', 'active' => ['admin.settings.cookie.*']],
            ['key' => 'seo_setting', 'code' => 'M01-03', 'route' => 'admin.settings.seo.edit', 'active' => ['admin.settings.seo.*']],
            ['key' => 'pdpa_term', 'code' => 'M01-04', 'route' => 'admin.settings.pdpa.edit', 'active' => ['admin.settings.pdpa.*']],
        ],
    ],

    [
        'id' => 6,
        'code' => 'M13',
        'key' => 'audit_log',
        'icon' => 'bi-clock-history',
        'route' => 'admin.audit.index',
    ],

    [
        'id' => 7,
        'code' => 'M07',
        'key' => 'procurement',
        'icon' => 'bi-briefcase',
        'route' => null,
        'children' => [
            ['key' => 'procurement_plan', 'code' => 'M07-01', 'route' => 'admin.procurement.plan.index', 'active' => ['admin.procurement.plan.*']],
            ['key' => 'procurement_price', 'code' => 'M07-02', 'route' => 'admin.procurement.price.index', 'active' => ['admin.procurement.price.*']],
            ['key' => 'procurement_notice', 'code' => 'M07-03', 'route' => 'admin.procurement.notice.index', 'active' => ['admin.procurement.notice.*']],
            ['key' => 'procurement_winner_in', 'code' => 'M07-04', 'route' => 'admin.procurement.winner_in.index', 'active' => ['admin.procurement.winner_in.*']],
            // 'always': open to every group member, with or without the permission of this main menu (they only see the records they created)
            ['key' => 'procurement_winner_out', 'code' => 'M07-05', 'route' => 'admin.procurement.winner_out.index', 'active' => ['admin.procurement.winner_out.*'], 'always' => true],
            ['key' => 'procurement_agency', 'code' => 'M07-06', 'route' => 'admin.procurement.agency.index', 'active' => ['admin.procurement.agency.*']],
            ['key' => 'procurement_work_type', 'code' => 'M07-07', 'route' => 'admin.procurement.work_type.index', 'active' => ['admin.procurement.work_type.*']],
            ['key' => 'procurement_method', 'code' => 'M07-08', 'route' => 'admin.procurement.method.index', 'active' => ['admin.procurement.method.*']],
        ],
    ],

    [
        'id' => 8,
        'code' => 'M08',
        'key' => 'news',
        'icon' => 'bi-newspaper',
        'route' => null,
        'children' => [
            // 'active' lists every route name that should highlight the item (create/edit pages too)
            ['key' => 'news_list', 'code' => 'M08-01', 'route' => 'admin.news.index', 'active' => ['admin.news.index', 'admin.news.create', 'admin.news.edit', 'admin.news.preview']],
            ['key' => 'news_category', 'code' => 'M08-02', 'route' => 'admin.news.category.index', 'active' => ['admin.news.category.*']],
        ],
    ],

    // Whoever has this menu is a news approver: they publish news, send it back, and see the queue of news waiting for approval
    [
        'id' => 16,
        'code' => 'M09',
        'key' => 'news_approval',
        'icon' => 'bi-check2-square',
        'route' => 'admin.news.approvals.index',
    ],

    [
        'id' => 9,
        'code' => 'M04',
        'key' => 'contact_us',
        'icon' => 'bi-send',
        'route' => null,
        'children' => [
            ['key' => 'contact_info', 'code' => 'M04-01', 'route' => 'admin.contact.info.edit', 'active' => ['admin.contact.info.*']],
        ],
    ],

    [
        'id' => 10,
        'code' => 'M12',
        'key' => 'permission',
        'icon' => 'bi-shield-lock',
        'route' => 'null',
        'children' => [
            ['key' => 'admin_group', 'code' => 'M12-01', 'route' => 'admin.permission.group'],
            ['key' => 'admin_list', 'code' => 'M12-02', 'route' => 'admin.permission.user'],
        ],
    ],

    [
        'id' => 11,
        'code' => 'M02',
        'key' => 'about_us',
        'icon' => 'bi-info-circle',
        'route' => null,
        'children' => [
            ['key' => 'about_background', 'code' => 'M02-01', 'route' => 'admin.about.background.edit', 'active' => ['admin.about.background.*']],
            ['key' => 'about_journey', 'code' => 'M02-02', 'route' => 'admin.about.journey.edit', 'active' => ['admin.about.journey.*']],
            ['key' => 'about_purpose', 'code' => 'M02-03', 'route' => 'admin.about.purpose.edit', 'active' => ['admin.about.purpose.*']],
            ['key' => 'about_values', 'code' => 'M02-04', 'route' => 'admin.about.values.edit', 'active' => ['admin.about.values.*']],
            ['key' => 'about_governance', 'code' => 'M02-05', 'route' => 'admin.about.governance.edit', 'active' => ['admin.about.governance.*']],
            ['key' => 'about_csr', 'code' => 'M02-06', 'route' => 'admin.about.csr.edit', 'active' => ['admin.about.csr.*']],
        ],
    ],

    [
        'id' => 12,
        'code' => 'M03',
        'key' => 'business',
        'icon' => 'bi-graph-up',
        'route' => 'admin.business.index',
    ],

    [
        'id' => 13,
        'code' => 'M10',
        'key' => 'document',
        'icon' => 'bi-file-earmark-arrow-up',
        'route' => null,
        'children' => [
            ['key' => 'document_credit', 'code' => 'M10-01', 'route' => 'admin.documents.credit.index', 'active' => ['admin.documents.credit.*']],
            ['key' => 'document_finance', 'code' => 'M10-02', 'route' => 'admin.documents.finance.index', 'active' => ['admin.documents.finance.*']],
            ['key' => 'document_annual', 'code' => 'M10-03', 'route' => 'admin.documents.annual.index', 'active' => ['admin.documents.annual.*']],
            ['key' => 'document_agency', 'code' => 'M10-04', 'route' => 'admin.documents.agencies.index', 'active' => ['admin.documents.agencies.*']],
        ],
    ],

    [
        'id' => 14,
        'code' => 'M11',
        'key' => 'work_us',
        'icon' => 'bi-person-arms-up',
        'route' => null,
        'children' => [
            ['key' => 'career_jobs', 'code' => 'M11-01', 'route' => 'admin.careers.jobs.index', 'active' => ['admin.careers.jobs.*', 'admin.careers.documents.*']],
            // Hidden for now (kept so it can be switched back on): the job types menu
            // ['key' => 'career_categories', 'code' => 'M11-02', 'route' => 'admin.careers.categories.index', 'active' => ['admin.careers.categories.*']],
        ],
    ],

    [
        'id' => 15,
        'code' => 'M06',
        'key' => 'organization',
        'icon' => 'bi-building',
        'route' => null,
        'children' => [
            ['key' => 'management_team', 'code' => 'M06-01', 'route' => 'admin.organization.management.index', 'active' => ['admin.organization.management.*']],
            ['key' => 'director_board', 'code' => 'M06-02', 'route' => 'admin.organization.board.index', 'active' => ['admin.organization.board.*']],
            ['key' => 'orgchart', 'code' => 'M06-03', 'route' => 'admin.organization.chart.index', 'active' => ['admin.organization.chart.*']],
        ],
    ],

];
