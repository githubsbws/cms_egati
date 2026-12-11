@php
    $type = $record->type;
    $docs = $record->attachments->filter(fn($a) => $a->url);
    // Groups of the type in order; the newest file of a group comes first (the relation is ordered by id, newest first)
    $groups = collect(\App\Models\ProcurementRecord::ATTACHMENT_KINDS[$type])->map(
        fn($kind) => ['kind' => $kind, 'files' => $docs->where('kind', $kind)->values()],
    );

    $priceMethodLabel = match ($record->method?->labelFor('th')) {
        'คัดเลือก' => app()->isLocale('en') ? 'Competitive Method' : 'แข่งขัน',

        'เฉพาะเจาะจง' => app()->isLocale('en') ? 'Specific Method' : 'เฉพาะเจาะจง',

        default => null,
    };
    $rows = match ($type) {
        'plan' => [['proc.field_budget', $amountText]],
        'price' => [
            ['proc.field_method', $priceMethodLabel],
            [
                'proc.field_price_date',
                $record->published_on ? \App\Helpers\WebDate::plain($record->published_on) : null,
            ],
        ],
        'notice' => [
            ['proc.field_work_type', $record->workType?->labelFor(app()->getLocale())],
            ['proc.field_method', $record->method?->labelFor(app()->getLocale())],
            [
                'proc.field_notice_date',
                $record->published_on ? \App\Helpers\WebDate::plain($record->published_on) : null,
            ],
        ],
        default => [
            ['proc.field_vendor', $record->vendor?->name],
            ['proc.field_method', $record->method?->labelFor(app()->getLocale())],
            ['proc.field_amount', $amountText],
            ['proc.field_date', $record->published_on ? \App\Helpers\WebDate::plain($record->published_on) : null],
            [$type === 'winner_in' ? 'proc.field_reference_in' : 'proc.field_reference_out', $record->reference_no],
            ['proc.field_reason', $record->reason],
        ],
    };
@endphp
<dialog class="proc-detail-dialog" data-proc-category="{{ \Illuminate\Support\Str::camel($type) }}"
    id="proc-detail-{{ $record->id }}" aria-labelledby="proc-detail-{{ $record->id }}-title">
    <div class="proc-dialog-top">
        @unless (in_array($cat($type), ['winnerIn', 'winnerOut'], true))
            <span
                class="proc-type-tag proc-type-{{ \Illuminate\Support\Str::camel($type) }}">{{ __web("proc.cat_{$type}_name") }}</span>
        @endunless
        <button type="button" class="proc-dialog-close" data-proc-close
            aria-label="{{ __web('proc.close_details') }}">×</button>
    </div>
    <h2 id="proc-detail-{{ $record->id }}-title">{{ $record->title }}</h2>
    <p class="proc-dialog-sub">{{ __web('proc.year_3') }} {{ $year($record->fiscal_year) }}@if ($record->legacy_id)
            · {{ __web('proc.source_record') }} {{ $record->legacy_id }}
        @endif
    </p>
    <dl class="proc-detail-fields">
        @foreach ($rows as [$label, $value])
            @if (filled($value))
                <div>
                    <dt>{{ __web($label) }}</dt>
                    <dd>{{ $value }}</dd>
                </div>
            @endif
        @endforeach
    </dl>
    <div class="proc-documents">
        <div class="proc-documents-title">
            <div><span>{{ __web('proc.document_categories') }}</span>
                <h3>{{ __web('proc.documents_by_category') }}</h3>
            </div>
            <b>{{ $docs->count() }}</b>
        </div>
        <div class="proc-document-groups">
            @foreach ($groups as $group)
                <section class="proc-document-group {{ $group['files']->isNotEmpty() ? 'has-files' : 'is-empty' }}">
                    <div class="proc-document-group-head">
                        <span>{{ sprintf('%02d', $loop->iteration) }}</span>
                        <div>
                            <strong>{{ __web('proc.group_' . $group['kind']) }}</strong>
                            <small>{{ $group['files']->isNotEmpty() ? __web('proc.attachment_count', null, ['count' => $group['files']->count()]) : __web('proc.no_document_in_the_current_data') }}</small>
                        </div>
                    </div>
                    <div class="proc-document-group-body">
                        @forelse ($group['files'] as $doc)
                            <a class="proc-document-link" href="{{ $doc->url }}" target="_blank"
                                rel="noopener noreferrer">
                                @include('web.procurement.icon', ['name' => 'file'])
                                <span><strong>{{ __web('proc.kind_attachment') }}</strong><small
                                        lang="th">{{ $doc->display_name }}</small></span>
                                <span aria-hidden="true">↗</span>
                            </a>
                        @empty
                            <div class="proc-document-placeholder">
                                @include('web.procurement.icon', ['name' => 'file'])<span>{{ __web('proc.no_attachment_available') }}</span>
                            </div>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    </div>
    <div class="proc-dialog-footer">
        <p>{{ __web('proc.documents_open_directly_from_the') }}</p>
    </div>
</dialog>
