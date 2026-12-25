<?php

/*
 * CSS and JavaScript of the admin panel (paths under public/assets/), used by App\Support\AdminAssets.
 * Every page gets "css", "core" and "core2". A plugin group is loaded by a page only when it uses it: "find" is what to look
 * for in the page. When a page uses one that was not found, public/assets/js/admin-plugins.js loads it at that
 * moment, so nothing breaks. A page names in data-late-plugins="..." those it loads itself with $.whenNear(). "fn" are the group's jQuery functions, "globals" its other names.
 */
return [
    // In the order the old layout linked them (later files win)
    'css' => [
        'plugins/morris/morris.css',
        'plugins/custombox/css/custombox.css',
        'plugins/bootstrap-tagsinput/css/bootstrap-tagsinput.css',
        'plugins/switchery/css/switchery.min.css',
        'plugins/multiselect/css/multi-select.css',
        'plugins/select2/css/select2.min.css',
        'plugins/bootstrap-select/css/bootstrap-select.min.css',
        'plugins/bootstrap-touchspin/css/jquery.bootstrap-touchspin.min.css',
        'plugins/summernote/summernote.css',
        'plugins/bootstrap-sweetalert/sweet-alert.css',
        'plugins/dropzone/dropzone.css',
        'css/bootstrap.min.css',
        'css/core.css',
        'css/components.css',
        'css/icons.css',
        'css/pages.css',
        'css/responsive.css',
        'css/image-uploader.min.css',
        'plugins/timepicker/bootstrap-timepicker.min.css',
        'plugins/bootstrap-colorpicker/css/bootstrap-colorpicker.min.css',
        'plugins/bootstrap-datepicker/css/bootstrap-datepicker.min.css',
        'plugins/clockpicker/css/bootstrap-clockpicker.min.css',
        'plugins/bootstrap-daterangepicker/daterangepicker.css',
        'plugins/datatables/jquery.dataTables.min.css',
        'plugins/datatables/buttons.bootstrap.min.css',
        'plugins/datatables/fixedHeader.bootstrap.min.css',
        'plugins/datatables/responsive.bootstrap.min.css',
        'plugins/datatables/scroller.bootstrap.min.css',
        'plugins/datatables/dataTables.colVis.css',
        'plugins/datatables/dataTables.bootstrap.min.css',
        'plugins/datatables/fixedColumns.dataTables.min.css',
        'plugins/croppie/croppie.css',
    ],

    'core' => [
        'js/jquery.min.js',
        'js/bootstrap.min.js',
    ],
    // A second file, so a phone is not held up by one long script
    'core2' => [
        'js/detect.js',
        'js/fastclick.js',
        'js/jquery.slimscroll.js',
        'js/waves.js',
        'js/wow.min.js',
        'js/jquery.scrollTo.min.js',
        'plugins/notifyjs/js/notify.js',
        'plugins/notifications/notify-metro.js',
        'js/admin-plugins.js',
    ],

    // After the page's plugins
    'start' => [
        'pages/jquery.form-advanced.init.js',
        'js/jquery.core.js',
        'js/jquery.app.js',
        'js/admin-a11y.js',
    ],

    'groups' => [
        'nicescroll' => ['files' => ['js/jquery.nicescroll.js'], 'fn' => ['niceScroll'], 'find' => 'nicescroll'],
        'tagsinput' => ['files' => ['plugins/bootstrap-tagsinput/js/bootstrap-tagsinput.min.js'], 'fn' => ['tagsinput'], 'find' => 'tagsinput'],
        'switchery' => ['files' => ['plugins/switchery/js/switchery.min.js'], 'globals' => ['Switchery'], 'find' => 'switchery'],
        'multiselect' => ['files' => ['plugins/multiselect/js/jquery.multi-select.js', 'plugins/jquery-quicksearch/jquery.quicksearch.js'], 'fn' => ['multiSelect', 'quicksearch'], 'find' => 'multiselect|multi_select|quicksearch'],
        'select2' => ['files' => ['plugins/select2/js/select2.min.js'], 'fn' => ['select2'], 'find' => 'select2'],
        'bootstrap-select' => ['files' => ['plugins/bootstrap-select/js/bootstrap-select.min.js'], 'fn' => ['selectpicker'], 'find' => 'selectpicker'],
        'filestyle' => ['files' => ['plugins/bootstrap-filestyle/js/bootstrap-filestyle.min.js'], 'fn' => ['filestyle'], 'find' => 'type\s*=\s*["\']?file|filestyle'],
        'touchspin' => ['files' => ['plugins/bootstrap-touchspin/js/jquery.bootstrap-touchspin.min.js'], 'fn' => ['TouchSpin'], 'find' => 'touchspin|vertical-spin'],
        'maxlength' => ['files' => ['plugins/bootstrap-maxlength/bootstrap-maxlength.min.js'], 'fn' => ['maxlength'], 'find' => '\.maxlength\('],
        'dropzone' => ['files' => ['plugins/dropzone/dropzone.js'], 'fn' => ['dropzone'], 'globals' => ['Dropzone'], 'find' => 'dropzone'],
        'custombox' => ['files' => ['plugins/custombox/js/custombox.min.js', 'plugins/custombox/js/legacy.min.js'], 'globals' => ['Custombox'], 'find' => 'custombox|custommodal'],
        'pickers' => ['files' => [
            'plugins/moment/moment.js',
            'plugins/timepicker/bootstrap-timepicker.js',
            'plugins/bootstrap-datepicker/js/bootstrap-datepicker.min.js',
            'plugins/clockpicker/js/bootstrap-clockpicker.min.js',
            'plugins/bootstrap-daterangepicker/daterangepicker.js',
        ], 'fn' => ['timepicker', 'datepicker', 'clockpicker', 'daterangepicker'], 'find' => 'timepicker|datepicker|clockpicker|daterange|moment\('],
        'colorpicker' => ['files' => ['plugins/bootstrap-colorpicker/js/bootstrap-colorpicker.min.js'], 'fn' => ['colorpicker'], 'find' => 'colorpicker'],
        'image-uploader' => ['files' => ['js/image-uploader.min.js'], 'fn' => ['imageUploader'], 'find' => 'imageUploader'],
        'summernote' => ['files' => ['plugins/summernote/summernote.min.js', 'js/admin-summernote.js'], 'fn' => ['summernote'], 'find' => 'summernote'],
        'sweetalert' => ['files' => ['plugins/bootstrap-sweetalert/sweet-alert.min.js'], 'globals' => ['swal', 'sweetAlert'], 'find' => '\bswal\b|sweetalert'],
        'croppie' => ['files' => ['plugins/croppie/croppie.js'], 'fn' => ['croppie'], 'globals' => ['Croppie'], 'find' => 'croppie|item-img(?!-output)'],
        'datatables' => ['files' => [
            'plugins/datatables/jquery.dataTables.min.js',
            'plugins/datatables/dataTables.bootstrap.js',
            'plugins/datatables/dataTables.buttons.min.js',
            'plugins/datatables/buttons.bootstrap.min.js',
            'plugins/datatables/buttons.html5.min.js', // asks for JSZip and pdfMake (below) only when a table has such buttons
            'plugins/datatables/buttons.print.min.js',
            'plugins/datatables/dataTables.fixedHeader.min.js',
            'plugins/datatables/dataTables.keyTable.min.js',
            'plugins/datatables/dataTables.responsive.min.js',
            'plugins/datatables/responsive.bootstrap.min.js',
            'plugins/datatables/dataTables.scroller.min.js',
            'plugins/datatables/dataTables.colVis.js',
            'plugins/datatables/dataTables.fixedColumns.min.js',
        ], 'fn' => ['dataTable', 'DataTable'], 'find' => 'datatable'],
        'jszip' => ['files' => ['plugins/datatables/jszip.min.js'], 'globals' => ['JSZip'], 'find' => 'excelHtml5'],
        'pdfmake' => ['files' => ['plugins/datatables/pdfmake.min.js', 'plugins/datatables/vfs_fonts.js'], 'globals' => ['pdfMake'], 'find' => 'pdfHtml5'],
        'sparkline' => ['files' => ['plugins/jquery-sparkline/jquery.sparkline.min.js'], 'fn' => ['sparkline'], 'find' => 'sparkline'],
        'morris' => ['files' => ['plugins/raphael/raphael-min.js', 'plugins/morris/morris.min.js'], 'globals' => ['Morris', 'Raphael'], 'find' => 'Morris|Raphael'],
        'chart' => ['files' => ['plugins/chart.js/chart.min.js'], 'globals' => ['Chart'], 'find' => 'new Chart'],
    ],
];
