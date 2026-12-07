@extends(BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    <x-core::card>
        <x-core::card.header>
            <x-core::card.title>{{ trans('plugins/spam-filter::spam-filter.logs.details_title') }}</x-core::card.title>
            <x-core::card.actions>
                <a href="{{ route('spam-filter.logs.index') }}" class="btn btn-sm btn-secondary">
                    <i class="ti ti-arrow-left"></i>
                    {{ trans('plugins/spam-filter::spam-filter.logs.back_to_logs') }}
                </a>
            </x-core::card.actions>
        </x-core::card.header>

        <x-core::card.body>
            <div class="table-responsive mb-4">
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr>
                            <th style="width: 200px;">{{ trans('plugins/spam-filter::spam-filter.logs.rule') }}</th>
                            <td>{{ $log->rule }}</td>
                        </tr>
                        <tr>
                            <th>{{ trans('plugins/spam-filter::spam-filter.logs.dry_run') }}</th>
                            <td>{{ $log->dry_run ? trans('plugins/spam-filter::spam-filter.logs.yes') : trans('plugins/spam-filter::spam-filter.logs.no') }}</td>
                        </tr>
                        <tr>
                            <th>{{ trans('plugins/spam-filter::spam-filter.logs.route') }}</th>
                            <td>{{ $log->route_name ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>{{ trans('plugins/spam-filter::spam-filter.logs.path') }}</th>
                            <td class="text-break">{{ $log->path }}</td>
                        </tr>
                        <tr>
                            <th>{{ trans('plugins/spam-filter::spam-filter.logs.method') }}</th>
                            <td>{{ $log->method }}</td>
                        </tr>
                        <tr>
                            <th>{{ trans('plugins/spam-filter::spam-filter.logs.field') }}</th>
                            <td>{{ $log->field ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>{{ trans('plugins/spam-filter::spam-filter.logs.term') }}</th>
                            <td>{{ $log->matched_term ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>{{ trans('plugins/spam-filter::spam-filter.logs.ip') }}</th>
                            <td>{{ $log->ip ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>{{ trans('plugins/spam-filter::spam-filter.logs.user_agent') }}</th>
                            <td class="text-break">{{ $log->user_agent ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>{{ trans('plugins/spam-filter::spam-filter.logs.created_at') }}</th>
                            <td>{{ $log->created_at?->toDateTimeString() ?: '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <h3 class="mb-3">{{ trans('plugins/spam-filter::spam-filter.logs.submission') }}</h3>

            @if (is_array($log->payload) && $log->payload !== [])
                <div class="table-responsive">
                    <table class="table table-sm table-striped mb-0">
                        <thead>
                            <tr>
                                <th style="width: 220px;">{{ trans('plugins/spam-filter::spam-filter.logs.field') }}</th>
                                <th>{{ trans('plugins/spam-filter::spam-filter.logs.submission') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($log->payload as $field => $value)
                                <tr>
                                    <td class="fw-semibold text-break">{{ $field }}</td>
                                    <td><pre class="mb-0 text-wrap">{{ $value }}</pre></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="alert alert-info mb-0">{{ trans('plugins/spam-filter::spam-filter.logs.no_payload') }}</div>
            @endif
        </x-core::card.body>
    </x-core::card>
@endsection
