    $(document).on('click', 'a[data-ajax-popup="true"], button[data-ajax-popup="true"], div[data-ajax-popup="true"]', function () {
    var title = $(this).data('title');
    var size = ($(this).data('size') == '') ? 'md' : $(this).data('size');
    var url = $(this).data('url');
    $("#commonModal .modal-title").html(title);
    $("#commonModal .modal-dialog").addClass('modal-' + size);
    $.ajax({
    url: url,
    success: function (data) {
    $('#commonModal .modal-body').html(data);
    $("#commonModal").modal('show');

},
    error: function (data) {
    data = data.responseJSON;
    console.log(data.error);
    show_toastr('Error', data.error, 'error')
}
});

});

    $(document).on("submit", "#commonModalOver form", function (e) {
    e.preventDefault();
    var data = arrayToJson($(this));
    data.ajax = true;

    var url = $(this).attr('action');
    $.ajax({
    url: url,
    data: data,
    type: 'POST',
    success: function (data) {
    show_toastr('Success', data.success, 'success');
    $(data.target).append('<option value="' + data.record.id + '">' + data.record.name + '</option>');
    $(data.target).val(data.record.id);
    $(data.target).trigger('change');
    $("#commonModalOver").modal('hide');

    $(".selectric").selectric({
    disableOnMobile: false,
    nativeOnMobile: false
});

},
    error: function (data) {
    data = data.responseJSON;
    show_toastr('Error', data.error, 'error')
}
});
});

    $(function () {
    $(document).on("click", ".show_confirm", function () {
        var form = $(this).closest("form");
        const swalWithBootstrapButtons = Swal.mixin({
            customClass: {
                confirmButton: 'btn btn-success',
                cancelButton: 'btn btn-danger'
            },
            buttonsStyling: false
        })
        swalWithBootstrapButtons.fire({
            title: 'Tem certeza?',
            text: "Não poderei recuperar esses dados depois. Deseja confirmar?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sim',
            cancelButtonText: 'Não',
            reverseButtons: false
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        })
    });
});