$(() => {
    $(document).on('click', '.spam-filter-clear-logs-button', (event) => {
        event.preventDefault()

        const $modal = $('#modal-spam-filter-clear-logs')
        $modal.modal('show')

        $modal.on('click', '.spam-filter-confirm-clear-logs', (event) => {
            event.preventDefault()

            const $button = $(event.currentTarget)

            $httpClient
                .make()
                .withButtonLoading($button)
                .delete($button.data('url'))
                .then(({ data }) => {
                    $modal.modal('hide')
                    $('#shaqi-spam-filter-tables-spam-block-log-table').DataTable().draw()
                    Botble.showSuccess(data.message)
                })
        })
    })
})
