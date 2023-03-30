<!DOCTYPE html>
<html lang="en">

@include('Layout.head')




<body class="{{ $GLOBALS['hal'] != 'Cetak' ? 'bg-white hold-transition login-page' : 'bg-white' }} "
    {!! $GLOBALS['hal'] == 'Cetak' ? " onload='print()'" : '' !!}>

    @yield('isi')



    @include('Layout.js')
    @yield('js')


</body>



</html>
