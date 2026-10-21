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

    const token = localStorage.getItem('jwt'); // token JWT yang telah disimpan
    const axiosHeaders = {
        'Content-Type': 'multipart/form-data',
        'X-HRD-CSRF': @json($_SESSION['_hrd_csrf'] ?? '')
    };

    if (token && token.length < 3500) {
        axiosHeaders.Authorization = `Bearer ${token}`;
    } else if (token) {
        localStorage.removeItem('jwt');
    }

    const axiosInstance = axios.create({
        baseURL: '{{ $GLOBALS['baseURL'] }}',
        headers: axiosHeaders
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


    const SIGNATURE_NORMALIZER_VERSION = '2';
    const SIGNATURE_NORMALIZER_PADDING_RATIO = 0.08;
    const SIGNATURE_NORMALIZER_ASPECT_RATIO = 2.8;

    function decodeSignatureSvgDataUri(svgDataUri) {
        if (typeof svgDataUri !== 'string' || svgDataUri.indexOf('data:image/svg+xml') !== 0) {
            return null;
        }

        const commaIndex = svgDataUri.indexOf(',');
        if (commaIndex === -1) {
            return null;
        }

        const metadata = svgDataUri.substring(0, commaIndex);
        const payload = svgDataUri.substring(commaIndex + 1);

        try {
            if (/;base64/i.test(metadata)) {
                return atob(payload);
            }

            return decodeURIComponent(payload);
        } catch (error) {
            console.warn('Gagal membaca SVG tanda tangan.', error);
            return null;
        }
    }

    function encodeSignatureSvgDataUri(svgMarkup) {
        return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svgMarkup);
    }

    function getSignatureNormalizationStage() {
        if (window.__spkmptSignatureNormalizationStage) {
            return window.__spkmptSignatureNormalizationStage;
        }

        const stage = document.createElement('div');
        stage.setAttribute('aria-hidden', 'true');
        stage.style.position = 'fixed';
        stage.style.left = '-10000px';
        stage.style.top = '-10000px';
        stage.style.width = '2000px';
        stage.style.height = '1000px';
        stage.style.overflow = 'hidden';
        stage.style.opacity = '0';
        stage.style.visibility = 'hidden';
        stage.style.pointerEvents = 'none';
        document.body.appendChild(stage);
        window.__spkmptSignatureNormalizationStage = stage;

        return stage;
    }

    function getSignatureBoundingBox(svgElement) {
        const isValidBox = function(box) {
            return box &&
                Number.isFinite(box.x) &&
                Number.isFinite(box.y) &&
                Number.isFinite(box.width) &&
                Number.isFinite(box.height) &&
                box.width > 0 &&
                box.height > 0;
        };

        const graphicNodes = svgElement.querySelectorAll('path, polyline, polygon, line, rect, circle, ellipse');
        let minX = null;
        let minY = null;
        let maxX = null;
        let maxY = null;

        graphicNodes.forEach((node) => {
            try {
                const box = node.getBBox();
                if (!isValidBox(box)) {
                    return;
                }

                minX = minX === null ? box.x : Math.min(minX, box.x);
                minY = minY === null ? box.y : Math.min(minY, box.y);
                maxX = maxX === null ? (box.x + box.width) : Math.max(maxX, box.x + box.width);
                maxY = maxY === null ? (box.y + box.height) : Math.max(maxY, box.y + box.height);
            } catch (error) {
                // Abaikan node yang tidak mendukung getBBox().
            }
        });

        if (minX === null || minY === null || maxX === null || maxY === null) {
            return null;
        }

        const width = maxX - minX;
        const height = maxY - minY;

        if (width <= 0 || height <= 0) {
            return null;
        }

        return {
            x: minX,
            y: minY,
            width,
            height
        };
    }

    function normalizeSignatureSvgDataUri(svgDataUri, options = {}) {
        if (typeof svgDataUri !== 'string' || svgDataUri.indexOf('data:image/svg+xml') !== 0) {
            return svgDataUri;
        }

        const version = `${options.version || SIGNATURE_NORMALIZER_VERSION}`;
        const force = options.force === true;
        const svgMarkup = decodeSignatureSvgDataUri(svgDataUri);

        if (!svgMarkup) {
            return svgDataUri;
        }

        const parser = new DOMParser();
        const xml = parser.parseFromString(svgMarkup, 'image/svg+xml');
        const parserError = xml.querySelector('parsererror');
        const svg = xml.documentElement;

        if (parserError || !svg || svg.nodeName.toLowerCase() !== 'svg') {
            return svgDataUri;
        }

        if (!force && svg.getAttribute('data-spkmpt-signature-version') === version) {
            return svgDataUri;
        }

        if (!svg.getAttribute('xmlns')) {
            svg.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
        }

        const stage = getSignatureNormalizationStage();
        const renderedSvg = document.importNode(svg, true);
        renderedSvg.style.display = 'block';
        renderedSvg.style.overflow = 'visible';
        stage.innerHTML = '';
        stage.appendChild(renderedSvg);

        const bbox = getSignatureBoundingBox(renderedSvg);
        stage.innerHTML = '';

        if (!bbox) {
            return svgDataUri;
        }

        const paddingRatio = typeof options.paddingRatio === 'number' ? options.paddingRatio : SIGNATURE_NORMALIZER_PADDING_RATIO;
        const paddingX = Math.max(bbox.width * paddingRatio, 1);
        const paddingY = Math.max(bbox.height * paddingRatio, 1);
        let viewBoxX = bbox.x - paddingX;
        let viewBoxY = bbox.y - paddingY;
        let viewBoxWidth = bbox.width + (paddingX * 2);
        let viewBoxHeight = bbox.height + (paddingY * 2);
        const aspectRatio = typeof options.aspectRatio === 'number' && options.aspectRatio > 0 ?
            options.aspectRatio : SIGNATURE_NORMALIZER_ASPECT_RATIO;
        const currentAspectRatio = viewBoxWidth / viewBoxHeight;

        if (currentAspectRatio > aspectRatio) {
            const targetHeight = viewBoxWidth / aspectRatio;
            viewBoxY -= (targetHeight - viewBoxHeight) / 2;
            viewBoxHeight = targetHeight;
        } else {
            const targetWidth = viewBoxHeight * aspectRatio;
            viewBoxX -= (targetWidth - viewBoxWidth) / 2;
            viewBoxWidth = targetWidth;
        }

        const normalizedViewBox = [viewBoxX, viewBoxY, viewBoxWidth, viewBoxHeight].join(' ');

        svg.setAttribute('viewBox', normalizedViewBox);
        svg.setAttribute('width', '1000');
        svg.setAttribute('height', `${Math.round(1000 / aspectRatio)}`);
        svg.setAttribute('preserveAspectRatio', 'xMidYMid meet');
        svg.setAttribute('data-spkmpt-signature-version', version);

        const serializer = new XMLSerializer();
        return encodeSignatureSvgDataUri(serializer.serializeToString(svg));
    }

    function normalizeSignatureTwice(svgDataUri, options = {}) {
        if (typeof svgDataUri !== 'string' || svgDataUri.indexOf('data:image/svg+xml') !== 0) {
            return svgDataUri;
        }

        const version = `${options.version || SIGNATURE_NORMALIZER_VERSION}`;
        const normalizeOptions = {
            ...options,
            aspectRatio: options.aspectRatio || SIGNATURE_NORMALIZER_ASPECT_RATIO,
            paddingRatio: typeof options.paddingRatio === 'number' ? options.paddingRatio : SIGNATURE_NORMALIZER_PADDING_RATIO,
            force: true
        };

        const firstPass = normalizeSignatureSvgDataUri(svgDataUri, {
            ...normalizeOptions,
            version: `${version}.1`
        });

        return normalizeSignatureSvgDataUri(firstPass, {
            ...normalizeOptions,
            version: `${version}.2`
        });
    }

    function normalizeSignatureImage(image) {
        if (!image || typeof image.getAttribute !== 'function') {
            return;
        }

        const source = image.getAttribute('src') || '';
        if (source.indexOf('data:image/svg+xml') !== 0) {
            return;
        }

        const normalized = normalizeSignatureTwice(source, {
            force: true
        });
        if (normalized) {
            image.setAttribute('src', normalized);
        }
    }

    function normalizeSignatureImages(root = document) {
        if (!root || typeof root.querySelectorAll !== 'function') {
            return;
        }

        root.querySelectorAll('img[data-signature-normalize]').forEach(normalizeSignatureImage);
    }

    $(function() {
        normalizeSignatureImages();
    });

    function captureNormalizedSignature(signaturePad, options = {}) {
        if (!signaturePad || typeof signaturePad.isEmpty !== 'function' || signaturePad.isEmpty()) {
            return '';
        }

        return normalizeSignatureTwice(signaturePad.toDataURL('image/svg+xml'), options);
    }

    function BikinTtd(id) {
        const canvas = document.querySelector(id);
        const signaturePad = new SignaturePad(canvas, {
            penColor: @json(\app\Fungsi::$signatureColor),
            backgroundColor: 'rgba(255,255,255,0)'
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

        const tables = $(id);
        const options = {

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

                "emptyTable": "Belum ada data.",

                "paginate": {

                    "previous": "<",

                    "next": ">",

                },

                search: "Cari",



            }

        };

        tables.each(function() {
            const actionTargets = window.KjHrisUi && window.KjHrisUi.getActionColumnTargets
                ? window.KjHrisUi.getActionColumnTargets(this)
                : [];
            const isHrisTable = this.closest('.hrd-admin-page, .hrd-employee-page, .hrd-page');
            const emptyMessage = isHrisTable && window.KjHrisUi
                ? window.KjHrisUi.prepareDataTable(this)
                : null;
            const tableOptions = $.extend(true, {}, options);
            if (actionTargets.length) {
                tableOptions.columnDefs = (tableOptions.columnDefs || []).concat([{targets: actionTargets, responsivePriority: 1}]);
            }
            if (emptyMessage) tableOptions.language.emptyTable = emptyMessage;
            $(this).DataTable(tableOptions);
        });

        return tables.DataTable();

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
