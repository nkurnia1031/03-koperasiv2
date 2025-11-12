@extends('Layout.email')
@section('isi')
<table id="u_content_heading_1" style="font-family:'Open Sans',sans-serif;" role="presentation" cellpadding="0" cellspacing="0" width="100%" border="0">
    <tbody>
        <tr>
            <td class="v-container-padding-padding" style="overflow-wrap:break-word;word-break:break-word;padding:17px 10px 15px 50px;font-family:'Open Sans',sans-serif;" align="left">
                <h1 class="v-text-align v-font-size" style="margin: 0px; color: #343a40; line-height: 120%; text-align: left; word-wrap: break-word; font-weight: normal; font-family: 'Open Sans',sans-serif; font-size: 35px;">
                    <strong></strong>
                </h1>
            </td>
        </tr>
    </tbody>
</table>
<div style="padding-left: 25px;padding-right: 25px">
    <table id="u_content_text_3" style="font-family:'Open Sans',sans-serif;" role="presentation" cellpadding="0" cellspacing="0" width="100%" border="0">
        <tbody>
            <tr>
                <td class="v-container-padding-padding" style="overflow-wrap:break-word;word-break:break-word;padding:0px 50px 3px;font-family:'Open Sans',sans-serif;" align="left">
                    <div class="v-text-align" style="text-align: justify; word-wrap: break-word;">
                        <p style="font-size: 14px; ">Halo {{ $data['key']->nama }},</p>
                        <p style="font-size: 14px; ">Kami menerima permintaan untuk reset password
                            akun Koperasi anda. <br>
                            Masukkan kode reset password berikut:</p>
                        <pre class="bg-secondary rounded" style="
                        background-color: #cfd7d7;
                        color:black;
                        padding: 15px;
                    "><strong>{{ $data['token'] }}</strong></pre>
                        <p style="font-size: 14px; margin-bottom: 32px;" >Token hanya berlaku 10 menit kedepan</p>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
@endsection
