<!--   Core JS Files   -->
<script src="assets/mine/jquery-3.5.1.min.js"></script>
<!-- Bootstrap core JavaScript-->
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

<!-- Core plugin JavaScript-->
<script src="assets/vendor/jquery-easing/jquery.easing.min.js"></script>

<!-- Custom scripts for all pages-->
<script src="assets/js/sb-admin-2.min.js"></script>


<script src="assets/mine/select2.full.min.js"></script>
<script src="assets/mine/datatables.min.js"></script>
<script src="assets/mine/jQuery.print.js"></script>
{{-- <script src="assets/mine/pdfobject.min.js"> </script> --}}
{{-- <script src="assets/mine/summernote-0.8.18-dist/summernote-lite.js"> </script> --}}
<script src="assets/mine/moment.min.js"></script>
<script src="assets/mine/id.min.js"></script>
<script src="assets/mine/inputmask.min.js"></script>
<script src="assets/mine/jquery.inputmask.min.js"></script>
<script src="assets/mine/inputmask.binding.js"></script>
{{-- <script src="assets/mine/mermaid.min.js"></script> --}}
{{-- <script src="assets/mine/Chart.min.js"></script> --}}
{{-- <script src="assets/mine/bootstrap-switch.min.js"></script> --}}

<!-- Github buttons -->
<!-- Control Center for Material Dashboard: parallax effects, scripts for the example pages etc -->
{{-- <script>
mermaid.initialize({ startOnLoad: true });
</script> --}}
<script type="text/javascript">
    var aneh;



    var datetime = null,
        date = null;

    var update = function() {
        date = moment(new Date()).format('dddd, Do MMMM YYYY, HH:mm:ss a');
        // datetime.attr("placeholder", date.format('dddd, Do MMMM YYYY, HH:mm:ss a'));;
        // datetime.val(date.format('dddd, Do MMMM YYYY, HH:mm:ss a'));;
        datetime.html(date);;
    };



    $(function() {


        $('[data-toggle="tooltip"]').tooltip();
        $('[data-toggle="popover"]').popover();
        $('[data-inputmask]').inputmask();
        // $(".switch").bootstrapSwitch();



    });

    function uang(value) {
        let val = (value / 1).toFixed(0).replace('.', ',')
        return val.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".")
    }


    $(document).ready(function() {
        //var collapseElementList = [].slice.call();
        //new bootstrap.Collapse(document.querySelectorAll('.collapse'));
        datetime = $('#datetime')
        update();
        setInterval(update, 1000);

        aneh = $('.tb').DataTable({

            responsive: {

                details: {

                    display: $.fn.dataTable.Responsive.display.childRowImmediate,

                    type: 'column',

                    renderer: function(api, rowIdx, columns) {

                        var data = $.map(columns, function(col, i) {

                            return col.hidden ?

                                '<li  class="list-group-item w-100" data-dtr-index="1" data-dt-row="' +
                                col.rowIndex + '" data-dt-column="' + col.columnIndex +
                                '">' +

                                '<div class="d-flex justify-content-between" >' +



                                '<span class="dtr-title">' + col.title + ':' + '</span> ' +

                                '<span class="dtr-data text-right text-break text-wrap">' +
                                col.data + '</span>' +

                                '</li></div>' :

                                '';

                        }).join('');



                        return data ?

                            $('<ul style="display:block;" class="list-group" />').append(data) :

                            false;

                    }

                }

            },

            "dom": '<"p-2 d-flex justify-content-between" f>t<"card-body d-flex justify-content-end" p>',

            "lengthMenu": [

                [10, 20, -1],

                [10, 20, "All"]

            ],

            "language": {

                "paginate": {

                    "previous": "<",

                    "next": ">",

                },

                search: "Cari",



            }

        });

        aneh = $('.tb2').DataTable({

            responsive: {

                details: {

                    renderer: function(api, rowIdx, columns) {

                        var data = $.map(columns, function(col, i) {

                            return col.hidden ?

                                '<li  class="list-group-item w-100" data-dtr-index="1" data-dt-row="' +
                                col.rowIndex + '" data-dt-column="' + col.columnIndex +
                                '">' +

                                '<div class="d-flex justify-content-between w-100" >' +



                                '<span class="dtr-title ">' + col.title + ':' + '</span> ' +

                                '<span class="dtr-data  text-sm font-weight-bold mb-0 text-break text-wrap">' +
                                col.data + '</span>' +

                                '</li></div>' :

                                '';

                        }).join('');



                        return data ?

                            $('<ul style="display:block;" class="list-group" />').append(data) :

                            false;

                    }

                }

            },
            "dom": '<"p-2 d-flex justify-content-between" fl>t<"card-body d-flex justify-content-between w-100" i p>',


            "lengthMenu": [

                [10, 20, -1],

                [10, 20, "All"]

            ],

            "language": {

                "paginate": {

                    "previous": "<",

                    "next": ">",

                },

                search: "Cari",



            }

        });

        aneh = $('.tb3').DataTable({



            "dom": '<"p-2 d-flex justify-content-between" f l>t<"card-body d-flex justify-content-start" p>',

            "lengthMenu": [

                [10, 20, -1],

                [10, 20, "All"]

            ],

            "language": {

                "paginate": {

                    "previous": "<",

                    "next": ">",

                },

                search: "Cari",



            }

        });

        $('.select').select2({
            theme: "bootstrap4",

        });

        $(".input-mask").inputmask();








    });
</script>
<script type="text/javascript">
    function previewImage() {

        var oFReader = new FileReader();

        oFReader.readAsDataURL(document.getElementById("image-source").files[0]);

        // $('#kucing').html(document.getElementById("image-source").files[0].name);


        oFReader.onload = function(oFREvent) {

            document.getElementById("image-preview").src = oFREvent.target.result;

        };


    };

    function modalFoto(foto) {
        document.getElementById("modal-foto2").src = foto;

    };

    function previewImage2(id, id2 = null, id3) {
        var oFReader = new FileReader();
        oFReader.readAsDataURL(document.getElementById(id).files[0]);
        if (id3 != null) {
            $('#' + id3).html(document.getElementById(id).files[0].name);

        }
        if (id2 != null) {

            oFReader.onload = function(oFREvent) {
                document.getElementById(id2).src = oFREvent.target.result;
            };
        }
    };



    function onlyNumberKey(evt) {



        // Only ASCII charactar in that range allowed

        var ASCIICode = (evt.which) ? evt.which : evt.keyCode

        if (ASCIICode > 31 && (ASCIICode < 48 || ASCIICode > 57))

            return false;

        return true;

    }
</script>
