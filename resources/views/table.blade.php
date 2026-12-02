@extends('core/table::table')

@push('footer')
    <x-core::modal.action
        id="modal-spam-filter-clear-logs"
        type="danger"
        :title="trans('plugins/spam-filter::spam-filter.logs.clear')"
        :description="trans('plugins/spam-filter::spam-filter.logs.clear_confirm')"
        :submit-button-label="trans('core/base::tables.delete')"
        :submit-button-attrs="['class' => 'spam-filter-confirm-clear-logs', 'data-url' => route('spam-filter.logs.clear')]"
        :close-button-label="trans('core/base::tables.cancel')"
    />
@endpush
