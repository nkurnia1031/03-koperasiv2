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
<script src="assets/mine/pdfobject.min.js"></script>
<script src="assets/mine/summernote-0.8.18-dist/summernote-lite.js"></script>
<script src="assets/mine/moment.min.js"></script>
<script src="assets/mine/id.min.js"></script>
<script src="assets/mine/jquery.inputmask.min.js"></script>
<script src="assets/mine/inputmask.binding.js"></script>
{{-- <script src="assets/mine/mermaid.min.js"></script> --}}
{{-- <script src="assets/mine/Chart.min.js"></script> --}}
<script src="assets/mine/qrcode.min.js"></script>
<script src="assets/mine/vue.global.js"></script>
<script src="assets/mine/Toast.min.js"></script>
<script src="assets/mine/axios.min.js"></script>
<script src="assets/mine/collect.min.js"></script>
<script src="assets/mine/lodash.core.js"></script>
<script src="assets/mine/daterangepicker.min.js"></script>
<script src="assets/mine/signature_pad.umd.min.js"></script>
<script src="assets/mine/d3.v5.min.js"></script>
<script src="assets/mine/c3.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/highlight.min.js"></script>

<!-- and it's easy to individually load additional languages -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/languages/go.min.js"></script>

<script></script>


<!-- Github buttons -->
<!-- Control Center for Material Dashboard: parallax effects, scripts for the example pages etc -->
{{-- <script>
mermaid.initialize({ startOnLoad: true });
</script> --}}


<script type="text/javascript">
    var aneh;

    const token = localStorage.getItem('jwt');; // token JWT yang telah disimpan

    const axiosInstance = axios.create({
        baseURL: '{{ $GLOBALS['baseURL'] }}',
        headers: {
            'Content-Type': 'multipart/form-data',
            'Authorization': `Bearer ${token}`
        }
    });

    var datetime = null,
        date = null;

    var update = function() {
        date = moment(new Date()).format('dddd, Do MMMM YYYY, HH:mm:ss a');
        // datetime.attr("placeholder", date.format('dddd, Do MMMM YYYY, HH:mm:ss a'));;
        // datetime.val(date.format('dddd, Do MMMM YYYY, HH:mm:ss a'));;
        datetime.html(date);;
    };

    function startCountdown(targetTime, elementId) {
        const display = document.getElementById(elementId);
        const target = moment(targetTime, "YYYY-MM-DD HH:mm:ss");

        function update() {
            const now = moment();
            const diff = moment.duration(target.diff(now));

            if (diff.asSeconds() <= 0) {
                display.textContent = "00:00:00";
                clearInterval(timer);
                display.dispatchEvent(new CustomEvent("countdownFinished"));
                return;
            }

            const h = String(Math.floor(diff.asHours())).padStart(2, '0');
            const m = String(diff.minutes()).padStart(2, '0');
            const s = String(diff.seconds()).padStart(2, '0');

            display.textContent = `${h}:${m}:${s}`;
        }

        update();
        const timer = setInterval(update, 1000);
    }

    function inArray(needle, haystack) {
        for (var i = 0; i < haystack.length; i++) {
            if (haystack[i] === needle) {
                return true;
            }
        }
        return false;
    }



    function uang(value) {
        let val = (value / 1).toFixed(0).replace('.', ',')
        return val.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".")
    }


    $(document).ready(function() {
        // $('[data-toggle="popover"]').popover();
        // $('[data-inputmask]').inputmask();
        //var collapseElementList = [].slice.call();
        //new bootstrap.Collapse(document.querySelectorAll('.collapse'));
        datetime = $('#datetime')
        update();
        setInterval(update, 1000);





        AktifDataTable2('.tb2');
        AktifDataTable('.tb');
        AktifDataTable3('.tb3');


        inisiasiAwal();




    });
</script>
<script type="text/javascript">
    function removeCurrencyFormat(value) {
        // Menghapus karakter selain digit, titik, atau koma
        let formattedValue = value.replace(/[^0-9.,]/g, '');

        // Menghapus koma jika ada
        formattedValue = formattedValue.replace(/,/g, '');

        // Menghapus dua digit desimal di akhir jika ada
        if (formattedValue.includes('.')) {
            formattedValue = formattedValue.replace(/^\./, '');
            formattedValue = formattedValue.replace(/0+$/, '');
            formattedValue = formattedValue.replace(/\.$/, '');
        }

        return formattedValue;
    }

    function updateCustomFileLabel(event, labelId) {

        const input = event.target;
        const label = document.getElementById(labelId);
        console.log(input, label);

        if (input.files.length > 0) {
            label.textContent = input.files[0].name;
        } else {
            label.textContent = 'Choose file...';
        }
    }

    function BikinTtd(id) {
        const canvas = document.querySelector(id);
        const signaturePad = new SignaturePad(canvas, {
            penColor: "#2a0ad3"
        });
        return signaturePad;
    }

    function inisiasiAwal() {
        $(".input-mask").inputmask();

        $('input[type="daterange"]').daterangepicker({
            autoUpdateInput: false,
            locale: {
                cancelLabel: 'Clear'
            }
        });
        $('.summernote').summernote();

        $('input[type="daterange"]').on('apply.daterangepicker', function(ev, picker) {
            $(this).val(picker.startDate.format('MM/DD/YYYY') + ' - ' + picker.endDate.format('MM/DD/YYYY'));
        });

        $('input[type="daterange"]').on('cancel.daterangepicker', function(ev, picker) {
            $(this).val('');
        });

        $('[data-toggle="tooltip"]').tooltip();
        $('.select').select2({
            theme: "bootstrap4",

        });
        hljs.highlightAll();

    }

    function AktifDataTable2(id) {

        return $(id).DataTable({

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
            "dom": '<"p-2 d-flex justify-content-between flex-wrap" fl>t<"card-body d-flex justify-content-between w-100" i p>',


            "lengthMenu": [


                [10, 20, 50, 100, -1],

                [10, 20, 50, 100, "All"]

            ],

            "language": {

                "paginate": {

                    "previous": "<",

                    "next": ">",

                },

                search: "Cari",



            }

        });

    }

    function AktifDataTable(id) {
        return $(id).DataTable({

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

                [10, 20, 50, 100, -1],

                [10, 20, 50, 100, "All"]

            ],

            "language": {

                "paginate": {

                    "previous": "<",

                    "next": ">",

                },

                search: "Cari",



            }

        });
    }

    function numberFormat(number, decimals = 2, decimalSeparator = '.', thousandsSeparator = ',') {
        number = parseFloat(number);

        if (isNaN(number)) {
            return '';
        }

        let fixedNumber = number.toFixed(decimals);
        let parts = fixedNumber.split('.');
        let integerPart = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thousandsSeparator);
        let formattedNumber = integerPart;

        if (decimals > 0) {
            let decimalPart = parts[1] || '';
            formattedNumber += decimalSeparator + decimalPart.padEnd(decimals, '0');
        }

        return formattedNumber;
    }

    function AktifDataTable3(id) {
        return $(id).DataTable({



            "dom": '<"p-2 d-flex justify-content-between" f l>t<"card-body d-flex justify-content-start" p>',

            "lengthMenu": [

                [10, 20, 50, 100, -1],

                [10, 20, 50, 100, "All"]

            ],

            "language": {

                "paginate": {

                    "previous": "<",

                    "next": ">",

                },

                search: "Cari",



            }

        });
    }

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
    $(document).ready(function() {
        $("#direct-hire").on("change", function() {
            let maskPattern = ($(this).val() === "PT KPI") ? "99999999" : "999999";

            // Terapkan inputmask ke #nomorPekerja1
            $("#nomorPekerja1").inputmask(maskPattern);
        });
        let maskPattern = ($('#direct-hire').val() === "PT KPI") ? "99999999" : "999999";

        // Terapkan mask default saat halaman dimuat
        $("#nomorPekerja1").inputmask(maskPattern);
    });
</script>
<script>
    $(document).ready(function() {
        if ($(window).width() < 992) {
            $('.sidebar').addClass('toggled');
            $('#page-top').addClass('sidebar-toggled');
        }
    });
</script>
