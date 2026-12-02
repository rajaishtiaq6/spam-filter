@extends(BaseHelper::getAdminMasterLayoutTemplate())

@section('content')
    <x-core::card>
        <x-core::card.header>
            <x-core::card.title>{{ trans('plugins/spam-filter::spam-filter.tester.title') }}</x-core::card.title>
        </x-core::card.header>

        <x-core::card.body>
            <p class="text-muted">{{ trans('plugins/spam-filter::spam-filter.tester.description') }}</p>

            <form method="POST" action="{{ route('spam-filter.test.run') }}">
                @csrf

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="spam-test-ip">{{ trans('plugins/spam-filter::spam-filter.tester.ip') }}</label>
                        <input type="text" name="ip" id="spam-test-ip" class="form-control" value="{{ old('ip', $input['ip'] ?? '127.0.0.1') }}">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="spam-test-route">{{ trans('plugins/spam-filter::spam-filter.tester.route') }}</label>
                        <input type="text" name="route" id="spam-test-route" class="form-control" value="{{ old('route', $input['route'] ?? 'public.send.contact') }}">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="spam-test-path">{{ trans('plugins/spam-filter::spam-filter.tester.path') }}</label>
                        <input type="text" name="path" id="spam-test-path" class="form-control" value="{{ old('path', $input['path'] ?? '/contact/send') }}">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="spam-test-name">{{ trans('plugins/spam-filter::spam-filter.tester.name') }}</label>
                        <input type="text" name="name" id="spam-test-name" class="form-control" value="{{ old('name', $input['name'] ?? '') }}">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="spam-test-email">{{ trans('plugins/spam-filter::spam-filter.tester.email') }}</label>
                        <input type="text" name="email" id="spam-test-email" class="form-control" value="{{ old('email', $input['email'] ?? '') }}">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="spam-test-phone">{{ trans('plugins/spam-filter::spam-filter.tester.phone') }}</label>
                        <input type="text" name="phone" id="spam-test-phone" class="form-control" value="{{ old('phone', $input['phone'] ?? '') }}">
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label" for="spam-test-content">{{ trans('plugins/spam-filter::spam-filter.tester.content') }}</label>
                        <textarea name="content" id="spam-test-content" rows="5" class="form-control">{{ old('content', $input['content'] ?? '') }}</textarea>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">{{ trans('plugins/spam-filter::spam-filter.tester.run') }}</button>
            </form>

            @if($result !== null)
                <div class="alert alert-warning mt-4">
                    <strong>{{ trans('plugins/spam-filter::spam-filter.tester.blocked') }}</strong>
                    <ul class="mb-0 mt-2">
                        <li>{{ trans('plugins/spam-filter::spam-filter.tester.rule') }}: {{ $result->rule }}</li>
                        <li>{{ trans('plugins/spam-filter::spam-filter.tester.field') }}: {{ $result->field ?: '-' }}</li>
                        <li>{{ trans('plugins/spam-filter::spam-filter.tester.term') }}: {{ $result->term ?: '-' }}</li>
                    </ul>
                </div>
            @elseif(request()->isMethod('post'))
                <div class="alert alert-success mt-4">{{ trans('plugins/spam-filter::spam-filter.tester.passed') }}</div>
            @endif
        </x-core::card.body>
    </x-core::card>
@endsection
