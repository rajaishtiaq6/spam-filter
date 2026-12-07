@extends(BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    @if (session('success_msg'))
        <div class="alert alert-success">{{ session('success_msg') }}</div>
    @endif

    @if (session('error_msg'))
        <div class="alert alert-danger">{{ session('error_msg') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-6">
            <x-core::card class="h-100">
                <x-core::card.header>
                    <x-core::card.title>{{ trans('plugins/spam-filter::spam-filter.tools.export_title') }}</x-core::card.title>
                </x-core::card.header>

                <x-core::card.body>
                    <p class="text-muted">{{ trans('plugins/spam-filter::spam-filter.tools.export_description') }}</p>

                    <form method="GET" action="{{ route('spam-filter.tools.export') }}">
                        <div class="form-check mb-3">
                            <input type="checkbox" name="include_secrets" value="1" id="spam-tools-include-secrets" class="form-check-input">
                            <label class="form-check-label" for="spam-tools-include-secrets">
                                {{ trans('plugins/spam-filter::spam-filter.tools.include_secrets') }}
                            </label>
                            <div class="form-text">{{ trans('plugins/spam-filter::spam-filter.tools.include_secrets_helper') }}</div>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="ti ti-download"></i>
                            {{ trans('plugins/spam-filter::spam-filter.tools.export') }}
                        </button>
                    </form>
                </x-core::card.body>
            </x-core::card>
        </div>

        <div class="col-lg-6">
            <x-core::card class="h-100">
                <x-core::card.header>
                    <x-core::card.title>{{ trans('plugins/spam-filter::spam-filter.tools.import_title') }}</x-core::card.title>
                </x-core::card.header>

                <x-core::card.body>
                    <p class="text-muted">{{ trans('plugins/spam-filter::spam-filter.tools.import_description') }}</p>

                    <form method="POST" action="{{ route('spam-filter.tools.import') }}" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label" for="spam-tools-settings-file">
                                {{ trans('plugins/spam-filter::spam-filter.tools.import_file') }}
                            </label>
                            <input type="file" name="settings_file" id="spam-tools-settings-file" class="form-control" accept=".json,.txt,application/json,text/plain">
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="spam-tools-settings-json">
                                {{ trans('plugins/spam-filter::spam-filter.tools.import_json') }}
                            </label>
                            <textarea name="settings_json" id="spam-tools-settings-json" rows="5" class="form-control">{{ old('settings_json') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="ti ti-upload"></i>
                            {{ trans('plugins/spam-filter::spam-filter.tools.import') }}
                        </button>
                    </form>
                </x-core::card.body>
            </x-core::card>
        </div>

        <div class="col-12">
            <x-core::card>
                <x-core::card.header>
                    <x-core::card.title>{{ trans('plugins/spam-filter::spam-filter.tools.word_list_title') }}</x-core::card.title>
                </x-core::card.header>

                <x-core::card.body>
                    <p class="text-muted">{{ trans('plugins/spam-filter::spam-filter.tools.word_list_description') }}</p>

                    <form method="POST" action="{{ route('spam-filter.tools.sync-words') }}">
                        @csrf

                        <button type="submit" class="btn btn-primary">
                            <i class="ti ti-refresh"></i>
                            {{ trans('plugins/spam-filter::spam-filter.tools.word_list_button') }}
                        </button>
                    </form>
                </x-core::card.body>
            </x-core::card>
        </div>

        <div class="col-12">
            <x-core::card>
                <x-core::card.header>
                    <x-core::card.title>{{ trans('plugins/spam-filter::spam-filter.tools.health_title') }}</x-core::card.title>
                </x-core::card.header>

                <x-core::card.body>
                    <p class="text-muted">{{ trans('plugins/spam-filter::spam-filter.tools.health_description') }}</p>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 220px;">{{ trans('plugins/spam-filter::spam-filter.tools.check') }}</th>
                                    <th style="width: 110px;">{{ trans('plugins/spam-filter::spam-filter.tools.status') }}</th>
                                    <th>{{ trans('plugins/spam-filter::spam-filter.tools.message') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($health as $check)
                                    @php
                                        $badge = ['ok' => 'success', 'warning' => 'warning', 'info' => 'secondary'][$check['status']] ?? 'secondary';
                                    @endphp
                                    <tr>
                                        <td class="fw-semibold">{{ $check['label'] }}</td>
                                        <td>
                                            <span class="badge bg-{{ $badge }} text-{{ $badge }}-fg">
                                                {{ trans('plugins/spam-filter::spam-filter.tools.status_'.$check['status']) }}
                                            </span>
                                        </td>
                                        <td class="text-muted">{{ $check['message'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-core::card.body>
            </x-core::card>
        </div>
    </div>
@endsection
