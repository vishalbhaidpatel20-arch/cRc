@extends('layouts.app')
@section('title', 'Import CSV')

@push('assets')
<style>
    .import-page{max-width:1040px;margin:0 auto}
    .import-page .card{padding:clamp(1rem,3vw,2rem);border:1px solid #e8eaf2;border-radius:16px;box-shadow:0 12px 32px #1f1a5c0b}
    .import-header{display:flex;align-items:flex-start;gap:1rem;margin-bottom:1.35rem;padding:1.25rem;border:1px solid #e8e8f5;border-radius:14px;background:linear-gradient(120deg,#f6f5ff 0%,#fff 72%)}
    .import-header>div{min-width:0}
    .import-icon{display:grid;place-items:center;flex:none;width:48px;height:48px;border:1px solid #e0dcff;border-radius:14px;background:#eeebff;color:#5143c3;box-shadow:0 3px 8px #5143c31a}
    .import-eyebrow{margin:0 0 .3rem;color:#5143c3;font-size:.72rem;font-weight:750;letter-spacing:.09em;text-transform:uppercase}
    .import-page h2{margin:0;color:#1f1a5c;font-size:1.6rem;letter-spacing:-.025em}
    .import-intro{max-width:680px;margin:.4rem 0 0;color:#596579;line-height:1.55}
    .import-limits{display:flex;flex-wrap:wrap;gap:.45rem;margin:1rem 0 0}
    .import-limits span{padding:.34rem .68rem;border:1px solid #e5e6f1;border-radius:999px;background:#fff;color:#505a6b;font-size:.78rem;line-height:1.2}
    .import-form{display:grid;grid-template-columns:minmax(0,1fr);gap:1rem;align-items:end;margin:1rem 0}
    .import-upload-form{grid-template-columns:minmax(0,1fr) minmax(0,1.35fr) auto;margin:0;align-items:start}
    .import-upload-form label{line-height:1.25rem}
    .import-upload-form .btn{margin-top:1.7rem}
    .import-upload-form input[type=file],.import-upload-form select{height:46px;padding-block:.3rem}
    .import-upload-form [aria-invalid=true]{border-color:#c43229;background:#fffafa}
    .import-upload-form .error{margin:0;font-weight:500;overflow-wrap:anywhere}
    .import-alert{display:flex;align-items:flex-start;gap:.75rem;padding:.9rem 1rem;margin:0 0 1rem;border:1px solid #f5c7c2;border-radius:10px;background:#fff6f5;color:#83251e;line-height:1.5;overflow-wrap:anywhere}
    .import-alert svg{flex:none;margin-top:.12rem;color:#b42318}
    .import-alert p{margin:.2rem 0 0;font-size:.9rem;color:#743c36}
    @media(max-width:760px){.import-upload-form .btn{margin-top:0}}
    .import-form label{display:grid;gap:.45rem;min-width:0;font-size:.9rem;font-weight:650;color:#293244}
    .import-form select,.import-form input[type=file]{width:100%;min-width:0;min-height:46px;padding:.65rem .75rem;border:1px solid #d8dbe7;border-radius:9px;background:#fff;color:#252b3a;font:inherit;transition:border-color .15s,box-shadow .15s}
    .import-form select:focus,.import-form input[type=file]:focus{outline:none;border-color:#7164d8;box-shadow:0 0 0 3px #5b4bdb1c}
    .import-form input[type=file]::file-selector-button{margin-right:.7rem;padding:.42rem .65rem;border:0;border-radius:6px;background:#f0efff;color:#4337a8;font:inherit;font-weight:600;cursor:pointer}
    .import-form button{min-height:46px;white-space:nowrap}
    .import-upload-form .btn{padding:.7rem 1.1rem;border-radius:9px;background:#342a91;box-shadow:0 4px 10px #342a9126;font-weight:650;transition:background .15s,transform .15s,box-shadow .15s}
    .import-upload-form .btn:hover{background:#282170;box-shadow:0 6px 14px #342a9133;transform:translateY(-1px)}
    .import-upload-panel{padding:clamp(1rem,2.4vw,1.4rem);border:1px solid #e4e6ef;border-radius:14px;background:#fff;box-shadow:0 4px 14px #1f1a5c08}
    .import-upload-panel h3{margin:0 0 1rem;color:#252b3a;font-size:1.02rem;letter-spacing:-.01em}
    .import-assurance{display:flex;align-items:flex-start;gap:.6rem;margin:1rem 0 0;padding:.75rem .85rem;border:1px solid #e5efe9;border-radius:9px;background:#f6faf7;color:#52635a;font-size:.84rem;line-height:1.5}
    .import-assurance svg{flex:none;margin-top:.1rem;color:#4f8c68}
    .import-result,.import-errors{border-radius:10px;padding:.9rem 1rem;margin:1rem 0}
    .import-result{background:#effaf3;border:1px solid #b9e8c8}
    .import-selection{background:#f4f3ff;border:1px solid #dcd9fa}
    .import-review{background:linear-gradient(145deg,#f8f7ff,#fff);border:1px solid #dedcf3;border-radius:14px;padding:clamp(.85rem,2vw,1.25rem);margin:1.25rem 0}
    .import-review h3{margin-top:0;color:#252b3a}
    .import-review table{width:100%;border-collapse:collapse;margin:.7rem 0}
    .import-review th,.import-review td{text-align:left;padding:.55rem .6rem;border-bottom:1px solid #e1e4f2;vertical-align:top}
    .import-review th{color:#40475a;font-size:.84rem}
    .import-review td select{max-width:100%;padding:.5rem;border:1px solid #d6d9e5;border-radius:7px;background:#fff;font:inherit}
    #column-mapping-form label,#column-mapping-form table{grid-column:1/-1}
    #column-mapping-form button{justify-self:start}
    .import-review-actions{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:1rem;align-items:end}
    .import-cancel-form{display:flex;justify-content:flex-end;margin:1rem 0}
    .import-cancel-form .btn{min-height:44px;border:1px solid #d6d9e5}
    .import-confirm-form{display:flex;justify-content:flex-start;margin:1rem 0}
    .import-errors{background:#fff5f4;border:1px solid #f1c3bd}
    .import-errors ul{padding-left:1.35rem;margin:.5rem 0}
    .import-guides{display:grid;gap:.7rem;margin-top:1rem}
    .import-disclosure{border:1px solid #e6e8f0;border-radius:11px;background:#fff;transition:border-color .15s,box-shadow .15s}
    .import-disclosure:hover{border-color:#d4d1f0;box-shadow:0 3px 10px #1f1a5c08}
    .import-disclosure summary{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.95rem 1rem;cursor:pointer;list-style:none;color:#292d3d;font-weight:650}
    .import-disclosure summary::-webkit-details-marker{display:none}
    .import-disclosure summary::after{content:"+";flex:none;color:#5b4bdb;font-size:1.2rem;font-weight:400}
    .import-disclosure[open]{border-color:#d5d2f0}
    .import-disclosure[open] summary{color:#342a91}
    .import-disclosure[open] summary::after{content:"−"}
    .import-disclosure summary:focus-visible{outline:2px solid #5b4bdb;outline-offset:2px;border-radius:10px}
    .import-disclosure summary small{margin-left:auto;color:#778092;font-size:.8rem;font-weight:400;text-align:right}
    .import-disclosure-content{padding:0 1rem 1rem;border-top:1px solid #f0f1f5;color:#596579;font-size:.9rem;line-height:1.55}
    .import-rule-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(240px,100%),1fr));gap:.6rem 1.5rem;margin:.9rem 0 0;padding-left:1.15rem}
    .import-templates{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(270px,100%),1fr));gap:.8rem;margin:1rem 0 0}
    .import-template{padding:1rem;border:1px solid #e8eaf1;border-radius:11px;background:#fff;overflow-wrap:anywhere;transition:border-color .15s,box-shadow .15s}
    .import-template:hover{border-color:#d9d5f3;box-shadow:0 4px 12px #1f1a5c0b}
    .import-template h3{margin:0 0 .55rem;color:#292d3d;font-size:.96rem}
    .import-template p{margin:.4rem 0;color:#596579;font-size:.84rem;line-height:1.5}
    .import-template code{white-space:normal;overflow-wrap:anywhere;color:#44415e}
    .import-template a{display:inline-flex;align-items:center;gap:.35rem;margin-top:.5rem;color:#5143c3;font-size:.88rem;font-weight:650;text-decoration:none}
    .import-template a:hover{text-decoration:underline}
    @media(max-width:760px){.import-upload-form{grid-template-columns:1fr}.import-upload-form button{width:100%}.import-review-actions{grid-template-columns:1fr}.import-cancel-form{margin:0}.import-cancel-form button{width:100%}}
    @media(max-width:520px){.import-header{gap:.75rem;padding:1rem}.import-icon{width:42px;height:42px}.import-limits{gap:.4rem}.import-limits span{font-size:.74rem}.import-disclosure summary{align-items:flex-start;flex-wrap:wrap}.import-disclosure summary small{width:100%;margin-left:0;text-align:left}}
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('column-mapping-form');
    const entity = document.getElementById('review-entity');
    if (!form || !entity) return;

    entity.addEventListener('change', function () {
        const selected = entity.options[entity.selectedIndex];
        const headers = (selected.dataset.headers || '').split('|').filter(Boolean);
        const required = (selected.dataset.required || '').split('|').filter(Boolean);
        form.querySelectorAll('.source-target-select').forEach(function (select) {
            const previous = select.value;
            select.replaceChildren(new Option('Ignore source column', 'ignore'));
            headers.forEach(function (header) {
                select.add(new Option(header + (required.includes(header) ? ' (required)' : ''), header));
            });
            select.value = headers.includes(previous) ? previous : 'ignore';
        });
    });

    form.addEventListener('change', function () {
        const preview = document.getElementById('mapping-preview');
        const confirmation = document.getElementById('mapping-confirmation');
        if (preview) preview.hidden = true;
        if (confirmation) confirmation.hidden = true;
    });
});
</script>
@endpush

@section('content')
<div class="import-page">
    <div class="card">
        <div class="import-header">
            <span class="import-icon" aria-hidden="true">
                <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M5 14v5a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-5"/></svg>
            </span>
            <div>
                <p class="import-eyebrow">Setup / Data management</p>
                <h2>Import CSV</h2>
                <p class="import-intro">Add records in three steps: choose a data type, review the mapped preview, then confirm the import.</p>
                <div class="import-limits" aria-label="CSV import limits">
                    <span>UTF-8 CSV</span>
                    <span>Up to 5 MB</span>
                    <span>Up to 500 rows</span>
                    <span>Duplicates skipped</span>
                </div>
            </div>
        </div>

        @if($selectedEntity)
            <section class="import-result import-selection" role="status">
                <strong>Selected data type: {{ $selectedEntity['label'] }}</strong>
                <p style="margin:.45rem 0 0">Expected CSV headers: <code>{{ implode(', ', $selectedEntity['headers']) }}</code></p>
                @if(session('import_result.header_hint'))
                    <p role="alert" style="margin:.45rem 0 0">{{ session('import_result.header_hint') }}</p>
                @endif
                @if(session('import_cancelled'))
                    <section class="import-result" role="status">{{ session('import_cancelled') }}</section>
                @endif
            </section>
        @endif

        @if(session('import_result'))
            @php
                $result = session('import_result');
            @endphp
            <section class="import-result" role="status">
                <strong>{{ $result['entity'] }} import complete</strong>
                <p style="margin:.45rem 0 0">Imported: {{ $result['imported'] }} | Skipped duplicates: {{ $result['skipped'] }} | Errors: {{ $result['errors'] }} | Data rows: {{ $result['total'] }}</p>
            </section>
            @if($result['skipped_rows'])
                <section class="import-errors">
                    <strong>Skipped duplicates</strong>
                    <ul>@foreach($result['skipped_rows'] as $message)<li>{{ $message }}</li>@endforeach</ul>
                </section>
            @endif
            @if($result['row_errors'])
                <section class="import-errors" role="alert">
                    <strong>Rows needing correction</strong>
                    <ul>@foreach($result['row_errors'] as $message)<li>{{ $message }}</li>@endforeach</ul>
                </section>
            @endif
        @endif

        @php
            $otherErrors = collect($errors->messages())->except(['entity', 'file', 'review'])->flatten()->unique();
        @endphp
        @if($otherErrors->isNotEmpty())
            <section class="import-errors" role="alert">
                <strong>The file was not imported.</strong>
                <ul>@foreach($otherErrors as $message)<li>{{ $message }}</li>@endforeach</ul>
            </section>
        @endif
        @if($reviewMappingError && !$review)
            <section class="import-errors" role="alert">{{ $reviewMappingError }}</section>
        @endif

        @if($review)
            <section class="import-review" aria-labelledby="review-heading">
                <h3 id="review-heading">Review before import</h3>
                <p><strong>AI-proposed target:</strong> {{ $review['label'] }}</p>
                <p><strong>Rows analyzed locally:</strong> {{ $review['row_count'] }}</p>
                <p>Gemini receives sanitized headers and aggregate column counts only. CSV row values remain private and the mapped preview below is generated locally.</p>
                <details>
                    <summary>Column statistics</summary>
                    <table>
                        <thead><tr><th>Column</th><th>Non-empty</th><th>Empty</th><th>Value types (counts only)</th></tr></thead>
                        <tbody>
                            @foreach($review['columns'] as $column)
                                <tr>
                                    <td><code>{{ $column['header'] }}</code> (column {{ $column['source_index'] + 1 }})</td>
                                    <td>{{ $column['non_empty'] }}</td>
                                    <td>{{ $column['empty'] }}</td>
                                    <td>{{ collect($column['value_types'])->filter(fn ($count) => $count > 0)->map(fn ($count, $type) => "{$type}: {$count}")->implode(', ') ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </details>
                <div class="import-review-actions">
                    <form method="POST" action="{{ route('setup.import.preview') }}" class="import-form" id="column-mapping-form">
                        @csrf
                        <input type="hidden" name="token" value="{{ $review['token'] }}">
                        <label for="review-entity">Import type
                            <select id="review-entity" name="entity" required>
                                @foreach($entities as $key => $definition)
                                    <option value="{{ $key }}"
                                        data-headers="{{ implode('|', $definition['headers']) }}"
                                        data-required="{{ implode('|', $definition['required']) }}"
                                        @selected($selectedEntityKey === $key)>{{ $definition['label'] }}</option>
                                @endforeach
                            </select>
                        </label>
                        <table>
                            <thead><tr><th>Source column</th><th>Map to canonical field</th></tr></thead>
                            <tbody>
                                @foreach($review['columns'] as $column)
                                    <tr>
                                        <td><code>{{ $column['header'] }}</code> (column {{ $column['source_index'] + 1 }})</td>
                                        <td>
                                            <select class="source-target-select" name="mapping[{{ $column['source_index'] }}]" required>
                                                <option value="ignore" @selected(old('mapping.'.$column['source_index'], $review['mapping'][$column['source_index']] ?? 'ignore') === 'ignore')>Ignore source column</option>
                                                @foreach($selectedEntity['headers'] as $targetHeader)
                                                    <option value="{{ $targetHeader }}" @selected(old('mapping.'.$column['source_index'], $review['mapping'][$column['source_index']] ?? 'ignore') === $targetHeader)>
                                                        {{ $targetHeader }}{{ in_array($targetHeader, $selectedEntity['required'], true) ? ' (required)' : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <button type="submit" class="btn">Preview this mapping</button>
                    </form>
                    <form method="POST" action="{{ route('setup.import.cancel') }}" class="import-cancel-form">
                        @csrf
                        <input type="hidden" name="token" value="{{ $review['token'] }}">
                        <button type="submit" class="btn light">Cancel and discard CSV</button>
                    </form>
                </div>

                @if($mappingNeedsRefresh)
                    <p role="alert">Your mapping changes are not previewed yet. Update the preview before confirming.</p>
                @endif
                @if($reviewMappingError)
                    <p role="alert">{{ $reviewMappingError }}</p>
                @endif
                @if($missingRequired)
                    <p role="alert">Map source columns to required fields: <code>{{ implode(', ', $missingRequired) }}</code></p>
                @endif

                @if($previewRows && !$mappingNeedsRefresh)
                    <div id="mapping-preview">
                    <h4>Transformed preview (first {{ count($previewRows) }} data rows)</h4>
                    <div style="overflow-x:auto">
                        <table>
                            <thead><tr><th>Source row</th>@foreach($selectedEntity['headers'] as $header)<th>{{ $header }}</th>@endforeach</tr></thead>
                            <tbody>
                                @foreach($previewRows as $previewRow)
                                    <tr>
                                        <td>{{ $previewRow['row_number'] }}</td>
                                        @foreach($selectedEntity['headers'] as $header)
                                            <td>{{ $previewRow['values'][$header] ?? '' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    </div>
                @endif

                @if($canConfirm && !$mappingNeedsRefresh)
                    <form id="mapping-confirmation" method="POST" action="{{ route('setup.import.confirm') }}" class="import-form import-confirm-form">
                        @csrf
                        <input type="hidden" name="token" value="{{ $review['token'] }}">
                        <input type="hidden" name="entity" value="{{ $review['entity_key'] }}">
                        <button type="submit" class="btn">Confirm mapping and import</button>
                    </form>
                @else
                    <p>Complete the required mappings and preview them before confirmation.</p>
                @endif
            </section>
        @endif

        <section class="import-upload-panel" aria-labelledby="upload-heading">
            <h3 id="upload-heading">Choose data and upload your file</h3>
            @error('review')
                <div class="import-alert" role="alert" tabindex="-1" autofocus>
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <circle cx="12" cy="12" r="9"/><path d="M12 7v6m0 4h.01"/>
                    </svg>
                    <div>
                        <strong>CSV review unavailable</strong>
                        <p>{{ $message }}</p>
                    </div>
                </div>
            @enderror
            <form method="POST" action="{{ route('setup.import.analyze') }}" enctype="multipart/form-data" class="import-form import-upload-form">
                @csrf
                <label for="import-entity">Data type
                    <select id="import-entity" name="entity" required
                            @error('entity') aria-invalid="true" aria-describedby="import-entity-error" autofocus @enderror>
                        <option value="">Choose a data type</option>
                        @foreach($entities as $key => $definition)
                            <option value="{{ $key }}" @selected($selectedEntityKey === $key)>{{ $definition['label'] }}</option>
                        @endforeach
                    </select>
                    @error('entity')<span class="error" id="import-entity-error">{{ $message }}</span>@enderror
                </label>
                <label for="import-file">CSV file
                    <input id="import-file" type="file" name="file" accept=".csv,text/csv" required
                           @error('file') aria-invalid="true" aria-describedby="import-file-error" @if(!$errors->has('entity')) autofocus @endif @enderror>
                    @error('file')<span class="error" id="import-file-error">{{ $message }}</span>@enderror
                </label>
                <button type="submit" class="btn">Analyze CSV</button>
            </form>
            <p class="import-assurance">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                <span>Your CSV rows stay private. Gemini receives only sanitized headers and column counts; no records are written until you confirm.</span>
            </p>
        </section>

        <section class="import-guides" aria-label="Import help">
            <details class="import-disclosure">
                <summary>Import rules <small>Privacy, matching, duplicates and defaults</small></summary>
                <div class="import-disclosure-content">
                    <ul class="import-rule-list">
                        <li>AI suggests a type and column mapping; review it and preview the transformed rows before confirming.</li>
                        <li>Imports are tenant-scoped and create-only. Existing or repeated records are skipped; invalid rows are reported.</li>
                        <li>Header names must match the template (case-insensitive). Blank lines are ignored.</li>
                        <li>Support contacts and tickets resolve only against Support records; CRM contacts and deals resolve only against CRM records.</li>
                        <li>Owners and ticket assignees default to the current tenant admin. Generated fields and defaults are listed with each template.</li>
                        <li><code>is_active</code> defaults to true where supported; accepted values are true/false, 1/0, and yes/no. Tickets do not use this field.</li>
                        <li>CRM sources are optional references to existing active sources; blank values stay unset.</li>
                        <li>Pending reviews expire after one hour and are deleted after confirmation.</li>
                    </ul>
                    <p><strong>Duplicate matching:</strong> Support companies use name, contacts use email, and tickets use company + contact + title + description. CRM accounts and campaigns use name; contacts use account + email (or name without email); leads use email (or name + company without email); deals use account + name.</p>
                </div>
            </details>

            <details class="import-disclosure">
                <summary>CSV templates <small>Required fields, headers and download links</small></summary>
                <div class="import-disclosure-content">
                    <div class="import-templates">
                        @foreach($entities as $key => $definition)
                            <section class="import-template">
                                <h3>{{ $definition['label'] }}</h3>
                                <p><strong>Required:</strong> <code>{{ implode(', ', $definition['required']) }}</code></p>
                                <p><strong>Headers in order:</strong> <code>{{ implode(', ', $definition['headers']) }}</code></p>
                                <p><strong>Defaults:</strong> @foreach($definition['defaults'] as $field => $default)<code>{{ $field }}={{ $default }}</code>@if(!$loop->last); @endif @endforeach</p>
                                <a href="{{ route('setup.import.template', $key) }}">Download template <span aria-hidden="true">↓</span></a>
                            </section>
                        @endforeach
                    </div>
                </div>
            </details>
        </section>
    </div>
</div>
@endsection
