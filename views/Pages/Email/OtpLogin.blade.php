@extends('Layout.email')
@section('isi')
    <table id="u_content_heading_1" style="font-family:'Open Sans',sans-serif;" role="presentation" cellpadding="0"
        cellspacing="0" width="100%" border="0">
        <tbody>
            <tr>
                <td class="v-container-padding-padding"
                    style="overflow-wrap:break-word;word-break:break-word;padding:17px 10px 15px 50px;font-family:'Open Sans',sans-serif;"
                    align="left">
                    <h1 class="v-text-align v-font-size"
                        style="margin: 0px; color: #343a40; line-height: 120%; text-align: left; word-wrap: break-word; font-weight: normal; font-family: 'Open Sans',sans-serif; font-size: 35px;">
                        <strong></strong>
                    </h1>
                </td>
            </tr>
        </tbody>
    </table>
    <div style="padding-left:25px;padding-right:25px">
        <table id="u_content_text_3" style="font-family:'Open Sans',sans-serif;" role="presentation" cellpadding="0"
            cellspacing="0" width="100%" border="0">
            <tbody>
                <tr>
                    <td class="v-container-padding-padding"
                        style="overflow-wrap:break-word;word-break:break-word;padding:0px 50px 3px;font-family:'Open Sans',sans-serif;"
                        align="left">

                        <div class="v-text-align" style="text-align: justify; word-wrap: break-word;">
                            <p style="font-size:14px;">Halo {{ $data['key']->nama }},</p>

                            <p style="font-size:14px;">
                                Kami mendeteksi adanya upaya <strong>login dari perangkat baru</strong> pada akun Koperasi
                                Anda. <br>
                                Silakan masukkan kode OTP berikut untuk melanjutkan proses login:
                            </p>

                            <pre class="bg-secondary rounded"
                                style="
                        background-color:#cfd7d7;
                        color:black;
                        padding:15px;
                        font-size:20px;
                        text-align:center;
                        letter-spacing:3px;
                        border-radius:6px;
                        margin:15px 0;
                      "><strong>{{ $data['otp'] }}</strong></pre>

                            <p style="font-size:14px;margin-bottom:12px;">Kode OTP ini hanya berlaku selama <strong>5
                                    menit</strong>.</p>

                            <hr style="border:none;border-top:1px solid #ccc;margin:20px 0;">

                            <p style="font-size:13px;color:#555;margin-bottom:4px;">Detail login device:</p>
                            <ul style="font-size:13px;color:#333;list-style-type:none;padding-left:10px;margin-top:0;">
                                <li>🌐 <strong>IP:</strong> {{ $data['key']->ip ?? 'Tidak diketahui' }}</li>
                                <li>🏙️ <strong>Kota:</strong> {{ $data['key']->kota ?? 'Tidak diketahui' }}</li>
                                <li>💻 <strong>Browser / Device:</strong> {{ $data['key']->agent ?? 'Tidak diketahui' }}
                                </li>
                            </ul>

                            <p style="font-size:12px;color:#777;margin-top:20px; margin-bottom:100px;">
                                Jika anda tidak merasa melakukan login ini, abaikan email ini atau segera ubah password
                                anda.
                            </p>
                        </div>

                    </td>
                </tr>
            </tbody>
        </table>
    </div>
@endsection
